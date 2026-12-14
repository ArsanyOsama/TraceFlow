from pathlib import Path
def w(path,text):
 p=Path(path);p.parent.mkdir(parents=True,exist_ok=True);p.write_text(text.strip()+'\n',encoding='utf-8')
