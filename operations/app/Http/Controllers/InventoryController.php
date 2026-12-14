<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReceiptRequest;
use App\Services\ReceiptService;
use App\Services\StockQuery;

class InventoryController extends Controller
{
    public function receive(ReceiptRequest $r, ReceiptService $service)
    {
        return $service->receive($r->validated(), $r->attributes->get('identity')['id']);
    }

    public function index(StockQuery $query)
    {
        return ['data' => $query->balances()];
    }
}
