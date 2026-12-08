# São Pedro Cerâmica — diretrizes do modelo de dados

Este documento preserva somente as decisões técnicas necessárias ao projeto da
São Pedro Cerâmica. Nenhum registro, credencial ou dado de outra empresa deve
ser importado.

## Padrões por tipo de conteúdo

1. **Campos fixos:** administradores, categorias e subcategorias de produtos,
   produtos, artigos do blog, catálogo, contatos comerciais e suas observações.
2. **Seção e itens ordenados:** Home e linha do tempo do processo de produção.
   O tipo do bloco corresponde a um componente conhecido do site. Cada bloco
   possui seus próprios itens, ordem e estado de publicação.
3. **Template compartilhado com campos estruturados:** Saúde & Bem-Estar e
   Qualidade utilizam o mesmo formato (imagem, chamada e texto, sem datas
   públicas), mantendo os respectivos conteúdos independentes.

## Convenções

- Identificadores gerados pela aplicação, com uma convenção única.
- Data de criação e de atualização mantidas em cada gravação.
- Publicação por chave de ativação; remoção lógica para preservar histórico.
- Posição explícita para a ordenação manual.
- Endereços públicos (slugs) únicos dentro do escopo correspondente.
- Imagens e PDFs em arquivos separados; banco guarda caminhos e metadados.
- Biblioteca de mídia para acompanhar arquivos e referências.
- Artigos com rascunho, publicação e agendamento. Dados públicos retornam
  somente conteúdos efetivamente publicados.

## Contatos do Site

Cada envio de formulário gera uma solicitação independente. **O e-mail não é
único e não deve provocar fusão automática de contatos.** O visitante pode enviar
novas mensagens, inclusive em páginas ou formulários diferentes.

Registrar nome, empresa quando aplicável, e-mail, telefone, mensagem, tipo do
formulário, URL e título da página de origem, rota normalizada e data do envio.
O acompanhamento deve incluir status, contato realizado, observações e histórico.

O envio de e-mail pelo Resend e a gravação da solicitação são operações distintas:
a falha de notificação não pode apagar o contato. Catálogo possui solicitação,
envio e download como eventos separados.

## Acesso

Apenas administradores autenticados podem gravar conteúdos, enviar arquivos ou
consultar contatos. Não haverá criação pública de contas. A autorização deve
ser verificada no servidor. Senhas são armazenadas somente como hash.

## Adaptação

O banco e a API devem atender às páginas da Cerâmica. Não devem conter tabelas,
setores, marcas, textos, contatos, leads ou contas originados de outra empresa.
A implementação e os testes finais do painel ainda estão em andamento.
