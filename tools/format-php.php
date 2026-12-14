<?php
// Formatting workaround for PHP's permission probes inside the Codex Windows sandbox.
$root=dirname(__DIR__);$temp=sys_get_temp_dir().'/traceflow-format';$files=[];
foreach(['operations/app','operations/routes','operations/tests','operations/database/seeders','quality/app','quality/routes'] as $relative) {
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$relative,FilesystemIterator::SKIP_DOTS)) as $entry) {
  if($entry->getExtension()!=='php')continue;
  $source=$entry->getPathname();$name=str_replace('\\','/',substr($source,strlen($root)+1));$target=$temp.'/'.$name;
  if(!is_dir(dirname($target)))mkdir(dirname($target),0777,true);
  copy($source,$target);$files[$source]=$target;
 }
}
$process=proc_open([PHP_BINARY,$root.'/operations/vendor/laravel/pint/builds/pint',$temp,'--preset','laravel','--no-interaction'],[0=>STDIN,1=>STDOUT,2=>STDERR],$pipes,$root);
$status=proc_close($process);if($status!==0)exit($status);
foreach($files as $source=>$target)file_put_contents($source,file_get_contents($target));
echo count($files)." PHP sources formatted through unchanged Laravel Pint.\n";
