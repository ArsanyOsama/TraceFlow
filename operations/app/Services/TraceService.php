<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class TraceService
{
    public function __construct(private StockQuery $stock) {}

    public function snapshot(string $batch, string $asOf): TraceSnapshot
    {
        abort_unless(DB::table('ops.batches')->where('id', $batch)->exists(), 404);
        $shipments = DB::table('ops.allocations as a')->join('ops.dispatches as d', 'd.id', '=', 'a.dispatch_id')->join('ops.partners as p', 'p.id', '=', 'd.destination_id')
            ->where('a.batch_id', $batch)->where('a.state', 'SHIPPED')->where('a.shipped_at', '<=', $asOf)
            ->select('a.id as allocation_id', 'd.destination_id', 'p.name as destination', 'a.qty as shipped', 'a.shipped_at')->orderBy('a.id')->get()->map(function ($line) {
                return [...(array) $line, 'returned_verified' => (int) DB::table('ops.movements')->where(['kind' => 'RETURN', 'allocation_id' => $line->allocation_id])->sum('qty')];
            })->all();
        $current = array_values(array_filter($this->stock->balances(), fn ($p) => $p['batch_id'] === $batch));

        return new TraceSnapshot($batch, $asOf, $shipments, $current);
    }
}
