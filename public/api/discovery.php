<?php
if(!defined('CMS_BOOTSTRAP')){http_response_code(404);exit;}
function siteRecords(array $public): array {
 $records=['/'=>['name'=>'Início','title'=>$public['home']['hero']['title'],'intro'=>$public['home']['hero']['subtitle']]];
 foreach(['/produtos'=>'products','/saude'=>'health','/a-sao-pedro'=>'institutional','/catalogo'=>'catalog','/qualidade'=>'quality','/para-sua-loja'=>'shop','/blog'=>'blog','/arquitetura'=>'architecture'] as $path=>$module){$p=$public[$module];$records[$path]=['name'=>match($module){'institutional'=>'Institucional','shop'=>'Sua Loja',default=>$p['title']},'title'=>$p['title'],'intro'=>$p['intro']??$p['description']??$p['heroText']??'','module'=>$module];}
 $contact=$public['settings']['company']['contact'];$records['/contato']=['name'=>'Contato','title'=>$contact['pageTitle'],'intro'=>$contact['pageIntro']];
 $cats=array_column($public['products']['categories'],null,'id');
 foreach($cats as $c)$records[companyCategoryPath($c,$cats)]=['name'=>$c['name'],'title'=>$c['name'],'intro'=>$c['description'],'body'=>$c['body'],'categoryId'=>$c['id']];
 foreach($public['products']['products'] as $p)if(isset($cats[$p['categoryId']]))$records[companyCategoryPath($cats[$p['categoryId']],$cats).'/'.$p['slug']]=['name'=>$p['name'],'title'=>$p['name'],'intro'=>$p['description'],'body'=>$p['body'],'product'=>$p];
 foreach($public['blog']['posts'] as $p)$records['/blog/'.$p['slug']]=['name'=>$p['title'],'title'=>$p['title'],'intro'=>$p['summary'],'body'=>$p['body'],'post'=>$p];
 return $records;
}
function siteSitemap(array $public): string {
 $origin=rtrim($public['settings']['company']['seo']['canonicalOrigin'],'/');
 $xml='<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
 foreach(siteRecords($public) as $path=>$record){
  $xml.='<url><loc>'.htmlspecialchars($origin.$path,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc>';
  foreach($record['product']['images']??[] as $image){$src=str_starts_with($image,'/')?$origin.$image:$image;$xml.='<image:image><image:loc>'.htmlspecialchars($src,ENT_XML1|ENT_QUOTES,'UTF-8').'</image:loc></image:image>';}
  $xml.='</url>';
 }
 return $xml.'</urlset>';
}
function siteStructuredData(string $path,array $public): array {
 $records=siteRecords($public);if(!isset($records[$path]))return [];
 $c=$public['settings']['company'];$origin=rtrim($c['seo']['canonicalOrigin'],'/');$url=$origin.$path;$record=$records[$path];
 $page=['@type'=>$path==='/blog'?'CollectionPage':($path==='/contato'?'ContactPage':'WebPage'),'@id'=>$url.'#webpage','url'=>$url,'name'=>preg_replace('/\s+/u',' ',$record['title']),'description'=>$record['intro'],'inLanguage'=>'pt-BR','isPartOf'=>['@id'=>$origin.'/#website'],'about'=>['@id'=>$origin.'/#organization']];
 $graph=[['@type'=>'WebSite','@id'=>$origin.'/#website','url'=>$origin.'/','name'=>$c['brand']['brandName'],'inLanguage'=>'pt-BR','publisher'=>['@id'=>$origin.'/#organization']]];
 $crumbs=[['@type'=>'ListItem','position'=>1,'name'=>'Início','item'=>$origin.'/']];$prefix='';
 if($path!=='/')foreach(explode('/',trim($path,'/')) as $part){$prefix.='/'.$part;if(isset($records[$prefix]))$crumbs[]=['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>preg_replace('/\s+/u',' ',$records[$prefix]['name']),'item'=>$origin.$prefix];}
 if(count($crumbs)>1){$page['breadcrumb']=['@id'=>$url.'#breadcrumb'];$graph[]=['@type'=>'BreadcrumbList','@id'=>$url.'#breadcrumb','itemListElement'=>$crumbs];}
 if(isset($record['post'])){
  $post=$record['post'];$article=['@type'=>'BlogPosting','@id'=>$url.'#article','url'=>$url,'headline'=>$post['title'],'description'=>$post['summary'],'articleBody'=>$post['body'],'inLanguage'=>'pt-BR','mainEntityOfPage'=>['@id'=>$page['@id']],'publisher'=>['@id'=>$origin.'/#organization']];
  if($post['image'])$article['image']=str_starts_with($post['image'],'/')?$origin.$post['image']:$post['image'];
  $row=sql('SELECT updated_at FROM articles WHERE id=? AND archived_at IS NULL',[$post['id']])->fetch();if($row)$article['dateModified']=date('c',strtotime($row['updated_at']));
  $page['mainEntity']=['@id'=>$article['@id']];$graph[]=$article;
 }elseif($path==='/blog'){$page['mainEntity']=['@type'=>'ItemList','itemListElement'=>array_map(fn($post,$index)=>['@type'=>'ListItem','position'=>$index+1,'url'=>$origin.'/blog/'.$post['slug'],'name'=>$post['title']],$public['blog']['posts'],array_keys($public['blog']['posts']))];}
 if(isset($record['product'])){
  $p=$record['product'];$variants=$p['staircase']['enabled']?$p['staircase']['items']:[];
  $entity=['@type'=>count($variants)>1?'ProductGroup':'Product','@id'=>$url.'#product','url'=>$url,'name'=>$p['name'],'description'=>$p['description'],'category'=>$records[substr($path,0,strrpos($path,'/'))]['name']??'Cerâmica','material'=>$p['materials'],'brand'=>['@type'=>'Brand','name'=>$c['brand']['brandName']],'manufacturer'=>['@id'=>$origin.'/#organization']];
  $entity['image']=array_map(fn($image)=>str_starts_with($image,'/')?$origin.$image:$image,$p['images']);
  $entity['additionalProperty']=[];
  foreach(['capacity'=>'Capacidades e configurações','dimensions'=>'Medidas','specifications'=>'Informações do produto'] as $key=>$label)if($p[$key])$entity['additionalProperty'][]=['@type'=>'PropertyValue','name'=>$label,'value'=>$p[$key]];
  if($variants){$entity['productGroupID']=$p['slug'];$entity['variesBy']=['https://schema.org/size'];$entity['hasVariant']=array_map(function($v)use($p,$url,$origin){return ['@type'=>'Product','@id'=>$url.'#variant-'.$v['id'],'name'=>$p['name'].' — '.$v['subtitle'],'size'=>$v['subtitle'],'description'=>$v['description'],'image'=>str_starts_with($v['image'],'/')?$origin.$v['image']:$v['image'],'isVariantOf'=>['@id'=>$url.'#product']];},$variants);}
  $page['mainEntity']=['@id'=>$entity['@id']];$graph[]=$entity;
  foreach($p['images'] as $image){$meta=$public['imageMetadata'][$image]??null;if(!$meta)continue;$graph[]=['@type'=>'ImageObject','@id'=>$origin.$image.'#image','contentUrl'=>$origin.$image,'name'=>$meta['title'],'description'=>$meta['alt'],'caption'=>$meta['caption'],'width'=>(int)$meta['width'],'height'=>(int)$meta['height']];}
 }
 $graph[]=$page;return ['@context'=>'https://schema.org','@graph'=>$graph];
}
// Conteúdo real no HTML inicial e para navegação sem JavaScript. A aplicação usa
// o mesmo conjunto público ao iniciar, sem publicar rascunhos nem duplicar dados privados.
function siteReadableHtml(string $path,array $public): string {
 $records=siteRecords($public);if(!isset($records[$path]))return '';
 $record=$records[$path];$escape=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 $copy=function($text)use($escape){return implode('',array_map(fn($p)=>'<p>'.nl2br($escape($p)).'</p>',preg_split('/\n\s*\n/u',trim((string)$text),-1,PREG_SPLIT_NO_EMPTY)));};
 $html='<main id="conteudo" style="max-width:1200px;margin:auto;padding:32px"><nav aria-label="Navegação"><a href="/">'.$escape($public['settings']['siteName']).'</a> · <a href="/produtos">Produtos</a> · <a href="/blog">Blog</a> · <a href="/contato">Contato</a></nav><h1>'.$escape($record['title']).'</h1>'.$copy($record['intro']).$copy($record['body']??'');
 $module=$record['module']??'';
 if(in_array($module,['health','quality','institutional'],true))foreach($public[$module][$module==='institutional'?'steps':'blocks'] as $block)$html.='<section><h2>'.$escape($block['title']).'</h2>'.$copy($block['callout']??'').$copy($block['body']).'</section>';
 if($module==='institutional')$html.='<section><h2>'.$escape($public[$module]['closingTitle']).'</h2>'.$copy($public[$module]['closingBody']).'</section>';
 if($path==='/contato'){$contact=$public['settings']['company']['contact'];if($contact['phone'])$html.='<p>Telefone: <a href="tel:+'.$escape($contact['phone']).'">'.$escape($contact['phone']).'</a></p>';if($contact['commercialEmail'])$html.='<p>E-mail: <a href="mailto:'.$escape($contact['commercialEmail']).'">'.$escape($contact['commercialEmail']).'</a></p>';foreach($public['settings']['company']['addresses']['locations'] as $location)$html.='<address>'.$escape($location['streetAddress']?:$location['legacyAddressText']).' '.$escape($location['city']).' '.$escape($location['state']).'</address>'; }
 if($module==='institutional'){$institutional=$public['institutional'];$html.='<section><h2>'.$escape($institutional['closingTitle']).'</h2>'.$copy($institutional['closingBody']);if($institutional['closingImage'])$html.='<img src="'.$escape($institutional['closingImage']).'" alt="'.$escape($institutional['closingImageAlt']).'" width="1600" height="1075" loading="lazy" style="max-width:100%;height:auto">';$html.='</section>'; }
 if($module==='shop')$html.=$copy($public[$module]['body']);
 foreach($records as $url=>$child){$show=($path==='/blog'&&isset($child['post']))||($path==='/produtos'&&isset($child['categoryId']))||(isset($record['categoryId'])&&isset($child['product'])&&$child['product']['categoryId']===$record['categoryId']);if($show)$html.='<article><h2><a href="'.$escape($url).'">'.$escape($child['title']).'</a></h2>'.$copy($child['intro']).'</article>';}
 if(isset($record['product'])){
  foreach($record['product']['images'] as $image){$meta=$public['imageMetadata'][$image]??[];$html.='<figure><img src="'.$escape($image).'" alt="'.$escape($meta['alt']??$record['product']['name']).'" title="'.$escape($meta['title']??$record['product']['name']).'" width="'.(int)($meta['width']??900).'" height="'.(int)($meta['height']??600).'" loading="lazy" style="max-width:100%;height:auto">'.(!empty($meta['caption'])?'<figcaption>'.$escape($meta['caption']).'</figcaption>':'').'</figure>';}
  if($record['product']['staircase']['enabled'])foreach($record['product']['staircase']['items'] as $variant)$html.='<section><h2>'.$escape($record['product']['name'].' — '.$variant['subtitle']).'</h2>'.$copy($variant['description']).'</section>';
 }
 if(isset($record['product']))foreach(['capacity'=>'Capacidades e configurações','dimensions'=>'Medidas','materials'=>'Materiais','specifications'=>'Informações do produto'] as $key=>$label)if($record['product'][$key])$html.='<h2>'.$label.'</h2>'.$copy($record['product'][$key]);
 if($module==='architecture')foreach($public[$module]['items'] as $item)$html.='<h2>'.$escape($item['title']).'</h2>'.$copy($item['description']);
 return $html.'<p>Atendimento comercial exclusivo para empresas com CNPJ.</p><a href="/contato">Falar com o Comercial</a></main>';
}
