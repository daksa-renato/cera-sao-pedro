<?php
// Roteador do servidor PHP local; em Apache, usar o .htaccess da distribuição.
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
if(str_starts_with($path,'/api/')&&$path!=='/api/index.php'){http_response_code(404);exit('Arquivo não encontrado.');}
if(in_array($path,['/robots.txt','/llms.txt','/sitemap.xml'],true)){
 $_GET['route']=match($path){'/robots.txt'=>'/seo/robots','/llms.txt'=>'/seo/llms',default=>'/seo/sitemap'};require __DIR__.'/api/index.php';exit;
}
if(str_starts_with($path,'/imagens/')){$_GET['route']='/images/'.substr($path,9);require __DIR__.'/api/index.php';exit;}
$root=realpath(__DIR__);$file=realpath(__DIR__.rawurldecode($path));
if($file&&str_starts_with($file,$root.'/')&&is_file($file)&&($path==='/api/index.php'||!preg_match('/\.(?:php|sql|json)$/i',$path)))return false;
require __DIR__.'/index.php';
