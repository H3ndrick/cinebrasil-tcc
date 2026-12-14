<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="index.php" class="footer-logo">
                <img src="assets/img/logo-icone.png" alt="" width="36" height="33">
                <span>Cine Brasil</span>
            </a>
            <a href="app.php" class="btn btn-outline-light btn-sm"><i class="bi bi-phone"></i> Baixar o app</a>
        </div>

        <nav class="footer-col" aria-label="Explorar">
            <h3>Explorar</h3>
            <a href="filmes.php">Filmes</a>
            <a href="comunidades.php">Comunidades</a>
            <a href="listas.php">Listas</a>
        </nav>

        <nav class="footer-col" aria-label="Conta">
            <h3>Conta</h3>
            <?php if (!empty($idLogadoHeader)): ?>
                <a href="perfil.php">Meu perfil</a>
                <a href="editarPerfil.php">Configurações</a>
            <?php else: ?>
                <a href="login.php">Entrar</a>
                <a href="cadastro.php">Criar conta</a>
            <?php endif; ?>
        </nav>

        <nav class="footer-col" aria-label="Sobre">
            <h3>Sobre</h3>
            <a href="termos.php">Termos e privacidade</a>
            <a href="https://www.themoviedb.org/" target="_blank" rel="noopener">Dados do TMDb</a>
        </nav>
    </div>

    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> Cine Brasil</span>
        <span>Feito com cinema nacional 🇧🇷</span>
    </div>
</footer>
