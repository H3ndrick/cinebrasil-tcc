<?php
    include "../../includes/functions.php";

    // dono da lista (watchlist inclusa) tira um filme dela
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));

        if(!$lista || $lista["idCriadorLista"] != $idUser){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para editar esta lista.'], 403);
        }

        $ok = removeFilmeLista($conn, $lista["id"], (int)($_POST["idFilme"] ?? 0));
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Filme removido da lista.']
            : ['sucess' => false, 'mensagem' => 'Não foi possível remover o filme.']);
    }
