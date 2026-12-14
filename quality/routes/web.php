<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('login', [SessionController::class, 'show'])->name('login');
Route::post('login', [SessionController::class, 'login'])->middleware('throttle:10,1');
Route::post('logout', [SessionController::class, 'logout']);
Route::prefix('workspace')->group(base_path('routes/api.php'));
Route::get('/{page?}', [WorkspaceController::class, 'show'])->middleware('identity')->where('page', '[a-z-]+');
