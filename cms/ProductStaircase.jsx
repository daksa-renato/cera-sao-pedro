import React,{useEffect,useId,useRef,useState} from 'react';
import './product-staircase.css';
export function litersLabel(value){const number=Number(String(value||'').replace(',','.'));return number>0?new Intl.NumberFormat('pt-BR',{maximumFractionDigits:2}).format(number)+' L':'';}

export function variantFacts(product,item){
 const number=item.subtitle?.match(/Nº\s*(\d+)/i)?.[1];
 const row=text=>String(text||'').split('\n').find(line=>number!==undefined&&new RegExp('Nº\\s*'+number+'\\s*:','i').test(line))||'';
 const text=[row(product.dimensions),item.description].filter(Boolean).join(' ');
 const facts=[];for(const [key,label] of [['altura','Altura'],['boca','Boca'],['fundo','Fundo'],['pé','Pé']]){const match=text.match(new RegExp(key+'\\s*:?\\s*(\\d+(?:[.,]\\d+)?)\\s*cm','i'));if(match)facts.push([label,match[1]+' cm']);}
 // Alguns catálogos usam a ordem altura · boca · fundo sem repetir os rótulos.
 if(!facts.length&&/Altura.*boca.*fundo/i.test(product.dimensions||'')){const values=row(product.dimensions).split(':')[1]?.match(/\d+(?:[.,]\d+)?/g);if(values?.length===3)values.forEach((value,i)=>facts.push([['Altura','Boca','Fundo'][i],value+' cm']));}
 if(item.liters)facts.push([/galão/i.test(product.name)?'Para galão de':'Capacidade',litersLabel(item.liters)]);
 return facts;
}
function WholesaleInquiry({product}){
 return <div className="product-wholesale-inquiry"><div><strong>Pedidos em volume para sua empresa.</strong><p>Atendimento exclusivo a empresas com CNPJ. Planeje o mix para revenda e distribuição, pedidos em lotes e cargas fechadas com nossa equipe comercial.</p></div><a href="#comercial" className="button" onClick={()=>window.dispatchEvent(new CustomEvent('product-interest',{detail:product.name}))}>Quero vender essa Linha <span aria-hidden="true">↗</span></a></div>;
}

function ProductVariantCards({product,imageMetadata}){
 const id=useId();const items=product.staircase.items;
 return <section className="section product-variant-comparison" aria-labelledby={`${id}-title`}><header><div><span className="eyebrow">OPÇÕES PARA REVENDA</span><h2 id={`${id}-title`}>Tamanhos para compor seu mix.</h2></div><p>Compare fotos, medidas e configurações para planejar o mix da sua empresa.</p></header><div className="pvc-grid">{items.map(item=>{const facts=variantFacts(product,item);const imported=/Modelo \d+ desta família\./.test(item.description||'');const notes=imported?'':item.description;return <article className="pvc-card" key={item.id}>{item.image&&<img src={item.image} alt={imageMetadata[item.image]?.alt||`${product.name} — ${item.subtitle}`} title={imageMetadata[item.image]?.title||`${product.name} — ${item.subtitle}`} width="900" height="600" loading="lazy" decoding="async"/>}<div className="pvc-copy"><h3>{item.subtitle}</h3>{facts.length>0&&<dl>{facts.map(([name,value])=><div key={name}><dt>{name}</dt><dd>{value}</dd></div>)}</dl>}{notes&&<p>{notes}</p>}</div></article>;})}</div><WholesaleInquiry product={product}/></section>;
}

function FilterModelStaircase({product,imageMetadata}){
 const id=useId();const items=product.staircase.items;
 return <section className="section filter-model-staircase" aria-labelledby={`${id}-title`}><header><span className="eyebrow">TODOS OS MODELOS DA LINHA</span><h2 id={`${id}-title`}>Do menor ao maior.</h2><p><span>Compare capacidades e configurações para montar seu mix de revenda.</span><span>No celular, deslize para ver todos os modelos.</span></p></header><div className="fms-track" role="region" aria-label={`Comparação de modelos de ${product.name}`} tabIndex={0} style={{'--model-count':items.length}}>{items.map(item=><article className="fms-model" key={item.id}><div className="fms-image">{item.image&&<img src={item.image} alt={imageMetadata[item.image]?.alt||`${product.name} — ${item.subtitle}`} title={imageMetadata[item.image]?.title||`${product.name} — ${item.subtitle}`} width="600" height="900" loading="lazy" decoding="async"/>}</div><h3>{item.subtitle}</h3>{item.subtitle!==litersLabel(item.liters)&&<strong className="fms-capacity">{litersLabel(item.liters)}</strong>}<p>{item.description}</p></article>)}</div><p className="fms-note">Imagem ilustrativa. {product.categoryId==='tradicional'?'A capacidade total corresponde à soma dos reservatórios superior e inferior. As alturas e larguras ajudam a comparar os tamanhos.':product.categoryId==='premium-elegance'?'Capacidades da linha Elegance: 4, 6, 10, 12, 16 e 20 litros. Consulte nossa equipe para medidas e configuração de cada modelo.':'Capacidades conforme a indicação do catálogo. Consulte nossa equipe para confirmar as medidas de cada modelo.'}</p><WholesaleInquiry product={product}/></section>;
}

