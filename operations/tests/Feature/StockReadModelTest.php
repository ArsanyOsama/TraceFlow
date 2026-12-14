<?php

namespace Tests\Feature;

use App\Services\StockQuery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockReadModelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_bulk_balances_do_not_duplicate_stock_for_multiple_holds_or_count_released_reservations(): void
    {
        Carbon::setTestNow('2026-12-14 12:00:00');
        try {
            $id = fn () => (string) Str::uuid();
            $product = $id();
            $partner = $id();
            $normal = $id();
            $quarantine = $id();
            $batch = $id();
            $dispatch = $id();
            DB::table('ops.products')->insert(['id' => $product, 'sku' => $id(), 'name' => 'Read model test', 'unit' => 'box']);
            DB::table('ops.partners')->insert(['id' => $partner, 'name' => 'Test partner', 'role' => 'BOTH']);
            DB::table('ops.locations')->insert([
                ['id' => $normal, 'name' => $id(), 'kind' => 'NORMAL'],
                ['id' => $quarantine, 'name' => $id(), 'kind' => 'QUARANTINE'],
            ]);
            DB::table('ops.batches')->insert(['id' => $batch, 'product_id' => $product, 'supplier_id' => $partner, 'supplier_lot' => $id(), 'expiry_date' => '2027-12-31']);
            DB::table('ops.positions')->insert([
                ['batch_id' => $batch, 'location_id' => $normal, 'qty' => 10],
                ['batch_id' => $batch, 'location_id' => $quarantine, 'qty' => 5],
            ]);
            DB::table('ops.dispatches')->insert(['id' => $dispatch, 'product_id' => $product, 'destination_id' => $partner, 'qty' => 3, 'planned_dispatch_date' => '2026-12-14']);
            DB::table('ops.allocations')->insert([
                ['id' => $id(), 'dispatch_id' => $dispatch, 'batch_id' => $batch, 'location_id' => $normal, 'qty' => 3, 'state' => 'RESERVED'],
                ['id' => $id(), 'dispatch_id' => $dispatch, 'batch_id' => $batch, 'location_id' => $normal, 'qty' => 7, 'state' => 'RELEASED'],
            ]);
            $stock = app(StockQuery::class);
            $rows = collect($stock->balances())->where('batch_id', $batch)->keyBy('location_id');
            $this->assertSame(7, $rows[$normal]['available']);
            $this->assertSame(3, $rows[$normal]['reserved']);
            $this->assertSame(0, $rows[$quarantine]['available']);
            foreach (range(1, 2) as $unused) {
                DB::table('ops.holds')->insert(['case_id' => $id(), 'batch_id' => $batch, 'reason' => 'Independent test hold']);
            }
            DB::flushQueryLog();
            DB::enableQueryLog();
            try {
                $balances = $stock->balances();
                $queries = DB::getQueryLog();
            } finally {
                DB::disableQueryLog();
            }
            $rows = collect($balances)->where('batch_id', $batch)->keyBy('location_id');
            $this->assertCount(1, $queries, 'Balance query count must remain independent of row count.');
            $this->assertCount(2, $rows);
            $this->assertSame(15, $rows->sum('qty'));
            $this->assertSame(3, $rows[$normal]['reserved']);
            $this->assertSame('HELD', $rows[$normal]['status']);
            $this->assertSame('QUARANTINE', $rows[$quarantine]['status']);
            $this->assertSame(0, $rows[$normal]['available']);
        } finally {
            Carbon::setTestNow();
        }
    }
}
