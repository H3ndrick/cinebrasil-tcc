<?php
include "includes/functions.php";
include "includes/head.php";
include "includes/header.php";

$q = is_string($_GET["q"] ?? null) ? mb_substr(trim($_GET["q"]), 0, 100) : ''; // ?q[]=x chega como lista
$tipos = ['filmes' => ['Filmes', 'camera-reels'], 'usuarios' => ['Usuários', 'person'], 'listas' => ['Listas', 'collection'], 'comunidades' => ['Comunidades', 'people'], 'pessoas' => ['Elenco e direção', 'person-video3']];
$tipo = is_string($_GET["tipo"] ?? null) && isset($tipos[$_GET["tipo"]]) ? $_GET["tipo"] : 'filmes';

$resultados = ['filmes' => null];
$pessoasFalhou = false;
if ($q !== '') {
    if ($tipo === 'pessoas') { // a busca no TMDb só roda na aba de pessoas
        $achouPessoas = tmdbGet('search/person', ['query' => $q]);
        $pessoasFalhou = !isset($achouPessoas['results']);
        // só quem está vinculado a filme do CineBrasil (a busca no TMDb só acha a pessoa; quem decide é o banco do site)
        $candidatas = array_filter($achouPessoas['results'] ?? [], fn($p) => in_array($p['known_for_department'] ?? '', ['Acting', 'Directing']));
        $resultados['pessoas'] = array_values(array_filter(array_slice($candidatas, 0, 12), fn($p) => filmesDaPessoaNoSite($conn, (int)$p['id'])));
    }
    $meBloquearam = $idLogadoHeader ? idsQueMeBloquearam($conn, $idLogadoHeader) : [];
    $semQuemMeBloqueou = fn($lista, $campo) => array_values(array_filter($lista, fn($x) => !in_array((int)$x[$campo], $meBloquearam, true)));
    // só administradores também encontram pelo e-mail (o endereço não aparece no resultado)
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $achouUsuarios = $isAdmHeader
        ? chatSql($conn, "SELECT * FROM usuarios WHERE (username LIKE ? OR email LIKE ?) AND banido_em IS NULL ORDER BY username LIMIT 60", "ss", $like, $like)
        : buscarNaTabela($conn, "SELECT * FROM usuarios WHERE username LIKE ? AND banido_em IS NULL ORDER BY username LIMIT 60", $q);
    $resultados['usuarios'] = $semQuemMeBloqueou($achouUsuarios, 'id');
    $resultados['listas'] = $semQuemMeBloqueou(buscarNaTabela($conn, "SELECT id, titulo, descricao, idCriadorLista, watchlist_de FROM listas l WHERE titulo LIKE ? AND watchlist_de IS NULL AND (privada = 0 OR idCriadorLista = " . (int)$idLogadoHeader . ") AND " . sqlPerfilVisivel('l.idCriadorLista', $idLogadoHeader) . " LIMIT 60", $q), 'idCriadorLista');
    $resultados['comunidades'] = buscarNaTabela($conn, "SELECT id, titulo, descricao, criador_id, capa, banner, privada FROM comunidades WHERE titulo LIKE ? LIMIT 60", $q);
}
?>
<main class="container page">
    <div class="page-head"><h1 class="page-title"><?= $q !== '' ? 'Resultados para “' . e($q) . '”' : 'Buscar' ?></h1></div>

    <!-- celular e tablet: o campo do topo fica dentro do menu, então a página tem o seu -->
    <form class="search-form busca-campo d-lg-none" action="busca.php" method="GET" role="search">
        <input type="hidden" name="tipo" value="<?= $tipo ?>">
        <input type="search" name="q" placeholder="Filme, pessoa, lista ou comunidade" maxlength="100" autocomplete="off" aria-label="Buscar no Cine Brasil" value="<?= e($q) ?>" required<?= $q === '' ? ' autofocus' : '' ?>>
        <button type="submit" aria-label="Pesquisar"><i class="bi bi-search"></i></button>
    </form>

    <nav class="busca-abas" aria-label="Tipo de resultado">
        <?php foreach ($tipos as $chave => [$rotulo, $icone]): ?>
            <a href="busca.php?tipo=<?= $chave ?>&q=<?= urlencode($q) ?>" class="<?= $tipo === $chave ? 'ativa' : '' ?>"<?= $tipo === $chave ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-<?= $icone ?>"></i> <?= $rotulo ?>
                <?php if (isset($resultados[$chave])): ?><span class="post-qnt"><?= count($resultados[$chave]) ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <p class="visually-hidden" id="buscaAviso" aria-live="polite"></p>
    <!-- busca.js troca o que está aqui dentro conforme a digitação -->
    <div id="buscaResultado">
    <?php if ($q === ''): ?>
        <p class="empty-note">Procure por filme, usuário, lista, comunidade ou artista.</p>
    <?php elseif ($tipo === 'filmes'): ?>
        <noscript><p class="empty-note">Ative o JavaScript para buscar filmes.</p></noscript>
        <script>document.getElementById('buscaResultado').innerHTML = esqueletoTrecho('filmes');</script>
    <?php elseif ($pessoasFalhou): ?>
        <div class="empty-note"><p>Não foi possível buscar agora.</p><a class="btn btn-pilula btn-neutro" href="busca.php?tipo=pessoas&q=<?= urlencode($q) ?>" data-tentar>Tentar de novo</a></div>
    <?php elseif (!$resultados[$tipo]): ?>
        <p class="empty-note">Nada encontrado.</p>
    <?php elseif ($tipo === 'pessoas'): ?>
        <div class="pessoas-grid">
            <?php foreach ($resultados['pessoas'] as $p): ?>
                <a class="pessoa-card" href="<?= e(urlPessoa($p['id'], $p['name'])) ?>">
                    <?php if (!empty($p['profile_path'])): ?>
                        <img src="https://image.tmdb.org/t/p/w185<?= e($p['profile_path']) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="pessoa-sem-foto"><i class="bi bi-person"></i></span>
                    <?php endif; ?>
                    <strong><?= e($p['name']) ?></strong>
                    <small><?= $p['known_for_department'] === 'Directing' ? 'Direção' : 'Atuação' ?></small>
                </a>
            <?php endforeach; ?>
        </div>
    <?php elseif ($tipo === 'usuarios'): ?>
        <div class="usuarios-grid">
            <?php foreach ($resultados['usuarios'] as $u) {
                $acao = $idLogadoHeader && bloqueou($conn, $idLogadoHeader, $u["id"]) ? '<span class="usuario-card-voce"><i class="bi bi-slash-circle"></i> Você bloqueou</span>' : '';
                echo cardUsuarioHtml($conn, $u, $idLogadoHeader, $acao);
            } ?>
        </div>
    <?php elseif ($tipo === 'listas'): ?>
        <div class="listas-grid"><?php foreach ($resultados['listas'] as $l) echo cardListaHtml($conn, $l); ?></div>
    <?php else: ?>
        <div class="comu-grid"><?php foreach ($resultados['comunidades'] as $c) echo cardComunidadeHtml($conn, $c); ?></div>
    <?php endif; ?>
    </div>
</main>

<?php include "includes/footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="assets/js/filme/createFilme.js"></script>
<script src="assets/js/cards.js?v=<?= @filemtime(__DIR__ . '/assets/js/cards.js') ?>"></script>
<script src="assets/js/busca.js?v=<?= @filemtime(__DIR__ . '/assets/js/busca.js') ?>"></script>
</body>
</html>
