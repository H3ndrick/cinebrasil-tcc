<?php
    // Segunda etapa do login: código de 6 dígitos enviado por e-mail.
    // Só vale no navegador que digitou a senha (o usuário pendente fica na sessão).
    include "includes/conta.php";

    const TWOFA_TTL = 900;
    const TWOFA_MAX_ERROS = 5;

    $pendente = $_SESSION['2fa_pendente'] ?? null;
    if (!$pendente || time() - $pendente['em'] > TWOFA_TTL) {
        unset($_SESSION['2fa_pendente']);
        header("Location: login.php");
        exit();
    }

    $conn = connect();
    $destino = destinoAposLogin($pendente['volta'] ?? null);
    $erro = $aviso = '';
    // o envio automático do código (codigo2fa.js) pede JSON; sem JS o formulário segue normal
    $querJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $codigo = preg_replace('/\D/', '', (string)($_POST["codigo"] ?? '')); // aceita "123 456" colado do e-mail

        if (($_POST["acao"] ?? '') === 'reenviar') {
            if (count(tentativasRecentes('2fa_email', 900)) >= 3) {
                $erro = 'Muitos envios. Aguarde 15 minutos.';
            } else {
                registrarTentativa('2fa_email', 900);
                enviarCodigoLogin($conn, getContaById($conn, $pendente['id']));
                $_SESSION['2fa_pendente']['erros'] = 0;
                $_SESSION['2fa_pendente']['em'] = time();
                $aviso = 'Enviamos um novo código. O anterior deixou de valer.';
            }
        } elseif (count(tentativasRecentes('2fa', 900)) >= 10 || $pendente['erros'] >= TWOFA_MAX_ERROS) {
            $erro = 'Código bloqueado depois de muitos erros. Peça um novo.';
        } elseif (consumirCodigoLogin($conn, $pendente['id'], $codigo)) {
            // Google ainda não vinculado: só agora, com o código confirmado, o vínculo é gravado
            if (!empty($pendente['google'])) vincularGoogle($conn, getContaById($conn, $pendente['id']), $pendente['google']);
            unset($_SESSION['2fa_pendente']);
            limparTentativas('2fa');
            limparTentativas('login');
            iniciarSessaoUsuario($conn, $pendente['id']);
            if ($querJson) responderJson(['success' => true, 'redirect' => $destino]);
            header("Location: $destino");
            exit();
        } else {
            registrarTentativa('2fa', 900);
            $restam = TWOFA_MAX_ERROS - ++$_SESSION['2fa_pendente']['erros'];
            $erro = $restam > 0 ? "Código incorreto ou expirado. Restam $restam tentativas." : 'Código bloqueado depois de muitos erros. Peça um novo.';
        }
        if ($querJson) responderJson(['success' => false, 'mensagem' => $erro]);
    }

    // "fu***@gmail.com": confirma o endereço sem expor o e-mail inteiro
    $emailMascarado = preg_replace('/^(.{1,2})[^@]*/', '$1***', $pendente['email']);

    $scripts = ['assets/js/login/codigo2fa.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container auth-page">
        <div class="auth-card">
            <h1 class="auth-title">Código de verificação</h1>
            <p class="auth-sub">Enviamos um código de 6 dígitos para <strong><?= e($emailMascarado) ?></strong>. Ele vale por <?= LOGIN_CODIGO_MIN ?> minutos.</p>

            <?php if ($aviso): ?><div class="alert alert-success" role="status"><?= e($aviso) ?></div><?php endif; ?>
            <div class="alert alert-danger" id="erroCodigo" role="alert"<?= $erro ? '' : ' hidden' ?>><?= e($erro) ?></div>

            <form method="post" action="login2fa.php" id="formCodigo" novalidate>
                <div class="mb-3">
                    <label for="codigo" class="form-label">Código</label>
                    <input type="text" id="codigo" name="codigo" class="form-control code-input" required autofocus autocomplete="one-time-code" inputmode="numeric" maxlength="7" placeholder="123456">
                </div>
                <button type="submit" class="btn btn-primary w-100">Entrar</button>
            </form>

            <form method="post" action="login2fa.php" class="mt-2">
                <input type="hidden" name="acao" value="reenviar">
                <button type="submit" class="btn btn-outline-light w-100">Reenviar código</button>
            </form>

            <p class="auth-foot"><a href="login.php?volta=<?= e(urlencode($destino)) ?>">Voltar para o login</a></p>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
