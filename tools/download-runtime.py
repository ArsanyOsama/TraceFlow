import urllib.request, pathlib, concurrent.futures, zipfile, hashlib
root=pathlib.Path('.runtime'); root.mkdir(exist_ok=True)
urls={'php.zip':'https://www.php.net/~windows/releases/latest/php-8.4-nts-Win32-vs17-x64-latest.zip','composer.phar':'https://getcomposer.org/download/latest-stable/composer.phar','composer.sha256':'https://getcomposer.org/download/latest-stable/composer.phar.sha256sum','postgres.zip':'https://get.enterprisedb.com/postgresql/postgresql-17.6-2-windows-x64-binaries.zip'}
def fetch(pair):
 name,url=pair
 try:
  urllib.request.urlretrieve(url,root/name)
  print(name,(root/name).stat().st_size,flush=True)
  if name=='php.zip': zipfile.ZipFile(root/name).extractall(root/'php')
  if name=='postgres.zip': zipfile.ZipFile(root/name).extractall(root/'postgres')
 except Exception as e: print(name,type(e).__name__,str(e),flush=True)
with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool: list(pool.map(fetch,urls.items()))
if (root/'composer.sha256').exists():
 expected=(root/'composer.sha256').read_text().split()[0]
 assert hashlib.sha256((root/'composer.phar').read_bytes()).hexdigest()==expected
 print('Composer SHA256 verified')
