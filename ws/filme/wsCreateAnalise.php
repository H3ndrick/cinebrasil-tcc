<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $idFilme = (int)($_POST["idFilme"] ?? 0);
        [$comentario] = prepararMencoes($conn, mb_substr(trim($_POST["comentario"] ?? ''), 0, 255), $_POST["mencoes"] ?? '[]');
        $nota = (float)($_POST["nota"] ?? 0);

        if(!getFilmeById($conn, $idFilme) || $nota < 0.5 || $nota > 5 || fmod($nota * 2, 1) != 0){
            $response = ['sucess' => false, 'mensagem' => 'Escolha uma nota entre 0,5 e 5.'];
        } else if(jaAnalisei($conn, $idFilme, $idUser)){
            $response = ['sucess' => false, 'mensagem' => 'Você já avaliou esse filme.'];
        } else {
            $user = getUsuarioById($conn, $idUser);
            $analise = createAnalise($conn, $idFilme, $idUser, $comentario, $nota);
            if ($analise) {
                removerDaWatchlist($conn, $idUser, $idFilme);
                notificarMencoes($conn, $comentario, $idUser, "filme.php?id=$idFilme#avaliacao-$idFilme-$idUser", 'numa avaliação de ' . getFilmeById($conn, $idFilme)["titulo"]);
            }

            $response = $analise
                ? ['sucess' => true, 'mensagem' => 'Análise criada com sucesso!', 'conteudo' => $comentario, 'nota' => $nota, 'usuario' => $user, 'idFilme' => $idFilme]
                : ['sucess' => false, 'mensagem' => 'Algo deu errado, a análise não foi criada com sucesso.'];
        }

        disconnect($conn);
        responderJson($response);
    }
