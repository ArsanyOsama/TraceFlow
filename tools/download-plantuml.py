import urllib.request,json,pathlib
req=urllib.request.Request('https://api.github.com/repos/plantuml/plantuml/releases/latest',headers={'User-Agent':'TraceFlow-coursework-build'})
d=json.load(urllib.request.urlopen(req));asset=next(a for a in d['assets'] if a['name']=='plantuml.jar');print(d['tag_name'],asset['name'],flush=True);urllib.request.urlretrieve(asset['browser_download_url'],'.runtime/plantuml.jar')
