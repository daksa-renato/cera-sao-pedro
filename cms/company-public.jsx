import React,{useEffect,useState} from 'react';
import './company-public.css';
export const socialNames=[['linkedin','LinkedIn'],['instagram','Instagram'],['youtube','YouTube'],['facebook','Facebook'],['x','X'],['tiktok','TikTok']];
export function publicPhone(number=''){const m=number.match(/^55(\d{2})(\d{4,5})(\d{4})$/);return m?`(${m[1]}) ${m[2]}-${m[3]}`:number?'+'+number:'';}
export function publicWhatsapp(contact){return contact?.whatsappEnabled&&contact.whatsappNumber?`https://wa.me/${contact.whatsappNumber}${contact.whatsappMessage?'?text='+encodeURIComponent(contact.whatsappMessage):''}`:'';}
export function locationAddress(item){return !item.streetAddress&&item.legacyAddressText?item.legacyAddressText:[item.streetAddress,[item.city,item.state].filter(Boolean).join(', '),item.postalCode].filter(Boolean).join(' · ');}
export function PublicSocials({profiles,className=''}){const entries=socialNames.filter(([key])=>profiles?.[key]);return entries.length?<nav className={className} aria-label="Redes sociais">{entries.map(([key,label])=><a key={key} href={profiles[key]} target="_blank" rel="noopener noreferrer">{label} ↗</a>)}</nav>:null;}
export function PublicCertifications({items,compact=false}){return items?.length?<section className={'company-certifications '+(compact?'is-compact':'')} aria-label="Certificações e registros"><h2>{compact?'Certificações e registros':'Qualidade e responsabilidade.'}</h2><div>{items.map(item=><article key={item.id}>{item.image&&<img src={item.image} alt={item.name} loading="lazy"/>}<div><h3>{item.name}</h3>{item.description&&<p>{item.description}</p>}</div></article>)}</div></section>:null;}
function safeMap(value){try{const url=new URL(value);return url.protocol==='https:'&&['www.google.com','google.com','maps.google.com'].includes(url.host)&&/^\/maps\/(?:d\/)?embed(?:\/|$)/.test(url.pathname)?value:'';}catch{return '';}}
export function PublicLocations({locations=[]}){return locations.length?<section id="enderecos" className="section company-locations" aria-label="Endereços e mapa">{locations.map(item=><article className="company-location" key={item.id}><div><span className="eyebrow">NOSSAS UNIDADES</span><h2>{item.name}</h2><p>{locationAddress(item)}</p>{item.phone&&<a href={'tel:+'+item.phone}>{publicPhone(item.phone)}</a>}{item.mapsLink&&<a href={item.mapsLink} target="_blank" rel="noopener noreferrer" className="underlink">Como chegar ↗</a>}</div>{safeMap(item.mapsEmbedUrl)&&<iframe src={safeMap(item.mapsEmbedUrl)} title={'Mapa — '+item.name} loading="lazy" referrerPolicy="no-referrer-when-downgrade" allowFullScreen/>}</article>)}</section>:null;}
export function defaultSeoTitle(title,suffix){title=title.trim().replace(/\s+/g,' ');suffix=suffix.trim();return suffix&&!title.toLocaleLowerCase().endsWith(suffix.toLocaleLowerCase())?`${title} · ${suffix}`:title;}
export function publicMetadata(data,path){
 const c=data.settings.company,seo=c.seo,brand=c.brand;let title='',description='',pageImage='',type='website',known=true;
 const key=({'/produtos':'products','/saude':'health','/a-sao-pedro':'institutional','/catalogo':'catalog','/qualidade':'quality','/para-sua-loja':'shop','/blog':'blog','/arquitetura':'architecture'})[path];
 if(path==='/')title=seo.defaultTitle;
 else if(key){title=data[key].title;description=data[key].intro||data[key].description||data[key].heroText||'';}
 else if(path==='/contato'){title=c.contact.pageTitle;description=c.contact.pageIntro;}
 else{
  const cats=data.products.categories;
  const categoryPath=item=>{const parent=cats.find(p=>p.id===item.parentId);return (parent?categoryPath(parent):'/produtos')+'/'+item.slug;};
  const category=cats.find(item=>categoryPath(item)===path),product=data.products.products.find(item=>{const cat=cats.find(c=>c.id===item.categoryId);return cat&&categoryPath(cat)+'/'+item.slug===path;}),post=data.blog.posts.find(item=>'/blog/'+item.slug===path);
  if(category){title=category.name;description=category.description;pageImage=category.images?.[0]||'';}
  else if(product){title=product.seoTitle||product.name;description=product.seoDescription||product.description;pageImage=product.images?.[0]||'';}
  else if(post){title=post.title;description=post.summary;pageImage=post.image||'';type='article';}
  else if(path==='/feito-a-mao')title='Feito à mão';
  else{title='Página não encontrada';known=false;}
 }
 const origin=seo.canonicalOrigin.replace(/\/$/,'');const image=pageImage||seo.shareImage||brand.logoColor;const imageInfo=data.imageMetadata?.[image]||{};
 return {imageAlt:imageInfo.alt||title, imageWidth:imageInfo.width,imageHeight:imageInfo.height,known,type,title:defaultSeoTitle(title||seo.defaultTitle||brand.brandName,seo.titleSuffix),description:(description||seo.defaultDescription||brand.description).trim().replace(/\s+/g,' '),canonical:origin?origin+path:'',image:image?.startsWith('/')?origin+image:image};
}
function luminance(hex){return [1,3,5].map(i=>parseInt(hex.slice(i,i+2),16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4).reduce((sum,v,i)=>sum+v*[.2126,.7152,.0722][i],0);}
function contrast(a,b){const x=luminance(a),y=luminance(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05);}
function ink(background,preferred='#3d3027'){return contrast(background,preferred)>=4.5?preferred:luminance(background)>.179?'#000000':'#ffffff';}
function shade(hex,factor){return '#'+[1,3,5].map(i=>Math.round(parseInt(hex.slice(i,i+2),16)*factor).toString(16).padStart(2,'0')).join('');}
export function useCompanyAppearance(data,path){
 useEffect(()=>{
  if(!data?.settings?.company)return;const c=data.settings.company;const meta=publicMetadata(data,path);document.title=meta.title;
  const tag=(selector,attributes)=>{let element=document.head.querySelector(selector);if(!element){element=document.createElement('meta');document.head.append(element);}for(const [name,value] of Object.entries(attributes))element.setAttribute(name,value||'');};
  tag('meta[name="description"]',{name:'description',content:meta.description});tag('meta[property="og:title"]',{property:'og:title',content:meta.title});tag('meta[property="og:description"]',{property:'og:description',content:meta.description});tag('meta[property="og:image"]',{property:'og:image',content:meta.image});tag('meta[property="og:url"]',{property:'og:url',content:meta.canonical});tag('meta[property="og:site_name"]',{property:'og:site_name',content:c.brand.brandName});tag('meta[property="og:type"]',{property:'og:type',content:meta.type||'website'});tag('meta[name="twitter:card"]',{name:'twitter:card',content:'summary_large_image'});
  for(const [name,value] of Object.entries({'og:image:alt':meta.imageAlt,'og:image:width':meta.imageWidth,'og:image:height':meta.imageHeight,'og:locale':'pt_BR'}))if(value)tag(`meta[property="${name}"]`,{property:name,content:String(value)});for(const [name,value] of Object.entries({'twitter:title':meta.title,'twitter:description':meta.description,'twitter:image':meta.image,'twitter:image:alt':meta.imageAlt}))tag(`meta[name="${name}"]`,{name,content:value});
  const local=location.hostname==='localhost'||location.hostname.endsWith('.local')||/^[\d.:]+$/.test(location.hostname);tag('meta[name="robots"]',{name:'robots',content:local||!meta.known||document.head.querySelector('meta[name=robots]')?.content.includes('noindex')?'noindex,nofollow':'index,follow'});
  let canonical=document.head.querySelector('link[rel="canonical"]');if(meta.canonical){if(!canonical){canonical=document.createElement('link');canonical.rel='canonical';document.head.append(canonical);}canonical.href=meta.canonical;}else canonical?.remove();
  let favicon=document.head.querySelector('link[rel="icon"]');if(c.brand.favicon){if(!favicon){favicon=document.createElement('link');favicon.rel='icon';document.head.append(favicon);}favicon.href=c.brand.favicon;}else favicon?.remove();
  for(const [key,name] of [['googleVerification','google-site-verification'],['bingVerification','msvalidate.01']]){if(!local&&c.seo[key])tag(`meta[name="${name}"]`,{name,content:c.seo[key]});else document.head.querySelector(`meta[name="${name}"]`)?.remove();}
  const brand=c.brand;const root=document.documentElement;const properties={'--clay':brand.colorPrimary,'--earth':brand.colorDark,'--aqua':brand.colorAccent,'--company-dark-ink':ink(brand.colorDark,'#f3eee5'),'--company-accent-ink':ink(brand.colorAccent,brand.colorDark),'--company-footer':brand.colorDark.toUpperCase()==='#3D3027'?'#2c231d':shade(brand.colorDark,.72),'--company-footer-ink':brand.colorDark.toUpperCase()==='#3D3027'?'#eee3ce':ink(shade(brand.colorDark,.72)),'--company-footer-muted':brand.colorDark.toUpperCase()==='#3D3027'?'#baaa98':ink(shade(brand.colorDark,.72)),'--company-link':shade(brand.colorPrimary,.78)};
  const old=Object.fromEntries(Object.keys(properties).map(key=>[key,root.style.getPropertyValue(key)]));for(const [key,value] of Object.entries(properties))root.style.setProperty(key,value);
  return()=>{for(const key of Object.keys(properties)){if(old[key])root.style.setProperty(key,old[key]);else root.style.removeProperty(key);}};
 },[data,path]);
}
const CONSENT_KEY='sao-pedro-analytics-consent';
export function analyticsActive(seo){return !!(seo.gtmId||seo.ga4Id)&&location.origin===seo.canonicalOrigin&&!/^(localhost|[\d.:]+)$/.test(location.hostname)&&!document.head.querySelector('meta[name=robots]')?.content.includes('noindex');}
export function AnalyticsConsent({seo}){
 const ids=[seo.gtmId,seo.ga4Id].join(':');const active=analyticsActive(seo);
 const [choice,setChoice]=useState(()=>{try{const saved=JSON.parse(localStorage.getItem(CONSENT_KEY));return saved?.ids===ids?saved.allowed:null;}catch{return null;}});
 useEffect(()=>{const edit=()=>setChoice(null);window.addEventListener('company-consent-settings',edit);return()=>window.removeEventListener('company-consent-settings',edit);},[]);
 useEffect(()=>{
  if(!active)return;
  window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};
  window.gtag('consent','update',{analytics_storage:choice===true?'granted':'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
  if(seo.ga4Id)window['ga-disable-'+seo.ga4Id]=choice!==true;
  if(choice!==true||document.getElementById('company-analytics'))return;
  const script=document.createElement('script');script.async=true;script.id='company-analytics';
  if(seo.gtmId){window.dataLayer.push({'gtm.start':Date.now(),event:'gtm.js'});script.src='https://www.googletagmanager.com/gtm.js?id='+encodeURIComponent(seo.gtmId);}
  else{window.gtag('js',new Date());window.gtag('config',seo.ga4Id);script.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(seo.ga4Id);}
  document.head.append(script);
 },[active,choice,ids]);
 function choose(allowed){try{localStorage.setItem(CONSENT_KEY,JSON.stringify({ids,allowed}));}catch{}setChoice(allowed);}
 if(!active||choice!==null)return null;
 return <aside className="company-consent" aria-label="Preferências de privacidade"><p>Podemos usar ferramentas de análise para entender a navegação e melhorar o site?</p><div><button type="button" onClick={()=>choose(false)}>Recusar</button><button type="button" onClick={()=>choose(true)}>Permitir análise</button></div></aside>;
}
