<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "GET"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $listas = getListasByIdUsuario($conn, $idUser);
        
        foreach ($listas as $i => $lista) {
            $listas[$i]["filmes"] = getFilmesInLista($conn, $lista["id"]);
        }

        disconnect($conn);
        responderJson(['sucess' => true, 'listas' => $listas]);
    }
