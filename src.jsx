import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import './style.css';

const catalogUrl = '/downloads/Catalogo-Ceramica-SaoPedro.pdf';

const categories = [
  { slug: 'filtros', name: 'Filtros', note: 'O barro no centro da casa.', families: ['Tradicional', 'Acrílico', 'Elegance'] },
  { slug: 'talhas-e-moringas', name: 'Talhas e Moringas', note: 'Objetos que guardam memória.', families: ['Talhas', 'Moringas'] },
  { slug: 'vasos-e-decoracao', name: 'Vasos e Decoração', note: 'Textura natural para os ambientes.', families: ['Vasos para orquídeas', 'Marajoara'] },
  { slug: 'pet', name: 'Linha Pet', note: 'Cerâmica também para eles.', families: ['Comedouros', 'Bebedouros'] },
  { slug: 'suportes', name: 'Suporte para Galão', note: 'Um lugar para a água.', families: ['Suportes para galão'] },
  { slug: 'velas-e-acessorios', name: 'Velas e Acessórios', note: 'A reposição que traz o cliente de volta.', families: ['Velas', 'Torneiras', 'Boia'] },
  { slug: 'reposicao', name: 'Peças de Reposição', note: 'Mais vida para cada peça.', families: ['Cabeças', 'Tampas', 'Cubas'] },
];

function ButtonLabel({ children }) {
  return <span className="button-label">
    <span className="button-label-regular">{children}</span>
    <strong className="button-label-bold" aria-hidden="true">{children}</strong>
  </span>;
}

function BetaHeader() {
  return (
    <>
      <a className="skip" href="#conteudo">Pular para o conteúdo</a>
      <header className="beta-header">
        <p className="beta-tradition">Mais de 40 anos de Tradição<br />na Fabricação de Filtros de Barro</p>
        <div className="beta-logo">
          <img src="/brand/emblema-colorido.webp" alt="Filtro São Pedro, desde 1985" />
        </div>
        <div className="beta-contacts">
          <a href="tel:+551632025251">(16) 3202-5251</a>
          <a href="mailto:contato@saopedroceramica.com.br">contato@saopedroceramica.com.br</a>
        </div>
      </header>
    </>
  );
}

function Reveal({ children, className = '', ...props }) {
  return <div className={`reveal ${className}`} {...props}>{children}</div>;
}

function Lines() {
  const filterLines = [
    { slug: 'filtros/tradicional', name: 'Linha Tradicional', note: 'O filtro de barro que atravessa gerações.' },
    { slug: 'filtros/acrílico', name: 'Linha Acrílico', note: 'Uma combinação de cerâmica e acrílico.' },
    { slug: 'filtros/elegance', name: 'Linha Premium Elegance', note: 'Novidade. Aguarde, em breve uma linha premium.' },
  ];
  const items = [...filterLines, ...categories.slice(1)];
  return (
    <section className="section lines">
      <div className="beta-catalog">
          <a className="beta-catalog-image" href={catalogUrl} download="Catalogo-Ceramica-SaoPedro.pdf" aria-label="Baixar o catálogo de produtos em PDF">
            <img src="/brand/catalogos-center-art.webp" alt="Catálogos de produtos da Cerâmica Center Art com filtros de barro, vasos e outras peças" width="1400" height="933" loading="lazy" />
          </a>
          <a className="button" href={catalogUrl} download="Catalogo-Ceramica-SaoPedro.pdf">
            <ButtonLabel>Baixar o Catálogo de Produtos</ButtonLabel>
            <span aria-hidden="true">↓</span>
          </a>
      </div>
      <div className="section-top">
        <div>
          <span className="eyebrow">UM FORNECEDOR. MUITAS POSSIBILIDADES.</span>
          <h2>Conheça nossas <em>linhas.</em></h2>
        </div>
        <p>Um mix para utilidades, decoração, jardinagem, pet e reposição.</p>
      </div>
      <div className="line-grid">
        {items.map((item, index) => (
          <article key={item.slug}>
            <span className="mono">{String(index + 1).padStart(2, '0')}</span>
            {index < 3 && <span className="product-type">Filtro de Cerâmica</span>}
            <h3>{item.name}</h3>
            <p>{item.note}</p>
          </article>
        ))}
      </div>
    </section>
  );
}

