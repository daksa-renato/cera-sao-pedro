"""Testes reais de API em Postgres descartável e Resend simulado localmente.
Nunca usa contatos ou credenciais de clientes. Não envia e-mails externos.
"""
import base64,struct,xml.etree.ElementTree as ET,copy,http.cookiejar,http.server,json,os,secrets,socket,subprocess,tempfile,threading,time,urllib.error,urllib.parse,urllib.request
from pathlib import Path
import sys
sys.stdout.reconfigure(line_buffering=True)
ROOT=Path(__file__).resolve().parent.parent
assert (ROOT/'public/api/index.php').is_file()
config=json.loads(subprocess.check_output(['php','-r',"echo json_encode(require $argv[1]);",str(ROOT.parent/'sao-pedro-private/config.php')],text=True))
params=dict(v.split('=',1) for v in config['CMS_DATABASE_DSN'].removeprefix('pgsql:').split(';'))
pgargs=['-h',params['host'],'-p',params['port'],'-U',config['CMS_DATABASE_USER']]
pgenv={**os.environ,'PGPASSWORD':config['CMS_DATABASE_PASSWORD']}
dbname='sao_pedro_test_'+secrets.token_hex(4)
subprocess.run(['createdb',*pgargs,dbname],env=pgenv,check=True,capture_output=True)
private=tempfile.TemporaryDirectory(prefix='sao-pedro-test-')
def pg(query):return subprocess.check_output(['psql',*pgargs,'-d',dbname,'-At','-v','ON_ERROR_STOP=1','-c',query],env=pgenv,text=True).strip()
def port():
 with socket.socket() as s:s.bind(('127.0.0.1',0));return s.getsockname()[1]
sent=[]
class Resend(http.server.BaseHTTPRequestHandler):
 def do_POST(self):
  body=json.loads(self.rfile.read(int(self.headers['Content-Length'])));sent.append((body,self.headers.get('Idempotency-Key')))
  failed='simular-falha' in body.get('subject','')
  self.send_response(503 if failed else 200);self.send_header('Content-Type','application/json');self.end_headers();self.wfile.write(json.dumps({'message':'Falha simulada'} if failed else {'id':'test_'+secrets.token_hex(4)}).encode())
 def log_message(self,*args):pass
stub=http.server.HTTPServer(('127.0.0.1',0),Resend);threading.Thread(target=stub.serve_forever,daemon=True).start()
apiport=port();testenv={**os.environ,'CMS_STORAGE_DIR':private.name,'CMS_DATABASE_DSN':f"pgsql:host={params['host']};port={params['port']};dbname={dbname}",'CMS_DATABASE_USER':config['CMS_DATABASE_USER'],'CMS_DATABASE_PASSWORD':config['CMS_DATABASE_PASSWORD'],'CMS_ENV':'test','CMS_TEST_RESEND_ENDPOINT':f'http://127.0.0.1:{stub.server_port}/emails','RESEND_API_KEY':'test-key-only','SITE_URL':f'http://127.0.0.1:{apiport}'}
password=secrets.token_urlsafe(18);email='admin@example.test'
subprocess.run(['php','scripts/create-admin.php'],cwd=ROOT,env=testenv,input=json.dumps({'email':email,'name':'Administrador de teste','password':password}),text=True,check=True,capture_output=True)
log=open(Path(private.name)/'php-test.log','w')
process=subprocess.Popen(['php','-S',f'127.0.0.1:{apiport}','-t','public','public/router.php'],cwd=ROOT,env=testenv,stdout=log,stderr=log)
jar=http.cookiejar.CookieJar();client=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar));guest=urllib.request.build_opener();csrf='';checks=0

def request(route,method='GET',data=None,auth=True,expected=200,raw=None,contenttype=None,token=True):
 global checks
 headers={}
 if method=='PUT' and route.startswith('/content/') and data is not None:data={k:data[k] for k in ['data','revision']}
 if raw is None and data is not None:raw=json.dumps(data).encode();headers['Content-Type']='application/json'
 if contenttype:headers['Content-Type']=contenttype
 if csrf and token:headers['X-CSRF-Token']=csrf
 req=urllib.request.Request(f'http://127.0.0.1:{apiport}/api/index.php?route={route}',data=raw,method=method,headers=headers)
 try:r=(client if auth else guest).open(req,timeout=25)
 except urllib.error.HTTPError as e:r=e
 payload=r.read();assert r.status==expected,(route,method,r.status,payload[:400]);checks+=1
 return json.loads(payload) if 'application/json' in r.headers.get('Content-Type','') else payload

def upload(name,content,mime,expected=201):
 boundary=secrets.token_hex(12)
 body=(f'--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="{name}"\r\nContent-Type: {mime}\r\n\r\n').encode()+content+f'\r\n--{boundary}--\r\n'.encode()
 return request('/upload','POST',raw=body,contenttype='multipart/form-data; boundary='+boundary,expected=expected)

