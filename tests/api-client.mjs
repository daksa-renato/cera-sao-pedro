import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const originalFetch=globalThis.fetch,originalWindow=globalThis.window,originalStorage=globalThis.localStorage;
const originalSetTimeout=globalThis.setTimeout,originalClearTimeout=globalThis.clearTimeout;
const win=new EventTarget();globalThis.window=win;globalThis.localStorage={setItem(){}};
const sync=new URL('../cms/content-sync.js',import.meta.url).href;
const source=readFileSync(new URL('../cms/api.js',import.meta.url),'utf8').replace("'./content-sync'",JSON.stringify(sync));
const {api}=await import('data:text/javascript;base64,'+Buffer.from(source).toString('base64'));
let invalidations=0;win.addEventListener('sao-pedro-content-changed',()=>invalidations++);
try{
 globalThis.fetch=async(url,options)=>{assert.equal(options.cache,'no-store');assert.equal(options.credentials,'same-origin');return new Response(JSON.stringify({ok:true}),{headers:{'Content-Type':'application/json'}});};
 assert.deepEqual(await api('/public'),{ok:true});
 await api('/content/home',{method:'PUT',body:{data:{},revision:1}});assert.equal(invalidations,1);
 globalThis.fetch=async()=>{throw new TypeError('Failed to fetch');};
 await assert.rejects(api('/public'),/Não foi possível conectar ao servidor/);
 assert.equal(invalidations,1);
 for(const [body,contentType] of [['<?php echo "fonte";', 'application/octet-stream'],['<html>Erro</html>','text/html'],['{"settings":','application/json']]){
  globalThis.fetch=async()=>new Response(body,{headers:{'Content-Type':contentType}});
  await assert.rejects(api('/public'),/O servidor não respondeu corretamente/);
 }
 globalThis.fetch=async()=>new Response('null',{status:503,headers:{'Content-Type':'application/json'}});
 await assert.rejects(api('/public'),error=>error.status===503&&error.message==='Não foi possível concluir a operação.');
 globalThis.fetch=async()=>new Response(JSON.stringify({message:'Revise o conteúdo.'}),{status:422,headers:{'Content-Type':'application/json'}});
 await assert.rejects(api('/content/home',{method:'PUT',body:{}}),error=>error.status===422&&error.message==='Revise o conteúdo.');
 assert.equal(invalidations,1);
 let deadline;
 globalThis.setTimeout=callback=>{deadline=callback;return 1;};globalThis.clearTimeout=()=>{};
 globalThis.fetch=(_url,options)=>new Promise((_,reject)=>options.signal.addEventListener('abort',()=>reject(new DOMException('Cancelado','AbortError')),{once:true}));
 const pending=api('/public');deadline();await assert.rejects(pending,/demorou mais que o esperado/);
 const abort=new AbortController(),cancelled=api('/public',{signal:abort.signal});abort.abort();await assert.rejects(cancelled,error=>error.name==='AbortError');
 console.log('✓ API: sem cache, gravação confirmada, falha de rede em português, erro de validação, tempo máximo e cancelamento.');
}finally{
 globalThis.fetch=originalFetch;globalThis.window=originalWindow;globalThis.localStorage=originalStorage;
 globalThis.setTimeout=originalSetTimeout;globalThis.clearTimeout=originalClearTimeout;
}
