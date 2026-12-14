import json,pathlib,sys
sys.path.insert(0,str(pathlib.Path('.runtime/python').resolve()))
from pypdf import PdfReader,PdfWriter
from pypdf.generic import RectangleObject
p=pathlib.Path('docs/poster/TraceFlow-Poster-90x100cm.pdf');r=PdfReader(p);w=PdfWriter();w.clone_document_from_reader(r)
for page in w.pages:page.mediabox=RectangleObject([0,0,900*72/25.4,1000*72/25.4]);page.cropbox=page.mediabox
out=p.with_name('poster-normalized.tmp.pdf');w.write(out);out.replace(p)
print('Normalized poster media box to exact 900 x 1000 mm')
