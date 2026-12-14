import sys,pathlib,json
sys.path.insert(0,str(pathlib.Path('.runtime/python').resolve()))
from pypdf import PdfReader
p=PdfReader('docs/poster/TraceFlow-Poster-90x100cm.pdf');print('pages',len(p.pages));page=p.pages[0];print('mm',float(page.mediabox.width)*25.4/72,float(page.mediabox.height)*25.4/72);text=page.extract_text();print('Team IDs present:',all(x['student_id'] in text for x in json.loads(pathlib.Path('docs/poster/poster-content.json').read_text())['team']));print('Confirmed credits present:', 'Soha Safwat' in text, 'Heba Hamdy' in text)
