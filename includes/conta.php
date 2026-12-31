<?php
// ============================================================
// includes/conta.php — Confirmação de e-mail, recuperação de senha, 2FA por e-mail,
// limite de tentativas e direitos do titular (LGPD: exportar e excluir dados)
// ============================================================

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/mailer.php';

const TERMOS_VERSAO = '1.0 (13/12/2026)'; // mude ao alterar termos.php: o cadastro grava a versão aceita
const EMAIL_TOKEN_HORAS = 48;
const RESET_TOKEN_MIN = 60;
const LOGIN_CODIGO_MIN = 15;

if(session_status() === PHP_SESSION_NONE){
    session_name('cinebrasil_sid');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Link absoluto a partir do APP_URL (nunca do Host da requisição, que pode ser forjado)
function appUrl($caminho){
    $base = rtrim(config('APP_URL'), '/');
    return $base === '' ? null : "$base/$caminho";
}

// Regra única de senha (cadastro, redefinição). null = ok
function erroSenha($senha){
    if(mb_strlen($senha) < 8 || strlen($senha) > 256) return 'A senha deve ter de 8 a 256 caracteres.';
    if(!preg_match('/[A-Z]/', $senha) || !preg_match('/\d/', $senha)) return 'Use ao menos 1 letra maiúscula e 1 número.';
    return null;
}

function usernameValido($username){
    return (bool)preg_match('/^[\p{L}\p{N}_. -]{3,20}$/u', $username);
}

// Cria a sessão de login (cookie token httponly) para o usuário
function iniciarSessaoUsuario($conn, $idUsuario){
    $token = gerarToken($conn, ['id' => $idUsuario]);
    setcookie("token", $token, [
        'expires' => time() + 30 * 86400,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
    ]);
    return $token;
}

// Grava o vínculo com o Google. Só roda depois de tudo que protege a conta (bloqueio, 2FA, senha)
function vincularGoogle($conn, $conta, $google){
    if (!empty($google['invalidarSenha']) && !$conta["email_confirmado"]) {
        // e-mail nunca confirmado: quem criou a conta pode não ser o dono do endereço, então a senha antiga deixa de valer
        chatSql($conn, "UPDATE usuarios SET senha = ?, email_verificado_em = NOW() WHERE id = ?", "si", password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $conta["id"]);
        encerrarSessoes($conn, $conta["id"]);
        avisarSenhaAlterada($conta);
    }
    chatSql($conn, "UPDATE IGNORE usuarios SET google_sub = ? WHERE id = ? AND google_sub IS NULL", "si", $google['sub'], $conta["id"]);
}

// Último passo de todo login (senha ou Google): bloqueio da conta, 2FA e abertura da sessão. Devolve a resposta JSON
// $google = ['sub' => ..., 'invalidarSenha' => bool] quando o login vem de um Google ainda não vinculado: o vínculo só é gravado
// depois do 2FA (conta com 2FA nunca é vinculada antes do código)
function concluirLogin($conn, $conta, $volta, $google = null){
    // identidade provada, mas conta banida/suspensa: avisa o motivo e não abre sessão
    if($bloqueio = bloqueioConta($conta)){
        return ['success' => false, 'bloqueada' => true, 'mensagem' => $bloqueio];
    }
    if($conta["twofa_email"]){
        // 2ª etapa: o usuário pendente fica só na sessão deste navegador
        session_regenerate_id(true);
        $_SESSION['2fa_pendente'] = ['id' => $conta["id"], 'email' => $conta["email"], 'em' => time(), 'erros' => 0, 'volta' => $volta, 'google' => $google];
        enviarCodigoLogin($conn, $conta);
        return ['success' => true, 'doisFatores' => true, 'mensagem' => 'Enviamos um código para o seu e-mail.'];
    }
    if($google) vincularGoogle($conn, $conta, $google);
    limparTentativas('login');
    iniciarSessaoUsuario($conn, $conta["id"]);
    return ['success' => true, 'mensagem' => 'Login efetuado com sucesso', 'redirect' => $volta];
}

// Encerra todas as sessões do usuário (troca de senha, exclusão)
function encerrarSessoes($conn, $idUsuario){
    $stmt = mysqli_prepare($conn, "DELETE FROM usuario_token WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    return mysqli_stmt_execute($stmt);
}

function getContaById($conn, $idUsuario){
    $stmt = mysqli_prepare($conn, "SELECT id, username, email, senha, foto, bio, role, banner, privado, suspenso_ate, banido_em, email_verificado_em, twofa_email, termos_aceitos_em, termos_versao FROM usuarios WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);
    $conta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: false;
    // admin do site conta como e-mail verificado (vale em código: nada é gravado).
    // email_confirmado guarda o valor real, para o que depende de o endereço existir (2FA)
    if($conta) $conta["email_confirmado"] = (bool)$conta["email_verificado_em"];
    if($conta && $conta["role"] === 'admin') $conta["email_verificado_em"] ??= date('Y-m-d H:i:s');
    return $conta;
}

function getContaByEmail($conn, $email){
    $stmt = mysqli_prepare($conn, "SELECT id, username, email FROM usuarios WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: false;
}

// ── Tokens de link (confirmação de e-mail e redefinição de senha) ──
// $tabela vem só deste arquivo: 'email_tokens' ou 'password_resets'
function criarTokenLink($conn, $tabela, $idUsuario, $minutos){
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);

    $stmt = mysqli_prepare($conn, "DELETE FROM $tabela WHERE id_usuario = ?"); // só o pedido mais novo vale
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($conn, "INSERT INTO $tabela (id_usuario, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)");
    mysqli_stmt_bind_param($stmt, "isi", $idUsuario, $hash, $minutos);
    mysqli_stmt_execute($stmt);
    return $token;
}

// Retorna o id do usuário dono do token válido (sem consumir) ou null
function validarTokenLink($conn, $tabela, $token){
    if(!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) return null;
    $hash = hash('sha256', $token);
    $stmt = mysqli_prepare($conn, "SELECT id_usuario FROM $tabela WHERE token_hash = ? AND expira_em > NOW()");
    mysqli_stmt_bind_param($stmt, "s", $hash);
    mysqli_stmt_execute($stmt);
    $linha = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $linha ? (int)$linha["id_usuario"] : null;
}

function apagarTokensLink($conn, $tabela, $idUsuario){
    $stmt = mysqli_prepare($conn, "DELETE FROM $tabela WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);
}

function enviarConfirmacaoEmail($conn, $usuario){
    $link = appUrl("verificarEmail.php?token=" . criarTokenLink($conn, 'email_tokens', $usuario["id"], EMAIL_TOKEN_HORAS * 60));
    if(!$link) return false;
    return sendMail($usuario["email"], 'Confirme seu e-mail — Cine Brasil',
        "Olá, {$usuario["username"]}.\n\nConfirme este endereço para concluir seu cadastro no Cine Brasil.\n\n"
        . "Abra o link abaixo (válido por " . EMAIL_TOKEN_HORAS . " horas):\n\n$link\n\nSe não foi você, ignore este e-mail.\n");
}

function enviarLinkRedefinicao($conn, $usuario){
    $link = appUrl("redefinirSenha.php?token=" . criarTokenLink($conn, 'password_resets', $usuario["id"], RESET_TOKEN_MIN));
    if(!$link) return false;
    return sendMail($usuario["email"], 'Redefinir senha — Cine Brasil',
        "Olá, {$usuario["username"]}.\n\nRecebemos um pedido para redefinir a senha da sua conta no Cine Brasil.\n\n"
        . "Abra o link abaixo (válido por " . RESET_TOKEN_MIN . " minutos e uma única vez):\n\n$link\n\n"
        . "Se não foi você, ignore este e-mail: sua senha continua a mesma.\n");
}

function avisarSenhaAlterada($usuario){
    sendMail($usuario["email"], 'Sua senha foi alterada — Cine Brasil',
        "Olá, {$usuario["username"]}.\n\nA senha da sua conta no Cine Brasil foi alterada em " . date('d/m/Y \à\s H:i') . ".\n"
        . "Todas as sessões abertas foram encerradas.\n\nSe NÃO foi você, redefina a senha agora: " . (appUrl('esqueciSenha.php') ?? 'a página "Esqueci minha senha"') . "\n");
}

// ── 2FA: código de 6 dígitos por e-mail. Um novo envio invalida o anterior ──
function hashCodigoLogin($idUsuario, $codigo){
    return hash('sha256', "$idUsuario:$codigo"); // atrelado ao usuário
}

function enviarCodigoLogin($conn, $usuario){
    $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hashCodigoLogin($usuario["id"], $codigo);
    $minutos = LOGIN_CODIGO_MIN;
    $stmt = mysqli_prepare($conn, "UPDATE usuarios SET login_codigo_hash = ?, login_codigo_expira = NOW() + INTERVAL ? MINUTE WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "sii", $hash, $minutos, $usuario["id"]);
    mysqli_stmt_execute($stmt);

    return sendMail($usuario["email"], "$codigo é seu código do Cine Brasil",
        "Olá, {$usuario["username"]}.\n\nAlguém (provavelmente você) está entrando na sua conta em " . date('d/m/Y \à\s H:i') . ".\n\n"
        . "Seu código para entrar: $codigo\n\nVale por " . LOGIN_CODIGO_MIN . " minutos e só uma vez.\n\n"
        . "Se NÃO foi você, não passe o código para ninguém e troque sua senha.\n");
}

// Uso único: só quem conseguir apagar o código entra
function consumirCodigoLogin($conn, $idUsuario, $codigo){
    $hash = hashCodigoLogin($idUsuario, $codigo);
    $stmt = mysqli_prepare($conn, "UPDATE usuarios SET login_codigo_hash = NULL, login_codigo_expira = NULL WHERE id = ? AND login_codigo_hash = ? AND login_codigo_expira > NOW()");
    mysqli_stmt_bind_param($stmt, "is", $idUsuario, $hash);
    mysqli_stmt_execute($stmt);
    return strlen($codigo) === 6 && mysqli_stmt_affected_rows($stmt) === 1;
}

// ── Limite de tentativas por IP ──
// shortcut: contador em arquivo por IP; trocar por tabela se rodar em mais de um servidor
function arquivoTentativas($balde){
    $dir = __DIR__ . '/../storage/throttle';
    if(!is_dir($dir)) mkdir($dir, 0700, true);
    return "$dir/{$balde}_" . sha1($_SERVER['REMOTE_ADDR'] ?? '') . '.json';
}

function tentativasRecentes($balde, $janela){
    $lista = json_decode((string)@file_get_contents(arquivoTentativas($balde)), true) ?: [];
    return array_values(array_filter($lista, fn($t) => is_int($t) && $t > time() - $janela));
}

function registrarTentativa($balde, $janela){
    $lista = tentativasRecentes($balde, $janela);
    $lista[] = time();
    @file_put_contents(arquivoTentativas($balde), json_encode($lista), LOCK_EX);
}

function limparTentativas($balde){
    @unlink(arquivoTentativas($balde));
}

// ── LGPD: portabilidade e eliminação ──
function exportarDadosUsuario($conn, $idUsuario){
    $consultas = [
        'conta' => "SELECT id, username, email, foto, bio, role, email_verificado_em, twofa_email, google_sub, termos_aceitos_em, termos_versao FROM usuarios WHERE id = ?",
        'analises' => "SELECT id_filme, comentario, nota FROM analises WHERE id_usuario = ?",
        'listas' => "SELECT id, titulo, descricao FROM listas WHERE idCriadorLista = ?",
        'listas_salvas' => "SELECT id_lista FROM listas_salvas WHERE id_usuario = ?",
        'watchlist' => "SELECT lf.id_filme FROM lista_filmes lf JOIN listas l ON l.id = lf.id_lista WHERE l.watchlist_de = ?",
        'comunidades_criadas' => "SELECT id, titulo, descricao, criado_em FROM comunidades WHERE criador_id = ?",
        'comunidades_membro' => "SELECT id_comunidade FROM comunidade_usuarios WHERE id_usuario = ?",
        'publicacoes' => "SELECT id, elemento_pai_id, comunidade_id, titulo, comentario, data_hora FROM post WHERE usuario_id = ?",
        'votos' => "SELECT id_post, up_vote, down_vote FROM votos_posts WHERE id_usuario = ?",
        'seguindo' => "SELECT id_usuario_seguindo FROM seguidores WHERE id_usuario_seguidor = ?",
        'seguidores' => "SELECT id_usuario_seguidor FROM seguidores WHERE id_usuario_seguindo = ?",
        'bloqueios' => "SELECT id_bloqueado, criado_em FROM bloqueios WHERE id_bloqueador = ?",
        'denuncias_feitas' => "SELECT id_denunciado, motivo, detalhes, criada_em, status FROM denuncias WHERE id_denunciante = ?",
    ];
    $dados = ['exportado_em' => date('c')];
    foreach ($consultas as $chave => $sql) {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $dados[$chave] = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }
    $dados['conta'] = $dados['conta'][0] ?? null;
    return $dados;
}

function excluirContaUsuario($conn, $idUsuario){
    $commands = [
        "DELETE FROM votos_posts WHERE id_usuario = ?",
        "DELETE FROM avaliacoesretidas WHERE idUsuario = ?",
        "DELETE FROM analises WHERE id_usuario = ?",
        "DELETE FROM listas_salvas WHERE id_usuario = ?",
        "DELETE FROM comunidade_adm WHERE id_usuario = ?",
        "DELETE FROM comunidade_usuarios WHERE id_usuario = ?",
        "DELETE FROM seguidores WHERE id_usuario_seguidor = ? OR id_usuario_seguindo = ?",
        "DELETE FROM usuario_token WHERE id_usuario = ?", // em produção esta tabela não tem a FK
        "DELETE FROM usuarios WHERE id = ?", // o resto (e-mails, resets, chat...) sai em cascata
    ];
    // tudo ou nada: uma falha no meio não deixa a conta pela metade
    mysqli_begin_transaction($conn);
    try {
        // comunidade com outro dono continua com ele; só some a que não tem mais ninguém como dono
        foreach (chatSql($conn, "SELECT id FROM comunidades WHERE dono_id = ? UNION SELECT id_comunidade FROM comunidade_donos WHERE id_usuario = ?", "ii", $idUsuario, $idUsuario) as $c) {
            $outros = array_values(array_diff(getIdsDonosComunidade($conn, $c["id"]), [$idUsuario]));
            if (!$outros) apagarDadosComunidade($conn, $c["id"]);
            elseif (!renunciarPosseComunidade($conn, $c["id"], $idUsuario)) { // dono_id ainda era eu, mas já fora de comunidade_donos
                chatSql($conn, "UPDATE comunidades SET dono_id = ? WHERE id = ? AND dono_id = ?", "iii", $outros[0], $c["id"], $idUsuario);
            }
        }
        chatSql($conn, "UPDATE comunidades SET criador_id = dono_id WHERE criador_id = ?", "i", $idUsuario); // criador_id não pode ficar vazio

        foreach (chatSql($conn, "SELECT id FROM post WHERE usuario_id = ?", "i", $idUsuario) as $p) deletarPost($conn, $p["id"]);
        foreach (getListasByIdUsuario($conn, $idUsuario) as $lista) deleteLista($conn, $lista["id"]);

        foreach ($commands as $command) {
            $stmt = mysqli_prepare($conn, $command);
            substr_count($command, '?') === 2
                ? mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idUsuario)
                : mysqli_stmt_bind_param($stmt, "i", $idUsuario);
            mysqli_stmt_execute($stmt);
        }
        return mysqli_commit($conn);
    } catch (mysqli_sql_exception $erro) {
        mysqli_rollback($conn);
        error_log($erro->getMessage());
        return false;
    }
}
