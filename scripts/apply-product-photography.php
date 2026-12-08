<?php
declare(strict_types=1);define('CMS_CLI',true);require dirname(__DIR__).'/public/api/index.php';
$patch=json_decode(file_get_contents(dirname(__DIR__).'/outputs/aplicacao-fotos-20261129/aplicacao-patch.json'),true,512,JSON_THROW_ON_ERROR);$current=doc('products');$home=doc('home');
if($current['revision']!==$patch['expectedRevision'])throw new RuntimeException('O catálogo mudou. Reprepare a importação.');
$backup=STORAGE.'/backups/fotografias-seo-'.gmdate('Ymd-His');mkdir($backup,0700,true);file_put_contents($backup.'/conteudo.json',jsonText(['products'=>$current,'home'=>$home]));chmod($backup.'/conteudo.json',0600);
$data=$current['data'];$updates=array_column($patch['products'],null,'id');foreach($data['products'] as &$p)if(isset($updates[$p['id']]))$p=array_merge($p,$updates[$p['id']]);unset($p);
foreach($data['categories'] as &$c)if(isset($patch['categories'][$c['id']]))$c['images']=[$patch['categories'][$c['id']],...array_slice($c['images'],1)];unset($c);
function replacePhotography(mixed $v,array $map): mixed {if(is_string($v))return $map[$v]??$v;if(is_array($v))foreach($v as &$e)$e=replacePhotography($e,$map);return $v;}
$homeData=replacePhotography($home['data'],$patch['oldToNew']);$dry=in_array('--dry-run',$argv,true);$created=[];$db->beginTransaction();
try{
 foreach($patch['media'] as $m){$dest=STORAGE.'/uploads/'.$m['filename'];if(!$dry&&!is_file($dest)){if(!copy($m['source'],$dest))throw new RuntimeException('Falha na cópia.');chmod($dest,0600);$created[]=$dest;}
 upsertRecord('media',['id'=>$m['id'],'filename'=>$m['filename'],'original_name'=>basename($m['source']),'mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>900,'height'=>600]);upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>$m['caption'],'width'=>900,'height'=>600],['image']);}
 validateDoc('products',$data);validateDoc('home',$homeData);if($dry){$db->rollBack();echo "Validados 21 produtos e 66 imagens; nenhuma gravação.\n";exit;}
 foreach(['products'=>[$data,$current['revision']],'home'=>[$homeData,$home['revision']]] as $name=>[$content,$revision]){if($name==='home'&&$content===$home['data'])continue;$row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',[$name])->fetch();if((int)$row['revision']!==$revision)throw new RuntimeException('Edição simultânea: '.$name);$base=persistData($name,$content);$title=$base['title']??'';$intro=$base['intro']??'';unset($base['title'],$base['intro']);sql('UPDATE pages SET data=?,title=?,intro=?,revision=revision+1,updated_at=? WHERE name=?',[jsonText($base),$title,$intro,now(),$name]);}
 audit('catalog:photography-seo:66-images:21-products');$db->commit();file_put_contents(dirname(__DIR__).'/outputs/aplicacao-fotos-20261129/resultado.json',jsonText(['products'=>count($updates),'images'=>count($patch['media']),'backup'=>$backup,'appliedAt'=>now(),'homeUpdated'=>$homeData!==$home['data']]));echo "Aplicadas 66 imagens a 21 produtos; backup preservado.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();foreach($created as $f)if(is_file($f))unlink($f);throw $e;}
