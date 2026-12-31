<?php
// Gera o par de chaves VAPID do Web Push em storage/vapid.php (fora do git). Uso: php scripts/gerar_vapid.php
// Trocar as chaves invalida as inscrições já feitas: cada aparelho precisa ativar de novo.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../includes/push.php';

$arquivo = __DIR__ . '/../storage/vapid.php';
if (is_file($arquivo)) exit("storage/vapid.php já existe; nada foi alterado.\n");

$opcoes = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
// no Windows/XAMPP o openssl não acha o openssl.cnf sozinho
$cnf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
if (is_file($cnf)) $opcoes['config'] = $cnf;
$chave = openssl_pkey_new($opcoes);
if (!$chave || !openssl_pkey_export($chave, $pem, null, $opcoes)) exit('Falha no openssl: ' . openssl_error_string() . "\n");

$ec = openssl_pkey_get_details($chave)['ec'];
$publica = base64Url("\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT));
if (!is_dir(dirname($arquivo))) mkdir(dirname($arquivo), 0775, true);
file_put_contents($arquivo, "<?php\nreturn " . var_export(['public' => $publica, 'private' => $pem], true) . ";\n");
echo "Chaves gravadas em storage/vapid.php.\nEm produção, copie 'public' e 'private' para VAPID_PUBLIC e VAPID_PRIVATE no config/env.php (ou envie o arquivo).\n";
