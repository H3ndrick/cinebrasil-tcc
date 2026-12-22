<?php
    include "../../includes/functions.php";

    // admin: busca no TMDb (GET), adiciona do TMDb sem o filtro de "brasileiro" ou cadastra à mão (POST)
    $conn = connect();
    $eu = exigirLogin($conn);
    if (!isAdm($conn, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Só administradores.'], 403);

    if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET["pessoa"])) { // pessoas do TMDb para direção/elenco
        $busca = tmdbGet('search/person', ['query' => mb_substr(trim($_GET["pessoa"]), 0, 100), 'include_adult' => 'false']);
        responderJson(['pessoas' => array_map(fn($p) => [
            'id' => (int)$p['id'], 'nome' => $p['name'], 'departamento' => ['Acting' => 'Atuação', 'Directing' => 'Direção'][$p['known_for_department'] ?? ''] ?? ($p['known_for_department'] ?? ''),
            'foto' => !empty($p['profile_path']) ? "https://image.tmdb.org/t/p/w92{$p['profile_path']}" : null,
        ], array_slice($busca['results'] ?? [], 0, 6))]);
    }

    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        $busca = tmdbGet('search/movie', ['query' => mb_substr(trim($_GET["q"] ?? ''), 0, 100), 'year' => (int)($_GET["ano"] ?? 0) ?: null]);
        $ids = array_column($busca['results'] ?? [], 'id');
        $temos = $ids ? array_column(chatSql($conn, "SELECT id FROM filmes WHERE id IN (" . implode(',', array_map('intval', $ids)) . ")"), 'id') : [];
        responderJson(['filmes' => array_map(fn($f) => [
            'id' => $f['id'], 'titulo' => $f['title'], 'ano' => substr($f['release_date'] ?? '', 0, 4),
            'capa' => $f['poster_path'] ? "https://image.tmdb.org/t/p/w185{$f['poster_path']}" : null,
            'noCatalogo' => in_array($f['id'], $temos),
        ], array_slice($busca['results'] ?? [], 0, 8))]);
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $acao = $_POST["acao"] ?? '';
        $idSugestao = (int)($_POST["sugestao"] ?? 0);

        if ($acao === 'excluir') {
            $id = (int)($_POST["id"] ?? 0);
            responderJson(excluirFilme($conn, $id, $eu) ? ['sucess' => true] : ['sucess' => false, 'mensagem' => 'Não foi possível excluir o filme.']);
        }

        if ($acao === 'editar') {
            $id = (int)($_POST["id"] ?? 0);
            $filme = getFilmeById($conn, $id);
            $titulo = trim($_POST["titulo"] ?? '');
            $data = $_POST["data"] ?? '';
            if (!$filme) responderJson(['sucess' => false, 'mensagem' => 'Filme não encontrado.'], 404);
            if ($titulo === '' || !DateTime::createFromFormat('Y-m-d', $data)) responderJson(['sucess' => false, 'mensagem' => 'Título e data de lançamento são obrigatórios.']);
            $capa = $filme["capa"];
            $foto = $filme["foto"];
            foreach (['capa' => &$capa, 'banner' => &$foto] as $campo => &$atual) {
                if (($_FILES[$campo]["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $novo = salvarImagemUpload($_FILES[$campo], 'uploads/filmes');
                if (!$novo) responderJson(['sucess' => false, 'mensagem' => 'Imagem inválida (JPG, PNG ou WEBP, até 5 MB).']);
                if (str_starts_with($atual, 'uploads/filmes/') && is_file("../../$atual")) @unlink("../../$atual");
                $atual = $novo;
            }
            unset($atual);
            chatSql($conn, "UPDATE filmes SET titulo = ?, dataDeLancamento = ?, sinopse = ?, capa = ?, foto = ? WHERE id = ?", "sssssi",
                mb_substr($titulo, 0, 255), $data, trim($_POST["sinopse"] ?? '') ?: 'Sinopse indisponível.', $capa, $foto, $id);
            if ($foto !== $filme["foto"]) { // banner novo vale mais que o fundo achado no TMDb
                $arq = '../../storage/backdrops.json';
                $cache = is_file($arq) ? (json_decode(file_get_contents($arq), true) ?: []) : [];
                $cache[(string)$id] = null;
                file_put_contents($arq, json_encode($cache), LOCK_EX);
            }
            chatSql($conn, "UPDATE filmes SET direcao = ?, elenco = ? WHERE id = ?", "ssi", creditosJson($_POST["direcao"] ?? ''), creditosJson($_POST["elenco"] ?? ''), $id);
            @unlink("../../storage/tmdb/$id-v5.json"); // título novo: refaz os detalhes
            resolverReportesFilme($conn, $id, 'editado', $eu);
            responderJson(['sucess' => true, 'idFilme' => $id]);
        }

        if ($acao === 'tmdb') {
            $id = (int)($_POST["id"] ?? 0);
            chatSql($conn, "DELETE FROM filmes_removidos WHERE id = ?", "i", $id); // admin pode trazer de volta
            if (!filmeJaCadastrado($conn, $id)) {
                $f = tmdbGet("movie/$id");
                if (!$f || empty($f["release_date"])) responderJson(['sucess' => false, 'mensagem' => 'Filme não encontrado no TMDb (ou sem data de lançamento).']);
                $capa = $f["poster_path"] ? "https://image.tmdb.org/t/p/w500" . $f["poster_path"] : "assets/img/capa-filme.png";
                $foto = $f["backdrop_path"] ? "https://image.tmdb.org/t/p/w1280" . $f["backdrop_path"] : $capa;
                if (!createFilme($conn, $id, $f["title"], $f["release_date"], $f["overview"] ?: 'Sinopse indisponível.', $capa, $foto, $id)) responderJson(['sucess' => false, 'mensagem' => 'Não foi possível salvar o filme.']);
            }
        } elseif ($acao === 'manual') {
            $titulo = trim($_POST["titulo"] ?? '');
            $data = $_POST["data"] ?? '';
            if ($titulo === '' || !DateTime::createFromFormat('Y-m-d', $data)) responderJson(['sucess' => false, 'mensagem' => 'Título e data de lançamento são obrigatórios.']);
            $capa = salvarImagemUpload($_FILES["capa"] ?? null, 'uploads/filmes');
            if (!$capa) responderJson(['sucess' => false, 'mensagem' => 'Envie a capa (JPG, PNG ou WEBP, até 5 MB).']);
            $foto = salvarImagemUpload($_FILES["banner"] ?? null, 'uploads/filmes') ?? $capa;
            $id = max(FILME_MANUAL, (int)chatSql($conn, "SELECT COALESCE(MAX(id), 0) + 1 AS p FROM filmes WHERE id >= ?", "i", FILME_MANUAL)[0]["p"]);
            if (!createFilme($conn, $id, mb_substr($titulo, 0, 255), $data, trim($_POST["sinopse"] ?? '') ?: 'Sinopse indisponível.', $capa, $foto)) responderJson(['sucess' => false, 'mensagem' => 'Não foi possível salvar o filme.']);
            chatSql($conn, "UPDATE filmes SET direcao = ?, elenco = ? WHERE id = ?", "ssi", creditosJson($_POST["direcao"] ?? ''), creditosJson($_POST["elenco"] ?? ''), $id);
        } else {
            responderJson(['sucess' => false, 'mensagem' => 'Ação inválida.'], 400);
        }

        chatSql($conn, "UPDATE filmes SET adicionado_por = COALESCE(adicionado_por, ?) WHERE id = ?", "ii", $eu, $id);
        if ($idSugestao) atenderSugestao($conn, $idSugestao, $id, $eu);
        responderJson(['sucess' => true, 'idFilme' => $id]);
    }
