<?php
    include "../../includes/functions.php";

    // busca enquanto digita: quem ainda não é membro (e se já foi convidado)
    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $idComunidade = (int)($_GET["idComunidade"] ?? 0);
        $q = mb_substr(trim($_GET["q"] ?? ''), 0, 100);
        if (!podeModerarComunidade($conn, $idComunidade, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Só o dono e os admins podem convidar.'], 403);
        if ($q === '') responderJson(['sucess' => true, 'usuarios' => []]);
        $bloqueio = idsBloqueioMutuo($conn, $eu);
        $usuarios = buscarNaTabela($conn, "SELECT u.id, u.username, u.foto, EXISTS (SELECT 1 FROM comunidade_convites cc WHERE cc.id_comunidade = $idComunidade AND cc.id_usuario = u.id) AS convidado
            FROM usuarios u WHERE u.username LIKE ? AND u.banido_em IS NULL AND u.id <> " . (int)$eu . "
            AND NOT EXISTS (SELECT 1 FROM comunidade_usuarios cu WHERE cu.id_comunidade = $idComunidade AND cu.id_usuario = u.id)
            ORDER BY u.username LIMIT 8", $q);
        responderJson(['sucess' => true, 'usuarios' => array_values(array_filter($usuarios, fn($u) => !in_array((int)$u["id"], $bloqueio, true)))]);
    }

    // dono ou admin da comunidade convida alguém pelo nome de usuário
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $comunidade = getComunidadeById($conn, (int)($_POST["idComunidade"] ?? 0));
        $nome = ltrim(trim($_POST["usuario"] ?? ''), '@');
        $alvo = chatSql($conn, "SELECT id FROM usuarios WHERE username = ? AND banido_em IS NULL", "s", $nome)[0]["id"] ?? null;

        if (!$comunidade || !podeModerarComunidade($conn, $comunidade["id"], $eu)) responderJson(['sucess' => false, 'mensagem' => 'Só o dono e os admins podem convidar.'], 403);
        if (!$alvo || bloqueou($conn, $alvo, $eu) || bloqueou($conn, $eu, $alvo)) responderJson(['sucess' => false, 'mensagem' => 'Usuário não encontrado.'], 404);
        if (isMembro($conn, $comunidade["id"], $alvo)) responderJson(['sucess' => false, 'mensagem' => "$nome já é membro."]);

        chatSql($conn, "INSERT IGNORE INTO comunidade_convites (id_comunidade, id_usuario, id_autor) VALUES (?, ?, ?)", "iii", $comunidade["id"], $alvo, $eu);
        notificar($conn, $alvo, $eu, 'convite', "comunidade.php?id={$comunidade["id"]}", $comunidade["titulo"]);
        disconnect($conn);
        responderJson(['sucess' => true, 'mensagem' => "Convite enviado para $nome."]);
    }