export default function ProductStaircase({product,preview=false,imageMetadata={}}){
 const items=product.staircase?.items||[];const [selected,setSelected]=useState(items[0]?.id);const id=useId();const refs=useRef({});
 useEffect(()=>{if(!items.some(item=>item.id===selected))setSelected(items[0]?.id);},[items,selected]);
 if(!product.staircase?.enabled||items.length<2)return null;
 if(!preview&&['tradicional','acrilico','premium-elegance'].includes(product.categoryId))return <FilterModelStaircase product={product} imageMetadata={imageMetadata}/>;
 if(!preview)return <ProductVariantCards product={product} imageMetadata={imageMetadata}/>;
 const index=Math.max(0,items.findIndex(item=>item.id===selected)),current=items[index];
 function select(position,focus=false){const item=items[position];if(!item)return;setSelected(item.id);const reduced=window.matchMedia('(prefers-reduced-motion: reduce)').matches;refs.current[item.id]?.scrollIntoView({behavior:reduced?'instant':'smooth',block:'nearest',inline:'nearest'});if(focus)refs.current[item.id]?.focus({preventScroll:true});}
 function key(e){let next;if(e.key==='ArrowRight')next=(index+1)%items.length;else if(e.key==='ArrowLeft')next=(index-1+items.length)%items.length;else if(e.key==='Home')next=0;else if(e.key==='End')next=items.length-1;else return;e.preventDefault();select(next,true);}
 return <section className={'product-staircase '+(preview?'is-preview':'section')} aria-labelledby={`${id}-title`}><div className="ps-heading"><div>{!preview&&<span className="eyebrow">ENCONTRE O TAMANHO PARA O SEU MIX</span>}<h2 id={`${id}-title`}>{preview?'Prévia da escadinha':'Uma família. Diferentes tamanhos.'}</h2><p>Selecione uma variação para conhecer os detalhes.</p></div><label className="ps-quick-choice">Ver variação<select value={current.id} onChange={e=>select(items.findIndex(item=>item.id===e.target.value))}>{items.map((item,i)=><option key={item.id} value={item.id}>{item.subtitle||`Variação ${i+1}`}{item.liters?' — '+litersLabel(item.liters):''}</option>)}</select></label></div>
 <div className="ps-tabs" role="tablist" aria-label={`Tamanhos de ${product.name}`} onKeyDown={key}>{items.map((item,i)=><button type="button" role="tab" className="ps-option" key={item.id} ref={element=>{refs.current[item.id]=element;}} id={`${id}-tab-${i}`} aria-selected={i===index} aria-controls={`${id}-details`} tabIndex={i===index?0:-1} onClick={()=>select(i)}><span className="ps-picture">{item.image?<img src={item.image} alt={imageMetadata[item.image]?.alt||`${product.name} — ${item.subtitle}`} title={imageMetadata[item.image]?.title||`${product.name} — ${item.subtitle}`} width="900" height="600" loading="lazy" decoding="async"/>:<span className="ps-image-placeholder" aria-hidden="true">{String(i+1).padStart(2,'0')}</span>}</span><span className="ps-option-title">{item.subtitle||`Variação ${i+1}`}</span><span className="ps-option-liters">{litersLabel(item.liters)}</span></button>)}</div>
 <div className="ps-controls"><span>{String(index+1).padStart(2,'0')} / {String(items.length).padStart(2,'0')}</span><div><button type="button" aria-label="Variação anterior" disabled={index===0} onClick={()=>select(index-1)}>←</button><button type="button" aria-label="Próxima variação" disabled={index===items.length-1} onClick={()=>select(index+1)}>→</button></div></div>
 <div id={`${id}-details`} className="ps-details" role="tabpanel" aria-labelledby={`${id}-tab-${index}`} tabIndex={0}><div><span className="mono">{litersLabel(current.liters)}</span><h3>{current.subtitle||`Variação ${index+1}`}</h3>{current.description&&<p>{current.description}</p>}</div></div></section>;
}
