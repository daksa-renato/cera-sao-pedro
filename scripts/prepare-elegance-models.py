"""Padroniza a apresentação das seis ilustrações Elegance para comparação visual."""
import json,hashlib
from pathlib import Path
from PIL import Image,ImageDraw
root=Path(__file__).resolve().parent.parent
folder=root/'outputs/elegance-20261204';assets=folder/'imagens';assets.mkdir(exist_ok=True)
rows=json.loads((folder/'geradas.json').read_text());rows.sort(key=lambda r:r['liters']);manifest=[]
for r in rows:
 im=Image.open(r['path']).convert('RGBA');box=im.getchannel('A').point(lambda x:255 if x>20 else 0).getbbox()
 if box is None:raise ValueError('Imagem vazia: '+r['key'])
 im=im.crop(box)
 height=round(840*(r['liters']/20)**(1/3));width=round(height*im.width/im.height)
 if width>560:height=round(height*560/width);width=560
 im=im.resize((width,height),Image.Resampling.LANCZOS)
 canvas=Image.new('RGBA',(600,900));canvas.alpha_composite(im,((600-width)//2,870-height))
 temp=assets/(r['key']+'.webp');canvas.save(temp,'WEBP',quality=92,method=6)
 digest=hashlib.sha256(temp.read_bytes()).hexdigest()[:24];name='sao-pedro-ceramica-filtro-'+r['key']+'-'+digest+'.webp';dest=assets/name;temp.rename(dest)
 manifest.append({**r,'file':str(dest),'filename':name,'image':'/imagens/'+name,'size':dest.stat().st_size,'width':600,'height':900,'alt':f"Filtro São Pedro Premium Elegance de {r['liters']} litros, cerâmica com torneira metálica e acabamento Elegance",'title':f"Filtro São Pedro Elegance {r['liters']} L"})
(folder/'manifesto.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
sheet=Image.new('RGB',(1500,520),'#f3eee5');draw=ImageDraw.Draw(sheet)
for i,r in enumerate(manifest):
 im=Image.open(r['file']);im.thumbnail((245,430));sheet.paste(im,(i*250+(250-im.width)//2,10),im);draw.text((i*250+90,460),str(r['liters'])+' L',fill='#3d3027')
sheet.save(folder/'conferencia.jpg');print('Preparadas seis imagens Elegance.')
