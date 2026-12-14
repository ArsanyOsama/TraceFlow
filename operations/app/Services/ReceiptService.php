<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceiptService
{
    public function __construct(private StockCommand $commands) {}

    public function receive(array $data, string $actor): array
    {
        return $this->commands->execute('receive', $data, $actor, function () use ($data, $actor) {
            $product = DB::table('ops.products')->find($data['product_id']);
            $location = DB::table('ops.locations')->find($data['location_id']);
            abort_unless($product && $product->active && $location && $location->active, 422, 'Active product and storage required.');
            $supplier = DB::table('ops.partners')->find($data['supplier_id']);
            abort_unless($supplier && $supplier->active && in_array($supplier->role, ['SUPPLIER', 'BOTH']), 422, 'Supplier required.');
            $batch = DB::table('ops.batches')->where(['product_id' => $data['product_id'], 'supplier_id' => $data['supplier_id'], 'supplier_lot' => $data['supplier_lot']])->first();
            if ($batch) {
                abort_unless($batch->expiry_date === $data['expiry_date'], 409, 'Conflicting expiry for existing lot.');
            } else {
                $id = (string) Str::uuid();
                DB::table('ops.batches')->insert(['id' => $id, 'product_id' => $data['product_id'], 'supplier_id' => $data['supplier_id'], 'supplier_lot' => $data['supplier_lot'], 'expiry_date' => $data['expiry_date']]);
                $batch = DB::table('ops.batches')->find($id);
            }
            DB::table('ops.positions')->insertOrIgnore(['batch_id' => $batch->id, 'location_id' => $data['location_id'], 'qty' => 0]);
            DB::table('ops.positions')->where(['batch_id' => $batch->id, 'location_id' => $data['location_id']])->increment('qty', $data['qty']);
            $movement = (string) Str::uuid();
            DB::table('ops.movements')->insert(['id' => $movement, 'batch_id' => $batch->id, 'kind' => 'RECEIPT', 'to_location' => $data['location_id'], 'qty' => $data['qty'], 'actor' => $actor, 'request_id' => $data['request_id']]);
            DB::table('ops.batches')->where('id', $batch->id)->increment('version');

            return ['id' => $batch->id, 'movement_id' => $movement, 'qty' => $data['qty']];
        });
    }
}
