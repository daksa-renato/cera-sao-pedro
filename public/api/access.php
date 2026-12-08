<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
function user(bool $required=true): ?array {
 $valid=!empty($_SESSION['user_id']) && time()-($_SESSION['last_seen']??0)<=28800;
 $row=$valid?sql('SELECT id,email,name,active,role,session_version,must_change_password FROM users WHERE id=?',[$_SESSION['user_id']])->fetch():false;
 if(!$row || !$row['active'] || !in_array($row['role'],['ADMIN','EDITOR'],true) || (int)($_SESSION['session_version']??1)!==(int)$row['session_version']){
  unset($_SESSION['user_id'],$_SESSION['session_version']);
  if($required)fail('Sua sessão expirou. Entre novamente.',401);
  return null;
 }
 $_SESSION['last_seen']=time();
 return ['id'=>$row['id'],'email'=>$row['email'],'name'=>$row['name'],'role'=>$row['role'],'mustChangePassword'=>(bool)$row['must_change_password']];
}
function administrator(array $actor): void { if($actor['role']!=='ADMIN')fail('Esta área é exclusiva de Administradores.',403); }
function accountPassword(array $data,string $key='password'): string {
 $value=$data[$key]??null;
 if(!is_string($value)||trim($value)===''||mb_strlen($value)<8||strlen($value)>300)companyInvalid([$key=>'Use uma senha com pelo menos oito caracteres.']);
 if(($data['confirmation']??null)!==$value)companyInvalid(['confirmation'=>'A confirmação não corresponde à nova senha.']);
 return $value;
}
function teamRows(): array { return array_map(function($r){$r['mustChangePassword']=(bool)$r['must_change_password'];unset($r['must_change_password']);return $r;},sql('SELECT id,name,email,active,role,last_login,created_at,must_change_password FROM users ORDER BY created_at,id')->fetchAll()); }
function teamCreate(array $data,array $actor): void {
 administrator($actor);$errors=[];
 $name=companyString($data['name']??null,'name',100,$errors,true);
 $email=strtolower(companyString($data['email']??null,'email',254,$errors,true));
 if(!filter_var($email,FILTER_VALIDATE_EMAIL))$errors['email']='Informe um e-mail válido.';
 $role=$data['role']??'EDITOR';if(!in_array($role,['ADMIN','EDITOR'],true))$errors['role']='Escolha Administrador ou Editor.';
 if($errors)companyInvalid($errors);
 $password=accountPassword($data);
 global $db;$db->beginTransaction();
 try{
  sql('LOCK TABLE users IN SHARE ROW EXCLUSIVE MODE');
  if(sql('SELECT id FROM users WHERE email=?',[$email])->fetch()){$db->rollBack();companyInvalid(['email'=>'Este e-mail já tem um acesso cadastrado.']);}
  $id=uid();sql('INSERT INTO users(id,email,name,password_hash,role,must_change_password) VALUES(?,?,?,?,?,true)',[$id,$email,$name,password_hash($password,PASSWORD_DEFAULT),$role]);
  audit('user-create:'.$id.':'.$role);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 respond(['ok'=>true],201);
}
function teamUpdate(string $id,array $data,array $actor): void {
 administrator($actor);global $db;$db->beginTransaction();
 try{
  sql('LOCK TABLE users IN SHARE ROW EXCLUSIVE MODE');
  $target=sql('SELECT id,role,active FROM users WHERE id=?',[$id])->fetch();
  if(!$target){$db->rollBack();fail('Acesso não encontrado.',404);}
  $role=$data['role']??$target['role'];$active=$data['active']??(bool)$target['active'];
  if(!in_array($role,['ADMIN','EDITOR'],true)||!is_bool($active)){$db->rollBack();companyInvalid(['role'=>'Revise o cargo e o estado do acesso.']);}
  if($id===$actor['id'] && (!$active||$role!=='ADMIN')){$db->rollBack();fail('Você não pode desativar ou rebaixar o próprio acesso.',422);}
  $admins=(int)sql("SELECT count(*) FROM users WHERE role='ADMIN' AND active=true")->fetchColumn();
  if($target['role']==='ADMIN' && $target['active'] && (!$active||$role!=='ADMIN') && $admins<=1){$db->rollBack();fail('Mantenha pelo menos um Administrador ativo.',422);}
  if($role!==$target['role']||$active!==(bool)$target['active'])sql('UPDATE users SET role=?,active=?,session_version=session_version+1,updated_at=now() WHERE id=?',[$role,$active,$id]);
  audit('user-access:'.$id.':'.$role.':'.($active?'active':'inactive'));$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 respond(['ok'=>true]);
}
function teamReset(string $id,array $data,array $actor): void {
 administrator($actor);rate('reset-password:'.$actor['id'],10,900);
 if($id===$actor['id'])fail('Use Minha conta para trocar a sua senha.',422);
 $password=accountPassword($data);
 $changed=sql('UPDATE users SET password_hash=?,must_change_password=true,session_version=session_version+1,updated_at=now() WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
 if(!$changed->rowCount())fail('Acesso não encontrado.',404);
 audit('user-reset:'.$id);respond(['ok'=>true]);
}
function changeOwnPassword(array $data,array $actor): void {
 rate('own-password:'.$actor['id'],8,900);$password=accountPassword($data);
 $current=$data['currentPassword']??'';
 $row=sql('SELECT password_hash FROM users WHERE id=?',[$actor['id']])->fetch();
 if(!is_string($current)||strlen($current)>300||!password_verify($current,$row['password_hash']))companyInvalid(['currentPassword'=>'A senha atual não confere.']);
 if(password_verify($password,$row['password_hash']))companyInvalid(['password'=>'Escolha uma senha diferente da atual.']);
 sql('UPDATE users SET password_hash=?,must_change_password=false,session_version=session_version+1,updated_at=now() WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$actor['id']]);
 $_SESSION['session_version']=(int)sql('SELECT session_version FROM users WHERE id=?',[$actor['id']])->fetchColumn();
 session_regenerate_id(true);audit('password-change');respond(['ok'=>true,'user'=>user()]);
}
