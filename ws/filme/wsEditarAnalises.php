<?php
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $idFilme = (int)($_POST["idFilme"] ?? 0);
        // senão trocaria o texto durante a revisão e voltaria depois de liberada
        if(isAvaliacaoRetida($conn, $idFilme, $idUser)){
            responderJson(['success' => false, 'mensagem' => 'Esta avaliação está em revisão pela moderação e não pode ser editada agora.'], 403);
        }
        [$comentario] = prepararMencoes($conn, mb_substr(trim($_POST["comentario"] ?? ''), 0, 255), $_POST["mencoes"] ?? '[]');
        $nota = (float)($_POST["nota"] ?? 0);

        if(!jaAnalisei($conn, $idFilme, $idUser) || $nota < 0.5 || $nota > 5 || fmod($nota * 2, 1) != 0){
            $response = ['success' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.'];
        } else if(updateAnalise($conn, $idFilme, $idUser, $comentario, $nota)){
            notificarMencoes($conn, $comentario, $idUser, "filme.php?id=$idFilme#avaliacao-$idFilme-$idUser", 'numa avaliação de ' . getFilmeById($conn, $idFilme)["titulo"]);
            $response = ['success' => true, 'mensagem' => 'Análise atualizada com sucesso!', 'analise' => getAnaliseById($conn, $idFilme, $idUser), 'idFilme' => $idFilme];
        } else {
            $response = ['success' => false, 'mensagem' => 'Falha ao atualizar a análise.'];
        }

        disconnect($conn);
        responderJson($response);
    }
