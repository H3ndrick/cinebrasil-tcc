<?php
    include "../../includes/conta.php"; // functions.php + limite de tentativas

    // chat: um endpoint, a ação vem em "acao". Toda leitura e escrita confere se o usuário participa da conversa.
    $conn = connect();
    $eu = exigirLogin($conn);
    $acao = $_REQUEST["acao"] ?? '';
    $erro = fn($msg, $status = 400) => responderJson(['sucess' => false, 'mensagem' => $msg], $status);

    // dados públicos de uma conversa para a tela
    $publica = fn($c) => [
        'id' => (int)$c["id"],
        'grupo' => (bool)$c["grupo"],
        'nome' => $c["grupo"] ? $c["nome"] : ($c["outro"]["username"] ?? 'Usuário removido'),
        'foto' => $c["grupo"] ? null : ($c["outro"]["foto"] ?? 'assets/img/fotoPerfilVazia.png'),
        'id_outro' => $c["outro"] ? (int)$c["outro"]["id"] : null,
        'meu_status' => $c["status"],
        'outro_status' => $c["outro"]["status"] ?? null,
        'bloqueada' => (bool)$c["bloqueada"],
        'membros' => array_map(fn($m) => ['id' => (int)$m["id"], 'username' => $m["username"], 'foto' => $m["foto"], 'status' => $m["status"]], $c["membros"]),
        'ultima' => $c["ultima"] ?? null,
        'nao_lidas' => $c["nao_lidas"] ?? 0,
    ];
    $minha = function($id) use ($conn, $eu, $erro) {
        $c = conversaDoUsuario($conn, (int)$id, $eu);
        if (!$c) $erro('Conversa não encontrada.', 404);
        return $c;
    };
    // bloqueio em qualquer sentido impede contato
    $podeContatar = fn($id) => $id !== $eu && chatSql($conn, "SELECT 1 FROM usuarios WHERE id = ? AND banido_em IS NULL", "i", $id) && !bloqueou($conn, $eu, $id) && !bloqueou($conn, $id, $eu);
    // anti-flood por usuário: estoura o limite, recusa com 429
    $limite = function($balde, $max, $janela) use ($eu, $erro) {
        if (count(tentativasRecentes("{$balde}_$eu", $janela)) >= $max) $erro('Muitas tentativas. Espere um pouco e tente de novo.', 429);
        registrarTentativa("{$balde}_$eu", $janela);
    };

    switch ($acao) {
        case 'lista':
            responderJson(['sucess' => true, 'conversas' => array_map($publica, getConversas($conn, $eu)), 'pendencias' => chatPendencias($conn, $eu)]);

        case 'mensagens': // abre ou atualiza (depois = id da última que a tela já tem) e marca como lida
            $c = $minha($_GET["id"] ?? 0);
            // convidado de grupo só vê o histórico depois de aceitar
            $msgs = $c["grupo"] && $c["status"] !== 'aceito' ? [] : getMensagens($conn, $c["id"], (int)($_GET["depois"] ?? 0));
            // a data só entra no que se pode revelar: aceitar ou desbloquear depois não conta quando foi lida
            $data = $c["status"] === 'aceito' && !$c["bloqueada"] ? ', visto_em = NOW()' : '';
            if ($msgs) chatSql($conn, "UPDATE conversa_membros SET lida_ate = ?$data WHERE id_conversa = ? AND id_usuario = ? AND lida_ate < ?", "iiii", end($msgs)["id"], $c["id"], $eu, end($msgs)["id"]);
            $r = ['sucess' => true, 'conversa' => $publica($c), 'mensagens' => $msgs, 'visto' => vistoConversa($conn, $c, $eu)];
            // desde = primeira mensagem na tela: devolve as que ainda existem, para a tela tirar as apagadas
            // (lidas depois das novas: a que chegar no meio só sobra aqui, não some de lá)
            $desde = (int)($_GET["desde"] ?? 0);
            if ($desde > 0 && !($c["grupo"] && $c["status"] !== 'aceito')) $r['ids'] = array_column(chatSql($conn, "SELECT id FROM mensagens WHERE id_conversa = ? AND id >= ?", "ii", $c["id"], $desde), 'id');
            responderJson($r);

        case 'enviar':
            $c = $minha($_POST["id"] ?? 0);
            $texto = $_POST["texto"] ?? '';
            if (!is_string($texto)) $erro('Texto inválido.');
            $texto = trim(str_replace("\r\n", "\n", $texto)); // o FormData manda a quebra de linha como \r\n: conta 1, como no navegador
            if (!mb_check_encoding($texto, 'UTF-8')) $erro('Texto inválido.');
            if ($texto === '') $erro('Escreva uma mensagem.');
            if (mb_strlen($texto) > 500) $erro('A mensagem pode ter no máximo 500 caracteres.');
            if ($c["bloqueada"]) $erro('Não é possível enviar mensagens nesta conversa.', 403);
            if ($c["status"] !== 'aceito') $erro('Aceite a solicitação para responder.', 403);
            $limite('chat_msg', 30, 60);
            // uid do aparelho: reenviar depois de uma resposta perdida devolve a mesma mensagem
            $uid = is_string($_POST["uid"] ?? null) && preg_match('/^[0-9a-f-]{36}$/', $_POST["uid"]) ? $_POST["uid"] : null;
            $id = enviarMensagem($conn, $c["id"], $eu, $texto, $uid);
            responderJson(['sucess' => true, 'id' => $id]);

        case 'apagar': // só quem escreveu; some para todos, também em conversa bloqueada ou ainda não aceita
            $c = $minha($_POST["id"] ?? 0);
            if (!chatSql($conn, "DELETE FROM mensagens WHERE id = ? AND id_conversa = ? AND id_usuario = ?", "iii", (int)($_POST["mensagem"] ?? 0), $c["id"], $eu)) $erro('Mensagem não encontrada.', 404);
            responderJson(['sucess' => true]);

        case 'iniciar': // conversa privada com alguém (nova vira solicitação para a outra pessoa)
            $outro = (int)($_POST["idUsuario"] ?? 0);
            if (!$podeContatar($outro)) $erro('Não é possível conversar com esta pessoa.', 403);
            $limite('chat_novo', 15, 3600);
            responderJson(['sucess' => true, 'id' => abrirConversaPrivada($conn, $eu, $outro)]);

        case 'grupo':
            $nome = trim(mb_substr($_POST["nome"] ?? '', 0, 60));
            $membros = array_values(array_unique(array_filter(array_map('intval', (array)($_POST["membros"] ?? [])), $podeContatar)));
            if ($nome === '') $erro('Dê um nome ao grupo.');
            if (!$membros) $erro('Escolha pelo menos uma pessoa.');
            $membros = array_slice($membros, 0, 50);
            $limite('chat_novo', 15, 3600);
            responderJson(['sucess' => true, 'id' => criarGrupo($conn, $eu, $nome, $membros)]);

        case 'aceitar':
            $c = $minha($_POST["id"] ?? 0);
            chatSql($conn, "UPDATE conversa_membros SET status = 'aceito' WHERE id_conversa = ? AND id_usuario = ?", "ii", $c["id"], $eu);
            responderJson(['sucess' => true]);

        case 'recusar': // conversa privada some para os dois; em grupo, só sai do grupo
        case 'sair':
            $c = $minha($_POST["id"] ?? 0);
            if (!$c["grupo"]) chatSql($conn, "DELETE FROM conversas WHERE id = ?", "i", $c["id"]);
            else chatSql($conn, "DELETE FROM conversa_membros WHERE id_conversa = ? AND id_usuario = ?", "ii", $c["id"], $eu);
            responderJson(['sucess' => true]);

        case 'bloquear': // da solicitação: bloqueia quem mandou e apaga a conversa
            $c = $minha($_POST["id"] ?? 0);
            if (!$c["outro"]) $erro('Só é possível bloquear numa conversa privada.');
            bloquearUsuario($conn, $eu, $c["outro"]["id"]);
            chatSql($conn, "DELETE FROM conversas WHERE id = ?", "i", $c["id"]);
            responderJson(['sucess' => true]);

        case 'usuarios': // busca de pessoas para nova conversa ou grupo
            $q = mb_substr(trim($_GET["q"] ?? ''), 0, 100);
            if (mb_strlen($q) < 2) responderJson(['sucess' => true, 'usuarios' => []]);
            $achados = buscarNaTabela($conn, "SELECT id, username, foto FROM usuarios WHERE username LIKE ? AND banido_em IS NULL ORDER BY username LIMIT 20", $q);
            responderJson(['sucess' => true, 'usuarios' => array_values(array_filter($achados, fn($u) => $podeContatar((int)$u["id"])))]);
    }
    $erro('Ação inválida.');
