<?php
    include "../../includes/functions.php";

    // um dono deixa de ser dono (continua membro); só vale se houver outro dono
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $idComunidade = (int)($_POST["idComunidade"] ?? 0);

        $resultado = renunciarPosseComunidade($conn, $idComunidade, $idUser);
        disconnect($conn);

        responderJson($resultado
            ? ['sucess' => true, 'mensagem' => 'Você não é mais dono desta comunidade.']
            : ['sucess' => false, 'mensagem' => 'Só dá para renunciar quando há outro dono.'], $resultado ? 200 : 403);
    }
