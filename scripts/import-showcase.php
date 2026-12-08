<?php
// Atualiza somente as imagens dos seis cards da vitrine da Home.
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$mapping=json_decode(file_get_contents(dirname(__DIR__).'/content/vitrine-imagens.json'),true,512,JSON_THROW_ON_ERROR);
$current=doc('home');$home=$current['data'];$count=0;
foreach($home['others']['cards'] as &$card){if(isset($mapping[$card['id']])){$card=array_merge($card,$mapping[$card['id']]);$count++;}}unset($card);
if($count!==6)throw new RuntimeException('Revise os seis identificadores da vitrine antes de importar.');
validateDoc('home',$home);
if(in_array('--dry-run',$argv,true)){echo "Seis pares validados. Nenhuma alteração gravada.\n";exit;}
$dir=STORAGE.'/backups';if(!is_dir($dir))mkdir($dir,0700,true);
$backup=$dir.'/home-antes-vitrine-'.gmdate('Ymd-His').'.json';file_put_contents($backup,jsonText($current));chmod($backup,0600);
if(!saveDoc('home',$home,$current['revision']))throw new RuntimeException('A Home foi editada simultaneamente. Recarregue antes de importar.');
echo "Seis pares de sketch e render conectados à vitrine e ao painel.\n";
