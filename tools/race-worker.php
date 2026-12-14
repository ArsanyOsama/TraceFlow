<?php
require __DIR__.'/../operations/vendor/autoload.php';
$app=require __DIR__.'/../operations/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$data=json_decode(file_get_contents($argv[2]),true);echo "READY\n";flush();fgets(STDIN);
try {
 if($argv[1]==='hold') $result=app(App\Services\HoldService::class)->apply($data['hold'],$data['quality_actor']);
 else $result=app(App\Services\DispatchService::class)->transition($data['order'],'confirm',$data['dispatch'],$data['manager_actor']);
 if($argv[1]==='dispatch') $result['shipped_at']=Illuminate\Support\Facades\DB::table('ops.allocations')->where('dispatch_id',$data['order'])->max('shipped_at');
 echo json_encode(['status'=>200,'result'=>$result]);
}catch(Symfony\Component\HttpKernel\Exception\HttpException $e){echo json_encode(['status'=>$e->getStatusCode(),'message'=>$e->getMessage()]);}
