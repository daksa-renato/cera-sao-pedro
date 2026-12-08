import React,{useEffect,useRef,useState} from 'react';
import '../style.css';
const scenes=['Antes de ser filtro, é terra.','Antes de ser forma, é mão.','A cada volta, um gesto.','O tempo encontra a matéria.','Feito à mão. Para a sua loja.'];
function ButtonLabel({ children }) {
  return <span className="button-label">
    <span className="button-label-regular">{children}</span>
    <strong className="button-label-bold" aria-hidden="true">{children}</strong>
  </span>;
}
function Button({ href, children, pale = false }) {
  return <a className={`button ${pale ? 'pale' : ''}`} href={href}><ButtonLabel>{children}</ButtonLabel><span aria-hidden="true">↗</span></a>;
}
function HandmadeFilm() {
  const stage = useRef(null); const player = useRef(null); const target = useRef(0);
  const [progress, setProgress] = useState(0);
  const [reduced, setReduced] = useState(false);
  function seek() { const video = player.current; if (!video || video.seeking || !Number.isFinite(video.duration)) return; const time = target.current * Math.max(0, video.duration - 1 / 30); if (Math.abs(video.currentTime - time) > 1 / 60) video.currentTime = time; }
  useEffect(() => {
    const preference = matchMedia('(prefers-reduced-motion: reduce)'); let frame;
    const update = () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(() => { const rect = stage.current.getBoundingClientRect(); const distance = rect.height - stage.current.firstElementChild.offsetHeight; const value = Math.max(0, Math.min(1, -rect.top / Math.max(1, distance))); setProgress(value); target.current = preference.matches ? 0 : Math.min(1, value / .9); seek(); }); };
    const motion = () => { setReduced(preference.matches); update(); };
    motion(); preference.addEventListener('change', motion); addEventListener('scroll', update, { passive: true }); addEventListener('resize', update);
    return () => { cancelAnimationFrame(frame); preference.removeEventListener('change', motion); removeEventListener('scroll', update); removeEventListener('resize', update); };
  }, []);
  const index = Math.min(4, Math.floor(progress * 5));
  return <section ref={stage} className={`film ${reduced ? 'reduced' : ''}`}><div className="film-sticky"><div className="film-media"><video ref={player} src="/video/modelagem.mp4" poster="/video/abertura.webp" muted playsInline preload="auto" onLoadedMetadata={seek} onSeeked={seek} aria-label="A modelagem do barro no torno, controlada pela rolagem" /><img src="/video/cena-final.webp" alt="Peça modelada ao final do processo" style={{ opacity: Math.max(0, Math.min(1, (progress - .9) / .04)) }} /></div><div className="film-copy" key={index}><span className="eyebrow">FEITO À MÃO / 0{index + 1}</span><h1>{scenes[index]}</h1><span className="mono">ROLE PARA ACOMPANHAR O GESTO ↓</span></div><div className="film-progress" style={{ width: `${progress * 100}%` }} /></div></section>;
}

export {Button,HandmadeFilm};
