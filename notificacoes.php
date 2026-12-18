<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuarioLogado = exigirLoginPagina($conn);
    $itens = getNotificacoes($conn, $idUsuarioLogado, NOTIFICACOES_PAGINA);

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/usuario/notificacoes.js'];
?>
    <main class="container page page-narrow">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-bell"></i> Notificações</h1>
            </div>
            <a href="editarPerfil.php#notificacoes" class="btn btn-pilula btn-neutro btn-sm"><i class="bi bi-gear"></i> Preferências</a>
        </div>

        <div class="notif-pagina" id="notifPagina" data-quantidade="<?= count($itens) ?>">
            <?php foreach ($itens as $n) echo notificacaoHtml($conn, $n); ?>
        </div>
        <p class="empty-note" id="notifVazio"<?= $itens ? ' hidden' : '' ?>><i class="bi bi-bell-slash"></i> Nenhuma notificação ainda.</p>
        <div class="text-center mt-3">
            <button type="button" class="btn btn-pilula btn-neutro" id="notifMais"<?= count($itens) < NOTIFICACOES_PAGINA ? ' hidden' : '' ?>>Carregar mais</button>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
