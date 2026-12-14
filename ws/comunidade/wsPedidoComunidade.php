<?php
    include "../../includes/functions.php";

    // comunidade privada: pedir/cancelar (quem quer entrar) e aceitar/recusar (dono ou admin)
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $comunidade = getComunidadeById($conn, (int)($_POST["idComunidade"] ?? 0));
        $acao = $_POST["acao"] ?? '';
        if (!$comunidade) responderJson(['sucess' => false, 'mensagem' => 'Comunidade não encontrada.'], 404);
        $id = (int)$comunidade["id"];

        if ($acao === 'pedir') {
            if (isMembro($conn, $id, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Você já é membro.']);
            chatSql($conn, "INSERT IGNORE INTO comunidade_pedidos (id_comunidade, id_usuario) VALUES (?, ?)", "ii", $id, $eu);
            foreach (moderadoresComunidade($conn, $id) as $mod) notificar($conn, $mod, $eu, 'pedidocom', "comunidade.php?id=$id", $comunidade["titulo"]);
            responderJson(['sucess' => true]);
        }
        if ($acao === 'cancelar') {
            resolverPedidoComunidade($conn, $id, $eu, false, $eu);
            responderJson(['sucess' => true]);
        }
        if (in_array($acao, ['aceitar', 'recusar'], true)) {
            if (!podeModerarComunidade($conn, $id, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Só o dono e os admins decidem.'], 403);
            $ok = resolverPedidoComunidade($conn, $id, (int)($_POST["idUsuario"] ?? 0), $acao === 'aceitar', $eu);
            responderJson($ok ? ['sucess' => true] : ['sucess' => false, 'mensagem' => 'Pedido não encontrado.'], $ok ? 200 : 404);
        }
        responderJson(['sucess' => false, 'mensagem' => 'Ação inválida.'], 400);
    }
