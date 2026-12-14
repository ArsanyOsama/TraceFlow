import urllib.request,pathlib
for app in ['operations','quality']:
 p=pathlib.Path(app+'/public/assets');p.mkdir(parents=True,exist_ok=True)
 for file,url in [('bootstrap.min.css','https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css'),('bootstrap.bundle.min.js','https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js')]:urllib.request.urlretrieve(url,p/file)
