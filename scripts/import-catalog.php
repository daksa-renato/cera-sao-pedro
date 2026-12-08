<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$path=$argv[1]??'';
if(!is_file($path)||(new finfo(FILEINFO_MIME_TYPE))->file($path)!=='application/pdf')throw new RuntimeException('Informe um PDF válido.');
$catalog=doc('catalog');
if($catalog['data']['pdf']){echo "O catálogo já possui um PDF. Nenhuma alteração foi feita.\n";exit;}
$file=addMedia($path,basename($path),'application/pdf');$catalog['data']['pdf']=$file['url'];
saveDoc('catalog',$catalog['data'],$catalog['revision']);
echo "Catálogo da São Pedro configurado.\n";
