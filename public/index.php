<?php
declare(strict_types=1);
$requestPath=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
if(str_starts_with($requestPath,'/imagens/')){$_GET['route']='/images/'.substr($requestPath,9);require __DIR__.'/api/index.php';exit;}
define('CMS_RENDER',true);
require __DIR__.'/api/index.php';
$file=is_file(__DIR__.'/index.html')?__DIR__.'/index.html':dirname(__DIR__).'/dist/index.html';
if(!is_file($file)){http_response_code(503);header('Content-Type: text/plain; charset=utf-8');exit('A versão do site está sendo preparada.');}
$public=publicData();$path=rtrim(rawurldecode(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/'),'/')?:'/';
$meta=companySeoForPath($path,$public);$company=$public['settings']['company'];
$escape=fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$head='<title>'.$escape($meta['title']).'</title><meta name="description" content="'.$escape($meta['description']).'">';
$head.='<meta name="robots" content="'.($meta['noindex']?'noindex,nofollow':'index,follow').'">';
if($meta['canonical'])$head.='<link rel="canonical" href="'.$escape($meta['canonical']).'">';
foreach(['og:title'=>$meta['title'],'og:description'=>$meta['description'],'og:type'=>$meta['type']??'website','og:url'=>$meta['canonical'],'og:site_name'=>$company['brand']['brandName'],'og:image'=>$meta['image'],'og:image:alt'=>$meta['imageAlt'],'og:image:width'=>$meta['imageWidth'],'og:image:height'=>$meta['imageHeight'],'og:locale'=>'pt_BR'] as $key=>$value)if($value)$head.='<meta property="'.$key.'" content="'.$escape($value).'">';
foreach(['twitter:title'=>$meta['title'],'twitter:description'=>$meta['description'],'twitter:image'=>$meta['image'],'twitter:image:alt'=>$meta['imageAlt']] as $key=>$value)if($value)$head.='<meta name="'.$key.'" content="'.$escape($value).'">';
$head.='<meta name="twitter:card" content="summary_large_image"><meta name="theme-color" content="'.$escape($company['brand']['colorPrimary']).'">';
if($company['brand']['favicon'])$head.='<link rel="icon" href="'.$escape($company['brand']['favicon']).'">';
if(!companyLocalEnvironment()&&!str_starts_with($path,'/admin'))foreach(['googleVerification'=>'google-site-verification','bingVerification'=>'msvalidate.01'] as $key=>$name)if($company['seo'][$key])$head.='<meta name="'.$name.'" content="'.$escape($company['seo'][$key]).'">';
if(!str_starts_with($path,'/admin'))$head.='<script id="company-organization" type="application/ld+json">'.json_encode(companyOrganization($company),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
$html=file_get_contents($file);
$html=preg_replace('~<title>.*?</title>|<meta\s+name="(?:description|theme-color)"[^>]*>~is','',$html);
if(!str_starts_with($path,'/admin')){
 $structured=siteStructuredData($path,$public);
 if($structured)$head.='<script id="site-structured-data" type="application/ld+json">'.json_encode($structured,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
 $html=str_replace('<div id="root"></div>','<div id="root">'.siteReadableHtml($path,$public).'</div>',$html);
 $snapshotData=$public;
 if(companyLocalEnvironment())foreach(['ga4Id','gtmId','googleVerification','bingVerification'] as $key)$snapshotData['settings']['company']['seo'][$key]='';
 $bootstrap='<script id="site-public-data" type="application/json">'.json_encode($snapshotData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
 $html=str_replace('</body>',$bootstrap.'</body>',$html);
}
$html=str_replace('</head>',$head.'</head>',$html);
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if($meta['noindex'])header('X-Robots-Tag: noindex, nofollow');
if(!$meta['known'])http_response_code(404);
echo $html;
