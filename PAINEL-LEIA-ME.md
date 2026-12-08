# São Pedro Cerâmica — site completo e Painel de Controle

Implementação local do site completo. O projeto da versão Light continua separado
em `../tempo-ganha-forma`; ele e o site publicado não foram alterados.

## Acessos locais

- Site: `http://localhost:5173/`
- Painel: `http://localhost:5173/admin`
- Na rede local atual: `http://192.168.15.12:5173/admin`

O administrador solicitado foi criado **somente no banco local**. A senha não está
nos fontes nem no pacote publicado. O administrador pode alterá-la em
**Administradores → Alterar minha senha**.

## Stack e estrutura

- Site e painel: React 19 + Vite 6, com carregamento separado das duas interfaces.
- API: PHP 8.2+, por PDO, com sessões protegidas no servidor e CSRF nas gravações.
- Banco: PostgreSQL 15+. Dados de conteúdo e contatos não dependem do navegador.
- Arquivos: pasta privada no servidor e biblioteca de mídia no banco.
- E-mails: Resend via API, com chave somente no servidor.

A interface reaproveita a organização do painel de referência: menu lateral,
barra de usuário, visão geral, listas, formulários, uploads com prévia e editores
em seções. As telas e os conceitos foram adaptados ao negócio da Cerâmica.
Nenhum dado, registro, marca ou credencial de outra empresa foi importado.

`admin/` contém componentes, contexto de sessão, definições de campos e páginas.
`cms/SiteApp.jsx` desenha as páginas públicas com os dados recebidos da API.
`public/api/index.php` trata as rotas; `repository.php` traduz os editores para
os três padrões do banco. `database/postgres.sql` é a DDL consolidada deste projeto.

## Rodar neste computador

```sh
npm ci
npm run local
```

O comando inicia o PostgreSQL de desenvolvimento quando necessário, a API PHP
na porta 8087 (somente loopback) e o Vite na porta 5173 (rede local).
Requer PHP com `pdo_pgsql`, `curl`, `mbstring`, `fileinfo` e `session`, além de
PostgreSQL e Python 3 para o auxiliar de desenvolvimento. A pasta privada padrão
é `../sao-pedro-private`; ela não faz parte do site nem da compilação.

Na primeira instalação em outra máquina, configure o banco, execute
`php scripts/migrate.php` e cadastre um administrador com
`python3 scripts/setup-admin.py`. Não há cadastro público de usuários.

## Como editar

1. Escolha a página no menu lateral.
2. Abra a aba correspondente ao bloco que deseja editar.
3. Edite os textos ou envie as imagens/PDFs.
4. Nas listas, use **Adicionar**, **Editar**, as setas de ordem e a chave de publicação.
5. Ao editar um item na janela lateral, clique em **Aplicar ao conteúdo**.
6. Clique em **Salvar alterações** no topo da página.
7. Abra **Ver página** para conferir. Ao retornar à aba do site, os dados são atualizados.

Uma segunda edição simultânea não sobrescreve silenciosamente a primeira: o
painel pede para recarregar a seção. Os seis ícones da Home possuem posições
fixas de 1 a 6. Blocos retirados de uma lista são arquivados no banco, não apagados
fisicamente. Não há tela de restauração de itens arquivados nesta versão; o
responsável técnico pode recuperá-los. A chave de publicação é a forma usual de
ocultar um item temporariamente e mantém sua edição acessível.

## Páginas e campos conectados

| Página | Editor | Principais variáveis da API |
|---|---|---|
| Home | `/admin/home` | `home.hero`, `highlights[6]`, `filters.cards`, `others.cards`, `editorial`, `reach`, `quality`, `contact` |
| Produtos | `/admin/produtos` | `products.title`, `intro`, `categories[]`, `products[]` |
| Saúde & Bem-Estar | `/admin/saude` | `health.title`, `intro`, `blocks[]` |
| Institucional | `/admin/institucional` | `institutional.title`, `intro`, `steps[]`, `closingTitle`, `closingBody` |
| Catálogo | `/admin/catalogo` | `catalog.title`, `description`, `cover`, `image`, `edition`, `editionDate`, `buttonLabel`; PDF protegido no servidor |
| Qualidade | `/admin/qualidade` | `quality.title`, `intro`, `blocks[]` |
| Sua Loja | `/admin/sua-loja` | `shop.title`, `heroText`, `desktop`, `mobile`, `body` |
| Blog | `/admin/blog` | `blog.title`, `intro`, `posts[]`: conteúdo, rascunho/publicação/agendamento, destaque e relacionados |
| Arquitetura | `/admin/arquitetura` | `architecture.title`, `intro`, `items[]`: imagem, título, descrição e posição |
| Contato / rodapé / WhatsApp | `/admin/configuracoes` | `settings.phone`, `whatsapp`, `email`, `factoryAddress`, redes sociais, logo e textos da página |

