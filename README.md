# São Pedro Cerâmica — versão provisória

Página provisória em React + Vite, com apresentação das linhas de produtos,
contatos comerciais e catálogo em PDF.

## Executar localmente

```sh
npm ci
npm run dev
```

Acesse http://127.0.0.1:5173/. O endereço /beta também exibe esta versão no servidor local.

## Publicar

```sh
npm run build
```

Publique o conteúdo da pasta `dist` na raiz do domínio. A página inicial já
é a versão provisória. Os arquivos de `public` são incluídos na compilação.

## Catálogo

Arquivo em `public/downloads/Catalogo-Ceramica-SaoPedro.pdf`.
A imagem e os dois botões de catálogo baixam esse mesmo PDF.

## Contatos e formulário

- Telefone comercial: (16) 3202-5251.
- WhatsApp: (16) 99124-2260.
- E-mail: contato@saopedroceramica.com.br.

O formulário prepara uma mensagem no aplicativo de e-mail do visitante.
O envio direto pelo servidor ainda depende de integração com um serviço de e-mail.

A versão completa anterior foi preservada localmente fora deste repositório.