try:
 for i in range(60):
  try:request('/health',auth=False);break
  except Exception:time.sleep(.1)
 request('/contacts',auth=False,expected=401)
 request('/content/home',auth=False,expected=401)
 request('/users','POST',{'email':'attacker@example.test','name':'Teste','password':password},auth=False,expected=401)
 request('/auth/register','POST',{},auth=False,expected=401)
 csrf=request('/session')['csrf']
 request('/auth/login','POST',{'email':email,'password':password},token=False,expected=403)
 logged=request('/auth/login','POST',{'email':email,'password':password});csrf=logged['csrf']
 assert logged['user']['email']==email
 modules=['home','products','health','institutional','catalog','quality','shop','blog','architecture','settings']
 request('/auth/login','POST',{'email':email,'password':password,'role':'ADMIN'},expected=400)
 for module in modules:
  item=request('/content/'+module)
  if module=='settings':
   request('/content/'+module,'PUT',item,expected=409)
   continue
  request('/content/'+module,'PUT',item)
  request('/content/'+module,'PUT',item,expected=409)
 print('✓ Acesso protegido e salvamento dos conteúdos, com controle de concorrência.')
 # Slider: 1 a 4 imagens, ordem, campos e preservação do banner legado.
 slider=request('/content/home');original_slides=copy.deepcopy(slider['data']['hero']['slides']);sample=original_slides[0]
 for count in [1,4]:
  slider['data']['hero']['slides']=[{**sample,'id':secrets.token_hex(12),'title':f'Banner {i+1}','primaryLabel':f'Conhecer {i+1}','primaryUrl':'/produtos'} for i in range(count)]
  slider=request('/content/home','PUT',slider)
  visible=request('/public',auth=False)['home']['hero'];assert len(visible['slides'])==count and visible['title']=='Banner 1' and visible['caption']==''
 for count in [0,5]:
  invalid=copy.deepcopy(slider);invalid['data']['hero']['slides']=[{**sample,'id':secrets.token_hex(12)} for _ in range(count)]
  request('/content/home','PUT',invalid,expected=422)
 invalid=copy.deepcopy(slider);invalid['data']['hero']['slides'][0]['primaryUrl']='javascript:alert(1)';request('/content/home','PUT',invalid,expected=400)
 invalid=copy.deepcopy(slider);invalid['data']['hero']['slides'][0]['mobile']='';request('/content/home','PUT',invalid,expected=400)
 slider['data']['hero']['slides'].reverse();slider=request('/content/home','PUT',slider);assert request('/public',auth=False)['home']['hero']['slides'][0]['title']=='Banner 4'
 slider['data']['hero']['slides']=original_slides;request('/content/home','PUT',slider)
 print('✓ Slider com 1–4 banners, desktop/mobile, ordem, botões e limites validados.')

 # Reordenação e invisibilidade no endpoint público.
 h=request('/content/home');h['data']['highlights'][0],h['data']['highlights'][1]=h['data']['highlights'][1],h['data']['highlights'][0]
 request('/content/home','PUT',h)
 assert request('/public',auth=False)['home']['highlights'][0]['id']==h['data']['highlights'][0]['id']
 bad=copy.deepcopy(h);bad['data']['highlights'].pop();request('/content/home','PUT',bad,expected=400)
 p=request('/content/products');p['data']['categories'][0]['parentId']=p['data']['categories'][0]['id'];request('/content/products','PUT',p,expected=400)
 p=request('/content/products');product_id=secrets.token_hex(12)
 p['data']['products']=[{'id':product_id,'name':'Produto de teste','slug':'produto-de-teste','categoryId':'tradicional','description':'Apresentação institucional','body':'Texto livre','images':[],'capacity':'Consultar','dimensions':'Consultar','materials':'Cerâmica','specifications':'','active':True,'featured':True,'launch':True}]
 request('/content/products','PUT',p)
 assert request('/public',auth=False)['products']['products'][0]['id']==product_id

 # Escadinha: 2..30 variações, ordem estável, imagem e capacidade decimal.
 product_doc=request('/content/products');product=product_doc['data']['products'][0]
 picture=json.loads((ROOT/'public/api/seed.json').read_text())['home']['filters']['cards'][0]['sketch']
 def variant(number):return {'id':secrets.token_hex(12),'image':picture,'subtitle':f'Modelo {number}','liters':str(number).replace('.',','),'description':f'Descrição do tamanho {number}'}
 product['staircase']={'enabled':True,'items':[variant(2),variant(12.5)]}
 product_doc=request('/content/products','PUT',product_doc)
 public_product=request('/public',auth=False)['products']['products'][0]
 assert public_product['staircase']['items'][1]['liters']=='12.5'
 product_doc['data']['products'][0]['seoTitle']='Vaso de cerâmica para sua loja'
 product_doc['data']['products'][0]['seoDescription']='Compare tamanhos e medidas do vaso artesanal.'
 product_doc['data']['products'][0]['staircase']['items'][0]['liters']=''
 product_doc=request('/content/products','PUT',product_doc)
 verified=request('/public',auth=False)['products']['products'][0]
 assert verified['seoTitle']=='Vaso de cerâmica para sua loja' and verified['seoDescription']=='Compare tamanhos e medidas do vaso artesanal.'
 assert verified['staircase']['enabled'] and verified['staircase']['items'][0]['liters']==''
 invalid=copy.deepcopy(product_doc);invalid['data']['products'][0]['staircase']['items'].pop()
 request('/content/products','PUT',invalid,expected=422)
 invalid=copy.deepcopy(product_doc);invalid['data']['products'][0]['staircase']['items']=[variant(i+1) for i in range(31)]
 request('/content/products','PUT',invalid,expected=422)
 product_doc['data']['products'][0]['staircase']['items']=[variant(i+1) for i in range(30)]
 product_doc=request('/content/products','PUT',product_doc)
 assert len(request('/public',auth=False)['products']['products'][0]['staircase']['items'])==30
 product_doc['data']['products'][0]['staircase']['items'].reverse();first=product_doc['data']['products'][0]['staircase']['items'][0]['id']
 product_doc=request('/content/products','PUT',product_doc)
 assert request('/public',auth=False)['products']['products'][0]['staircase']['items'][0]['id']==first
 invalid=copy.deepcopy(product_doc);invalid['data']['products'][0]['staircase']['items'][0]['liters']='-2'
 request('/content/products','PUT',invalid,expected=422)
 product_doc['data']['products'][0]['staircase']['enabled']=False
 product_doc=request('/content/products','PUT',product_doc)
 assert len(product_doc['data']['products'][0]['staircase']['items'])==30
 assert request('/public',auth=False)['products']['products'][0]['staircase']['items']==[]
 print('✓ Escadinha com 2 e 30 variações, decimais, reordenação, limites e ocultação sem apagar os dados.')

 p=request('/content/products');p['data']['products'][0]['active']=False;request('/content/products','PUT',p)
 assert not request('/public',auth=False)['products']['products']

 p=request('/content/products');p['data']['categories'][0]['active']=False;request('/content/products','PUT',p)
 assert not any(c['slug']in ['filtros','tradicional','acrilico','premium-elegance'] for c in request('/public',auth=False)['products']['categories'])
 print('✓ Ordem dos blocos, seis posições fixas, hierarquia, produtos e publicação das categorias.')
 b=request('/content/blog');b['data']['posts']=[{'id':secrets.token_hex(12),'title':title,'slug':slug,'summary':'Resumo','body':'Texto de teste','image':'','status':status,'publishAt':date,'featured':False,'relatedIds':[]} for title,slug,status,date in [('Rascunho','rascunho','draft',''),('Publicado','publicado','published',''),('Futuro','futuro','scheduled','2099-01-01T12:00:00Z'),('Agendado vencido','agendado','scheduled','2020-01-01T12:00:00Z')]]
 request('/content/blog','PUT',b)
 assert {p['slug'] for p in request('/public',auth=False)['blog']['posts']}=={'publicado','agendado'}
 print('✓ Rascunhos e agendamentos futuros não aparecem na API pública.')
 # Ciclo completo do Blog: o mesmo contrato usado pelo painel e pelos slugs públicos.
 b=request('/content/blog')
 posts=b['data']['posts']
 draft=posts[0]
 draft['status']='published'
 draft['relatedIds']=[posts[1]['id']]
 b=request('/content/blog','PUT',b)
 assert [p['slug'] for p in request('/public',auth=False)['blog']['posts']]==['rascunho','publicado','agendado']
 # Destaque não altera a posição persistida pelas setas.
 b['data']['posts'][1]['featured']=True
 b['data']['posts'][0],b['data']['posts'][3]=b['data']['posts'][3],b['data']['posts'][0]
 b=request('/content/blog','PUT',b)
 assert [p['slug'] for p in request('/public',auth=False)['blog']['posts']]==['agendado','publicado','rascunho']
 article=b['data']['posts'][1];article['title']='Artigo editado';article['summary']='Resumo atualizado';article['body']='Texto atualizado';article['slug']='artigo-editado'
 b=request('/content/blog','PUT',b)
 public=request('/public',auth=False)['blog']['posts']
 assert public[1]['title']=='Artigo editado' and public[1]['body']=='Texto atualizado'
 def web(path,expected=200):
  global checks
  try:r=guest.open(f'http://127.0.0.1:{apiport}'+path,timeout=20)
  except urllib.error.HTTPError as e:r=e
  html=r.read().decode();assert r.status==expected,(path,r.status);checks+=1
  assert r.headers.get('Cache-Control')=='no-store'
  return html
 assert '<title>Artigo editado' in web('/blog/artigo-editado')
 web('/blog/publicado',404)
 article=next(p for p in b['data']['posts'] if p['slug']=='artigo-editado')
 article['status']='draft'
 b=request('/content/blog','PUT',b)
 assert 'artigo-editado' not in [p['slug'] for p in request('/public',auth=False)['blog']['posts']]
 web('/blog/artigo-editado',404)
 assert all(article['id'] not in p['relatedIds'] for p in request('/public',auth=False)['blog']['posts'])
 # Excluir apenas arquiva: texto e ID continuam no banco.
 removed=b['data']['posts'].pop(1)
 for post in b['data']['posts']:post['relatedIds']=[id for id in post['relatedIds'] if id!=removed['id']]
 b=request('/content/blog','PUT',b)
 assert pg("SELECT body FROM articles WHERE id='"+removed['id']+"' AND archived_at IS NOT NULL")=='Texto atualizado'
 assert removed['id'] not in [p['id'] for p in request('/public',auth=False)['blog']['posts']]
 # Mais registros do que uma página usual: nenhum corte em 6, 10, 12 ou 50 artigos.
 b['data']['posts'] += [{'id':secrets.token_hex(12),'title':f'Artigo {i}','slug':f'artigo-{i}','summary':'Resumo','body':'Texto','image':'','status':'published','publishAt':'','featured':i%2==0,'relatedIds':[]} for i in range(75)]
 b=request('/content/blog','PUT',b)
 expected=[p['id'] for p in b['data']['posts'] if p['status']=='published' or p['status']=='scheduled' and p['publishAt']<'2021']
 assert [p['id'] for p in request('/public',auth=False)['blog']['posts']]==expected
 # Uma programação incompleta, inclusive se vinda de dado antigo, não publica.
 pg("UPDATE articles SET publish_at=NULL WHERE slug='futuro'")
 assert 'futuro' not in [p['slug'] for p in request('/public',auth=False)['blog']['posts']]
 print('✓ Blog: publicação, edição, ordem manual, slugs/404, despublicação, exclusão preservada e 75 novos registros sem corte.')

 # Todos os uploads de imagem passam pela mesma conversão; fixtures sem dependências externas.
 def fixture(kind='png',width=800,height=600):
  return subprocess.check_output(['php','-r',"$im=imagecreatetruecolor((int)$argv[2],(int)$argv[3]);imagealphablending($im,false);imagesavealpha($im,true);imagefill($im,0,0,imagecolorallocatealpha($im,0,0,0,127));for($y=40;$y<(int)$argv[3]-40;$y++){for($x=40;$x<(int)$argv[2]-40;$x++)imagesetpixel($im,$x,$y,imagecolorallocate($im,($x*7+$y*3)%256,($x*3+$y*11)%256,($x*13+$y*7)%256));}$fn='image'.$argv[1];$fn($im);",kind,str(width),str(height)])
 png=fixture()
 image=upload('nome antigo com acentos.png',png,'image/png');assert image['mime']=='image/webp' and image['width']==800 and image['height']==600
 assert image['filename'].startswith('sao-pedro-ceramica-') and image['filename'].endswith('.webp') and image['size']<len(png)
 webp=request('/media/'+image['id'],auth=False);assert webp[:4]==b'RIFF' and webp[8:12]==b'WEBP'
 with guest.open(f"http://127.0.0.1:{apiport}"+image['url']) as response:assert response.read()==webp and response.headers['Content-Type']=='image/webp'
 result=Path(private.name)/'uploads'/image['filename']
 alpha=subprocess.check_output(['php','-r',"$im=imagecreatefromwebp($argv[1]);echo imagecolorsforindex($im,imagecolorat($im,0,0))['alpha'];",str(result)],text=True)
 assert alpha=='127' # transparência não vira fundo preto/branco
 jpeg=fixture('jpeg',2600,200)
 rotated=upload('grande.jpg',jpeg,'image/jpeg');assert rotated['width']==2400 and rotated['height']==185
 jpeg=fixture('jpeg',80,120)
 exif=b'Exif\x00\x00II'+struct.pack('<HIH',42,8,1)+struct.pack('<HHI',0x112,3,1)+struct.pack('<H',6)+b'\x00\x00'+struct.pack('<I',0)
 oriented=upload('celular.jpg',jpeg[:2]+b'\xff\xe1'+struct.pack('>H',len(exif)+2)+exif+jpeg[2:],'image/jpeg');assert oriented['width']==120 and oriented['height']==80
 for fmt,mime in [('gif','image/gif'),('bmp','image/bmp'),('webp','image/webp')]:assert upload('teste.'+fmt,fixture(fmt,120,120),mime)['mime']=='image/webp'
 media_rows=request('/media');assert any(row.get('url')==image['url'] for row in media_rows)
 upload('invalido.svg',b'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>','image/svg+xml',400)
 upload('invalido.png',b'arquivo invalido','image/png',400)
 revision=request('/public/revision',auth=False)['revision']
 visible_category=request('/public',auth=False)['products']['categories'][0]['id']
 products=request('/content/products');category=next(c for c in products['data']['categories'] if c['id']==visible_category);category['images']=[image['url']]
 products=request('/content/products','PUT',products)
 assert next(c for c in request('/public',auth=False)['products']['categories'] if c['id']==visible_category)['images']==[image['url']]
 assert request('/public/revision',auth=False)['revision']!=revision
 pdf=b'%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n'
 media=upload('catalogo-teste.pdf',pdf,'application/pdf');request('/media/'+media['id'],auth=False,expected=401)
 c=request('/content/catalog');c['data']['pdf']=media['url'];request('/content/catalog','PUT',c)
 assert 'pdf'not in request('/public',auth=False)['catalog']
 print('✓ Uploads reais, bloqueio de SVG e PDF protegido pelo fluxo do catálogo.')

 # Configurações em seções: migração, validação, concorrência e projeção pública.
 sections=['brand','contact','addresses','social','links','certifications','seo']
 for section in sections:
  saved=request('/settings/'+section)
  result=request('/settings/'+section,'PUT',{'data':saved['data'],'revision':saved['revision']})
  assert result['revision']==saved['revision']+1 and result['publication']['state']=='published'
  request('/settings/'+section,'PUT',{'data':saved['data'],'revision':saved['revision']},expected=409)
 brand=request('/settings/brand');bad=copy.deepcopy(brand);bad['data']['cnpj']='11111111111111'
 assert 'cnpj' in request('/settings/brand','PUT',{'data':bad['data'],'revision':bad['revision']},expected=422)['errors']
 brand['data']['cnpj']='11.222.333/0001-81';brand['data']['slogan']='Tradição em teste'
 brand=request('/settings/brand','PUT',{'data':brand['data'],'revision':brand['revision']});assert brand['data']['cnpj']=='11222333000181'
 brand['data']['logoColor']=image['url'];brand=request('/settings/brand','PUT',{'data':brand['data'],'revision':brand['revision']});assert brand['data']['logoColor']==image['url']
 brand['data']['logoColor']='';request('/settings/brand','PUT',{'data':brand['data'],'revision':brand['revision']});assert request('/media/'+image['id'],auth=False)==webp
 address=request('/settings/addresses');address['data']['locations'].append({'id':secrets.token_hex(12),'name':'Unidade de teste','streetAddress':'Rua de Teste, 10','city':'Jaboticabal','state':'SP','postalCode':'14870000','phone':'16999999999','mapsLink':'https://maps.app.goo.gl/teste','mapsEmbedUrl':'<iframe src="https://www.google.com/maps/embed?pb=teste"></iframe><script>ignorar()</script>','legacyAddressText':''})
 address=request('/settings/addresses','PUT',{'data':address['data'],'revision':address['revision']});assert address['data']['locations'][-1]['mapsEmbedUrl']=='https://www.google.com/maps/embed?pb=teste'
 address['data']['locations'].reverse();request('/settings/addresses','PUT',{'data':address['data'],'revision':address['revision']});assert request('/public',auth=False)['settings']['company']['addresses']['locations'][0]['name']=='Unidade de teste'
 bad=copy.deepcopy(request('/settings/addresses'));bad['data']['locations'][0]['mapsEmbedUrl']='https://example.com/embed'
 request('/settings/addresses','PUT',{'data':bad['data'],'revision':bad['revision']},expected=422)
 seo=request('/settings/seo');bad=copy.deepcopy(seo);bad['data']['canonicalOrigin']='http://localhost:5173'
 request('/settings/seo','PUT',{'data':bad['data'],'revision':bad['revision']},expected=422)
 seo['data'].update({'ga4Id':'G-TEST12345','gtmId':'GTM-TEST123','googleVerification':'token_google_teste','defaultDescription':'Descrição editável do teste'})
 request('/settings/seo','PUT',{'data':seo['data'],'revision':seo['revision']})
 private_contact=request('/settings/contact');private_contact['data']['recipients']=[{'id':secrets.token_hex(12),'email':'UM@example.test'},{'id':secrets.token_hex(12),'email':'um@example.test'},{'id':secrets.token_hex(12),'email':'dois@example.test'}]
 private_contact=request('/settings/contact','PUT',{'data':private_contact['data'],'revision':private_contact['revision']});assert [r['email'] for r in private_contact['data']['recipients']]==['um@example.test','dois@example.test']
 projection=request('/public',auth=False)['settings'];assert 'notificationEmail' not in projection and 'recipients' not in projection['company']['contact']
 assert projection['company']['brand']['slogan']=='Tradição em teste'

 alphabet=request('/settings/brand');alphabet['data']['cnpj']='12.ABC.345/01DE-35'
 alphabet=request('/settings/brand','PUT',{'data':alphabet['data'],'revision':alphabet['revision']});assert alphabet['data']['cnpj']=='12ABC34501DE35'
 assert 'Disallow: /' in request('/seo/robots',auth=False).decode()
 assert 'Páginas públicas' in request('/seo/llms',auth=False).decode()
 seo_doc=request('/settings/seo');seo_doc['data'].update({'aiAllowed':False,'defaultTitle':'Título "Teste" <seguro> · São Pedro Cerâmica'})
 request('/settings/seo','PUT',{'data':seo_doc['data'],'revision':seo_doc['revision']})
 request('/seo/llms',auth=False,expected=404)
 with guest.open(f'http://127.0.0.1:{apiport}/',timeout=10) as response:
  html=response.read().decode();assert 'noindex' in response.headers.get('X-Robots-Tag','')
 assert '<title>Título &quot;Teste&quot; &lt;seguro&gt; · São Pedro Cerâmica</title>' in html
 assert 'company-organization' in html and '11222333000181' not in html and '12ABC34501DE35' in html
 assert 'googletagmanager.com' not in html and 'token_google_teste' not in html
 seo_doc=request('/settings/seo');seo_doc['data']['aiAllowed']=True
 request('/settings/seo','PUT',{'data':seo_doc['data'],'revision':seo_doc['revision']})
 print('✓ Metadados no HTML, escape de texto, CNPJ alfanumérico e preferências de rastreamento, sem tags locais.')
 # O HTML inicial, os dados estruturados e o sitemap usam a mesma projeção pública.
 from html.parser import HTMLParser
 class ScriptReader(HTMLParser):
  def __init__(self):super().__init__();self.key=None;self.values={}
  def handle_starttag(self,tag,attrs):
   attrs=dict(attrs)
   if tag=='script' and attrs.get('id'):self.key=attrs['id']
  def handle_data(self,text):
   if self.key:self.values[self.key]=self.values.get(self.key,'')+text
  def handle_endtag(self,tag):
   if tag=='script':self.key=None
 with guest.open(f'http://127.0.0.1:{apiport}/blog') as response:html=response.read().decode()
 parser=ScriptReader();parser.feed(html)
 snapshot=json.loads(parser.values['site-public-data']);published=request('/public',auth=False)['blog']['posts']
 assert [p['id'] for p in snapshot['blog']['posts']]==[p['id'] for p in published]
 assert 'recipients' not in snapshot['settings']['company']['contact'] and 'notificationEmail' not in snapshot['settings']
 graph=json.loads(parser.values['site-structured-data'])['@graph'];collection=next(item for item in graph if item['@type']=='CollectionPage')
 assert [item['url'].split('/')[-1] for item in collection['mainEntity']['itemListElement']]==[p['slug'] for p in published]
 sitemap=request('/seo/sitemap',auth=False);locations=[n.text for n in ET.fromstring(sitemap).findall('{*}url/{*}loc')]
 assert len(locations)==len(set(locations)) and not any('/admin' in url for url in locations)
 for post in request('/content/blog')['data']['posts']:
  if post['status']=='draft':assert not any(url.endswith('/blog/'+post['slug']) for url in locations)
 with guest.open(f'http://127.0.0.1:{apiport}/sitemap.xml') as response:assert response.read()==sitemap
 first=published[0]
 with guest.open(f"http://127.0.0.1:{apiport}/blog/{first['slug']}") as response:article_html=response.read().decode()
 parser=ScriptReader();parser.feed(article_html);article=next(item for item in json.loads(parser.values['site-structured-data'])['@graph'] if item['@type']=='BlogPosting')
 assert article['headline']==first['title'] and article['articleBody']==first['body'] and 'dateModified' in article
 print('✓ HTML público, dados estruturados e sitemap sem rascunhos, dados privados ou limites artificiais.')


 before=request('/settings/brand')['revision']
 subprocess.run(['php','scripts/migrate.php'],cwd=ROOT,env=testenv,check=True,capture_output=True)
 assert request('/settings/brand')['revision']==before
 assert 'image' not in request('/content/catalog')['data']
 print('✓ Sete seções persistidas, conflitos preservados, CNPJ, mídia, endereços, mapas, SEO e destinatários protegidos.')

 payload={'kind':'contact','name':'Contato de teste','email':'repetido@example.test','phone':'(16) 99999-9999','company':'Empresa de teste','message':'Mensagem de teste','productInterest':'Filtro de teste — Modelo 12,5 L','page':'/produtos','pageUrl':'http://localhost/produtos?utm_source=teste','pageTitle':'Produtos'}
 result=request('/contact','POST',payload,auth=False,expected=201);assert result['mailStatus']=='accepted'
 result=request('/contact','POST',payload,auth=False,expected=201);assert result['mailStatus']=='accepted'
 assert int(pg("SELECT count(*) FROM contacts WHERE email='repetido@example.test'"))==2
 assert sent[0][0]['reply_to']=='repetido@example.test'
 assert 'formularios@saopedroceramica.com.br'in sent[0][0]['from']
 contacts=request('/contacts');assert len(contacts)==2
 contactid=contacts[0]['id'];request('/contacts/'+contactid,'PATCH',{'status':'Contato realizado','note':'Atendimento feito no teste.'})
 detail=request('/contacts/'+contactid);assert detail['contact']['contacted_at']and len(detail['notes'])==1
 assert detail['events'][0]['page_url'].endswith('?utm_source=teste')
 assert '\n\nProduto de interesse: Filtro de teste' in detail['events'][0]['message']
 csv=request('/contacts/export');assert 'repetido@example.test'in csv.decode('utf-8-sig')
 print('✓ Dois envios com o mesmo e-mail ficam separados, com origem e acompanhamento.')
 payload['kind']='catalog';payload['page']='/catalogo';payload['message']='';payload['company']=''
 request('/contact','POST',payload,auth=False,expected=201)
 last=next(body for body,key in reversed(sent) if body['subject'].startswith('Seu catálogo'));link=last['text'].split('\n')[3];parsed=urllib.parse.urlparse(link);query=urllib.parse.parse_qs(parsed.query);token=query['token'][0]
 assert request('/catalog/download&token='+token,auth=False)==pdf
 assert request('/dashboard')['counts']['downloads']==1
 print('✓ Catálogo enviado por e-mail simulado; link entrega o PDF e conta o download.')
 payload['kind']='contact';payload['company']='simular-falha';payload['message']='Teste de indisponibilidade'
 failed=request('/contact','POST',payload,auth=False,expected=201);assert failed['mailStatus']=='failed'
 events=pg("SELECT count(*) FROM events WHERE mail_status='failed'");assert events=='1'
 print('✓ Falha do serviço de e-mail preserva o lead e a pendência para o comercial.')

 # O catálogo tem entrega ao visitante e notificações separadas, com destinos fixados na fila.
 pg('DELETE FROM rate_limits')
 no_receivers=request('/settings/contact');no_receivers['data']['recipients']=[]
 request('/settings/contact','PUT',{'data':no_receivers['data'],'revision':no_receivers['revision']})
 count=len(sent);payload['kind']='contact';payload['company']='Sem destinatário';payload['message']='Contato preservado sem notificação'
 result=request('/contact','POST',payload,auth=False,expected=201);assert result['mailStatus']=='pending' and len(sent)==count
 payload['kind']='catalog';payload['company']='';payload['message']=''
 result=request('/contact','POST',payload,auth=False,expected=201);assert result['mailStatus']=='accepted' and len(sent)==count+1 and sent[-1][0]['to']==[payload['email']]
 failed_event=pg("SELECT id FROM events WHERE mail_status='failed' LIMIT 1")
 original_targets={r['recipient'] for r in request('/contacts/'+pg("SELECT contact_id FROM events WHERE id='"+failed_event+"'"))['events'][0]['messages']}
 replacement=request('/settings/contact');replacement['data']['recipients']=[{'id':secrets.token_hex(12),'email':'novo@example.test'}]
 request('/settings/contact','PUT',{'data':replacement['data'],'revision':replacement['revision']})
 count=len(sent);request('/events/'+failed_event+'/retry','POST',{})
 assert {body['to'][0] for body,key in sent[count:]}==original_targets
 assert not any('novo@example.test' in body['to'] for body,key in sent[count:])
 print('✓ Catálogo separado das notificações; contato sem destinatário preservado; reenvio mantém os destinos originais.')

 # Editor não pode administrar usuários; senha inicial é obrigatoriamente trocada.
 def other_client(email_value,password_value):
  cookie=http.cookiejar.CookieJar();opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cookie))
  def call(route,method='GET',body=None,expected=200):
   headers={'Content-Type':'application/json'}
   if call.csrf:headers['X-CSRF-Token']=call.csrf
   req=urllib.request.Request(f'http://127.0.0.1:{apiport}/api/index.php?route={route}',method=method,data=json.dumps(body).encode() if body is not None else None,headers=headers)
   try:response=opener.open(req,timeout=15)
   except urllib.error.HTTPError as error:response=error
   data=json.loads(response.read());assert response.status==expected,(route,response.status,data)
   if 'csrf' in data:call.csrf=data['csrf']
   return data
  call.csrf='';call('/session');call('/auth/login','POST',{'email':email_value,'password':password_value});return call
 admin_id=logged['user']['id'];editor_pass=secrets.token_urlsafe(18);editor_email='editor@example.test'
 request('/users','POST',{'name':'Editor de teste','email':editor_email,'password':editor_pass,'confirmation':editor_pass,'role':'EDITOR'},expected=201)
 editor_id=next(r['id'] for r in request('/users') if r['email']==editor_email)
 editor=other_client(editor_email,editor_pass)
 editor('/settings/brand',expected=403)
 new_editor_pass=secrets.token_urlsafe(18)
 editor('/auth/password','POST',{'currentPassword':editor_pass,'password':new_editor_pass,'confirmation':'diferente'},expected=422)
 editor('/auth/password','POST',{'currentPassword':editor_pass,'password':new_editor_pass,'confirmation':new_editor_pass})
 ed=editor('/settings/brand');ed['data']['slogan']='Editado por Editor';editor('/settings/brand','PUT',{'data':ed['data'],'revision':ed['revision']})
 editor('/users',expected=403)
 editor('/users','POST',{'name':'Não autorizado','email':'negado@example.test','password':password,'confirmation':password,'role':'ADMIN'},expected=403)
 editor('/users/'+admin_id,'PATCH',{'role':'EDITOR'},expected=403)
 editor('/users/'+admin_id+'/reset-password','POST',{'password':password,'confirmation':password},expected=403)
 request('/users/'+admin_id,'PATCH',{'active':False},expected=422)
 request('/users/'+admin_id,'PATCH',{'role':'EDITOR'},expected=422)
 request('/users/'+editor_id,'PATCH',{'active':False});editor('/settings/brand',expected=401)
 request('/users/'+editor_id,'PATCH',{'active':True})
 editor=other_client(editor_email,new_editor_pass)
 reset_pass=secrets.token_urlsafe(18);request('/users/'+editor_id+'/reset-password','POST',{'password':reset_pass,'confirmation':reset_pass});editor('/settings/brand',expected=401)
 editor=other_client(editor_email,reset_pass);assert editor('/session')['user']['mustChangePassword']
 assert int(pg("SELECT count(*) FROM users WHERE role='ADMIN' AND active=true"))>=1
 print('✓ Editor restrito, troca obrigatória de senha, confirmação, revogação de sessões e proteção do Administrador.')


 # Dois administradores tentam rebaixar um ao outro ao mesmo tempo.
 from concurrent.futures import ThreadPoolExecutor
 extra_pass=secrets.token_urlsafe(18)
 request('/users','POST',{'name':'Administrador concorrente','email':'outro-admin@example.test','password':extra_pass,'confirmation':extra_pass,'role':'ADMIN'},expected=201)
 extra_id=next(row['id'] for row in request('/users') if row['email']=='outro-admin@example.test')
 runner="define('CMS_RENDER',true); require $argv[1]; $v=json_decode(stream_get_contents(STDIN),true); teamUpdate($v['target'],['role'=>'EDITOR'],$v['actor']);"
 def demote(pair):
  actor_id,target_id=pair
  result=subprocess.run(['php','-r',runner,str(ROOT/'public/api/index.php')],env=testenv,input=json.dumps({'actor':{'id':actor_id,'role':'ADMIN'},'target':target_id}),text=True,capture_output=True,check=True)
  return json.loads(result.stdout)
 with ThreadPoolExecutor(max_workers=2) as pool:results=list(pool.map(demote,[(admin_id,extra_id),(extra_id,admin_id)]))
 assert sum(bool(result.get('ok')) for result in results)==1
 assert int(pg("SELECT count(*) FROM users WHERE role='ADMIN' AND active=true"))==1
 pg("UPDATE users SET role='ADMIN' WHERE id='"+admin_id+"'")
 logged=request('/auth/login','POST',{'email':email,'password':password});csrf=logged['csrf']
 print('✓ Operações simultâneas não removem o último Administrador ativo.')

 request('/auth/logout','POST',{})
 request('/contacts',expected=401)
 print(f'Concluído: {checks} respostas verificadas; nenhum e-mail externo enviado.')
finally:
 import sys
 if sys.exc_info()[0]:
  log.flush(); print((Path(private.name)/'php-test.log').read_text()[-2500:])
 process.terminate();process.wait(timeout=10);stub.shutdown();log.close()
 subprocess.run(['dropdb',*pgargs,dbname],env=pgenv,check=True,capture_output=True)
 private.cleanup()
