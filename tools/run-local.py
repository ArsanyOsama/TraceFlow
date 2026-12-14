import pathlib,subprocess,time,signal,sys,os,shutil
root=pathlib.Path(__file__).resolve().parent.parent
portable_php=root/'.runtime/php/php.exe'
php=pathlib.Path(os.environ.get('TRACEFLOW_PHP') or (str(portable_php) if portable_php.exists() else shutil.which('php') or 'php'))
pg=pathlib.Path(os.environ.get('TRACEFLOW_PG_BIN',str(root/'.runtime/postgres/pgsql/bin')))
pgdata=pathlib.Path(os.environ.get('TRACEFLOW_PGDATA',str(root/'.runtime/pgdata')))
manage_database='--database-running' not in sys.argv
if manage_database:
 subprocess.run([str(pg/'pg_ctl.exe'),'-D',str(pgdata),'-l',str(root/'.runtime/postgres.log'),'-o','-p 55432 -h 127.0.0.1','start'],check=True)
children=[]
if "--failure" in sys.argv:
 children.append(subprocess.Popen([sys.executable,str(root/"tools/loss-proxy.py")],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL))
try:
 for name,port in [('operations',8000),('quality',8001)]:
  for command in [['artisan','migrate','--force'],*([['artisan','db:seed','--force']] if name=='operations' else [])]:
   subprocess.run([str(php),*command],cwd=root/name,check=True)
  env={**os.environ,**({"OPS_URL":"http://127.0.0.1:8010"} if name=="quality" and "--failure" in sys.argv else {})}
  if '--scaled' in sys.argv:
   ports=list(range(8101 if name=='operations' else 8201,8105 if name=='operations' else 8205))
   for worker_port in ports:
    log=open(root/f'.runtime/{name}-{worker_port}.log','w')
    children.append(subprocess.Popen([str(php),'-d','zend_extension=opcache','-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-S',f'127.0.0.1:{worker_port}','-t','public',str(root/'tools/router.php')],cwd=root/name,stdout=log,stderr=log,env=env))
   children.append(subprocess.Popen([sys.executable,str(root/'tools/worker-proxy.py'),str(port),','.join(map(str,ports))],cwd=root))
  else:
   log=open(root/f'.runtime/{name}-server.log','w')
   children.append(subprocess.Popen([str(php),'-S',f'127.0.0.1:{port}','-t','public',str(root/'tools/router.php')],cwd=root/name,stdout=log,stderr=log,env=env))
 print('TraceFlow running: Operations http://127.0.0.1:8000 | Quality http://127.0.0.1:8001',flush=True)
 if '--unit' in sys.argv:
  subprocess.run([str(php),str(root/'tools/run-phpunit.php')],cwd=root/'operations',check=True)
 elif '--web' in sys.argv:
  time.sleep(1)
  subprocess.run([sys.executable,str(root/'tools/web-smoke.py')],cwd=root,check=True)
 elif '--browser' in sys.argv:
  time.sleep(1)
  subprocess.run([os.environ.get('TRACEFLOW_NODE',str(pathlib.Path.home()/'.cache/codex-runtimes/codex-primary-runtime/dependencies/node/bin/node.exe')), str(root/'tools/browser-check.cjs')],cwd=root,check=True)
 elif '--test' in sys.argv or '--failure' in sys.argv:
  time.sleep(1)
  subprocess.run([sys.executable, str(root/'tools/api-smoke.py'),*(['--failure'] if '--failure' in sys.argv else [])],cwd=root,check=True)
  subprocess.run([str(php), str(root/'tools/run-phpunit.php')],cwd=root/'operations',check=True)
 else:
  while all(p.poll() is None for p in children): time.sleep(1)
finally:
 for p in children: p.terminate()
 if manage_database:subprocess.run([str(pg/'pg_ctl.exe'),'-D',str(pgdata),'stop','-m','fast'])
