<?php
    include "../../includes/functions.php";

    // usuário sugere um filme para o catálogo; admin dispensa (adicionar é em wsAdminFilme)
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $acao = $_POST["acao"] ?? '';

        if ($acao === 'enviar') {
            $titulo = trim($_POST["titulo"] ?? '');
            $ano = (int)($_POST["ano"] ?? 0);
            $link = trim($_POST["link"] ?? '');
            if ($titulo === '') responderJson(['sucess' => false, 'mensagem' => 'Informe o título do filme.']);
            if ($ano && ($ano < 1895 || $ano > (int)date('Y') + 2)) responderJson(['sucess' => false, 'mensagem' => 'Ano inválido.']);
            if ($link !== '' && !preg_match('#^https?://#i', $link)) responderJson(['sucess' => false, 'mensagem' => 'O link precisa começar com http:// ou https://']);
            $abertas = chatSql($conn, "SELECT COUNT(*) n FROM sugestoes WHERE id_usuario = ? AND status = 'aberta'", "i", $eu)[0]["n"];
            if ($abertas >= 5) responderJson(['sucess' => false, 'mensagem' => 'Você já tem 5 sugestões aguardando. Espere a equipe analisar.']);
            chatSql($conn, "INSERT INTO sugestoes (id_usuario, titulo, ano, direcao, link, motivo) VALUES (?, ?, ?, ?, ?, ?)", "isisss",
                $eu, mb_substr($titulo, 0, 150), $ano ?: null, mb_substr(trim($_POST["direcao"] ?? ''), 0, 120) ?: null,
                mb_substr($link, 0, 255) ?: null, mb_substr(trim($_POST["motivo"] ?? ''), 0, 500) ?: null);
            responderJson(['sucess' => true]);
        }

        if ($acao === 'dispensar') {
            if (!isAdm($conn, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Só administradores.'], 403);
            chatSql($conn, "UPDATE sugestoes SET status = 'dispensada', resolvido_por = ?, resolvido_em = NOW() WHERE id = ? AND status = 'aberta'", "ii", $eu, (int)($_POST["id"] ?? 0));
            responderJson(['sucess' => true]);
        }
        responderJson(['sucess' => false, 'mensagem' => 'Ação inválida.'], 400);
    }
