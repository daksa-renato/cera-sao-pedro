<?php
declare(strict_types=1);
$requestPath=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
if(str_starts_with($requestPath,'/imagens/')){$_GET['route']='/images/'.substr($requestPath,9);require __DIR__.'/api/index.php';exit;}
define('CMS_RENDER',true);
require __DIR__.'/api/index.php';
require __DIR__.'/api/render-page.php';