Home é acessada pelo logotipo. O menu mantém Produtos, Saúde & Bem-Estar,
Institucional, Catálogo, Qualidade, Sua Loja, Blog, Arquitetura e Contato.
Saúde e Qualidade não exibem datas. Blog não possui cadastro de autor nem categorias.
A galeria de Arquitetura aguarda as imagens finais. O catálogo recebido foi
organizado em sete categorias, três subcategorias de filtros e 27 famílias de
produtos. O Blog recebeu dois artigos editoriais baseados nesse material. Algumas etapas institucionais possuem somente títulos e fotos
iniciais: os textos definitivos são inseridos no painel.

Cada card das vitrines permite texto, sketch, render e destino independentes.
No computador a imagem muda com hover/foco; em dispositivos de toque o render é
exibido diretamente. Categorias podem ter subcategorias opcionais. Não há carrinho,
preços ou checkout: o objetivo é apresentar as linhas e gerar contato comercial.

## Contatos, catálogo e Resend

Cada envio é um lead independente. O e-mail possui índice, **sem UNIQUE**; repetir
o e-mail não junta nem substitui solicitações anteriores. A área **Contatos do Site**
centraliza nome, empresa, e-mail, telefone, formulário, rota normalizada, URL completa,
título da página, mensagem e datas. Oferece busca, filtros, exportação CSV, status,
marcação de contato realizado, observações e histórico de tentativas de e-mail.

O formulário comercial é compartilhado por todas as páginas relevantes e mantém
o aviso de atendimento exclusivo a empresas com CNPJ. O catálogo solicita nome,
e-mail e WhatsApp. O arquivo é enviado por link com validade de sete dias; o PDF
não é divulgado na resposta pública da API. Solicitações e downloads são contados
separadamente. Administradores autenticados podem visualizar o PDF pela biblioteca.

O PDF da São Pedro já fornecido foi carregado no banco local. Para uma nova
instalação, envie o PDF pelo painel ou execute
`php scripts/import-catalog.php /caminho/do/catalogo.pdf`.
O novo catálogo otimizado está em `output/pdf/Catalogo-Sao-Pedro-Web.pdf`.
Para aplicar a carga editorial e esse PDF em outra instalação, execute
`php scripts/populate-catalog.php`. O script preserva um backup privado dos
conteúdos anteriores. Use `--dry-run` para validar sem gravar.

**Pendente para envio real:** configurar a chave do Resend, confirmar o domínio
verificado e definir `SITE_URL` com o endereço final HTTPS. Não há chave de envio
embutida neste projeto. O estado pode ser consultado em **Envio de e-mails**.

- E-mail comercial: destinatários definidos em Configurações → Contato e formulários.
- Remetente: endereço do domínio verificado, configurado no servidor.
- Reply-To: e-mail do visitante nos contatos comerciais.
- Catálogo: enviado ao e-mail informado, com Reply-To do comercial.
- Falha no Resend: o contato permanece salvo com pendência, e a interface não
  afirma que houve envio. O administrador pode tentar novamente pelo histórico.
- “Aceito pelo Resend” significa aceitação pela API, não confirmação de entrega
  na caixa postal. Consulte os logs do Resend para a entrega final.

## Publicar com o Casteleti

A hospedagem precisa de **PHP e PostgreSQL**, além do servidor dos arquivos
estáticos. Node.js é usado na compilação, não é necessário em produção.

1. Provisionar um banco PostgreSQL vazio, exclusivo da São Pedro, e um usuário
   restrito a esse banco. Não reutilizar bancos, usuários ou contatos de clientes.
2. Criar uma pasta privada fora da raiz pública, gravável pelo PHP. Definir
   `CMS_STORAGE_DIR` no ambiente do PHP com o caminho absoluto dessa pasta.
3. Copiar `deployment/config.example.php` para `config.php` nessa pasta privada e
   preencher a conexão PostgreSQL, `SITE_URL`, `RESEND_API_KEY` e `RESEND_FROM`.
   Também é possível definir esses valores como variáveis de ambiente.
4. Na máquina com PHP e acesso ao banco, executar `php scripts/migrate.php` com
   essas variáveis e cadastrar o administrador usando `scripts/setup-admin.py`.
5. Executar `npm ci` e `npm run build`. Publicar o conteúdo de `dist` na raiz do site.
   `dist/api` contém os arquivos PHP necessários. Não publicar a pasta privada.
