<?php
// ============================================================
// includes/google.php — Login e cadastro com Google (Google Identity Services no navegador).
// O ID token é validado aqui, sem Composer: assinatura RS256 com os certificados públicos do Google (openssl)
// e as declarações aud, iss, exp, email_verified e nonce. A chave GOOGLE_CLIENT_ID vem só de config/env.php.
// ============================================================

require_once __DIR__ . '/conta.php';

// o botão do Google exige que a origem vá no Referer; nas demais páginas continua same-origin
if (!headers_sent() && trim(config('GOOGLE_CLIENT_ID')) !== '') header('Referrer-Policy: strict-origin-when-cross-origin');

const GOOGLE_CERTS_URL = 'https://www.googleapis.com/oauth2/v1/certs';
const GOOGLE_PENDENTE_SEG = 600; // tempo para a pessoa escolher o @usuário e aceitar os termos

function googleClientId(){
    return trim(config('GOOGLE_CLIENT_ID'));
}

// Ponto de teste: só em linha de comando com GOOGLE_TESTE=1 (uma requisição web nunca é CLI, então em produção nunca vale).
// Troca apenas a origem dos certificados; a verificação da assinatura e das declarações roda de verdade.
function googleModoTeste(){
    return PHP_SAPI === 'cli' && getenv('GOOGLE_TESTE') === '1';
}

// nonce deste navegador: amarra o ID token à sessão (impede reaproveitar um token capturado)
function googleNonce(){
    return $_SESSION['google_nonce'] ??= bin2hex(random_bytes(16));
}

// kid => certificado PEM. Cache em arquivo: vale até o max-age do Google (no máximo 24h). Falha de rede também conta como tentativa:
// só se tenta de novo depois de 5 min, mesmo se a falha foi resposta ruim, e no meio-tempo vale o cache antigo
function googleCertificados($kid){
    if (googleModoTeste() && isset($GLOBALS['GOOGLE_CERTS_TESTE'])) return $GLOBALS['GOOGLE_CERTS_TESTE'];

    $arquivo = __DIR__ . '/../storage/google_certs.json';
    $cache = json_decode((string)@file_get_contents($arquivo), true) ?: [];
    $certs = is_array($cache['certs'] ?? null) ? $cache['certs'] : [];
    if (isset($certs[$kid]) && time() < (int)($cache['ate'] ?? 0)) return $certs;
    if (time() - (int)($cache['em'] ?? 0) < 300) return $certs;

    $maxAge = 0;
    $ch = curl_init(GOOGLE_CERTS_URL);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => function ($ch, $linha) use (&$maxAge) {
            if (preg_match('/^cache-control:.*max-age=(\d+)/i', $linha, $m)) $maxAge = (int)$m[1];
            return strlen($linha);
        }]);
    $corpo = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $novos = $http === 200 ? json_decode((string)$corpo, true) : null;
    $valido = is_array($novos) && $novos && !array_filter($novos, fn($c) => !is_string($c) || !str_starts_with($c, '-----BEGIN CERTIFICATE-----'));
    if ($valido) {
        $certs = $novos;
        $cache['ate'] = time() + min(max($maxAge, 300), 86400);
    }
    @file_put_contents($arquivo, json_encode(['em' => time(), 'ate' => $cache['ate'] ?? 0, 'certs' => $certs]), LOCK_EX);
    return $certs;
}

function googleBase64($texto){
    return base64_decode(str_pad(strtr($texto, '-_', '+/'), (int)ceil(strlen($texto) / 4) * 4, '='), true);
}

