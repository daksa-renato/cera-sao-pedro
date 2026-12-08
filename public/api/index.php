<?php
// São Pedro Cerâmica — API PHP. Dados e credenciais ficam fora da pasta pública.
declare(strict_types=1);
date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');
const MODULES = ['home','products','health','institutional','catalog','quality','shop','blog','architecture','settings'];
function fail(string $message, int $status=400): never { http_response_code($status); echo json_encode(['message'=>$message],JSON_UNESCAPED_UNICODE); exit; }
function respond(mixed $value, int $status=200): never { header('Content-Type: application/json; charset=utf-8');http_response_code($status); echo json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
$renderPage=!defined('CMS_CLI')&&!defined('CMS_RENDER')&&($_SERVER['CMS_RENDER_PAGE']??'')==='1';
if($renderPage)define('CMS_RENDER',true);
$healthRequest=!defined('CMS_CLI')&&!defined('CMS_RENDER')&&($_SERVER['REQUEST_METHOD']??'')==='GET'&&'/'.trim((string)($_GET['route']??''),'/')==='/health';
if(!defined('CMS_CLI')&&!defined('CMS_RENDER')){header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');}
set_exception_handler(function(Throwable $e)use($healthRequest){
 error_log('São Pedro CMS: '.$e->getMessage());
 if(defined('CMS_CLI')){fwrite(STDERR,"Não foi possível preparar a aplicação. Confira a configuração e os logs privados.\n");exit(1);}
 if($healthRequest)respond(['ok'=>false],503);
 if(defined('CMS_RENDER')){$file=dirname(__DIR__).'/index.html';if(!is_file($file))$file=dirname(__DIR__,2).'/dist/index.html';if(is_file($file)){http_response_code(503);header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');readfile($file);exit;}}
 fail('Não foi possível concluir a operação. Verifique a conexão do servidor e tente novamente.',500);
});
$storage = getenv('CMS_STORAGE_DIR') ?: dirname(__DIR__,3).'/sao-pedro-private';
if (!is_dir($storage)) mkdir($storage,0700,true);
$storage = realpath($storage);
$webroot = realpath(dirname(__DIR__));
if (!$storage || str_starts_with($storage.'/', $webroot.'/')) throw new RuntimeException('CMS_STORAGE_DIR precisa estar fora da pasta pública.');
define('STORAGE', $storage);
$config = is_file(STORAGE.'/config.php') ? require STORAGE.'/config.php' : [];
if (!is_array($config)) $config=[];
function setting(string $key, string $fallback=''): string { global $config; return (string)(getenv($key) ?: ($config[$key] ?? $fallback)); }
define('CMS_BOOTSTRAP',true);
$dsn=setting('CMS_DATABASE_DSN');
if(!$dsn||!str_starts_with($dsn,'pgsql:')){if($healthRequest)respond(['ok'=>false],503);if(defined('CMS_CLI'))throw new RuntimeException('Configure CMS_DATABASE_DSN com uma conexão PostgreSQL.');fail('O painel aguarda a configuração do banco de dados.',503);}
$db=new PDO($dsn,setting('CMS_DATABASE_USER'),setting('CMS_DATABASE_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>$healthRequest?3:5]);
if($healthRequest){$db->query('SELECT 1');respond(['ok'=>true]);}
function sql(string $query,array $args=[]): PDOStatement { global $db; $s=$db->prepare($query);foreach(array_values($args) as $i=>$v)$s->bindValue($i+1,$v,is_bool($v)?PDO::PARAM_BOOL:(is_int($v)?PDO::PARAM_INT:($v===null?PDO::PARAM_NULL:PDO::PARAM_STR)));$s->execute();return $s; }
function now(): string {return gmdate('c');}
function uid(): string {return bin2hex(random_bytes(12));}
function audit(string $action): void {sql('INSERT INTO audit(actor,action,created_at) VALUES(?,?,?)',[$_SESSION['user_id']??'system',$action,now()]);}
require __DIR__.'/repository.php';
require __DIR__.'/media.php';
require __DIR__.'/company.php';
require __DIR__.'/access.php';
require __DIR__.'/mail.php';
require __DIR__.'/company-seo.php';
require __DIR__.'/discovery.php';
require __DIR__.'/product-variants.php';
require __DIR__.'/seed-media.php';
if(defined('CMS_CLI')){
 $db->query("SELECT pg_advisory_lock(hashtext('sao-pedro-schema'))");
 try{$db->exec(require __DIR__.'/schema.php');initializeSeedMedia();initializePages();initializeCompanySettings();}
 finally{$db->query("SELECT pg_advisory_unlock(hashtext('sao-pedro-schema'))");}
}
function input(): array { $raw=file_get_contents('php://input'); if(strlen($raw)>1500000) fail('Conteúdo acima do limite.',413); $data=json_decode($raw,true); if(!is_array($data)) fail('Envie um objeto JSON válido.');
 global $route;
 $allowed=match(true){
  $route==='/contact'=>['name','company','phone','email','message','website','kind','page','pageUrl','pageTitle','productInterest'],
  $route==='/auth/login'=>['email','password'],
  $route==='/auth/password'=>['currentPassword','password','confirmation'],
  str_starts_with($route,'/settings/')=>['data','revision'],
  str_starts_with($route,'/content/')=>['data','revision'],
  $route==='/users'=>['name','email','password','role','confirmation'],
  preg_match('~^/users/[a-f0-9]+/reset-password$~',$route)===1=>['password','confirmation'],
  str_starts_with($route,'/users/')=>['active','role'],
  str_starts_with($route,'/contacts/')=>['status','note'],
  default=>[]
 };
 foreach(array_keys($data) as $key)if(!in_array($key,$allowed,true))fail('Campo desconhecido na solicitação: '.$key);
 return $data; }
function textval(array $data,string $key,int $max,bool $required=false): string { $v=$data[$key]??'';if(!is_string($v))fail('Campo inválido: '.$key);$v=trim($v);if(($required&&$v==='')||mb_strlen($v)>$max)fail('Confira o campo '.$key.'.'); return $v; }
function rate(string $key,int $limit,int $seconds): void { global $db; $key=hash('sha256',$key);$t=time(); $db->beginTransaction();sql('DELETE FROM rate_limits WHERE until_at<?',[$t]);sql('INSERT INTO rate_limits(key,hits,until_at) VALUES(?,1,?) ON CONFLICT(key) DO UPDATE SET hits=rate_limits.hits+1',[$key,$t+$seconds]);$r=sql('SELECT hits FROM rate_limits WHERE key=?',[$key])->fetch();$db->commit();if((int)$r['hits']>$limit) fail('Muitas tentativas. Aguarde alguns minutos e tente novamente.',429); }
function safeurl(string $value,bool $internal=false): bool { if($value==='')return true;if(preg_match('/[\x00-\x20\\\\]/',$value))return false;if(str_starts_with($value,'/')&&!str_starts_with($value,'//'))return true;if($internal)return false;return str_starts_with($value,'#')||preg_match('~^https?://[^/]+~i',$value)===1; }
function validateTree(mixed $v,string $key='',int $depth=0): void { if($depth>14)fail('Estrutura muito profunda.');if(is_string($v)){if(mb_strlen($v)>50000)fail('Texto acima do limite.');if(in_array($key,['destination','primaryUrl','secondaryUrl','link','instagram','facebook','youtube','image','sketch','render','desktop','mobile','cover','logo','pdf'])&&!safeurl($v))fail('Link inválido: '.$key);if($key==='slug'&&$v!==''&&!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/',$v))fail('Use letras sem acentos, números e hífens no endereço.');} elseif(is_array($v)){if(count($v)>500)fail('Limite de itens excedido.');foreach($v as $k=>$item)validateTree($item,is_string($k)?$k:$key,$depth+1);} elseif(!is_bool($v)&&!is_int($v)&&!is_float($v)&&!is_null($v))fail('Valor inválido.'); }
function fieldCheck(array $object,array $fields,bool $item=false): void {
 if($item){$allowed=array_merge(array_column($fields,'key'),['id','body','image','active','iconPath','title']);foreach(array_keys($object) as $key)if(!in_array($key,$allowed,true))fail('Campo desconhecido no conteúdo: '.$key);}
 foreach($fields as $f){$value=pathGet($object,$f['key']);$type=$f['type'];
  if($type==='list'){
   if(!is_array($value)||!array_is_list($value))fail('Lista inválida: '.$f['label']);$seen=[];if(count($value)<($f['minItems']??0)||count($value)>($f['maxItems']??500))fail('Use de '.($f['minItems']??0).' a '.($f['maxItems']??500).' itens em '.$f['label'].'.',422);
   foreach($value as $entry){if(!is_array($entry)||!isset($entry['id'])||!is_string($entry['id'])||$entry['id']===''||isset($seen[$entry['id']]))fail('Identificador ausente ou repetido.');$seen[$entry['id']]=true;fieldCheck($entry,$f['fields'],true);}
  }elseif($type==='staircase'){validateStaircase($value);}
  elseif($type==='switch'){if(!is_bool($value))fail('Use ligado ou desligado em '.$f['label'].'.');}
  elseif(in_array($type,['gallery','related'])){if(!is_array($value)||!array_is_list($value))fail('Lista inválida: '.$f['label']);foreach($value as $v)if(!is_string($v)||($type==='gallery'&&!safeurl($v)))fail('Valor inválido em '.$f['label'].'.');}
  else{
   // Campos opcionais que ainda não foram preenchidos recebem string vazia no editor.
   if(is_array($value)&&$value===[]&&!($f['required']??false))continue;
   if(!is_string($value))fail('Texto inválido em '.$f['label'].'.');
   if(($f['required']??false)&&trim($value)==='')fail('Preencha '.$f['label'].'.');
   if($type==='email'&&$value!==''&&!filter_var($value,FILTER_VALIDATE_EMAIL))fail('E-mail inválido.');
   if($type==='url'&&$value!==''&&!preg_match('~^https?://~i',$value))fail('Informe o link completo, começando com https://.');
   if($type==='select'&&!in_array($value,array_column($f['options'],0),true))fail('Seleção inválida em '.$f['label'].'.');
  }
 }
}

function validateDoc(string $name,array $data): void {
 validateTree($data);
 $seed=json_decode(file_get_contents(__DIR__.'/seed.json'),true);
 foreach(array_keys($seed[$name]) as $key)if(!array_key_exists($key,$data))fail('Campo obrigatório ausente: '.$key);
 foreach(array_keys($data) as $key)if(!array_key_exists($key,$seed[$name]))fail('Campo desconhecido no conteúdo: '.$key);
 fieldCheck($data,json_decode(file_get_contents(__DIR__.'/fields.json'),true)[$name]);
 if($name==='home'&&count($data['highlights']??[])!==6)fail('A Home deve ter exatamente seis ícones.');
 foreach(['blocks','steps','posts','items','categories','products','editorial'] as $field)if(isset($data[$field])){if(!is_array($data[$field]))fail('Lista inválida.');$ids=[];$slugs=[];foreach($data[$field] as $item){if(!is_array($item)||(!isset($item['id'])||!is_string($item['id'])||$item['id']==='')||isset($ids[$item['id']]))fail('Identificador ausente ou repetido.');$ids[$item['id']]=true;if(trim((string)($item['title']??$item['name']??''))==='')fail('Preencha o título de cada item.');if(isset($item['slug'])){if(!$item['slug']||isset($slugs[$item['slug']]))fail('Os endereços precisam ser únicos nesta lista.');$slugs[$item['slug']]=true;}}}
 if($name==='home')foreach($data['hero']['slides']??[] as $slide){foreach(['desktop','mobile'] as $key)if(companyImageReference($slide[$key])===null)fail('Envie imagens válidas para os banners.',422);}
 if($name==='products'){
  validateProductStaircases($data['products']);
  $cats=array_column($data['categories'],null,'id');foreach($cats as $id=>$c){$seen=[$id=>true];$parent=$c['parentId']??'';while($parent){if(!isset($cats[$parent])||isset($seen[$parent]))fail('Revise a hierarquia das categorias.');$seen[$parent]=true;$parent=$cats[$parent]['parentId']??'';}}
  foreach($data['products'] as $p)if(!isset($cats[$p['categoryId']??'']))fail('Selecione uma categoria para cada produto.');
 }
 if($name==='blog')foreach($data['posts'] as $post){if(!in_array($post['status']??'',['draft','published','scheduled']))fail('Situação do artigo inválida.');if(($post['status']??'')==='scheduled'&&!strtotime($post['publishAt']??''))fail('Informe a data e hora do agendamento.');}
 if($name==='blog'){$ids=array_column($data['posts'],'id');foreach($data['posts'] as $p)foreach($p['relatedIds']??[] as $id)if(!in_array($id,$ids,true)||$id===$p['id'])fail('Revise os artigos relacionados.');}
 if($name==='catalog'&&$data['pdf']!==''&&!preg_match('~^/api/index\.php\?route=/media/[a-f0-9]+$~',$data['pdf']))fail('Envie o PDF pelo campo de upload.');
 if($name==='settings'){foreach(['email','notificationEmail'] as $key)if(!filter_var($data[$key],FILTER_VALIDATE_EMAIL))fail('Informe um e-mail válido.');}
}
function publicData(): array {
 $out=[];foreach(MODULES as $key)$out[$key]=doc($key)['data'];
 foreach(['filters.cards','others.cards','editorial','quality.items','reach.items'] as $path)pathSet($out['home'],$path,array_values(array_filter(pathGet($out['home'],$path),fn($r)=>($r['active']??true)===true)));
 foreach(['health'=>'blocks','quality'=>'blocks','institutional'=>'steps','architecture'=>'items'] as $key=>$field)$out[$key][$field]=array_values(array_filter($out[$key][$field],fn($r)=>($r['active']??true)===true));
 $cats=array_column($out['products']['categories'],null,'id');
 $visible=function($c)use($cats){$seen=[];while($c){if(($c['active']??true)!==true||isset($seen[$c['id']]))return false;$seen[$c['id']]=true;$parent=$c['parentId']??'';$c=$parent?($cats[$parent]??null):null;}return true;};
 $out['products']['categories']=array_values(array_filter($cats,$visible));$ids=array_column($out['products']['categories'],'id');
 $out['products']['products']=array_values(array_filter($out['products']['products'],fn($r)=>($r['active']??false)===true&&in_array($r['categoryId']??'',$ids,true)));
 foreach($out['products']['products'] as &$product)if(empty($product['staircase']['enabled']))$product['staircase']['items']=[];unset($product);
 $out['blog']['posts']=array_values(array_filter($out['blog']['posts'],fn($r)=>($r['status']??'draft')==='published'||(($r['status']??'')==='scheduled'&&($publication=strtotime($r['publishAt']??''))!==false&&$publication<=time())));
 $postids=array_column($out['blog']['posts'],'id');foreach($out['blog']['posts'] as &$post){$post['relatedIds']=array_values(array_intersect($post['relatedIds']??[],$postids));unset($post['status'],$post['publishAt']);}unset($post);
 $out['settings']=companyLegacyData();unset($out['settings']['notificationEmail']);$out['settings']['company']=companyPublicSettings();$out['catalog']['available']=$out['catalog']['pdf']!=='';unset($out['catalog']['pdf']);
 $usedImages=[];$collect=function($value)use(&$collect,&$usedImages){if(is_string($value))$usedImages[$value]=true;elseif(is_array($value))foreach($value as $entry)$collect($entry);};$collect($out);
 $out['imageMetadata']=array_intersect_key(array_column(sql('SELECT * FROM catalog_image_metadata')->fetchAll(),null,'image'),$usedImages);
 return $out;
}
function startAdminSession(): void {if(session_status()===PHP_SESSION_ACTIVE)return;
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('saopedro_admin');session_save_path(STORAGE);session_set_cookie_params(['lifetime'=>0,'path'=>'/api','httponly'=>true,'secure'=>(str_starts_with(setting('SITE_URL'),'https://')||(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')),'samesite'=>'Strict']);session_start();
$_SESSION['csrf']??=bin2hex(random_bytes(24));
}
function csrf(): void { $token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';if(!$token||!hash_equals($_SESSION['csrf']??'', $token))fail('Sessão de segurança inválida. Atualize a página.',403); }
function deliver(string $path,string $mime,string $filename='',bool $attachment=false): never { if(!is_file($path))fail('Arquivo não encontrado.',404);header('Content-Type: '.$mime);header('Content-Length: '.filesize($path));header('Cache-Control: '.($attachment?'no-store':($mime==='application/pdf'?'private, max-age=3600':'public, max-age=31536000, immutable')));if($attachment)header("Content-Disposition: attachment; filename=\"Catalogo-Sao-Pedro-Ceramica.pdf\"");readfile($path);exit; }
function resend(array $payload,string $eventId): array {
 $key=setting('RESEND_API_KEY');if(!$key)return ['status'=>'pending','error'=>'Chave do Resend ainda não configurada.'];
 // Endpoint de teste permitido apenas em processo isolado, sem acesso pelo painel.
 $endpoint='https://api.resend.com/emails';$testEndpoint=getenv('CMS_TEST_RESEND_ENDPOINT');if(getenv('CMS_ENV')==='test'&&$testEndpoint&&preg_match('~^http://127\.0\.0\.1:[0-9]+/~',$testEndpoint))$endpoint=$testEndpoint;
 $c=curl_init($endpoint);curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json','Idempotency-Key: site-'.$eventId],CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE)]);$raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);$error=curl_error($c);curl_close($c);$data=json_decode($raw?:'{}',true);
 if($status>=200&&$status<300&&!empty($data['id']))return ['status'=>'accepted','id'=>$data['id']];
 return ['status'=>'failed','error'=>'Resend HTTP '.$status.': '.mb_substr($data['message']??$error?:'Falha na comunicação.',0,300)];
}
if($renderPage){require __DIR__.'/render-page.php';return;}
if(defined('CMS_CLI')||defined('CMS_RENDER'))return;
header('Content-Type: application/json; charset=utf-8');header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');header('Referrer-Policy: same-origin');
$route='/'.trim((string)($_GET['route']??''),'/');$method=$_SERVER['REQUEST_METHOD'];
set_exception_handler(function(Throwable $e){error_log('São Pedro CMS: '.$e->getMessage());fail('Não foi possível concluir a operação. Tente novamente.',500);});
$ip=$_SERVER['REMOTE_ADDR']??'unknown';
if(str_starts_with($route,'/media/')&&$method==='GET'){$id=substr($route,7);$r=sql('SELECT * FROM media WHERE id=?',[$id])->fetch();if(!$r)fail('Arquivo não encontrado.',404);if($r['mime']==='application/pdf'){startAdminSession();user();}deliver(STORAGE.'/uploads/'.$r['filename'],$r['mime']);}
if(str_starts_with($route,'/images/')&&$method==='GET'){
 $filename=substr($route,8);
 if(!preg_match('/^sao-pedro-ceramica-[a-z0-9]+(?:-[a-z0-9]+)*-([a-f0-9]{24})\.webp$/',$filename,$match))fail('Imagem não encontrada.',404);
 $image=sql('SELECT * FROM media WHERE id=? AND filename=? AND mime=?',[$match[1],$filename,'image/webp'])->fetch();
 if(!$image)fail('Imagem não encontrada.',404);deliver(STORAGE.'/uploads/'.$image['filename'],'image/webp');
}
if($route==='/public/revision'&&$method==='GET'){
 $versions=sql('SELECT name,revision FROM pages ORDER BY name')->fetchAll();
 $settings=sql('SELECT section,version FROM settings_revisions ORDER BY section')->fetchAll();
 $scheduled=sql("SELECT id FROM articles WHERE archived_at IS NULL AND status='scheduled' AND publish_at<=now() ORDER BY id")->fetchAll();
 respond(['revision'=>hash('sha256',json_encode([$versions,$settings,$scheduled]))]);
}
if($route==='/public'&&$method==='GET')respond(publicData());
if($route==='/seo/sitemap'&&$method==='GET'){header('Content-Type: application/xml; charset=utf-8');echo siteSitemap(publicData());exit;}
if($route==='/seo/robots'&&$method==='GET'){header('Content-Type: text/plain; charset=utf-8');echo companyRobots();exit;}
if($route==='/seo/llms'&&$method==='GET'){header('Content-Type: text/plain; charset=utf-8');if(!companySectionData('seo')['aiAllowed']){http_response_code(404);exit('Conteúdo indisponível.');}echo companyLlms();exit;}
if($route==='/catalog/download'&&$method==='GET'){
 $r=sql('SELECT * FROM deliveries WHERE token_hash=? AND expires_at>?',[hash('sha256',(string)($_GET['token']??'')),time()])->fetch();if(!$r)fail('Este link expirou. Solicite o catálogo novamente no site.',410);
 parse_str(parse_url($r['pdf'],PHP_URL_QUERY)??'',$q);$id=substr($q['route']??'',7);$file=sql('SELECT * FROM media WHERE id=? AND mime=?',[$id,'application/pdf'])->fetch();if(!$file||!is_file(STORAGE.'/uploads/'.$file['filename']))fail('O catálogo não está disponível.',404);sql('UPDATE deliveries SET downloads=downloads+1 WHERE id=?',[$r['id']]);deliver(STORAGE.'/uploads/'.$file['filename'],'application/pdf','',true);
}
if($route==='/contact'&&$method==='POST'){
 rate('contact:'.$ip,8,600);$d=input();if(!empty($d['website']))respond(['message'=>'Recebemos sua solicitação.']);
 $kind=textval($d,'kind',20,true);if(!in_array($kind,['contact','catalog']))fail('Tipo de formulário inválido.');
 $name=textval($d,'name',120,true);$email=strtolower(textval($d,'email',254,true));$phone=textval($d,'phone',30,true);$company=textval($d,'company',160,$kind==='contact');$message=textval($d,'message',2000,$kind==='contact');$interest=textval($d,'productInterest',300);if($interest!=='')$message.="\n\nProduto de interesse: ".$interest;
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$email))fail('Informe um e-mail válido.');$digits=preg_replace('/\D/','',$phone);if(strlen($digits)<10||strlen($digits)>13)fail('Informe o telefone com DDD.');
 $page=textval($d,'page',300,true);if(!str_starts_with($page,'/')||str_starts_with($page,'//'))fail('Página de origem inválida.');$title=textval($d,'pageTitle',180);
 $eventId=uid();$stamp=now();$db->beginTransaction();$id=uid();
 sql('INSERT INTO contacts(id,email,name,company,phone,created_at,updated_at) VALUES(?,?,?,?,?,?,?)',[$id,$email,$name,$company,$phone,$stamp,$stamp]);
 sql('INSERT INTO events(id,contact_id,kind,page,page_url,page_title,message,created_at) VALUES(?,?,?,?,?,?,?,?)',[$eventId,$id,$kind,$page,textval($d,'pageUrl',1500),$title,$message,$stamp]);queueEventMessages($eventId,true);$db->commit();
 $result=sendEvent($eventId);$mailStatus=$kind==='catalog'?($result['catalogStatus']??$result['status']):$result['status'];$accepted=$mailStatus==='accepted';$contactSettings=companySectionData('contact');respond(['ok'=>true,'mailStatus'=>$mailStatus,'message'=>$kind==='catalog'?($accepted?'Enviamos o catálogo para o seu e-mail. Confira também a caixa de spam.':'Sua solicitação foi registrada. O envio do catálogo está pendente; nossa equipe poderá acompanhar pelo painel.'):($contactSettings['successMessage']?:'Recebemos sua mensagem. Nossa equipe comercial entrará em contato.')],201);
}
startAdminSession();
if($route==='/session'&&$method==='GET'){$u=user(false);respond(['user'=>$u,'csrf'=>$_SESSION['csrf']]);}
if($route==='/auth/login'&&$method==='POST'){
 csrf();rate('login:'.$ip,10,900);$d=input();$email=strtolower(textval($d,'email',254,true));$p=$d['password']??'';if(!is_string($p)||$p===''||strlen($p)>300)fail('E-mail ou senha incorretos.',401);$u=sql("SELECT * FROM users WHERE email=? AND active=true AND role IN ('ADMIN','EDITOR')",[$email])->fetch();
 if(!$u||!password_verify($p,$u['password_hash']))fail('E-mail ou senha incorretos.',401);session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['session_version']=(int)$u['session_version'];$_SESSION['last_seen']=time();$_SESSION['csrf']=bin2hex(random_bytes(24));sql('UPDATE users SET last_login=now() WHERE id=?',[$u['id']]);audit('login');respond(['user'=>user(),'csrf'=>$_SESSION['csrf']]);
}
$actor=user();if($method!=='GET')csrf();
if($route==='/auth/logout'&&$method==='POST'){$_SESSION=[];session_destroy();respond(['ok'=>true]);}
if($route==='/auth/password'&&$method==='POST')changeOwnPassword(input(),$actor);
if($actor['mustChangePassword'])fail('Troque a senha inicial em Minha conta antes de continuar.',403);
if(preg_match('~^/settings/([a-z]+)$~',$route,$m)){if($method==='GET')respond(companyRead($m[1],$actor));if($method==='PUT'){$d=input();if(!is_array($d['data']??null))fail('Conteúdo inválido.',422);respond(companySave($m[1],$d['data'],(int)($d['revision']??0),$actor));}}
if($route==='/integrations/status'&&$method==='GET')respond(integrationState());
if(preg_match('~^/content/([a-z]+)$~',$route,$m)){
 $name=$m[1];if(!in_array($name,MODULES))fail('Seção não encontrada.',404);if($method==='GET')respond(doc($name));
 if($method==='PUT'){if($name==='settings')fail('Edite estes dados no novo módulo Configurações.',409);$d=input();if(!is_array($d['data']??null))fail('Conteúdo inválido.');if($name==='catalog')unset($d['data']['image']);validateDoc($name,$d['data']);if(!saveDoc($name,$d['data'],(int)($d['revision']??0)))fail('Outra edição foi salva. Recarregue a seção antes de continuar.',409);audit('content:'.$name);respond(doc($name));}
}
if($route==='/upload'&&$method==='POST'){
 if(!isset($_FILES['file'])||$_FILES['file']['error']!==UPLOAD_ERR_OK)fail('O upload falhou. Verifique o limite de 20 MB.');$f=$_FILES['file'];if($f['size']>20*1024*1024)fail('O arquivo pode ter até 20 MB.',413);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);if(str_starts_with($mime,'image/')&&(!getimagesize($f['tmp_name'])||$f['size']>12*1024*1024))fail('Imagem inválida ou acima de 12 MB.');$r=addMedia($f['tmp_name'],$f['name'],$mime);audit('upload:'.$r['id']);respond($r,201);
}
if($route==='/media'&&$method==='GET'){$rows=sql('SELECT id,filename,original_name AS name,mime,size,width,height,created_at AS "createdAt" FROM media ORDER BY created_at DESC')->fetchAll();foreach($rows as &$row)$row['url']=mediaUrl($row);unset($row);respond($rows);}
if($route==='/dashboard'&&$method==='GET'){
 $counts=[];foreach(['contacts','events'] as $table)$counts[$table]=(int)sql('SELECT COUNT(*) n FROM '.$table)->fetch()['n'];
 $counts['new']=(int)sql("SELECT COUNT(*) n FROM contacts WHERE status='Novo'")->fetch()['n'];$counts['catalogRequests']=(int)sql("SELECT COUNT(*) n FROM events WHERE kind='catalog'")->fetch()['n'];$counts['downloads']=(int)sql('SELECT COALESCE(SUM(downloads),0) n FROM deliveries')->fetch()['n'];$counts['pendingMail']=(int)sql("SELECT COUNT(*) n FROM events WHERE mail_status<>'accepted'")->fetch()['n'];
 $recent=sql('SELECT e.*,c.name,c.email FROM events e JOIN contacts c ON c.id=e.contact_id ORDER BY e.created_at DESC LIMIT 8')->fetchAll();
 respond(['counts'=>$counts,'recent'=>$recent,'integration'=>integrationState(),'content'=>array_map(fn($m)=>['name'=>$m,'updatedAt'=>doc($m)['updatedAt']],MODULES)]);
}
if($route==='/contacts'&&$method==='GET'){
 $rows=sql('SELECT c.*,(SELECT COUNT(*) FROM events e WHERE e.contact_id=c.id) AS conversions,(SELECT page FROM events e WHERE e.contact_id=c.id ORDER BY created_at DESC LIMIT 1) AS last_page,(SELECT kind FROM events e WHERE e.contact_id=c.id ORDER BY created_at DESC LIMIT 1) AS last_kind,(SELECT string_agg(page,CHR(32)) FROM events e WHERE e.contact_id=c.id) AS origin_pages,(SELECT string_agg(kind,CHR(32)) FROM events e WHERE e.contact_id=c.id) AS kinds FROM contacts c ORDER BY updated_at DESC')->fetchAll();respond($rows);
}
if($route==='/contacts/export'&&$method==='GET'){
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="contatos-sao-pedro.csv"');echo "\xEF\xBB\xBF";$out=fopen('php://output','w');fputcsv($out,['Nome','Empresa','E-mail','Telefone','Situação','Contato realizado em','Cadastro','Última origem'],';');
 foreach(sql('SELECT c.*,(SELECT page FROM events e WHERE e.contact_id=c.id ORDER BY created_at DESC LIMIT 1) AS page FROM contacts c ORDER BY created_at DESC')->fetchAll() as $r){$v=[$r['name'],$r['company'],$r['email'],$r['phone'],$r['status'],$r['contacted_at'],$r['created_at'],$r['page']];fputcsv($out,array_map(fn($s)=>preg_match('/^[=+@\-\t\r]/',(string)$s)?"'".$s:$s,$v),';');}exit;
}
if(preg_match('~^/contacts/([a-f0-9]+)$~',$route,$m)){
 $id=$m[1];$c=sql('SELECT * FROM contacts WHERE id=?',[$id])->fetch();if(!$c)fail('Contato não encontrado.',404);
 if($method==='GET'){$events=sql('SELECT * FROM events WHERE contact_id=? ORDER BY created_at DESC',[$id])->fetchAll();foreach($events as &$event){$event['messages']=sql('SELECT id,kind,recipient,status,provider_id,error,attempts FROM event_messages WHERE event_id=? ORDER BY created_at,id',[$event['id']])->fetchAll();unset($event['payload']);}unset($event);respond(['contact'=>$c,'events'=>$events,'notes'=>sql('SELECT * FROM notes WHERE contact_id=? ORDER BY created_at DESC',[$id])->fetchAll()]);}
 if($method==='PATCH'){$d=input();$status=textval($d,'status',40,true);if(!in_array($status,['Novo','Em atendimento','Contato realizado','Finalizado']))fail('Situação inválida.');$contacted=$c['contacted_at'];if(in_array($status,['Contato realizado','Finalizado'])&&!$contacted)$contacted=now();sql('UPDATE contacts SET status=?,contacted_at=?,updated_at=? WHERE id=?',[$status,$contacted,now(),$id]);if(!empty($d['note'])){sql('INSERT INTO notes VALUES(?,?,?,?,?)',[uid(),$id,textval($d,'note',4000,true),$actor['name'],now()]);}audit('contact:'.$id);respond(['ok'=>true]);}
}
if(preg_match('~^/events/([a-f0-9]+)/retry$~',$route,$m)&&$method==='POST'){rate('retry:'.$actor['id'],10,600);$r=sendEvent($m[1],true);audit('mail-retry:'.$m[1]);respond($r);}
if($route==='/users'&&$method==='GET'){administrator($actor);respond(teamRows());}
if($route==='/users'&&$method==='POST')teamCreate(input(),$actor);
if(preg_match('~^/users/([a-f0-9]+)$~',$route,$m)&&$method==='PATCH')teamUpdate($m[1],input(),$actor);
if(preg_match('~^/users/([a-f0-9]+)/reset-password$~',$route,$m)&&$method==='POST')teamReset($m[1],input(),$actor);
fail('Rota não encontrada.',404);
