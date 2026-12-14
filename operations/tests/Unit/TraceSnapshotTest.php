<?php

namespace Tests\Unit;

use App\Services\TraceSnapshot;
use PHPUnit\Framework\TestCase;

class TraceSnapshotTest extends TestCase
{
    public function test_snapshot_cannot_be_modified_and_has_no_mutable_references(): void
    {
        $input = [['shipped' => 35]];
        $snapshot = new TraceSnapshot('batch', '2026-12-14T10:00:00Z', $input, []);
        $input[0]['shipped'] = 999;
        $copy = $snapshot->toArray();
        $copy['historical_shipments'][0]['shipped'] = 888;
        $this->assertSame(35, $snapshot->toArray()['historical_shipments'][0]['shipped']);
        $this->expectException(\Error::class);
        $snapshot->json = 'changed';
    }
}
