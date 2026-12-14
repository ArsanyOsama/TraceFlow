<?php
// Codex Windows sandbox reports workspace directories non-writable to PHP although file writes succeed.
// Use this process's permitted temporary directory for generated framework caches only.
if (str_contains(sys_get_temp_dir(), '#!sandbox.')) {
    $runtime = sys_get_temp_dir().'/traceflow-operations';
    foreach (['cache', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'storage/logs'] as $sub) {
        if (!is_dir($runtime.'/'.$sub)) mkdir($runtime.'/'.$sub, 0777, true);
    }
    foreach (['APP_PACKAGES_CACHE'=>$runtime.'/cache/packages.php', 'APP_SERVICES_CACHE'=>$runtime.'/cache/services.php', 'LARAVEL_STORAGE_PATH'=>$runtime.'/storage'] as $key=>$value) {
        putenv($key.'='.$value); $_ENV[$key]=$value; $_SERVER[$key]=$value;
    }
}

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up', then: function () { \Illuminate\Support\Facades\Route::prefix('api/v1')->middleware('api')->group(base_path('routes/api.php')); })
 ->withMiddleware(function(Middleware $m): void { $m->append(App\Http\Middleware\ContractVersion::class); $m->alias(['identity' => App\Http\Middleware\VerifyIdentity::class, 'role' => App\Http\Middleware\RequireRole::class, 'service' => App\Http\Middleware\VerifyService::class]); })
 ->withExceptions(function(Exceptions $e): void { $e->shouldRenderJsonWhen(fn($r) => $r->is('api/*') || $r->expectsJson()); })->create()->addAbsoluteCachePathPrefix('C:');
