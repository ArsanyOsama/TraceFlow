<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StockQuery
{
    public function reserved(string $batch, string $location): int
    {
        return (int) DB::table('ops.allocations')->where(['batch_id' => $batch, 'location_id' => $location, 'state' => 'RESERVED'])->sum('qty');
    }

    public function eligible(object $batch, object $location, ?string $date = null): bool
    {
        $date = $date ?? now('Africa/Cairo')->toDateString();

        return $location->active && $location->kind === 'NORMAL' && $batch->expiry_date >= $date && ! DB::table('ops.holds')->where('batch_id', $batch->id)->whereNull('released_at')->exists();
    }

    public function balances(): array
    {
        // Aggregate before joining: multiple holds must never multiply stock or reservations.
        $reservations = DB::table('ops.allocations')
            ->select('batch_id', 'location_id')->selectRaw('SUM(qty) AS reserved')
            ->where('state', 'RESERVED')->groupBy('batch_id', 'location_id');
        $holds = DB::table('ops.holds')->select('batch_id')
            ->whereNull('released_at')->groupBy('batch_id');
        $today = now('Africa/Cairo')->toDateString();
        $warningDate = now('Africa/Cairo')->addDays(config('traceflow.expiry_warning_days'))->toDateString();

        return DB::table('ops.positions as p')
            ->join('ops.batches as b', 'b.id', '=', 'p.batch_id')
            ->join('ops.locations as l', 'l.id', '=', 'p.location_id')
            ->leftJoinSub($reservations, 'r', function ($join) {
                $join->on('r.batch_id', '=', 'p.batch_id')->on('r.location_id', '=', 'p.location_id');
            })
            ->leftJoinSub($holds, 'h', 'h.batch_id', '=', 'p.batch_id')
            ->select('p.batch_id', 'p.location_id', 'p.qty', 'b.product_id',
                'b.supplier_lot as lot', 'b.expiry_date', 'b.version',
                'l.name as location', 'l.kind', 'l.active')
            ->selectRaw('COALESCE(r.reserved, 0) AS reserved, (h.batch_id IS NOT NULL) AS held')
            ->orderBy('p.batch_id')->orderBy('p.location_id')->get()
            ->map(function ($row) use ($today, $warningDate) {
                $held = (bool) $row->held;
                $expired = $row->expiry_date < $today;
                $near = ! $expired && $row->expiry_date <= $warningDate;
                $reserved = (int) $row->reserved;
                $eligible = $row->active && $row->kind === 'NORMAL' && ! $expired && ! $held;
                $available = $eligible ? (int) $row->qty - $reserved : 0;
                $status = $row->kind === 'QUARANTINE' ? 'QUARANTINE' : ($held ? 'HELD' : ($expired ? 'EXPIRED' : ($near ? 'NEAR_EXPIRY' : ($available === 0 && $reserved > 0 ? 'RESERVED' : 'AVAILABLE'))));

                return [...(array) $row, 'qty' => (int) $row->qty, 'version' => (int) $row->version,
                    'status' => $status, 'held' => $held, 'expired' => $expired, 'near_expiry' => $near,
                    'reserved' => $reserved, 'eligible' => $eligible, 'available' => $available];
            })->all();
    }
}
