<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class FefoAllocator
{
    public function __construct(private StockQuery $stock) {}

    public function allocate(string $product, int $quantity, string $date): array
    {
        $lines = [];
        $remaining = $quantity;
        $batches = DB::table('ops.batches')->where('product_id', $product)->orderBy('expiry_date')->orderBy('received_at')->orderBy('id')->get();
        foreach ($batches as $batch) {
            foreach (DB::table('ops.positions')->where('batch_id', $batch->id)->orderBy('location_id')->get() as $position) {
                $location = DB::table('ops.locations')->find($position->location_id);
                if (! $this->stock->eligible($batch, $location, $date)) {
                    continue;
                }
                $available = $position->qty - $this->stock->reserved($batch->id, $location->id);
                $take = min($remaining, $available);
                if ($take > 0) {
                    $lines[] = ['batch_id' => $batch->id, 'location_id' => $location->id, 'qty' => $take];
                    $remaining -= $take;
                }
                if ($remaining === 0) {
                    return $lines;
                }
            }
        }
        abort(409, 'Insufficient eligible stock. Nothing reserved.');
    }
}