// Claims do ID token se ele for autêntico e destinado a este site; null em qualquer falha (sem dizer qual)
function googleVerificarToken($jwt){
    $clientId = googleClientId();
    if ($clientId === '' || !is_string($jwt) || strlen($jwt) > 4096) return null;
    $partes = explode('.', $jwt);
    if (count($partes) !== 3) return null;

    $cabecalho = json_decode((string)googleBase64($partes[0]), true);
    $claims = json_decode((string)googleBase64($partes[1]), true);
    $assinatura = googleBase64($partes[2]);
    if (!is_array($cabecalho) || !is_array($claims) || !$assinatura) return null;
    if (($cabecalho['alg'] ?? '') !== 'RS256' || !is_string($cabecalho['kid'] ?? null)) return null; // recusa "none" e HS256

    $cert = googleCertificados($cabecalho['kid'])[$cabecalho['kid']] ?? null;
    if (!$cert || openssl_verify("$partes[0].$partes[1]", $assinatura, $cert, OPENSSL_ALGO_SHA256) !== 1) return null;

    $agora = time();
    if (!in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)) return null;
    if (($claims['aud'] ?? null) !== $clientId) return null;
    if (!is_int($claims['exp'] ?? null) || $claims['exp'] <= $agora) return null;
    if (!is_int($claims['iat'] ?? null) || $claims['iat'] > $agora + 300 || $claims['iat'] < $agora - 600) return null; // token recém-emitido
    if (!in_array($claims['email_verified'] ?? false, [true, 'true'], true)) return null;
    if (!is_string($claims['sub'] ?? null) || !preg_match('/^[\w-]{1,64}\z/', $claims['sub'])) return null;
    if (!is_string($claims['email'] ?? null) || strlen($claims['email']) > 255 || !filter_var($claims['email'], FILTER_VALIDATE_EMAIL)) return null;
    return $claims;
}

// @usuário livre e válido a partir do nome do Google (a pessoa pode trocar antes de concluir)
function googleUsernameSugerido($conn, $claims){
    $base = preg_replace('/[^\p{L}\p{N}_. -]/u', '', (string)($claims['name'] ?? '')) ?: strstr($claims['email'], '@', true);
    $base = trim(mb_substr(preg_replace('/[^\p{L}\p{N}_. -]/u', '', $base), 0, 16));
    if (mb_strlen($base) < 3) $base = 'cinefilo';
    $sugestao = $base;
    for ($i = 0; $i < 20 && verificarUsernameUsuario($conn, $sugestao) > 0; $i++) $sugestao = $base . random_int(100, 9999);
    return $sugestao;
}

// O Google só é autoridade sobre o e-mail em @gmail.com e em domínios de Google Workspace (claim "hd" igual ao domínio).
// Em outros provedores o e-mail "verificado" não prova que a conta existente com esse endereço é da mesma pessoa
function googleEmailAutoritativo($claims){
    $dominio = strtolower(substr(strrchr($claims['email'], '@'), 1));
    return $dominio === 'gmail.com' || (is_string($claims['hd'] ?? null) && strtolower($claims['hd']) === $dominio);
}

// Resposta JSON de ws/login/wsGoogle.php. "entrar" recebe o ID token; "concluir" cria a conta nova (@usuário e termos);
// "vincular" prova a posse da conta existente com a senha dela quando o Google não é autoridade sobre o e-mail
function googleResponder($conn, $post){
    if (googleClientId() === '') return ['success' => false, 'mensagem' => 'Login com Google indisponível.'];
    if (count(tentativasRecentes('google', 900)) >= 20) return ['success' => false, 'mensagem' => 'Muitas tentativas. Aguarde 15 minutos.'];
    registrarTentativa('google', 900);

    $volta = destinoAposLogin($post["volta"] ?? null);
    $acao = $post["acao"] ?? '';
    if ($acao === 'concluir') return googleConcluirCadastro($conn, $post);
    if ($acao === 'vincular') return googleVincularComSenha($conn, $post);

    unset($_SESSION['google_pendente'], $_SESSION['google_vinculo']); // cada "entrar" começa do zero
    $claims = googleVerificarToken($post["credential"] ?? '');
    $nonce = $_SESSION['google_nonce'] ?? '';
    if (!$claims || $nonce === '' || !hash_equals($nonce, (string)($claims['nonce'] ?? ''))) {
        return ['success' => false, 'mensagem' => 'Não foi possível validar sua conta Google. Recarregue a página e tente de novo.'];
    }
    unset($_SESSION['google_nonce']); // uso único
    $sub = $claims['sub'];
    $email = strtolower($claims['email']);
    $autoritativo = googleEmailAutoritativo($claims);

    // o vínculo por sub vale primeiro; senão, a conta com o mesmo e-mail
    $achada = chatSql($conn, "SELECT id, google_sub FROM usuarios WHERE google_sub = ? OR email = ? ORDER BY google_sub = ? DESC LIMIT 1", "sss", $sub, $email, $sub)[0] ?? null;
    if (!$achada) {
        $_SESSION['google_pendente'] = ['sub' => $sub, 'email' => $email, 'verificado' => $autoritativo, 'em' => time(), 'volta' => $volta];
        return ['success' => true, 'precisaCadastro' => true, 'username' => googleUsernameSugerido($conn, $claims), 'email' => $email];
    }
    if ($achada["google_sub"] !== null && $achada["google_sub"] !== $sub) {
        return ['success' => false, 'mensagem' => 'Este e-mail já está ligado a outra conta Google.'];
    }

    $conta = getContaById($conn, $achada["id"]);
    if ($achada["google_sub"] !== null) return concluirLogin($conn, $conta, $volta); // já vinculada
    if ($autoritativo) return concluirLogin($conn, $conta, $volta, ['sub' => $sub, 'invalidarSenha' => true]);

    // Google não é autoridade sobre este e-mail: não vincula sozinho (nem duplica); pede a senha da conta existente
    if ($bloqueio = bloqueioConta($conta)) return ['success' => false, 'bloqueada' => true, 'mensagem' => $bloqueio];
    $_SESSION['google_vinculo'] = ['id' => (int)$conta["id"], 'sub' => $sub, 'em' => time(), 'volta' => $volta];
    return ['success' => true, 'precisaSenha' => true, 'email' => $email];
}