6. Garantir os módulos PHP citados acima, uploads de 20 MB (PDF) e limite POST
   superior a 20 MB. A aplicação limita imagens a 12 MB.
7. No Apache, preservar os `.htaccess` da raiz e de `api`. No Nginx, servir os
   arquivos existentes, encaminhar `/api/index.php` ao PHP-FPM e as demais rotas
   públicas/`/admin` ao `index.php`. Bloquear acesso direto aos arquivos auxiliares
   de `api` (JSONs, `schema.php`, `repository.php`) e desativar listagem de diretórios.
8. Habilitar HTTPS e redirecionamento de HTTP no servidor. Usar o `SITE_URL` final;
   com HTTPS configurado, os cookies de sessão são enviados apenas por HTTPS.
9. Conferir domínio e DNS no Resend. Fazer um envio autorizado e confirmar a
   entrega na caixa postal do destinatário e nos logs do serviço.

Publicações futuras substituem os fontes em `dist`, **não a pasta privada nem o
banco**. Os uploads e as edições permanecem. Fazer backup do PostgreSQL **e** da
pasta privada de uploads; um não substitui o outro. O arquivo privado de
configuração deve ser guardado pelo responsável pela hospedagem.

## Validação executada

`npm test` cria um banco PostgreSQL descartável e um servidor de e-mail simulado
somente em loopback. Verifica acesso, CSRF, gravação dos dez módulos, concorrência,
ordenação, publicação, hierarquia, rascunhos, agendamentos, uploads, bloqueio de SVG,
proteção do PDF, repetição de e-mail, origem do lead, atendimento, exportação, envio
simulado do catálogo, download e preservação de leads diante de falha do serviço.
Não envia e-mails reais. O banco de teste é removido ao terminar.

A revisão no navegador percorreu as dez páginas principais, categorias e
subcategorias, as áreas do painel e o salvamento pelo editor com atualização na
página pública. A configuração de e-mail em produção e a entrega real ainda
precisam ser validadas com o Casteleti após provisionar o serviço.


## Configurações globais da empresa

Entrada: `/admin/configuracoes?secao=brand`. O último item do menu global abre
Marca e identidade por padrão. Há nove seções: Marca e identidade, Contato e
formulários, Endereços e mapa, Redes sociais, Links úteis, Certificações, Google
e rastreamento, Equipe e senhas e Minha conta. No celular, usar o seletor
“Escolha o que ajustar”. Os botões de ação seguem o marrom do painel.

`GET/PUT /api/index.php?route=/settings/<chave>` atende às primeiras sete seções.
Cada seção tem revisão própria. O PUT recebe `{data,revision}` e retorna o
conteúdo normalizado, a nova revisão e publicação imediata. Há erro 422 por
campo e conflito 409 preservando o rascunho. Troca de seção, histórico e saída
consideram alterações pendentes. A edição antiga de `/content/settings` fica
somente para leitura de compatibilidade; a escrita canônica é por seção.

O banco usa `site_settings`, `setting_media`, `form_recipients`, `locations`,
`social_links`, `footer_links`, `certifications` e `settings_revisions`. A
migração é idempotente e aproveita as configurações existentes. Mantém endereço
em texto livre até a revisão e preserva os três links de sistemas. Não importa
registros de outros clientes. Mídia removida de um slot continua na biblioteca.
CNPJ numérico e alfanumérico são aceitos; a validação segue o manual da Receita
Federal, sem consultar serviços externos.

Administradores gerenciam equipe. Editores podem editar as sete seções e a
própria senha, mas recebem 403 nas operações de usuários. Senhas iniciais e
redefinidas exigem troca na primeira entrada. Mudança de cargo, desativação e
redefinição revogam as sessões. Um bloqueio transacional protege o último
Administrador ativo, inclusive em operações simultâneas. A rota antiga
`/admin/usuarios` redireciona à seção permitida de Configurações.

Configurações públicas são projetadas explicitamente: não incluem destinatários
internos, equipe, senhas ou chaves. Cabeçalho, rodapé, Contato, redes, WhatsApp,
selos e SEO usam essa projeção. O catálogo mantém a entrega ao solicitante. Os
registros de `event_messages` separam essa entrega das notificações internas,
com destino e chave de idempotência persistidos antes da tentativa de envio.
Reenvios conservam os destinatários originais e não repetem mensagens já aceitas.
O painel mostra os destinatários efetivos de cada solicitação.

## HTML, rastreamento e publicação

