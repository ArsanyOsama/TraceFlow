<?php
$root=dirname(__DIR__);
require $root.'/quality/vendor/autoload.php';
$app=require $root.'/quality/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Factory;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
$results=[];
$cases=[
 ['valid versioned stock','stock',['data'=>[]],'1',null],
 ['valid login envelope','identity/login',['token'=>'synthetic-token','user'=>['id'=>'user','roles'=>['quality'],'must_change_password'=>false]],'1',null],
 ['malformed login envelope rejected','identity/login',['token'=>'synthetic-token'],'1',503],
 ['missing version rejected','stock',['data'=>[]],null,503],
 ['wrong version rejected','stock',['data'=>[]],'2',503],
 ['malformed stock rejected','stock',['data'=>'invalid'],'1',503],
 ['malformed trace rejected','trace/test',['batch_id'=>'b','as_of'=>'date','historical_shipments'=>'bad','current_stock'=>[]],'1',503],
 ['hold without effective time rejected','holds',['status'=>'ACTIVE'],'1',503],
 ['invalid hold state rejected','holds',['status'=>'DRAFT'],'1',503],
 ['return wrong quantity type rejected','returns',['id'=>'r','returned_verified'=>'five'],'1',503],
 ['malformed identity rejected','identity/introspect',['id'=>'user','roles'=>'admin','must_change_password'=>false],'1',503],
];
foreach($cases as [$name,$path,$body,$version,$expected]) {
 Http::swap(new Factory());
 $headers=$version===null?[]:['X-TraceFlow-Contract'=>$version];
 Http::fake(['*'=>Http::response($body,200,$headers)]);
 $actual=null;
 try {app(App\Services\OperationsClient::class)->call('GET',$path,[],'synthetic-token');}
 catch(HttpExceptionInterface $e) {$actual=$e->getStatusCode();}
 if($actual!==$expected)throw new RuntimeException($name.': unexpected status '.var_export($actual,true));
 Http::assertSent(fn($request)=>str_contains($request->url(),'/api/v1/'));
 $results[]=['test'=>$name,'status'=>'PASS'];
}
Http::swap(new Factory());
Http::fake(fn()=>Http::failedConnection());
try {app(App\Services\OperationsClient::class)->call('POST','holds',[],'synthetic-token');throw new RuntimeException('Expected unavailable response');}
catch(HttpExceptionInterface $e){if($e->getStatusCode()!==503)throw $e;}
$results[]=['test'=>'connection failure is explicit 503, no assumed success','status'=>'PASS'];
file_put_contents($root.'/docs/testing/contract-results.json',json_encode(['executed_at'=>gmdate('c'),'method'=>'Actual Quality OperationsClient with Laravel HTTP fakes; malformed/version/connection checks, not live-network evidence','results'=>$results],JSON_PRETTY_PRINT));
echo count($results)." consumer contract checks PASS\n";

