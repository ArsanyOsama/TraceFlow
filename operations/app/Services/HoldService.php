<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class HoldService
{
    public function __construct(private StockCommand $commands) {}

    public function apply(array $data, string $actor): array
    {
        return $this->commands->execute('hold.apply', $data, $actor, function () use ($data) {
            $old = DB::table('ops.holds')->where('case_id', $data['case_id'])->first();
            abort_if($old, 409, 'Case already has a hold; reconcile by status.');
            $requests = DB::table('ops.allocations')->where(['batch_id' => $data['batch_id'], 'state' => 'RESERVED'])->pluck('dispatch_id')->unique()->sort()->values();
            foreach ($requests as $id) {
                DB::table('ops.allocations')->where(['dispatch_id' => $id, 'state' => 'RESERVED'])->update(['state' => 'RELEASED']);
                DB::table('ops.dispatches')->where('id', $id)->update(['state' => 'NEW', 'version' => DB::raw('version+1')]);
            }
            $effective = now()->utc()->format('Y-m-d\TH:i:s.u\Z');
            DB::table('ops.holds')->insert(['case_id' => $data['case_id'], 'batch_id' => $data['batch_id'], 'reason' => $data['reason'], 'effective_at' => $effective]);
            DB::table('ops.batches')->where('id', $data['batch_id'])->increment('version');

            return ['id' => $data['case_id'], 'status' => 'ACTIVE', 'effective_at' => $effective, 'affected_requests' => $requests->all()];
        });
    }

    public function release(string $case, array $data, string $actor): array
    {
        return $this->commands->execute('hold.release', [...$data, 'case_id' => $case], $actor, function () use ($case) {
            $hold = DB::table('ops.holds')->where('case_id', $case)->first();
            abort_unless($hold, 404);
            abort_if($hold->released_at, 409, 'Hold already released.');
            DB::table('ops.holds')->where('case_id', $case)->update(['released_at' => now()]);
            DB::table('ops.batches')->where('id', $hold->batch_id)->increment('version');

            return ['id' => $case, 'status' => 'RELEASED'];
        });
    }
}
