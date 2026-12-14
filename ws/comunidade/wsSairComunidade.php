<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $idComunidade = (int)($_POST["idComunidade"] ?? 0);

        if(isDonoComunidade($conn, $idComunidade, $idUser)){
            responderJson(['sucess' => false, 'mensagem' => 'Donos não podem sair. Renuncie à posse antes (é preciso haver outro dono).']);
        }

        removerAdmComunidade($conn, $idComunidade, $idUser);
        $result = removeMembroComunidade($conn, $idComunidade, $idUser);
        disconnect($conn);

        responderJson($result
            ? ['sucess' => true, 'mensagem' => 'Você saiu da comunidade.', 'idComunidade' => $idComunidade]
            : ['sucess' => false, 'mensagem' => 'Não foi possível sair da comunidade.']);
    }
