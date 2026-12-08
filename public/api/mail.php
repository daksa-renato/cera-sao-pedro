<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
function catalogPayload(array $event,array $base): ?array {
 $catalog=doc('catalog')['data'];if(empty($catalog['pdf']))return null;
 $token=bin2hex(random_bytes(32));
 sql('INSERT INTO deliveries(id,event_id,token_hash,pdf,expires_at) VALUES(?,?,?,?,?)',[uid(),$event['id'],hash('sha256',$token),$catalog['pdf'],time()+604800]);
 $link=rtrim($base['_origin'],'/').'/api/index.php?route=/catalog/download&token='.$token;
 $contact=$base['_companyContact'];
 $plain="Olá, {$event['name']}!\n\nAqui está o catálogo da São Pedro Cerâmica:\n$link\n\nO link é válido por 7 dias.\n$contact";
 unset($base['_origin'],$base['_companyContact'],$base['_pendingCatalog']);
 return $base+['text'=>$plain,'html'=>'<p>Olá, '.htmlspecialchars($event['name']).'!</p><p><a href="'.htmlspecialchars($link).'">Baixar o catálogo da São Pedro Cerâmica</a></p><p>Link válido por 7 dias.</p><p>'.htmlspecialchars($contact).'</p>'];
}
function queueEventMessages(string $eventId,bool $new=false): void {
 $event=sql('SELECT e.*,c.name,c.company,c.email,c.phone FROM events e JOIN contacts c ON c.id=e.contact_id WHERE e.id=?',[$eventId])->fetch();
 if(!$event||$event['queue_prepared'])return;
 $add=function(string $kind,string $recipient,array $payload,?string $providerKey=null,string $status='pending')use($eventId){
  $id=uid();sql('INSERT INTO event_messages(id,event_id,kind,recipient,payload,provider_key,status) VALUES(?,?,?,?,?,?,?) ON CONFLICT(event_id,kind,recipient) DO NOTHING',[$id,$eventId,$kind,$recipient,jsonText($payload),$providerKey??$id,$status]);
 };
 if(!empty($event['payload'])){
  $old=json_decode($event['payload'],true);$recipients=(array)($old['to']??[]);
  foreach($recipients as $i=>$recipient)$add($event['kind']==='catalog'?'catalog':'notification',$recipient,$old,$i===0?$eventId:$eventId.'-'.$i,$event['mail_status']);
 }else{
  $s=companySectionData('contact');$from=setting('RESEND_FROM','São Pedro Cerâmica <formularios@saopedroceramica.com.br>');
  if($event['kind']==='catalog'){
   $origin=setting('SITE_URL');
   if(!$origin){$origin=companySectionData('seo')['canonicalOrigin'];}
   $base=['from'=>$from,'to'=>[$event['email']],'subject'=>'Seu catálogo — São Pedro Cerâmica','_origin'=>$origin,'_companyContact'=>implode(' · ',array_filter([$s['commercialEmail'],companyFormatPhone($s['phone'])])),'_pendingCatalog'=>true];
   if($s['commercialEmail'])$base['reply_to']=$s['commercialEmail'];
   $payload=catalogPayload($event,$base)??$base;$add('catalog',$event['email'],$payload);
  }
  $plain=($event['kind']==='catalog'?"SOLICITAÇÃO DE CATÁLOGO":"CONTATO COMERCIAL")."\nNome: {$event['name']}\nEmpresa: {$event['company']}\nTelefone: {$event['phone']}\nE-mail: {$event['email']}\nOrigem: {$event['page']}\n\n{$event['message']}";
  if($new)foreach($s['recipients'] as $recipient){$payload=['from'=>$from,'to'=>[$recipient['email']],'reply_to'=>$event['email'],'subject'=>($s['subjectPrefix']?:'Contato comercial').' — '.preg_replace('/[\r\n]+/',' ',$event['company']?:$event['name']),'text'=>$plain,'html'=>'<h2>Contato — São Pedro Cerâmica</h2><p>'.nl2br(htmlspecialchars($plain)).'</p>'];$add('notification',$recipient['email'],$payload);}
 }
 sql('UPDATE events SET queue_prepared=true WHERE id=?',[$eventId]);
}
function sendEvent(string $eventId,bool $retry=false,int $limit=30): array {
 global $db;
 if(!sql('SELECT pg_try_advisory_lock(hashtext(?))',[$eventId])->fetchColumn())return ['status'=>'pending','error'=>'Uma tentativa de envio já está em andamento.'];
 try{
  $db->beginTransaction();queueEventMessages($eventId);$db->commit();
  $rows=sql('SELECT * FROM event_messages WHERE event_id=? ORDER BY created_at,id',[$eventId])->fetchAll();
  if(!$rows){sql('UPDATE events SET mail_status=?,mail_error=? WHERE id=?',['pending','Nenhum destinatário de notificação foi configurado no momento da solicitação.',$eventId]);return ['status'=>'pending'];}
  $attempted=0;
  foreach($rows as $row){
   if($row['status']==='accepted'||$attempted>=$limit)continue;
   $payload=json_decode($row['payload'],true);
   if(!empty($payload['_pendingCatalog'])){
    $db->beginTransaction();$event=sql('SELECT e.*,c.name FROM events e JOIN contacts c ON c.id=e.contact_id WHERE e.id=?',[$eventId])->fetch();$next=catalogPayload($event,$payload);
    if($next){$payload=$next;sql('UPDATE event_messages SET payload=? WHERE id=?',[jsonText($payload),$row['id']]);}$db->commit();
    if(!$next){sql('UPDATE event_messages SET error=?,updated_at=now() WHERE id=?',['PDF do catálogo ainda não disponível.',$row['id']]);continue;}
   }
   if($row['kind']==='catalog')sql('UPDATE deliveries SET expires_at=GREATEST(expires_at,?) WHERE event_id=?',[time()+604800,$eventId]);
   $result=resend($payload,$row['provider_key']);$attempted++;
   sql('UPDATE event_messages SET status=?,provider_id=?,error=?,attempts=attempts+1,updated_at=now() WHERE id=?',[$result['status'],$result['id']??null,$result['error']??null,$row['id']]);
  }
  $rows=sql('SELECT * FROM event_messages WHERE event_id=? ORDER BY created_at,id',[$eventId])->fetchAll();$statuses=array_column($rows,'status');
  $status=in_array('failed',$statuses,true)?'failed':(in_array('pending',$statuses,true)?'pending':'accepted');
  $errors=array_values(array_unique(array_filter(array_column($rows,'error'))));$catalogStatus=null;
  foreach($rows as $row)if($row['kind']==='catalog')$catalogStatus=$row['status'];
  sql('UPDATE events SET mail_status=?,mail_id=?,mail_error=?,attempts=? WHERE id=?',[$status,$rows[0]['provider_id'],$errors?mb_substr(implode(' ',$errors),0,1000):null,array_sum(array_column($rows,'attempts')),$eventId]);
  return ['status'=>$status,'catalogStatus'=>$catalogStatus];
 }finally{
  if($db->inTransaction())$db->rollBack();
  sql('SELECT pg_advisory_unlock(hashtext(?))',[$eventId]);
 }
}
