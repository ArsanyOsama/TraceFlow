import sys,pathlib,json,hashlib
sys.path.insert(0,str(pathlib.Path('.runtime/python').resolve()))
from pypdf import PdfReader
root=pathlib.Path(r'D:/ECUjourney/ECU/Year 3/Sem 5/Software Engineering')
files=[p for p in root.rglob('*.pdf') if 'Last Year' not in p.parts and ('Lect' in p.name or 'Tut' in p.name or 'Rubric' in p.name or 'Testing' in p.name or 'Implementation' in p.name or 'lab5' in p.name)]
manifest=[]
for i,p in enumerate(files):
 reader=PdfReader(p); dest=pathlib.Path('docs/course')/(str(i).zfill(2)+'-'+p.stem.replace('&','and')+'.txt')
 dest.write_text('\n'.join(f'\n--- PAGE {n+1} ---\n'+(page.extract_text() or '') for n,page in enumerate(reader.pages)),encoding='utf-8')
 manifest.append({'source':str(p),'text':str(dest),'pages':len(reader.pages),'sha256':hashlib.sha256(p.read_bytes()).hexdigest()})
pathlib.Path('docs/course/manifest.json').write_text(json.dumps(manifest,indent=2),encoding='utf-8')
print('\n'.join(str(x['text'])+' '+str(x['pages'])+'pp' for x in manifest))
