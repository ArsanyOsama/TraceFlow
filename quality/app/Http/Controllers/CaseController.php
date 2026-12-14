<?php

namespace App\Http\Controllers;

use App\Services\CaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CaseController extends Controller
{
    private function actor(Request $r): string
    {
        return $r->attributes->get('identity')['id'];
    }

    private function token(Request $r): string
    {
        return $r->attributes->get('user_token');
    }

    public function index()
    {
        return ['data' => DB::table('qrs.cases')->orderBy('id')->get()];
    }

    public function show(string $id)
    {
        $case = DB::table('qrs.cases')->find($id);
        abort_unless($case, 404);

        return ['case' => $case, 'followups' => DB::table('qrs.followups')->where('case_id', $id)->get(), 'events' => DB::table('qrs.case_events')->where('case_id', $id)->orderBy('at')->get()];
    }

    public function store(Request $r, CaseService $s)
    {
        return $s->create($r->validate(['request_id' => 'required|uuid', 'batch_id' => 'required|uuid', 'reason' => 'required|string|max:2000']), $this->actor($r), $this->token($r));
    }

    public function confirm(Request $r, CaseService $s, string $id)
    {
        $d = $r->validate(['expected_version' => 'required|integer|min:1']);

        return $s->confirm($id, $d['expected_version'], $this->actor($r), $this->token($r));
    }

    public function impact(Request $r, CaseService $s, string $id)
    {
        return $s->impact($id, $this->actor($r), $this->token($r));
    }

    public function followup(Request $r, CaseService $s, string $id)
    {
        return $s->followup($id, $r->validate(['request_id' => 'required|uuid', 'expected_version' => 'required|integer|min:1', 'followup_id' => 'required|uuid', 'state' => ['required', Rule::in(['ACKNOWLEDGED', 'RESOLVED'])], 'evidence' => 'required|string|max:2000']), $this->actor($r));
    }

    public function returned(Request $r, CaseService $s, string $id)
    {
        return $s->returned($id, $r->validate(['request_id' => 'required|uuid', 'allocation_id' => 'required|uuid', 'location_id' => 'required|uuid', 'qty' => 'required|integer|min:1|max:100000000']), $this->actor($r), $this->token($r));
    }

    public function close(Request $r, CaseService $s, string $id)
    {
        return $s->close($id, $r->validate(['request_id' => 'required|uuid', 'expected_version' => 'required|integer|min:1', 'reason' => 'required|string|max:2000']), $this->actor($r), $this->token($r));
    }

    public function release(Request $r, CaseService $s, string $id)
    {
        return $s->release($id, $r->validate(['request_id' => 'required|uuid', 'expected_version' => 'required|integer|min:1', 'reason' => 'required|string|max:2000']), $this->actor($r), $this->token($r));
    }
}
