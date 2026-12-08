<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/velas-20261207';
$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
if(count($manifest)!==5)throw new RuntimeException('Esperadas quatro velas e uma capa.');
$current=doc('products');$expected=$current['data'];$changes=[];
foreach($manifest as $m){
 $field=$m['kind']==='category'?'categories':'products';$found=false;
 foreach($expected[$field] as &$item){
  if(($m['kind']==='category'?$item['id']:$item['slug'])!==$m['key'])continue;
  if($m['kind']==='product'&&$item['categoryId']!=='velas-e-acessorios')throw new RuntimeException('Produto fora da categoria esperada.');
  $item['images']=[$m['image']];$changes[]=['table'=>$m['kind']==='category'?'categories':'products','id'=>$item['id'],'image'=>$m['image']];$found=true;
 }unset($item);
 if(!$found)throw new RuntimeException('Destino não encontrado: '.$m['key']);
 $info=getimagesize($m['file']);if(!$info||$info[0]!==$m['width']||$info[1]!==$m['height'])throw new RuntimeException('Dimensões inválidas.');
 $dest=STORAGE.'/uploads/'.$m['filename'];
 if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar a arte.');chmod($dest,0600);}
}
if(count($changes)!==5)throw new RuntimeException('Destinos repetidos ou ausentes.');
validateDoc('products',$expected);
$db->beginTransaction();
try{
 $revision=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['products'])->fetch();
 if((int)$revision['revision']!==$current['revision'])throw new RuntimeException('O catálogo mudou durante a preparação.');
 foreach($manifest as $m){
  upsertRecord('media',['id'=>substr($m['filename'],-29,24),'filename'=>$m['filename'],'original_name'=>basename($m['original']),'mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>$m['width'],'height'=>$m['height']]);
  upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>'Imagem ilustrativa.','width'=>$m['width'],'height'=>$m['height']],['image']);
 }
 foreach($changes as $c)sql('UPDATE '.$c['table'].' SET images=?,updated_at=? WHERE id=?',[jsonText([$c['image']]),now(),$c['id']]);
 sql('UPDATE pages SET revision=revision+1,updated_at=? WHERE name=?',[now(),'products']);
 if(doc('products')['data']!==$expected)throw new RuntimeException('Alteração inesperada no catálogo.');
 if(in_array('--dry-run',$argv,true)){$db->rollBack();echo "Validadas quatro imagens de produtos e uma capa; demais dados preservados.\n";exit;}
 $backup=STORAGE.'/backups/velas-imagens-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 audit('catalog:velas:4-product-images:category-cover');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['images'=>5,'products'=>4,'categories'=>1,'backup'=>$backup,'appliedAt'=>now(),'onlyImagesChanged'=>true]));
 echo "Atualizadas quatro velas e a capa da categoria. Textos e demais produtos preservados.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
