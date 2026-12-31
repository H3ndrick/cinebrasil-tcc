<?php
// Web Push sem payload (VAPID/ES256, sem Composer): o push só acorda o service worker (sw.js),
// que busca o que há de novo em ws/usuario/wsPush.php.

function base64Url($bin){ return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }

// config/env.php ou, na falta, storage/vapid.php (scripts/gerar_vapid.php). Sem chaves o push fica desligado.
// É .php para não vazar a chave privada caso o servidor entregue a pasta storage/
function chavesVapid(){
    $arquivo = __DIR__ . '/../storage/vapid.php';
    $local = is_file($arquivo) ? require $arquivo : [];
    $chaves = ['public' => config('VAPID_PUBLIC', $local['public'] ?? ''), 'private' => config('VAPID_PRIVATE', $local['private'] ?? '')];
    return $chaves['public'] && $chaves['private'] ? $chaves : null;
}

// o openssl assina em DER (SEQUENCE de dois INTEGER); o JWT ES256 quer R||S, 32 bytes cada
function derParaJose($der){
    $pos = 2; $saida = '';
    for ($i = 0; $i < 2; $i++) {
        $tamanho = ord($der[$pos + 1]);
        $saida .= str_pad(ltrim(substr($der, $pos + 2, $tamanho), "\0"), 32, "\0", STR_PAD_LEFT);
        $pos += 2 + $tamanho;
    }
    return $saida;
}

function jwtVapid($audiencia, $chavePrivada){
    $contato = config('VAPID_SUBJECT') ?: (str_starts_with(config('APP_URL'), 'https://') ? config('APP_URL') : 'mailto:admin@example.com');
    $dados = base64Url(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.'
        . base64Url(json_encode(['aud' => $audiencia, 'exp' => time() + 43200, 'sub' => $contato]));
    if (!openssl_sign($dados, $der, $chavePrivada, OPENSSL_ALGO_SHA256)) throw new RuntimeException('chave VAPID inválida');
    return "$dados." . base64Url(derParaJose($der));
}

// só serviços de push conhecidos: o servidor faz POST nesse endereço (evita SSRF)
function endpointPushValido($url){
    return strlen($url) <= 1000 && preg_match('#^https://(fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com'
        . '|([a-z0-9-]+\.)+notify\.windows\.com|([a-z0-9-]+\.)*push\.apple\.com)(:443)?/[\x21-\x7e]*$#D', $url);
}

// o envio fica para o fim da requisição: a ação que originou o aviso não espera nem falha por causa dele
function agendarPush(...$ids){
    if (!$ids) return;
    if (!isset($GLOBALS['pushFila'])) {
        $GLOBALS['pushFila'] = [];
        ob_start(); // segura a resposta para entregá-la inteira (com Content-Length) antes do envio
        register_shutdown_function('despacharPush');
    }
    foreach ($ids as $id) $GLOBALS['pushFila'][(int)$id] = true;
}

function despacharPush(){
    try {
        if (!($chaves = chavesVapid())) return;
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        ignore_user_abort(true);
        // junta todos os buffers antes de enviar (o do Apache descarrega aos 4 KB e perderia o Content-Length)
        $corpo = '';
        while (ob_get_level()) $corpo = ob_get_clean() . $corpo;
        if (!headers_sent()) { header('Connection: close'); header('Content-Length: ' . strlen($corpo)); }
        echo $corpo;
        flush();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); // PHP-FPM só solta a resposta no fim: sem isto quem votou esperaria o envio
        enviarPush(connect(), array_keys($GLOBALS['pushFila']), $chaves); // conexão nova: a da ação pode já estar fechada
    } catch (Throwable $erro) {
        error_log('push: ' . $erro->getMessage());
    }
}

function enviarPush($conn, $ids, $chaves){
    // só sessões ainda válidas: logout, troca de senha, banimento e expiração cortam o push
    $inscricoes = chatSql($conn, "SELECT p.id, p.endpoint FROM push_inscricoes p
        JOIN usuario_token t ON t.id_usuario = p.id_usuario AND t.token = p.token AND t.data_expiracao > NOW()
        WHERE p.id_usuario IN (" . implode(',', array_map('intval', $ids)) . ")");

    // um por vez na mesma conexão (a hospedagem bloqueia curl_multi_*), com teto de tempo: há servidor que só solta a página no fim
    $ch = curl_init();
    $fim = microtime(true) + 5;
    $jwts = [];
    foreach ($inscricoes as $i => ['id' => $id, 'endpoint' => $endpoint]) {
        if (microtime(true) > $fim) {
            error_log('push: tempo esgotado, ' . (count($inscricoes) - $i) . ' aparelho(s) sem aviso');
            break;
        }
        if (!endpointPushValido($endpoint)) continue;
        $audiencia = 'https://' . parse_url($endpoint, PHP_URL_HOST);
        $jwts[$audiencia] ??= jwtVapid($audiencia, $chaves['private']);
        curl_setopt_array($ch, [CURLOPT_URL => $endpoint, CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 1500, CURLOPT_TIMEOUT_MS => 3000, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ["Authorization: vapid t={$jwts[$audiencia]}, k={$chaves['public']}", 'TTL: 86400', 'Urgency: high', 'Content-Length: 0']]);
        curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        // inscrição morta. A recém-criada fica: a FCM responde 410 por alguns segundos até ela se propagar
        if ($codigo === 404 || $codigo === 410) chatSql($conn, "DELETE FROM push_inscricoes WHERE id = ? AND criado_em < NOW() - INTERVAL 1 MINUTE", "i", $id);
        elseif ($codigo < 200 || $codigo >= 300) error_log("push: HTTP $codigo " . curl_error($ch) . " (inscrição $id)");
    }
}
