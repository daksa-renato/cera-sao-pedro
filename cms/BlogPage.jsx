import React,{useEffect,useState} from 'react';
import './blog.css';

function Copy({text}){return <div className="cms-copy">{String(text||'').split(/\n\s*\n/).filter(Boolean).map((p,i)=><p key={i}>{p}</p>)}</div>;}

export function BlogCover({src,title,eager=false}){
 const [failed,setFailed]=useState(false);
 useEffect(()=>setFailed(false),[src]);
 return <div className="sp-blog-cover">{src&&!failed?<img src={src} alt={title} loading={eager?'eager':'lazy'} onError={()=>setFailed(true)}/>:<div className="sp-blog-cover-placeholder" role="img" aria-label={'São Pedro Cerâmica — '+title}>
  <svg viewBox="0 0 640 400" fill="none" aria-hidden="true"><ellipse cx="320" cy="337" rx="155" ry="13" fill="currentColor" opacity=".07"/><g stroke="currentColor" strokeWidth="2"><path d="M253 125h134l-4 60c50 44 52 137-63 137s-113-93-63-137l-4-60Z"/><ellipse cx="320" cy="125" rx="67" ry="13"/><path d="M257 185c37 16 89 16 126 0M215 254c64 22 145 22 210 0M261 316c38 11 80 11 118 0M289 109h62m-42-3c-6-24 28-24 22 0"/><path d="M115 302c35-37 49-86 50-150m-22 102c-41-10-47-35-40-52 27 5 41 23 40 52Zm15-43c33-3 51-21 49-43-29-1-47 20-49 43Zm7-46c-26-9-37-29-30-46 21 5 32 23 30 46ZM474 302c-16-24-26-49-29-77m7 34c26-4 37-18 35-34-22 2-35 16-35 34Z" opacity=".45"/></g></svg>
  <span className="mono">SÃO PEDRO CERÂMICA</span>
 </div>}</div>;
}

export function BlogCard({post}){return <article className="sp-blog-card"><a href={'/blog/'+post.slug}>
 <BlogCover src={post.image} title={post.title}/><div className="sp-blog-card-copy"><span className="sp-blog-kicker mono">{post.featured?'EM DESTAQUE':'SÃO PEDRO CERÂMICA'}</span><h2>{post.title}</h2><Copy text={post.summary}/><span className="sp-blog-read">Ler artigo <span aria-hidden="true">↗</span></span></div>
 </a></article>;}

export default function BlogPage({blog,slug,ContactForm,NotFound}){
 // A API já aplica publicação e a ordem manual do painel. Destaques são selos,
 // nunca uma segunda ordenação que substitua as setas do editor.
 const posts=blog.posts;
 const article=slug?posts.find(post=>post.slug===slug):null;
 if(slug&&!article)return <NotFound/>;
 if(article){const related=posts.filter(post=>post.id!==article.id&&article.relatedIds?.includes(post.id));return <>
  <header className="section sp-blog-intro sp-blog-detail-intro"><a className="sp-blog-back" href="/blog">← Todos os artigos</a><span className="eyebrow">BLOG / SÃO PEDRO CERÂMICA</span><h1>{article.title}</h1>{article.summary&&<Copy text={article.summary}/>}</header>
  <article className="section sp-blog-article"><BlogCover src={article.image} title={article.title} eager/><div className="sp-blog-body"><Copy text={article.body}/></div></article>
  {related.length>0&&<section className="section sp-blog-related"><h2>Continue a leitura.</h2><div className="sp-blog-grid">{related.map(post=><BlogCard key={post.id} post={post}/>)}</div></section>}<ContactForm/>
 </>;}
 return <><header className="section sp-blog-intro"><span className="eyebrow">HISTÓRIAS QUE NASCEM DO BARRO</span><h1>{blog.title}</h1>{blog.intro&&<Copy text={blog.intro}/>}</header><section className="section sp-blog-list" aria-label="Artigos do Blog"><div className="sp-blog-grid">{posts.map(post=><BlogCard key={post.id} post={post}/>)}</div>{!posts.length&&<div className="sp-blog-empty"><span className="eyebrow">NOVAS HISTÓRIAS A CAMINHO</span><h2>Um espaço para compartilhar.</h2><p>Em breve, novidades e inspiração da São Pedro Cerâmica.</p></div>}</section><ContactForm/></>;
}
