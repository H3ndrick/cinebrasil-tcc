<?php
    include "includes/functions.php";
    include "includes/head.php";
    include "includes/header.php";

    // fundo rotativo: 6 filmes sorteados, com o backdrop em alta resolução do TMDb
    $destaques = getAllFilmes($conn);
    shuffle($destaques);
    $destaques = array_slice($destaques, 0, 6);
    foreach ($destaques as &$filme) $filme['fundo'] = backdropFilme($filme);
    unset($filme);

    if ($idLogadoHeader) {
        $eu = getUsuarioById($conn, $idLogadoHeader);
        $feed = getFeed($conn, $idLogadoHeader);
    }

    $recursos = [
        ['listas.php', 'assets/img/landing-page/capas-landing.png', '', 'Criar listas', 'Organize seus filmes favoritos em listas personalizadas.'],
        ['comunidades.php', 'assets/img/landing-page/icon-group.png', 'feature-img', 'Participar de comunidades', 'Converse com outros fãs sobre o que você assistiu.'],
        ['filmes.php', 'assets/img/landing-page/icon-text.png', 'feature-img', 'Fazer análises', 'Dê sua nota e escreva o que achou.'],
    ];
?>
<?php if ($idLogadoHeader): ?>
    <!-- a troca de filmes da página inicial, como fundo do topo do feed -->
    <div class="feed-fundo hero-slides" aria-hidden="true">
        <?php foreach ($destaques as $i => $filme): ?>
            <div class="hero-slide<?= $i === 0 ? ' ativo' : '' ?>" style="--fundo-sm: url('<?= urlCss($filme['fundo']['sm']) ?>'); --fundo-lg: url('<?= urlCss($filme['fundo']['lg']) ?>')"></div>
        <?php endforeach; ?>
    </div>
    <main class="container page feed-pagina">
        <div class="feed-grade">
            <div class="feed-principal">
                <div class="hero-legenda feed-destaque">
                    <?php foreach ($destaques as $i => $filme): ?>
                        <a href="filme.php?id=<?= (int)$filme['id'] ?>" class="<?= $i === 0 ? 'ativo' : '' ?>"><small>Em destaque</small><strong><?= e($filme['titulo']) ?></strong></a>
                    <?php endforeach; ?>
                </div>

                <form class="feed-novo" id="feedNovo" novalidate>
                    <img class="feed-avatar" src="<?= e($eu['foto']) ?>" alt="">
                    <div class="feed-novo-corpo">
                        <div class="feed-escrever">
                            <textarea id="feedTexto" maxlength="500" rows="2" placeholder="O que você assistiu? Use @ para mencionar pessoas, filmes, comunidades e listas" aria-label="Novo post" data-mencoes data-enviar-enter></textarea>
                            <input type="hidden" name="mencoes" value="[]">
                        </div>
                        <div class="feed-previa" id="feedPrevia" hidden></div>
                        <div class="feed-novo-rodape">
                            <label class="feed-acao" title="Imagem ou vídeo"><input type="file" id="feedMidia" accept="image/png,image/jpeg,image/webp,image/gif,video/mp4,video/webm" hidden><i class="bi bi-image"></i><span class="feed-novo-rotulo">Mídia</span></label>
                            <button type="button" class="feed-acao" id="feedArroba" title="Mencionar" aria-label="Mencionar"><i class="bi bi-at"></i><span class="feed-novo-rotulo">Mencionar</span></button>
                            <span class="feed-contador" id="feedContador">500</span>
                            <button type="submit" class="btn btn-primary btn-sm px-3" id="feedPublicar">Publicar</button>
                        </div>
                        <div class="error" id="feedErro" role="alert"></div>
                    </div>
                </form>

                <div class="feed-lista" id="feedLista">
                    <?php foreach ($feed as $item) echo feedItemHtml($conn, $item, $idLogadoHeader); ?>
                </div>
                <?php if (!$feed): ?>
                    <p class="empty-note" id="feedVazio">Seu feed está vazio. Siga pessoas e entre em comunidades para ver o que elas publicam.</p>
                <?php else: // escondido se veio tudo; o feed.js mostra de novo no celular, que exibe menos ?>
                    <button type="button" class="btn btn-outline-light btn-sm d-block mx-auto mt-3<?= count($feed) < FEED_PAGINA ? ' hidden' : '' ?>" id="feedMais">Carregar mais</button>
                <?php endif; ?>
            </div>

            <aside class="feed-lateral">
                <?php $watch = getWatchlist($conn, $idLogadoHeader); shuffle($watch); $watch = array_slice($watch, 0, 12); ?>
                <?php if ($watch): ?>
                <section class="feed-bloco">
                    <h2>Que tal hoje?</h2>
                    <div class="feed-sorteio" id="feedSorteio" data-filmes="<?= e(json_encode(array_map(fn($f) => ['id' => (int)$f['id'], 'titulo' => $f['titulo'], 'capa' => $f['capa']], $watch))) ?>">
                        <a href="filme.php?id=<?= (int)$watch[0]['id'] ?>"><img src="<?= e($watch[0]['capa']) ?>" alt=""><strong><?= e($watch[0]['titulo']) ?></strong></a>
                        <?php if (count($watch) > 1): ?><button type="button" class="feed-acao" id="feedSortear"><i class="bi bi-shuffle"></i> Sortear outro da watchlist</button><?php endif; ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php
                [$alta, $dias] = emAlta($conn);
                $rankings = [
                    'mencoes' => ['Menções', $alta, fn($f) => (int)$f['n'] . ($f['n'] > 1 ? ' menções ' : ' menção ') . ($dias === 7 ? 'esta semana' : 'este mês')],
                    'avaliados' => ['Avaliações', rankingAvaliacoes($conn, false), fn($f) => (int)$f['n'] . ($f['n'] > 1 ? ' avaliações' : ' avaliação') . ' · ★ ' . $f['media']],
                    'nota' => ['Nota', rankingAvaliacoes($conn, true), fn($f) => '★ ' . $f['media'] . ' de média · ' . (int)$f['n'] . ' avaliações'],
                ];
                $rankings = array_filter($rankings, fn($r) => $r[1]);
                if ($rankings): $primeiro = array_key_first($rankings);
                ?>
                <section class="feed-bloco">
                    <h2>Em alta no CineBrasil</h2>
                    <div class="ranking-abas" role="tablist">
                        <?php foreach ($rankings as $chave => [$rotulo]): ?>
                            <button type="button" role="tab" aria-selected="<?= $chave === $primeiro ? 'true' : 'false' ?>" data-ranking="<?= $chave ?>"><?= $rotulo ?></button>
                        <?php endforeach; ?>
                    </div>
                    <?php foreach ($rankings as $chave => [, $filmes, $legenda]): ?>
                    <ol class="feed-ranking" id="ranking-<?= $chave ?>" <?= $chave === $primeiro ? '' : 'hidden' ?>>
                        <?php foreach ($filmes as $i => $f): ?>
                            <li><a href="filme.php?id=<?= (int)$f['id'] ?>"><span class="feed-ranking-pos"><?= $i + 1 ?></span><img src="<?= e($f['capa']) ?>" alt=""><span><strong><?= e($f['titulo']) ?></strong><small><?= e($legenda($f)) ?></small></span></a></li>
                        <?php endforeach; ?>
                    </ol>
                    <?php endforeach; ?>
                    <script>
                    document.querySelector('.ranking-abas').addEventListener('click', e => {
                        const b = e.target.closest('[data-ranking]');
                        if (!b) return;
                        document.querySelectorAll('.ranking-abas [data-ranking]').forEach(x => {
                            x.setAttribute('aria-selected', x === b);
                            document.getElementById('ranking-' + x.dataset.ranking).hidden = x !== b;
                        });
                    });
                    </script>
                </section>
                <?php endif; ?>

                <?php if ($gente = quemSeguir($conn, $idLogadoHeader)): ?>
                <section class="feed-bloco">
                    <h2>Quem seguir</h2>
                    <ul class="feed-pessoas">
                        <?php foreach ($gente as $u): ?>
                            <li><a href="perfil.php?id=<?= (int)$u['id'] ?>"><img src="<?= e($u['foto']) ?>" alt=""><span><strong><?= e($u['username']) ?></strong><small><?= $u['em_comum'] ? (int)$u['em_comum'] . ' em comum' : (int)$u['seguidores'] . ' seguidores' ?></small></span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endif; ?>

                <?php $num = meusNumeros($conn, $idLogadoHeader); ?>
                <section class="feed-bloco">
                    <h2>Seu cinema</h2>
                    <dl class="feed-numeros">
                        <div><dt>Avaliações</dt><dd><?= $num['avaliacoes'] ?></dd></div>
                        <div><dt>Nota média</dt><dd><?= $num['media'] !== null ? number_format($num['media'], 1, ',', '') : '–' ?></dd></div>
                        <div><dt>Gênero favorito</dt><dd><?= e($num['genero'] ?? '–') ?></dd></div>
                        <div><dt>Saldo de votos</dt><dd><?= $num['saldo'] > 0 ? '+' : '' ?><?= $num['saldo'] ?></dd></div>
                    </dl>
                </section>

                <?php if ($historia = nestaSemanaNaHistoria($conn)): ?>
                <section class="feed-bloco">
                    <h2>Nesta semana na história</h2>
                    <ul class="feed-pessoas">
                        <?php foreach ($historia as $f): ?>
                            <li><a href="filme.php?id=<?= (int)$f['id'] ?>"><img class="poster" src="<?= e($f['capa']) ?>" alt=""><span><strong><?= e($f['titulo']) ?></strong><small>Lançado há <?= (int)$f['anos'] ?> <?= $f['anos'] == 1 ? 'ano' : 'anos' ?>, em <?= date('d/m/Y', strtotime($f['dataDeLancamento'])) ?></small></span></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endif; ?>
                <section class="feed-bloco feed-sugerir">
                    <h2>Falta algum filme?</h2>
                    <button type="button" class="btn btn-pilula btn-neutro w-100" data-bs-toggle="modal" data-bs-target="#modalSugerir"><i class="bi bi-lightbulb"></i> Sugerir um filme</button>
                </section>
            </aside>
        </div>
    </main>
    <?= modalDenunciaHtml() ?>
    <div class="modal fade" id="modalSugerir" tabindex="-1" aria-labelledby="modalSugerirTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="formSugerir">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalSugerirTitulo">Sugerir um filme</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body" id="sugerirCorpo">
                    <div class="row g-3">
                        <div class="col-8"><label class="form-label" for="sugTitulo">Título</label><input class="form-control" id="sugTitulo" name="titulo" maxlength="150" required></div>
                        <div class="col-4"><label class="form-label" for="sugAno">Ano</label><input class="form-control" type="number" id="sugAno" name="ano" min="1895" max="<?= date('Y') + 2 ?>"></div>
                        <div class="col-12"><label class="form-label" for="sugDirecao">Direção</label><input class="form-control" id="sugDirecao" name="direcao" maxlength="120"></div>
                        <div class="col-12"><label class="form-label" for="sugLink">Link (TMDb, IMDb, Letterboxd…)</label><input class="form-control" type="url" id="sugLink" name="link" maxlength="255" placeholder="https://"></div>
                        <div class="col-12"><label class="form-label" for="sugMotivo">Por que ele deveria entrar?</label><textarea class="form-control" id="sugMotivo" name="motivo" rows="3" maxlength="500"></textarea></div>
                    </div>
                    <div class="error mt-2" id="sugErro" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pilula btn-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar sugestão</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    document.getElementById('formSugerir').addEventListener('submit', async e => {
        e.preventDefault();
        const form = e.target, dados = new FormData(form);
        dados.append('acao', 'enviar');
        const r = await (await fetch('ws/feed/wsSugestao.php', { method: 'POST', body: dados })).json();
        if (!r.sucess) return document.getElementById('sugErro').textContent = r.mensagem;
        form.reset();
        document.getElementById('sugErro').textContent = '';
        document.getElementById('sugerirCorpo').insertAdjacentHTML('afterbegin', '<p class="alert alert-success py-2" id="sugOk"><i class="bi bi-check2-circle"></i> Sugestão enviada. Você recebe uma notificação se ela entrar no catálogo.</p>');
        setTimeout(() => { bootstrap.Modal.getInstance('#modalSugerir').hide(); document.getElementById('sugOk')?.remove(); }, 1800);
    });
    </script>
    <?php $scripts = ['assets/js/denunciar.js', 'assets/js/feed/feed.js']; ?>
