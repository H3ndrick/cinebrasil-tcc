<?php
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $idFilme = (int)($_POST["idFilme"] ?? 0);
        $idAutor = (int)($_POST["idAutor"] ?? 0);
        $voto = (int)($_POST["voto"] ?? 0);

        if(!in_array($voto, [1, -1], true) || !jaAnalisei($conn, $idFilme, $idAutor)){
            $response = ['success' => false, 'mensagem' => 'Voto inválido.'];
        } else if(isAvaliacaoRetida($conn, $idFilme, $idAutor)){
            $response = ['success' => false, 'mensagem' => 'Esta avaliação está em revisão pela moderação.'];
        } else if($idAutor === $idUser){
            $response = ['success' => false, 'mensagem' => 'Você não pode votar na própria análise.'];
        } else {
            $ok = votarAnalise($conn, $idFilme, $idAutor, $idUser, $voto);
            $response = ['success' => (bool)$ok, 'mensagem' => $ok ? 'Voto registrado.' : 'Não foi possível votar agora.'];
        }

        disconnect($conn);
        responderJson($response);
    }
