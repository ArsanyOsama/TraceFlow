<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogRequest;
use App\Services\CatalogService;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    public function index(CatalogService $service, string $kind)
    {
        return ['data' => DB::table($service->table($kind))->orderBy('name')->get()];
    }

    public function store(CatalogRequest $r, CatalogService $service, string $kind)
    {
        return $service->save($kind, $r->validated(), $r->attributes->get('identity')['id']);
    }

    public function update(CatalogRequest $r, CatalogService $service, string $kind, string $id)
    {
        return $service->save($kind, $r->validated(), $r->attributes->get('identity')['id'], $id);
    }

    public function destroy(CatalogRequest $r, CatalogService $service, string $kind, string $id)
    {
        return $service->remove($kind, $id, $r->validated(), $r->attributes->get('identity')['id']);
    }
}
