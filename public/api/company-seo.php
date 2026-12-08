<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
function companyLocalEnvironment(): bool {
 $host=strtolower(explode(':',$_SERVER['HTTP_HOST']??'localhost')[0]);
 return in_array(strtolower(setting('CMS_ENV','production')),['test','local','development','staging','homologacao'],true)||$host==='localhost'||str_ends_with($host,'.local')||filter_var($host,FILTER_VALIDATE_IP)!==false;
}
function companySeoTitle(string $title,string $suffix): string {
 $title=trim(preg_replace('/\s+/u',' ',$title));$suffix=trim($suffix);
 if($suffix===''||mb_strtolower($title)===mb_strtolower($suffix)||mb_strtolower(mb_substr($title,-mb_strlen($suffix)))===mb_strtolower($suffix))return $title;
 return $title.' · '.$suffix;
}
function companyCategoryPath(array $category,array $categories): string {
 $parent=$category['parentId']?($categories[$category['parentId']]??null):null;
 return ($parent?companyCategoryPath($parent,$categories):'/produtos').'/'.$category['slug'];
}
function companySeoForPath(string $path,array $public): array {
 $c=$public['settings']['company'];$seo=$c['seo'];$brand=$c['brand'];
 $origin=rtrim($seo['canonicalOrigin'],'/');$title='';$description='';$pageImage='';$type='website';$known=true;
 $page=match($path){'/produtos'=>'products','/saude'=>'health','/a-sao-pedro'=>'institutional','/catalogo'=>'catalog','/qualidade'=>'quality','/para-sua-loja'=>'shop','/blog'=>'blog','/arquitetura'=>'architecture',default=>null};
 if($path==='/')$title=$seo['defaultTitle'];
 elseif($page){$data=$public[$page];$title=$data['title']??'';$description=$data['intro']??$data['description']??$data['heroText']??'';}
 elseif($path==='/contato'){$title=$c['contact']['pageTitle'];$description=$c['contact']['pageIntro'];}
 elseif(str_starts_with($path,'/admin'))$title='Painel de Controle';
 elseif($path==='/feito-a-mao')$title='Feito à mão';
 else{
  $known=false;$cats=array_column($public['products']['categories'],null,'id');
  foreach($cats as $category)if(companyCategoryPath($category,$cats)===$path){$title=$category['name'];$description=$category['description'];$pageImage=$category['images'][0]??'';$known=true;}
  foreach($public['products']['products'] as $product)if(isset($cats[$product['categoryId']])&&companyCategoryPath($cats[$product['categoryId']],$cats).'/'.$product['slug']===$path){$title=$product['seoTitle']?:$product['name'];$description=$product['seoDescription']?:$product['description'];$pageImage=$product['images'][0]??'';$known=true;}
  foreach($public['blog']['posts'] as $post)if('/blog/'.$post['slug']===$path){$title=$post['title'];$description=$post['summary'];$pageImage=$post['image'];$type='article';$known=true;}
 }
 if(!$known)$title='Página não encontrada';
 $title=companySeoTitle($title?:$seo['defaultTitle']?:$brand['brandName'],$seo['titleSuffix']);
 $description=trim(preg_replace('/\s+/u',' ',$description?:$seo['defaultDescription']?:$brand['description']));
 $image=$pageImage?:($seo['shareImage']?:$brand['logoColor']);
 if($image && str_starts_with($image,'/'))$image=$origin.$image;
 $info=$public['imageMetadata'][$pageImage]??[];
 return ['imageAlt'=>$info['alt']??$title,'imageWidth'=>$info['width']??null,'imageHeight'=>$info['height']??null,'title'=>$title,'description'=>$description,'canonical'=>$origin?$origin.$path:'','image'=>$image,'type'=>$type,'noindex'=>!$known||str_starts_with($path,'/admin')||companyLocalEnvironment(),'known'=>$known];
}
function companyOrganization(array $company): array {
 $brand=$company['brand'];$origin=$company['seo']['canonicalOrigin'];
 $organization=['@context'=>'https://schema.org','@type'=>'Organization','@id'=>$origin.'/#organization','name'=>$brand['brandName'],'url'=>$origin,'description'=>$brand['description']];
 foreach(['legalName'=>'legalName','cnpj'=>'taxID','foundationYear'=>'foundingDate'] as $from=>$to)if($brand[$from]!=='')$organization[$to]=$brand[$from];
 if($brand['logoColor'])$organization['logo']=$origin.$brand['logoColor'];
 if($company['contact']['phone'])$organization['telephone']='+'.$company['contact']['phone'];
 if($company['contact']['commercialEmail'])$organization['email']=$company['contact']['commercialEmail'];
 $organization['sameAs']=array_values(array_filter($company['social']));
 $organization['address']=array_map(function($location){
  if(!$location['streetAddress']&&$location['legacyAddressText'])return $location['legacyAddressText'];
  return array_filter(['@type'=>'PostalAddress','streetAddress'=>$location['streetAddress'],'addressLocality'=>$location['city'],'addressRegion'=>$location['state'],'postalCode'=>$location['postalCode'],'addressCountry'=>'BR'],fn($v)=>$v!=='');
 },$company['addresses']['locations']);
 return $organization;
}
function companyRobots(): string {
 if(companyLocalEnvironment())return "User-agent: *\nDisallow: /\n";
 $seo=companySectionData('seo');$allowed=$seo['aiAllowed'];
 $text="User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\n";
 foreach(COMPANY_AI_AGENTS as $agent)$text.="\nUser-agent: $agent\n".($allowed?"Allow: /\nDisallow: /admin\nDisallow: /api/\n":"Disallow: /\n");
 return $text."\nSitemap: ".rtrim($seo['canonicalOrigin'],'/')."/sitemap.xml\n";
}
function companyLlms(): string {
 $brand=companySectionData('brand');$seo=companySectionData('seo');$origin=$seo['canonicalOrigin'];
 $families=publicData()['products'];$cats=array_column($families['categories'],null,'id');$details="\n## Famílias de produtos\n\n";foreach($families['products'] as $p){if(!$p['active']||!isset($cats[$p['categoryId']])||!$cats[$p['categoryId']]['active'])continue;$details.='- ['.$p['name'].']('.$origin.companyCategoryPath($cats[$p['categoryId']],$cats).'/'.$p['slug'].'): '.preg_replace('/\s+/u',' ',$p['description'])."\n";}
 return '# '.$brand['brandName']."\n\n".($seo['aiSummary']?:$brand['description'])."\n\n## Páginas públicas\n\n".implode("\n",array_map(fn($r)=>'- ['.$r[0].']('.$origin.$r[1].')',[['Produtos','/produtos'],['Saúde & Bem-Estar','/saude'],['Institucional','/a-sao-pedro'],['Catálogo','/catalogo'],['Qualidade','/qualidade'],['Sua Loja','/para-sua-loja'],['Blog','/blog'],['Arquitetura','/arquitetura'],['Contato','/contato']]))."\n".$details;
}
