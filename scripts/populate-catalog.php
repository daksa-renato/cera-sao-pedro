<?php
// Importação editorial do catálogo São Pedro. Nunca lê contas ou leads.
declare(strict_types=1);
define('CMS_CLI',true);
require dirname(__DIR__).'/public/api/index.php';
$patch=json_decode(file_get_contents(dirname(__DIR__).'/content/catalogo-dados.json'),true,512,JSON_THROW_ON_ERROR);
function editorialMerge(array $base,array $patch): array {
 foreach($patch as $key=>$value){
  if(is_array($value)&&!array_is_list($value)&&isset($base[$key])&&is_array($base[$key]))$base[$key]=editorialMerge($base[$key],$value);
  elseif(in_array($key,['products','posts','blocks'],true)&&is_array($value)&&isset($base[$key])&&array_is_list($value)){
   $indexed=array_column($base[$key],null,'id');foreach($value as $item)$indexed[$item['id']]=$item;$base[$key]=array_values($indexed);
  }else $base[$key]=$value;
 }
 return $base;
}
$prepared=[];$backup=[];
foreach($patch as $name=>$changes){$current=doc($name);$backup[$name]=$current;$data=editorialMerge($current['data'],$changes);validateDoc($name,$data);$prepared[$name]=['data'=>$data,'revision'=>$current['revision']];}
if(in_array('--dry-run',$argv,true)){echo "Conteúdos validados; nenhuma gravação realizada.\n";exit;}
$backupDir=STORAGE.'/backups';if(!is_dir($backupDir))mkdir($backupDir,0700,true);
$backupPath=$backupDir.'/conteudo-antes-catalogo-'.gmdate('Ymd-His').'.json';file_put_contents($backupPath,jsonText($backup));chmod($backupPath,0600);
foreach($prepared as $name=>$record){if(!saveDoc($name,$record['data'],$record['revision']))throw new RuntimeException('A seção '.$name.' foi editada simultaneamente. Recarregue e revise a importação.');echo "Conteúdo salvo: ".$name."\n";}
$pdf=dirname(__DIR__).'/output/pdf/Catalogo-Sao-Pedro-Web.pdf';
if(is_file($pdf)){
 if((new finfo(FILEINFO_MIME_TYPE))->file($pdf)!=='application/pdf'||filesize($pdf)>20*1024*1024)throw new RuntimeException('PDF inválido ou acima do limite de 20 MB.');
 $catalog=doc('catalog');$same=false;
 parse_str(parse_url($catalog['data']['pdf']??'',PHP_URL_QUERY)??'',$query);
 $mediaId=substr($query['route']??'',7);$old=sql('SELECT filename FROM media WHERE id=?',[$mediaId])->fetch();
 if($old&&is_file(STORAGE.'/uploads/'.$old['filename']))$same=hash_file('sha256',$pdf)===hash_file('sha256',STORAGE.'/uploads/'.$old['filename']);
 if(!$same){$file=addMedia($pdf,'Catalogo-Sao-Pedro-Web.pdf','application/pdf');$catalog['data']['pdf']=$file['url'];validateDoc('catalog',$catalog['data']);if(!saveDoc('catalog',$catalog['data'],$catalog['revision']))throw new RuntimeException('O catálogo foi editado simultaneamente.');}
 echo "PDF São Pedro configurado.\n";
}
echo "Importação concluída. Backup privado do conteúdo anterior preservado.\n";
