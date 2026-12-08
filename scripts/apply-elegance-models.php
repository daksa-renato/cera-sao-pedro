<?php
declare(strict_types=1);define('CMS_CLI',true);require dirname(__DIR__).'/public/api/index.php';
$folder=dirname(__DIR__).'/outputs/elegance-20261204';$manifest=json_decode(file_get_contents($folder.'/manifesto.json'),true,512,JSON_THROW_ON_ERROR);
if(array_column($manifest,'liters')!==[4,6,10,12,16,20])throw new RuntimeException('Revise as seis capacidades Elegance.');
$current=doc('products');$data=$current['data'];$traditional=null;$existing=null;$catIndex=null;
foreach($data['products'] as $p){if($p['categoryId']==='tradicional')$traditional=$p;if($p['categoryId']==='premium-elegance')$existing=$p;}
foreach($data['categories'] as $i=>$c)if($c['id']==='premium-elegance')$catIndex=$i;
if(!$traditional||$catIndex===null)throw new RuntimeException('Linhas de origem ou destino não encontradas.');
$unchanged=[];foreach($data['products'] as $p)if(in_array($p['categoryId'],['tradicional','acrilico']))$unchanged[$p['id']]=hash('sha256',jsonText($p));
$cover=$manifest[5]['image'];$category=&$data['categories'][$catIndex];
$category['description']='O filtro de cerâmica com acabamento Elegance, em seis capacidades para compor o seu mix.';
$category['body']="Corpo cerâmico, dois reservatórios e filtração por gravidade formam a construção da Linha Premium Elegance São Pedro. As diferentes capacidades permitem escolher entre conjuntos compactos e modelos de maior capacidade.\n\nA linha reúne opções de 4, 6, 10, 12, 16 e 20 litros, com a identidade do barro e os detalhes de acabamento Elegance. Compare as capacidades lado a lado e converse com nossa equipe para planejar a seleção da sua loja.";
$category['images']=[$cover];$category['active']=true;unset($category);
$product=$traditional;$product['id']=$existing['id']??substr(hash('sha256','sao-pedro:premium-elegance'),0,24);
$product['slug']=$existing['slug']??'filtro-premium-elegance-sao-pedro';$product['name']='Filtro de Cerâmica Premium Elegance';$product['categoryId']='premium-elegance';
$product['description']='O acabamento Elegance em seis capacidades: 4, 6, 10, 12, 16 e 20 litros.';
$product['body']="O filtro Premium Elegance São Pedro utiliza a gravidade para conduzir a água do reservatório superior ao inferior através da vela. Seu corpo de cerâmica, os detalhes do acabamento Elegance e a torneira metálica em tom rosé compõem a identidade da linha.\n\nOs tamanhos ficam reunidos nesta família para facilitar a escolha do mix. Compare as opções de 4, 6, 10, 12, 16 e 20 litros e consulte nossa equipe comercial para confirmar as medidas e a configuração de cada modelo.";
$product['images']=[$cover];$product['capacity']='Capacidades da linha Elegance: 4 L, 6 L, 10 L, 12 L, 16 L e 20 L.';$product['dimensions']='';$product['materials']='Cerâmica artesanal';$product['specifications']='Acabamento Elegance e torneira metálica em tom rosé. Consulte nossa equipe para medidas, configuração e disponibilidade por capacidade.';
$product['seoTitle']='Filtro Premium Elegance São Pedro | 4 a 20 litros';$product['seoDescription']='Conheça os filtros São Pedro Premium Elegance nas capacidades de 4, 6, 10, 12, 16 e 20 litros. Compare os tamanhos e converse com o comercial para sua loja.';
$product['launch']=false;$product['active']=true;
$items=[];foreach($manifest as $m)$items[]=['id'=>substr(hash('sha256',$product['id'].':'.$m['liters'].'l'),0,24),'image'=>$m['image'],'subtitle'=>$m['liters'].' L','liters'=>(string)$m['liters'],'description'=>'Linha Premium Elegance'];$product['staircase']=['enabled'=>true,'items'=>$items];
if($existing){foreach($data['products'] as &$p)if($p['id']===$existing['id'])$p=$product;unset($p);}else $data['products'][]=$product;
foreach($manifest as $m){$dest=STORAGE.'/uploads/'.$m['filename'];if(!is_file($dest)){if(!copy($m['file'],$dest))throw new RuntimeException('Falha ao copiar a imagem.');chmod($dest,0600);}}
$db->beginTransaction();try{
 $row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',['products'])->fetch();if((int)$row['revision']!==$current['revision'])throw new RuntimeException('O catálogo mudou. Refaça a preparação.');
 foreach($manifest as $m){upsertRecord('media',['id'=>substr($m['filename'],-29,24),'filename'=>$m['filename'],'original_name'=>'filtro-'.$m['key'].'.webp','mime'=>'image/webp','size'=>$m['size'],'created_at'=>now(),'width'=>600,'height'=>900]);upsertRecord('catalog_image_metadata',['image'=>$m['image'],'alt'=>$m['alt'],'title'=>$m['title'],'caption'=>'Imagem ilustrativa.','width'=>600,'height'=>900],['image']);}
 validateDoc('products',$data);validateProductStaircases($data['products']);
 if(in_array('--dry-run',$argv,true)){$db->rollBack();echo "Elegance validada: seis modelos, fotos e metadados.\n";exit;}
 $backup=STORAGE.'/backups/elegance-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
 $base=persistData('products',$data);$title=$base['title']??'';$intro=$base['intro']??'';unset($base['title'],$base['intro']);sql('UPDATE pages SET data=?,title=?,intro=?,revision=revision+1,updated_at=? WHERE name=?',[jsonText($base),$title,$intro,now(),'products']);
 audit('catalog:elegance:6-models:photography');$db->commit();
 $after=doc('products')['data'];foreach($after['products'] as $p)if(isset($unchanged[$p['id']])&&hash('sha256',jsonText($p))!==$unchanged[$p['id']])throw new RuntimeException('Divergência em uma linha anterior.');
 file_put_contents($folder.'/resultado.json',jsonText(['models'=>6,'productId'=>$product['id'],'backup'=>$backup,'appliedAt'=>now(),'productSlug'=>$product['slug'],'previousLinesPreserved'=>true]));echo "Elegance cadastrada com seis modelos. Tradicional e Acrílica preservadas.\n";
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
