import assert from 'node:assert/strict';
import {buildSync} from 'esbuild';
import Module from 'node:module';
import {CONTENT_CHANGED,subscribeToContentChanges} from '../cms/content-sync.js';

// Eventos reais do navegador, sem esperar intervalos nem depender de rede externa.
const win=new EventTarget(),doc=new EventTarget();doc.visibilityState='visible';
let tick,cleared=false,refreshes=0;
win.setInterval=(callback,ms)=>{assert.equal(ms,15000);tick=callback;return 7;};
win.clearInterval=id=>{assert.equal(id,7);cleared=true;};
const stop=subscribeToContentChanges(()=>refreshes++,{window:win,document:doc});
for(const event of ['focus','pageshow',CONTENT_CHANGED])win.dispatchEvent(new Event(event));
const storage=new Event('storage');storage.key=CONTENT_CHANGED;win.dispatchEvent(storage);
doc.dispatchEvent(new Event('visibilitychange'));tick();assert.equal(refreshes,6);
doc.visibilityState='hidden';tick();win.dispatchEvent(new Event('focus'));assert.equal(refreshes,6);
stop();doc.visibilityState='visible';win.dispatchEvent(storage);doc.dispatchEvent(new Event('visibilitychange'));assert.equal(refreshes,6);assert.ok(cleared);

// A verificação periódica pode consultar apenas a revisão, sem baixar todo o conteúdo.
let polls=0;const stopPolling=subscribeToContentChanges(()=>refreshes++,{window:win,document:doc,poll:()=>polls++});
tick();assert.equal(polls,1);assert.equal(refreshes,6);stopPolling();

// Renderiza o componente usado no site: ordem exata da API, sem limite ou mocks.
const code=buildSync({stdin:{contents:`
 import React from 'react';
 import {renderToStaticMarkup} from 'react-dom/server';
 import BlogPage from './cms/BlogPage.jsx';
 export const render=blog=>renderToStaticMarkup(React.createElement(BlogPage,{blog,ContactForm:()=>null,NotFound:()=>React.createElement('p',null,'404')}));
`,resolveDir:process.cwd(),loader:'jsx'},bundle:true,platform:'node',format:'cjs',write:false,loader:{'.css':'empty'}}).outputFiles[0].text;
const compiled=new Module(import.meta.filename);compiled._compile(code,import.meta.filename);
const posts=Array.from({length:76},(_,i)=>({id:String(i),title:`Título ${i}`,slug:`artigo-${i}`,summary:'Resumo editorial',image:'',featured:i===75,relatedIds:[]}));
const html=compiled.exports.render({title:'Blog',intro:'Apresentação',posts});
assert.equal((html.match(/class="sp-blog-card"/g)||[]).length,76);
assert.ok(html.indexOf('/blog/artigo-0"')<html.indexOf('/blog/artigo-75"'));
assert.equal((html.match(/sp-blog-cover-placeholder/g)||[]).length,76);
assert.ok(html.includes('São Pedro Cerâmica'));
assert.ok(!html.includes('undefined'));
console.log('✓ Blog: 76 cards na ordem recebida, capas provisórias, sincronização entre abas, retorno à página e limpeza dos eventos.');
