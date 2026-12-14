"""Human-controlled localhost receipt/replay test; every command requires confirmation."""
from pathlib import Path
import json,uuid,urllib.request,urllib.error,datetime
from getpass import getpass
root=Path(__file__).resolve().parent.parent
def call(path,data,token=None):
 headers={'Content-Type':'application/json','Accept':'application/json'}
 if token:headers['Authorization']='Bearer '+token
 req=urllib.request.Request('http://127.0.0.1:8000/api/v1/'+path,json.dumps(data).encode(),headers)
 try:
  with urllib.request.urlopen(req,timeout=30)as response:return response.status,json.load(response)
 except urllib.error.HTTPError as error:return error.code,json.load(error)
print('Synthetic manual API test. Use RETRY product, never MAIN.')
email=input('Email [manager@traceflow.test]: ').strip()or'manager@traceflow.test'
status,login=call('identity/login',{'email':email,'password':getpass('Password: ')})
if status!=200:raise SystemExit('Login rejected; no stock action.')
token=login['token'];last=None;events=[]
while True:
 action=input('Choose receipt / replay / quit: ').strip().lower()
 if action=='quit':break
 if action=='receipt':
  last={'request_id':str(uuid.uuid4()),'product_id':input('RETRY product UUID: ').strip(),'supplier_id':input('Supplier UUID: ').strip(),'supplier_lot':input('Unique RETRY lot: ').strip(),'expiry_date':input('Expiry YYYY-MM-DD: ').strip(),'location_id':input('Normal location UUID: ').strip(),'qty':int(input('Quantity (use1): '))}
 elif action!='replay'or last is None:print('Create manual receipt first.');continue
 print(json.dumps(last,indent=2))
 if input('Type SEND to issue this exact localhost command: ')!='SEND':continue
 status,result=call('receipts',last,token);print('HTTP',status,json.dumps(result,indent=2))
 events.append({'at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'human_selected':action,'request':last.copy(),'status':status,'response':result})
 (root/'docs/testing/manual/api-console-observations.json').write_text(json.dumps(events,indent=2))
print('Actual command observations saved without password/token; human verdict and video still required.')
