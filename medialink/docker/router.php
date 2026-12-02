<?php
declare(strict_types=1);
// Route dynamic image URLs through Symfony; existing public assets stay native.
$public=realpath(__DIR__.'/../public');
$path=rawurldecode((string)(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)??'/'));
$file=realpath($public.$path);
if($path!=='/' && $file!==false && str_starts_with($file,$public.DIRECTORY_SEPARATOR) && is_file($file))return false;
$_SERVER['SCRIPT_FILENAME']=$public.'/index.php';
$_SERVER['SCRIPT_NAME']='/index.php';
require $public.'/index.php';
