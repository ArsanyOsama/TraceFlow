<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DispatchService
{
    public function __construct(private StockCommand $commands, private FefoAllocator $allocator, private StockQuery $stock) {}

    public function create(array $data, string $actor): array
    {
        return $this->commands->execute('dispatch.create', $data, $actor, function () use ($data) {
            $product = DB::table('ops.products')->find($data['product_id']);
            abort_unless($product && $product->active, 422, 'Active product required.');
            $partner = DB::table('ops.partners')->find($data['destination_id']);
            abort_unless($partner && $partner->active && in_array($partner->role, ['DESTINATION', 'BOTH']), 422, 'Destination required.');
            abort_if($data['planned_dispatch_date'] < now('Africa/Cairo')->toDateString(), 422, 'Dispatch date cannot be in the past.');
            $id = (string) Str::uuid();
            DB::table('ops.dispatches')->insert(['id' => $id, 'product_id' => $data['product_id'], 'destination_id' => $data['destination_id'], 'qty' => $data['qty'], 'planned_dispatch_date' => $data['planned_dispatch_date']]);

            return ['id' => $id, 'state' => 'NEW', 'version' => 1];
        });
    }

    public function transition(string $id, string $action, array $data, string $actor): array
    {
        return $this->commands->execute('dispatch.'.$action, [...$data, 'dispatch_id' => $id], $actor, function () use ($id, $action, $data, $actor) {
            $order = DB::table('ops.dispatches')->lockForUpdate()->find($id);
            abort_unless($order, 404);
            abort_unless($order->version === $data['expected_version'], 409, 'Stale request version. Refresh first.');
            if ($action === 'reserve') {
                abort_unless($order->state === 'NEW', 409, 'Only NEW requests can reserve.');
                abort_if($order->planned_dispatch_date < now('Africa/Cairo')->toDateString(), 422, 'Planned date is now in the past.');
                // Delegation: allocator owns selection, this service owns the request transition.
                foreach ($this->allocator->allocate($order->product_id, $order->qty, $order->planned_dispatch_date) as $line) {
                    DB::table('ops.allocations')->insert(['id' => (string) Str::uuid(), 'dispatch_id' => $id, ...$line, 'state' => 'RESERVED']);
                }
                $state = 'RESERVED';
            } elseif ($action === 'cancel') {
                abort_unless(in_array($order->state, ['NEW', 'RESERVED']), 409, 'Cannot cancel a dispatched request.');
                DB::table('ops.allocations')->where(['dispatch_id' => $id, 'state' => 'RESERVED'])->update(['state' => 'RELEASED']);
                $state = 'CANCELLED';
            } else {
                abort_unless($action === 'confirm' && $order->state === 'RESERVED', 409, 'Reserve before dispatch.');
                $lines = DB::table('ops.allocations')->where(['dispatch_id' => $id, 'state' => 'RESERVED'])->get();
                abort_unless((int) $lines->sum('qty') === $order->qty, 409, 'Reservation is incomplete.');
                foreach ($lines as $line) {
                    $batch = DB::table('ops.batches')->find($line->batch_id);
                    $location = DB::table('ops.locations')->find($line->location_id);
                    $date = max(now('Africa/Cairo')->toDateString(), $order->planned_dispatch_date);
                    abort_unless($this->stock->eligible($batch, $location, $date), 409, 'Batch is held, expired or quarantined.');
                    $position = DB::table('ops.positions')->where(['batch_id' => $line->batch_id, 'location_id' => $line->location_id]);
                    abort_unless($position->value('qty') >= $line->qty, 409, 'Insufficient on-hand.');
                    $position->decrement('qty', $line->qty);
                    DB::table('ops.movements')->insert(['id' => (string) Str::uuid(), 'batch_id' => $line->batch_id, 'kind' => 'DISPATCH', 'from_location' => $line->location_id, 'qty' => $line->qty, 'allocation_id' => $line->id, 'actor' => $actor, 'request_id' => $data['request_id']]);
                    DB::table('ops.allocations')->where('id', $line->id)->update(['state' => 'SHIPPED', 'shipped_at' => now()]);
                    DB::table('ops.batches')->where('id', $batch->id)->increment('version');
                } $state = 'DISPATCHED';
            }
            DB::table('ops.dispatches')->where('id', $id)->update(['state' => $state, 'version' => $order->version + 1]);

            return ['id' => $id, 'state' => $state, 'version' => $order->version + 1];
        });
    }
}
