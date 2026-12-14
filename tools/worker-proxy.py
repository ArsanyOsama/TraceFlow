"""Local coursework worker-pool proxy; no automatic retries of business commands."""
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import itertools,threading,urllib.request,urllib.error,sys
ports=[int(value) for value in sys.argv[2].split(',')]
rotation=itertools.cycle(ports);lock=threading.Lock()
class NoRedirect(urllib.request.HTTPRedirectHandler):
 def redirect_request(self,req,fp,code,msg,headers,newurl):return None
opener=urllib.request.build_opener(NoRedirect())
class Proxy(BaseHTTPRequestHandler):
 protocol_version='HTTP/1.1'
 def log_message(self,*args):pass
 def forward(self):
  with lock:port=next(rotation)
  size=int(self.headers.get('Content-Length','0'))
  if size>1024*1024:self.send_error(413);return
  data=self.rfile.read(size)if size else None
  headers={k:v for k,v in self.headers.items()if k.lower()not in ['host','connection','content-length','transfer-encoding']}
  headers['Host']=self.headers.get('Host','127.0.0.1:'+sys.argv[1])
  request=urllib.request.Request('http://127.0.0.1:'+str(port)+self.path,data=data,headers=headers,method=self.command)
  try:
   try:response=opener.open(request,timeout=30)
   except urllib.error.HTTPError as error:response=error
   body=response.read();self.send_response(response.status)
   for key,value in response.headers.items():
    if key.lower()not in ['content-length','transfer-encoding','connection','server','date']:self.send_header(key,value)
   self.send_header('Content-Length',str(len(body)));self.send_header('X-TraceFlow-Worker',str(port));self.end_headers();self.wfile.write(body)
  except (OSError,urllib.error.URLError):
   body=b'{"message":"Backend unavailable; outcome may be pending. Reuse the original command."}'
   self.send_response(503);self.send_header('Content-Type','application/json');self.send_header('Content-Length',str(len(body)));self.end_headers();self.wfile.write(body)
 do_GET=forward
 do_POST=forward
 do_PUT=forward
 do_DELETE=forward
ThreadingHTTPServer(('127.0.0.1',int(sys.argv[1])),Proxy).serve_forever()

