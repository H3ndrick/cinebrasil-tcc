<?php
    include "../../includes/functions.php";

    // bloquear/desbloquear outro usuário (bloquear também desfaz o seguir nos dois sentidos)
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idLogado = exigirLogin($conn);
        $id = (int)($_POST["idUsuario"] ?? 0);
        $acao = $_POST["acao"] ?? '';

        if($id === $idLogado || !getUsuarioById($conn, $id) || !in_array($acao, ['bloquear', 'desbloquear'], true)){
            responderJson(['sucess' => false, 'mensagem' => 'Não foi possível concluir.'], 400);
        }

        $ok = $acao === 'bloquear' ? bloquearUsuario($conn, $idLogado, $id) : desbloquearUsuario($conn, $idLogado, $id);
        disconnect($conn);
        responderJson(['sucess' => (bool)$ok, 'mensagem' => $ok ? 'Pronto.' : 'Não foi possível concluir.']);
    }
