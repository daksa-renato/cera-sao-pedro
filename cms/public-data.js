const object=value=>value!==null&&typeof value==='object'&&!Array.isArray(value);
const at=(value,path)=>path.split('.').reduce((current,key)=>current?.[key],value);
const sections=['settings.company.brand','settings.company.contact','settings.company.addresses','settings.company.social','settings.company.links','settings.company.certifications','settings.company.seo','home.hero','home.filters','home.others','home.quality','home.contact','products','health','quality','institutional','catalog','shop','blog','architecture'];
const lists=['settings.company.addresses.locations','settings.company.links.footerLinks','settings.company.certifications.items','home.highlights','home.filters.cards','home.others.cards','home.editorial','home.quality.items','products.categories','products.products','health.blocks','quality.blocks','institutional.steps','blog.posts','architecture.items'];

// A árvore pública só recebe o contrato completo, tanto da API quanto do HTML.
export function requirePublicData(value){
 if(!object(value)||sections.some(path=>!object(at(value,path)))||lists.some(path=>!Array.isArray(at(value,path))))throw new Error('Não foi possível carregar os dados do site. Tente novamente em instantes.');
 return value;
}
export function readPublicSnapshot(doc=document){
 try{const snapshot=doc.getElementById('site-public-data');return snapshot?requirePublicData(JSON.parse(snapshot.textContent)):null;}catch{return null;}
}
