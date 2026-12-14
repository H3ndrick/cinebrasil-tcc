<?php
    include "includes/functions.php";

    $conn = connect();
    $eu = exigirLoginPagina($conn);
    $post = getFeedPost($conn, (int)($_GET["id"] ?? 0));
    // post apagado ou de alguém com bloqueio comigo → volta ao início
    if (!$post || bloqueou($conn, $post["autor"], $eu) || bloqueou($conn, $eu, $post["autor"]) || !podeVerPerfil($conn, $eu, $post["autor"])) {
        header("Location: index.php");
        exit();
    }
    $comentarios = getFeedComentarios($conn, $post["id"], $eu);
    $scripts = ['assets/js/denunciar.js', 'assets/js/feed/feed.js', 'assets/js/feed/comentarios.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page page-narrow feed-post-pagina">
        <a href="index.php" class="voltar-link"><i class="bi bi-arrow-left"></i> Início</a>
        <div class="feed-lista" id="feedLista"><?= feedItemHtml($conn, $post, $eu) ?></div>

        <section class="feed-comentarios" id="comentarios">
            <h2><?= count($comentarios) ?> <?= count($comentarios) === 1 ? 'comentário' : 'comentários' ?></h2>
            <form class="feed-comentar" id="feedComentar" data-post="<?= (int)$post["id"] ?>" novalidate>
                <textarea name="texto" class="form-control" rows="2" maxlength="500" placeholder="Escreva um comentário. Use @ para mencionar" aria-label="Comentário" data-mencoes data-enviar-enter required></textarea>
                <input type="hidden" name="mencoes" value="[]">
                <div class="feed-comentar-rodape">
                    <div class="error" id="comentarErro" role="alert"></div>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Comentar</button>
                </div>
            </form>
            <div id="listaComentarios">
                <?php foreach ($comentarios as $c) echo feedComentarioHtml($conn, $c, $eu, $post["autor"]); ?>
            </div>
        </section>
    </main>
    <?= modalDenunciaHtml() ?>
<?php include "includes/fim.php"; ?>
