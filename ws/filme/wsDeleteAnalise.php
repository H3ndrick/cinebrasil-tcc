<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $idFilme = (int)($_POST["idFilme"] ?? 0);
        $idUsuario = (int)($_POST["idUsuario"] ?? $idUser);

        // só o autor ou um administrador do site pode excluir
        if($idUsuario != $idUser && !isAdm($conn, $idUser)){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para excluir essa análise.'], 403);
        }

        // excluir libera a retenção: se o autor pudesse, apagaria e republicaria para fugir da moderação
        if(!isAdm($conn, $idUser) && isAvaliacaoRetida($conn, $idFilme, $idUsuario)){
            responderJson(['sucess' => false, 'mensagem' => 'Esta avaliação está em revisão pela moderação e não pode ser excluída agora.'], 403);
        }

        $excluiuAnalise = deleteAnalise($conn, $idFilme, $idUsuario);
        disconnect($conn);

        responderJson($excluiuAnalise
            ? ['sucess' => true, 'mensagem' => 'Análise excluida com sucesso!', 'idFilme' => $idFilme, 'idUser' => $idUsuario]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a análise não foi excluida com sucesso.']);
    }
