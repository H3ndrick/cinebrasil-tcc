<?php
    include "includes/functions.php";
    include "includes/head.php";
    include "includes/header.php";

    $comunidades = getAllComunidades($conn);
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-people"></i> Comunidades</h1>
            </div>
        </div>

        <div class="analises-abas mb-3" role="tablist" aria-label="Ordenar" data-alvo=".comu-grid">
            <button type="button" role="tab" data-ordem="relevantes" aria-selected="true">Mais relevantes</button>
            <button type="button" role="tab" data-ordem="recentes" aria-selected="false">Recentes</button>
        </div>
            <div class="comu-grid">
                <a class="comu-card comu-criar" href="cadastroComunidades.php">
                    <div class="comu-body">
                        <span class="comu-avatar comu-criar-icone"><i class="bi bi-plus-lg"></i></span>
                        <div class="comu-text">
                            <h2>Criar comunidade</h2>
                        </div>
                    </div>
                </a>
                <?php foreach ($comunidades as $comunidade) echo cardComunidadeHtml($conn, $comunidade); ?>
            </div>
    </main>
<?php $scripts = ['assets/js/comunidade/ordenar.js']; include "includes/fim.php"; ?>
