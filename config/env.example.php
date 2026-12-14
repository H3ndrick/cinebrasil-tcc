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
];
