import {notifyContentChanged} from './content-sync';
let csrf = '';
class InvalidApiResponse extends Error {}
export function apiUrl(route) { return `/api/index.php?route=${route}`; }
export async function api(route, options = {}) {
  const headers = { ...(options.body && !(options.body instanceof FormData) ? {'Content-Type':'application/json'} : {}), ...(csrf ? {'X-CSRF-Token':csrf} : {}), ...options.headers };
  const controller = new AbortController();
  const abort = () => controller.abort();
  options.signal?.addEventListener('abort',abort,{once:true});
  if(options.signal?.aborted) abort();
  const timer=setTimeout(abort,25000);
  let response,data;
  try {
    response = await fetch(apiUrl(route), {cache:'no-store', ...options, signal:controller.signal, headers, credentials:'same-origin', body:options.body instanceof FormData ? options.body : options.body ? JSON.stringify(options.body) : undefined});
    const contentType=response.headers.get('Content-Type')?.split(';')[0].trim()||'';
    if(!/^application\/(?:[\w.-]+\+)?json$/i.test(contentType))throw new InvalidApiResponse('O servidor não respondeu corretamente. Tente novamente em instantes.');
    try{data=await response.json();}catch(error){if(error.name==='AbortError')throw error;throw new InvalidApiResponse('O servidor não respondeu corretamente. Tente novamente em instantes.',{cause:error});}
  } catch(error) {
    if(options.signal?.aborted||error instanceof InvalidApiResponse) throw error;
    const message=controller.signal.aborted?'A resposta demorou mais que o esperado. Tente novamente.':'Não foi possível conectar ao servidor. Confira a conexão e tente novamente.';
    throw new Error(message,{cause:error});
  } finally {
    clearTimeout(timer);
    options.signal?.removeEventListener('abort',abort);
  }
  if(!response.ok) { const error = new Error(data?.message || 'Não foi possível concluir a operação.'); error.status=response.status; error.fields=data?.errors||{}; if(response.status===401 && !route.startsWith('/auth/login')) window.dispatchEvent(new Event('cms-session-expired')); throw error; }
  if(data?.csrf) csrf=data.csrf;
  if(options.method==='PUT' && /^\/(?:content|settings)\//.test(route)) notifyContentChanged();
  return data;
}
export async function upload(file) {const body=new FormData();body.append('file',file);return api('/upload',{method:'POST',body});}
export function slugify(value) {return value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');}
export function formatDate(value) {return value?new Intl.DateTimeFormat('pt-BR',{dateStyle:'short',timeStyle:'short'}).format(new Date(value)):'—';}
