<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/suportes-capas-20261208';
$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
if(array_column($manifest,'key')!==['suporte-galao-ceramica','suportes'])throw new RuntimeException('Confira as duas capas.');
$current=doc('products');$expected=$current['data'];$changes=[];
foreach($manifest as $m){
 $field=$m['kind']==='category'?'categories':'products';$found=false;
 foreach($expected[$field] as &$item){
  if(($m['kind']==='category'?$item['id']:$item['slug'])!==$m['key'])continue;
  if($m['kind']==='product'&&$item['categoryId']!=='suportes')throw new RuntimeException('Produto fora da categoria esperada.');
  $item['images'][0]=$m['image'];$item['images']=array_values($item['images']);
  $changes[]=['table'=>$m['kind']==='category'?'categories':'products','id'=>$item['id'],'images'=>$item['images']];$found=true;
 }unset($item);
 if(!$found)throw new RuntimeException('Destino não encontrado: '.$m['key']);
 $info=getimagesize($m['file']);if(!$info||$info[0]!==$m['width']||$info[1]!==$m['height'])throw new RuntimeException('Dimensões inválidas.');
 $dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar a capa.');chmod($dest,0600);}
}
if(count($changes)!==2)throw new RuntimeException('Esperados um produto e uma categoria.');
validateDoc('products',$expected);
$db->beginTransaction();try{
 $revision=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['products'])->fetch();if((int)$revision['revision']!==$current['revision'])throw new RuntimeException('O catálogo mudou durante a preparação.');
 foreach($manifest as $m){
  upsertRecord('media',['id'=>$m['id'],'filename'=>$m['filename'],'original_name'=>$m['originalName'],'mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>$m['width'],'height'=>$m['height']]);
  upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>$m['caption'],'width'=>$m['width'],'height'=>$m['height']],['image']);
 }
 foreach($changes as $c)sql('UPDATE '.$c['table'].' SET images=?,updated_at=? WHERE id=?',[jsonText($c['images']),now(),$c['id']]);
 sql('UPDATE pages SET revision=revision+1,updated_at=? WHERE name=?',[now(),'products']);
 if(doc('products')['data']!==$expected)throw new RuntimeException('Alteração inesperada no catálogo.');
 $backup=STORAGE.'/backups/suportes-capas-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 audit('catalog:suportes:product-cover:category-cover');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['covers'=>2,'backup'=>$backup,'appliedAt'=>now(),'onlyCoverImagesChanged'=>true]));
 echo "Atualizadas as capas do suporte em cerâmica e da categoria Suporte para Galão. Galerias, modelos e textos preservados.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
