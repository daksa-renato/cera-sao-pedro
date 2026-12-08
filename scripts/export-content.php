<?php
declare(strict_types=1);
// Exporta apenas o conteúdo editorial e suas mídias. Não exporta usuários, contatos ou segredos.
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$root=dirname(__DIR__);$documents=[];
foreach(MODULES as $name)$documents[$name]=doc($name)['data'];
$documents['settings']=companyLegacyData();
$documents['settings']['notificationEmail']=$documents['settings']['email'];
$company=[];foreach(array_keys(COMPANY_FIELDS) as $section)$company[$section]=companySectionData($section);
$company['contact']['recipients']=[['id'=>substr(hash('sha256','snapshot-commercial'),0,24),'email'=>$company['contact']['commercialEmail']]];
$used=[];$collect=function($v)use(&$collect,&$used){if(is_string($v))$used[$v]=true;elseif(is_array($v))foreach($v as $entry)$collect($entry);};$collect($documents);$collect($company);
$media=[];$folder=$root.'/content/media';if(!is_dir($folder))mkdir($folder,0755,true);
foreach(sql('SELECT * FROM media ORDER BY id')->fetchAll() as $m){
 $api='/api/index.php?route=/media/'.$m['id'];$semantic='/imagens/'.$m['filename'];
 if(!isset($used[$api])&&!isset($used[$semantic]))continue;
 $source=STORAGE.'/uploads/'.$m['filename'];if(!is_file($source))throw new RuntimeException('Mídia ausente: '.$m['id']);
 $target=$folder.'/'.$m['filename'];if((!is_file($target)||hash_file('sha256',$source)!==hash_file('sha256',$target))&&!copy($source,$target))throw new RuntimeException('Não foi possível exportar mídia.');
 $media[]=$m;
}
$metadata=array_values(array_filter(sql('SELECT * FROM catalog_image_metadata ORDER BY image')->fetchAll(),fn($m)=>isset($used[$m['image']])));
$write=function($path,$value){file_put_contents($path,json_encode($value,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");};
$write($root.'/public/api/seed.json',$documents);
$write($root.'/public/api/seed-company.json',$company);
$write($root.'/public/api/seed-media.json',['media'=>$media,'metadata'=>$metadata]);
echo 'Conteúdo exportado: '.count($documents).' páginas, '.count($media).' mídias e '.count($metadata)." metadados.\n";
