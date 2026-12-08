<?php
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
// O catálogo usa somente a capa; mantém a imagem antiga como capa se ela era a única.
$catalog=doc('catalog');
if(array_key_exists('image',$catalog['data'])){
 if(empty($catalog['data']['cover']))$catalog['data']['cover']=$catalog['data']['image'];
 unset($catalog['data']['image']);saveDoc('catalog',$catalog['data'],$catalog['revision']);
}
// Migração aditiva: preserva as edições já feitas no painel de desenvolvimento.
if(!sql('SELECT id FROM page_sections WHERE id=?',['home:reach.items'])->fetch()){
 $h=doc('home');$seed=json_decode(file_get_contents(dirname(__DIR__).'/public/api/seed.json'),true);
 $h['data']['reach']=$seed['home']['reach'];saveDoc('home',$h['data'],$h['revision']);
}
echo "Estrutura da São Pedro Cerâmica atualizada.\n";