function googleVincularComSenha($conn, $post){
    $v = $_SESSION['google_vinculo'] ?? null;
    if (!$v || time() - $v['em'] > GOOGLE_PENDENTE_SEG) {
        unset($_SESSION['google_vinculo']);
        return ['success' => false, 'mensagem' => 'Tempo esgotado. Entre com o Google de novo.', 'recomecar' => true];
    }
    if (count(tentativasRecentes('login', 900)) >= 5) return ['success' => false, 'mensagem' => 'Muitas tentativas. Aguarde 15 minutos.'];

    $conta = getContaById($conn, $v['id']);
    $livre = $conta && chatSql($conn, "SELECT google_sub FROM usuarios WHERE id = ?", "i", $v['id'])[0]['google_sub'] === null;
    if (!$livre) {
        unset($_SESSION['google_vinculo']);
        return ['success' => false, 'mensagem' => 'Não foi possível vincular. Entre com o Google de novo.', 'recomecar' => true];
    }
    if (!password_verify((string)($post["password"] ?? ''), $conta["senha"])) {
        registrarTentativa('login', 900);
        return ['success' => false, 'mensagem' => 'Senha incorreta. Se não lembra, use "Esqueci minha senha" e volte aqui.'];
    }
    unset($_SESSION['google_vinculo']);
    return concluirLogin($conn, $conta, $v['volta'], ['sub' => $v['sub'], 'invalidarSenha' => false]);
}

