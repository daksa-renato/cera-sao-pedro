<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/capas-linhas-20261207';
$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
if(array_column($manifest,'categoryId')!==['tradicional','acrilico','premium-elegance'])throw new RuntimeException('Confira as três linhas.');
$current=doc('products');$expected=$current['data'];$changes=[];
foreach($manifest as $m){
 $found=false;foreach($expected['categories'] as &$category)if($category['id']===$m['categoryId']){$category['images']=[$m['image']];$found=true;}unset($category);
 if(!$found)throw new RuntimeException('Categoria ausente: '.$m['categoryId']);
 $info=getimagesize($m['file']);if(!$info||$info[0]!==$m['width']||$info[1]!==$m['height']||$info[0]*3!==$info[1]*4)throw new RuntimeException('Confira a proporção 4:3 da capa.');
 $dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar a capa.');chmod($dest,0600);}
 $changes[]=['category'=>$m['categoryId'],'image'=>$m['image']];
}
validateDoc('products',$expected);
$db->beginTransaction();try{
 $revision=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['products'])->fetch();
 if((int)$revision['revision']!==$current['revision'])throw new RuntimeException('O catálogo mudou durante a preparação.');
 foreach($manifest as $m){
  upsertRecord('media',['id'=>$m['id'],'filename'=>$m['filename'],'original_name'=>$m['originalName'],'mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>$m['width'],'height'=>$m['height']]);
  upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>$m['caption'],'width'=>$m['width'],'height'=>$m['height']],['image']);
  sql('UPDATE categories SET images=?,updated_at=? WHERE id=?',[jsonText([$m['image']]),now(),$m['categoryId']]);
 }
 sql('UPDATE pages SET revision=revision+1,updated_at=? WHERE name=?',[now(),'products']);
 if(doc('products')['data']!==$expected)throw new RuntimeException('Alteração inesperada no catálogo.');
 $backup=STORAGE.'/backups/capas-linhas-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 audit('catalog:filters:3-line-covers');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['covers'=>$changes,'backup'=>$backup,'appliedAt'=>now(),'onlyCategoryImagesChanged'=>true]));
 echo "Cadastradas as três capas em 4:3. Modelos e informações dos produtos preservados.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
