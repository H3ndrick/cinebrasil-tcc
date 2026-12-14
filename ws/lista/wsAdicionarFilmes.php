<?php
    include "../../includes/functions.php";

    // dono da lista adiciona vários filmes de uma vez (aba "Adicionar filmes")
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));

        if(!$lista || $lista["idCriadorLista"] != $idUser){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para editar esta lista.'], 403);
        }

        $qnt = addFilmesInLista($conn, $lista["id"], $_POST["filmes"] ?? []);
        disconnect($conn);

        responderJson(['sucess' => $qnt > 0, 'mensagem' => $qnt ? 'Filmes adicionados.' : 'Nenhum filme válido foi enviado.']);
    }
