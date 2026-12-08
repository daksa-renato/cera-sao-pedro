import React,{useEffect,useRef,useState} from 'react';
import {api,formatDate} from '../../cms/api';
import {useAuth} from '../context/AuthContext';
import {setPath} from '../lib/schema';
import {CompanyForm,CompanyIcon,SettingsDialog} from '../components/CompanyFields';
import CompanySection,{companySections} from './CompanySections';
import {CompanyAccount,CompanyTeam} from './CompanyTeam';
import '../company-settings.css';

export default function CompanySettings({forced=false}){
 const {user}=useAuth();
 const allowed=companySections.filter(s=>forced?s.key==='conta':s.key!=='equipe'||user.role==='ADMIN');
 const requested=new URLSearchParams(location.search).get('secao')||'brand';
 const initial=allowed.some(s=>s.key===requested)?requested:forced?'conta':'brand';
 const [section,setSection]=useState(initial),[loadedSection,setLoadedSection]=useState(null),[draft,setDraft]=useState(null),[original,setOriginal]=useState(''),[revision,setRevision]=useState(0),[updated,setUpdated]=useState('');
 const [busy,setBusy]=useState(false),[uploadCount,setUploadCount]=useState(0),[secondaryDirty,setSecondaryDirty]=useState(false),[errors,setErrors]=useState({}),[error,setError]=useState(''),[message,setMessage]=useState(''),[conflict,setConflict]=useState(false),[reloadKey,setReloadKey]=useState(0),[fallbacks,setFallbacks]=useState({});
 const [notice,setNotice]=useState(initial!==requested&&!forced?requested==='equipe'?'Equipe e senhas é uma área exclusiva de Administradores.':'Essa seção não está disponível. Abrimos Marca e identidade.':''),[pending,setPending]=useState(null);
 const form=useRef(),dirtyRef=useRef(false),busyRef=useRef(false),allowLeave=useRef(false),currentSection=useRef(section),step=useRef(0),restorePop=useRef(false),acceptPop=useRef(false),popTarget=useRef(null),allowedRef=useRef(allowed);
 const ordinary=!['equipe','conta'].includes(section);
 const draftReady=loadedSection===section&&!!draft;
 const dirty=ordinary?draftReady&&JSON.stringify(draft)!==original:secondaryDirty;
 dirtyRef.current=dirty;busyRef.current=busy||uploadCount>0;currentSection.current=section;allowedRef.current=allowed;
 const selected=companySections.find(s=>s.key===section);
 const urlFor=key=>{const url=new URL(location.href);url.pathname='/admin/configuracoes';url.searchParams.set('secao',key);return url.pathname+url.search;};
 function guard(action){if(busyRef.current){setNotice('Aguarde a operação em andamento terminar.');return;}if(dirtyRef.current)setPending({action});else action();}
 function navigate(key){if(key===section)return;guard(()=>{step.current++;history.pushState({...history.state,companyStep:step.current},'',urlFor(key));setSection(key);setNotice('');});}
 useEffect(()=>{
  history.replaceState({...history.state,companyStep:0},'',urlFor(initial));
  const before=e=>{if(dirtyRef.current&&!allowLeave.current){e.preventDefault();e.returnValue='';}};
  const pop=e=>{
   if(restorePop.current){restorePop.current=false;const target=popTarget.current;setPending({action:()=>{acceptPop.current=true;history.go(target.delta);}});return;}
   const wanted=new URLSearchParams(location.search).get('secao')||'brand';
   const valid=allowedRef.current.some(s=>s.key===wanted);const next=valid?wanted:allowedRef.current[0].key;
   const nextStep=Number.isInteger(e.state?.companyStep)?e.state.companyStep:step.current;const delta=nextStep-step.current;
   if(dirtyRef.current&&!acceptPop.current&&delta){popTarget.current={delta};restorePop.current=true;history.go(-delta);return;}
   acceptPop.current=false;step.current=nextStep;setSection(next);
   if(!valid){history.replaceState({...history.state,companyStep:nextStep},'',urlFor(next));setNotice('Você não tem acesso à seção solicitada.');}
  };
  const leaving=e=>{
   const anchor=e.target.closest?.('a[href]');if(!anchor||anchor.target==='_blank'||e.defaultPrevented||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
   const target=new URL(anchor.href,location.href);if(target.href===location.href||target.protocol!=='http:'&&target.protocol!=='https:')return;
   if(busyRef.current){e.preventDefault();setNotice('Aguarde a operação em andamento terminar.');return;}
   if(dirtyRef.current){e.preventDefault();setPending({action:()=>{allowLeave.current=true;location.assign(anchor.href);}});}
  };
  const guardedAction=e=>{if(dirtyRef.current||busyRef.current){e.preventDefault();if(busyRef.current)setNotice('Aguarde a operação em andamento terminar.');else setPending({action:e.detail.action});}};
  window.addEventListener('beforeunload',before);window.addEventListener('popstate',pop);document.addEventListener('click',leaving);window.addEventListener('cms-guard-action',guardedAction);
  return()=>{window.removeEventListener('beforeunload',before);window.removeEventListener('popstate',pop);document.removeEventListener('click',leaving);window.removeEventListener('cms-guard-action',guardedAction);};
 },[]);
 useEffect(()=>{
  let active=true;setLoadedSection(null);setDraft(null);setOriginal('');setSecondaryDirty(false);setError('');setErrors({});setMessage('');setConflict(false);
  if(ordinary)api('/settings/'+section).then(r=>{if(active){setDraft(r.data);setLoadedSection(section);setOriginal(JSON.stringify(r.data));setRevision(r.revision);setUpdated(r.updatedAt);setFallbacks(r.fallbacks||{});}}).catch(e=>{if(active)setError(e.message);});
  return()=>{active=false;};
 },[section,reloadKey]);
 function set(name,value){setDraft(previous=>setPath(previous,name,value));setErrors(previous=>({...previous,[name]:undefined}));setMessage('');}
 async function save(e){
  e.preventDefault();if(!form.current.reportValidity())return;
  setBusy(true);setError('');setErrors({});setMessage('');setConflict(false);
  try{const result=await api('/settings/'+section,{method:'PUT',body:{data:draft,revision}});setDraft(result.data);setOriginal(JSON.stringify(result.data));setRevision(result.revision);setUpdated(result.updatedAt);setMessage('Alterações salvas e disponíveis no site.');}
  catch(e){setError(e.message);setErrors(e.fields||{});setConflict(e.status===409);const key=Object.keys(e.fields||{})[0];if(key)requestAnimationFrame(()=>form.current?.querySelector(`[name="${CSS.escape(key)}"]`)?.focus());}
  finally{setBusy(false);}
 }
 return <div className="company-settings"><header className="cs-page-heading"><h1>Configurações</h1><p>Tudo o que é da empresa como um todo, em um lugar só. O que você mudar aqui vale para o site inteiro.</p></header>
 {notice&&<div className="cs-notice is-warning" role="status">{notice}</div>}
 <div className="cs-layout"><aside className="cs-context-menu"><nav aria-label="Seções de Configurações">{allowed.map(item=><button key={item.key} type="button" aria-current={item.key===section?'page':undefined} onClick={()=>navigate(item.key)} disabled={busy||uploadCount>0}><CompanyIcon name={item.key}/><span><strong>{item.title}</strong><small>{item.description}</small></span></button>)}</nav></aside>
 <div className="cs-mobile-selector"><label htmlFor="cs-section-choice">Escolha o que ajustar</label><select id="cs-section-choice" value={section} onChange={e=>navigate(e.target.value)} disabled={busy||uploadCount>0}>{allowed.map(item=><option key={item.key} value={item.key}>{item.title}</option>)}</select></div>
 <section className="cs-section" aria-labelledby="cs-section-title"><div className="cs-section-heading"><h2 id="cs-section-title">{selected.title}</h2><p>{selected.description}</p></div>
 {ordinary?<>{error&&<div className="cs-notice is-error" role="alert">{error}{conflict&&<button type="button" className="cs-text-button" onClick={()=>guard(()=>setReloadKey(k=>k+1))}>Carregar a versão mais recente</button>}</div>}{!draftReady?<div className="cs-card" role="status">{error?<button type="button" className="cs-button cs-button-secondary" onClick={()=>setReloadKey(k=>k+1)}>Tentar novamente</button>:'Carregando configurações…'}</div>:<CompanyForm.Provider value={{data:draft,set,errors,busy:busy||uploadCount>0,uploading:delta=>setUploadCount(n=>Math.max(0,n+delta)),fallbacks}}><form ref={form} onSubmit={save} noValidate><CompanySection section={section}/><footer className="cs-savebar"><span role="status" aria-live="polite" className={message?'is-success':''}>{message|| (dirty?'Há alterações não salvas.':`Tudo salvo${updated?' · '+formatDate(updated):''}`)}</span><button type="submit" className="cs-button cs-button-primary" disabled={!dirty||busy||uploadCount>0}>{busy?'Salvando…':'Salvar alterações'}</button></footer></form></CompanyForm.Provider>}</>:section==='equipe'?<CompanyTeam onDirty={setSecondaryDirty}/>:<CompanyAccount onDirty={setSecondaryDirty}/>}
 </section></div>
 {pending&&<SettingsDialog title="Descartar alterações não salvas?" onClose={()=>setPending(null)} footer={<><button type="button" className="cs-button cs-button-secondary" onClick={()=>setPending(null)}>Continuar editando</button><button type="button" className="cs-button cs-button-primary" onClick={()=>{const action=pending.action;setPending(null);action();}}>Descartar e continuar</button></>}><p>Os dados que você alterou ainda não foram salvos. Ao continuar, esse rascunho será descartado.</p></SettingsDialog>}
 </div>;
}
