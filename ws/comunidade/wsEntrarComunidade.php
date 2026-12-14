<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $idComunidade = (int)($_POST["idComunidade"] ?? 0);

        $comunidade = getComunidadeById($conn, $idComunidade);
        $jaEra = $comunidade && isMembro($conn, $idComunidade, $idUser);
        // privada: só entra quem foi convidado
        if ($comunidade && !$jaEra && $comunidade["privada"] && !temConviteComunidade($conn, $idComunidade, $idUser)) {
            responderJson(['sucess' => false, 'mensagem' => 'Esta comunidade é privada: a entrada é só por convite.'], 403);
        }
        $ok = $comunidade && ($jaEra || addMembroComunidade($conn, $idComunidade, $idUser));
        if ($ok) chatSql($conn, "DELETE FROM comunidade_convites WHERE id_comunidade = ? AND id_usuario = ?", "ii", $idComunidade, $idUser);
        if ($ok) chatSql($conn, "DELETE FROM comunidade_pedidos WHERE id_comunidade = ? AND id_usuario = ?", "ii", $idComunidade, $idUser);
        // avisa donos e admins da comunidade
        if ($ok && !$jaEra) {
            foreach (chatSql($conn, "SELECT id_usuario FROM comunidade_donos WHERE id_comunidade = ? UNION SELECT id_usuario FROM comunidade_adm WHERE id_comunidade = ?", "ii", $idComunidade, $idComunidade) as $r)
                notificar($conn, (int)$r["id_usuario"], $idUser, 'entrou', "comunidade.php?id=$idComunidade", $comunidade["titulo"]);
        }
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Você entrou na comunidade!', 'idComunidade' => $idComunidade]
            : ['sucess' => false, 'mensagem' => 'Não foi possível entrar na comunidade.']);
    }
