<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogService
{
    public function __construct(private StockCommand $commands) {}

    public function table(string $kind): string
    {
        abort_unless(in_array($kind, ['products', 'partners', 'locations']), 404);

        return 'ops.'.$kind;
    }

    public function save(string $kind, array $data, string $actor, ?string $id = null): array
    {
        $table = $this->table($kind);

        return $this->commands->execute('catalog.'.($id ? 'update' : 'create'), [...$data, 'resource' => $kind, 'id' => $id], $actor, function () use ($table, $kind, $data, $id) {
            $existing = $id ? DB::table($table)->find($id) : null;
            if ($id) {
                abort_unless($existing, 404);
            }
            $values = $data;
            unset($values['request_id']);
            $values['active'] = $data['active'] ?? $existing?->active ?? true;
            if ($kind === 'locations') {
                $values['code'] = $data['code'] ?? $existing?->code ?? 'L-'.Str::uuid();
                abort_if(DB::table($table)->where('code', $values['code'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 409, 'Location code must be unique.');
            }
            // Archiving preserves references but must not strand stock or pending requests.
            if ($existing && ! $values['active']) {
                if ($kind === 'products') {
                    abort_if(DB::table('ops.positions as p')->join('ops.batches as b', 'b.id', '=', 'p.batch_id')->where('b.product_id', $id)->where('p.qty', '>', 0)->exists(), 409, 'Move or resolve all stock before archiving a product.');
                }
                if ($kind === 'locations') {
                    abort_if(DB::table('ops.positions')->where('location_id', $id)->where('qty', '>', 0)->exists()
                        || DB::table('ops.allocations')->where(['location_id' => $id, 'state' => 'RESERVED'])->exists(), 409, 'Empty storage before archiving.');
                }
                if (in_array($kind, ['products', 'partners'])) {
                    $column = $kind === 'products' ? 'product_id' : 'destination_id';
                    abort_if(DB::table('ops.dispatches')->where($column, $id)->whereIn('state', ['NEW', 'RESERVED'])->exists(), 409, 'Resolve pending outbound requests before archiving.');
                }
            }
            if ($kind === 'products') {
                abort_if(DB::table($table)->where('sku', $values['sku'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 409, 'SKU must be unique.');
                if ($existing && DB::table('ops.batches')->where('product_id', $id)->exists()) {
                    abort_unless($existing->unit === $values['unit'], 409, 'The stock unit is fixed once batches exist.');
                }
            }
            if ($kind === 'locations') {
                abort_if(DB::table($table)->where('name', $values['name'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 409, 'Location name must be unique.');
                if ($existing && $existing->kind !== $values['kind']) {
                    abort_if(DB::table('ops.positions')->where('location_id', $id)->where('qty', '>', 0)->exists() || DB::table('ops.allocations')->where(['location_id' => $id, 'state' => 'RESERVED'])->exists(), 409, 'Cannot reclassify occupied or reserved storage.');
                }
            }
            if ($kind === 'partners' && $existing) {
                if (DB::table('ops.batches')->where('supplier_id', $id)->exists()) {
                    abort_unless(in_array($values['role'], ['SUPPLIER', 'BOTH']), 409, 'A referenced supplier must retain its supplier role.');
                }
                if (DB::table('ops.dispatches')->where('destination_id', $id)->exists()) {
                    abort_unless(in_array($values['role'], ['DESTINATION', 'BOTH']), 409, 'A referenced destination must retain its destination role.');
                }
            }
            if ($id) {
                DB::table($table)->where('id', $id)->update($values);
            } else {
                $id = (string) Str::uuid();
                DB::table($table)->insert(['id' => $id, ...$values]);
            }

            return ['id' => $id, ...$values];
        });
    }

    public function remove(string $kind, string $id, array $data, string $actor): array
    {
        $table = $this->table($kind);

        return $this->commands->execute('catalog.delete', [...$data, 'resource' => $kind, 'id' => $id], $actor, function () use ($table, $kind, $id) {
            abort_unless(DB::table($table)->where('id', $id)->exists(), 404);
            $references = match ($kind) {
                'products' => [['batches', 'product_id'], ['dispatches', 'product_id']],
                'partners' => [['batches', 'supplier_id'], ['dispatches', 'destination_id']],
                'locations' => [['positions', 'location_id'], ['allocations', 'location_id'], ['movements', 'from_location'], ['movements', 'to_location']],
            };
            foreach ($references as [$child,$key]) {
                abort_if(DB::table('ops.'.$child)->where($key, $id)->exists(), 409, 'Referenced records must be retained for traceability.');
            }
            DB::table($table)->where('id', $id)->delete();

            return ['id' => $id, 'status' => 'DELETED'];
        });
    }
}
