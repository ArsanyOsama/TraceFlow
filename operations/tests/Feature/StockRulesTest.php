<?php

namespace Tests\Feature;

use App\Services\FefoAllocator;
use App\Services\StockCommand;
use App\Services\StockQuery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StockRulesTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $id = fn () => (string) Str::uuid();
        $product = $id();
        $supplier = $id();
        $normal = $id();
        $quarantine = $id();
        $early = $id();
        $late = $id();
        DB::table('ops.products')->insert(['id' => $product, 'sku' => $id(), 'name' => 'Testing product', 'unit' => 'box']);
        DB::table('ops.partners')->insert(['id' => $supplier, 'name' => 'Testing supplier', 'role' => 'SUPPLIER']);
        DB::table('ops.locations')->insert([['id' => $normal, 'name' => $id(), 'kind' => 'NORMAL'], ['id' => $quarantine, 'name' => $id(), 'kind' => 'QUARANTINE']]);
        foreach ([[$early, '2027-01-01'], [$late, '2027-02-01']] as [$batch,$expiry]) {
            DB::table('ops.batches')->insert(['id' => $batch, 'product_id' => $product, 'supplier_id' => $supplier, 'supplier_lot' => $id(), 'expiry_date' => $expiry]);
            DB::table('ops.positions')->insert(['batch_id' => $batch, 'location_id' => $normal, 'qty' => 10]);
        }

        return compact('product', 'supplier', 'normal', 'quarantine', 'early', 'late');
    }

    public function test_fefo_uses_earliest_expiry_and_full_allocation(): void
    {
        $f = $this->fixture();
        $lines = app(FefoAllocator::class)->allocate($f['product'], 15, '2026-12-14');
        $this->assertSame($f['early'], $lines[0]['batch_id']);
        $this->assertSame(10, $lines[0]['qty']);
        $this->assertSame(5, $lines[1]['qty']);
    }

    public function test_expiry_day_is_allowed_but_next_day_and_quarantine_are_not(): void
    {
        $f = $this->fixture();
        $batch = DB::table('ops.batches')->find($f['early']);
        $normal = DB::table('ops.locations')->find($f['normal']);
        $q = DB::table('ops.locations')->find($f['quarantine']);
        $stock = app(StockQuery::class);
        $this->assertTrue($stock->eligible($batch, $normal, '2027-01-01'));
        $this->assertFalse($stock->eligible($batch, $normal, '2027-01-02'));
        $this->assertFalse($stock->eligible($batch, $q, '2026-12-14'));
    }

    public function test_multiple_holds_require_all_to_be_released(): void
    {
        $f = $this->fixture();
        $ids = [(string) Str::uuid(), (string) Str::uuid()];
        foreach ($ids as $id) {
            DB::table('ops.holds')->insert(['case_id' => $id, 'batch_id' => $f['early'], 'reason' => 'Test']);
        }
        DB::table('ops.holds')->where('case_id', $ids[0])->update(['released_at' => now()]);
        $this->assertFalse(app(StockQuery::class)->eligible(DB::table('ops.batches')->find($f['early']), DB::table('ops.locations')->find($f['normal']), '2026-12-14'));
    }

    public function test_command_failure_rolls_back_work_and_receipt(): void
    {
        $f = $this->fixture();
        $request = (string) Str::uuid();
        $actor = (string) Str::uuid();
        try {
            app(StockCommand::class)->execute('fault-injection', ['request_id' => $request], $actor, function () use ($f) {
                DB::table('ops.positions')->where('batch_id', $f['early'])->increment('qty', 7);
                throw new \RuntimeException('Injected fault');
            });
            $this->fail('Expected fault');
        } catch (\RuntimeException $e) {
            $this->assertSame('Injected fault', $e->getMessage());
        }
        $this->assertSame(10, DB::table('ops.positions')->where('batch_id', $f['early'])->value('qty'));
        $this->assertFalse(DB::table('ops.commands')->where('request_id', $request)->exists());
    }

    public function test_quality_database_role_cannot_read_or_modify_operations(): void
    {
        $pdo = new \PDO('pgsql:host=127.0.0.1;port=55432;dbname=traceflow', 'tf_quality', 'local-quality-only');
        $this->expectException(\PDOException::class);
        $pdo->query('SELECT * FROM ops.positions');
    }

    public function test_insufficient_allocation_does_not_create_partial_reservations(): void
    {
        $f = $this->fixture();
        $this->expectException(HttpException::class);
        try {
            app(FefoAllocator::class)->allocate($f['product'], 21, '2026-12-14');
        } finally {
            $this->assertSame(0, DB::table('ops.allocations')->whereIn('batch_id', [$f['early'], $f['late']])->count());
        }
    }

    public function test_twenty_identical_commands_have_one_receipt_and_one_audit_event(): void
    {
        $request = (string) Str::uuid();
        $actor = (string) Str::uuid();
        $calls = 0;
        for ($i = 0; $i < 20; $i++) {
            app(StockCommand::class)->execute('repeat-test', ['request_id' => $request], $actor, function () use (&$calls) {
                $calls++;

                return ['id' => (string) Str::uuid()];
            });
        }
        $this->assertSame(1, $calls);
        $this->assertSame(1, DB::table('ops.commands')->where('request_id', $request)->count());
        $this->assertSame(1, DB::table('ops.audit')->where('request_id', $request)->count());
    }
}
