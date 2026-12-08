"""Teste do runtime real em Docker, com PostgreSQL e volumes descartáveis próprios.
Não lê credenciais locais, não usa produção e não envia e-mails.
"""
import argparse,base64,http.cookiejar,json,secrets,socket,subprocess,sys,tempfile,time,urllib.request,urllib.error
from pathlib import Path

sys.stdout.reconfigure(line_buffering=True)
ROOT=Path(__file__).resolve().parent.parent
parser=argparse.ArgumentParser();parser.add_argument('--skip-build',action='store_true');args=parser.parse_args()
prefix='ceramica-smoke-'+secrets.token_hex(4)
network=prefix+'-net';database=prefix+'-db';web=prefix+'-web'
volumes=[prefix+'-media',prefix+'-postgres'];checks=0
with socket.socket() as listener:listener.bind(('127.0.0.1',0));port=listener.getsockname()[1]
origin=f'http://127.0.0.1:{port}'

def docker(*command,input=None,check=True):
 result=subprocess.run(['docker',*command],cwd=ROOT,input=input,text=True,capture_output=True,timeout=180)
 if check and result.returncode:raise RuntimeError('Docker falhou: '+result.stderr[-1600:])
 return result.stdout.strip() if check else result

def get(path,expected=200):
 global checks
 # Executa de fato curl -i para conferir os cabeçalhos da publicação.
 result=subprocess.run(['curl','-i','--silent','--show-error','--max-time','10',origin+path],capture_output=True,timeout=12,check=True)
 head,body=result.stdout.split(b'\r\n\r\n',1)
 lines=head.decode().split('\r\n');status=int(lines[0].split()[1]);headers={k.lower():v.strip() for k,v in (line.split(':',1) for line in lines[1:] if ':' in line)}
 assert status==expected,(path,status,expected)
 assert b'<?php' not in body,(path,'fonte PHP exposto')
 checks+=1;return headers,body

def wait_database():
 for _ in range(60):
  if docker('exec',database,'pg_isready','-U','ceramica_test',check=False).returncode==0:return
  time.sleep(.5)
 raise RuntimeError('PostgreSQL de teste não ficou pronto.')

def wait_web():
 for _ in range(90):
  try:
   with urllib.request.urlopen(origin+'/api/index.php?route=/health',timeout=2) as response:
    if response.status==200:return
  except (OSError,urllib.error.URLError):pass
  if docker('inspect',web,'--format','{{.State.Running}}')!='true':
   logs=docker('logs',web,check=False)
   raise RuntimeError('Runtime não iniciou. '+(logs.stdout+logs.stderr)[-2200:])
  time.sleep(.5)
 raise RuntimeError('Runtime de teste não ficou pronto.')

