<?php
declare(strict_types=1);define('CMS_CLI',true);require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/filtros-20261203';$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
if(count($manifest)!==15)throw new RuntimeException('São necessárias 15 imagens.');
$current=doc('products');$data=$current['data'];$lookup=[];foreach($manifest as $m)$lookup[$m['line']][]=$m;
$lit=fn($n)=>str_replace('.',',',(string)$n);$updated=[];
foreach($data['products'] as &$p){
 $line=match($p['categoryId']){'tradicional'=>'tradicional','acrilico'=>'acrilica',default=>null};if(!$line)continue;
 $items=[];foreach($lookup[$line] as $m){$old=null;foreach($p['staircase']['items']??[] as $v)if($v['subtitle']==='Nº '.$m['n'])$old=$v['id'];
  $description=$line==='tradicional'?'Reservatórios: '.$lit($m['liters']).' + '.$lit($m['liters'])." L\nMedidas: ".$m['h'].' × '.$m['w'].' × '.$m['w']." cm\n":'Capacidade indicada no catálogo' . "\n";
  $description.=$m['candles'].' '.($m['candles']===1?'vela':'velas');
  $items[]=['id'=>$old??substr(hash('sha256',$p['id'].':modelo:'.$m['n']),0,24),'image'=>$m['image'],'subtitle'=>'Nº '.$m['n'],'liters'=>(string)$m['total'],'description'=>$description];
 }
 $p['staircase']=['enabled'=>true,'items'=>$items];
 if($line==='tradicional'){$p['seoTitle']='Filtro de Barro Tradicional São Pedro | 10 modelos';$p['seoDescription']='Compare os 10 modelos de filtros de barro São Pedro: capacidade total de 4 a 25 litros, medidas e quantidade de velas. Atendimento comercial para lojistas.';}
 else{$p['seoTitle']='Filtro Acrílico São Pedro | 5 modelos e configurações';$p['seoDescription']='Conheça os 5 modelos de filtros São Pedro com cabeça acrílica e base de barro, capacidades indicadas de 4, 5 e 8 litros e opções de 1 a 3 velas.';}
 $updated[]=$p['id'];
}unset($p);
if(count($updated)!==2)throw new RuntimeException('Esperadas duas famílias.');
$backup=STORAGE.'/backups/filtros-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
foreach($manifest as $m){$dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar imagem.');chmod($dest,0600);}}
$db->beginTransaction();try{
 $row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['products'])->fetch();if((int)$row['revision']!==$current['revision'])throw new RuntimeException('O catálogo mudou durante a preparação.');
 foreach($manifest as $m){upsertRecord('media',['id'=>substr($m['filename'],-29,24),'filename'=>$m['filename'],'original_name'=>'filtro-'.$m['key'].'.webp','mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>600,'height'=>900]);upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>'Imagem ilustrativa.','width'=>600,'height'=>900],['image']);}
 validateDoc('products',$data);validateProductStaircases($data['products']);
 if(in_array('--dry-run',$argv,true)){$db->rollBack();echo "Validadas duas famílias: 10 modelos tradicionais e 5 acrílicos.\n";exit;}
 foreach($data['products'] as $p)if(in_array($p['id'],$updated,true)){storeProductStaircase($p['id'],$p['staircase']);sql('UPDATE products SET staircase_enabled=true,seo_title=?,seo_description=?,updated_at=? WHERE id=?',[$p['seoTitle'],$p['seoDescription'],now(),$p['id']]);}
 sql('UPDATE pages SET revision=revision+1,updated_at=? WHERE name=?',[now(),'products']);audit('catalog:filters:15-models:photography');$db->commit();
 file_put_contents($folder.'/resultado.json',jsonText(['models'=>15,'families'=>2,'backup'=>$backup,'appliedAt'=>now()]));echo "Atualizadas as duas linhas, com 15 modelos e imagens. Backup preservado.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
