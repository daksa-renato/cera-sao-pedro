<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$data=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
if(!filter_var($data['email']??'',FILTER_VALIDATE_EMAIL)||mb_strlen($data['password']??'')<8)throw new RuntimeException('E-mail ou senha inválidos.');
$email=strtolower(trim($data['email']));
if(sql('SELECT id FROM users WHERE email=?',[$email])->fetch())throw new RuntimeException('Administrador já existe. Nenhuma senha foi alterada.');
sql('INSERT INTO users(id,email,name,password_hash,created_at) VALUES(?,?,?,?,?)',[uid(),$email,$data['name']??'Administrador',password_hash($data['password'],PASSWORD_DEFAULT),now()]);
echo "Administrador criado.\n";
