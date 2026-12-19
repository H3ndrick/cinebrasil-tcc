<?php
    include "includes/google.php";

    $conn = connect();
    if (idUsuarioLogado($conn)) {
        header("Location: perfil.php");
        exit();
    }

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/usuario/createUsuario.js', 'assets/js/login/authCampos.js', 'assets/js/login/google.js'];
?>
    <main class="container auth-page auth-split">
        <?= painelAuthHtml($conn, 'CineBrasil') ?>

        <div class="auth-card">
            <h1 class="auth-title">Criar conta</h1>
            

            <form method="post" enctype="multipart/form-data" id="formCadastro" novalidate>
                <!-- foto opcional: o avatar é o botão de escolher arquivo e já mostra a prévia -->
                <div class="auth-foto-linha">
                    <label class="auth-foto" for="foto" title="Escolher foto de perfil">
                        <img src="assets/img/fotoPerfilVazia.png" alt="" id="previewFotoCadastro" data-padrao="assets/img/fotoPerfilVazia.png">
                        <span class="auth-foto-icone"><i class="bi bi-camera-fill"></i></span>
                    </label>
                    <div>
                        <strong>Foto de perfil</strong>
                        <span class="text-white-50 small d-block">Opcional · PNG, JPG, WEBP ou GIF</span>
                        <button type="button" id="btnCancelarFoto" class="auth-foto-remover" hidden><i class="bi bi-x-lg"></i> Remover</button>
                    </div>
                    <input type="file" name="imgUser" id="foto" class="visually-hidden" accept=".jpeg,.jpg,.png,.webp,.gif">
                </div>
                <div class="error mb-2" id="fotoError"></div>

                <div class="mb-3">
                    <label for="username" class="form-label">Nome de usuário</label>
                    <div class="campo-icone">
                        <i class="bi bi-at"></i>
                        <input type="text" name="username" id="username" class="form-control" autocomplete="username" maxlength="20" placeholder="como vão te ver no site">
                    </div>
                    <div class="error" id="usernameError"></div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <div class="campo-icone">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name="email" id="email" class="form-control" autocomplete="email" placeholder="voce@email.com">
                    </div>
                    <div class="error" id="emailError"></div>
                </div>

                <div class="row g-3 mb-1">
                    <div class="col-sm-6">
                        <label for="password" class="form-label">Senha</label>
                        <div class="campo-icone">
                            <i class="bi bi-lock"></i>
                            <input type="password" name="password" id="password" class="form-control" autocomplete="new-password">
                            <button type="button" class="mostrar-senha" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="error" id="passwordError"></div>
                    </div>
                    <div class="col-sm-6">
                        <label for="confirmPassword" class="form-label">Confirmar senha</label>
                        <div class="campo-icone">
                            <i class="bi bi-lock"></i>
                            <input type="password" name="confirmPassword" id="confirmPassword" class="form-control" autocomplete="new-password">
                            <button type="button" class="mostrar-senha" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="error" id="confirmPasswordError"></div>
                    </div>
                </div>
                <p class="form-text mb-3"><i class="bi bi-info-circle"></i> Mínimo de 8 caracteres, com 1 letra maiúscula e 1 número.</p>

                <fieldset class="mb-3">
                    <legend class="form-label fs-6">Gêneros favoritos <small class="text-muted">(opcional)</small></legend>
                    <div class="gostos-rolagem"><?= seletorGostosHtml() ?></div>
                </fieldset>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="termos" value="1" id="termos">
                    <label class="form-check-label" for="termos">
                        Li e aceito os <a href="termos.php" target="_blank">Termos de Uso e a Política de Privacidade</a>
                    </label>
                    <div class="error" id="termosError"></div>
                </div>

                <div class="error mb-2" id="erroCadastro" role="alert"></div>
                <button class="btn btn-primary btn-auth w-100" id="btnCadastrar">Criar conta <i class="bi bi-arrow-right"></i></button>
            </form>
<?= googleBotaoHtml() ?>

            <p class="auth-foot">Já possui conta? <a href="login.php">Entrar</a></p>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
