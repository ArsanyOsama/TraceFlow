"""Create a synthetic, isolated demo through the actual public APIs. Never resets a database."""
from pathlib import Path
import os,subprocess,json,uuid,datetime,urllib.request,time,re
root=Path(__file__).resolve().parent.parent
pg=root/'.runtime/postgres/pgsql/bin';php=root/'.runtime/php/php.exe';db='traceflow_demo'
conn=['-h','127.0.0.1','-p','55432','-U','traceflow_dev']
children=[];started=False
def run(args,**kw):return subprocess.run([str(x)for x in args],check=True,**kw)
def call(port,path,data=None,token=None):
 headers={'Content-Type':'application/json','Accept':'application/json'}
 if token:headers['Authorization']='Bearer '+token
 req=urllib.request.Request('http://127.0.0.1:'+str({8000:8030,8001:8031}.get(port,port))+'/api/v1/'+path,data=None if data is None else json.dumps(data).encode(),headers=headers)
 with urllib.request.urlopen(req,timeout=30)as response:return json.load(response)
def key(name):return str(uuid.uuid5(uuid.NAMESPACE_URL,'https://traceflow.test/demo/2026/'+name))
try:
 status=subprocess.run([str(pg/'pg_ctl.exe'),'-D',str(root/'.runtime/pgdata'),'status'],capture_output=True)
 if status.returncode==3:
  run([pg/'pg_ctl.exe','-D',root/'.runtime/pgdata','-l',root/'.runtime/postgres.log','-o','-p 55432 -h 127.0.0.1','start']);started=True
 elif status.returncode!=0:raise RuntimeError('Cannot verify local database server status')
 exists=run([pg/'psql.exe',*conn,'-d','postgres','-At','-c',"SELECT 1 FROM pg_database WHERE datname='traceflow_demo';"],capture_output=True,text=True).stdout.strip()
 if not exists:run([pg/'createdb.exe',*conn,db])
 schema="REVOKE CREATE ON SCHEMA public FROM PUBLIC; CREATE SCHEMA IF NOT EXISTS ops AUTHORIZATION tf_ops; CREATE SCHEMA IF NOT EXISTS identity AUTHORIZATION tf_ops; CREATE SCHEMA IF NOT EXISTS qrs AUTHORIZATION tf_quality;"
 run([pg/'psql.exe',*conn,'-d',db,'-v','ON_ERROR_STOP=1','-c',schema],stdout=subprocess.DEVNULL)
 env={**os.environ,'DB_DATABASE':db,'OPS_URL':'http://127.0.0.1:8030'}
 for app,port in [('operations',8030),('quality',8031)]:
  run([php,'artisan','migrate','--force'],cwd=root/app,env=env)
  if app=='operations':run([php,'artisan','db:seed','--force'],cwd=root/app,env=env)
  log=open(root/('.runtime/demo-'+app+'.log'),'w')
  children.append(subprocess.Popen([str(php),'-S','127.0.0.1:'+str(port),'-t','public',str(root/'tools/router.php')],cwd=root/app,env=env,stdout=log,stderr=log))
 time.sleep(1)
 assert all(child.poll() is None for child in children), 'Demo API ports already occupied; do not seed an unknown server.'
 manager=call(8000,'identity/login',{'email':'manager@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 quality=call(8000,'identity/login',{'email':'quality@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 def catalog(resource,label,**fields):return call(8000,'catalog/'+resource,{'request_id':key(label),'name':label,**fields},manager)['id']
 product=catalog('products','Valley Foods / Tomato sauce cartons',sku='VF-TOM-12',unit='carton')
 supplier=catalog('partners','Delta Foods Manufacturing',role='SUPPLIER',contact='Synthetic coursework supplier desk')
 destinations=[catalog('partners',name,role='DESTINATION',contact='Synthetic recipient desk')for name in ['Cairo East Retail Hub','Nasr City Food Market']]
 normal=catalog('locations','A-01 / Dry storage',code='A-01',kind='NORMAL')
 quarantine=catalog('locations','Q-01 / Recovery bay',code='Q-01',kind='QUARANTINE')
 def receive(lot,qty,expiry,location):
  return call(8000,'receipts',{'request_id':key('receipt/'+lot),'product_id':product,'supplier_id':supplier,'supplier_lot':lot,'expiry_date':expiry,'location_id':location,'qty':qty},manager)['id']
 batch=receive('TF-1042',100,'2027-06-30',normal)
 today=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2))).date().isoformat()
 orders=[]
 for index,qty in enumerate([35,25]):
  order=call(8000,'dispatches',{'request_id':key('order/'+str(index)),'product_id':product,'destination_id':destinations[index],'qty':qty,'planned_dispatch_date':today},manager)
  call(8000,'dispatches/'+order['id']+'/reserve',{'request_id':key('reserve/'+str(index)),'expected_version':1},manager)
  call(8000,'dispatches/'+order['id']+'/confirm',{'request_id':key('dispatch/'+str(index)),'expected_version':2},manager)
  orders.append(order['id'])
 case=call(8001,'cases',{'request_id':key('case'),'batch_id':batch,'reason':'Synthetic seal-integrity concern / TF-1042'},quality)
 case=call(8001,'cases/'+case['id']+'/confirm',{'request_id':key('confirm'),'expected_version':case['version']},quality)
 impact=call(8001,'cases/'+case['id']+'/impact',{},quality)
 detail=call(8001,'cases/'+case['id'],token=quality)
 first=next(x for x in detail['followups']if x['destination_id']==destinations[0])
 call(8001,'cases/'+case['id']+'/followup',{'request_id':key('ack'),'expected_version':case['version'],'followup_id':first['id'],'state':'ACKNOWLEDGED','evidence':'Synthetic demo: recipient contacted; physical recovery is separate.'},quality)
 call(8001,'cases/'+case['id']+'/returned',{'request_id':key('returned'),'allocation_id':first['allocation_id'],'location_id':quarantine,'qty':5},quality)
 near=receive('TF-1090',25,'2026-12-20',normal)
 receive('TF-0901',12,'2026-12-01',quarantine)
 draft=call(8001,'cases',{'request_id':key('draft'),'batch_id':near,'reason':'Synthetic packaging inspection / draft decision'},quality)
 rows=[x for x in call(8000,'stock',token=manager)['data']if x['batch_id']==batch]
 summary={'received':100,'historically_shipped':60,'held_normal':sum(x['qty']for x in rows if x['kind']=='NORMAL'),'returned_quarantine':sum(x['qty']for x in rows if x['kind']=='QUARANTINE'),'on_hand':sum(x['qty']for x in rows),'available':sum(x['available']for x in rows)}
 assert summary=={'received':100,'historically_shipped':60,'held_normal':40,'returned_quarantine':5,'on_hand':45,'available':0},summary
 manifest={'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'database':db,'synthetic_only':True,'product':product,'supplier':supplier,'normal':normal,'quarantine':quarantine,'batch':batch,'lot':'TF-1042','case':case['id'],'draft_case':draft['id'],'orders':orders,'summary':summary,'note':'Totals above apply only to TF-1042; two additional batches demonstrate near-expiry and quarantine status. Closure and release have deliberately not been performed.'}
 (root/'docs/testing/demo-scenario.json').write_text(json.dumps(manifest,indent=2))
 for app in ['operations','quality']:
  path=root/app/'.env';text=path.read_text(encoding='utf-8-sig')
  assert re.search(r'(?m)^DB_DATABASE=.*$',text)
  path.write_text(re.sub(r'(?m)^DB_DATABASE=.*$', 'DB_DATABASE='+db,text),encoding='utf-8')
 print(json.dumps(manifest,indent=2),flush=True)
finally:
 for child in children:child.terminate();child.wait(timeout=10)
 if started:run([pg/'pg_ctl.exe','-D',root/'.runtime/pgdata','stop','-m','fast'])

