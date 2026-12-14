<?php

namespace App\Http\Controllers;

use App\Services\HoldService;
use App\Services\ReturnService;
use App\Services\TraceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QualityGatewayController extends Controller
{
    public function hold(Request $r, HoldService $service)
    {
        $data = $r->validate(['request_id' => 'required|uuid', 'case_id' => 'required|uuid', 'batch_id' => 'required|uuid|exists:pgsql.ops.batches,id', 'reason' => 'required|string|max:2000']);

        return $service->apply($data, $r->attributes->get('identity')['id']);
    }

    public function status(string $id)
    {
        $hold = DB::table('ops.holds')->where('case_id', $id)->first();
        abort_unless($hold, 404);

        return [...(array) $hold, 'status' => $hold->released_at ? 'RELEASED' : 'ACTIVE'];
    }

    public function release(Request $r, HoldService $service, string $id)
    {
        return $service->release($id, $r->validate(['request_id' => 'required|uuid', 'reason' => 'required|string|max:2000']), $r->attributes->get('identity')['id']);
    }

    public function trace(Request $r, TraceService $service, string $batch)
    {
        $data = $r->validate(['as_of' => 'required|date']);

        return $service->snapshot($batch, $data['as_of'])->toArray();
    }

    public function verifyReturn(Request $r, ReturnService $service)
    {
        $data = $r->validate(['request_id' => 'required|uuid', 'case_id' => 'required|uuid', 'allocation_id' => 'required|uuid', 'location_id' => 'required|uuid', 'qty' => 'required|integer|min:1|max:100000000']);

        return $service->verify($data, $r->attributes->get('identity')['id']);
    }
}
