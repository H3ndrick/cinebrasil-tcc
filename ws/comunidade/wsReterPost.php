<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $post = exigirModeradorDoPost($conn, (int)($_POST["idPost"] ?? 0));

        $resultado = isPostRetido($conn, $post["id"]) || reterPostParaAnalise($conn, $post["id"]);
        disconnect($conn);

        responderJson($resultado
            ? ['sucess' => true, 'mensagem' => 'Publicação retida para análise com sucesso!', 'idPost' => $post["id"]]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a publicação não foi retida.']);
    }
