<?php

namespace App\Http\Controllers;

use App\Http\Requests\DispatchRequest;
use App\Services\DispatchService;
use Illuminate\Support\Facades\DB;

class DispatchController extends Controller
{
    public function index()
    {
        return ['data' => DB::table('ops.dispatches')->orderBy('id')->get(), 'allocations' => DB::table('ops.allocations')->get()];
    }

    public function store(DispatchRequest $r, DispatchService $service)
    {
        return $service->create($r->validated(), $r->attributes->get('identity')['id']);
    }

    public function transition(DispatchRequest $r, DispatchService $service, string $id, string $action)
    {
        return $service->transition($id, $action, $r->validated(), $r->attributes->get('identity')['id']);
    }
}
