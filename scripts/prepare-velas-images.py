"""Prepara as cinco artes fornecidas para a categoria e suas quatro velas."""
import hashlib
import json
import unicodedata
from pathlib import Path
from PIL import Image

root = Path(__file__).resolve().parent.parent
source = Path('/Volumes/SSD-MacRenato/Projetos Daksa/Cerâmica São Pedro/produtos')
folder = root / 'outputs/velas-20261207'
assets = folder / 'imagens'
assets.mkdir(parents=True, exist_ok=True)
files = {unicodedata.normalize('NFC', p.name): p for p in source.iterdir() if p.is_file()}
rows = [
    ('category', 'velas-e-acessorios', 'Conjunto oara Categoria - Cartuchos de filtro cerâmico em camadas.png', 'Velas e Acessórios São Pedro', 'Conjunto ilustrativo de velas cerâmicas em corte, com diferentes composições internas'),
    ('product', 'vela-tradicional', 'Filtro de Cerâmica Microporosa.png', 'Vela Tradicional São Pedro', 'Ilustração em corte da Vela Tradicional, com detalhe da cerâmica microporosa'),
    ('product', 'vela-carvao-ativado', 'Filtro Cerâmico em Detalhes.png', 'Vela com Carvão Ativado São Pedro', 'Ilustração em corte da vela com carvão ativado, com detalhes da cerâmica e do carvão'),
    ('product', 'vela-tripla-acao', 'Filtro Tripla Ação em Corte.png', 'Vela Tripla Ação São Pedro', 'Ilustração em corte da Vela Tripla Ação, com detalhes de sua composição'),
    ('product', 'vela-magnesio', 'Infográfico do Filtro Cerâmico Purificador.png', 'Vela Tripla Ação com Magnésio São Pedro', 'Ilustração em corte da Vela Tripla Ação com Magnésio, com detalhes de suas camadas'),
]
manifest = []
for kind, key, original, title, alt in rows:
    path = files[original]
    image = Image.open(path).convert('RGB')
    temp = assets / (key + '.webp')
    image.save(temp, 'WEBP', quality=94, method=6)
    digest = hashlib.sha256(temp.read_bytes()).hexdigest()[:24]
    filename = f'sao-pedro-ceramica-{key}-{digest}.webp'
    dest = assets / filename
    temp.replace(dest)
    manifest.append(dict(kind=kind, key=key, original=str(path), filename=filename,
                         file=str(dest), image='/imagens/' + filename,
                         size=dest.stat().st_size, width=image.width, height=image.height,
                         title=title, alt=alt))
(folder / 'manifesto.json').write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + '\n')
print('Preparadas cinco imagens, sem cortes ou alteração de proporção.')
