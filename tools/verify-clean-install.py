from pathlib import Path
import subprocess,os,shutil,json,datetime,secrets,base64,re,urllib.request,time,hashlib
root=Path(__file__).resolve().parent.parent
stamp=datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%d%H%M%S')
scratch=root/'.runtime'/('repro-'+stamp);scratch.mkdir()
pg=root/'.runtime/postgres/pgsql/bin';php=root/'.runtime/php/php.exe';db='tf_repro_'+stamp
conn=['-h','127.0.0.1','-p','55432','-U','traceflow_dev'];children=[];checks=[]
def run(args,**kw):return subprocess.run([str(x)for x in args],check=True,**kw)
def ignored(folder,names):
 return [name for name in names if name in {'vendor','node_modules','build','.git','.env','__pycache__'}
  or(name.startswith('.env.')and name!='.env.example')or name.endswith(('.log','.cache'))
  or(Path(folder).name=='cache'and name in {'packages.php','services.php','config.php'})]
def call(port,path,data=None,token=None):
 req=urllib.request.Request('http://127.0.0.1:'+str(port)+'/api/v1/'+path,data=None if data is None else json.dumps(data).encode(),headers={'Accept':'application/json','Content-Type':'application/json',**({'Authorization':'Bearer '+token}if token else{})})
 with urllib.request.urlopen(req,timeout=30)as response:return json.load(response)
def command():return __import__('uuid').uuid4().hex
# PostgreSQL accepts standard UUID format; use canonical command IDs.
def uid():return str(__import__('uuid').uuid4())
started=False
try:
 status=subprocess.run([str(pg/'pg_ctl.exe'),'-D',str(root/'.runtime/pgdata'),'status'],capture_output=True)
 if status.returncode==3:
  run([pg/'pg_ctl.exe','-D',root/'.runtime/pgdata','-l',root/'.runtime/postgres.log','-o','-p 55432 -h 127.0.0.1','start']);started=True
 elif status.returncode!=0:raise RuntimeError('Cannot verify local PostgreSQL status')
 run([pg/'createdb.exe',*conn,db])
 run([pg/'psql.exe',*conn,'-d',db,'-v','ON_ERROR_STOP=1','-c','REVOKE CREATE ON SCHEMA public FROM PUBLIC; CREATE SCHEMA ops AUTHORIZATION tf_ops; CREATE SCHEMA identity AUTHORIZATION tf_ops; CREATE SCHEMA qrs AUTHORIZATION tf_quality;'],stdout=subprocess.DEVNULL)
 (scratch/'tools').mkdir();shutil.copy2(root/'tools/router.php',scratch/'tools/router.php')
 shared=secrets.token_hex(32)
 for app,port in [('operations',8040),('quality',8041)]:
  target=scratch/app;shutil.copytree(root/app,target,ignore=ignored)
  env_text=(root/app/'.env').read_text(encoding='utf-8-sig')
  replacements={'APP_KEY':'base64:'+base64.b64encode(secrets.token_bytes(32)).decode(),'DB_DATABASE':db,'QUALITY_SERVICE_KEY':shared,'APP_URL':'http://127.0.0.1:'+str(port),'OPS_URL':'http://127.0.0.1:8040'}
  for key,value in replacements.items():
   env_text=re.sub(r'(?m)^'+key+r'=.*$',key+'='+value,env_text)if re.search(r'(?m)^'+key+'=',env_text)else env_text+'\n'+key+'='+value+'\n'
  (target/'.env').write_text(env_text,encoding='utf-8')
  env={**os.environ,'COMPOSER_CACHE_DIR':str(root/'.runtime/composer-cache')}
  with open(root/('.runtime/repro-'+app+'.log'),'w')as log:
   run([php,root/'.runtime/composer.phar','install','--prefer-dist','--no-interaction'],cwd=target,env=env,stdout=log,stderr=log)
  checks.append(app+': fresh Composer install from lockfile')
  run([php,'artisan','migrate','--force'],cwd=target)
  if app=='operations':run([php,'artisan','db:seed','--force'],cwd=target)
  log=open(root/('.runtime/repro-'+app+'-server.log'),'w')
  children.append(subprocess.Popen([str(php),'-S','127.0.0.1:'+str(port),'-t','public',str(scratch/'tools/router.php')],cwd=target,stdout=log,stderr=log))
 time.sleep(1);assert all(child.poll()is None for child in children)
 manager=call(8040,'identity/login',{'email':'manager@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 quality=call(8040,'identity/login',{'email':'quality@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 product=call(8040,'catalog/products',{'request_id':uid(),'name':'Reproduction test product','sku':'REPRO','unit':'box'},manager)['id']
 supplier=call(8040,'catalog/partners',{'request_id':uid(),'name':'Reproduction supplier','role':'SUPPLIER'},manager)['id']
 location=call(8040,'catalog/locations',{'request_id':uid(),'name':'Reproduction bay','kind':'NORMAL'},manager)['id']
 receipt={'request_id':uid(),'product_id':product,'supplier_id':supplier,'supplier_lot':'REPRO-LOT','expiry_date':'2027-12-31','location_id':location,'qty':7}
 batch=call(8040,'receipts',receipt,manager)['id'];assert call(8040,'receipts',receipt,manager)['id']==batch
 stock=call(8040,'stock',token=manager)['data'];assert sum(row['qty']for row in stock)==7
 checks+=['fresh schema migrations and local account seed','authentication/catalog/receipt/replay: one seven-unit effect']
 case=call(8041,'cases',{'request_id':uid(),'batch_id':batch,'reason':'Clean installation verification'},quality)
 confirmed=call(8041,'cases/'+case['id']+'/confirm',{'expected_version':case['version']},quality)
 assert confirmed['state']=='ACTIVE'and confirmed['hold_state']=='ACTIVE'
 assert sum(row['available']for row in call(8040,'stock',token=manager)['data'])==0
 checks+=['independent Quality identity introspection','cross-subsystem hold protection on fresh source/database']
 result={'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'status':'PASS','method':'Separate source copies excluding vendor/caches/private environments; real fresh Composer installs; new random app/service keys; empty new database; migrations and live API smoke. External PHP/PostgreSQL tools reused. Android rebuild and full acceptance are separate.','database':db,'checks':checks,'source_lockfiles':{app:hashlib.sha256((scratch/app/'composer.lock').read_bytes()).hexdigest()for app in ['operations','quality']}}
 (root/'docs/testing/reproducibility-results.json').write_text(json.dumps(result,indent=2));print(json.dumps(result,indent=2),flush=True)
finally:
 for child in children:child.terminate();child.wait(timeout=10)


 if started:run([pg/'pg_ctl.exe','-D',root/'.runtime/pgdata','stop','-m','fast'])
