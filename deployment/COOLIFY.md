# Publicação no Coolify com PHP-FPM e nginx

## Diagnóstico do projeto

O front é React/Vite. `npm run build` gera `dist/` e copia `public/`, incluindo
`public/api/`, para essa distribuição. Servir `dist/` em um nginx apenas estático
entrega os arquivos PHP sem executá-los. O projeto precisa de PHP e PostgreSQL.

O Dockerfile compila com `node:22-alpine`. O runtime usa a imagem oficial
`php:8.4-fpm-alpine`, nginx e supervisord; PHP 8.4 já é a versão recomendada no
guia do projeto. Não há Node em execução no runtime. Somente a porta **80** é
publicada. PHP-FPM escuta apenas em `127.0.0.1:9000` dentro do container.

O código e os seeds da API ficam em `/app/backend/public/api`, fora da raiz web
`/app/public`. Apenas o front controller é executado por FastCGI. Todos os outros
endereços PHP e todo acesso estático a `/api/` retornam 404. O fallback da SPA é
`/index.html`; ele usa internamente esse mesmo front controller para preservar
metadados, HTML legível e o bootstrap de dados já existentes. `/index.php` público
permanece bloqueado.

Extensões: PDO/pdo_pgsql, mbstring, curl, fileinfo, GD com PNG/JPEG/WebP/AVIF,
EXIF e OPcache; JSON, session, OpenSSL e hash acompanham o PHP. Não usa Imagick
nem Composer. Os limites são 20 MB por upload PHP, 32 MB por POST e 32 MB no nginx;
a aplicação mantém o limite de 12 MB para imagens e 20 MB para PDFs.

## Checklist do Coolify

- [ ] Repositório `daksa-renato/cera-sao-pedro`; aplicar o PR em `main` após revisão.
- [ ] Trocar o Build Pack de Nixpacks para **Dockerfile**, caminho `/Dockerfile`,
      contexto na raiz. Remover comandos e configurações estáticas do Nixpacks.
- [ ] Porta exposta da aplicação: **80**. Não publicar a porta do PHP-FPM.
- [ ] Cadastrar os três domínios informados: `saopedroceramica.com.br`,
      `www.saopedroceramica.com.br` e `ceramica.daksa.com.br`, com HTTPS no proxy.
- [ ] Configurar as variáveis de runtime abaixo. Não colocar segredos em Build Args,
      no Dockerfile ou no repositório.
- [ ] Conectar um serviço PostgreSQL exclusivo, acessível pela rede interna do
      Coolify. A imagem da aplicação não inclui servidor de banco.
- [ ] Montar um volume persistente exclusivo em **`/var/lib/sao-pedro`**.
- [ ] Configurar healthcheck GET **`/api/index.php?route=/health`**, porta 80,
      status esperado 200, intervalo 30 s, timeout 5 s, início 60 s e 3 tentativas.
- [ ] Fazer backup do PostgreSQL e do volume antes de publicar sobre dados existentes.
- [ ] Conferir JSON da API, login, uploads e imagens após a publicação.
- [ ] Conferir destinatários do painel e domínio/remetente do Resend antes de enviar
      e-mails reais. Nenhum e-mail real é enviado pelos testes deste projeto.

| Variável | Uso |
| --- | --- |
| `CMS_DATABASE_DSN` | Obrigatória: conexão PDO PostgreSQL com host interno, porta, banco e TLS quando necessário. Não aponta para SQLite ou MySQL. |
| `CMS_DATABASE_USER` | Obrigatória: usuário exclusivo do banco. Precisa das permissões de migração e de leitura/gravação da aplicação. |
| `CMS_DATABASE_PASSWORD` | Obrigatória: senha do banco, configurada como segredo no Coolify. |
| `SITE_URL` | Obrigatória: URL HTTPS canônica usada em cookies e links de catálogo. |
| `CMS_STORAGE_DIR` | Diretório privado; esta imagem utiliza `/var/lib/sao-pedro`. |
| `RESEND_API_KEY` | Chave para envio transacional pela API HTTPS do Resend. Sem ela, os contatos e pendências permanecem registrados. |
| `RESEND_FROM` | Remetente verificado no Resend. |
| `CMS_ENV` | Ambiente da aplicação; a imagem define produção por padrão. |
| `CMS_TEST_RESEND_ENDPOINT` | Apenas testes isolados com `CMS_ENV` de teste; **não configurar em produção**. |

O envio utiliza `curl` e HTTPS para o Resend. Não utiliza SMTP nem `mail()`.
Não foram encontradas credenciais reais hardcoded nos arquivos versionados.

## Persistência e inicialização

`CMS_STORAGE_DIR/uploads` recebe imagens e PDFs. Sessões, configuração privada
opcional e backups também usam esse diretório. O volume completo deve sobreviver
a rebuilds e recriações. A imagem não grava o banco em arquivo: os dados ficam no
serviço PostgreSQL indicado pelo DSN, cujo volume/backup é configurado separadamente
no Coolify. Não reutilize bancos nem volumes de outras aplicações.

O entrypoint prepara permissões para `www-data` e executa automaticamente:

```sh
php /app/backend/scripts/migrate.php
```

Em `CMS_CLI`, a API aplica `schema.php`, `initializeSeedMedia()`, `initializePages()`
e `initializeCompanySettings()`. Um lock consultivo PostgreSQL serializa essa
preparação. O seed não substitui páginas existentes; uploads e metadados já
cadastrados são preservados. Falhas de migração encerram a inicialização com erro.
O comando pode ser repetido no terminal do container como usuário `www-data`.
Não rode o exportador de conteúdo como parte de um deploy.

O healthcheck executa uma conexão e `SELECT 1`, sem migrações nem escrita. Retorna
`{"ok":true}`/200 com banco disponível e `{"ok":false}`/503 quando a conexão falha.
Não devolve DSN, credenciais ou mensagem do driver. Durante uma falha do banco, o
HTML básico ainda permite ao front exibir seu estado de indisponibilidade.

Os usuários e senhas não estão no seed. Para um banco novo, o utilitário
`php /app/backend/scripts/create-admin.php` recebe por **stdin** um objeto JSON
com `email`, `name` e `password`. Forneça os dados apenas pelo terminal/gerenciador
de segredos; não os coloque em comandos versionados nem em logs. Em banco
existente, os acessos permanecem os mesmos.

## Validação local isolada

```sh
docker build -t ceramica-test .
python3 tests/docker-smoke.py --skip-build
node tests/api-client.mjs
node tests/public-data.mjs
node tests/load-app.mjs
node tests/blog.mjs
npm test
npm run build
```

O smoke test cria uma rede, PostgreSQL 17, senha aleatória, volumes e containers
descartáveis, executa `docker run` e verificações reais com `curl -i`. Confere
HTML, JSON, bloqueio de fontes, assets, imagens, SEO, login, upload, edição,
recriação persistente e queda/recuperação do banco. Remove somente seus próprios
recursos ao terminar. Não lê credenciais locais nem acessa produção.

`npm test` usa outro banco local descartável e Resend simulado; precisa do ambiente
de desenvolvimento descrito em `PAINEL-LEIA-ME.md`. Não há scripts de lint ou
typecheck configurados no projeto; use a validação de sintaxe PHP/JavaScript,
os testes existentes e a compilação Vite/JSX. Não há arquivos TypeScript.

Referências: [imagem oficial PHP](https://hub.docker.com/_/php),
[FastCGI do nginx](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html),
[try_files do nginx](https://nginx.org/en/docs/http/ngx_http_core_module.html#try_files).
