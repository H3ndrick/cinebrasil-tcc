<?php
// Autoteste do Web Push: assinatura do JWT (DER -> R||S) e filtro de endpoints. Uso: php scripts/testar_vapid.php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../includes/functions.php';

function falhar($motivo){ fwrite(STDERR, "FALHOU: $motivo\n"); exit(1); }
function deBase64Url($t){ return base64_decode(strtr($t, '-_', '+/')); }
function joseParaDer($rs){
    $der = '';
    foreach (str_split($rs, 32) as $n) {
        $n = ltrim($n, "\0");
        if (ord($n[0]) > 0x7f) $n = "\0$n";
        $der .= "\x02" . chr(strlen($n)) . $n;
    }
    return "\x30" . chr(strlen($der)) . $der;
}

$chaves = chavesVapid() ?: falhar('sem chaves: rode scripts/gerar_vapid.php');
// verifica com a chave pública que vai no k=, não com a privada: pega também um k errado
$spki = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . deBase64Url($chaves['public']);
$publica = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";

for ($i = 0; $i < 1000; $i++) {
    [$cab, $corpo, $ass] = explode('.', jwtVapid('https://fcm.googleapis.com', $chaves['private']));
    $rs = deBase64Url($ass);
    if (strlen($rs) !== 64) falhar('assinatura com ' . strlen($rs) . ' bytes');
    if (openssl_verify("$cab.$corpo", joseParaDer($rs), $publica, OPENSSL_ALGO_SHA256) !== 1) falhar('openssl_verify');
}

$aceitos = ['https://fcm.googleapis.com/fcm/send/abc:DEF-1_2', 'https://updates.push.services.mozilla.com/wpush/v2/x',
    'https://web.push.apple.com/abc', 'https://db5p.notify.windows.com/w/?token=a%2b'];
$recusados = ['http://fcm.googleapis.com/x', 'https://localhost/x', 'https://127.0.0.1/x', 'https://fcm.googleapis.com.evil.com/x',
    'https://fcm.googleapis.com@evil.com/x', 'https://evil.com/https://fcm.googleapis.com/x', 'https://fcm.googleapis.com:8080/x',
    'https://evilpush.apple.com/x', 'https://notify.windows.com.evil.com/x', "https://fcm.googleapis.com/x\n"];
foreach ($aceitos as $u) if (!endpointPushValido($u)) falhar("recusou $u");
foreach ($recusados as $u) if (endpointPushValido($u)) falhar("aceitou $u");
echo "OK: 1000 assinaturas verificadas e filtro de endpoints correto.\n";
