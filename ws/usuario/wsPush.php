<?php
    include "../../includes/functions.php";

    // Web Push: liga/desliga o aparelho e entrega ao service worker o que há de novo (o push não leva conteúdo)
    if ($_SERVER["REQUEST_METHOD"] != "POST") responderJson(['sucess' => false, 'mensagem' => 'Método não permitido.'], 405);

    $conn = connect();
    $eu = exigirLogin($conn);
    $token = $_COOKIE["token"];
    $endpoint = is_string($_POST["endpoint"] ?? null) ? $_POST["endpoint"] : '';
    $hash = hash('sha256', $endpoint);

    switch ($_POST["acao"] ?? '') {
        case 'inscrever':
            if (!chavesVapid() || !endpointPushValido($endpoint)) responderJson(['sucess' => false, 'mensagem' => 'Este navegador não é suportado.'], 400);
            // o endpoint de outra conta não muda de dono: quem o soubesse calaria os avisos dela
            if (chatSql($conn, "SELECT 1 FROM push_inscricoes WHERE endpoint_hash = ? AND id_usuario <> ?", "si", $hash, $eu)) {
                responderJson(['sucess' => false, 'mensagem' => 'Desative e ative novamente.'], 409);
            }
            chatSql($conn, "INSERT INTO push_inscricoes (id_usuario, token, endpoint, endpoint_hash, ultima_msg, ultima_notif)
                VALUES (?, ?, ?, ?, (SELECT COALESCE(MAX(id), 0) FROM mensagens), NOW() - INTERVAL 1 SECOND)
                ON DUPLICATE KEY UPDATE token = VALUES(token), ultima_msg = VALUES(ultima_msg), ultima_notif = VALUES(ultima_notif)",
                "isss", $eu, $token, $endpoint, $hash);
            // no máximo 10 aparelhos por conta: saem os mais antigos
            foreach (array_slice(chatSql($conn, "SELECT id FROM push_inscricoes WHERE id_usuario = ? ORDER BY id DESC", "i", $eu), 10) as $velha) {
                chatSql($conn, "DELETE FROM push_inscricoes WHERE id = ?", "i", $velha["id"]);
            }
            responderJson(['sucess' => true]);

        case 'status': // a mesma conta logou de novo neste aparelho: a inscrição passa a valer pela sessão atual
            chatSql($conn, "UPDATE push_inscricoes SET token = ? WHERE endpoint_hash = ? AND id_usuario = ?", "ssi", $token, $hash, $eu);
            responderJson(['sucess' => true, 'inscrito' => (bool)chatSql($conn, "SELECT 1 FROM push_inscricoes WHERE endpoint_hash = ? AND id_usuario = ?", "si", $hash, $eu)]);

        case 'remover':
            chatSql($conn, "DELETE FROM push_inscricoes WHERE endpoint_hash = ? AND id_usuario = ?", "si", $hash, $eu);
            responderJson(['sucess' => true]);

        case 'novidades': // só o que ainda não foi avisado neste aparelho
            $aparelho = chatSql($conn, "SELECT id, ultima_msg, ultima_notif FROM push_inscricoes WHERE endpoint_hash = ? AND id_usuario = ?", "si", $hash, $eu)[0] ?? null;
            if (!$aparelho) responderJson(['sucess' => true, 'itens' => []]);
            ["ultima_msg" => $ultimaMsg, "ultima_notif" => $ultimaNotif] = $aparelho;
            $itens = [];
            $preferencias = preferenciasNotificacao($conn, $eu); // mudou depois de o aviso ser criado: vale a escolha de agora

            // as novas e não lidas, de quem não tem bloqueio; o corte de 5 vem depois do filtro de preferência
            // (as de categoria desligada não escondem as de categoria ligada)
            foreach (chatSql($conn, "SELECT n.*, u.username, u.foto FROM notificacoes n JOIN usuarios u ON u.id = n.id_autor
                    WHERE n.id_usuario = ? AND n.lida = 0 AND n.criado_em > ? AND " . sqlNotifSemBloqueados($conn, $eu) . "
                    ORDER BY n.criado_em DESC, n.id DESC LIMIT 50", "is", $eu, $aparelho["ultima_notif"]) as $n) {
                $ultimaNotif = max($ultimaNotif, $n["criado_em"]);
                if (count($itens) >= 5 || !$preferencias["ativas"] || ($categoria = categoriaNotificacao($n["tipo"])) && !$preferencias[$categoria]) continue;
                $itens[] = ['corpo' => $n["username"] . ' ' . html_entity_decode(strip_tags(notificacaoAcao($n)), ENT_QUOTES),
                    'url' => $n["link"], 'icone' => $n["foto"], 'tag' => "notif-{$n["id"]}"];
            }

            // a última mensagem não lida de cada conversa
            // bloqueados saem já na escolha da última: não podem esconder a mensagem anterior de outra pessoa
            $bloqueio = implode(',', idsBloqueioMutuo($conn, $eu) ?: [0]);
            foreach (chatSql($conn, "SELECT x.id, x.texto, c.id AS conversa, c.grupo, c.nome, m.status, u.username, u.foto
                    FROM conversa_membros m JOIN conversas c ON c.id = m.id_conversa
                    JOIN mensagens x ON x.id = (SELECT MAX(id) FROM mensagens WHERE id_conversa = m.id_conversa AND id > GREATEST(m.lida_ate, ?) AND id_usuario <> m.id_usuario AND id_usuario NOT IN ($bloqueio))
                    JOIN usuarios u ON u.id = x.id_usuario
                    WHERE m.id_usuario = ? ORDER BY x.id DESC LIMIT 5", "ii", $aparelho["ultima_msg"], $eu) as $m) {
                $ultimaMsg = max($ultimaMsg, $m["id"]);
                if (!$preferencias["ativas"] || !$preferencias["mensagens"]) continue;
                // solicitação ainda não aceita não mostra o texto; no grupo, quem escreveu pode não ser quem convidou
                if ($m["status"] !== 'aceito') $corpo = $m["grupo"] ? "Você foi convidado para o grupo {$m["nome"]}" : "{$m["username"]} quer conversar com você";
                else $corpo = $m["username"] . ($m["grupo"] ? " em {$m["nome"]}" : '') . ': ' . mb_strimwidth($m["texto"], 0, 120, '…');
                $itens[] = ['corpo' => $corpo, 'url' => "mensagens.php?c={$m["conversa"]}", 'icone' => $m["foto"], 'tag' => "chat-{$m["conversa"]}"];
            }

            chatSql($conn, "UPDATE push_inscricoes SET ultima_msg = ?, ultima_notif = ? WHERE id = ?", "isi", $ultimaMsg, $ultimaNotif, $aparelho["id"]);
            responderJson(['sucess' => true, 'itens' => $itens]);
    }
    responderJson(['sucess' => false, 'mensagem' => 'Ação inválida.'], 400);
