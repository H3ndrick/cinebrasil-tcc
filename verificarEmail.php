<?php
    include "includes/conta.php";

    $conn = connect();
    $idUsuario = validarTokenLink($conn, 'email_tokens', $_GET["token"] ?? '');

    if ($idUsuario) {
        $stmt = mysqli_prepare($conn, "UPDATE usuarios SET email_verificado_em = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        apagarTokensLink($conn, 'email_tokens', $idUsuario);
    }

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container auth-page">
        <div class="auth-card text-center">
            <h1 class="auth-title">Confirmação de e-mail</h1>
            <?php if ($idUsuario): ?>
                <div class="alert alert-success" role="status">E-mail confirmado. Obrigado!</div>
                <a href="perfil.php" class="btn btn-primary w-100">Ir para o perfil</a>
            <?php else: ?>
                <div class="alert alert-danger" role="alert">Link inválido ou expirado. Peça um novo na página Editar perfil.</div>
                <a href="login.php" class="btn btn-primary w-100">Ir para o login</a>
            <?php endif; ?>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