<?php else: ?>
    <main>
        <section class="home-hero">
            <div class="hero-slides" aria-hidden="true">
                <?php foreach ($destaques as $i => $filme): ?>
                    <div class="hero-slide<?= $i === 0 ? ' ativo' : '' ?>" style="--fundo-sm: url('<?= urlCss($filme['fundo']['sm']) ?>'); --fundo-lg: url('<?= urlCss($filme['fundo']['lg']) ?>')"></div>
                <?php endforeach; ?>
            </div>
            <div class="container hero-conteudo">
                <h1>Cine Brasil</h1>
                <p>Indique, salve e avalie seus filmes nacionais favoritos.</p>
                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <?php if (!$idLogadoHeader): ?>
                        <a href="cadastro.php" class="btn btn-primary btn-lg">Criar conta</a>
                        <a href="login.php" class="btn btn-outline-light btn-lg">Entrar</a>
                    <?php else: ?>
                        <a href="filmes.php" class="btn btn-primary btn-lg">Explorar filmes</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($destaques): ?>
                <div class="container hero-legenda">
                    <?php foreach ($destaques as $i => $filme): ?>
                        <a href="filme.php?id=<?= (int)$filme['id'] ?>" class="<?= $i === 0 ? 'ativo' : '' ?>"><i class="bi bi-play-circle"></i> <?= e($filme['titulo']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="container page-section">
            <div class="row g-4">
                <?php foreach ($recursos as [$href, $img, $classeImg, $titulo, $texto]): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <a href="<?= $href ?>" class="feature-card">
                            <span class="feature-icon"><img src="<?= $img ?>" alt="" class="<?= $classeImg ?>"></span>
                            <h2 class="feature-title"><?= $titulo ?></h2>
                            <p class="feature-description"><?= $texto ?></p>
                            <span class="feature-link">Ver <i class="bi bi-arrow-right"></i></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="container page-section">
            <div class="card-soft app-cta so-navegador">
                <div>
                    <h2 class="mb-0">Cine Brasil no seu celular</h2>
                </div>
                <a href="app.php" class="btn btn-outline-light"><i class="bi bi-phone"></i> Instalar app</a>
            </div>
        </section>
    </main>
<?php endif; ?>
    <script>
        // troca a foto de fundo (e a legenda) a cada 5 segundos, em transição gradual
        (() => {
            const slides = document.querySelectorAll('.hero-slide');
            const legendas = document.querySelectorAll('.hero-legenda a');
            if (slides.length < 2) return;
            let atual = 0;
            setInterval(() => {
                slides[atual].classList.remove('ativo');
                legendas[atual]?.classList.remove('ativo');
                atual = (atual + 1) % slides.length;
                slides[atual].classList.add('ativo');
                legendas[atual]?.classList.add('ativo');
            }, 5000);
        })();
    </script>
<?php include "includes/fim.php"; ?>
