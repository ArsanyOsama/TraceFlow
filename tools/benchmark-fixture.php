<?php
$root=dirname(__DIR__);require $root.'/operations/vendor/autoload.php';
$app=require $root.'/operations/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Services\IdentityService;
$db=DB::selectOne('select current_database() as name')->name;
if(!str_starts_with($db,'tf_verify_'))throw new RuntimeException('Fixture requires isolated verification database');
$id=fn()=>(string)Str::uuid();
$product=$id();$supplier=$id();$location=$id();$actor=DB::table('identity.users')->where('email','manager@traceflow.test')->value('id');
DB::transaction(function()use($id,$product,$supplier,$location,$actor){
 DB::table('ops.products')->insert(['id'=>$product,'sku'=>'PERF-500','name'=>'Synthetic performance cartons','unit'=>'box']);
 DB::table('ops.partners')->insert(['id'=>$supplier,'name'=>'Synthetic benchmark supplier','role'=>'SUPPLIER']);
 DB::table('ops.locations')->insert(['id'=>$location,'name'=>'Synthetic performance bay','kind'=>'NORMAL']);
 foreach(range(1,500)as$i){
  $batch=$id();
  DB::table('ops.batches')->insert(['id'=>$batch,'product_id'=>$product,'supplier_id'=>$supplier,'supplier_lot'=>'PERF-'.$i,'expiry_date'=>'2027-12-31']);
  DB::table('ops.positions')->insert(['batch_id'=>$batch,'location_id'=>$location,'qty'=>10]);
  $rows=[];
  foreach(range(1,10)as$j)$rows[]=['id'=>$id(),'batch_id'=>$batch,'kind'=>'RECEIPT','to_location'=>$location,'qty'=>1,'actor'=>$actor,'request_id'=>$id()];
  DB::table('ops.movements')->insert($rows);
 }
 foreach(range(1,20)as$i)DB::table('identity.users')->insert(['id'=>$id(),'name'=>'Synthetic load user '.$i,'email'=>'load'.$i.'@traceflow.test','password'=>Hash::make('TraceFlow-demo-2026!'),'roles'=>json_encode(['manager','quality']),'active'=>true,'must_change_password'=>false]);
});
$tokens=[];foreach(range(1,20)as$i)$tokens[]=app(IdentityService::class)->login('load'.$i.'@traceflow.test','TraceFlow-demo-2026!')['token'];
$batch=DB::table('ops.batches')->value('id');
file_put_contents($root.'/.runtime/benchmark-fixture.json',json_encode(['tokens'=>$tokens,'batch'=>$batch,'service_key'=>config('traceflow.service_key')]));
echo json_encode(['batches'=>DB::table('ops.batches')->count(),'movements'=>DB::table('ops.movements')->count(),'positions'=>DB::table('ops.positions')->count()])."\n";

