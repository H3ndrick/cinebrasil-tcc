<?php
include "includes/functions.php";

$page = min(500, max(1, (int)($_GET['page'] ?? 1))); // o TMDb recusa acima de 500
$query = is_string($_GET['query'] ?? null) ? mb_substr(trim($_GET['query']), 0, 100) : '';

if ($query === '') {
    responderJson(['error' => 'Query parameter is required'], 400);
}

$foraDoAr = fn() => responderJson(['error' => 'Não foi possível buscar agora.'], 502);

$searchData = tmdbGet('search/movie', ['query' => $query, 'page' => $page]);
if (!isset($searchData['results'])) $foraDoAr();

// só filme brasileiro e relevante: a própria busca já descarta quase tudo, e o país só é consultado para o que sobrou
$filteredResults = [];
foreach ($searchData['results'] as $movie) {
    if (($movie['original_language'] ?? '') !== 'pt' || !filmeRelevante($movie)) continue;
    if (brasileiroNoTmdb((int)$movie['id']) ?? $foraDoAr()) $filteredResults[] = $movie;
}

// filmes que a equipe adicionou (à mão ou de fora do filtro "brasileiro") também aparecem, na primeira página
if ($page === 1) {
    $conn = connect();
    $ids = array_column($filteredResults, 'id');
    $daEquipe = chatSql($conn, "SELECT id, id_tmdb, titulo, capa, dataDeLancamento FROM filmes WHERE adicionado_por IS NOT NULL AND titulo LIKE ? LIMIT 10", "s", '%' . $query . '%');
    $filteredResults = array_merge(array_map('filmeComoTmdb', array_filter($daEquipe, fn($f) => !in_array($f['id_tmdb'] ?? $f['id'], $ids))), $filteredResults);
}

// Retornar só filmes brasileiros encontrados
responderJson([
    'page' => $searchData['page'] ?? $page,
    'total_pages' => 1,
    'total_results' => count($filteredResults),
    'results' => $filteredResults
]);
