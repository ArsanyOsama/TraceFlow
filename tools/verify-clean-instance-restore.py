from pathlib import Path
import subprocess,datetime,time,socket,json
root=Path(__file__).resolve().parent.parent;pg=root/'.runtime/postgres/pgsql/bin'
stamp=datetime.datetime.now(datetime.timezone.utc).strftime('%Y%m%d%H%M%S')
data=root/'.runtime'/('restore-cluster-'+stamp);backup=root/'.runtime/verify-backup.dump'
assert backup.is_file()
socket_probe=socket.socket();socket_probe.bind(('127.0.0.1',0));port=socket_probe.getsockname()[1];socket_probe.close()
conn=['-h','127.0.0.1','-p',str(port),'-U','traceflow_restore_admin'];started=False
def run(args,**kw):return subprocess.run([str(x)for x in args],check=True,**kw)
start=time.perf_counter()
try:
 run([pg/'initdb.exe','-D',data,'-U','traceflow_restore_admin','-A','trust','--no-locale','--encoding=UTF8'],stdout=subprocess.DEVNULL)
 run([pg/'pg_ctl.exe','-D',data,'-l',root/'.runtime/restore-cluster.log','-o','-p '+str(port)+' -h 127.0.0.1','start']);started=True
 run([pg/'psql.exe',*conn,'-d','postgres','-v','ON_ERROR_STOP=1','-c','CREATE ROLE tf_ops LOGIN; CREATE ROLE tf_quality LOGIN;'],stdout=subprocess.DEVNULL)
 run([pg/'createdb.exe',*conn,'traceflow_restore_verify'])
 run([pg/'pg_restore.exe',*conn,'--exit-on-error','-d','traceflow_restore_verify',backup])
 counts=run([pg/'psql.exe',*conn,'-d','traceflow_restore_verify','-At','-c','SELECT (SELECT count(*) FROM ops.batches), (SELECT count(*) FROM ops.movements), (SELECT sum(qty) FROM ops.positions);'],capture_output=True,text=True).stdout.strip()
 assert counts=='500|5000|5000',counts
 elapsed=time.perf_counter()-start
 result={'executed_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'status':'PASS'if elapsed<=1800 else'FAIL','seconds_including_new_cluster_initialization':elapsed,'target_seconds':1800,'counts':counts,'method':'Initialize a separate empty PostgreSQL 17.6 cluster on a separate loopback port; create ownership roles; restore the seeded custom-format backup; verify batch/movement/quantity counts. Same computer, genuinely separate clean instance. Source instance untouched.'}
 (root/'docs/testing/clean-instance-restore-results.json').write_text(json.dumps(result,indent=2));print(json.dumps(result,indent=2),flush=True)
finally:
 if started:run([pg/'pg_ctl.exe','-D',data,'stop','-m','fast'])

