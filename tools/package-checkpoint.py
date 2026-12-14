from pathlib import Path
import hashlib,json,zipfile,sys,os,re
sys.path.insert(0,str(Path('.runtime/python').resolve()))
from pypdf import PdfReader
root=Path('.').resolve();original=Path(r'C:/Users/arsan/Documents/Codex/2026-10-21/we-got-a-project-in-the/outputs/TraceFlow-Phase1');baseline=root/'docs/baseline/phase1'
assert original.exists()
for p in original.rglob('*'):
 if p.is_file():assert (baseline/p.relative_to(original)).read_bytes()==p.read_bytes(),str(p)
report=PdfReader('docs/srs/TraceFlow-Phase2-Checkpoint.pdf');assert len(report.pages)==24
team=json.loads(Path('docs/baseline/phase1/baseline.json').read_text())['team'];cover=report.pages[0].extract_text();assert all(t['student_id'] in cover for t in team)
poster=PdfReader('docs/poster/TraceFlow-Poster-90x100cm.pdf');assert len(poster.pages)==1
assert abs(float(poster.pages[0].mediabox.width)*25.4/72-900)<.001
assert abs(float(poster.pages[0].mediabox.height)*25.4/72-1000)<.001
p=Path('docs/poster/PRINT-NOTES.md');s=p.read_text().replace('Chrome rounds page dimensions slightly; normalize the final PDF media box and verify exact 900×1000 mm.','Chrome rounded page dimensions slightly; the exported PDF media box was normalized and verified at exact 900×1000 mm.');p.write_text(s)
# Refresh the standalone image-generation packet with the normalized alternative PDF.
folder=Path('docs/poster');packet=folder/'TraceFlow-Poster-Chat-Materials.zip'
with zipfile.ZipFile(packet,'w',zipfile.ZIP_DEFLATED) as z:
 for name in ['POSTER-CHAT-HANDOFF.md','PRINT-NOTES.md','TraceFlow-Poster-preview.png','TraceFlow-Poster.html','poster-template.html','poster-content.json','TraceFlow-Poster-90x100cm.pdf']:z.write(folder/name,name)
 for p in sorted((folder/'assets').iterdir()):z.write(p,'assets/'+p.name)
with zipfile.ZipFile(packet) as z:assert z.testzip() is None
out=Path('deliverables');out.mkdir(exist_ok=True);archive=out/'TraceFlow-Engineering-Checkpoint.zip'
banned={'.git','.runtime','vendor','node_modules','.dart_tool','build','__pycache__','storage'}
files=[]
for dirname,dirs,names in os.walk(root):
 dirs[:]=[d for d in dirs if d not in banned and not (Path(dirname)==root and d=='deliverables')]
 for name in names:
  p=Path(dirname)/name;rel=p.relative_to(root)
  if name.startswith('.env') and name!='.env.example':continue
  if name.endswith(('.zip','.log','.cache','.pyc')) or name in ['probe.txt']:continue
  files.append((p,rel))
with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED) as z:
 for p,rel in sorted(files,key=lambda x:str(x[1])):z.write(p,rel.as_posix())
with zipfile.ZipFile(archive) as z:
 assert z.testzip() is None
 assert not any('/vendor/' in n or n.endswith('/.env') or '.runtime/' in n for n in z.namelist())
qa={'baseline_preserved':True,'report_pages':len(report.pages),'report_team_ids_checked':True,'poster_mm':[900,1000],'poster_packet_files':13,'source_archive_files':len(files),'source_archive_sha256':hashlib.sha256(archive.read_bytes()).hexdigest(),'source_archive_bytes':archive.stat().st_size,'status':'Engineering checkpoint; final acceptance remains pending as documented'}
(out/'package-audit.json').write_text(json.dumps(qa,indent=2)+'\n');print(json.dumps(qa,indent=2))
for i,page in enumerate(report.pages):
 if 'Required and conditional use-case behavior' in (page.extract_text() or ''):print('Updated caption on physical report page',i+1)
