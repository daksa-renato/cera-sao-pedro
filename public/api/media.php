<?php
if(!defined('CMS_BOOTSTRAP')){http_response_code(404);exit;}
const IMAGE_MIMES=['image/png','image/jpeg','image/webp','image/gif','image/avif','image/bmp','image/x-ms-bmp'];
function mediaUrl(array $row): string {
 return ($row['mime']??'')==='image/webp'&&preg_match('/^sao-pedro-ceramica-[a-z0-9]+(?:-[a-z0-9]+)*-[a-f0-9]{24}\.webp$/',$row['filename']??'')?'/imagens/'.$row['filename']:'/api/index.php?route=/media/'.$row['id'];
}
function optimizedImage(string $source,string $target,string $mime): array {
 if(!function_exists('imagewebp'))fail('O servidor precisa da extensão GD com suporte a WebP para receber imagens.',503);
 $info=@getimagesize($source);
 if(!$info||!in_array($mime,IMAGE_MIMES,true))fail('Envie uma imagem PNG, JPG, WebP, AVIF, GIF ou BMP válida.');
 [$width,$height]=$info;
 // Limite antes da decodificação: evita esgotar memória com imagens enormes.
 $memory=ini_get('memory_limit');$limit=(int)$memory;
 if(preg_match('/([KMG])$/i',$memory,$m))$limit*=1024**(strpos('KMG',strtoupper($m[1]))+1);
 $estimate=$width*$height*10+32*1024*1024;
 if($width*$height>40000000||($limit>0&&$estimate+memory_get_usage(true)>$limit))fail('A imagem tem resolução muito alta. Reduza para até 20 megapixels e tente novamente.',413);
 $decode=match($mime){'image/png'=>'imagecreatefrompng','image/jpeg'=>'imagecreatefromjpeg','image/webp'=>'imagecreatefromwebp','image/gif'=>'imagecreatefromgif','image/avif'=>'imagecreatefromavif',default=>'imagecreatefrombmp'};
 if(!function_exists($decode))fail('Este formato não é compatível com o servidor. Envie PNG, JPG ou WebP.');
 $image=@$decode($source);if(!$image)fail('Não foi possível ler a imagem. Confira o arquivo e tente novamente.');
 try{
  if($mime==='image/jpeg'&&function_exists('exif_read_data')){
   $orientation=(int)(@exif_read_data($source)['Orientation']??1);
   if(in_array($orientation,[2,5,7],true))imageflip($image,IMG_FLIP_HORIZONTAL);
   if($orientation===4)imageflip($image,IMG_FLIP_VERTICAL);
   $degrees=match($orientation){3=>180,5,8=>90,6,7=>-90,default=>0};
   if($degrees){$rotated=imagerotate($image,$degrees,0);if(!$rotated)throw new RuntimeException('Falha ao orientar imagem.');imagedestroy($image);$image=$rotated;}
  }
  $width=imagesx($image);$height=imagesy($image);$scale=min(1,2400/max($width,$height));
  $w=max(1,(int)round($width*$scale));$h=max(1,(int)round($height*$scale));
  $canvas=imagecreatetruecolor($w,$h);imagealphablending($canvas,false);imagesavealpha($canvas,true);
  imagefill($canvas,0,0,imagecolorallocatealpha($canvas,0,0,0,127));
  if(!imagecopyresampled($canvas,$image,0,0,0,0,$w,$h,$width,$height))throw new RuntimeException('Falha ao redimensionar imagem.');
  try{
   if(!imagewebp($canvas,$target,82)||!is_file($target)||filesize($target)===0)throw new RuntimeException('Falha ao gravar WebP.');
   // Ilustrações e áreas planas podem ficar menores com WebP sem perdas.
   // Compare os resultados em vez de presumir que o formato sempre reduz o peso.
   if(filesize($target)>filesize($source)&&defined('IMG_WEBP_LOSSLESS')){
    $candidate=$target.'.candidate';
    try{
     if(imagewebp($canvas,$candidate,IMG_WEBP_LOSSLESS)&&filesize($candidate)>0&&filesize($candidate)<filesize($target))rename($candidate,$target);
    }finally{if(is_file($candidate))unlink($candidate);}
   }
  }
  finally{imagedestroy($canvas);}
  return [$w,$h];
 }finally{imagedestroy($image);}
}
function addMedia(string $tmp,string $original,string $mime): array {
 $image=in_array($mime,IMAGE_MIMES,true);
 if(!$image&&$mime!=='application/pdf')fail('Envie PNG, JPG, WebP, AVIF, GIF, BMP ou PDF.');
 $id=uid();$filename=$image?'sao-pedro-ceramica-'.random_int(100000,999999).'-'.$id.'.webp':$id.'.pdf';
 $dir=STORAGE.'/uploads';if(!is_dir($dir))mkdir($dir,0700,true);$path=$dir.'/'.$filename;
 try{
  $dimensions=$image?optimizedImage($tmp,$path,$mime):null;
  if(!$image&&!copy($tmp,$path))throw new RuntimeException('Falha ao gravar PDF.');
  chmod($path,0600);$size=filesize($path);$mime=$image?'image/webp':$mime;
  sql('INSERT INTO media(id,filename,original_name,mime,size,created_at,width,height) VALUES(?,?,?,?,?,?,?,?)',[$id,$filename,mb_substr(basename($original),0,180),$mime,$size,now(),$dimensions[0]??null,$dimensions[1]??null]);
  return ['id'=>$id,'url'=>mediaUrl(compact('id','filename','mime')),'name'=>$original,'filename'=>$filename,'mime'=>$mime,'size'=>$size,'originalSize'=>filesize($tmp),'width'=>$dimensions[0]??null,'height'=>$dimensions[1]??null];
 }catch(Throwable $error){if(is_file($path))unlink($path);throw $error;}
}
