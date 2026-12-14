<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $idComunidade = (int)($_POST["idComunidade"] ?? 0);
        $idUsuario = (int)($_POST["idUsuario"] ?? 0);

        $isDono = isDonoComunidade($conn, $idComunidade, $idUser);
        $podeGerenciar = $isDono || isAdmComunidade($conn, $idComunidade, $idUser);
        $alvoValido = isMembro($conn, $idComunidade, $idUsuario) && !isDonoComunidade($conn, $idComunidade, $idUsuario);

        if(!($podeGerenciar) || !$alvoValido){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para essa ação.'], 403);
        }

        $resultado = (isAdmComunidade($conn, $idComunidade, $idUsuario) || tornarAdmComunidade($conn, $idComunidade, $idUsuario));
        disconnect($conn);

        responderJson($resultado
            ? ['sucess' => true, 'mensagem' => 'Usuário transformado em ADM da comunidade com sucesso.']
            : ['sucess' => false, 'mensagem' => 'Não foi possível transformar o usuário em ADM da comunidade.']);
    }
