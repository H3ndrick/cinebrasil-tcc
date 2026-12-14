<?php
    include "../../includes/functions.php";

    // dono deixa a lista (inclusive a watchlist) privada ou pública
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));
        if (!$lista || (int)$lista["idCriadorLista"] !== $eu) responderJson(['sucess' => false, 'mensagem' => 'Só o dono muda a privacidade.'], 403);
        chatSql($conn, "UPDATE listas SET privada = ? WHERE id = ?", "ii", !empty($_POST["privada"]) ? 1 : 0, $lista["id"]);
        disconnect($conn);
        responderJson(['sucess' => true]);
    }
