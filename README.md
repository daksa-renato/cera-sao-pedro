# São Pedro Cerâmica — site completo

Site institucional e painel de conteúdo conectados a uma API PHP e PostgreSQL.

```sh
npm ci
npm run local
```

Site: http://localhost:5173/ · Painel: http://localhost:5173/admin

Para produção no Coolify, utilize o **Dockerfile** com nginx e PHP-FPM.
O checklist de variáveis, volumes, migração e healthcheck está em
[deployment/COOLIFY.md](deployment/COOLIFY.md).

Consulte **[PAINEL-LEIA-ME.md](PAINEL-LEIA-ME.md)** para os campos de cada página,
instalação, banco, publicação e configuração do Resend.

As nove seções globais ficam em `/admin/configuracoes`. Produtos possuem uma
Escadinha opcional de 2 a 30 variações, editada no modal centralizado.
O Catálogo utiliza somente o campo **Capa do catálogo**.

Os requisitos detalhados da hospedagem estão em
[deployment/REQUISITOS-HOSPEDAGEM.txt](deployment/REQUISITOS-HOSPEDAGEM.txt).
Para navegar, `npm run local` compila a versão atual antes de iniciar o site e o painel.
Para editar com atualização automática, use `npm run dev`.
A prévia compilada pode ser reiniciada com `npm run local` após mudanças no código.
Uploads de imagem são otimizados em WebP no servidor (GD com WebP obrigatório).
Categorias, produtos e artigos são gravados pelo botão Salvar do próprio editor;
setas e publicação também persistem imediatamente. Textos gerais da página
continuam usando o botão Salvar alterações.

Esta é a versão completa atual do site, com o conteúdo do painel incluído em
`public/api/seed.json`, configurações editoriais em `public/api/seed-company.json`
e mídias em `content/media/`. Uma instalação nova recebe esse conteúdo ao preparar
o banco. Instalações existentes preservam as edições já feitas no painel.

Antes de sincronizar novas edições do painel com o Git, execute
`php scripts/export-content.php`. O exportador inclui textos, catálogo, configurações
visuais e arquivos usados pelo site. Usuários, senhas, contatos recebidos e chaves de
integração permanecem fora do repositório; o destinatário inicial dos formulários
é o e-mail comercial público. Configure o acesso ao painel e o envio de e-mails
conforme o guia de instalação.
