"""Build the two requested TraceFlow archives from curated source/evidence; never includes local secrets/caches."""
from pathlib import Path
import os,shutil,json,hashlib,zipfile,re,datetime,sys
root=Path(__file__).resolve().parent.parent
delivery=root/'TraceFlow Final Delivery'
assert delivery.parent==root and delivery.name=='TraceFlow Final Delivery'
names=['01 - University Submission','02 - Complete Source Code','03 - Final Report and UML','04 - Testing and Evidence','05 - Android Application','06 - Poster and Visual Identity','07 - Discussion and Demonstration','08 - Jira and GitHub Evidence']
folders={name[:2]:delivery/name for name in names}
for folder in folders.values():folder.mkdir(parents=True,exist_ok=True)
banned={'.git','.runtime','vendor','node_modules','.dart_tool','build','__pycache__','.gradle','.idea','.vscode','.codex','.aws'}
def allowed(path,base):
 rel=path.relative_to(base)
 if any(part in banned for part in rel.parts):return False
 if path.name.startswith('.env')and path.name!='.env.example':return False
 if path.name in {'local.properties','key.properties','.flutter-plugins-dependencies'}or path.suffix.lower()in{'.jks','.keystore','.pyc','.iml','.zip'}:return False
 if path.suffix.lower()=='.log'and 'testing'not in rel.parts:return False
 if path.suffix.lower()=='.pdf'and('checkpoint'in path.name.lower()or'Poster-90x100'in path.name):return False
 if rel.parts and rel.parts[0]=='course'and path.name!='manifest.json':return False
 return True
def file(source,target):
 assert source.is_file(),source
 target.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(source,target)
def tree(source,target):
 for source_file in source.rglob('*'):
  if source_file.is_file()and allowed(source_file,source):file(source_file,target/source_file.relative_to(source))
source=folders['02']/'TraceFlow'
for name in ['operations','quality','mobile','docs','tools']:tree(root/name,source/name)
for name in ['README.md','AGENTS.md','PROJECT_STATE.md','ENGINEERING_BLUEPRINT.md','CODE_MAP.md','DECISIONS.md','REQUIREMENTS_TRACEABILITY.md','SUBMISSION_CHECKLIST.md','TEST_EVIDENCE.md','.gitignore','.gitattributes']:
 file(root/name,source/name)
report=root/'docs/srs/TraceFlow-Phase2-Report.pdf'
file(report,folders['03']/report.name)
tree(root/'docs/uml',folders['03']/'UML')
for path in (root/'docs/srs').rglob('*'):
 if path.is_file()and path.suffix in{'.tex','.bib','.sty','.cls'}and 'build'not in path.parts:file(path,folders['03']/'Editable LaTeX/docs/srs'/path.relative_to(root/'docs/srs'))
tree(root/'docs/uml',folders['03']/'Editable LaTeX/docs/uml')
tree(root/'docs/baseline',folders['03']/'Preserved Phase 1 Baseline')
tree(root/'docs/testing',folders['04'])
file(root/'TEST_EVIDENCE.md',folders['04']/'TEST_EVIDENCE.md')
apk=root/'mobile/build/app/outputs/flutter-apk/app-debug.apk'
assert apk.exists()
with zipfile.ZipFile(apk)as archive:
 assert archive.testzip()is None
 kernel=archive.read('assets/flutter_assets/kernel_blob.bin')
 assert b'Physical Android login, known batch'not in kernel,'Do not distribute the instrumentation-test entrypoint'
file(apk,folders['05']/'TraceFlow-Android-arm64-debug.apk')
file(root/'mobile/README.md',folders['05']/'VERIFICATION.md')
file(root/'docs/testing/android-artifact.json',folders['05']/'android-artifact.json')
for name in ['android-build.log','android-native-test.log','android-device-results.json','android-device.log','apk-verification.txt']:
 if(root/'docs/testing'/name).exists():file(root/'docs/testing'/name,folders['05']/name)
# Approved current poster is V6.1; historical V5 is never a final print asset.
old_preview=folders['06']/'TraceFlow_V5_Preview.png'
if old_preview.exists():old_preview.unlink() # only the previously generated delivery copy; source retained
for poster_dir in ['approved-v6.1','final-authentic-screenshots','assets']:
 tree(root/'docs/poster'/poster_dir,folders['06']/poster_dir)
file(root/'docs/poster/POSTER_FINAL_CONTENT.md',folders['06']/'POSTER_FINAL_CONTENT.md')
tree(root/'docs/discussion',folders['07'])
file(root/'CODE_MAP.md',folders['07']/'CODE_MAP.md')
tree(root/'docs/project-management',folders['08']/'Jira')
for name in ['git-final-evidence.json','TraceFlow.git.bundle']:
 if(root/'docs/audit'/name).exists():file(root/'docs/audit'/name,folders['08']/name)
