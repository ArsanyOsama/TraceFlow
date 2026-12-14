import urllib.request,urllib.error,json,uuid,pathlib,datetime,sys,subprocess
results=[]
def uid():return str(uuid.uuid4())
def call(port,path,data=None,token=None,expected=200,method=None):
 if data is not None and path.startswith('catalog/'):data.setdefault('request_id',uid())
 headers={'Accept':'application/json'}
 if token:headers['Authorization']='Bearer '+token
 body=json.dumps(data).encode() if data is not None else None
 if body:headers['Content-Type']='application/json'
 req=urllib.request.Request(f'http://127.0.0.1:{port}/api/{path}',data=body,headers=headers,method=method or ('POST' if data is not None else 'GET'))
 try:
  with urllib.request.urlopen(req,timeout=15) as r:status=r.status;value=json.load(r)
 except urllib.error.HTTPError as e:status=e.code;value=json.loads(e.read())
 if status!=expected:raise AssertionError(f'{path}: expected {expected}, got {status}: {value}')
 return value

def check(name,fn):
 try:fn();results.append({'test':name,'status':'PASS'})
 except Exception as e:results.append({'test':name,'status':'FAIL','detail':str(e)});raise

def main():
 global manager,quality,operator
 manager=call(8000,'identity/login',{'email':'manager@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 quality=call(8000,'identity/login',{'email':'quality@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 operator=call(8000,'identity/login',{'email':'operator@traceflow.test','password':'TraceFlow-demo-2026!'})['token']
 check('T01 invalid login',lambda:call(8000,'identity/login',{'email':'x@traceflow.test','password':'wrong'},expected=401))
 check('T02 operator cannot create catalog',lambda:call(8000,'catalog/products',{'sku':'DENIED','name':'Denied','unit':'box'},operator,403))
 suffix=uid()[:8]
 product=call(8000,'catalog/products',{'sku':'DEMO-'+suffix,'name':'Synthetic packaged food '+suffix,'unit':'box'},manager)['id']
 supplier=call(8000,'catalog/partners',{'name':'Synthetic supplier '+suffix,'role':'SUPPLIER'},manager)['id']
 dests=[call(8000,'catalog/partners',{'name':'Synthetic retailer '+n+suffix,'role':'DESTINATION'},manager)['id'] for n in ['A','B']]
 normal=call(8000,'catalog/locations',{'name':'Normal '+suffix,'kind':'NORMAL'},manager)['id']
 quarantine=call(8000,'catalog/locations',{'name':'Quarantine '+suffix,'kind':'QUARANTINE'},manager)['id']
 payload={'request_id':uid(),'product_id':product,'supplier_id':supplier,'supplier_lot':'LOT-'+suffix,'expiry_date':'2027-12-31','location_id':normal,'qty':100}
 receipt=call(8000,'receipts',payload,manager);batch=receipt['id']
 check('T03 identical receipt replay',lambda:assert_equal(call(8000,'receipts',payload,manager),receipt))
 check('T04 changed payload conflict',lambda:call(8000,'receipts',{**payload,'qty':101},manager,409))
 check('T05 zero quantity rejected',lambda:call(8000,'receipts',{**payload,'request_id':uid(),'qty':0},manager,422))
 orders=[]
 for qty,dest in zip([35,25],dests):
  order=call(8000,'dispatches',{'request_id':uid(),'product_id':product,'destination_id':dest,'qty':qty,'planned_dispatch_date':datetime.date.today().isoformat()},manager)
  reserved=call(8000,f'dispatches/{order["id"]}/reserve',{'request_id':uid(),'expected_version':1},manager)
  call(8000,f'dispatches/{order["id"]}/confirm',{'request_id':uid(),'expected_version':reserved['version']},manager);orders.append(order)
 check('T06 stock after dispatch is 40',lambda:assert_equal(sum(x['qty'] for x in call(8000,'stock',token=manager)['data'] if x['batch_id']==batch),40))
 case=call(8001,'cases',{'request_id':uid(),'batch_id':batch,'reason':'Synthetic coursework recall'},quality)
 check('T07 ordinary quality token cannot impersonate service',lambda:call(8000,'holds',{'request_id':uid(),'case_id':uid(),'batch_id':batch,'reason':'x'},quality,403))
 if '--failure' in sys.argv:
  check('T17 lost hold acknowledgment produces explicit 503',lambda:call(8001,f'cases/{case["id"]}/confirm',{'expected_version':case['version']},quality,503))
  pending=call(8001,f'cases/{case["id"]}',token=quality)['case']
  check('T18 Q remains BLOCKING while O stock is already protected',lambda:(assert_equal(pending['state'],'BLOCKING'),assert_equal(sum(x['available'] for x in call(8000,'stock',token=manager)['data'] if x['batch_id']==batch),0)))
  case['version']=pending['version']
 confirmed=call(8001,f'cases/{case["id"]}/confirm',{'expected_version':case['version']},quality)
 if '--failure' in sys.argv:check('T19 retry reconciles original committed hold',lambda:assert_equal(confirmed['state'],'ACTIVE'))
 check('T08 authoritative hold confirmed',lambda:assert_equal(confirmed['state'],'ACTIVE'))
 impact=call(8001,f'cases/{case["id"]}/impact',{},quality)
 check('T09 historical shipped=60 current=40 available=0',lambda:(assert_equal(sum(x['shipped'] for x in impact['historical_shipments']),60),assert_equal(sum(x['qty'] for x in impact['current_stock']),40),assert_equal(sum(x['available'] for x in impact['current_stock']),0)))
 new=call(8000,'dispatches',{'request_id':uid(),'product_id':product,'destination_id':dests[0],'qty':1,'planned_dispatch_date':datetime.date.today().isoformat()},manager)
 check('T10 held stock cannot reserve',lambda:call(8000,f'dispatches/{new["id"]}/reserve',{'request_id':uid(),'expected_version':1},manager,409))
 check('T11 premature closure rejected',lambda:call(8001,f'cases/{case["id"]}/close',{'request_id':uid(),'expected_version':confirmed['version'],'reason':'Premature'},quality,409))
 ret={'request_id':uid(),'allocation_id':impact['historical_shipments'][0]['allocation_id'],'location_id':quarantine,'qty':5}
 returned=call(8001,f'cases/{case["id"]}/returned',ret,quality)
 check('T12 duplicate return exactly once',lambda:assert_equal(call(8001,f'cases/{case["id"]}/returned',ret,quality),returned))
 check('T13 excessive return rejected',lambda:call(8001,f'cases/{case["id"]}/returned',{**ret,'request_id':uid(),'qty':100},quality,409))
 detail=call(8001,f'cases/{case["id"]}',token=quality)
 version=detail['case']['version']
 for f in detail['followups']:
  result=call(8001,f'cases/{case["id"]}/followup',{'request_id':uid(),'expected_version':version,'followup_id':f['id'],'state':'RESOLVED','evidence':'Synthetic recipient confirmed disposition; remaining stock consumed, no safety inference.'},quality);version=result['case_version']
 closed=call(8001,f'cases/{case["id"]}/close',{'request_id':uid(),'expected_version':version,'reason':'All synthetic follow-ups resolved'},quality)
 check('T20 original return replay still works after closure',lambda:assert_equal(call(8001,f'cases/{case["id"]}/returned',ret,quality),returned))
 check('T14 close does not release hold',lambda:assert_equal(closed['hold_state'],'ACTIVE'))
 released=call(8001,f'cases/{case["id"]}/release',{'request_id':uid(),'expected_version':closed['version'],'reason':'Separate authorized academic release'},quality)
 check('T15 explicit release confirmed',lambda:assert_equal(released['hold_state'],'RELEASED'))
 stock=[x for x in call(8000,'stock',token=manager)['data'] if x['batch_id']==batch]
 check('T16 quarantine remains unavailable after release',lambda:(assert_equal(sum(x['qty'] for x in stock),45),assert_equal(sum(x['available'] for x in stock),40)))
 # Two PHP processes exercise the real services on separate PostgreSQL connections.
 race_order=call(8000,'dispatches',{'request_id':uid(),'product_id':product,'destination_id':dests[0],'qty':1,'planned_dispatch_date':datetime.date.today().isoformat()},manager)
 call(8000,f'dispatches/{race_order["id"]}/reserve',{'request_id':uid(),'expected_version':1},manager)
 fixture={'order':race_order['id'],'manager_actor':call(8000,'identity/me',token=manager)['id'],'quality_actor':call(8000,'identity/me',token=quality)['id'],'hold':{'request_id':uid(),'case_id':uid(),'batch_id':batch,'reason':'Synthetic concurrent service test'},'dispatch':{'request_id':uid(),'expected_version':2}}
 root=pathlib.Path(__file__).resolve().parent.parent;fixture_path=root/'.runtime/race-fixture.json';fixture_path.write_text(json.dumps(fixture))
 workers=[subprocess.Popen([str(root/'.runtime/php/php.exe'),str(root/'tools/race-worker.php'),action,str(fixture_path)],stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True) for action in ['hold','dispatch']]
 for worker in workers:assert worker.stdout.readline().strip()=='READY'
 for worker in workers:worker.stdin.write('go\n');worker.stdin.flush()
 outcomes=[]
 for worker in workers:
  worker.stdin.close();worker.stdin=None;out,err=worker.communicate(timeout=20);assert worker.returncode==0,(out,err);outcomes.append(json.loads(out))
 if outcomes[1]['status']==200:
  assert datetime.datetime.fromisoformat(outcomes[1]['result']['shipped_at']) <= datetime.datetime.fromisoformat(outcomes[0]['result']['effective_at'].replace('Z','+00:00'))
 else:
  race_state=next(x['state'] for x in call(8000,'dispatches',token=manager)['data'] if x['id']==race_order['id']);assert race_state=='NEW'
 check('T21 concurrent hold and dispatch serialize without unprotected stock',lambda:(assert_equal(outcomes[0]['status'],200),assert_equal(outcomes[1]['status'] in [200,409],True),assert_equal(sum(x['available'] for x in call(8000,'stock',token=manager)['data'] if x['batch_id']==batch),0)))
 pathlib.Path('docs/testing/concurrency-results.json').write_text(json.dumps({'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'method':'Two separate PHP service processes, separate PostgreSQL connections, simultaneous barrier release; one observed race, not stress/performance proof','outcomes':outcomes},indent=2))
 pathlib.Path('.runtime/demo-latest.json').write_text(json.dumps({'product':product,'batch':batch,'case':case['id'],'quarantine':quarantine,'normal':normal,'orders':orders}))
def assert_equal(actual,expected):
 if actual!=expected:raise AssertionError(f'{actual!r} != {expected!r}')
if __name__=='__main__':
 try:main()
 finally:
  target=pathlib.Path('docs/testing/api-failure-results.json' if '--failure' in sys.argv else 'docs/testing/api-results.json');target.parent.mkdir(parents=True,exist_ok=True);target.write_text(json.dumps({'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'environment':'Windows PHP8.4 Laravel12 PostgreSQL17.6 actual HTTP APIs; synthetic data','results':results},indent=2));print(json.dumps(results,indent=2))
