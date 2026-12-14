"""Controlled lost-reply demo. Human performs all business actions."""
from pathlib import Path
import os,socket,subprocess,sys,time
root=Path(__file__).resolve().parent.parent
for port in [8010,8033]:
 with socket.socket()as s:
  if s.connect_ex(('127.0.0.1',port))==0:raise SystemExit(f'Port{port} occupied; no server replaced.')
children=[]
try:
 children.append(subprocess.Popen([sys.executable,str(root/'tools/loss-proxy.py')]))
 children.append(subprocess.Popen([str(root/'.runtime/php/php.exe'),'-S','127.0.0.1:8033','-t','public',str(root/'tools/router.php')],cwd=root/'quality',env={**os.environ,'OPS_URL':'http://127.0.0.1:8010'}))
 print('Operations must run on8000. Open http://127.0.0.1:8033/login for MT-23; use RETRY batch. Ctrl+C stops only this helper.')
 while all(p.poll()is None for p in children):time.sleep(1)
except KeyboardInterrupt:pass
finally:
 for p in children:p.terminate()
