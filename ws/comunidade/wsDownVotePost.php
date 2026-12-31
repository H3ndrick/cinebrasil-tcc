<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $post = getPostById($conn, (int)($_POST["idPost"] ?? 0));

        if(!$post || !podeVerPost($conn, $post, $idUser) || isPostRetido($conn, $post["id"])){ // retido: só leitura
            $voto = false;
        } else if(!votouPost($conn, $post["id"], $idUser)){
            $voto = criarVoto($conn, $post["id"], $idUser, false, true);
        } else{
            $voto = downVote($conn, $post["id"], $idUser);
        }
        if($voto) notificarVotoPostComunidade($conn, $post, $idUser);

        disconnect($conn);

        responderJson($voto
            ? ['sucess' => true, 'mensagem' => 'Voto registrado com sucesso!', 'idPost' => $post["id"]]
            : ['sucess' => false, 'mensagem' => 'Não foi possível registrar o voto.']);
    }