`index.php` injeta título, descrição, canonical, compartilhamento e Organization
no HTML compilado. A regra de título dá prioridade à página e acrescenta o
sufixo uma vez. `/robots.txt` e `/llms.txt` vêm da configuração salva. A lista de
agentes contemplados é: GPTBot, OAI-SearchBot, ClaudeBot, Claude-SearchBot,
Claude-User e Google-Extended. São preferências de rastreamento, não controle de
acesso. O arquivo llms.txt fica indisponível quando a opção de IA está desligada.

Ambientes localhost/IP e `CMS_ENV=test/local/development/staging/homologacao`
ficam fora da indexação. Na homologação, configurar `CMS_ENV=staging`. A origem
canônica deve ser o domínio público HTTPS, nunca o IP local. Analytics/GTM só
carregam no domínio de produção, após consentimento. Quando GTM está preenchido,
a aplicação não instala GA4 separadamente. O responsável deve configurar as
tags do próprio container para respeitar o consentimento.

Exemplo de Nginx em `deployment/nginx.example.conf`: adaptar os caminhos, o
certificado e o socket PHP-FPM. Publicações precisam copiar `index.php`,
`.htaccess` e todos os arquivos auxiliares novos da API. O salvamento de dados
pelo painel tem efeito na próxima leitura pública e não exige recompilar o site.
Uma alteração no código exige novo build. Backups devem cobrir banco e uploads.
É possível reverter o código mantendo as tabelas aditivas; os dados legados
continuam sincronizados para leitura de compatibilidade. Conciliar edições
realizadas após a publicação antes de restaurar um backup antigo.

## Escadinha de Produtos

Produtos → aba Produtos → Editar. No modal centralizado, ativar “Escadinha de
Produtos”, escolher de 2 a 30 variações e preencher imagem, subtítulo, litros e
descrição. Os cartões permitem subir, descer, duplicar e remover; reduzir a
quantidade pede confirmação. Há prévia no próprio editor. Desativar a escadinha
oculta a apresentação pública e preserva as variações para edição posterior.
O fluxo continua sendo Aplicar ao conteúdo e depois Salvar alterações.

`products.staircase_enabled` controla a exibição. `product_variants` guarda os
itens e sua ordem, com arquivamento dos removidos. O contrato do produto inclui
`staircase: {enabled,items:[{id,image,subtitle,liters,description}]}`. Litros aceitam
vírgula ou ponto e são normalizados no servidor. Identificadores permanecem
estáveis ao reordenar. A API pública não expõe os itens quando a opção está
inativa. A consulta de variações é feita em lote, sem uma consulta por produto.

No site, a família exibe uma faixa navegável, seletor rápido, detalhes do tamanho
e acesso ao comercial. Teclado: setas, Home e End. Em telas pequenas a faixa tem
rolagem horizontal dentro do componente. “Consultar este tamanho” identifica a
variação no formulário e inclui o interesse no contato registrado.

A validação isolada foi ampliada para 191 respostas de API, além das operações
simultâneas do último Administrador. Inclui configurações, variações 2/30,
capacidades decimais, preservação ao desativar, projeção pública, metadados no
HTML, senhas, sessões e reenvios. Não envia e-mails externos.

Referências técnicas:
- https://www.gov.br/receitafederal/pt-br/centrais-de-conteudo/publicacoes/documentos-tecnicos/cnpj/manual-dv-cnpj.pdf
- https://developers.openai.com/api/docs/bots
- https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler
- https://developers.google.com/crawling/docs/crawlers-fetchers/google-common-crawlers


## Salvamento e imagens (28/11/2026)

Nos editores de listas, Salvar categoria, Salvar produto, Salvar artigo ou Salvar
conteúdo grava diretamente no banco. As setas e os controles de publicação também
são persistidos na hora. Textos gerais continuam usando Salvar alterações.
As páginas públicas reagem ao salvamento em outra aba e verificam uma revisão
leve a cada 15 segundos enquanto estiverem visíveis, incluindo agendamentos.

Todos os uploads de imagem usam a mesma rotina no servidor: WebP, qualidade 82,
lado máximo 2400 px sem ampliar, orientação EXIF e transparência. Quando o WebP
sem perdas é menor que a versão comum, ele é escolhido. Formatos aceitos: PNG,
JPG, WebP, AVIF, GIF e BMP, conforme suporte do GD. Animações GIF usam o primeiro
quadro. O arquivo recebe nome sao-pedro-ceramica + sequência aleatória e endereço
/imagens/*.webp. PDFs seguem sem conversão e com acesso protegido pelo catálogo.
Imagens e URLs antigas continuam funcionando.

O HTML inicial contém texto real do banco e somente o conjunto público. Sitemap,
BreadcrumbList, WebPage e BlogPosting acompanham os conteúdos publicados.
Não há promessa de posicionamento no Google ou em respostas de IA.
