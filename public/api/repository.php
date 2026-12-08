<?php
if(!defined('CMS_BOOTSTRAP')){http_response_code(404);exit;}
// A API mantém o contrato dos editores; este repositório separa os três padrões de conteúdo.
const SECTION_PATHS=[
 'home'=>['highlights'=>'proof_icon','filters.cards'=>'filter_family','others.cards'=>'product_showcase','editorial'=>'editorial_feature','quality.items'=>'quality_highlight','reach.items'=>'reach_story'],
 'institutional'=>['steps'=>'production_step'], 'health'=>['blocks'=>'editorial_block'], 'quality'=>['blocks'=>'editorial_block']
];
function pathGet(array $data,string $path): mixed {foreach(explode('.',$path) as $key)$data=$data[$key]??[];return $data;}
function pathSet(array &$data,string $path,mixed $value): void {$keys=explode('.',$path);$ref=&$data;foreach($keys as $key){if(!isset($ref[$key]))$ref[$key]=[];$ref=&$ref[$key];}$ref=$value;}
function jsonText(mixed $data): string {return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
function upsertRecord(string $table,array $record,array $keys=['id']): void {
 $columns=array_keys($record);$updates=array_filter($columns,fn($k)=>!in_array($k,$keys,true));
 $sql='INSERT INTO '.$table.'('.implode(',',$columns).') VALUES('.implode(',',array_fill(0,count($columns),'?')).') ON CONFLICT('.implode(',',$keys).') DO UPDATE SET '.implode(',',array_map(fn($k)=>$k.'=EXCLUDED.'.$k,$updates));sql($sql,array_values($record));
}
function persistData(string $name,array $data): array {
 if($name==='home'&&!empty($data['hero']['slides'])){foreach(['title','subtitle','desktop','mobile','alt','primaryLabel','primaryUrl'] as $key)$data['hero'][$key]=$data['hero']['slides'][0][$key]??'';$data['hero']['caption']='';$data['hero']['secondaryLabel']='Falar com o comercial';$data['hero']['secondaryUrl']='#comercial';}
 foreach(SECTION_PATHS[$name]??[] as $path=>$type){
  $section=$name.':'.$path;upsertRecord('page_sections',['id'=>$section,'page_name'=>$name,'field_path'=>$path,'type'=>$type,'updated_at'=>now()]);
  sql('UPDATE section_items SET archived_at=now() WHERE section_id=?',[$section]);
  foreach(pathGet($data,$path) as $i=>$item){$extra=$item;foreach(['id','title','body','image','active'] as $k)unset($extra[$k]);
   upsertRecord('section_items',['section_id'=>$section,'item_key'=>$item['id'],'title'=>$item['title']??'','body'=>$item['body']??'','image'=>$item['image']??'','active'=>$item['active']??true,'position'=>$i,'extra'=>jsonText($extra),'archived_at'=>null,'updated_at'=>now()],['section_id','item_key']);
  }
  pathSet($data,$path,[]);
 }
 if($name==='products'){
  sql('UPDATE products SET archived_at=now() WHERE archived_at IS NULL');sql('UPDATE categories SET archived_at=now() WHERE archived_at IS NULL');
  foreach($data['categories'] as $i=>$c)upsertRecord('categories',['id'=>$c['id'],'parent_id'=>($c['parentId']??'')?:null,'name'=>$c['name'],'slug'=>$c['slug'],'description'=>$c['description']??'','body'=>$c['body']??'','images'=>jsonText($c['images']??[]),'position'=>$i,'active'=>$c['active']??true,'archived_at'=>null,'updated_at'=>now()]);
  foreach($data['products'] as $i=>$p)upsertRecord('products',['id'=>$p['id'],'category_id'=>$p['categoryId'],'seo_title'=>$p['seoTitle']??'','seo_description'=>$p['seoDescription']??'','name'=>$p['name'],'slug'=>$p['slug'],'description'=>$p['description']??'','body'=>$p['body']??'','images'=>jsonText($p['images']??[]),'capacity'=>$p['capacity']??'','dimensions'=>$p['dimensions']??'','materials'=>$p['materials']??'','specifications'=>$p['specifications']??'','launch'=>$p['launch']??false,'featured'=>$p['featured']??false,'active'=>$p['active']??true,'staircase_enabled'=>$p['staircase']['enabled']??false,'position'=>$i,'archived_at'=>null,'updated_at'=>now()]);
  foreach($data['products'] as $product)storeProductStaircase($product['id'],$product['staircase']??[]);
  $data['categories']=[];$data['products']=[];
 }
 if($name==='blog'){
  sql('UPDATE articles SET archived_at=now() WHERE archived_at IS NULL');
  foreach($data['posts'] as $i=>$p)upsertRecord('articles',['id'=>$p['id'],'title'=>$p['title'],'slug'=>$p['slug'],'summary'=>$p['summary']??'','body'=>$p['body']??'','image'=>$p['image']??'','status'=>$p['status'],'publish_at'=>($p['publishAt']??'')?:null,'featured'=>$p['featured']??false,'position'=>$i,'archived_at'=>null,'updated_at'=>now()]);
  sql('DELETE FROM article_relations');foreach($data['posts'] as $p)foreach($p['relatedIds']??[] as $id)sql('INSERT INTO article_relations VALUES(?,?) ON CONFLICT DO NOTHING',[$p['id'],$id]);
  $data['posts']=[];
 }
 if($name==='architecture'){
  sql('UPDATE architecture_items SET archived_at=now() WHERE archived_at IS NULL');foreach($data['items'] as $i=>$p)upsertRecord('architecture_items',['id'=>$p['id'],'title'=>$p['title'],'description'=>$p['description']??'','image'=>$p['image']??'','active'=>$p['active']??true,'position'=>$i,'archived_at'=>null,'updated_at'=>now()]);$data['items']=[];
 }
 return $data;
}
function saveDoc(string $name,array $data,int $revision): bool {
 global $db;$db->beginTransaction();try{
  $row=sql('SELECT revision FROM pages WHERE name=? FOR UPDATE',[$name])->fetch();if(!$row||(int)$row['revision']!==$revision){$db->rollBack();return false;}
  $base=persistData($name,$data);$title=$base['title']??'';$intro=$base['intro']??'';unset($base['title'],$base['intro']);
  sql('UPDATE pages SET data=?,title=?,intro=?,revision=revision+1,updated_at=? WHERE name=?',[jsonText($base),$title,$intro,now(),$name]);$db->commit();return true;
 }catch(Throwable $e){$db->rollBack();throw $e;}
}
function initializePages(): void {
 global $db;$seed=json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR);
 foreach($seed as $name=>$data){$db->beginTransaction();try{$insert=sql('INSERT INTO pages(name,template) VALUES(?,?) ON CONFLICT DO NOTHING',[$name,in_array($name,['health','quality'])?'editorial_feed':$name]);if($insert->rowCount()){$base=persistData($name,$data);$title=$base['title']??'';$intro=$base['intro']??'';unset($base['title'],$base['intro']);sql('UPDATE pages SET data=?,title=?,intro=? WHERE name=?',[jsonText($base),$title,$intro,$name]);}$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}}
}
function doc(string $name): array {
 $row=sql('SELECT * FROM pages WHERE name=?',[$name])->fetch();$data=json_decode($row['data'],true);
 if(array_key_exists('title',json_decode(file_get_contents(__DIR__.'/seed.json'),true)[$name]))$data['title']=$row['title'];
 if(array_key_exists('intro',json_decode(file_get_contents(__DIR__.'/seed.json'),true)[$name]))$data['intro']=$row['intro'];
 foreach(SECTION_PATHS[$name]??[] as $path=>$type){$items=sql('SELECT * FROM section_items WHERE section_id=? AND archived_at IS NULL ORDER BY position,item_key',[$name.':'.$path])->fetchAll();pathSet($data,$path,array_map(fn($r)=>array_merge(json_decode($r['extra'],true),['id'=>$r['item_key'],'title'=>$r['title'],'body'=>$r['body'],'image'=>$r['image'],'active'=>(bool)$r['active']]),$items));}
 if($name==='products'){
  $staircases=readProductStaircases();
  $data['categories']=array_map(fn($c)=>['id'=>$c['id'],'name'=>$c['name'],'slug'=>$c['slug'],'parentId'=>$c['parent_id']??'','description'=>$c['description'],'body'=>$c['body'],'images'=>json_decode($c['images'],true),'active'=>(bool)$c['active']],sql('SELECT * FROM categories WHERE archived_at IS NULL ORDER BY position,id')->fetchAll());
  $data['products']=array_map(fn($p)=>['id'=>$p['id'],'name'=>$p['name'],'slug'=>$p['slug'],'categoryId'=>$p['category_id'],'seoTitle'=>$p['seo_title'],'seoDescription'=>$p['seo_description'],'description'=>$p['description'],'body'=>$p['body'],'images'=>json_decode($p['images'],true),'capacity'=>$p['capacity'],'dimensions'=>$p['dimensions'],'materials'=>$p['materials'],'specifications'=>$p['specifications'],'launch'=>(bool)$p['launch'],'featured'=>(bool)$p['featured'],'active'=>(bool)$p['active'],'staircase'=>['enabled'=>(bool)$p['staircase_enabled'],'items'=>$staircases[$p['id']]??[]]],sql('SELECT * FROM products WHERE archived_at IS NULL ORDER BY position,id')->fetchAll());
 }
 if($name==='blog'){
  $relations=[];foreach(sql('SELECT article_id,related_id FROM article_relations ORDER BY article_id,related_id')->fetchAll() as $relation)$relations[$relation['article_id']][]=$relation['related_id'];
  $data['posts']=array_map(fn($p)=>['id'=>$p['id'],'title'=>$p['title'],'slug'=>$p['slug'],'summary'=>$p['summary'],'body'=>$p['body'],'image'=>$p['image'],'status'=>$p['status'],'publishAt'=>$p['publish_at']?date('c',strtotime($p['publish_at'])):'','featured'=>(bool)$p['featured'],'relatedIds'=>$relations[$p['id']]??[]],sql('SELECT * FROM articles WHERE archived_at IS NULL ORDER BY position,id')->fetchAll());
 }
 if($name==='architecture')$data['items']=array_map(fn($p)=>['id'=>$p['id'],'title'=>$p['title'],'description'=>$p['description'],'image'=>$p['image'],'active'=>(bool)$p['active']],sql('SELECT * FROM architecture_items WHERE archived_at IS NULL ORDER BY position,id')->fetchAll());
 if($name==='institutional'){$data['closingImage']??='';$data['closingImageAlt']??='';}
 if($name==='home'&&!isset($data['hero']['slides'])){$h=$data['hero'];$data['hero']['slides']=[['id'=>'home-banner-original','title'=>$h['title'],'subtitle'=>$h['subtitle'],'desktop'=>$h['desktop'],'mobile'=>$h['mobile']?:$h['desktop'],'alt'=>$h['alt'],'primaryLabel'=>$h['primaryLabel'],'primaryUrl'=>$h['primaryUrl']]];}
 return ['data'=>$data,'revision'=>(int)$row['revision'],'updatedAt'=>$row['updated_at']];
}
