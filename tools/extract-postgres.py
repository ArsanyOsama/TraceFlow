import zipfile,pathlib
root=pathlib.Path('.runtime')
with zipfile.ZipFile(root/'postgres.zip') as z:
 selected=[x for x in z.infolist() if x.filename.startswith(('pgsql/bin/','pgsql/lib/','pgsql/share/'))]
 print('Minimal PostgreSQL extraction bytes:',sum(x.file_size for x in selected),flush=True)
 for x in selected: z.extract(x,root/'postgres')
(root/'postgres.zip').unlink()
print('Archive removed after extraction')
