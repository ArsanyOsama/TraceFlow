import urllib.request,urllib.parse,http.cookiejar,re,json,pathlib,datetime
results=[]
for app,port,role,routes in [('operations',8000,'manager',['dashboard','inventory','catalog','receive','transfer','dispatch','corrections','reports','password']),('quality',8001,'quality',['dashboard','cases','recovery','reports']),('admin',8000,'admin',['accounts','password'])]:
 jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar));base=f'http://127.0.0.1:{port}'
 if app != 'admin':
  with client.open(base+'/') as anonymous:
   assert anonymous.status==200 and anonymous.url.endswith('/login')
   results.append({'workspace':app,'check':'Anonymous HTML root redirects to sign-in','status':'PASS'})
  endpoint='stock' if app=='operations' else 'cases'
  try:
   client.open(urllib.request.Request(base+'/api/v1/'+endpoint,headers={'Accept':'application/json'}))
   raise AssertionError('Anonymous API unexpectedly allowed')
  except urllib.error.HTTPError as error:
   assert error.code==401
   results.append({'workspace':app,'check':'Anonymous JSON API remains 401','status':'PASS'})
 html=client.open(base+'/login').read().decode();token=re.search(r'name="_token" value="([^"]+)"',html).group(1)
 data=urllib.parse.urlencode({'_token':token,'email':role+'@traceflow.test','password':'TraceFlow-demo-2026!'}).encode()
 with client.open(base+'/login',data) as r: assert r.status==200 and 'Sign out' in r.read().decode()
 for route in routes:
  with client.open(base+'/'+route) as r:
   html=r.read().decode();assert r.status==200 and 'Server Error' not in html;results.append({'workspace':app,'page':route,'status':'PASS'})
 for asset in ['bootstrap.min.css','traceflow.css','workspace.js']:
  with client.open(base+'/assets/'+asset) as r:assert r.status==200
pathlib.Path('docs/testing/web-results.json').write_text(json.dumps({'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'method':'Anonymous HTML redirect and JSON denial, HTTP session + CSRF login and 15 server pages; no visual/browser interaction claim','results':results},indent=2));print('Web session/page/security checks:',len(results),'PASS')
