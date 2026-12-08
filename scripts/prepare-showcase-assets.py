"""Separa a prancha fornecida e alinha os pares sem gerar novas ilustrações."""
from pathlib import Path
from PIL import Image
import json, sys

root=Path(__file__).resolve().parent.parent
source=Path(sys.argv[1]) if len(sys.argv)>1 else Path('/Volumes/SSD-MacRenato/Projetos Daksa/Cerâmica São Pedro/produtos')
output=root/'public/brand/vitrine'
output.mkdir(parents=True,exist_ok=True)
board='Ilustração técnica de filtros e peças cerâmicas-2.png'
pairs=[
 ('talhas-e-moringas','moringa','Jarra de barro com tampa e pires-6.png',board,(70,0,450,560)),
 ('vasos-e-decoracao','vaso','Vaso de terracota com furos de drenagem-5.png',board,(520,40,980,455)),
 ('pet','pet','Vaso de terracota texturizado em fundo transparente-4.png',board,(60,580,505,980)),
 ('suportes','suporte','Filtro de barro terracota brasileiro-3.png','Esboço técnico de filtro de barro cerâmico-5.png',None),
 ('velas-e-acessorios','vela','Cartucho Filtrante de Cerâmica Porosa-1.png','Ilustração técnica de cartucho filtrante detalhado-1.png',None),
 ('reposicao','torneira','Torneira de barro terracota Stéfani-2.png',board,(90,990,550,1510)),
]

def foreground(image):
 box=image.getchannel('A').point(lambda a:255 if a>=16 else 0).getbbox()
 if not box:raise ValueError('Imagem sem contorno visível')
 return image.crop(box)

mapping={};report=[]
for card,key,render_name,sketch_name,sketch_area in pairs:
 render=foreground(Image.open(source/render_name).convert('RGBA'))
 sketch=Image.open(source/sketch_name).convert('RGBA')
 if sketch_area:sketch=sketch.crop(sketch_area)
 sketch=foreground(sketch)
 scale=min(840/render.width,900/render.height)
 size=(round(render.width*scale),round(render.height*scale))
 position=((1024-size[0])//2,960-size[1])
 paths={}
 for kind,image in [('sketch',sketch),('render',render)]:
  canvas=Image.new('RGBA',(1024,1024),(0,0,0,0))
  image=image.resize(size,Image.Resampling.LANCZOS)
  canvas.alpha_composite(image,position)
  filename=f'{key}-{kind}.webp'
  canvas.save(output/filename,'WEBP',quality=86,method=6,exact=True)
  paths[kind]='/brand/vitrine/'+filename
 mapping[card]=paths
 report.append({'id':card,'canvas':[1024,1024],'objectBox':[position[0],position[1],*size],'sources':{'render':render_name,'sketch':sketch_name,'sketchArea':sketch_area},**paths})
(root/'content/vitrine-imagens.json').write_text(json.dumps(mapping,ensure_ascii=False,indent=2)+'\n')
(root/'content/vitrine-alinhamento.json').write_text(json.dumps(report,ensure_ascii=False,indent=2)+'\n')
for path in [root/'public/api/seed.json',root/'content/catalogo-dados.json']:
 data=json.loads(path.read_text())
 for card in data['home']['others']['cards']:
  if card['id'] in mapping:card.update(mapping[card['id']])
 path.write_text(json.dumps(data,ensure_ascii=False,indent=2)+'\n')
print('Seis pares alinhados; arquivos WebP com transparência.')
print('Tamanho total:',sum(f.stat().st_size for f in output.glob('*.webp')),'bytes')
