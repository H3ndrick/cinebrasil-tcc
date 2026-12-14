<?php
    include "../../includes/functions.php";

    // usuário reporta um problema no filme; admin marca como OK (editar/excluir fecham os reportes em wsAdminFilme)
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $filme = getFilmeById($conn, (int)($_POST["idFilme"] ?? 0));
        if (!$filme) responderJson(['sucess' => false, 'mensagem' => 'Filme não encontrado.'], 404);
        $acao = $_POST["acao"] ?? 'reportar';

        if ($acao === 'reportar') {
            $motivo = $_POST["motivo"] ?? '';
            $detalhes = mb_substr(trim($_POST["detalhes"] ?? ''), 0, 500);
            if (!isset(motivosReporteFilme()[$motivo])) responderJson(['sucess' => false, 'mensagem' => 'Escolha um motivo.']);
            if ($motivo === 'outro' && $detalhes === '') responderJson(['sucess' => false, 'mensagem' => 'Conte o que está errado.']);
            if (chatSql($conn, "SELECT 1 FROM reportes_filme WHERE id_filme = ? AND id_usuario = ? AND status = 'aberto'", "ii", $filme["id"], $eu)) {
                responderJson(['sucess' => false, 'mensagem' => 'Você já reportou este filme. A equipe vai analisar.']);
            }
            chatSql($conn, "INSERT INTO reportes_filme (id_filme, filme_titulo, id_usuario, motivo, detalhes) VALUES (?, ?, ?, ?, ?)", "isiss",
                $filme["id"], $filme["titulo"], $eu, $motivo, $detalhes ?: null);
            responderJson(['sucess' => true]);
        }

        if ($acao === 'ok') {
            if (!isAdm($conn, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Só administradores.'], 403);
            resolverReportesFilme($conn, $filme["id"], 'ok', $eu);
            responderJson(['sucess' => true]);
        }
        responderJson(['sucess' => false, 'mensagem' => 'Ação inválida.'], 400);
    }
