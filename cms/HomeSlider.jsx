import React,{useEffect,useRef,useState} from 'react';
import './home-slider.css';
const DURATION=8000;
export default function HomeSlider({data}){
 const slides=(data.slides?.length?data.slides:[{id:'legacy',desktop:data.desktop,mobile:data.mobile,alt:data.alt,primaryLabel:data.primaryLabel,primaryUrl:data.primaryUrl}]).slice(0,4);
 const [index,setIndex]=useState(0),[cycle,setCycle]=useState(0),[paused,setPaused]=useState(false),[focused,setFocused]=useState(false),[hidden,setHidden]=useState(false),[reduced,setReduced]=useState(false);
 const root=useRef(null),elapsed=useRef(0);const active=Math.min(index,slides.length-1);const signature=slides.map(s=>s.id+':'+s.desktop+':'+s.mobile).join('|');
 useEffect(()=>{const m=window.matchMedia('(prefers-reduced-motion: reduce)');const change=()=>setReduced(m.matches);const visibility=()=>setHidden(document.hidden);change();visibility();m.addEventListener('change',change);document.addEventListener('visibilitychange',visibility);return()=>{m.removeEventListener('change',change);document.removeEventListener('visibilitychange',visibility);};},[]);
 useEffect(()=>{setIndex(0);elapsed.current=0;root.current?.style.setProperty('--slide-progress','0');root.current?.style.setProperty('--slide-zoom','1');setCycle(v=>v+1);},[signature]);
 const stopped=paused||focused||hidden||reduced;
 useEffect(()=>{
  if(stopped)return;let frame,last=performance.now();
  const tick=now=>{elapsed.current=Math.min(DURATION,elapsed.current+now-last);last=now;root.current?.style.setProperty('--slide-progress',String(elapsed.current/DURATION));root.current?.style.setProperty('--slide-zoom',String(1+elapsed.current/DURATION*.07));if(elapsed.current>=DURATION){if(slides.length>1){elapsed.current=0;setIndex((active+1)%slides.length);setCycle(v=>v+1);}return;}frame=requestAnimationFrame(tick);};
  frame=requestAnimationFrame(tick);return()=>cancelAnimationFrame(frame);
 },[active,cycle,stopped,slides.length]);
 function select(i){elapsed.current=0;root.current?.style.setProperty('--slide-progress','0');root.current?.style.setProperty('--slide-zoom','1');setIndex(i);setCycle(v=>v+1);}
 const current=slides[active];
 const title=current.title||data.title,subtitle=current.subtitle||data.subtitle;
 return <section ref={root} className={'hero cms-home-slider '+(stopped?'is-paused':'')} role="region" aria-roledescription="carrossel" aria-label="Destaques São Pedro Cerâmica" onFocusCapture={()=>setFocused(true)} onBlurCapture={e=>{if(!e.currentTarget.contains(e.relatedTarget))setFocused(false);}}>
 <div className="hero-copy"><div className="hero-title"><span className="hero-script" aria-hidden="true">{title.split('\n').at(-1)}</span><h1>{title.split('\n').map((line,i)=><span className="hero-line" key={i}>{i===title.split('\n').length-1?<em>{line}</em>:line}</span>)}</h1></div><div className="cms-copy">{subtitle.split(/\n\s*\n/).filter(Boolean).map((text,i)=><p key={i}>{text}</p>)}</div><div className="actions">{current.primaryLabel&&<a className="button" href={current.primaryUrl||'/produtos'}>{current.primaryLabel}<span aria-hidden="true">↗</span></a>}<a className="underlink" href="#comercial">Falar com o comercial <span aria-hidden="true">↗</span></a></div></div>
 <div className="hero-photo cms-slider-photos">{slides.map((slide,i)=><picture key={slide.id} className={'cms-slider-frame '+(i===active?'is-active':'')} aria-hidden={i!==active}><source media="(max-width:760px)" srcSet={slide.mobile||slide.desktop}/><img src={slide.desktop} alt={slide.alt||title.replaceAll('\n',' ')} loading={i===0?'eager':'lazy'} fetchPriority={i===0?'high':'auto'} decoding="async"/></picture>)}</div>
 <nav className="cms-slider-navigation" aria-label="Selecionar banner">{slides.map((slide,i)=><button key={slide.id} type="button" className={'cms-slider-dot '+(i===active?'is-active':'')} aria-label={`Mostrar banner ${i+1} de ${slides.length}`} aria-current={i===active?'true':undefined} onClick={()=>select(i)}><svg viewBox="0 0 36 36" aria-hidden="true"><circle className="cms-slider-ring-track" cx="18" cy="18" r="14"/><circle className="cms-slider-ring-progress" cx="18" cy="18" r="14" pathLength="1"/><circle className="cms-slider-dot-center" cx="18" cy="18" r="4"/></svg></button>)}{slides.length>1&&!reduced&&<button className="cms-slider-pause" type="button" aria-label={paused?'Reproduzir banners':'Pausar banners'} aria-pressed={paused} onClick={()=>setPaused(v=>!v)}>{paused?'▶':'Ⅱ'}</button>}</nav>
 </section>;
}
