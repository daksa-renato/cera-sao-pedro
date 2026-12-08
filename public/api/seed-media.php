<?php
if(!defined('CMS_BOOTSTRAP')){http_response_code(404);exit;}
// Usado somente na preparação por CLI. Preserva edições e uploads já existentes.
function initializeSeedMedia(): void {
 $manifest=__DIR__.'/seed-media.json';if(!is_file($manifest))return;
 $snapshot=json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
 foreach($snapshot['media'] as $m){
  if(basename($m['filename'])!==$m['filename'])throw new RuntimeException('Nome de mídia inválido.');
  $target=STORAGE.'/uploads/'.$m['filename'];
  if(!is_file($target)){
   $source=dirname(__DIR__,2).'/content/media/'.$m['filename'];
   if(!is_file($source))throw new RuntimeException('Mídia da versão ausente: '.$m['filename']);
   if(!is_dir(dirname($target)))mkdir(dirname($target),0700,true);
   if(!copy($source,$target))throw new RuntimeException('Não foi possível preparar a mídia.');chmod($target,0600);
  }
  sql('INSERT INTO media(id,filename,original_name,mime,size,created_at,width,height) VALUES(?,?,?,?,?,?,?,?) ON CONFLICT(id) DO NOTHING',[$m['id'],$m['filename'],$m['original_name'],$m['mime'],$m['size'],$m['created_at'],$m['width'],$m['height']]);
 }
 foreach($snapshot['metadata'] as $m)sql('INSERT INTO catalog_image_metadata(image,alt,title,caption,width,height) VALUES(?,?,?,?,?,?) ON CONFLICT(image) DO NOTHING',[$m['image'],$m['alt'],$m['title'],$m['caption'],$m['width'],$m['height']]);
}