function googleConcluirCadastro($conn, $post){
    $pendente = $_SESSION['google_pendente'] ?? null;
    if (!$pendente || time() - $pendente['em'] > GOOGLE_PENDENTE_SEG) {
        unset($_SESSION['google_pendente']);
        return ['success' => false, 'mensagem' => 'Tempo esgotado. Entre com o Google de novo.', 'recomecar' => true];
    }
    $username = trim($post["username"] ?? '');
    if (!usernameValido($username)) {
        return ['success' => false, 'mensagem' => 'O username deve ter de 3 a 20 letras, números, espaços, "_", "." ou "-".'];
    }
    if (($post["termos"] ?? '') !== '1') {
        return ['success' => false, 'mensagem' => 'Você precisa aceitar os Termos de Uso e a Política de Privacidade.'];
    }
    if (count(tentativasRecentes('cadastro', 3600)) >= 5) {
        return ['success' => false, 'mensagem' => 'Muitos cadastros a partir desta rede. Tente mais tarde.'];
    }
    if (verificarUsernameUsuario($conn, $username) > 0) {
        return ['success' => false, 'mensagem' => 'Esse username já está sendo usado por outra conta.'];
    }

    // entre o "entrar" e agora, o e-mail ou o Google podem ter ganhado conta: recomeça em vez de duplicar
    $jaExiste = fn() => verificarEmailUsuario($conn, $pendente['email']) > 0 || chatSql($conn, "SELECT id FROM usuarios WHERE google_sub = ?", "s", $pendente['sub']);
    $recomecar = function () use ($jaExiste) {
        unset($_SESSION['google_pendente']);
        return ['success' => false, 'mensagem' => 'Já existe uma conta com este e-mail. Entre com o Google de novo.', 'recomecar' => true];
    };
    if ($jaExiste()) return $recomecar();

    mysqli_begin_transaction($conn);
    try {
        // senha aleatória que ninguém conhece: quem quiser senha própria usa "Esqueci minha senha"
        $id = createUsuario($conn, $username, $pendente['email'], bin2hex(random_bytes(32)), 'assets/img/fotoPerfilVazia.png');
        if (!$id) throw new RuntimeException('createUsuario falhou');
        // aceite dos termos como no cadastro normal; e-mail só conta como verificado quando o Google é autoridade sobre ele
        chatSql($conn, "UPDATE usuarios SET google_sub = ?, email_verificado_em = " . ($pendente['verificado'] ? 'NOW()' : 'NULL') . ", termos_aceitos_em = NOW(), termos_versao = ? WHERE id = ?", "ssi", $pendente['sub'], TERMOS_VERSAO, $id);
        mysqli_commit($conn);
    } catch (Throwable $erro) {
        mysqli_rollback($conn);
        error_log('[cinebrasil] cadastro Google: ' . $erro->getMessage());
        if ($jaExiste()) return $recomecar();
        return ['success' => false, 'mensagem' => verificarUsernameUsuario($conn, $username) > 0
            ? 'Esse username já está sendo usado por outra conta.' : 'Não foi possível cadastrar o usuário. Tente de novo.'];
    }

    registrarTentativa('cadastro', 3600);
    unset($_SESSION['google_pendente']);
    if (!$pendente['verificado']) enviarConfirmacaoEmail($conn, ['id' => $id, 'username' => $username, 'email' => $pendente['email']]);
    return concluirLogin($conn, getContaById($conn, $id), $pendente['volta']);
}

// Botão "Continuar com o Google" + etapa de @usuário/termos para contas novas. Vazio se o GOOGLE_CLIENT_ID não estiver configurado
function googleBotaoHtml($volta = ''){
    if (googleClientId() === '') return '';
    return '
            <div class="auth-ou"><span>ou</span></div>
            <div id="googleEntrar" class="google-entrar" data-client-id="' . e(googleClientId()) . '" data-nonce="' . e(googleNonce()) . '" data-volta="' . e($volta) . '"></div>
            <form id="googleCadastro" class="google-cadastro" hidden novalidate>
                <p class="auth-sub mb-3">Quase lá! Escolha como vão te ver no site para criar sua conta com <strong id="googleEmail"></strong>.</p>
                <div class="mb-3">
                    <label for="googleUsername" class="form-label">Nome de usuário</label>
                    <div class="campo-icone">
                        <i class="bi bi-at"></i>
                        <input type="text" id="googleUsername" class="form-control" maxlength="20" autocomplete="username">
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="googleTermos">
                    <label class="form-check-label" for="googleTermos">Li e aceito os <a href="termos.php" target="_blank">Termos de Uso e a Política de Privacidade</a></label>
                </div>
                <button class="btn btn-primary btn-auth w-100" type="submit">Criar conta <i class="bi bi-arrow-right"></i></button>
            </form>
            <form id="googleVincular" class="google-cadastro" hidden novalidate>
                <p class="auth-sub mb-3">Já existe uma conta com <strong id="googleVincularEmail"></strong>. Digite a senha dela para ligar o Google a essa conta.</p>
                <div class="mb-3">
                    <label for="googleSenha" class="form-label">Senha</label>
                    <div class="campo-icone">
                        <i class="bi bi-lock"></i>
                        <input type="password" id="googleSenha" class="form-control" autocomplete="current-password">
                    </div>
                    <a href="esqueciSenha.php" class="small">Esqueci minha senha</a>
                </div>
                <button class="btn btn-primary btn-auth w-100" type="submit">Ligar e entrar <i class="bi bi-arrow-right"></i></button>
            </form>
            <p id="googleErro" class="error" role="alert"></p>
            <script src="https://accounts.google.com/gsi/client" async></script>';
}
