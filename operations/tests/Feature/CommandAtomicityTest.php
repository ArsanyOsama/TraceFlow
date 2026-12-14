<?php

namespace Tests\Feature;

use App\Services\DispatchService;
use App\Services\HoldService;
use App\Services\ReceiptService;
use App\Services\ReturnService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommandAtomicityTest extends TestCase
{
    use DatabaseTransactions;

    public static function commands(): array
    {
        return array_map(fn ($name) => [$name], ['receipt', 'reserve', 'dispatch', 'hold', 'return']);
    }

    private function snapshot(): array
    {
        $state = [];
        foreach (['batches', 'positions', 'dispatches', 'allocations', 'holds', 'movements', 'commands', 'audit'] as $table) {
            $query = DB::table('ops.'.$table);
            if ($table === 'positions') {
                $query->orderBy('batch_id')->orderBy('location_id');
            } else {
                $query->orderBy($table === 'holds' ? 'case_id' : ($table === 'commands' ? 'request_id' : 'id'));
            }
            $state[$table] = $query->get()->toJson();
        }

        return $state;
    }

    #[DataProvider('commands')]
    public function test_business_command_rolls_back_all_projection_history_and_receipt_writes(string $command): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T12:00:00+02:00'));
        $id = fn () => (string) Str::uuid();
        $actor = DB::table('identity.users')->where('email', 'manager@traceflow.test')->value('id');
        $product = $id();
        $supplier = $id();
        $destination = $id();
        $normal = $id();
        $quarantine = $id();
        DB::table('ops.products')->insert(['id' => $product, 'sku' => $id(), 'name' => 'Atomicity fixture', 'unit' => 'box']);
        DB::table('ops.partners')->insert([['id' => $supplier, 'name' => 'Supplier', 'role' => 'SUPPLIER'], ['id' => $destination, 'name' => 'Destination', 'role' => 'DESTINATION']]);
        DB::table('ops.locations')->insert([['id' => $normal, 'name' => $id(), 'kind' => 'NORMAL'], ['id' => $quarantine, 'name' => $id(), 'kind' => 'QUARANTINE']]);
        $receipt = ['request_id' => $id(), 'product_id' => $product, 'supplier_id' => $supplier, 'supplier_lot' => 'FAULT-LOT', 'expiry_date' => '2027-12-31', 'location_id' => $normal, 'qty' => 10];
        $batch = app(ReceiptService::class)->receive($receipt, $actor)['id'];
        $dispatch = app(DispatchService::class)->create(['request_id' => $id(), 'product_id' => $product, 'destination_id' => $destination, 'qty' => 3, 'planned_dispatch_date' => '2026-12-14'], $actor);
        if (in_array($command, ['dispatch', 'hold', 'return'])) {
            app(DispatchService::class)->transition($dispatch['id'], 'reserve', ['request_id' => $id(), 'expected_version' => 1], $actor);
        }
        $case = $id();
        if ($command === 'return') {
            app(DispatchService::class)->transition($dispatch['id'], 'confirm', ['request_id' => $id(), 'expected_version' => 2], $actor);
            app(HoldService::class)->apply(['request_id' => $id(), 'case_id' => $case, 'batch_id' => $batch, 'reason' => 'Return fixture'], $actor);
        }
        $request = $id();
        $work = match ($command) {
            'receipt' => fn () => app(ReceiptService::class)->receive([...$receipt, 'request_id' => $request, 'qty' => 1], $actor),
            'reserve' => fn () => app(DispatchService::class)->transition($dispatch['id'], 'reserve', ['request_id' => $request, 'expected_version' => 1], $actor),
            'dispatch' => fn () => app(DispatchService::class)->transition($dispatch['id'], 'confirm', ['request_id' => $request, 'expected_version' => 2], $actor),
            'hold' => fn () => app(HoldService::class)->apply(['request_id' => $request, 'case_id' => $case, 'batch_id' => $batch, 'reason' => 'Injected failure test'], $actor),
            'return' => fn () => app(ReturnService::class)->verify(['request_id' => $request, 'case_id' => $case, 'allocation_id' => DB::table('ops.allocations')->where('dispatch_id', $dispatch['id'])->value('id'), 'location_id' => $quarantine, 'qty' => 1], $actor),
        };
        $before = $this->snapshot();
        $connection = DB::connection();
        $original = $connection->getEventDispatcher();
        $events = new Dispatcher($this->app);
        $connection->setEventDispatcher($events);
        $events->listen(QueryExecuted::class, function ($query) {
            // Fail after the real business writes and command receipt, before commit.
            if (str_contains(strtolower($query->sql), 'insert into "ops"."audit"')) {
                throw new \RuntimeException('Injected post-write audit fault');
            }
        });
        try {
            try {
                $work();
                $this->fail('Expected injected fault');
            } catch (\RuntimeException $e) {
                $this->assertSame('Injected post-write audit fault', $e->getMessage());
            }
        } finally {
            $connection->setEventDispatcher($original);
            $this->travelBack();
        }
        $this->assertSame($before, $this->snapshot(), $command.' must roll back all eight affected tables');
        $this->assertFalse(DB::table('ops.commands')->where('request_id',$request)->exists());
    }
}
