<?php
    include "../../includes/functions.php";

    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        $conn = connect();
        $eu = exigirLogin($conn);

        // página de notificações (notificacoes.php): "carregar mais" continua depois da última mostrada (data e id)
        if (($_GET["acao"] ?? '') === 'lista') {
            $itens = getNotificacoes($conn, $eu, NOTIFICACOES_PAGINA, ['em' => (string)($_GET["em"] ?? ''), 'id' => (int)($_GET["id"] ?? 0)]);
            responderJson(['sucess' => true, 'html' => implode('', array_map(fn($n) => notificacaoHtml($conn, $n), $itens)), 'fim' => count($itens) < NOTIFICACOES_PAGINA]);
        }

        // contadores dos selos e o conteúdo do sino (o header os atualiza ao voltar para a página pelo histórico)
        responderJson(['sucess' => true, 'notificacoes' => notificacoesNaoLidas($conn, $eu), 'chat' => chatPendencias($conn, $eu), 'html' => notificacoesMenuHtml($conn, $eu)]);
    }

    // marca como lidas só as que a pessoa viu (ids enviados): o resto continua no selo
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $ids = array_slice(array_filter(array_map('intval', (array)($_POST["ids"] ?? []))), 0, 100);
        if ($ids) chatSql($conn, "UPDATE notificacoes SET lida = 1 WHERE id_usuario = ? AND lida = 0 AND id IN (" . implode(',', $ids) . ")", "i", $eu);
        $restantes = notificacoesNaoLidas($conn, $eu);
        disconnect($conn);
        responderJson(['sucess' => true, 'notificacoes' => $restantes]);
    }
