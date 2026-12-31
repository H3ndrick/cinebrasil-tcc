<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuario = idUsuarioLogado($conn); // visitante lê o que é público
    $idPost = (int)($_GET["idPost"] ?? 0);

    $post = getPostById($conn, $idPost);
    // post inexistente, comentário ou retido para análise (só o autor e admins veem) → volta
    $bloqueadoPor = idsQueMeBloquearam($conn, $idUsuario); // conteúdo de quem me bloqueou some
    if(!$post || $post["elemento_pai_id"] || in_array((int)$post["usuario_id"], $bloqueadoPor, true) || (isPostRetido($conn, $idPost) && $post["usuario_id"] != $idUsuario && !isAdm($conn, $idUsuario))){
        exigirLoginPagina($conn); // visitante vai ao login, igual para post que não existe: nada é revelado
        irPara("comunidades.php");
        exit();
    }

    $comunidade = getComunidadeById($conn, $post["comunidade_id"]);
    if (!podeVerPost($conn, $post, $idUsuario)) { // comunidade privada ou autor com conta privada que não sigo
        exigirLoginPagina($conn); // pode ser um membro ou seguidor deslogado: entra e volta
        irPara("comunidade.php?id=" . (int)$comunidade["id"]);
        exit();
    }
    $retido = isPostRetido($conn, $idPost); // só o autor e admins chegam aqui: veem, sem agir
    $podeModerar = podeModerarComunidade($conn, $post["comunidade_id"], $idUsuario);
    // comentários retidos só aparecem na aba Retidos de quem modera
    $comentarios = array_values(array_filter(getComentariosByIdElementoPai($conn, $idPost), fn($c) => !isPostRetido($conn, $c["id"]) && !in_array((int)$c["usuario_id"], $bloqueadoPor, true) && podeVerPerfil($conn, $idUsuario, $c["usuario_id"])));
    $scripts = ['assets/js/comunidade/main.js', 'assets/js/comunidade/votosPost.js', 'assets/js/comunidade/ordenar.js', 'assets/js/denunciar.js'];
    if ($idUsuario) $scripts[] = 'assets/js/comunidade/createComentario.js';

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
        <?php exibirPost($conn, $post, $idUsuario, $podeModerar, true, $retido); ?>

        <section class="post-comentarios" id="comentarios">
            <div class="analises-topo">
                <h2 class="secao-rotulo">Comentários <span class="post-qnt"><?= getQntComentarios($conn, $idPost, $idUsuario) ?></span></h2>
                <?php if (count($comentarios) > 1): ?>
                    <div class="analises-abas" role="tablist" aria-label="Ordenar" data-alvo="#lista-comentarios">
                        <button type="button" role="tab" data-ordem="relevantes" aria-selected="true">Mais relevantes</button>
                        <button type="button" role="tab" data-ordem="recentes" aria-selected="false">Recentes</button>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($retido): ?>
                <p class="painel-aviso"><i class="bi bi-hourglass-split"></i> Em revisão pela moderação</p>
            <?php elseif ($idUsuario): ?>
            <form method="post" class="comentar-form" id="formComentario">
                <input type="hidden" name="idElementoPai" value="<?= $idPost ?>">
                <label for="comentario" class="visually-hidden">Comentário</label>
                <textarea name="comentario" id="comentario" class="form-control" rows="2" maxlength="500" placeholder="Escreva um comentário. Use @ para mencionar membros" data-mencoes data-enviar-enter data-comunidade="<?= (int)$post["comunidade_id"] ?>"></textarea>
                <input type="hidden" name="mencoes" value="[]">
                <div class="comentar-rodape">
                    <div class="error" id="comentarioError" role="alert"></div>
                    <span class="feed-contador" id="comentarioContador">500</span>
                    <button class="btn btn-primary" id="btnCriarPublicacao">Comentar</button>
                </div>
            </form>
            <?php else: ?>
                <p class="text-center"><a href="login.php" class="btn btn-pilula btn-primary"><i class="bi bi-chat"></i> Entre para comentar</a></p>
            <?php endif; ?>

            <div id="comentariosConteudo">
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
                            </footer>
                        </div>
                        <?= menuPostHtml($comentario, $autor["username"], $idUsuario, $podeModerar) ?>
                    </article>
                <?php endforeach; ?>
                </div>
            <?php elseif (getQntComentarios($conn, $idPost, $idUsuario)): ?>
                <p class="empty-note">Os comentários desta publicação não estão visíveis para você.</p>
            <?php else: ?>
                <p class="empty-note">Seja o primeiro a comentar.</p>
            <?php endif; ?>
            </div>
        </section>
    </main>
<?= modalDenunciaHtml() ?>
<?php include "includes/fim.php"; ?>
