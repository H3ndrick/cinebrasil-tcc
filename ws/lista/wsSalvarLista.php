<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));

        $result = $lista && podeVerLista($conn, $idUser, $lista) && salvarLista($conn, $lista["id"], $idUser);
        $salvos = $result ? salvamentosLista($conn, $lista["id"]) : null;
        if($result) notificarEvento($conn, $lista["idCriadorLista"], $idUser, 'salvou', "lista.php?id={$lista["id"]}", $lista["titulo"]);
        disconnect($conn);

        responderJson($result
            ? ['sucess' => true, 'mensagem' => 'Lista atualizada com sucesso!', 'idLista' => $lista["id"], 'salvos' => $salvos]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado com a lista.']);
    }
