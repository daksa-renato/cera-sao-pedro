<?php
// Copiar para a pasta privada do servidor, fora de public_html/dist.
// Não versionar o arquivo preenchido com credenciais.
return [
 'CMS_ENV' => 'production', // Usar staging na homologação.
 'CMS_DATABASE_DSN' => 'pgsql:host=127.0.0.1;port=5432;dbname=sao_pedro',
 'CMS_DATABASE_USER' => 'usuario_do_banco',
 'CMS_DATABASE_PASSWORD' => 'preencher_no_servidor',
 'SITE_URL' => 'https://www.seu-dominio.com.br',
 'RESEND_API_KEY' => '',
 'RESEND_FROM' => 'São Pedro Cerâmica <formularios@saopedroceramica.com.br>',
];
