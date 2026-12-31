<?php
    include "includes/conta.php";

    $conn = connect();
    $token = $_GET["token"] ?? $_POST["token"] ?? '';
    $idUsuario = validarTokenLink($conn, 'password_resets', $token);
    $erro = '';
    $concluido = false;

    if ($idUsuario && $_SERVER["REQUEST_METHOD"] === "POST") {
        $senha = $_POST["senha"] ?? '';
        if ($e = erroSenha($senha)) {
            $erro = $e;
        } elseif ($senha !== ($_POST["confirmarSenha"] ?? '')) {
            $erro = 'As senhas não conferem.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE usuarios SET senha = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hash, $idUsuario);
            mysqli_stmt_execute($stmt);

            // quem redefine a senha provou ter o e-mail: desfaz qualquer vínculo Google (pode ser de outra pessoa) e confirma o e-mail
            chatSql($conn, "UPDATE usuarios SET google_sub = NULL, email_verificado_em = COALESCE(email_verificado_em, NOW()) WHERE id = ?", "i", $idUsuario);
            apagarTokensLink($conn, 'password_resets', $idUsuario); // link de uso único
            encerrarSessoes($conn, $idUsuario);
            avisarSenhaAlterada(getContaById($conn, $idUsuario));
            $concluido = true;
        }
    }

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container auth-page">
        <div class="auth-card">
            <h1 class="auth-title">Nova senha</h1>

            <?php if ($concluido): ?>
                <div class="alert alert-success" role="status">Senha alterada. Entre com a nova senha.</div>
                <a href="login.php" class="btn btn-primary w-100">Ir para o login</a>
            <?php elseif (!$idUsuario): ?>
                <div class="alert alert-danger" role="alert">Link inválido ou expirado. Peça um novo.</div>
                <a href="esqueciSenha.php" class="btn btn-primary w-100">Pedir novo link</a>
            <?php else: ?>
                <p class="auth-sub">Use ao menos 8 caracteres, com 1 letra maiúscula e 1 número.</p>
                <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
                <form method="post" action="redefinirSenha.php" novalidate>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="mb-3">
                        <label for="senha" class="form-label">Nova senha</label>
                        <input type="password" id="senha" name="senha" class="form-control" required autofocus autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label for="confirmarSenha" class="form-label">Confirmar nova senha</label>
                        <input type="password" id="confirmarSenha" name="confirmarSenha" class="form-control" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Salvar nova senha</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
