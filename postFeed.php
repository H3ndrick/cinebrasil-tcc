<?php
    include "includes/functions.php";

    $conn = connect();
    $eu = idUsuarioLogado($conn); // visitante lê o que é público
    $post = getFeedPost($conn, (int)($_GET["id"] ?? 0));
    // post apagado ou de alguém com bloqueio comigo → volta ao início
    if (!$post || $post["retido"] || bloqueou($conn, $post["autor"], $eu) || bloqueou($conn, $eu, $post["autor"]) || !podeVerPerfil($conn, $eu, $post["autor"])) {
        // visitante pode ser um seguidor deslogado: entra e volta. Vale também para post inexistente, para não revelar nada
        if (!$eu) exigirLoginPagina($conn);
        irPara("index.php");
        exit();
    }
    $comentarios = getFeedComentarios($conn, $post["id"], $eu);
    $scripts = ['assets/js/denunciar.js', 'assets/js/feed/feed.js'];
    if ($eu) $scripts[] = 'assets/js/feed/comentarios.js';

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page page-narrow feed-post-pagina">
        <div class="feed-lista" id="feedLista"><?= feedItemHtml($conn, $post, $eu) ?></div>

        <section class="feed-comentarios" id="comentarios">
            <?php $qntComentarios = contarFeedComentarios($conn, $post["id"], $eu); ?>
            <h2><?= $qntComentarios ?> <?= $qntComentarios === 1 ? 'comentário' : 'comentários' ?></h2>
            <?php if ($eu): ?>
            <form class="feed-comentar" id="feedComentar" data-post="<?= (int)$post["id"] ?>" novalidate>
                <textarea name="texto" class="form-control" rows="2" maxlength="500" placeholder="Escreva um comentário. Use @ para mencionar" aria-label="Comentário" data-mencoes data-enviar-enter required></textarea>
                <input type="hidden" name="mencoes" value="[]">
                <div class="feed-comentar-rodape">
                    <div class="error" id="comentarErro" role="alert"></div>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Comentar</button>
                </div>
            </form>
            <?php else: ?>
                <p class="text-center"><a href="login.php" class="btn btn-pilula btn-primary"><i class="bi bi-chat"></i> Entre para comentar</a></p>
            <?php endif; ?>
            <div id="listaComentarios" class="limitada">
                <?php foreach ($comentarios as $c) echo feedComentarioHtml($conn, $c, $eu, $post["autor"]); ?>
            </div>
        </section>
    </main>
    <?= modalDenunciaHtml() ?>
<?php include "includes/fim.php"; ?>
