<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
function validateStaircase(mixed $value): void {
 if($value===[])return; // Campo ausente em um cliente anterior à ampliação.
 if(!is_array($value)||!is_bool($value['enabled']??null)||!is_array($value['items']??null)||!array_is_list($value['items']))fail('Revise a Escadinha de Produtos.',422);
 foreach(array_keys($value) as $key)if(!in_array($key,['enabled','items'],true))fail('Campo desconhecido na Escadinha de Produtos.',422);
 $items=$value['items'];$count=count($items);
 if($count>30||$value['enabled']&&$count<2)fail('A Escadinha de Produtos deve ter entre 2 e 30 variações.',422);
 $ids=[];
 foreach($items as $i=>$item){
  $position=$i+1;
  if(!is_array($item)||!preg_match('/^[a-f0-9]{24,32}$/',(string)($item['id']??''))||isset($ids[$item['id']]))fail('Identificador inválido ou repetido nas variações.',422);
  $ids[$item['id']]=true;
  foreach(array_keys($item) as $key)if(!in_array($key,['id','image','subtitle','liters','description'],true))fail('Campo desconhecido na variação '.$position.'.',422);
  foreach(['image'=>500,'subtitle'=>120,'description'=>2000] as $key=>$limit)if(!is_string($item[$key]??null)||mb_strlen($item[$key])>$limit)fail('Revise o texto da variação '.$position.'.',422);
  if($item['image']!==''&&companyImageReference($item['image'])===null)fail('Envie uma imagem válida para a variação '.$position.'.',422);
  $liters=str_replace(',','.',(string)($item['liters']??''));
  if($value['enabled']&&trim($item['subtitle'])==='')fail('Preencha o subtítulo da variação '.$position.'.',422);
  if($liters!==''&&(!preg_match('/^[0-9]{1,7}(?:\.[0-9]{1,2})?$/',$liters)||(float)$liters<=0))fail('Informe a quantidade de litros da variação '.$position.'.',422);
 }
}
function validateProductStaircases(array $products): void {
 $owners=array_column(sql('SELECT id,product_id FROM product_variants')->fetchAll(),'product_id','id');$ids=[];
 foreach($products as $product)foreach($product['staircase']['items']??[] as $variant){
  $id=$variant['id'];if(isset($ids[$id])||isset($owners[$id])&&$owners[$id]!==$product['id'])fail('Cada variação deve pertencer a um único produto.',422);
  $ids[$id]=true;
 }
}
function storeProductStaircase(string $id,array $value): void {
 sql('UPDATE product_variants SET archived_at=now() WHERE product_id=? AND archived_at IS NULL',[$id]);
 foreach($value['items']??[] as $position=>$variant)upsertRecord('product_variants',['id'=>$variant['id'],'product_id'=>$id,'image'=>$variant['image'],'subtitle'=>trim($variant['subtitle']),'liters'=>$variant['liters']===''?null:str_replace(',','.',(string)$variant['liters']),'description'=>$variant['description'],'position'=>$position,'archived_at'=>null,'updated_at'=>now()]);
}
function readProductStaircases(): array {
 $out=[];
 foreach(sql('SELECT * FROM product_variants WHERE archived_at IS NULL ORDER BY product_id,position,id')->fetchAll() as $row){
  $liters=$row['liters']===null?'':rtrim(rtrim((string)$row['liters'],'0'),'.');
  $out[$row['product_id']][]=['id'=>$row['id'],'image'=>$row['image'],'subtitle'=>$row['subtitle'],'liters'=>$liters,'description'=>$row['description']];
 }
 return $out;
}
