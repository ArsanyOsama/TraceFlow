<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path!=='/' && is_file(getcwd().'/public'.$path)) return false;
require getcwd().'/public/index.php';