file(root/'SUBMISSION_CHECKLIST.md',delivery/'ACCEPTANCE_MATRIX.md')
file(root/'docs/discussion/READ_THIS_FIRST.md',delivery/'READ_THIS_FIRST.md')
blockers=(root/'docs/audit/final-human-actions.md').read_text(encoding='utf-8-sig')
(delivery/'SUBMISSION_STATUS.md').write_text(blockers,encoding='utf-8')
# University folder: only assessed report/models, code/setup, actual test/evidence and project links.
uni=folders['01']
file(report,uni/'TraceFlow-Phase2-Report.pdf');tree(root/'docs/uml',uni/'UML')
for app in ['operations','quality','mobile']:tree(root/app,uni/'Source Code'/app)
for name in ['run-local.py','router.php','worker-proxy.py','create-demo.py']:
 file(root/'tools'/name,uni/'Source Code/tools'/name)
file(root/'docs/installation.md',uni/'Source Code/INSTALLATION.md')
file(root/'README.md',uni/'Source Code/README.md')
for name in ['CODE_MAP.md','TEST_EVIDENCE.md','SUBMISSION_CHECKLIST.md']:
 file(root/name,uni/'Source Code'/name)
file(root/'docs/installation.md',uni/'Source Code/docs/installation.md')
file(root/'docs/discussion/READ_THIS_FIRST.md',uni/'Source Code/docs/discussion/READ_THIS_FIRST.md')
for path in (root/'docs/testing').rglob('*'):
 if path.is_file()and allowed(path,root/'docs/testing') and path.suffix.lower()!='.log':file(path,uni/'Testing and Evidence'/path.relative_to(root/'docs/testing'))
file(root/'docs/project-management/LIVE_PROJECTS.md',uni/'Jira and GitHub links.md')
file(root/'SUBMISSION_CHECKLIST.md',uni/'ACCEPTANCE_MATRIX.md')
(uni/'READ_BEFORE_SUBMITTING.md').write_text(blockers,encoding='utf-8')
# Final file-level inspection and hash manifest; private synthetic example passwords are intentional.
manifest=[]
for path in sorted(delivery.rglob('*')):
 if not path.is_file() or path == delivery/'FILE_MANIFEST.json':continue
 rel=path.relative_to(delivery)
 assert not any(part in banned for part in rel.parts),str(rel)
 assert not(path.name.startswith('.env')and path.name!='.env.example'),str(rel)
 assert path.suffix.lower()not in{'.jks','.keystore','.pyc'},str(rel)
 data=path.read_bytes()
 assert not re.search(rb'(?m)^-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----\r?$',data),str(rel)
 assert not re.search(rb'\b(?:ghp_[A-Za-z0-9]{30,}|github_pat_[A-Za-z0-9_]{40,}|sk-proj-[A-Za-z0-9_-]{30,})',data),str(rel)
 if path.name=='.env.example':assert not re.search(rb'(?m)^APP_KEY=base64:\S+',data),str(rel)
 manifest.append({'path':rel.as_posix(),'bytes':len(data),'sha256':hashlib.sha256(data).hexdigest()})
(delivery/'FILE_MANIFEST.json').write_text(json.dumps(manifest,indent=2),encoding='utf-8')
archives=[]
for filename,base,prefix in [('TraceFlow_Final_Submission.zip',uni,Path('TraceFlow University Submission')),('TraceFlow_Complete_Master_Package.zip',delivery,Path('TraceFlow Final Delivery'))]:
 target=root/filename
 with zipfile.ZipFile(target,'w',zipfile.ZIP_DEFLATED,compresslevel=6)as archive:
  for path in sorted(base.rglob('*')):
   if path.is_file():archive.write(path,(prefix/path.relative_to(base)).as_posix())
 with zipfile.ZipFile(target)as archive:
  assert archive.testzip()is None
  for entry in archive.namelist():
   assert not any(part in banned for part in Path(entry).parts),entry
   assert not(Path(entry).name.startswith('.env')and Path(entry).name!='.env.example'),entry
  count=len(archive.namelist())
 archives.append({'path':str(target),'files':count,'bytes':target.stat().st_size,'sha256':hashlib.sha256(target.read_bytes()).hexdigest(),'zip_crc_verified':True})
result={'created_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'delivery_folder':str(delivery),'archives':archives,'file_manifest_entries':len(manifest),'status':'Packages produced; not unconditionally submission-ready while listed human acceptance remains open','exclusions_verified':['private environments','dependency/runtime caches','private signing keys','old checkpoint PDF/archive'],'note':'Source archives intentionally require dependency installation; clean backend reproduction evidence is included.'}
(root/'FINAL_DELIVERY_AUDIT.json').write_text(json.dumps(result,indent=2));print(json.dumps(result,indent=2),flush=True)

