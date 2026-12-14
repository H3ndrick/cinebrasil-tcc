<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));

        if(!$lista || $lista["idCriadorLista"] != $idUser){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para excluir essa lista.'], 403);
        }

        if($lista["watchlist_de"]){
            responderJson(['sucess' => false, 'mensagem' => 'A watchlist não pode ser excluída, apenas editada.'], 403);
        }

        $excluiuLista = deleteLista($conn, $lista["id"]);
        disconnect($conn);

        responderJson($excluiuLista
            ? ['sucess' => true, 'mensagem' => 'Lista excluida com sucesso!', 'idLista' => $lista["id"]]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a Lista não foi excluida com sucesso.']);
    }
