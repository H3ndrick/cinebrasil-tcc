<?php
    include "../../includes/functions.php";

    // feed: publicar (com menções e uma mídia), votar, excluir, carregar mais e buscar o que mencionar
    $conn = connect();
    $eu = exigirLogin($conn);
    $acao = $_REQUEST["acao"] ?? '';
    $erro = fn($msg, $status = 400) => responderJson(['sucess' => false, 'mensagem' => $msg], $status);

    switch ($acao) {
        case 'publicar':
            $texto = trim(mb_substr($_POST["texto"] ?? '', 0, 500));
            $temArquivo = ($_FILES["midia"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($texto === '' && !$temArquivo) $erro('Escreva alguma coisa ou anexe uma mídia.');
            [$texto, $filme] = prepararMencoes($conn, $texto, $_POST["mencoes"] ?? '[]');
            [$midia, $midiaTipo] = $temArquivo ? salvarMidiaFeed($_FILES["midia"]) : [null, null];
            if ($temArquivo && !$midia) $erro('Mídia inválida: use imagem (até 10 MB) ou vídeo MP4/WebM (até 25 MB).');
            chatSql($conn, "INSERT INTO feed_posts (id_usuario, texto, id_filme, midia, midia_tipo) VALUES (?, ?, ?, ?, ?)", "isiss", $eu, $texto, $filme, $midia, $midiaTipo);
            $item = getFeedPost($conn, mysqli_insert_id($conn));
            notificarMencoes($conn, $texto, $eu, "postFeed.php?id={$item["id"]}", 'num post');
            responderJson(['sucess' => true, 'html' => feedItemHtml($conn, $item, $eu)]);

        case 'votar': // repetir o mesmo voto desfaz
            $id = (int)($_POST["id"] ?? 0);
            $voto = (int)($_POST["voto"] ?? 0) === -1 ? -1 : 1;
            $alvo = getFeedPost($conn, $id);
            if (!$alvo || $alvo["retido"] || !podeVerPerfil($conn, $eu, $alvo["autor"])) $erro('Post não encontrado.', 404);
            $atual = chatSql($conn, "SELECT voto FROM feed_votos WHERE id_post = ? AND id_usuario = ?", "ii", $id, $eu)[0]["voto"] ?? 0;
            if ((int)$atual === $voto) chatSql($conn, "DELETE FROM feed_votos WHERE id_post = ? AND id_usuario = ?", "ii", $id, $eu);
            else {
                chatSql($conn, "REPLACE INTO feed_votos (id_post, id_usuario, voto) VALUES (?, ?, ?)", "iii", $id, $eu, $voto);
                notificarVoto($conn, $alvo["autor"], $eu, $voto, "postFeed.php?id=$id", 'no seu post');
            }
            responderJson(['sucess' => true, 'html' => votosFeedHtml($conn, $id, $eu)]);

        case 'reter': case 'liberar': // só administrador do site; retido some do feed, dos perfis e da página do post
            if (!isAdm($conn, $eu)) $erro('Só administradores.', 403);
            $id = (int)($_POST["id"] ?? 0);
            if (!getFeedPost($conn, $id)) $erro('Post não encontrado.', 404);
            chatSql($conn, "UPDATE feed_posts SET retido_em = " . ($acao === 'reter' ? 'COALESCE(retido_em, NOW())' : 'NULL') . " WHERE id = ?", "i", $id);
            responderJson(['sucess' => true, 'mensagem' => $acao === 'reter' ? 'Post retido para análise.' : 'Post liberado.']);

        case 'excluirRetido': // admin apaga de vez um post retido
            if (!isAdm($conn, $eu)) $erro('Só administradores.', 403);
            $ok = chatSql($conn, "DELETE FROM feed_posts WHERE id = ? AND retido_em IS NOT NULL", "i", (int)($_POST["id"] ?? 0));
            $ok ? responderJson(['sucess' => true]) : $erro('Post não encontrado.', 404);

        case 'excluir': // só o autor
            $id = (int)($_POST["id"] ?? 0);
            if (chatSql($conn, "SELECT 1 FROM feed_posts WHERE id = ? AND id_usuario = ? AND retido_em IS NOT NULL", "ii", $id, $eu)) $erro('Este post está em revisão pela moderação.', 403);
            $ok = chatSql($conn, "DELETE FROM feed_posts WHERE id = ? AND id_usuario = ?", "ii", $id, $eu);
            $ok ? responderJson(['sucess' => true]) : $erro('Post não encontrado.', 404);

        case 'comentar':
            $post = getFeedPost($conn, (int)($_POST["id"] ?? 0));
            if (!$post || $post["retido"] || bloqueou($conn, $post["autor"], $eu) || bloqueou($conn, $eu, $post["autor"]) || !podeVerPerfil($conn, $eu, $post["autor"])) $erro('Post não encontrado.', 404);
            $texto = trim(mb_substr($_POST["texto"] ?? '', 0, 500));
            if ($texto === '') $erro('Escreva um comentário.');
            [$texto] = prepararMencoes($conn, $texto, $_POST["mencoes"] ?? '[]');
            chatSql($conn, "INSERT INTO feed_comentarios (id_post, id_usuario, texto) VALUES (?, ?, ?)", "iis", $post["id"], $eu, $texto);
            $idComentario = mysqli_insert_id($conn);
            notificarMencoes($conn, $texto, $eu, "postFeed.php?id={$post["id"]}#comentario-$idComentario", 'num comentário');
            notificarComentario($conn, $texto, $post["autor"], $eu, "postFeed.php?id={$post["id"]}", 'no seu post');
            $c = chatSql($conn, "SELECT c.*, u.username, u.foto FROM feed_comentarios c JOIN usuarios u ON u.id = c.id_usuario WHERE c.id = ?", "i", $idComentario)[0];
            responderJson(['sucess' => true, 'html' => feedComentarioHtml($conn, $c, $eu, $post["autor"])]);

        case 'excluirComentario': // autor do comentário ou dono do post
            $ok = chatSql($conn, "DELETE c FROM feed_comentarios c JOIN feed_posts p ON p.id = c.id_post WHERE c.id = ? AND (c.id_usuario = ? OR p.id_usuario = ?)", "iii", (int)($_POST["id"] ?? 0), $eu, $eu);
            $ok ? responderJson(['sucess' => true]) : $erro('Comentário não encontrado.', 404);

        case 'mais':
            $itens = getFeed($conn, $eu, $_GET["antes"] ?? null);
            responderJson(['sucess' => true, 'html' => implode('', array_map(fn($i) => feedItemHtml($conn, $i, $eu), $itens)), 'fim' => count($itens) < FEED_PAGINA]);

        case 'mencionar': // o que dá para mencionar com @: pessoas, filmes do site, comunidades e listas
            $q = mb_substr(trim($_GET["q"] ?? ''), 0, 100);
            if ($q === '') responderJson(['sucess' => true, 'itens' => []]);
            $bloqueio = idsBloqueioMutuo($conn, $eu);
            $itens = [];
            // dentro de uma comunidade: só membros dela
            if ($idComunidade = (int)($_GET["comunidade"] ?? 0)) {
                foreach (buscarNaTabela($conn, "SELECT u.id, u.username, u.foto FROM usuarios u JOIN comunidade_usuarios cu ON cu.id_usuario = u.id AND cu.id_comunidade = $idComunidade WHERE u.username LIKE ? AND u.banido_em IS NULL ORDER BY u.username LIMIT 8", $q) as $x)
                    if (!in_array((int)$x["id"], $bloqueio, true)) $itens[] = ['tipo' => 'u', 'id' => (int)$x["id"], 'nome' => $x["username"], 'img' => $x["foto"], 'sub' => 'Membro'];
                responderJson(['sucess' => true, 'itens' => $itens]);
            }
            foreach (buscarNaTabela($conn, "SELECT id, username, foto FROM usuarios WHERE username LIKE ? AND banido_em IS NULL ORDER BY username LIMIT 6", $q) as $x)
                if (!in_array((int)$x["id"], $bloqueio, true)) $itens[] = ['tipo' => 'u', 'id' => (int)$x["id"], 'nome' => $x["username"], 'img' => $x["foto"], 'sub' => 'Pessoa'];
            foreach (buscarNaTabela($conn, "SELECT id, titulo, capa, LEFT(dataDeLancamento, 4) AS ano FROM filmes WHERE titulo LIKE ? ORDER BY titulo LIMIT 4", $q) as $x)
                $itens[] = ['tipo' => 'f', 'id' => (int)$x["id"], 'nome' => $x["titulo"], 'img' => $x["capa"], 'sub' => 'Filme · ' . $x["ano"]];
            foreach (buscarNaTabela($conn, "SELECT id, titulo, capa FROM comunidades WHERE titulo LIKE ? ORDER BY titulo LIMIT 3", $q) as $x)
                $itens[] = ['tipo' => 'c', 'id' => (int)$x["id"], 'nome' => $x["titulo"], 'img' => $x["capa"], 'sub' => 'Comunidade'];
            foreach (buscarNaTabela($conn, "SELECT id, titulo FROM listas l WHERE titulo LIKE ? AND watchlist_de IS NULL AND privada = 0 AND " . sqlPerfilVisivel('l.idCriadorLista', $eu) . " ORDER BY titulo LIMIT 3", $q) as $x)
                $itens[] = ['tipo' => 'l', 'id' => (int)$x["id"], 'nome' => $x["titulo"], 'img' => null, 'sub' => 'Lista'];
            responderJson(['sucess' => true, 'itens' => $itens]);
    }
    $erro('Ação inválida.');
