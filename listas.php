<?php
    include "includes/functions.php";
    include "includes/head.php";
    include "includes/header.php";

    $bloqueadoPor = $idLogadoHeader ? idsQueMeBloquearam($conn, $idLogadoHeader) : [];
    $listas = array_filter(getAllListas($conn), fn($l) => !in_array((int)$l["idCriadorLista"], $bloqueadoPor, true) && podeVerLista($conn, $idLogadoHeader, $l));
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-collection"></i> Listas</h1>
            </div>
        </div>

        <div class="analises-abas mb-3" role="tablist" aria-label="Ordenar" data-alvo=".listas-grid">
            <button type="button" role="tab" data-ordem="relevantes" aria-selected="true">Mais relevantes</button>
            <button type="button" role="tab" data-ordem="recentes" aria-selected="false">Recentes</button>
        </div>

        <div class="listas-grid">
            <?php if ($idLogadoHeader) echo cardCriarListaHtml(); ?>
            <?php foreach ($listas as $lista) echo cardListaHtml($conn, $lista); ?>
        </div>
        <?php if (!$listas && !$idLogadoHeader): ?>
            <p class="empty-note">Nenhuma lista criada ainda.</p>
        <?php endif; ?>
    </main>
<?php $scripts = ['assets/js/comunidade/ordenar.js']; include "includes/fim.php"; ?>
