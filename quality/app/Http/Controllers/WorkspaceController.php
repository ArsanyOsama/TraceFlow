<?php

namespace App\Http\Controllers;

use App\Services\CaseService;
use App\Services\OperationsClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkspaceController extends Controller
{
    public function show(Request $r, OperationsClient $ops, CaseService $cases, string $page = 'dashboard')
    {
        if (! $r->session()->has('token')) {
            return redirect('/login');
        }
        abort_unless(in_array('quality', $r->attributes->get('identity')['roles']), 403);
        $navigation = ['dashboard' => 'Overview', 'cases' => 'Quality cases', 'recovery' => 'Recovery', 'reports' => 'Reports'];
        abort_unless(isset($navigation[$page]), 404);
        $forms = [];
        $tables = [];
        $metrics = [];
        $notes = 'Closing a case does not release stock. Release is a separate authorized action. A pending operation is not a confirmed hold.';
        $title = $navigation[$page];
        $subtitle = 'Case coordination with authoritative stock protection in Operations.';
        $token = $r->attributes->get('user_token');
        $actor = $r->attributes->get('identity')['id'];
        $f = fn ($name, $label, $type = 'text', $options = null) => array_filter(compact('name', 'label', 'type', 'options'), fn ($v) => $v !== null);
        $form = fn ($title, $endpoint, $fields = [], $hidden = []) => compact('title', 'endpoint', 'fields', 'hidden');
        $all = DB::table('qrs.cases')->orderBy('id')->get();
        $metrics = ['Cases' => $all->count(), 'Active' => $all->where('state', 'ACTIVE')->count(), 'Awaiting confirmation' => $all->where('state', 'BLOCKING')->count(), 'Closed' => $all->where('state', 'CLOSED')->count()];
        $tables[] = ['title' => 'Case register', 'columns' => ['id' => 'Case ID', 'batch_id' => 'Batch ID', 'reason' => 'Reason', 'state' => 'State', 'hold_state' => 'Hold', 'version' => 'Version'], 'rows' => $all];
        if ($page === 'cases') {
            $stock = $ops->call('GET', 'stock', [], $token)['data'];
            $batchOptions = [];
            foreach ($stock as $b) {
                $batchOptions[$b['batch_id']] = $b['lot'].' · '.$b['batch_id'];
            }
            $forms[] = $form('Open a quality case', 'cases', [$f('batch_id', 'Batch', 'select', $batchOptions), $f('reason', 'Quality concern')]);
            foreach ($all as $case) {
                if (in_array($case->state, ['DRAFT', 'BLOCKING'])) {
                    $forms[] = $form('Confirm / reconcile hold · '.substr($case->id, 0, 8), 'cases/'.$case->id.'/confirm', [], ['expected_version' => $case->version]);
                }
                if ($case->effective_at) {
                    $forms[] = $form('Refresh historical impact · '.substr($case->id, 0, 8), 'cases/'.$case->id.'/impact');
                }
            }
        }
        if (in_array($page, ['recovery', 'reports'])) {
            $locations = $ops->call('GET', 'catalog/locations', [], $token)['data'];
            $quarantine = [];
            foreach ($locations as $l) {
                if ($l['kind'] === 'QUARANTINE') {
                    $quarantine[$l['id']] = $l['name'];
                }
            }
            foreach ($all as $case) {
                $followups = DB::table('qrs.followups')->where('case_id', $case->id)->get();
                $tables[] = ['title' => 'Recipients · '.substr($case->id, 0, 8), 'columns' => ['id' => 'Follow-up ID', 'allocation_id' => 'Allocation', 'destination_id' => 'Destination', 'shipped_snapshot' => 'Historical shipped', 'state' => 'Coordination', 'evidence' => 'Resolution evidence'], 'rows' => $followups];
                if ($case->effective_at) {
                    $impact = $ops->call('GET', 'trace/'.$case->batch_id, ['as_of' => $case->effective_at], $token);
                    $tables[] = ['title' => 'Current stock / '.substr($case->id, 0, 8).' / live quantities',
                        'columns' => ['lot' => 'Supplier lot', 'location' => 'Location', 'status' => 'Eligibility', 'qty' => 'On-hand now', 'reserved' => 'Reserved now', 'available' => 'Available now'],
                        'rows' => $impact['current_stock']];
                    $tables[] = ['title' => 'Historical impact · '.substr($case->id, 0, 8).' · cutoff '.$impact['as_of'], 'columns' => ['destination' => 'Destination', 'shipped' => 'Historically shipped', 'returned_verified' => 'Verified returned now'], 'rows' => $impact['historical_shipments']];
                }
                if ($page === 'recovery' && $case->state === 'ACTIVE') {
                    foreach ($followups as $fu) {
                        if ($fu->state !== 'RESOLVED') {
                            $forms[] = $form('Recipient follow-up · '.substr($fu->id, 0, 8), 'cases/'.$case->id.'/followup', [$f('state', 'Result', 'select', ['ACKNOWLEDGED' => 'Acknowledged', 'RESOLVED' => 'Resolved']), $f('evidence', 'Contact / resolution evidence')], ['followup_id' => $fu->id, 'expected_version' => $case->version]);
                        }
                    }
                    $allocations = $followups->pluck('allocation_id', 'allocation_id')->all();
                    $forms[] = $form('Verified quarantine return · '.substr($case->id, 0, 8), 'cases/'.$case->id.'/returned', [$f('allocation_id', 'Shipped allocation', 'select', $allocations), $f('location_id', 'Quarantine location', 'select', $quarantine), $f('qty', 'Physically verified quantity', 'number')]);
                    $forms[] = $form('Close coordination · '.substr($case->id, 0, 8), 'cases/'.$case->id.'/close', [$f('reason', 'Closure reason')], ['expected_version' => $case->version]);
                }
                if ($page === 'recovery' && in_array($case->state, ['ACTIVE', 'CLOSED']) && $case->hold_state === 'ACTIVE') {
                    $forms[] = $form('Explicit hold release · '.substr($case->id, 0, 8), 'cases/'.$case->id.'/release', [$f('reason', 'Authorized release reason')], ['expected_version' => $case->version]);
                }
                if ($page === 'recovery' && $case->hold_state === 'RELEASE_PENDING') {
                    $intent = DB::table('qrs.case_events')->where('request_id', $case->release_request_id)->first();
                    $data = json_decode($intent->details, true);
                    $forms[] = $form('Reconcile pending release · '.substr($case->id, 0, 8), 'cases/'.$case->id.'/release', [], ['request_id' => $data['request_id'], 'reason' => $data['reason'], 'expected_version' => $data['expected_version']]);
                }
            }
        }
        if ($page === 'reports') {
            $tables[] = ['title' => 'Case audit timeline', 'columns' => ['at' => 'UTC time', 'case_id' => 'Case', 'actor' => 'Actor', 'action' => 'Action', 'request_id' => 'Request'], 'rows' => DB::table('qrs.case_events')->orderByDesc('at')->limit(250)->get()];
        }

        return view('workspace', compact('page', 'navigation', 'title', 'subtitle', 'forms', 'tables', 'metrics', 'notes') + ['workspace' => 'Quality & Recall']);
    }
}
