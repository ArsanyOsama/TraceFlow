from pathlib import Path
import subprocess,os,time,datetime,json,threading,urllib.request,concurrent.futures,platform,math
os.environ['PGPAGER']=''
os.environ['PAGER']=''
root=Path(__file__).resolve().parent.parent
pg=root/'.runtime/postgres/pgsql/bin';php=root/'.runtime/php/php.exe';pgdata=root/'.runtime/pgdata'
stamp=datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%d%H%M%S')
db='tf_verify_'+stamp;restore=db+'_restore'
def run(args,**kwargs):return subprocess.run([str(x) for x in args],check=True,**kwargs)
conn=['-h','127.0.0.1','-p','55432','-U','traceflow_dev']
started=False;server=None;workers=[]
try:
 run([pg/'pg_ctl.exe','-D',pgdata,'-l',root/'.runtime/postgres.log','-o','-p 55432 -h 127.0.0.1','start']);started=True
 schema=root/'.runtime/verify-schema.sql'
 run([pg/'pg_dump.exe',*conn,'--schema-only','-f',schema,'traceflow'])
 run([pg/'createdb.exe',*conn,db])
 run([pg/'psql.exe',*conn,'-d',db,'-v','ON_ERROR_STOP=1','-f',schema],stdout=subprocess.DEVNULL)
 env={**os.environ,'DB_DATABASE':db,'BCRYPT_ROUNDS':'4'}
 run([php,'artisan','db:seed','--force'],cwd=root/'operations',env=env)
 run([php,root/'tools/benchmark-fixture.php'],cwd=root/'operations',env=env)
 fixture=json.loads((root/'.runtime/benchmark-fixture.json').read_text())
 backup=root/'.runtime/verify-backup.dump'
 run([pg/'pg_dump.exe',*conn,'-Fc','-f',backup,db])
 start=time.perf_counter();run([pg/'createdb.exe',*conn,restore])
 run([pg/'pg_restore.exe',*conn,'--exit-on-error','-d',restore,backup])
 counts=run([pg/'psql.exe',*conn,'-d',restore,'-At','-c','SELECT (SELECT count(*) FROM ops.batches), (SELECT count(*) FROM ops.movements), (SELECT sum(qty) FROM ops.positions);'],capture_output=True,text=True).stdout.strip()
 seconds=time.perf_counter()-start
 assert counts=='500|5000|5000',counts
 restore_result={'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'source_database':db,'restored_database':restore,'seconds':seconds,'target_seconds':1800,'counts':counts,'status':'PASS','method':'Custom pg_dump archive restored into a separately created database on the same local PostgreSQL instance; count/quantity integrity verified. Not a separate-machine disaster recovery drill.'}
 (root/'docs/testing/restore-results.json').write_text(json.dumps(restore_result,indent=2))
 log=open(root/'.runtime/benchmark-server.log','w')
 for port in range(8021,8025):
  workers.append(subprocess.Popen([str(php),'-d','zend_extension=opcache','-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-S','127.0.0.1:'+str(port),'-t','public',str(root/'tools/router.php')],cwd=root/'operations',env=env,stdout=log,stderr=log))
 server=subprocess.Popen([os.sys.executable,str(root/'tools/worker-proxy.py'),'8020','8021,8022,8023,8024'],cwd=root,stdout=log,stderr=log)
 time.sleep(1)
 # One explicit non-measured warmup per worker, documented in the output.
 for unused in range(4):
  request=urllib.request.Request('http://127.0.0.1:8020/api/v1/stock',headers={'Authorization':'Bearer '+fixture['tokens'][0],'Accept':'application/json'})
  with urllib.request.urlopen(request,timeout=30)as response:response.read()
 barrier=threading.Barrier(20)
 def user(index):
  rows=[];barrier.wait()
  for step in range(5):
   path='stock' if step%2==0 else 'trace/'+fixture['batch']+'?as_of=2026-12-14T23:59:59Z'
   req=urllib.request.Request('http://127.0.0.1:8020/api/v1/'+path,headers={'Authorization':'Bearer '+fixture['tokens'][index],'X-Service-Key':fixture['service_key'],'Accept':'application/json'})
   start=time.perf_counter()
   try:
    with urllib.request.urlopen(req,timeout=180)as response:
     body=json.loads(response.read());assert response.status==200;worker=response.headers.get('X-TraceFlow-Worker')
     assert ('data' in body) if path=='stock' else ('current_stock' in body)
    status='PASS'
   except Exception as error:status=type(error).__name__+': '+str(error)
   rows.append({'user':index+1,'read':step+1,'endpoint':'stock' if path=='stock' else 'trace','seconds':time.perf_counter()-start,'status':status,'worker':worker if status=='PASS'else None})
  return rows
 with concurrent.futures.ThreadPoolExecutor(max_workers=20)as pool:rows=[row for group in pool.map(user,range(20))for row in group]
 timings=sorted(row['seconds']for row in rows);p95=timings[math.ceil(.95*len(timings))-1]
 result={'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'environment':platform.platform(),'python':platform.python_version(),'server':'Four PHP 8.4 worker processes with OPcache, local non-retrying round-robin proxy; PostgreSQL 17.6; four explicit warmup reads excluded; not production FPM','data':{'batches':500,'movements':5000,'concurrent_users':20,'reads':100},'p95_seconds':p95,'target_seconds':2,'status':'PASS' if p95<=2 and all(x['status']=='PASS'for x in rows)else 'FAIL','raw':rows}
 (root/'docs/testing/performance-results.json').write_text(json.dumps(result,indent=2))
 print(json.dumps({'performance':{k:v for k,v in result.items()if k!='raw'},'restore':restore_result},indent=2),flush=True)
finally:
 if server:server.terminate();server.wait(timeout=10)
 for worker in workers:worker.terminate();worker.wait(timeout=10)
 if started:run([pg/'pg_ctl.exe','-D',pgdata,'stop','-m','fast'])

