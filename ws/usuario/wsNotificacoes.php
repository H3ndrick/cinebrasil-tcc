<?php
    include "../../includes/functions.php";

    // abrir o sino marca tudo como lido
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        chatSql($conn, "UPDATE notificacoes SET lida = 1 WHERE id_usuario = ? AND lida = 0", "i", $eu);
        disconnect($conn);
        responderJson(['sucess' => true]);
    }
