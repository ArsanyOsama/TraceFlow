<?php

use App\Http\Controllers\CaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['identity', 'role:quality'])->group(function () {
    Route::get('identity/me', fn (Request $r) => $r->attributes->get('identity'));
    Route::get('cases', [CaseController::class, 'index']);
    Route::post('cases', [CaseController::class, 'store']);
    Route::get('cases/{id}', [CaseController::class, 'show'])->whereUuid('id');
    foreach (['confirm', 'impact', 'followup', 'returned', 'close', 'release'] as $action) {
        Route::post('cases/{id}/'.$action, [CaseController::class, $action])->whereUuid('id');
    }
});
