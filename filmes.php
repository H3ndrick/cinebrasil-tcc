<?php
include "includes/functions.php";

// busca antiga (?query=) agora vive na busca geral
if (isset($_GET["query"])) {
    header("Location: busca.php?tipo=filmes&q=" . urlencode($_GET["query"]));
    exit();
}

include "includes/head.php";
include "includes/header.php";

$fileiras = ($idLogadoHeader ? [['para=voce', 'Para você', 'voce']] : []);
$fileiras[] = ['', 'Em alta', 'alta'];
$fileiras[] = ['lancamentos=1', 'Últimos lançamentos', 'lancamentos'];

if (chatSql($conn, "SELECT 1 FROM filmes WHERE adicionado_por IS NOT NULL LIMIT 1")) $fileiras[] = ['equipe=1', 'Adicionados pela equipe', 'equipe'];
foreach (GENEROS as $id => $nome) $fileiras[] = ["genero=$id", $nome, "genero-$id"];
?>

<main class="container page filmes-pagina">
    <h1 class="page-eyebrow"><i class="bi bi-camera-reels"></i> Filmes</h1>

    <?php foreach ($fileiras as [$fonte, $titulo, $ancora]): ?>
        <section class="fileira" id="<?= $ancora ?>" data-fonte="<?= $fonte ?>">
            <h2 class="fileira-titulo"><?= e($titulo) ?></h2>
            <div class="carrossel">
                <button type="button" class="carrossel-seta anterior" aria-label="Voltar"><i class="bi bi-chevron-left"></i></button>
                <div class="carrossel-trilho"></div>
                <button type="button" class="carrossel-seta proxima" aria-label="Avançar"><i class="bi bi-chevron-right"></i></button>
            </div>
        </section>
    <?php endforeach; ?>
</main>

<?php include "includes/footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="assets/js/filme/createFilme.js"></script>
<script src="assets/js/carrossel.js?v=<?= filemtime('assets/js/carrossel.js') ?>"></script>
<script src="assets/js/filme/fileiras.js?v=<?= filemtime('assets/js/filme/fileiras.js') ?>"></script>
</body>
</html>
