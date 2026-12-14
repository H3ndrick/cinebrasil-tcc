<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));

        $result = $lista && podeVerLista($conn, $idUser, $lista) && salvarLista($conn, $lista["id"], $idUser);
        disconnect($conn);

        responderJson($result
            ? ['sucess' => true, 'mensagem' => 'Lista atualizada com sucesso!', 'idLista' => $lista["id"]]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado com a lista.']);
    }
