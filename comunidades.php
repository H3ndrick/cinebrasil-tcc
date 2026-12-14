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
<?php include "includes/fim.php"; ?>
