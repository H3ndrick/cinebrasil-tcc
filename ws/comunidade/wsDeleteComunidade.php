<?php
    include "../../includes/functions.php";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $conn = connect();
        $idUser = exigirLogin($conn);
        $idComunidade = (int)($_POST["idComunidade"] ?? 0);
        $comunidade = getComunidadeById($conn, $idComunidade);

        if (!$comunidade) {
            $response = ['success' => false, 'mensagem' => 'Comunidade não encontrada.'];
        } elseif (!isDonoComunidade($conn, $idComunidade, $idUser)) {
            $response = ['success' => false, 'mensagem' => 'Você não tem permissão para excluir essa comunidade.'];
        } else {
            $response = excluirComunidade($conn, $idComunidade)
                ? ['success' => true, 'mensagem' => 'Comunidade excluída com sucesso', 'idComunidade' => $idComunidade]
                : ['success' => false, 'mensagem' => 'Erro ao excluir comunidade'];
        }

        disconnect($conn);
        responderJson($response);
    }
