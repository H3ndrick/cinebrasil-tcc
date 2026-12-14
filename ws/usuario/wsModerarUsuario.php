<?php
    include "../../includes/functions.php";

    // admin do site suspende (3 dias), bane ou reativa um usuário comum
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idAdm = exigirAdm($conn);
        $id = (int)($_POST["idUsuario"] ?? 0);
        $acao = $_POST["acao"] ?? '';
        $alvo = getUsuarioById($conn, $id);

        if(!$alvo || $id === 1 || $id === $idAdm || ($alvo["role"] !== 'user' && $acao !== 'reativar')){
            responderJson(['sucess' => false, 'mensagem' => 'Esse usuário não pode ser moderado (admins precisam perder o cargo antes).'], 403);
        }

        $ok = moderarUsuario($conn, $id, $acao);
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Conta atualizada.']
            : ['sucess' => false, 'mensagem' => 'Ação inválida.']);
    }
