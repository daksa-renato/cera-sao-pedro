<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }

const COMPANY_FIELDS = [
 'brand'=>['brandName'=>'brand_name','slogan'=>'slogan','legalName'=>'legal_name','cnpj'=>'cnpj','foundationYear'=>'foundation_year','description'=>'brand_description','colorPrimary'=>'color_primary','colorDark'=>'color_dark','colorAccent'=>'color_accent','copyright'=>'copyright_line','developmentCredit'=>'development_credit'],
 'contact'=>['phone'=>'phone','commercialEmail'=>'commercial_email','careersEmail'=>'careers_email','whatsappEnabled'=>'whatsapp_enabled','whatsappNumber'=>'whatsapp_number','whatsappMessage'=>'whatsapp_message','subjectPrefix'=>'form_subject_prefix','successMessage'=>'form_success_message','pageTitle'=>'contact_page_title','pageIntro'=>'contact_page_intro'],
 'addresses'=>[], 'social'=>[],
 'links'=>['catalogUrl'=>'catalog_entry_url','privacyUrl'=>'privacy_url','careersUrl'=>'careers_url'],
 'certifications'=>[],
 'seo'=>['canonicalOrigin'=>'canonical_origin','defaultTitle'=>'default_title','defaultDescription'=>'default_description','titleSuffix'=>'title_suffix','aiAllowed'=>'ai_crawling_allowed','aiSummary'=>'ai_summary','ga4Id'=>'ga4_id','gtmId'=>'gtm_id','googleVerification'=>'google_verification','bingVerification'=>'bing_verification'],
];
const COMPANY_MEDIA = ['logoColor'=>'logo_color','logoWhite'=>'logo_white','symbol'=>'symbol','favicon'=>'favicon','shareImage'=>'share_image'];
const COMPANY_SOCIAL = ['linkedin','instagram','youtube','facebook','x','tiktok'];
const COMPANY_AI_AGENTS = ['GPTBot','OAI-SearchBot','ClaudeBot','Claude-SearchBot','Claude-User','Google-Extended'];

