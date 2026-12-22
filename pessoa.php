<?php
include "includes/functions.php";
require_once "includes/conta.php";
$conn = connect();

$idPessoa = (int)($_GET["id"] ?? 0);
// sem cache a página custa chamadas ao TMDb: limite por IP contra quem varre ids
$semCache = !is_file(__DIR__ . "/storage/tmdb/pessoa-$idPessoa-v9.json");
$limitado = $idPessoa > 0 && $semCache && count(tentativasRecentes('pessoa', 60)) >= 30;
if ($idPessoa > 0 && $semCache && !$limitado) registrarTentativa('pessoa', 60);
$pessoa = $idPessoa > 0 && !$limitado ? detalhesPessoa($idPessoa) : null;
// só existe aqui quem está vinculado a filme do CineBrasil (banco do site); os filmes mostrados são os do site
if ($pessoa) {
    $pessoa['filmes'] = filmesDaPessoaNoSite($conn, $idPessoa);
    if (!$pessoa['filmes']) $pessoa = null;
}
$tituloPagina = $pessoa['nome'] ?? 'Artista';
include "includes/head.php";
include "includes/header.php";
?>
<main class="container page">
    <?php if (!$pessoa): ?>
        <p class="empty-note">Esta pessoa não está disponível no CineBrasil. <a href="busca.php?tipo=pessoas">Voltar à busca</a></p>
    <?php else: ?>
        <?php
        $nasc = $pessoa['nascimento'] && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $pessoa['nascimento'], $d) ? $d : null;
        $fim = $pessoa['falecimento'] ? new DateTime($pessoa['falecimento']) : new DateTime();
        $idade = $nasc ? (new DateTime($pessoa['nascimento']))->diff($fim)->y : null;
        $funcao = $pessoa['departamento'] === 'Directing' ? 'Direção' : 'Elenco';
        ?>
        <header class="pessoa-topo"<?= $pessoa['foto'] ? ' style="--foto: url(\'' . urlCss($pessoa['foto']) . '\')"' : '' ?>>
            <?php if ($pessoa['foto']): ?>
                <img src="<?= e($pessoa['foto']) ?>" alt="Foto de <?= e($pessoa['nome']) ?>">
            <?php else: ?>
                <span class="pessoa-sem-foto"><i class="bi bi-person"></i></span>
            <?php endif; ?>
            <div class="pessoa-info">
                <span class="pessoa-funcao"><?= $funcao ?></span>
                <div class="titulo-linha">
                    <h1><?= e($pessoa['nome']) ?></h1>
                    <?= botaoFavoritoHtml('pessoa', $idPessoa, ehFavorito($conn, $idLogadoHeader, 'pessoa', $idPessoa)) ?>
                </div>
                <ul class="pessoa-fatos">
                    <li><i class="bi bi-calendar-event"></i>
                        <?= $nasc ? (int)$d[3] . ' de ' . mb_strtolower(numeroPraMes($d[2])) . ' de ' . (int)$d[1] . ($idade !== null && !$pessoa['falecimento'] ? " · $idade anos" : '') : 'Nascimento não informado' ?></li>
                    <?php if ($pessoa['falecimento']): ?><li><i class="bi bi-hourglass-bottom"></i> Faleceu aos <?= (int)$idade ?> anos</li><?php endif; ?>
                    <?php if ($pessoa['local']): ?><li><i class="bi bi-geo-alt"></i> <?= e($pessoa['local']) ?></li><?php endif; ?>
                    <li><i class="bi bi-film"></i> <?= count($pessoa['filmes']) ?> <?= count($pessoa['filmes']) === 1 ? 'filme brasileiro' : 'filmes brasileiros' ?></li>
                </ul>
                <?php if ($pessoa['biografia']): ?><p class="pessoa-bio" id="pessoaBio"><?= nl2br(e($pessoa['biografia'])) ?></p>
                    <button type="button" class="pessoa-bio-mais" id="pessoaBioMais" aria-controls="pessoaBio" aria-expanded="false" hidden>Mostrar mais</button><?php endif; ?>
            </div>
        </header>

        <div class="analises-topo">
            <div class="analises-abas" role="tablist" aria-label="Ordenar filmes">
                <button type="button" role="tab" data-ordem="popularidade" aria-selected="true">Mais relevantes</button>
                <button type="button" role="tab" data-ordem="data" aria-selected="false">Recentes</button>
            </div>
        </div>
        <?php if (!$pessoa['filmes']): ?>
            <p class="empty-note">Nenhum filme encontrado.</p>
        <?php else: ?>
            <div class="poster-grid mt-3" id="filmesPessoa">
                <?php foreach ($pessoa['filmes'] as $f):
                    $ano = substr($f['data'], 0, 4);
                    $dados = ' data-data="' . e($f['data']) . '" data-popularidade="' . (int)$f['popularidade'] . '"';
                    $conteudo = '<img src="' . e($f['capa']) . '" alt="" loading="lazy"><span class="overlay"><strong>' . e($f['titulo']) . '</strong><small>' . e($ano) . '</small></span>';
                    echo '<a class="poster-container"' . $dados . ' href="filme.php?id=' . (int)$f['id'] . '" aria-label="' . e($f['titulo']) . '">' . $conteudo . '</a>';
                endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php include "includes/footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="assets/js/favoritos.js?v=<?= @filemtime(__DIR__ . '/assets/js/favoritos.js') ?>"></script>
<script>
    // bio longa: "Mostrar mais" só aparece se o texto passa do limite de linhas
    const bio = document.getElementById('pessoaBio'), mais = document.getElementById('pessoaBioMais');
    if (bio && bio.scrollHeight > bio.clientHeight + 1) mais.hidden = false;
    mais?.addEventListener('click', () => {
        const aberta = bio.classList.toggle('aberta');
        mais.textContent = aberta ? 'Mostrar menos' : 'Mostrar mais';
        mais.setAttribute('aria-expanded', aberta);
    });

    // abas: mais relevantes (nº de avaliações no TMDB) / recentes (data de lançamento); sem data vai para o fim
    const grade = document.getElementById('filmesPessoa');
    if (grade) document.querySelectorAll('.analises-abas button').forEach(aba => aba.addEventListener('click', () => {
        const ordem = aba.dataset.ordem;
        document.querySelectorAll('.analises-abas button').forEach(b => b.setAttribute('aria-selected', b === aba));
        const valor = c => ordem === 'data' ? c.dataset.data : parseFloat(c.dataset.popularidade);
        [...grade.children].sort((a, b) => ordem === 'data' ? valor(b).localeCompare(valor(a)) : valor(b) - valor(a)).forEach(c => grade.append(c));
    }));
</script>
</body>
</html>
