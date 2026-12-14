<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferService
{
    public function __construct(private StockCommand $commands, private StockQuery $stock) {}

    public function transfer(array $data, string $actor): array
    {
        return $this->commands->execute('transfer', $data, $actor, function () use ($data, $actor) {
            $batch = DB::table('ops.batches')->find($data['batch_id']);
            abort_unless($batch, 404);
            abort_unless($batch->version === $data['expected_version'], 409, 'Stale batch version.');
            $from = DB::table('ops.locations')->find($data['from_location']);
            $to = DB::table('ops.locations')->find($data['to_location']);
            abort_unless($this->stock->eligible($batch, $from) && $to->active && $to->kind === 'NORMAL', 409, 'Transfer only available normal stock. Quarantine recovery requires policy review.');
            $position = DB::table('ops.positions')->where(['batch_id' => $batch->id, 'location_id' => $from->id]);
            abort_if((int) $position->value('qty') - $this->stock->reserved($batch->id, $from->id) < $data['qty'], 409, 'Insufficient unreserved stock.');
            $position->decrement('qty', $data['qty']);
            DB::table('ops.positions')->insertOrIgnore(['batch_id' => $batch->id, 'location_id' => $to->id, 'qty' => 0]);
            DB::table('ops.positions')->where(['batch_id' => $batch->id, 'location_id' => $to->id])->increment('qty', $data['qty']);
            $id = (string) Str::uuid();
            DB::table('ops.movements')->insert(['id' => $id, 'batch_id' => $batch->id, 'kind' => 'TRANSFER', 'from_location' => $from->id, 'to_location' => $to->id, 'qty' => $data['qty'], 'actor' => $actor, 'request_id' => $data['request_id']]);
            DB::table('ops.batches')->where('id', $batch->id)->increment('version');

            return ['id' => $id, 'batch_id' => $batch->id];
        });
    }

    public function compensate(array $data, string $actor): array
    {
        return $this->commands->execute('compensate', $data, $actor, function () use ($data, $actor) {
            $movement = DB::table('ops.movements')->find($data['movement_id']);
            abort_unless($movement, 404);
            abort_unless(in_array($movement->kind, ['RECEIPT', 'TRANSFER']), 409, 'Only receipt/transfer compensation supported; use verified return for shipments.');
            abort_if(DB::table('ops.movements')->where('reverses_id', $movement->id)->exists(), 409, 'Already compensated.');
            $position = DB::table('ops.positions')->where(['batch_id' => $movement->batch_id, 'location_id' => $movement->to_location]);
            abort_if((int) $position->value('qty') - $this->stock->reserved($movement->batch_id, $movement->to_location) < $movement->qty, 409, 'Compensation would break stock/reservations.');
            $position->decrement('qty', $movement->qty);
            if ($movement->from_location) {
                DB::table('ops.positions')->where(['batch_id' => $movement->batch_id, 'location_id' => $movement->from_location])->increment('qty', $movement->qty);
            }
            $id = (string) Str::uuid();
            DB::table('ops.movements')->insert(['id' => $id, 'batch_id' => $movement->batch_id, 'kind' => 'COMPENSATION', 'from_location' => $movement->to_location, 'to_location' => $movement->from_location, 'qty' => $movement->qty, 'reverses_id' => $movement->id, 'reason' => $data['reason'], 'actor' => $actor, 'request_id' => $data['request_id']]);
            DB::table('ops.batches')->where('id', $movement->batch_id)->increment('version');

            return ['id' => $id, 'reverses_id' => $movement->id];
        });
    }
}
