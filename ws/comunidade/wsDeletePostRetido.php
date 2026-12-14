<?php
    include "../../includes/functions.php";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $conn = connect();
        $post = exigirModeradorDoPost($conn, (int)($_POST["idPost"] ?? 0));

        $response = deletarPost($conn, $post["id"])
            ? ['success' => true, 'mensagem' => 'Post excluído com sucesso', 'idComunidade' => $post["comunidade_id"]]
            : ['success' => false, 'mensagem' => 'Erro ao excluir post'];

        disconnect($conn);
        responderJson($response);
    }