function companyInvalid(array $errors): never {
 respond(['message'=>'Revise os campos destacados.','errors'=>$errors],422);
}
function companyString(mixed $value, string $key, int $max, array &$errors, bool $required=false): string {
 if (!is_string($value)) { $errors[$key]='Informe um texto válido.'; return ''; }
 $value=trim($value);
 if ($required && $value==='') $errors[$key]='Este campo é obrigatório.';
 elseif (mb_strlen($value)>$max) $errors[$key]="Use até $max caracteres.";
 return $value;
}
function companyPhone(string $value): ?string {
 $digits=preg_replace('/\D/','',$value);
 if ($digits==='') return '';
 if (str_starts_with($digits,'00')) $digits=substr($digits,2);
 if (in_array(strlen($digits),[10,11])) $digits='55'.$digits;
 if (!preg_match('/^[1-9][0-9]{9,14}$/',$digits)) return null;
 if (str_starts_with($digits,'55') && !preg_match('/^55[1-9]{2}[2-9][0-9]{7,8}$/',$digits)) return null;
 return $digits;
}
function companyFormatPhone(string $value): string {
 if (preg_match('/^55([1-9]{2})([0-9]{4,5})([0-9]{4})$/',$value,$m)) return "($m[1]) $m[2]-$m[3]";
 return $value!==''?'+'.$value:'';
}
function companyCnpjValid(string $value): bool {
 if (!preg_match('/^[A-Z0-9]{12}[0-9]{2}$/',$value)||preg_match('/^(.)\1{13}$/',$value)) return false;
 foreach ([12,13] as $length) {
  $sum=0;$weight=$length-7;
  for($i=0;$i<$length;$i++){ $sum+=(ord($value[$i])-48)*$weight; $weight=$weight===2?9:$weight-1; }
  $digit=$sum%11<2?0:11-$sum%11;
  if ((int)$value[$length]!==$digit) return false;
 }
 return true;
}
function companyUrl(string $value, bool $internal=false): bool {
 if ($value==='') return true;
 if (preg_match('/[\x00-\x20\\\\]/',$value)) return false;
 if ($internal && str_starts_with($value,'/')&&!str_starts_with($value,'//')) return true;
 $parts=parse_url($value);
 return $parts && ($parts['scheme']??'')==='https' && !isset($parts['user']) && !isset($parts['pass']) && !empty($parts['host']) && filter_var($value,FILTER_VALIDATE_URL)!==false;
}
function companyOrigin(string $value): bool {
 if ($value==='') return true;
 if (!companyUrl($value)) return false;
 $p=parse_url($value);$host=strtolower($p['host']);
 return !isset($p['query']) && !isset($p['fragment']) && in_array($p['path']??'',['','/'],true)
  && !filter_var($host,FILTER_VALIDATE_IP) && !preg_match('/(^localhost$|\.(localhost|local|test|invalid)$)/',$host) && str_contains($host,'.');
}
function companyMap(string $value, bool $embed=false): ?string {
 if ($value==='') return '';
 if ($embed && str_contains(strtolower($value),'<iframe')) {
  if(!preg_match('/\bsrc\s*=\s*([\'"])(.*?)\1/is',$value,$m)) return null;
  $value=html_entity_decode($m[2],ENT_QUOTES|ENT_HTML5,'UTF-8');
 }
 if (!companyUrl($value)) return null;
 $p=parse_url($value);$host=strtolower($p['host']);$path=$p['path']??'/';
 if ($embed) return in_array($host,['www.google.com','google.com','maps.google.com'],true) && preg_match('~^/maps/(?:d/)?embed(?:/|$)~',$path)?$value:null;
 if (in_array($host,['www.google.com','google.com','maps.google.com'],true) && preg_match('~^/maps(?:/|$)~',$path)) return $value;
 if ($host==='maps.app.goo.gl' && strlen($path)>1) return $value;
 return $host==='goo.gl' && str_starts_with($path,'/maps/')?$value:null;
}
function companyImageReference(string $value): ?array {
 if ($value==='') return ['media_id'=>null,'legacy_path'=>null];
 if (preg_match('~^/api/index\.php\?route=/media/([a-f0-9]{24,32})$~',$value,$m)) {
  $media=sql('SELECT mime FROM media WHERE id=?',[$m[1]])->fetch();
  return $media && in_array($media['mime'],['image/png','image/jpeg','image/webp'],true)?['media_id'=>$m[1],'legacy_path'=>null]:null;
 }
 if(preg_match('~^/imagens/(sao-pedro-ceramica-[a-z0-9]+(?:-[a-z0-9]+)*-([a-f0-9]{24})\.webp)$~',$value,$m)){
  $media=sql('SELECT id FROM media WHERE id=? AND filename=? AND mime=?',[$m[2],$m[1],'image/webp'])->fetch();
  return $media?['media_id'=>$media['id'],'legacy_path'=>null]:null;
 }
 if (!preg_match('~^/brand/[a-zA-Z0-9/_\-.]+\.(?:png|jpe?g|webp)$~i',$value)) return null;
 $base=realpath(dirname(__DIR__).'/brand');$file=realpath(dirname(__DIR__).$value);
 return $base && $file && str_starts_with($file,$base.'/') && is_file($file)?['media_id'=>null,'legacy_path'=>$value]:null;
}
function companyMediaUrl(array $row): string { if(empty($row['media_id']))return $row['legacy_path']??'';$media=sql('SELECT id,filename,mime FROM media WHERE id=?',[$row['media_id']])->fetch();return $media?mediaUrl($media):''; }
function companyItems(mixed $value,string $key,array &$errors,int $max=40): array {
 if(!is_array($value)||!array_is_list($value)||count($value)>$max){$errors[$key]="Use uma lista com até $max itens.";return [];}
 $ids=[];
 foreach($value as $i=>$entry){
  if(!is_array($entry)||!preg_match('/^[a-f0-9]{24,32}$/',(string)($entry['id']??''))||isset($ids[$entry['id']])){$errors["$key.$i"]='Identificador inválido ou repetido.';continue;}
  $ids[$entry['id']]=true;
 }
 return $value;
}
function companySectionData(string $section,?array $row=null): array {
 $row??=sql('SELECT * FROM site_settings WHERE id=?',['company'])->fetch();
 $data=[];
 foreach(COMPANY_FIELDS[$section] as $key=>$column) $data[$key]=in_array($key,['whatsappEnabled','aiAllowed'],true)?(bool)$row[$column]:(string)($row[$column]??'');
 if(in_array($section,['brand','seo'],true)){
  $media=array_column(sql('SELECT * FROM setting_media WHERE settings_id=?',['company'])->fetchAll(),null,'slot');
  foreach(COMPANY_MEDIA as $key=>$slot)if(($section==='seo')===($key==='shareImage'))$data[$key]=isset($media[$slot])?companyMediaUrl($media[$slot]):'';
 }
 if($section==='contact')$data['recipients']=array_map(fn($r)=>['id'=>$r['id'],'email'=>$r['email']],sql('SELECT * FROM form_recipients WHERE settings_id=? ORDER BY position,id',['company'])->fetchAll());
 if($section==='addresses')$data['locations']=array_map(fn($r)=>['id'=>$r['id'],'name'=>$r['name'],'streetAddress'=>$r['street_address']??'','city'=>$r['city']??'','state'=>$r['state']??'','postalCode'=>$r['postal_code']??'','phone'=>$r['phone']??'','mapsLink'=>$r['maps_link']??'','mapsEmbedUrl'=>$r['maps_embed_url']??'','legacyAddressText'=>$r['legacy_address_text']??''],sql('SELECT * FROM locations WHERE settings_id=? ORDER BY position,id',['company'])->fetchAll());
 if($section==='social'){
  $profiles=array_column(sql('SELECT platform,url FROM social_links WHERE settings_id=?',['company'])->fetchAll(),'url','platform');
  foreach(COMPANY_SOCIAL as $platform)$data[$platform]=$profiles[$platform]??'';
 }
 if($section==='links')$data['footerLinks']=array_map(fn($r)=>['id'=>$r['id'],'label'=>$r['label'],'url'=>$r['url']],sql('SELECT * FROM footer_links WHERE settings_id=? ORDER BY position,id',['company'])->fetchAll());
 if($section==='certifications')$data['items']=array_map(fn($r)=>['id'=>$r['id'],'name'=>$r['name'],'description'=>$r['description']??'','image'=>companyMediaUrl($r)],sql('SELECT * FROM certifications WHERE settings_id=? ORDER BY position,id',['company'])->fetchAll());
 return $data;
}
function companyRead(string $section,array $actor): array {
 if(!isset(COMPANY_FIELDS[$section]))fail('Seção não encontrada.',404);
 $revision=sql('SELECT version,updated_at FROM settings_revisions WHERE settings_id=? AND section=?',['company',$section])->fetch();
 return ['data'=>companySectionData($section),'revision'=>(int)$revision['version'],'updatedAt'=>$revision['updated_at'],'capabilities'=>['manageTeam'=>$actor['role']==='ADMIN'],'publication'=>['state'=>'published','mode'=>'immediate'],'fallbacks'=>['brandName'=>companySectionData('brand')['brandName'],'brandDescription'=>companySectionData('brand')['description']]];
}
function companyValidate(string $section,array $data): array {
 $errors=[];$out=[];
 $allowed=array_keys(COMPANY_FIELDS[$section]);
 if($section==='brand')$allowed=array_merge($allowed,['logoColor','logoWhite','symbol','favicon']);
 if($section==='seo')$allowed[]='shareImage';
 if($section==='contact')$allowed[]='recipients';
 if($section==='addresses')$allowed[]='locations';
 if($section==='social')$allowed=COMPANY_SOCIAL;
 if($section==='links')$allowed[]='footerLinks';
 if($section==='certifications')$allowed[]='items';
 foreach(array_keys($data) as $key)if(!in_array($key,$allowed,true))$errors[$key]='Campo não reconhecido.';
 foreach(COMPANY_FIELDS[$section] as $key=>$column){
  if(in_array($key,['whatsappEnabled','aiAllowed'],true)){
   if(!is_bool($data[$key]??null))$errors[$key]='Escolha ligado ou desligado.';
   $out[$key]=(bool)($data[$key]??false);continue;
  }
  $max=match($key){'description'=>320,'whatsappMessage'=>300,'aiSummary'=>1200,'pageIntro','successMessage'=>2000,'defaultDescription'=>2000,default=>500};
  $out[$key]=companyString($data[$key]??null,$key,$max,$errors,$key==='brandName');
 }
 foreach(COMPANY_MEDIA as $key=>$slot)if(in_array($key,$allowed,true)){
  $out[$key]=companyString($data[$key]??null,$key,500,$errors);
  if(companyImageReference($out[$key])===null)$errors[$key]='Escolha uma imagem da biblioteca ou envie um arquivo PNG, JPG ou WebP.';
 }
 if($section==='brand'){
  $out['cnpj']=preg_replace('~[.\/\-\s]~','',strtoupper($out['cnpj']));
  if($out['cnpj']!==''&&!companyCnpjValid($out['cnpj']))$errors['cnpj']='Confira os 14 caracteres do CNPJ.';
  if($out['foundationYear']!==''&&(!preg_match('/^[0-9]{4}$/',$out['foundationYear'])||(int)$out['foundationYear']<1800||(int)$out['foundationYear']>(int)date('Y')))$errors['foundationYear']='Informe um ano entre 1800 e o ano atual.';
  foreach(['colorPrimary','colorDark','colorAccent'] as $key){if(!preg_match('/^#[0-9a-fA-F]{6}$/',$out[$key]))$errors[$key]='Use uma cor no formato #RRGGBB.';else $out[$key]=strtoupper($out[$key]);}
 }
 if($section==='contact'){
  foreach(['phone','whatsappNumber'] as $key){$number=companyPhone($out[$key]);if($number===null)$errors[$key]='Informe país, DDD e número válidos (ex.: 55 16 99999-9999).';else $out[$key]=$number;}
  foreach(['commercialEmail','careersEmail'] as $key){$out[$key]=strtolower($out[$key]);if($out[$key]!==''&&!filter_var($out[$key],FILTER_VALIDATE_EMAIL))$errors[$key]='Informe um e-mail válido.';}
  if(preg_match('/[\r\n]/',$out['subjectPrefix']))$errors['subjectPrefix']='Use uma única linha para o assunto.';
  $out['recipients']=[];$emails=[];
  foreach(companyItems($data['recipients']??null,'recipients',$errors,30) as $i=>$entry){$email=strtolower(companyString($entry['email']??null,"recipients.$i.email",254,$errors,true));if(!filter_var($email,FILTER_VALIDATE_EMAIL))$errors["recipients.$i.email"]='Informe um e-mail válido.';if(!isset($emails[$email])){$out['recipients'][]=['id'=>$entry['id']??'','email'=>$email];$emails[$email]=true;}}
 }
 if($section==='addresses'){
  $out['locations']=[];
  foreach(companyItems($data['locations']??null,'locations',$errors,20) as $i=>$entry){
   $r=['id'=>$entry['id']??''];
   foreach(['name','streetAddress','city','state','postalCode','phone','mapsLink','mapsEmbedUrl','legacyAddressText'] as $key)$r[$key]=companyString($entry[$key]??'',"locations.$i.$key",in_array($key,['mapsLink','mapsEmbedUrl'],true)?5000:500,$errors,$key==='name');
   $r['state']=strtoupper($r['state']);$r['postalCode']=preg_replace('/\D/','',$r['postalCode']);
   if($r['state']!==''&&!in_array($r['state'],explode(' ','AC AL AP AM BA CE DF ES GO MA MT MS MG PA PB PR PE PI RJ RN RS RO RR SC SP SE TO'),true))$errors["locations.$i.state"]='Selecione uma UF válida.';
   if($r['postalCode']!==''&&!preg_match('/^\d{8}$/',$r['postalCode']))$errors["locations.$i.postalCode"]='Informe os oito dígitos do CEP.';
   $number=companyPhone($r['phone']);if($number===null)$errors["locations.$i.phone"]='Confira o telefone com DDD.';else $r['phone']=$number;
   foreach(['mapsLink'=>false,'mapsEmbedUrl'=>true] as $key=>$embed){$url=companyMap($r[$key],$embed);if($url===null)$errors["locations.$i.$key"]=$embed?'Use o endereço HTTPS de incorporação do Google Maps ou o iframe do Google Maps.':'Use um link HTTPS do Google Maps.';else $r[$key]=$url;}
   $out['locations'][]=$r;
  }
 }
 if($section==='social')foreach(COMPANY_SOCIAL as $key){$out[$key]=companyString($data[$key]??null,$key,1500,$errors);if(!companyUrl($out[$key]))$errors[$key]='Informe a URL completa com https://.';}
 if($section==='links'){
  foreach(['catalogUrl','privacyUrl','careersUrl'] as $key)if(!companyUrl($out[$key],true))$errors[$key]='Use um caminho interno ou uma URL com https://.';
  $out['footerLinks']=[];
  foreach(companyItems($data['footerLinks']??null,'footerLinks',$errors) as $i=>$entry){$r=['id'=>$entry['id']??'','label'=>companyString($entry['label']??null,"footerLinks.$i.label",120,$errors,true),'url'=>companyString($entry['url']??null,"footerLinks.$i.url",1500,$errors,true)];if(!companyUrl($r['url'],true))$errors["footerLinks.$i.url"]='Use um caminho interno ou uma URL com https://.';$out['footerLinks'][]=$r;}
 }
 if($section==='certifications'){
  $out['items']=[];
  foreach(companyItems($data['items']??null,'items',$errors) as $i=>$entry){$r=['id'=>$entry['id']??'','name'=>companyString($entry['name']??null,"items.$i.name",120,$errors,true),'description'=>companyString($entry['description']??'',"items.$i.description",500,$errors),'image'=>companyString($entry['image']??'',"items.$i.image",500,$errors)];if(companyImageReference($r['image'])===null)$errors["items.$i.image"]='Selecione uma imagem válida da biblioteca.';$out['items'][]=$r;}
 }
 if($section==='seo'){
  $out['canonicalOrigin']=rtrim($out['canonicalOrigin'],'/');
  if(!companyOrigin($out['canonicalOrigin']))$errors['canonicalOrigin']='Use o domínio público de produção com HTTPS, sem caminho. Não use localhost ou IP de rede local.';
  foreach(['ga4Id'=>'/^G-[A-Z0-9]{4,30}$/','gtmId'=>'/^GTM-[A-Z0-9]{4,30}$/'] as $key=>$regex){$out[$key]=strtoupper($out[$key]);if($out[$key]!==''&&!preg_match($regex,$out[$key]))$errors[$key]='Informe apenas o identificador, sem código HTML.';}
  foreach(['googleVerification','bingVerification'] as $key)if($out[$key]!==''&&!preg_match('/^[a-zA-Z0-9_\-=]{5,250}$/',$out[$key]))$errors[$key]='Informe apenas o token de verificação, sem a metatag.';
 }
 if($errors)companyInvalid($errors);
 return $out;
}
function companyStoreSection(string $section,array $data): void {
 $values=[];$params=[];
 foreach(COMPANY_FIELDS[$section] as $key=>$column){$values[]="$column=?";$params[]=$data[$key]===''?null:$data[$key];}
 if($values)sql('UPDATE site_settings SET '.implode(',',$values).',updated_at=now() WHERE id=?',[...$params,'company']);
 foreach(COMPANY_MEDIA as $key=>$slot)if(array_key_exists($key,$data)){
  $ref=companyImageReference($data[$key]);
  upsertRecord('setting_media',['settings_id'=>'company','slot'=>$slot,...$ref],['settings_id','slot']);
 }
 $spec=match($section){'contact'=>['recipients','form_recipients'],'addresses'=>['locations','locations'],'links'=>['footerLinks','footer_links'],'certifications'=>['items','certifications'],default=>null};
 if($spec){
  [$key,$table]=$spec;sql("DELETE FROM $table WHERE settings_id=?",['company']);
  foreach($data[$key] as $position=>$entry){
   $record=['id'=>$entry['id'],'settings_id'=>'company','position'=>$position];
   if($section==='contact')$record['email']=$entry['email'];
   elseif($section==='links')$record+=['label'=>$entry['label'],'url'=>$entry['url']];
   elseif($section==='certifications')$record+=['name'=>$entry['name'],'description'=>$entry['description']?:null,...companyImageReference($entry['image'])];
   else foreach(['name'=>'name','streetAddress'=>'street_address','city'=>'city','state'=>'state','postalCode'=>'postal_code','phone'=>'phone','mapsLink'=>'maps_link','mapsEmbedUrl'=>'maps_embed_url','legacyAddressText'=>'legacy_address_text'] as $from=>$to)$record[$to]=$entry[$from]?:null;
   upsertRecord($table,$record);
  }
 }
 if($section==='social'){sql('DELETE FROM social_links WHERE settings_id=?',['company']);foreach(COMPANY_SOCIAL as $key)if($data[$key]!=='')sql('INSERT INTO social_links(settings_id,platform,url) VALUES(?,?,?)',['company',$key,$data[$key]]);}
}
function companyAddress(array $location): string {
 if(empty($location['streetAddress']) && !empty($location['legacyAddressText']))return $location['legacyAddressText'];
 $city=implode(', ',array_filter([$location['city']??'',$location['state']??'']));
 return implode(' · ',array_filter([$location['streetAddress']??'',$city,$location['postalCode']??'']));
}
function companyLegacyData(): array {
 $brand=companySectionData('brand');$contact=companySectionData('contact');$social=companySectionData('social');$locations=companySectionData('addresses')['locations'];
 return ['siteName'=>$brand['brandName'],'logo'=>$brand['logoColor'],'phone'=>companyFormatPhone($contact['phone']),'whatsapp'=>companyFormatPhone($contact['whatsappNumber']),'email'=>$contact['commercialEmail'],'factoryAddress'=>isset($locations[0])?companyAddress($locations[0]):'','instagram'=>$social['instagram'],'facebook'=>$social['facebook'],'youtube'=>$social['youtube'],'notificationEmail'=>$contact['recipients'][0]['email']??'','formTitle'=>$contact['pageTitle'],'formIntro'=>$contact['pageIntro']];
}
function companySyncLegacy(): void { sql('UPDATE pages SET data=?,revision=revision+1,updated_at=now() WHERE name=?',[jsonText(companyLegacyData()),'settings']); }
function companySave(string $section,array $data,int $version,array $actor): array {
 global $db;
 if(!isset(COMPANY_FIELDS[$section]))fail('Seção não encontrada.',404);
 $data=companyValidate($section,$data);
 $db->beginTransaction();
 try{
  sql('SELECT id FROM site_settings WHERE id=? FOR UPDATE',['company']);
  $row=sql('SELECT version FROM settings_revisions WHERE settings_id=? AND section=? FOR UPDATE',['company',$section])->fetch();
  if(!$row||(int)$row['version']!==$version){$db->rollBack();respond(['message'=>'Outra pessoa salvou esta seção. Seu rascunho foi preservado. Recarregue a versão mais recente para revisar.','revision'=>(int)($row['version']??0)],409);}
  companyStoreSection($section,$data);
  sql('UPDATE settings_revisions SET version=version+1,updated_at=now(),updated_by=? WHERE settings_id=? AND section=?',[$actor['id'],'company',$section]);
  companySyncLegacy();audit('settings:'.$section);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 return companyRead($section,$actor);
}
function initializeCompanySettings(): void {
 global $db;
 if(sql('SELECT id FROM site_settings WHERE id=?',['company'])->fetch())return;
 $legacy=doc('settings')['data'];
 $db->beginTransaction();
 try{
  $insert=sql('INSERT INTO site_settings(id,brand_name,color_primary,color_dark,color_accent) VALUES(?,?,?,?,?) ON CONFLICT DO NOTHING',['company',$legacy['siteName']?:'São Pedro Cerâmica','#A16D50','#3D3027','#BED1CE']);
  if(!$insert->rowCount()){$db->commit();return;}
  $brand=['brandName'=>$legacy['siteName'],'slogan'=>'','legalName'=>'','cnpj'=>'','foundationYear'=>'1985','description'=>'Filtros de barro e peças em cerâmica artesanal de Jaboticabal para lojas de todo o Brasil.','colorPrimary'=>'#A16D50','colorDark'=>'#3D3027','colorAccent'=>'#BED1CE','copyright'=>'© {ano} São Pedro Cerâmica. Todos os direitos reservados.','developmentCredit'=>'Desenvolvido por Agência Daksa','logoColor'=>$legacy['logo'],'logoWhite'=>'','symbol'=>$legacy['logo'],'favicon'=>$legacy['logo']];
  $contact=['phone'=>companyPhone($legacy['phone'])??$legacy['phone'],'commercialEmail'=>$legacy['email'],'careersEmail'=>'','whatsappEnabled'=>true,'whatsappNumber'=>companyPhone($legacy['whatsapp'])??$legacy['whatsapp'],'whatsappMessage'=>'Olá! Gostaria de falar com a equipe comercial da São Pedro Cerâmica.','subjectPrefix'=>'Contato comercial — São Pedro Cerâmica','successMessage'=>'Mensagem recebida! Nossa equipe comercial entrará em contato.','pageTitle'=>$legacy['formTitle'],'pageIntro'=>$legacy['formIntro'],'recipients'=>empty($legacy['notificationEmail'])?[]:[['id'=>uid(),'email'=>strtolower($legacy['notificationEmail'])]]];
  $addresses=['locations'=>empty($legacy['factoryAddress'])?[]:[['id'=>uid(),'name'=>'Fábrica','streetAddress'=>'','city'=>'','state'=>'','postalCode'=>'','phone'=>'','mapsLink'=>'','mapsEmbedUrl'=>'','legacyAddressText'=>$legacy['factoryAddress']]]];
  $social=array_fill_keys(COMPANY_SOCIAL,'');foreach(COMPANY_SOCIAL as $platform)if(isset($legacy[$platform]))$social[$platform]=$legacy[$platform];
  $links=['catalogUrl'=>'/catalogo','privacyUrl'=>'','careersUrl'=>'','footerLinks'=>array_map(fn($r)=>['id'=>uid(),'label'=>$r[0],'url'=>$r[1]],[['Pedidos Vendedor','https://ceramicacenterart.com.br/pedidos/'],['CRM','https://ceramicacenterart.com.br/crm'],['Produção','https://ceramicacenterart.com.br/producao']])];
  $items=[];foreach(doc('quality')['data']['blocks']??[] as $block){if(($block['active']??true)&&preg_match('/INMETRO|CETESB|IBAMA|INPI|BPA/i',$block['title']??''))$items[]=['id'=>uid(),'name'=>$block['title'],'description'=>$block['callout']??'','image'=>$block['image']??''];}
  $certifications=['items'=>$items];
  $seo=['canonicalOrigin'=>'https://www.saopedroceramica.com.br','defaultTitle'=>'São Pedro Cerâmica — Filtros de barro e cerâmica artesanal','defaultDescription'=>$brand['description'],'titleSuffix'=>'São Pedro Cerâmica','aiAllowed'=>true,'aiSummary'=>$brand['description'],'shareImage'=>'/brand/display-pdv.webp','ga4Id'=>'','gtmId'=>'','googleVerification'=>'','bingVerification'=>''];
  $sections=compact('brand','contact','addresses','social','links','certifications','seo');
  $snapshot=__DIR__.'/seed-company.json';if(is_file($snapshot))$sections=array_replace($sections,json_decode(file_get_contents($snapshot),true,512,JSON_THROW_ON_ERROR));
  foreach($sections as $section=>$data){companyStoreSection($section,$data);sql('INSERT INTO settings_revisions(settings_id,section) VALUES(?,?)',['company',$section]);}
  companySyncLegacy();$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function companyPublicSettings(): array {
 $row=sql('SELECT * FROM site_settings WHERE id=?',['company'])->fetch();
 $out=[];foreach(array_keys(COMPANY_FIELDS) as $section)$out[$section]=companySectionData($section,$row);
 $out['contact']=array_intersect_key($out['contact'],array_flip(['phone','commercialEmail','careersEmail','whatsappEnabled','whatsappNumber','whatsappMessage','pageTitle','pageIntro']));
 return $out;
}
function integrationState(): array {
 return ['configured'=>setting('RESEND_API_KEY')!=='','from'=>setting('RESEND_FROM','São Pedro Cerâmica <formularios@saopedroceramica.com.br>'),'siteUrl'=>setting('SITE_URL'),'catalogReady'=>doc('catalog')['data']['pdf']!=='','pendingMail'=>(int)sql("SELECT count(*) FROM events WHERE mail_status<>'accepted'")->fetchColumn()];
}
