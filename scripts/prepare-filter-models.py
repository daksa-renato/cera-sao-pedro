"""Padroniza as imagens geradas, com base alinhada e escala de comparação."""
import json,hashlib
from pathlib import Path
from PIL import Image
root=Path(__file__).resolve().parent.parent
folder=root/'outputs/filtros-20261203';assets=folder/'imagens';assets.mkdir(exist_ok=True)
rows=json.loads((folder/'geradas.json').read_text());jobs=json.loads((folder/'modelos.json').read_text());bykey={r['key']:r for r in rows};manifest=[]
for j in jobs:
 source=Path(bykey[j['key']]['path']);im=Image.open(source).convert('RGBA');box=im.getchannel('A').point(lambda x:255 if x>20 else 0).getbbox()
 if not box:raise ValueError('Imagem sem produto: '+j['key'])
 im=im.crop(box)
 factor=j['h']/65 if j['line']=='tradicional' else [.80,.92,.92,1,1][j['position']-1]
 height=round(840*factor);width=round(height*im.width/im.height)
 if width>560:height=round(height*560/width);width=560
 im=im.resize((width,height),Image.Resampling.LANCZOS)
 canvas=Image.new('RGBA',(600,900));canvas.alpha_composite(im,((600-width)//2,870-height))
 temp=assets/(j['key']+'.webp');canvas.save(temp,'WEBP',quality=92,method=6)
 digest=hashlib.sha256(temp.read_bytes()).hexdigest()[:24];name='sao-pedro-ceramica-filtro-'+j['key']+'-'+digest+'.webp';dest=assets/name;temp.rename(dest)
 total=j['liters']*2 if j['line']=='tradicional' else j['liters'];lit=lambda n:str(n).replace('.0','').replace('.',',')
 line='Tradicional' if j['line']=='tradicional' else 'com Cabeça Acrílica e Base de Barro'
 alt=f"Filtro São Pedro {line} nº {j['n']} — "+(f"{lit(total)} litros de capacidade total" if j['line']=='tradicional' else f"{lit(total)} litros conforme catálogo")+f", {j['candles']} "+('vela' if j['candles']==1 else 'velas')
 manifest.append({**j,'source':str(source),'file':str(dest),'filename':name,'image':'/imagens/'+name,'size':dest.stat().st_size,'width':600,'height':900,'alt':alt,'title':f"Filtro São Pedro {line} nº {j['n']}",'total':total})
(folder/'manifesto.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print(f'{len(manifest)} imagens preparadas com transparência e base comum.')
