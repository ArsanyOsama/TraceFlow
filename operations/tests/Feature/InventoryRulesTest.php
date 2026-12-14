<?php

namespace Tests\Feature;

use App\Services\DispatchService;
use App\Services\HoldService;
use App\Services\ReceiptService;
use App\Services\StockQuery;
use App\Services\TransferService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class InventoryRulesTest extends TestCase
{
    use DatabaseTransactions;

    private function id(): string
    {
        return (string) Str::uuid();
    }

    private function fixture(): array
    {
        $this->travelTo(Carbon::parse('2026-12-14T12:00:00+02:00'));
        $actor = DB::table('identity.users')->where('email', 'manager@traceflow.test')->value('id');
        $product = $this->id();
        $supplier = $this->id();
        $destination = $this->id();
        $normal = $this->id();
        $second = $this->id();
        DB::table('ops.products')->insert(['id' => $product, 'sku' => $this->id(), 'name' => 'Inventory test', 'unit' => 'box']);
        DB::table('ops.partners')->insert([['id' => $supplier, 'name' => 'Supplier', 'role' => 'SUPPLIER'], ['id' => $destination, 'name' => 'Destination', 'role' => 'DESTINATION']]);
        DB::table('ops.locations')->insert([['id' => $normal, 'name' => $this->id(), 'kind' => 'NORMAL'], ['id' => $second, 'name' => $this->id(), 'kind' => 'NORMAL']]);
        $receipts = [];
        foreach (['2027-01-01', '2027-02-01'] as $expiry) {
            $receipts[] = app(ReceiptService::class)->receive(['request_id' => $this->id(), 'product_id' => $product, 'supplier_id' => $supplier, 'supplier_lot' => $this->id(), 'expiry_date' => $expiry, 'location_id' => $normal, 'qty' => 10], $actor);
        }

        return compact('actor', 'product', 'supplier', 'destination', 'normal', 'second', 'receipts');
    }

    private function order(array $f, int $qty): array
    {
        return app(DispatchService::class)->create(['request_id' => $this->id(), 'product_id' => $f['product'], 'destination_id' => $f['destination'], 'qty' => $qty, 'planned_dispatch_date' => '2026-12-14'], $f['actor']);
    }

    public function test_transfer_conserves_total_and_compensation_preserves_history(): void
    {
        $f = $this->fixture();
        $batch = $f['receipts'][0]['id'];
        $transfer = app(TransferService::class)->transfer(['request_id' => $this->id(), 'batch_id' => $batch, 'expected_version' => 2, 'from_location' => $f['normal'], 'to_location' => $f['second'], 'qty' => 4], $f['actor']);
        $this->assertSame(10, (int) DB::table('ops.positions')->where('batch_id', $batch)->sum('qty'));
        $this->assertSame(4, DB::table('ops.positions')->where(['batch_id' => $batch, 'location_id' => $f['second']])->value('qty'));
        $correction = app(TransferService::class)->compensate(['request_id' => $this->id(), 'movement_id' => $transfer['id'], 'reason' => 'Synthetic mistaken destination'], $f['actor']);
        $this->assertSame($transfer['id'], $correction['reverses_id']);
        $this->assertSame('TRANSFER', DB::table('ops.movements')->where('id', $transfer['id'])->value('kind'));
        $this->assertSame(10, DB::table('ops.positions')->where(['batch_id' => $batch, 'location_id' => $f['normal']])->value('qty'));
    }

    public function test_hold_releases_entire_multi_batch_reservation_and_blocks_stale_dispatch(): void
    {
        $f = $this->fixture();
        $order = $this->order($f, 15);
        app(DispatchService::class)->transition($order['id'], 'reserve', ['request_id' => $this->id(), 'expected_version' => 1], $f['actor']);
        $hold = ['request_id' => $this->id(), 'case_id' => $this->id(), 'batch_id' => $f['receipts'][0]['id'], 'reason' => 'Synthetic hold'];
        app(HoldService::class)->apply($hold, $f['actor']);
        $this->assertSame('NEW', DB::table('ops.dispatches')->where('id', $order['id'])->value('state'));
        $this->assertSame(0, DB::table('ops.allocations')->where(['dispatch_id' => $order['id'], 'state' => 'RESERVED'])->count());
        $this->assertSame(10, collect(app(StockQuery::class)->balances())->where('batch_id', $f['receipts'][1]['id'])->sum('available'));
        $this->expectException(HttpException::class);
        app(DispatchService::class)->transition($order['id'], 'confirm', ['request_id' => $this->id(), 'expected_version' => 2], $f['actor']);
    }

    public function test_cancel_releases_reservation_without_changing_on_hand(): void
    {
        $f = $this->fixture();
        $order = $this->order($f, 12);
        app(DispatchService::class)->transition($order['id'], 'reserve', ['request_id' => $this->id(), 'expected_version' => 1], $f['actor']);
        app(DispatchService::class)->transition($order['id'], 'cancel', ['request_id' => $this->id(), 'expected_version' => 2], $f['actor']);
        $this->assertSame(20, (int) DB::table('ops.positions')->whereIn('batch_id', array_column($f['receipts'], 'id'))->sum('qty'));
        $this->assertSame(0, DB::table('ops.allocations')->where(['dispatch_id' => $order['id'], 'state' => 'RESERVED'])->count());
    }

    public function test_posted_movement_cannot_be_edited_in_database(): void
    {
        $f = $this->fixture();
        $this->expectException(QueryException::class);
        DB::table('ops.movements')->where('id', $f['receipts'][0]['movement_id'])->update(['qty' => 99]);
    }
}
