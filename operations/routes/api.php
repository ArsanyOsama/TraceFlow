<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\QualityGatewayController;
use Illuminate\Support\Facades\Route;

Route::post('identity/login', [IdentityController::class, 'login'])->middleware('throttle:10,1');
Route::middleware('identity')->group(function () {
    Route::get('identity/me', [IdentityController::class, 'me']);
    Route::get('identity/introspect', [IdentityController::class, 'me'])->middleware('service');
    Route::post('identity/logout', [IdentityController::class, 'logout']);
    Route::post('identity/password', [IdentityController::class, 'password']);
    Route::get('users', [IdentityController::class, 'users'])->middleware('role:admin');
    Route::post('users', [IdentityController::class, 'createUser'])->middleware('role:admin');
    Route::put('users/{id}', [IdentityController::class, 'updateUser'])->whereUuid('id')->middleware('role:admin');
    Route::get('catalog/{kind}', [CatalogController::class, 'index'])->middleware('role:operator,manager,quality');
    Route::post('catalog/{kind}', [CatalogController::class, 'store'])->middleware('role:manager');
    Route::put('catalog/{kind}/{id}', [CatalogController::class, 'update'])->whereUuid('id')->middleware('role:manager');
    Route::delete('catalog/{kind}/{id}', [CatalogController::class, 'destroy'])->whereUuid('id')->middleware('role:manager');
    Route::get('stock', [InventoryController::class, 'index'])->middleware('role:operator,manager,quality');
    Route::post('receipts', [InventoryController::class, 'receive'])->middleware('role:operator,manager');
    Route::get('dispatches', [DispatchController::class, 'index'])->middleware('role:operator,manager');
    Route::post('dispatches', [DispatchController::class, 'store'])->middleware('role:operator,manager');
    Route::post('dispatches/{id}/{action}', [DispatchController::class, 'transition'])->whereUuid('id')->whereIn('action', ['reserve', 'cancel', 'confirm'])->middleware('role:operator,manager');
});

Route::middleware(['identity', 'role:operator,manager'])->group(function () {
    Route::post('transfers', [MovementController::class, 'transfer']);
    Route::get('movements', [MovementController::class, 'index']);
});
Route::post('compensations', [MovementController::class, 'compensate'])->middleware(['identity', 'role:manager']);
Route::middleware(['identity', 'role:quality', 'service'])->group(function () {
    Route::post('holds', [QualityGatewayController::class, 'hold']);
    Route::get('holds/{id}', [QualityGatewayController::class, 'status'])->whereUuid('id');
    Route::post('holds/{id}/release', [QualityGatewayController::class, 'release'])->whereUuid('id');
    Route::get('trace/{batch}', [QualityGatewayController::class, 'trace'])->whereUuid('batch');
    Route::post('returns', [QualityGatewayController::class, 'verifyReturn']);
});
