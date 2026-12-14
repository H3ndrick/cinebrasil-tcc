<?php
    include "../../includes/functions.php";

    // aceitar ou recusar quem pediu para me seguir (perfil privado)
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $ok = resolverPedidoSeguir($conn, (int)($_POST["idUsuario"] ?? 0), $eu, ($_POST["acao"] ?? '') === 'aceitar');
        disconnect($conn);
        responderJson($ok ? ['sucess' => true] : ['sucess' => false, 'mensagem' => 'Pedido não encontrado.'], $ok ? 200 : 404);
    }
