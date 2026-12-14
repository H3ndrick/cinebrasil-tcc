<?php
    include "includes/functions.php";

    $conn = connect();
    $idLogado = exigirLoginPagina($conn);
    if(!isAdm($conn, $idLogado)){
        header("Location: index.php");
        exit();
    }
    $abertas = array_reverse(getDenuncias($conn, 'aberta'));
    $resolvidas = getDenuncias($conn, 'resolvida');
    $motivos = motivosDenuncia();
    $rotuloAcao = ['descartar' => 'Liberada', 'excluir' => 'Conteúdo excluído', 'suspender' => 'Suspenso 3 dias', 'banir' => 'Banido'];
    $abas = ['usuario' => ['Usuários', 'bi-person'], 'post' => ['Comentários', 'bi-chat-square-text'], 'analise' => ['Avaliações', 'bi-star']];
    $aba = array_search($_GET["aba"] ?? '', array_keys($abas));
    // Recentes: um card por alvo (perfil, comentário ou avaliação), do mais novo ao mais antigo.
    // Por usuário: um card por denunciado, quem tem mais denúncias primeiro
    $porUsuario = ($_GET["ver"] ?? '') === 'usuarios';
    $grupos = array_fill_keys(array_keys($abas), []);
    foreach ($abertas as $d) {
        // posts do feed entram na aba Comentários
        $chave = $porUsuario ? $d["id_denunciado"] : ['usuario' => 'd' . $d["id"], 'post' => 'p' . ($d["id_post"] ?: 'x' . $d["id"]), 'feed' => 'f' . ($d["id_feed"] ?: 'x' . $d["id"]), 'analise' => 'a' . $d["id_filme"] . '-' . $d["id_denunciado"]][$d["tipo"]];
        $grupos[$d["tipo"] === 'feed' ? 'post' : $d["tipo"]][$chave][] = $d;
    }
    if ($porUsuario) foreach ($grupos as &$g) uasort($g, fn($a, $b) => count($b) <=> count($a));
    unset($g);
    $scripts = ['assets/js/main.js', 'assets/js/usuario/denuncias.js'];

    // o que foi denunciado: publicação/comentário ou avaliação, com link para onde está
    function conteudoDenunciadoHtml($d){
        global $conn;
        if ($d["tipo"] === 'feed') {
            if ($d["feed_texto"] === null) return '<p class="denuncia-conteudo removido"><i class="bi bi-trash3"></i> Post já removido</p>';
            return '<a class="denuncia-conteudo" href="perfil.php?id=' . (int)$d["id_denunciado"] . '"><small><i class="bi bi-house"></i> Post no feed</small><p>' . e(mencoesComoTexto($conn, $d["feed_texto"])) . '</p></a>';
        }
        if ($d["tipo"] === 'post') {
            if ($d["post_texto"] === null) return '<p class="denuncia-conteudo removido"><i class="bi bi-trash3"></i> Comentário já removido</p>';
            $texto = mb_strimwidth(trim(html_entity_decode(strip_tags(mencoesComoTexto($conn, $d["post_texto"])))), 0, 260, '…');
            return '<a class="denuncia-conteudo" href="post.php?idPost=' . (int)($d["post_pai"] ?: $d["id_post"]) . '">'
                . '<small><i class="bi bi-chat-square-text"></i> ' . ($d["post_pai"] ? 'Comentário' : 'Publicação') . ' em ' . e($d["comunidade"]) . '</small>'
                . ($d["post_titulo"] !== '' && !$d["post_pai"] ? '<strong>' . e($d["post_titulo"]) . '</strong>' : '')
                . '<p>' . e($texto) . '</p></a>';
        }
        if ($d["analise_nota"] === null) return '<p class="denuncia-conteudo removido"><i class="bi bi-trash3"></i> Avaliação já removida</p>';
        return '<a class="denuncia-conteudo com-capa" href="filme.php?id=' . (int)$d["id_filme"] . '">'
            . '<img src="' . e($d["filme_capa"]) . '" alt="">'
            . '<span><small><i class="bi bi-star"></i> Avaliação de ' . e($d["filme"]) . '</small>' . gerarEstrelas($d["analise_nota"])
            . ($d["analise_texto"] !== '' ? '<p>' . e(mb_strimwidth(mencoesComoTexto($conn, $d["analise_texto"]), 0, 260, '…')) . '</p>' : '') . '</span></a>';
    }

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-flag"></i> Denúncias</h1>
            </div>
        </div>

        <section class="painel retidos-central">
            <nav class="tabs-perfil retidos-abas" id="abasDenuncias" aria-label="Tipo de denúncia">
                <?php foreach ($abas as $tipo => [$rotulo, $icone]): ?>
                    <a class="categoria-perfil"><i class="bi <?= $icone ?>"></i> <?= $rotulo ?> <span class="post-qnt"><?= count(array_filter($abertas, fn($d) => ($d["tipo"] === 'feed' ? 'post' : $d["tipo"]) === $tipo)) ?></span></a>
                <?php endforeach; ?>
                <span class="tabs-indicador" aria-hidden="true"></span>
            </nav>

            <div class="membros-filtro" role="group" aria-label="Agrupar denúncias">
                <a href="denuncias.php" data-ver="" role="button" aria-pressed="<?= $porUsuario ? 'false' : 'true' ?>"><i class="bi bi-clock"></i> Recentes</a>
                <a href="denuncias.php?ver=usuarios" data-ver="usuarios" role="button" aria-pressed="<?= $porUsuario ? 'true' : 'false' ?>"><i class="bi bi-person"></i> Por usuário</a>
            </div>

            <div class="perfil-janela" id="janelaDenuncias" data-aba="<?= (int)$aba ?>">
                <div class="perfil-trilho">
                <?php foreach ($grupos as $tipo => $cards): $conteudo = $tipo !== 'usuario'; ?>
                    <section>
                        <div class="denuncias-lista">
                        <?php foreach ($cards as $lista):
                            $d = $lista[0];
                            $punivel = $d["role_denunciado"] === 'user' && (int)$d["id_denunciado"] !== 1;
                            $bloqueada = bloqueioConta($d); // já suspenso/banido
                            $dados = 'data-id="' . (int)$d["id"] . '" data-nome="' . e($d["denunciado"]) . '" data-tipo="' . $d["tipo"] . '"';
                        ?>
                            <article class="denuncia-card">
                                <div class="denuncia-topo">
                                    <a href="perfil.php?id=<?= (int)$d["id_denunciado"] ?>" class="denuncia-alvo">
                                        <img src="<?= e($d["foto_denunciado"]) ?>" alt="">
                                        <span><strong><?= e($d["denunciado"]) ?></strong><small><?= $porUsuario ? 'última denúncia ' . tempoRelativo($d["criada_em"]) : tempoRelativo($d["criada_em"]) ?></small></span>
                                    </a>
                                    <?php if (count($lista) > 1): ?><span class="badge rounded-pill tag-banido"><?= count($lista) ?> denúncias</span><?php endif; ?>
                                    <?php if ($bloqueada): ?><span class="badge rounded-pill tag-suspenso"><?= $d["banido_em"] ? 'Já banido' : 'Já suspenso' ?></span><?php endif; ?>
                                </div>
                                <?php if ($conteudo && !$porUsuario) echo conteudoDenunciadoHtml($d); ?>
                                <?php foreach ($lista as $item): ?>
                                    <div class="denuncia-item">
                                        <?php if ($conteudo && $porUsuario) echo conteudoDenunciadoHtml($item); ?>
                                        <p class="denuncia-motivo-tag"><i class="bi bi-exclamation-triangle"></i> <?= e($motivos[$item["motivo"]] ?? $item["motivo"]) ?></p>
                                        <small class="text-white-50">por <?= e($item["denunciante"]) ?> · <?= tempoRelativo($item["criada_em"]) ?></small>
                                        <?php if ($porUsuario): ?>
                                            <a href="#" class="denuncia-descartar-um" data-resolver="descartar" data-id="<?= (int)$item["id"] ?>" data-nome="<?= e($item["denunciado"]) ?>" data-tipo="<?= $item["tipo"] ?>" title="OK, liberar"><i class="bi bi-check-lg"></i></a>
                                            <?php if ($conteudo): ?><a href="#" class="denuncia-descartar-um excluir" data-resolver="excluir" data-id="<?= (int)$item["id"] ?>" data-nome="<?= e($item["denunciado"]) ?>" data-tipo="<?= $item["tipo"] ?>" title="Excluir o conteúdo"><i class="bi bi-trash3"></i></a><?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($item["detalhes"] !== ''): ?><blockquote class="denuncia-detalhes"><?= nl2br(e($item["detalhes"])) ?></blockquote><?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <div class="membro-acoes denuncia-acoes">
                                    <?php if (!$porUsuario): ?>
                                        <a href="#" data-resolver="descartar" <?= $dados ?>><i class="bi bi-check-lg"></i> OK</a>
                                        <?php if ($conteudo): ?><a href="#" data-resolver="excluir" <?= $dados ?>><i class="bi bi-trash3"></i> Excluir</a><?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($punivel && !$d["banido_em"]): ?>
                                        <a href="#" data-resolver="suspender" <?= $dados ?>><i class="bi bi-clock-history"></i> Suspender 3 dias</a>
                                        <a href="#" data-resolver="banir" <?= $dados ?>><i class="bi bi-slash-circle"></i> Banir</a>
                                    <?php elseif (!$punivel): ?>
                                        <small class="text-white-50">Admin: tire o cargo em Usuários para punir.</small>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        </div>
                        <p class="empty-note"><i class="bi bi-check2-circle"></i> Nenhuma denúncia aguardando decisão.</p>
                    </section>
                <?php endforeach; ?>
                </div>
            </div>
        </section>

        <?php if ($resolvidas): ?>
        <section class="painel mt-4">
            <div class="painel-titulo"><span>Resolvidas recentemente</span></div>
            <ul class="denuncias-resolvidas">
                <?php foreach ($resolvidas as $d): ?>
                    <li>
                        <a href="perfil.php?id=<?= (int)$d["id_denunciado"] ?>"><?= e($d["denunciado"]) ?></a>
                        <span class="text-white-50">· <?= e($abas[$d["tipo"] === 'feed' ? 'post' : $d["tipo"]][0] ?? '') ?> · <?= e($motivos[$d["motivo"]] ?? $d["motivo"]) ?> · <?= tempoRelativo($d["resolvida_em"]) ?></span>
                        <span class="badge rounded-pill <?= $d["acao"] === 'descartar' ? 'tag-usuario' : ($d["acao"] === 'banir' ? 'tag-banido' : 'tag-suspenso') ?>"><?= e($rotuloAcao[$d["acao"]] ?? $d["acao"]) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
    </main>
<?php include "includes/fim.php"; ?>
