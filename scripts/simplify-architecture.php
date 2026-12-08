<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$current=doc('architecture');$expected=$current['data'];
$expected['intro']='Cerâmica artesanal, texturas naturais e formas orgânicas para ambientes acolhedores, com personalidade e brasilidade.';
$postId='f61251443ac6fa7c1170b329';$found=false;
foreach($expected['items'] as $item)if($item['id']===$postId){if($item['title']!=='Um espaço para apresentar a família São Pedro')throw new RuntimeException('Confira o post do PDV.');$found=true;}
if(!$found)throw new RuntimeException('Post do PDV não encontrado.');
$expected['items']=array_values(array_filter($expected['items'],fn($item)=>$item['id']!==$postId));
validateDoc('architecture',$expected);
$db->beginTransaction();try{
 $row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['architecture'])->fetch();if((int)$row['revision']!==$current['revision'])throw new RuntimeException('A página mudou durante a preparação.');
 $base=persistData('architecture',$expected);$title=$base['title'];$intro=$base['intro'];unset($base['title'],$base['intro']);
 sql('UPDATE pages SET data=?,title=?,intro=?,revision=revision+1,updated_at=? WHERE name=?',[jsonText($base),$title,$intro,now(),'architecture']);
 if(doc('architecture')['data']!==$expected)throw new RuntimeException('Alteração inesperada na página.');
 $backup=STORAGE.'/backups/arquitetura-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 audit('architecture:short-intro:remove-pdv');$db->commit();
 echo "Banner reduzido em aproximadamente 80% das palavras. Post do PDV removido da página.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
