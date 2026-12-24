<?php
    // Endereço que não existe: o .htaccess manda para cá (menos imagem, script e ws/)
    http_response_code(404);
    include "includes/functions.php";
    $tituloPagina = 'Página não encontrada';
    include "includes/head.php";
    include "includes/header.php";
?>
<main class="container page pagina-404">
    <h1 class="page-title">Página não encontrada</h1>
    <p>O endereço está errado ou a página foi removida.</p>
    <form class="search-form busca-campo" action="busca.php" method="GET" role="search">
        <input type="search" name="q" placeholder="Filme, pessoa, lista ou comunidade" maxlength="100" autocomplete="off" aria-label="Buscar no Cine Brasil" required>
        <button type="submit" aria-label="Pesquisar"><i class="bi bi-search"></i></button>
    </form>
    <nav aria-label="Atalhos">
        <?php foreach ($links as $href => [$rotulo, $icone]): ?>
            <a class="btn btn-pilula btn-neutro" href="<?= $href ?>"><i class="bi bi-<?= $icone ?>" aria-hidden="true"></i><?= $rotulo ?></a>
        <?php endforeach; ?>
    </nav>
</main>
<?php include "includes/fim.php"; ?>
