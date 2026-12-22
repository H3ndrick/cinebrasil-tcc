<?php
    include "includes/functions.php";

    $conn = connect();
    $idLogado = exigirLoginPagina($conn);
    if(!isAdm($conn, $idLogado)){
        header("Location: index.php");
        exit();
    }
    $posts = getTodosPostsRetidos($conn);
    $avaliacoes = getTodasAvaliacoesRetidas($conn);
    $feedRetidos = getTodosFeedRetidos($conn);
    $aba = ['avaliacoes' => 1, 'feed' => 2][$_GET["aba"] ?? ''] ?? 0;
    $scripts = ['assets/js/main.js', 'assets/js/centralAnalises/comentariosRetidos.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-hourglass-split"></i> Comentários retidos</h1>
                
            </div>
        </div>

        <section class="painel retidos-central">
            <nav class="tabs-perfil retidos-abas" id="abasRetidos" aria-label="Tipo de conteúdo retido">
                <a class="categoria-perfil"><i class="bi bi-chat-square-text"></i> Publicações <span class="post-qnt" data-qnt="0"><?= count($posts) ?></span></a>
                <a class="categoria-perfil"><i class="bi bi-star"></i> Avaliações <span class="post-qnt" data-qnt="1"><?= count($avaliacoes) ?></span></a>
                <a class="categoria-perfil"><i class="bi bi-chat-square-text"></i> Feed <span class="post-qnt" data-qnt="2"><?= count($feedRetidos) ?></span></a>
                <span class="tabs-indicador" aria-hidden="true"></span>
            </nav>

            <div class="perfil-janela" id="janelaRetidos" data-aba="<?= $aba ?>">
                <div class="perfil-trilho">
                    <section>
                        <div class="retidos"><?php foreach ($posts as $post) echo retidoHtml($conn, $post, true); ?></div>
                        <p class="empty-note"><i class="bi bi-check2-circle"></i> Nenhuma publicação ou comentário retido.</p>
                    </section>
                    <section>
                        <div class="retidos"><?php foreach ($avaliacoes as $avaliacao) echo avaliacaoRetidaHtml($conn, $avaliacao); ?></div>
                        <p class="empty-note"><i class="bi bi-check2-circle"></i> Nenhuma avaliação retida.</p>
                    </section>
                    <section>
                        <div class="retidos"><?php foreach ($feedRetidos as $p) echo feedRetidoHtml($conn, $p); ?></div>
                        <p class="empty-note"><i class="bi bi-check2-circle"></i> Nenhum post do feed retido.</p>
                    </section>
                </div>
            </div>
        </section>
    </main>
<?php include "includes/fim.php"; ?>
