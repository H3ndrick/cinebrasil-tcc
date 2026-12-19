<?php
    include "includes/google.php";

    $conn = connect();
    $volta = destinoAposLogin($_GET['volta'] ?? null);
    if (idUsuarioLogado($conn)) {
        header("Location: $volta");
        exit();
    }

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/login/login.js', 'assets/js/login/authCampos.js', 'assets/js/login/google.js'];
?>
    <main class="container auth-page auth-split">
        <?= painelAuthHtml($conn, 'CineBrasil') ?>

        <div class="auth-card">
            <h1 class="auth-title">Entrar</h1>

            <form method="post" id="loginForm" novalidate>
                <input type="hidden" name="volta" value="<?= e($volta) ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail ou @usuário</label>
                    <div class="campo-icone">
                        <i class="bi bi-person"></i>
                        <input type="text" name="email" id="email" class="form-control" autocomplete="username" placeholder="voce@email.com ou @usuario" autofocus>
                    </div>
                    <div class="error" id="emailError"></div>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <label for="password" class="form-label">Senha</label>
                        <a href="esqueciSenha.php" class="small">Esqueci minha senha</a>
                    </div>
                    <div class="campo-icone">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" placeholder="Sua senha">
                        <button type="button" class="mostrar-senha" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
                    </div>
                    <div class="error" id="passwordError"></div>
                </div>

                <p id="mensagemErro" class="error" role="alert"></p>
                <button class="btn btn-primary btn-auth w-100" id="btnLogin">Entrar <i class="bi bi-arrow-right"></i></button>
            </form>
<?= googleBotaoHtml($volta) ?>

            <p class="auth-foot">Não tem uma conta? <a href="cadastro.php">Crie a sua</a></p>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
