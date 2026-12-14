<?php
    include "includes/conta.php";

    $conn = connect();
    // logado só chega aqui pelo botão "Trocar senha" (POST) do Editar perfil
    $idLogado = idUsuarioLogado($conn);
    if ($idLogado && $_SERVER["REQUEST_METHOD"] !== "POST") {
        header("Location: perfil.php");
        exit();
    }
    // trocar a senha estando logado exige e-mail confirmado
    if ($idLogado && !getContaById($conn, $idLogado)["email_verificado_em"]) {
        header("Location: editarPerfil.php");
        exit();
    }

    $enviado = false;
    $erro = '';

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $email = trim($_POST["email"] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Digite um e-mail válido.';
        } elseif (count(tentativasRecentes('reset', 3600)) >= 5) {
            $erro = 'Muitos pedidos. Tente novamente daqui a uma hora.';
        } else {
            registrarTentativa('reset', 3600);
            if ($usuario = getContaByEmail($conn, $email)) {
                enviarLinkRedefinicao($conn, $usuario);
            }
            $enviado = true; // mesma resposta exista ou não a conta: não revela quem é cadastrado
        }
    }

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container auth-page">
        <div class="auth-card">
            <h1 class="auth-title">Esqueci minha senha</h1>

            <?php if ($enviado): ?>
                <div class="alert alert-success" role="status">Se existir uma conta com esse e-mail, enviamos um link para redefinir a senha. Ele vale por <?= RESET_TOKEN_MIN ?> minutos.</div>
            <?php else: ?>
                <p class="auth-sub">Enviaremos um link para o seu e-mail.</p>
                <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= e($erro) ?></div><?php endif; ?>
                <form method="post" action="esqueciSenha.php" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" id="email" name="email" class="form-control" required autofocus autocomplete="email">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Enviar link</button>
                </form>
            <?php endif; ?>

            <p class="auth-foot"><a href="login.php">Voltar para o login</a></p>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
