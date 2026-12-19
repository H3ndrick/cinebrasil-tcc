<?php
// Modelo de config/env.php — copie para config/env.php e preencha. (env.php NÃO vai para o Git)
// Brevo: brevo.com → Settings → "SMTP & API" → aba SMTP.
//   SMTP_USER = o "Login" (algo como 8a1b2c001@smtp-brevo.com)
//   SMTP_PASS = uma "SMTP key" (não a API key, não a senha da conta)
//   MAIL_FROM = remetente verificado no Brevo
// SMTP_USER vazio = os e-mails vão para storage/mail.log (desenvolvimento)
return [
    'SMTP_HOST' => 'smtp-relay.brevo.com',
    'SMTP_PORT' => '587',
    'SMTP_USER' => '',
    'SMTP_PASS' => '',
    'MAIL_FROM' => '',

    'DB_HOST' => 'localhost',
    'DB_NAME' => 'cinema',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DB_PORT' => '3306',

    // Endereço público usado nos links enviados por e-mail (sem barra no final)
    'APP_URL' => 'http://localhost/cinebrasil-tcc',
    'TMDB_API_KEY' => '',

    // Login com Google: ID do cliente OAuth (Google Cloud Console > APIs e serviços > Credenciais > ID do cliente OAuth, tipo "Aplicativo da Web").
    // Em "Origens JavaScript autorizadas" coloque http://localhost e o endereço público do site. Vazio = o botão do Google não aparece.
    'GOOGLE_CLIENT_ID' => '',

    // Web Push. Em desenvolvimento deixe vazio e rode: php scripts/gerar_vapid.php (grava storage/vapid.php)
    // VAPID_PUBLIC: chave pública em base64url; VAPID_PRIVATE: chave privada EC P-256 em PEM (várias linhas).
    // Trocar as chaves invalida as inscrições: cada aparelho precisa ativar de novo.
    // VAPID_SUBJECT: contato enviado ao serviço de push ("mailto:..." ou "https://..."); vazio usa o APP_URL https
    'VAPID_PUBLIC' => '',
    'VAPID_PRIVATE' => '',
    'VAPID_SUBJECT' => '',
];
