<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        exigirAdm($conn);

        $idFilme = (int)($_POST["idFilme"] ?? 0);
        $idUsuario = (int)($_POST["idUsuario"] ?? 0);

        $resultado = reterAvaliacaoParaAnalise($conn, $idFilme, $idUsuario);
        disconnect($conn);

        responderJson($resultado
            ? ['sucess' => true, 'mensagem' => 'Avaliação retida para análise com sucesso!', 'idFilme' => $idFilme, 'idUsuario' => $idUsuario]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado com a avaliação.']);
    }
