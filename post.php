<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuario = exigirLoginPagina($conn);
    $idPost = (int)($_GET["idPost"] ?? 0);

    $post = getPostById($conn, $idPost);
    // post inexistente, comentário ou retido para análise (só o autor e admins veem) → volta
    $bloqueadoPor = idsQueMeBloquearam($conn, $idUsuario); // conteúdo de quem me bloqueou some
    if(!$post || $post["elemento_pai_id"] || in_array((int)$post["usuario_id"], $bloqueadoPor, true) || (isPostRetido($conn, $idPost) && $post["usuario_id"] != $idUsuario && !isAdm($conn, $idUsuario))){
        header("Location: comunidades.php");
        exit();
    }

    $comunidade = getComunidadeById($conn, $post["comunidade_id"]);
    if (!podeVerPost($conn, $post, $idUsuario)) { // comunidade privada ou autor com conta privada que não sigo
        header("Location: comunidade.php?id=" . (int)$comunidade["id"]);
        exit();
    }
    $podeModerar = podeModerarComunidade($conn, $post["comunidade_id"], $idUsuario);
    // comentários retidos só aparecem na aba Retidos de quem modera
    $comentarios = array_values(array_filter(getComentariosByIdElementoPai($conn, $idPost), fn($c) => !isPostRetido($conn, $c["id"]) && !in_array((int)$c["usuario_id"], $bloqueadoPor, true) && podeVerPerfil($conn, $idUsuario, $c["usuario_id"])));
    $scripts = ['assets/js/comunidade/main.js', 'assets/js/comunidade/votosPost.js', 'assets/js/comunidade/ordenar.js', 'assets/js/comunidade/createComentario.js', 'assets/js/comunidade/deletePost.js', 'assets/js/denunciar.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page post-pagina">
        <a href="comunidade.php?id=<?= (int)$comunidade["id"] ?>" class="comu-chip">
            <img src="<?= e($comunidade["capa"]) ?>" alt="">
            <span><small>Comunidade</small><?= e($comunidade["titulo"]) ?></span>
            <i class="bi bi-chevron-right"></i>
        </a>

        <input type="hidden" id="idComunidadeInput" value="<?= (int)$comunidade["id"] ?>">
        <?php exibirPost($conn, $post, $idUsuario, $podeModerar, true); ?>

        <section class="post-comentarios" id="comentarios">
            <div class="analises-topo">
                <h2 class="secao-rotulo">Comentários <span class="post-qnt"><?= count($comentarios) ?></span></h2>
                <?php if (count($comentarios) > 1): ?>
                    <div class="analises-abas" role="tablist" aria-label="Ordenar" data-alvo="#lista-comentarios">
                        <button type="button" role="tab" data-ordem="relevantes" aria-selected="true">Mais relevantes</button>
                        <button type="button" role="tab" data-ordem="recentes" aria-selected="false">Recentes</button>
                    </div>
                <?php endif; ?>
            </div>

            <form method="post" class="comentar-form" id="formComentario">
                <input type="hidden" name="idElementoPai" value="<?= $idPost ?>">
                <label for="comentario" class="visually-hidden">Comentário</label>
                <textarea name="comentario" id="comentario" class="form-control" rows="2" placeholder="Escreva um comentário. Use @ para mencionar membros" data-mencoes data-enviar-enter data-comunidade="<?= (int)$post["comunidade_id"] ?>"></textarea>
                <input type="hidden" name="mencoes" value="[]">
                <div class="comentar-rodape">
                    <div class="error" id="comentarioError" role="alert"></div>
                    <button class="btn btn-primary" id="btnCriarPublicacao">Comentar</button>
                </div>
            </form>

            <?php if ($comentarios): ?>
                <div id="lista-comentarios" class="limitada">
                <?php foreach ($comentarios as $comentario): $autor = getUsuarioById($conn, $comentario["usuario_id"]); [$up, $down, $meu] = getVotosPost($conn, $comentario["id"], $idUsuario); ?>
                    <article class="analise-item" id="containerPost-<?= (int)$comentario["id"] ?>" data-post-id="<?= (int)$comentario["id"] ?>" data-data="<?= e($comentario["data_hora"]) ?>">
                        <a href="perfil.php?id=<?= (int)$autor["id"] ?>"><img src="<?= e($autor["foto"]) ?>" alt="" class="analise-avatar"></a>
                        <div class="analise-corpo">
                            <header>
                                <a href="perfil.php?id=<?= (int)$autor["id"] ?>" class="<?= trim(classeMeu($autor["id"], $idUsuario)) ?>"><?= e($autor["username"]) . seloHtml($autor["id"]) ?></a>
                                <time datetime="<?= e($comentario["data_hora"]) ?>"><?= tempoRelativo($comentario["data_hora"]) ?></time>
                            </header>
                            <div class="post-conteudo recolhivel"><?= mencoesParaLinks($conn, sanitizeHtml($comentario["comentario"])) ?></div>
                            <footer>
                                <?= votosPostHtml($comentario["id"], $up, $down, $meu) ?>
                                <?php if ($comentario["usuario_id"] == $idUsuario): ?>
                                    <button type="button" class="post-acao perigo" onclick="deletePost(<?= (int)$comentario["id"] ?>)"><i class="bi bi-trash3"></i> Excluir</button>
                                <?php endif; ?>
                                <?php if ($podeModerar): ?>
                                    <button type="button" class="post-acao" data-action="reterPost"><i class="bi bi-eye-slash"></i> Reter</button>
                                <?php endif; ?>
                                <?php if ($comentario["usuario_id"] != $idUsuario) echo botaoDenunciarPost($comentario["id"], $autor["username"]); ?>
                            </footer>
                        </div>
                    </article>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Seja o primeiro a comentar.</p>
            <?php endif; ?>
        </section>
    </main>
<?= modalDenunciaHtml() ?>
<?php include "includes/fim.php"; ?>
