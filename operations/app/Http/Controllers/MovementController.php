<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Services\TransferService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovementController extends Controller
{
    public function transfer(TransferRequest $r, TransferService $s)
    {
        return $s->transfer($r->validated(), $r->attributes->get('identity')['id']);
    }

    public function compensate(Request $r, TransferService $s)
    {
        return $s->compensate($r->validate(['request_id' => 'required|uuid', 'movement_id' => 'required|uuid', 'reason' => 'required|string|max:2000']), $r->attributes->get('identity')['id']);
    }

    public function index()
    {
        return ['data' => DB::table('ops.movements')->orderByDesc('at')->limit(250)->get()];
    }
}
