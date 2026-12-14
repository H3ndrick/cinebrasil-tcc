<?php
    include "includes/functions.php";

    $page = max(1, (int)($_GET['page'] ?? 1));
    $params = [
        'region' => 'BR',
        'with_original_language' => 'pt',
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

    $genero = (int)($_GET['genero'] ?? 0);
    if (isset(GENEROS[$genero])) {
        $params['with_genres'] = $genero;
        $params['vote_count.gte'] = 5; // gêneros menores têm poucos votos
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
        $params['vote_count.gte'] = 5;
        $vistos = $gosto['vistos'];
    }

    $resposta = tmdbGet('discover/movie', $params) ?? $vazio;
    if ($vistos) $resposta['results'] = array_values(array_filter($resposta['results'] ?? [], fn($f) => !in_array($f['id'], $vistos)));
    responderJson($resposta);
