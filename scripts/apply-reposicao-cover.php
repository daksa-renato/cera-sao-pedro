<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/reposicao-20261207';
$m=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
$current=doc('products');$expected=$current['data'];$found=false;
foreach($expected['categories'] as &$c)if($c['id']==='reposicao'){$c['images']=[$m['image']];$found=true;}unset($c);
if(!$found)throw new RuntimeException('Categoria Peças de Reposição não encontrada.');
$info=getimagesize($m['file']);if(!$info||$info[0]!==$m['width']||$info[1]!==$m['height'])throw new RuntimeException('Confira a imagem da capa.');
validateDoc('products',$expected);
$dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar a imagem.');chmod($dest,0600);}
$db->beginTransaction();try{
 $row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['products'])->fetch();if((int)$row['revision']!==$current['revision'])throw new RuntimeException('O catálogo mudou durante a preparação.');
 upsertRecord('media',['id'=>$m['id'],'filename'=>$m['filename'],'original_name'=>'pecas-reposicao-capa.png','mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>$m['width'],'height'=>$m['height']]);
 upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>$m['caption'],'width'=>$m['width'],'height'=>$m['height']],['image']);
 sql('UPDATE categories SET images=?,updated_at=? WHERE id=?',[jsonText([$m['image']]),now(),'reposicao']);
 sql('UPDATE pages SET revision=revision+1,updated_at=? WHERE name=?',[now(),'products']);
 if(doc('products')['data']!==$expected)throw new RuntimeException('Alteração inesperada no catálogo.');
 $backup=STORAGE.'/backups/reposicao-capa-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 audit('catalog:reposicao:category-cover');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['category'=>'reposicao','image'=>$m['image'],'backup'=>$backup,'appliedAt'=>now(),'onlyCategoryImageChanged'=>true]));
 echo "Capa de Peças de Reposição cadastrada; demais conteúdos preservados.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
