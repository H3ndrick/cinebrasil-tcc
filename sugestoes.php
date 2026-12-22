<?php
    include "includes/functions.php";

    $conn = connect();
    $idLogado = exigirLoginPagina($conn);
    if (!isAdm($conn, $idLogado)) {
        header("Location: index.php");
        exit();
    }
    $sugestaoSql = "SELECT s.*, u.username, u.foto, f.titulo AS filme_titulo FROM sugestoes s JOIN usuarios u ON u.id = s.id_usuario LEFT JOIN filmes f ON f.id = s.id_filme";
    $abertas = chatSql($conn, "$sugestaoSql WHERE s.status = 'aberta' ORDER BY s.criado_em");
    $resolvidas = chatSql($conn, "$sugestaoSql WHERE s.status <> 'aberta' ORDER BY s.resolvido_em DESC LIMIT 15");
    $daEquipe = chatSql($conn, "SELECT id, titulo, capa, dataDeLancamento FROM filmes WHERE adicionado_por IS NOT NULL ORDER BY id DESC LIMIT 12");
    // reportes abertos agrupados por filme, quem tem mais reportes primeiro
    $reportes = [];
    foreach (chatSql($conn, "SELECT r.*, u.username, u.foto, f.capa FROM reportes_filme r JOIN usuarios u ON u.id = r.id_usuario LEFT JOIN filmes f ON f.id = r.id_filme WHERE r.status = 'aberto' ORDER BY r.criado_em") as $r) $reportes[$r["id_filme"]][] = $r;
    uasort($reportes, fn($a, $b) => count($b) <=> count($a));
    $reportesResolvidos = chatSql($conn, "SELECT id_filme, filme_titulo, acao, MAX(resolvido_em) AS quando, COUNT(*) AS n FROM reportes_filme WHERE status = 'resolvido' GROUP BY id_filme, filme_titulo, acao ORDER BY quando DESC LIMIT 10");
    $motivosReporte = motivosReporteFilme();
    $aba = ['adicionar' => 1, 'reportes' => 2][$_GET["aba"] ?? ''] ?? 0;
    $scripts = ['assets/js/main.js', 'assets/js/filme/creditos.js', 'assets/js/filme/sugestoesAdmin.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-lightbulb"></i> Sugestões e catálogo</h1>
            </div>
        </div>

        <section class="painel retidos-central">
            <nav class="tabs-perfil retidos-abas" id="abasSugestoes" aria-label="Seções">
                <a class="categoria-perfil"><i class="bi bi-lightbulb"></i> Sugestões <span class="post-qnt" id="qntSugestoes"><?= count($abertas) ?></span></a>
                <a class="categoria-perfil"><i class="bi bi-plus-lg"></i> Adicionar filme</a>
                <a class="categoria-perfil"><i class="bi bi-exclamation-triangle"></i> Reportes <span class="post-qnt" id="qntReportes"><?= count($reportes) ?></span></a>
                <span class="tabs-indicador" aria-hidden="true"></span>
            </nav>

            <div class="perfil-janela" id="janelaSugestoes" data-aba="<?= $aba ?>">
                <div class="perfil-trilho">
                    <section>
                        <div class="sugestoes-lista" id="listaSugestoes">
                            <?php foreach ($abertas as $s): ?>
                                <article class="sugestao-card" data-id="<?= (int)$s["id"] ?>" data-titulo="<?= e($s["titulo"]) ?>" data-ano="<?= (int)$s["ano"] ?: '' ?>">
                                    <div class="sugestao-topo">
                                        <span class="sugestao-icone"><i class="bi bi-film"></i></span>
                                        <div>
                                            <strong><?= e($s["titulo"]) ?></strong><?php if ($s["ano"]): ?> <span class="sugestao-ano"><?= (int)$s["ano"] ?></span><?php endif; ?>
                                            <?php if ($s["direcao"]): ?><small>Direção: <?= e($s["direcao"]) ?></small><?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($s["motivo"]): ?><p class="sugestao-motivo">“<?= e($s["motivo"]) ?>”</p><?php endif; ?>
                                    <?php if ($s["link"]): ?><a class="sugestao-link" href="<?= e($s["link"]) ?>" target="_blank" rel="noopener noreferrer nofollow"><i class="bi bi-box-arrow-up-right"></i> <?= e(parse_url($s["link"], PHP_URL_HOST) ?: $s["link"]) ?></a><?php endif; ?>
                                    <div class="sugestao-rodape">
                                        <a href="perfil.php?id=<?= (int)$s["id_usuario"] ?>" class="sugestao-autor"><img src="<?= e($s["foto"]) ?>" alt=""><?= e($s["username"]) ?> · <?= tempoRelativo($s["criado_em"]) ?></a>
                                        <span class="sugestao-acoes">
                                            <button type="button" class="btn btn-pilula btn-neutro btn-sm" data-dispensar>Dispensar</button>
                                            <button type="button" class="btn btn-primary btn-sm" data-atender><i class="bi bi-plus-lg"></i> Adicionar</button>
                                        </span>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <p class="empty-note" id="semSugestoes" <?= $abertas ? 'hidden' : '' ?>><i class="bi bi-check2-circle"></i> Nenhuma sugestão aguardando.</p>

                        <?php if ($resolvidas): ?>
                            <h2 class="secao-rotulo mt-4">Resolvidas recentemente</h2>
                            <ul class="sugestoes-historico">
                                <?php foreach ($resolvidas as $s): ?>
                                    <li>
                                        <span class="sugestao-status <?= $s["status"] ?>"><?= $s["status"] === 'adicionada' ? 'Adicionada' : 'Dispensada' ?></span>
                                        <?php if ($s["id_filme"]): ?><a href="filme.php?id=<?= (int)$s["id_filme"] ?>"><?= e($s["filme_titulo"] ?? $s["titulo"]) ?></a><?php else: ?><span><?= e($s["titulo"]) ?></span><?php endif; ?>
                                        <small>por <?= e($s["username"]) ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>

                    <section>
                        <div class="adicionar-filme">
                            <div class="adicionar-aviso" id="avisoSugestao" hidden><i class="bi bi-lightbulb"></i> <span></span> <button type="button" class="btn-close btn-close-white" aria-label="Cancelar"></button></div>

                            <h2 class="secao-rotulo">Do TMDb</h2>
                            <form class="convidar-busca" id="formBuscaTmdb" role="search">
                                <i class="bi bi-search"></i><input type="search" id="buscaTmdb" class="form-control" maxlength="100" placeholder="Título do filme" autocomplete="off">
                            </form>
                            <ul class="tmdb-resultados" id="resultadosTmdb" aria-live="polite"></ul>

                            <h2 class="secao-rotulo mt-4">À mão</h2>
                            <form id="formManual" class="filme-manual" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-md-8"><label class="form-label" for="manualTitulo">Título</label><input class="form-control" id="manualTitulo" name="titulo" maxlength="255" required></div>
                                    <div class="col-md-4"><label class="form-label" for="manualData">Lançamento</label><input class="form-control" type="date" id="manualData" name="data" required></div>
                                    <div class="col-12"><label class="form-label" for="manualSinopse">Sinopse</label><textarea class="form-control" id="manualSinopse" name="sinopse" rows="3"></textarea></div>
                                    <div class="col-md-6"><?= campoCreditos('Direção', 'direcao', '', false, 'manualDirecao') ?></div>
                                    <div class="col-md-6"><?= campoCreditos('Elenco', 'elenco', '', true, 'manualElenco') ?></div>
                                    <div class="col-md-6"><label class="form-label" for="manualCapa">Capa (pôster)</label><input class="form-control" type="file" id="manualCapa" name="capa" accept=".jpg,.jpeg,.png,.webp" required></div>
                                    <div class="col-md-6"><label class="form-label" for="manualBanner">Banner (opcional)</label><input class="form-control" type="file" id="manualBanner" name="banner" accept=".jpg,.jpeg,.png,.webp"></div>
                                </div>
                                <div class="error mt-2" id="erroManual" role="alert"></div>
                                <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-plus-lg"></i> Adicionar ao catálogo</button>
                            </form>

                            <?php if ($daEquipe): ?>
                                <h2 class="secao-rotulo mt-4">Adicionados pela equipe</h2>
                                <div class="poster-grid"><?php foreach ($daEquipe as $f) echo cardFilme($f); ?></div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section>
                        <div class="sugestoes-lista" id="listaReportes">
                            <?php foreach ($reportes as $idFilme => $lista): $r0 = $lista[0]; ?>
                                <article class="sugestao-card reporte-card" data-id="<?= (int)$idFilme ?>" data-titulo="<?= e($r0["filme_titulo"]) ?>">
                                    <div class="sugestao-topo">
                                        <?php if ($r0["capa"]): ?><img class="reporte-capa" src="<?= e($r0["capa"]) ?>" alt=""><?php endif; ?>
                                        <div>
                                            <a href="filme.php?id=<?= (int)$idFilme ?>"><strong><?= e($r0["filme_titulo"]) ?></strong></a>
                                            <small><?= count($lista) ?> <?= count($lista) > 1 ? 'reportes' : 'reporte' ?></small>
                                        </div>
                                    </div>
                                    <ul class="reporte-itens">
                                        <?php foreach ($lista as $r): ?>
                                            <li>
                                                <strong><?= e($motivosReporte[$r["motivo"]] ?? $r["motivo"]) ?></strong>
                                                <?php if ($r["detalhes"]): ?><p>“<?= e($r["detalhes"]) ?>”</p><?php endif; ?>
                                                <small><a href="perfil.php?id=<?= (int)$r["id_usuario"] ?>"><?= e($r["username"]) ?></a> · <?= tempoRelativo($r["criado_em"]) ?></small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    <div class="sugestao-rodape">
                                        <button type="button" class="btn btn-pilula btn-neutro btn-sm perigo" data-reporte="excluir"><i class="bi bi-trash3"></i> Excluir filme</button>
                                        <span class="sugestao-acoes">
                                            <a class="btn btn-pilula btn-neutro btn-sm" href="filme.php?id=<?= (int)$idFilme ?>#editar"><i class="bi bi-pencil"></i> Editar</a>
                                            <button type="button" class="btn btn-sm btn-ok" data-reporte="ok"><i class="bi bi-check-lg"></i> OK</button>
                                        </span>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <p class="empty-note" id="semReportes" <?= $reportes ? 'hidden' : '' ?>><i class="bi bi-check2-circle"></i> Nenhum filme reportado.</p>

                        <?php if ($reportesResolvidos): ?>
                            <h2 class="secao-rotulo mt-4">Resolvidos recentemente</h2>
                            <ul class="sugestoes-historico">
                                <?php foreach ($reportesResolvidos as $r): ?>
                                    <li>
                                        <span class="sugestao-status <?= $r["acao"] === 'excluido' ? 'dispensada' : 'adicionada' ?>"><?= ['ok' => 'OK', 'editado' => 'Editado', 'excluido' => 'Excluído'][$r["acao"]] ?? $r["acao"] ?></span>
                                        <?php if ($r["acao"] !== 'excluido'): ?><a href="filme.php?id=<?= (int)$r["id_filme"] ?>"><?= e($r["filme_titulo"]) ?></a><?php else: ?><span><?= e($r["filme_titulo"]) ?></span><?php endif; ?>
                                        <small><?= (int)$r["n"] ?> <?= $r["n"] > 1 ? 'reportes' : 'reporte' ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </section>
    </main>
<?php include "includes/fim.php"; ?>
