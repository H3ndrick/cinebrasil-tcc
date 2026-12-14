<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        exigirAdm($conn);
        $id = (int)($_POST["idUsuario"] ?? 0);

        $ok = $id > 1 && getUsuarioById($conn, $id) && removerAdm($conn, $id);
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'ADM removido do usuário com sucesso.']
            : ['sucess' => false, 'mensagem' => 'Não foi possível remover o ADM do usuário.']);
    }
