<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StockQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceController extends Controller
{
    private function field(string $name, string $label, string $type = 'text', ?array $options = null): array
    {
        return array_filter(compact('name', 'label', 'type', 'options'), fn ($v) => $v !== null);
    }

    private function options(string $table, string $label = 'name'): array
    {
        return DB::table('ops.'.$table)->orderBy($label)->pluck($label, 'id')->all();
    }

    private function table(string $title, array $columns, $rows): array
    {
        return compact('title', 'columns', 'rows');
    }

    public function show(Request $r, StockQuery $stock, string $page = 'dashboard')
    {
        if (! $r->session()->has('token')) {
            return redirect('/login');
        }
        $roles = $r->attributes->get('identity')['roles'];
        $admin = in_array('admin', $roles);
        $manager = in_array('manager', $roles);
        $operator = $manager || in_array('operator', $roles);
        $quality = in_array('quality', $roles);
        $navigation = [];
        if ($operator || $quality) {
            $navigation = ['dashboard' => 'Overview', 'inventory' => 'Inventory', 'catalog' => 'Catalog'];
        }if ($operator) {
            $navigation += ['receive' => 'Receive', 'transfer' => 'Transfer', 'dispatch' => 'Dispatch', 'reports' => 'Reports'];
        }if ($manager) {
            $navigation += ['corrections' => 'Corrections'];
        }if ($admin) {
            $navigation += ['accounts' => 'Accounts'];
        }$navigation += ['password' => 'Password'];
        if ($page === 'dashboard' && ! $operator && ! $quality) {
            return redirect('/accounts');
        }
        abort_unless(isset($navigation[$page]), 403);
        $forms = [];
        $tables = [];
        $metrics = [];
        $notes = '';
        $title = $navigation[$page];
        $subtitle = 'Authoritative warehouse records. Stock rules are enforced by Operations.';
        $f = fn ($n, $l, $t = 'text', $o = null) => $this->field($n, $l, $t, $o);
        $form = fn ($title, $endpoint, $fields, $hidden = []) => compact('title', 'endpoint', 'fields', 'hidden');
        $products = ($operator || $quality) ? $this->options('products') : [];
        $partners = ($operator || $quality) ? $this->options('partners') : [];
        $locations = ($operator || $quality) ? $this->options('locations') : [];
        $batches = ($operator || $quality) ? DB::table('ops.batches')->orderBy('received_at')->get()->mapWithKeys(fn ($b) => [$b->id => $b->supplier_lot.' · '.$b->id])->all() : [];
        if (in_array($page, ['dashboard', 'inventory', 'reports'])) {
            $balances = $stock->balances();
            $metrics = ['On-hand' => array_sum(array_column($balances, 'qty')), 'Reserved' => array_sum(array_column($balances, 'reserved')), 'Available' => array_sum(array_column($balances, 'available')), 'Active holds' => DB::table('ops.holds')->whereNull('released_at')->count()];
            $tables[] = $this->table('Stock positions', ['batch_id' => 'Batch ID', 'lot' => 'Supplier lot', 'expiry_date' => 'Expiry', 'location' => 'Location', 'kind' => 'Storage', 'status' => 'Eligibility', 'qty' => 'On-hand', 'reserved' => 'Reserved', 'available' => 'Available', 'version' => 'Version'], $balances);
            $notes = 'On-hand and availability differ. Held, expired and quarantine stock contributes zero available quantity. These labels are not a product safety certification.';
            if ($page === 'reports') {
                $tables[] = $this->table('Audit timeline — latest 250', ['at' => 'UTC time', 'actor' => 'Actor', 'action' => 'Action', 'subject' => 'Subject', 'request_id' => 'Request'], DB::table('ops.audit')->orderByDesc('at')->limit(250)->get());
            }
        }
        if ($page === 'catalog') {
            foreach (['products', 'partners', 'locations'] as $kind) {
                $tables[] = $this->table(ucfirst($kind), ['id' => 'ID', 'name' => 'Name', ...($kind === 'products' ? ['sku' => 'SKU', 'unit' => 'Unit', 'active' => 'Active'] : ($kind === 'partners' ? ['role' => 'Role', 'contact' => 'Contact', 'active' => 'Active'] : ['code' => 'Code', 'kind' => 'Storage', 'active' => 'Active']))], DB::table('ops.'.$kind)->orderBy('name')->get());
            }
            if ($manager) {
                $forms[] = $form('New product', 'catalog/products', [$f('name', 'Product name'), $f('sku', 'Unique SKU'), $f('unit', 'Integer stock unit')]);
                $forms[] = $form('New partner', 'catalog/partners', [$f('name', 'Partner name'), $f('role', 'Partner role', 'select', ['SUPPLIER' => 'Supplier', 'DESTINATION' => 'Destination', 'BOTH' => 'Both'])]);
                $forms[] = $form('New location', 'catalog/locations', [$f('name', 'Location name'), $f('kind', 'Storage policy', 'select', ['NORMAL' => 'Normal', 'QUARANTINE' => 'Quarantine'])]);
                foreach (['products', 'partners', 'locations'] as $kind) {
                    $fields = [$f('record_id', 'Existing record', 'select', $this->options($kind)), $f('name', 'Updated name')];
                    if ($kind === 'products') {
                        $fields = [...$fields, $f('sku', 'SKU'), $f('unit', 'Stock unit (fixed after use)')];
                    }
                    if ($kind === 'partners') {
                        $fields[] = $f('role', 'Partner role', 'select', ['SUPPLIER' => 'Supplier', 'DESTINATION' => 'Destination', 'BOTH' => 'Both']);
                    }
                    if ($kind === 'locations') {
                        $fields[] = $f('kind', 'Storage policy', 'select', ['NORMAL' => 'Normal', 'QUARANTINE' => 'Quarantine']);
                    }
                    if ($kind === 'partners') {
                        $fields[] = [...$f('contact', 'Contact (optional)'), 'optional' => true];
                    }
                    if ($kind === 'locations') {
                        $fields[] = [...$f('code', 'Unique location code (blank keeps existing)'), 'optional' => true];
                    }
                    $fields[] = $f('active', 'Catalog state', 'select', ['true' => 'Active', 'false' => 'Archived']);
                    $forms[] = [...$form('Update '.rtrim($kind, 's'), 'catalog/'.$kind.'/__id__', $fields), 'method' => 'PUT'];
                    $forms[] = [...$form('Delete unused '.rtrim($kind, 's'), 'catalog/'.$kind.'/__id__', [$f('record_id', 'Unused record', 'select', $this->options($kind))]), 'method' => 'DELETE', 'hint' => 'Referenced records cannot be deleted. Historical traceability is preserved.'];
                }

            }
        }
        if ($page === 'receive') {
            $forms[] = $form('Receive a batch', 'receipts', [$f('product_id', 'Product', 'select', $products), $f('supplier_id', 'Supplier', 'select', $partners), $f('supplier_lot', 'Supplier lot label'), $f('expiry_date', 'Expiry date', 'date'), $f('location_id', 'Location', 'select', $locations), $f('qty', 'Quantity', 'number')]);
        }
        if ($page === 'transfer') {
            $forms[] = $form('Transfer available stock', 'transfers', [$f('batch_id', 'Batch', 'select', $batches), $f('expected_version', 'Current batch version', 'number'), $f('from_location', 'From location', 'select', $locations), $f('to_location', 'To location', 'select', $locations), $f('qty', 'Quantity', 'number')]);
        }
        if ($page === 'corrections') {
            $forms[] = $form('Compensate a posted receipt / transfer', 'compensations', [$f('movement_id', 'Movement ID'), $f('reason', 'Correction reason')]);
        }
        if (in_array($page, ['receive', 'transfer', 'corrections'])) {
            $tables[] = $this->table('Immutable stock movements — latest 250', ['id' => 'Movement ID', 'at' => 'UTC time', 'batch_id' => 'Batch', 'kind' => 'Kind', 'qty' => 'Quantity', 'from_location' => 'From', 'to_location' => 'To', 'reverses_id' => 'Compensates'], DB::table('ops.movements')->orderByDesc('at')->limit(250)->get());
        }
        if ($page === 'dispatch') {
            $forms[] = $form('New outbound request', 'dispatches', [$f('product_id', 'Product', 'select', $products), $f('destination_id', 'Destination', 'select', $partners), $f('qty', 'Full quantity', 'number'), $f('planned_dispatch_date', 'Planned dispatch date', 'date')]);
            $orders = DB::table('ops.dispatches')->orderBy('id')->get();
            $tables[] = $this->table('Outbound requests', ['id' => 'Request ID', 'qty' => 'Quantity', 'planned_dispatch_date' => 'Planned date', 'state' => 'State', 'version' => 'Version'], $orders);
            foreach ($orders as $order) {
                foreach (($order->state === 'NEW' ? ['reserve', 'cancel'] : ($order->state === 'RESERVED' ? ['confirm', 'cancel'] : [])) as $action) {
                    $forms[] = $form(ucfirst($action).' · '.substr($order->id, 0, 8), 'dispatches/'.$order->id.'/'.$action, [], ['expected_version' => $order->version]);
                }
            }
        }
        if ($page === 'accounts') {
            $tables[] = $this->table('Account permissions', ['id' => 'ID', 'name' => 'Name', 'email' => 'Email', 'roles' => 'Assigned roles', 'active' => 'Active', 'must_change_password' => 'Temporary password'], User::orderBy('name')->get());
            $forms[] = $form('Create account', 'users', [$f('name', 'Full name'), $f('email', 'Email', 'email'), $f('password', 'Temporary password (12+ characters)', 'password'), $f('roles', 'Roles, comma separated')]);
            foreach (User::orderBy('name')->get() as $user) {
                $forms[] = [...$form('Update '.$user->name, 'users/'.$user->id, [$f('roles', 'Roles, comma separated'), $f('active', 'Active', 'select', ['true' => 'Active', 'false' => 'Inactive'])]), 'method' => 'PUT'];
            }
        }
        if ($page === 'password') {
            $forms[] = $form('Replace password (all current tokens will be revoked)', 'identity/password', [$f('current_password', 'Current password', 'password'), $f('password', 'New password (12+ characters)', 'password'), $f('password_confirmation', 'Confirm new password', 'password')]);
        }

        return view('workspace', compact('page', 'navigation', 'title', 'subtitle', 'forms', 'tables', 'metrics', 'notes') + ['workspace' => 'Operations']);
    }
}
