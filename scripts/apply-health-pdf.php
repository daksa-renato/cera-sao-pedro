<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/saude-pdf-20261208';
$data=json_decode(file_get_contents($folder.'/conteudo.json'),true,512,JSON_THROW_ON_ERROR);
$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
if(count($data['blocks'])!==6||count($manifest)!==6)throw new RuntimeException('Esperados seis blocos e seis ilustrações.');
$lookup=array_column($manifest,null,'key');
foreach($data['blocks'] as &$block){if(!isset($lookup[$block['key']]))throw new RuntimeException('Ilustração ausente.');$block['image']=$lookup[$block['key']]['image'];unset($block['key']);}unset($block);
validateDoc('health',$data);$current=doc('health');
foreach($manifest as $m){$info=getimagesize($m['file']);if(!$info||$info[0]!==$m['width']||$info[1]!==$m['height'])throw new RuntimeException('Confira as dimensões da ilustração.');$dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar a ilustração.');chmod($dest,0600);}}
$db->beginTransaction();try{
 $row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['health'])->fetch();if((int)$row['revision']!==$current['revision'])throw new RuntimeException('A página mudou durante a preparação.');
 foreach($manifest as $m){
  upsertRecord('media',['id'=>$m['id'],'filename'=>$m['filename'],'original_name'=>$m['originalName'],'mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>$m['width'],'height'=>$m['height']]);
  upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>$m['caption'],'width'=>$m['width'],'height'=>$m['height']],['image']);
 }
 $base=persistData('health',$data);$title=$base['title'];$intro=$base['intro'];unset($base['title'],$base['intro']);
 sql('UPDATE pages SET data=?,title=?,intro=?,revision=revision+1,updated_at=? WHERE name=?',[jsonText($base),$title,$intro,now(),'health']);
 if(doc('health')['data']!=$data)throw new RuntimeException('Divergência no conteúdo da página.');
 $backup=STORAGE.'/backups/saude-pdf-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 audit('health:replace-from-pdf:6-ink-illustrations');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['blocks'=>6,'images'=>6,'backup'=>$backup,'appliedAt'=>now(),'correctedLeftHand'=>true]));
 echo "Saúde e Bem-Estar refeita com seis blocos do PDF e seis ilustrações, incluindo a mão esquerda corrigida.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