const complianceHighlights = [
  ['INMETRO', 'Filtros certificados conforme os requisitos do Inmetro.'],
  ['CETESB', 'Licenciamento ambiental atualizado.'],
  ['IBAMA', 'Reposição florestal em dia.'],
  ['INPI', 'Registro de propriedade industrial.'],
  ['BPA Free', 'Componentes plásticos livres de bisfenol A.'],
];

function Quality() {
  return (
    <section className="section quality quality-with-photo">
      <div className="quality-photo">
        <img src="/brand/menina-bebendo-agua.webp" alt="Menina bebendo água em um copo de vidro" loading="lazy" />
      </div>
      <div className="quality-content">
        <div className="section-top">
          <div>
            <span className="eyebrow">CONFIANÇA PARA COMPRAR. SEGURANÇA PARA REVENDER.</span>
            <h2>Qualidade e <em>responsabilidade.</em></h2>
          </div>
        </div>
        <div className="seal-grid">
          {complianceHighlights.map(([name, description]) => (
            <div className="seal-item" key={name}>
              <h3>{name}</h3>
              <small>{description}</small>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}

const highlights = [
  { label: 'Feito à mão, peça por peça', icon: 'M7 12V6a1.5 1.5 0 0 1 3 0v4-6a1.5 1.5 0 0 1 3 0v6-5a1.5 1.5 0 0 1 3 0v6-3a1.5 1.5 0 0 1 3 0v6a7 7 0 0 1-7 7h-1a6 6 0 0 1-5-2.7L3.2 14a1.5 1.5 0 0 1 2.4-1.8L7 14' },
  { label: 'Água naturalmente fresca', icon: 'M12 3c-2 3.5-6 7.6-6 11a6 6 0 0 0 12 0c0-3.4-4-7.5-6-11ZM9 15a3 3 0 0 0 3 3' },
  { label: 'Tradição desde 1985', icon: 'M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1ZM8 3v4m8-4v4M4 10h16m-11 5 2 2 4-4' },
  { label: 'Certificação INMETRO', icon: 'M12 3 5 6v5c0 4.4 2.8 7.4 7 10 4.2-2.6 7-5.6 7-10V6l-7-3Zm-3 9 2 2 4-4' },
  { label: 'Jaboticabal - Capital do Filtro de Barro', icon: 'M19 10c0 5-7 11-7 11s-7-6-7-11a7 7 0 0 1 14 0Zm-4 0a3 3 0 1 0-6 0 3 3 0 0 0 6 0Z' },
  { label: 'Atendemos LOJAS em todo o Brasil', icon: 'M4 11v9h16v-9M3 10l2-6h14l2 6a2.5 2.5 0 0 1-4.5 1.5 2.5 2.5 0 0 1-4.5 0 2.5 2.5 0 0 1-4.5 0A2.5 2.5 0 0 1 3 10Zm6 10v-5h6v5' },
];

function BetaContact() {
  const [phone, setPhone] = useState('');

  function formatPhone(value) {
    const digits = value.replace(/\D/g, '').slice(0, 11);
    if (!digits) return '';
    if (digits.length <= 2) return `(${digits}`;
    const local = digits.slice(2);
    const prefixLength = local.length > 8 ? 5 : 4;
    const localNumber = local.length > prefixLength
      ? `${local.slice(0, prefixLength)}-${local.slice(prefixLength)}`
      : local;
    return `(${digits.slice(0, 2)}) ${localNumber}`;
  }

  function prepareEmail(event) {
    event.preventDefault();
    const values = new FormData(event.currentTarget);
    const body = [
      `Nome: ${values.get('name')}`,
      `Empresa: ${values.get('company')}`,
      `Telefone: ${values.get('phone')}`,
      `E-mail: ${values.get('email')}`,
      '',
      'Mensagem:',
      values.get('message'),
    ].join('\n');
    window.location.href = `mailto:contato@saopedroceramica.com.br?subject=${encodeURIComponent('Contato comercial — ' + values.get('company'))}&body=${encodeURIComponent(body)}`;
  }

  return (
    <section className="section beta-contact" id="comercial" aria-labelledby="beta-contact-title">
      <div className="beta-contact-intro">
        <span className="eyebrow">ATENDIMENTO COMERCIAL</span>
        <h2 id="beta-contact-title">Vamos conversar<br /><em>sobre sua empresa.</em></h2>
        <p className="beta-business-notice">Vendas exclusivamente para empresas com CNPJ.</p>
        <p>Preencha os dados da sua empresa e conte o que você procura.</p>
      </div>
      <form className="beta-contact-form" onSubmit={prepareEmail}>
        <label htmlFor="beta-name">Nome<input id="beta-name" name="name" autoComplete="name" required maxLength={120} /></label>
        <label htmlFor="beta-company">Empresa<input id="beta-company" name="company" autoComplete="organization" required maxLength={160} /></label>
        <label htmlFor="beta-phone">Telefone<input id="beta-phone" name="phone" type="tel" inputMode="tel" autoComplete="tel-national" placeholder="(00) 00000-0000" value={phone} onChange={event => setPhone(formatPhone(event.target.value))} pattern="\([0-9]{2}\) [0-9]{4,5}-[0-9]{4}" title="Informe o DDD e o telefone completo." required /></label>
        <label htmlFor="beta-email">E-mail<input id="beta-email" name="email" type="email" autoComplete="email" required maxLength={254} /></label>
        <label className="beta-message" htmlFor="beta-message">Mensagem<textarea id="beta-message" name="message" rows={4} required maxLength={2000} /></label>
        <div className="beta-form-submit">
          <button className="button pale" type="submit"><ButtonLabel>Enviar Mensagem</ButtonLabel><span aria-hidden="true">↗</span></button>
        </div>
      </form>
    </section>
  );
}

function Home() {
  return <><section className="hero"><div className="hero-copy"><div className="hero-title"><span className="hero-script" aria-hidden="true">à mão</span><h1><span className="hero-line">O valor</span><span className="hero-line">de ser feito</span><em className="hero-line">à mão.</em></h1></div><p>Líder na fabricação de filtros de barro <span className="hero-craft">100% artesanais.</span><br />De Jaboticabal para lojas de todo o Brasil.</p><div className="actions"><a className="button" href={catalogUrl} download="Catalogo-Ceramica-SaoPedro.pdf"><ButtonLabel>Baixar Catálogo</ButtonLabel><span aria-hidden="true">↓</span></a><a className="underlink" href="#comercial">Falar com o comercial ↗</a></div></div><div className="hero-photo"><picture><source media="(max-width: 760px)" srcSet="/brand/beta-banner-mobile.webp" /><img src="/brand/beta-banner.webp" alt="Ilustração de um oleiro moldando o corpo de um filtro de barro no torno" fetchPriority="high" /></picture><span className="photo-caption">OLEIRO: UM OFÍCIO QUE ATRAVESSA GERAÇÕES.</span></div></section>
    <ul className="proof-strip" role="list">
      {highlights.map(({ label, icon }) => (
        <li key={label}>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.15" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d={icon} />
          </svg>
          <span>{label}</span>
        </li>
      ))}
    </ul>
    <Lines />
    <Reveal className="section handmade home-handmade"><div className="image-frame"><img src="/brand/maos.webp" alt="Mãos cobertas de argila trabalhando a borda de uma peça" loading="lazy" /></div><div className="editorial-copy"><span className="eyebrow">O DIFERENCIAL QUE CHEGA AO SEU BALCÃO</span><h2>Feito à mão.<br /><em>Peça por peça.</em></h2><h3>Antes de ser filtro, é terra.<br />Antes de ser forma, é mão.</h3><p>Desde 1985, mantemos o torno e o trabalho de quem conhece a argila. Cada peça guarda o gesto de quem a fez.</p><p>Para a sua loja, uma origem para contar e um produto com identidade própria.</p></div></Reveal>
    <Quality />
    <BetaContact /></>;
}

function FooterPortals() {
  const portals = [
    {
      title: 'Pedidos Vendedor',
      href: 'https://ceramicacenterart.com.br/pedidos/',
      icon: 'M8 5H5v16h14V5h-3M8 3h8v4H8zM8 12h8M8 16h5',
    },
    {
      title: 'CRM',
      href: 'https://ceramicacenterart.com.br/crm',
      icon: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M17 3a4 4 0 0 1 0 8m5 10v-2a4 4 0 0 0-3-3.87',
    },
    {
      title: 'Produção',
      href: 'https://ceramicacenterart.com.br/producao',
      icon: 'M3 21V10l6 3V9l6 4V3h4l2 18H3ZM7 17h1m4 0h1m4 0h1',
    },
  ];

  return (
    <nav className="footer-portals" aria-label="Sistemas da Cerâmica Center Art">
      {portals.map(({ title, href, icon }) => (
        <a key={href} href={href} target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.25" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d={icon} />
          </svg>
          <span>{title}</span>
        </a>
      ))}
    </nav>
  );
}

function App() {
  useEffect(() => {
    document.title = 'São Pedro Cerâmica · Filtros de barro e produtos cerâmicos';
    const observer = new IntersectionObserver(entries => entries.forEach(entry => { if (entry.isIntersecting) { entry.target.classList.add('revealed'); observer.unobserve(entry.target); } }), { threshold: .08 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    document.documentElement.classList.add('motion-ready');
    return () => { observer.disconnect(); document.documentElement.classList.remove('motion-ready'); };
  }, []);
  return <><BetaHeader /><main id="conteudo"><Home /></main><footer><a className="wordmark" href="#conteudo">São Pedro<span>CERÂMICA · DESDE 1985</span></a><div className="beta-footer-contacts"><a href="tel:+551632025251">(16) 3202-5251</a><a href="mailto:contato@saopedroceramica.com.br">contato@saopedroceramica.com.br</a></div><p>Center Art Cerâmica Ltda. · Filtros São Pedro<br />Jaboticabal, São Paulo · Atendimento B2B<br />Fabricado no Maior Polo Industrial<br />de Filtros de Cerâmica (Barro) do Mundo</p><FooterPortals /><div className="footer-end">
    <span>Desenvolvido por Agência Daksa</span>
    <a href="#conteudo">Voltar ao topo ↑</a>
  </div></footer>
    <a className="whatsapp-float" href="https://wa.me/5516991242260" target="_blank" rel="noopener noreferrer" aria-label="Fale com a São Pedro pelo WhatsApp (abre em nova aba)">
      <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
        <path d="M12 2a10 10 0 0 0-8.66 15L2 22l5.16-1.35A10 10 0 1 0 12 2Zm0 18.3a8.3 8.3 0 0 1-4.25-1.17l-.31-.18-3.06.8.82-2.98-.2-.32A8.3 8.3 0 1 1 12 20.3Z" />
        <path d="M9 7.35c-.17-.4-.34-.41-.52-.42h-.45c-.16 0-.42.06-.63.3-.22.24-.84.82-.84 2s.86 2.31.98 2.47c.12.16 1.7 2.7 4.12 3.68 2.02.81 2.44.65 2.88.61.44-.04 1.43-.58 1.63-1.14.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28l-1.65-.79c-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.01-.37-1.92-1.19-.71-.64-1.19-1.42-1.33-1.66-.14-.24-.01-.37.11-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42L9 7.35Z" />
      </svg>
    </a>
  </>;
}

createRoot(document.getElementById('root')).render(<App />);