with tempfile.TemporaryDirectory(prefix='ceramica-docker-') as folder:
 folder=Path(folder);password=secrets.token_urlsafe(30)
 db_env=folder/'postgres.env';db_env.write_text('POSTGRES_DB=ceramica_test\nPOSTGRES_USER=ceramica_test\nPOSTGRES_PASSWORD='+password+'\n');db_env.chmod(0o600)
 app_env=folder/'app.env';app_env.write_text('CMS_DATABASE_DSN=pgsql:host=database;port=5432;dbname=ceramica_test\nCMS_DATABASE_USER=ceramica_test\nCMS_DATABASE_PASSWORD='+password+'\nSITE_URL='+origin+'\nCMS_ENV=test\n');app_env.chmod(0o600)
 def start_web():
  docker('run','-d','--name',web,'--network',network,'--env-file',str(app_env),'-p',f'127.0.0.1:{port}:80','--mount',f'type=volume,src={volumes[0]},dst=/var/lib/sao-pedro','ceramica-test')
  wait_web()
 try:
  if not args.skip_build:subprocess.run(['docker','build','-t','ceramica-test','.'],cwd=ROOT,check=True)
  docker('network','create',network)
  for volume in volumes:docker('volume','create',volume)
  docker('run','-d','--name',database,'--network',network,'--network-alias','database','--env-file',str(db_env),'--mount',f'type=volume,src={volumes[1]},dst=/var/lib/postgresql/data','postgres:17-alpine')
  wait_database();start_web()
  headers,html=get('/');assert 'text/html' in headers['content-type'] and b'id="root"' in html and b'id="site-public-data"' in html
  for path in ['/produtos','/saude','/admin']:
   headers,page=get(path);assert 'text/html' in headers['content-type'] and b'/assets/' in page
  headers,body=get('/api/index.php?route=/public');data=json.loads(body)
  assert headers['content-type'].startswith('application/json') and data['settings']['company']['brand']['brandName']
  headers,body=get('/api/index.php?route=/health');assert json.loads(body)=={'ok':True}
  print('✓ curl -i: Home, rotas internas e painel em HTML; /public e /health em JSON.')

  for helper in (ROOT/'public/api').glob('*.php'):
   if helper.name!='index.php':get('/api/'+helper.name,404)
  for path in ['/api/seed.json','/api/fields.json','/api/seed-media.json','/api/index.php/extra','/index.php','/router.php','/.env','/.git/config','/composer.json','/backup.sql','/database.sqlite','/error.log','/assets/leak.PHP','/assets/.env']:
   get(path,404)
  print('✓ Auxiliares PHP, seeds, arquivos ocultos e sensíveis bloqueados; nenhum fonte exposto.')

  import re
  asset=re.search(rb'<script[^>]+src="(/assets/[^\"]+)',html).group(1).decode()
  headers,_=get(asset);assert 'immutable' in headers['cache-control'] and headers['x-content-type-options']=='nosniff'
  manifest=json.loads((ROOT/'public/api/seed-media.json').read_text())['media']
  for mime in ['image/webp','image/png']:
   media=next(m for m in manifest if m['mime']==mime)
   path='/imagens/'+media['filename'] if mime=='image/webp' and media['filename'].startswith('sao-pedro-ceramica-') else '/api/index.php?route=/media/'+media['id']
   headers,body=get(path);assert headers['content-type']==mime and len(body)==int(media['size'])
  for path in ['/robots.txt','/sitemap.xml','/llms.txt']:get(path)
  extensions=json.loads(docker('exec',web,'php','-r','echo json_encode(array_map("extension_loaded",["pdo_pgsql","mbstring","gd","exif","curl","openssl","fileinfo","session","Zend OPcache"]));'))
  assert all(extensions),extensions
  gd=json.loads(docker('exec',web,'php','-r','echo json_encode(gd_info());'));assert gd['WebP Support'] and gd['JPEG Support'] and gd['PNG Support'] and gd['AVIF Support']
  print('✓ Cache dos assets, imagens PNG/WebP, SEO dinâmico e extensões PHP conferidos.')

  admin_password=secrets.token_urlsafe(20)
  docker('exec','-i','-u','www-data',web,'php','scripts/create-admin.php',input=json.dumps({'email':'admin@example.test','name':'Teste Docker','password':admin_password}))
  client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
  def api(route,method='GET',data=None,raw=None,mime=None):
   global checks
   headers={'Content-Type':mime or 'application/json'}
   if method!='GET':headers['X-CSRF-Token']=csrf
   request=urllib.request.Request(origin+'/api/index.php?route='+route,data=raw if raw is not None else (json.dumps(data).encode() if data is not None else None),method=method,headers=headers)
   try:
    with client.open(request,timeout=15) as response:result=json.load(response)
   except urllib.error.HTTPError as error:raise AssertionError((route,error.code,error.read().decode()[:500])) from error
   checks+=1;return result
  csrf=api('/session')['csrf'];csrf=api('/auth/login','POST',{'email':'admin@example.test','password':admin_password})['csrf']
  health=api('/content/health');health['data']['title']+=' [smoke]'
  api('/content/health','PUT',{'data':health['data'],'revision':health['revision']})
  png=base64.b64decode(docker('exec',web,'php','-r','$image=imagecreatetruecolor(4,4);ob_start();imagepng($image);echo base64_encode(ob_get_clean());'))
  boundary='test-'+secrets.token_hex(8)
  multipart=(f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="test.png"\r\nContent-Type: image/png\r\n\r\n').encode()+png+f'\r\n--{boundary}--\r\n'.encode()
  upload=api('/upload','POST',raw=multipart,mime='multipart/form-data; boundary='+boundary)
  _,image_before=get(upload['url'])
  docker('exec','-u','www-data',web,'php','scripts/migrate.php')
  docker('rm','-f',web);start_web()
  _,body=get('/api/index.php?route=/public');assert json.loads(body)['health']['title']==health['data']['title']
  _,image_after=get(upload['url']);assert image_before==image_after
  print('✓ Login, upload e edição reais; conteúdo e mídia preservados após migração e recriação do container.')

  docker('stop',database)
  headers,body=get('/api/index.php?route=/health',503);assert json.loads(body)=={'ok':False} and headers['content-type'].startswith('application/json')
  headers,body=get('/',503);assert 'text/html' in headers['content-type'] and b'/assets/' in body
  docker('start',database);wait_database();wait_web()
  _,body=get('/api/index.php?route=/health');assert json.loads(body)=={'ok':True}
  print('✓ Healthcheck retorna 503 sem detalhes quando o banco cai e volta a 200 após recuperação.')
  print(f'Concluído: {checks} respostas verificadas no runtime Docker; nenhum serviço de produção acessado.')
 finally:
  for container in [web,database]:docker('rm','-f',container,check=False)
  for volume in volumes:docker('volume','rm',volume,check=False)
  docker('network','rm',network,check=False)
