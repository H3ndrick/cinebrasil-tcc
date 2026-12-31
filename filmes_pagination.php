<?php
    include "includes/functions.php";

    $page = max(1, (int)($_GET['page'] ?? 1));
    $params = [
        'region' => 'BR',
        'with_original_language' => 'pt',
        'with_origin_country' => 'BR', // só filme brasileiro (mesma regra de filmeBrasileiro)
        'page' => $page,
        'sort_by' => 'popularity.desc',
        'vote_count.gte' => 35,
    ];
    $vazio = ['page' => 1, 'total_pages' => 1, 'total_results' => 0, 'results' => []];
    $vistos = [];

    // fileira "Adicionados pela equipe": vem do banco, não do TMDb
    if (!empty($_GET['equipe'])) {
        $conn = connect();
        $porPagina = 20;
        $total = (int)chatSql($conn, "SELECT COUNT(*) n FROM filmes WHERE adicionado_por IS NOT NULL")[0]["n"];
        $filmes = chatSql($conn, "SELECT id, titulo, capa, dataDeLancamento FROM filmes WHERE adicionado_por IS NOT NULL ORDER BY id DESC LIMIT ? OFFSET ?", "ii", $porPagina, ($page - 1) * $porPagina);
        responderJson(['page' => $page, 'total_pages' => max(1, (int)ceil($total / $porPagina)), 'total_results' => $total, 'results' => array_map('filmeComoTmdb', $filmes)]);
    }

    // "Últimos lançamentos": estreias do último ano, do mais novo para o mais antigo, só as que dá para cadastrar
    // (brasileiras e relevantes: o discover traz muita coisa independente sem votos). Cada página nossa junta 3 do TMDb e fica em cache por 6h.
    if (!empty($_GET['lancamentos'])) {
        if ($page > 40) responderJson($vazio); // a página é livre na URL e cada uma vira um arquivo de cache
        $arquivo = __DIR__ . "/storage/tmdb/lancamentos-$page.json";
        if (is_file($arquivo) && filemtime($arquivo) > time() - 6 * 3600) responderJson(json_decode(file_get_contents($arquivo), true));
        $params = ['with_original_language' => 'pt', 'with_origin_country' => 'BR', 'sort_by' => 'primary_release_date.desc',
            'primary_release_date.lte' => date('Y-m-d'), 'primary_release_date.gte' => date('Y-m-d', strtotime('-1 year'))];
        $achados = []; $completo = true; $totalTmdb = 500; // o total real chega na 1ª resposta e encerra o laço
        for ($p = ($page - 1) * 3 + 1; $p < $page * 3 + 1 && $p <= $totalTmdb; $p++) {
            $r = tmdbGet('discover/movie', $params + ['page' => $p]);
            $completo = $completo && $r !== null;
            $totalTmdb = min((int)($r['total_pages'] ?? 1), 500);
            foreach ($r['results'] ?? [] as $f) {
                $brasileiro = filmeRelevante($f) ? brasileiroNoTmdb((int)$f['id']) : false;
                if ($brasileiro) $achados[] = $f;
                $completo = $completo && $brasileiro !== null;
            }
        }
        $resposta = ['page' => $page, 'total_pages' => max(1, (int)ceil($totalTmdb / 3)), 'results' => $achados];
        // TMDb falhou no meio: não guarda a lista pela metade; vale mais a anterior, mesmo vencida
        if (!$completo && is_file($arquivo)) responderJson(json_decode(file_get_contents($arquivo), true));
        if ($completo && ($achados || $totalTmdb > 1)) { @mkdir(dirname($arquivo), 0775, true); file_put_contents($arquivo, json_encode($resposta), LOCK_EX); }
        responderJson($resposta);
    }

    $genero = (int)($_GET['genero'] ?? 0);
    if (isset(GENEROS[$genero])) {
        $params['with_genres'] = $genero;
        $params['vote_count.gte'] = 35; // mesma relevância mínima do catálogo (filmeRelevante)
    }

    // "Para você": gêneros com saldo positivo (OU), sem os que o usuário avaliou mal, sem os que já avaliou
    if (($_GET['para'] ?? '') === 'voce') {
        $conn = connect();
        $id = idUsuarioLogado($conn);
        $gosto = $id ? perfilGosto($conn, $id) : null;
        disconnect($conn);
        if (!$gosto || !$gosto['gosta']) responderJson($vazio + ['sem_gosto' => true]);
        $params['with_genres'] = implode('|', $gosto['gosta']);
        if ($gosto['evita']) $params['without_genres'] = implode(',', $gosto['evita']);
        $params['vote_count.gte'] = 35;
        $vistos = $gosto['vistos'];
    }

    $resposta = tmdbGet('discover/movie', $params) ?? $vazio;
    if ($vistos) $resposta['results'] = array_values(array_filter($resposta['results'] ?? [], fn($f) => !in_array($f['id'], $vistos)));
    responderJson($resposta);
