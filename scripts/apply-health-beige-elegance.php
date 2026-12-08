<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/saude-bege-elegance-20261208';
$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
$current=['health'=>doc('health'),'home'=>doc('home')];
$expected=array_map(fn($d)=>$d['data'],$current);
$lookup=array_column($manifest['media'],null,'key');
$keys=['filtracao','frescor','bem-estar','barro-ao-copo','durabilidade','sem-tomada'];
if(count($expected['health']['blocks'])!==6)throw new RuntimeException('Confira os seis blocos de Saúde.');
foreach($expected['health']['blocks'] as $i=>&$block)$block['image']=$lookup[$keys[$i]]['image'];unset($block);
$found=false;foreach($expected['home']['filters']['cards'] as &$card)if($card['id']==='elegance'){$card['render']=$manifest['photo'];$card['sketch']=$lookup['elegance-draft']['image'];$found=true;}unset($card);
if(!$found)throw new RuntimeException('Cartão Elegance ausente.');
foreach($expected as $name=>$data)validateDoc($name,$data);
foreach($manifest['media'] as $m){$info=getimagesize($m['file']);if(!$info||$info[0]!==$m['width']||$info[1]!==$m['height']||$info['mime']!=='image/png')throw new RuntimeException('PNG inválido.');$dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar PNG.');chmod($dest,0600);}}
$db->beginTransaction();try{
 foreach($current as $name=>$doc){$row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',[$name])->fetch();if((int)$row['revision']!==$doc['revision'])throw new RuntimeException('O conteúdo mudou durante a preparação.');}
 foreach($manifest['media'] as $m){upsertRecord('media',['id'=>$m['id'],'filename'=>$m['filename'],'original_name'=>$m['originalName'],'mime'=>$m['mime'],'size'=>$m['size'],'created_at'=>now(),'width'=>$m['width'],'height'=>$m['height']]);upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>$m['caption'],'width'=>$m['width'],'height'=>$m['height']],['image']);}
 foreach($expected as $name=>$data){$base=persistData($name,$data);$title=$base['title']??'';$intro=$base['intro']??'';unset($base['title'],$base['intro']);sql('UPDATE pages SET data=?,title=?,intro=?,revision=revision+1,updated_at=? WHERE name=?',[jsonText($base),$title,$intro,now(),$name]);if(doc($name)['data']!=$data)throw new RuntimeException('Divergência no conteúdo de '.$name);}
 $backup=STORAGE.'/backups/saude-elegance-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);audit('health:transparent-ink:home:elegance-photo-draft');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['healthPngs'=>6,'elegancePhotoAndDraft'=>true,'backup'=>$backup,'appliedAt'=>now()]));echo "Saúde: seis PNGs transparentes. Home: foto e draft Elegance cadastrados.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
