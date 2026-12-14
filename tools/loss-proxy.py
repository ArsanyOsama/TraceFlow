from http.server import BaseHTTPRequestHandler,ThreadingHTTPServer
import urllib.request,urllib.error
class Proxy(BaseHTTPRequestHandler):
 dropped=False
 def do_GET(self): self.forward()
 def do_POST(self): self.forward()
 def forward(self):
  data=self.rfile.read(int(self.headers.get('Content-Length','0'))) if self.command=='POST' else None
  headers={k:v for k,v in self.headers.items() if k.lower() not in ['host','connection','content-length']}
  req=urllib.request.Request('http://127.0.0.1:8000'+self.path,data=data,headers=headers,method=self.command)
  try: response=urllib.request.urlopen(req)
  except urllib.error.HTTPError as e: response=e
  body=response.read()
  if self.path in ['/api/holds','/api/v1/holds'] and self.command=='POST' and response.status==200 and not Proxy.dropped:
   Proxy.dropped=True;self.close_connection=True;return # Authoritative O commit succeeded; Q loses only its acknowledgment.
  self.send_response(response.status);self.send_header('Content-Type','application/json');self.send_header('Content-Length',str(len(body)));self.send_header('X-TraceFlow-Contract',response.headers.get('X-TraceFlow-Contract',''));self.end_headers();self.wfile.write(body)
ThreadingHTTPServer(('127.0.0.1',8010),Proxy).serve_forever()
