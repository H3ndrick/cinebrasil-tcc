<?php
    include "../../includes/functions.php";

    // contadores dos selos (o header os atualiza ao voltar para a página pelo histórico)
    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        $conn = connect();
        $eu = exigirLogin($conn);
        responderJson(['sucess' => true, 'notificacoes' => notificacoesNaoLidas($conn, $eu), 'chat' => chatPendencias($conn, $eu)]);
    }

    // abrir o sino marca tudo como lido
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        chatSql($conn, "UPDATE notificacoes SET lida = 1 WHERE id_usuario = ? AND lida = 0", "i", $eu);
        disconnect($conn);
        responderJson(['sucess' => true]);
    }
