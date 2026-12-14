<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReturnService
{
    public function __construct(private StockCommand $commands) {}

    public function verify(array $data, string $actor): array
    {
        return $this->commands->execute('return.verify', $data, $actor, function () use ($data, $actor) {
            $line = DB::table('ops.allocations')->find($data['allocation_id']);
            abort_unless($line && $line->state === 'SHIPPED', 422, 'Dispatched allocation required.');
            $hold = DB::table('ops.holds')->where('case_id', $data['case_id'])->first();
            abort_unless($hold && $hold->batch_id === $line->batch_id && $line->shipped_at <= $hold->effective_at, 422, 'Allocation does not belong to this case impact.');
            $location = DB::table('ops.locations')->find($data['location_id']);
            abort_unless($location && $location->active && $location->kind === 'QUARANTINE', 422, 'Returns must enter quarantine.');
            $returned = (int) DB::table('ops.movements')->where(['kind' => 'RETURN', 'allocation_id' => $line->id])->sum('qty');
            abort_if($returned + $data['qty'] > $line->qty, 409, 'Return exceeds remaining shipped quantity.');
            DB::table('ops.positions')->insertOrIgnore(['batch_id' => $line->batch_id, 'location_id' => $location->id, 'qty' => 0]);
            DB::table('ops.positions')->where(['batch_id' => $line->batch_id, 'location_id' => $location->id])->increment('qty', $data['qty']);
            $id = (string) Str::uuid();
            DB::table('ops.movements')->insert(['id' => $id, 'batch_id' => $line->batch_id, 'kind' => 'RETURN', 'to_location' => $location->id, 'allocation_id' => $line->id, 'case_id' => $data['case_id'], 'qty' => $data['qty'], 'actor' => $actor, 'request_id' => $data['request_id']]);
            DB::table('ops.batches')->where('id', $line->batch_id)->increment('version');

            return ['id' => $id, 'returned_verified' => $returned + $data['qty'], 'quarantine_location' => $location->id];
        });
    }
}
