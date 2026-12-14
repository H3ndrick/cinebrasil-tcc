<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $post = exigirModeradorDoPost($conn, (int)($_POST["idPost"] ?? 0));

        $resultado = permitirPostRetido($conn, $post["id"]);
        disconnect($conn);

        responderJson($resultado
            ? ['sucess' => true, 'mensagem' => 'Publicação liberada da análise com sucesso!', 'idPost' => $post["id"]]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a publicação não foi liberada.']);
    }
