<?php
// Run unmodified PHPUnit with temporary readable test copies in the Windows Codex sandbox.
$root=dirname(__DIR__); $app=$root.'/operations';
require $app.'/vendor/autoload.php';
if(str_contains(sys_get_temp_dir(),'#!sandbox.')) {
 $dir=sys_get_temp_dir().'/traceflow-phpunit';@mkdir($dir.'/tests/Feature',0777,true);@mkdir($dir.'/tests/Unit',0777,true);
 foreach(['Feature','Unit'] as $suite)foreach(glob($app.'/tests/'.$suite.'/*.php') as $file)copy($file,$dir.'/tests/'.$suite.'/'.basename($file));
 file_put_contents($dir.'/bootstrap.php','<?php require '.var_export($app.'/vendor/autoload.php',true).';');
 $config=file_get_contents($app.'/phpunit.xml');$config=str_replace('bootstrap="vendor/autoload.php"','bootstrap="bootstrap.php"',$config);file_put_contents($dir.'/phpunit.xml',$config);
 $argv=['phpunit','--configuration',$dir.'/phpunit.xml','--log-junit',$root.'/docs/testing/phpunit.xml'];
} else $argv=['phpunit','--configuration',$app.'/phpunit.xml','--log-junit',$root.'/docs/testing/phpunit.xml'];
chdir($app);exit((new PHPUnit\TextUI\Application)->run($argv));
