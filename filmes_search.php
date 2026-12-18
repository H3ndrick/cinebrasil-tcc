<?php
include "includes/functions.php";

$apiKey = TMDB_API_KEY;
$page = max(1, (int)($_GET['page'] ?? 1));
$query = mb_substr(trim($_GET['query'] ?? ''), 0, 100);

if (!$query) {
    responderJson(['error' => 'Query parameter is required'], 400);
}

// Buscar filmes pelo texto, com língua em pt-BR
$searchData = tmdbGet('search/movie', ['query' => $query, 'page' => $page]);

$filteredResults = [];
$multiHandle = curl_multi_init();
$curlHandles = [];

// Criar requisições paralelas para detalhes dos filmes
foreach ($searchData['results'] ?? [] as $movie) {
    $movieId = $movie['id'];
    $detailsUrl = "https://api.themoviedb.org/3/movie/$movieId?api_key=$apiKey&language=pt-BR";

    $chDetails = curl_init();
    curl_setopt($chDetails, CURLOPT_URL, $detailsUrl);
    curl_setopt($chDetails, CURLOPT_RETURNTRANSFER, true);
    curl_multi_add_handle($multiHandle, $chDetails);

    $curlHandles[$movieId] = $chDetails;
}

// Executar todas as requisições em paralelo
$running = null;
do {
    curl_multi_exec($multiHandle, $running);
    curl_multi_select($multiHandle);
} while ($running > 0);

// Processar respostas e filtrar por país Brasil
foreach ($curlHandles as $movieId => $chDetails) {
    $detailsResponse = curl_multi_getcontent($chDetails);
    $detailsData = json_decode($detailsResponse, true);

    $hasBrazil = false;
    if (!empty($detailsData['production_countries'])) {
        foreach ($detailsData['production_countries'] as $country) {
            if ($country['iso_3166_1'] === 'BR') {
                $hasBrazil = true;
                break;
            }
        }
    }

    if ($hasBrazil) {
        // Procurar o filme original no array inicial para pegar os dados básicos
        foreach ($searchData['results'] as $movie) {
            if ($movie['id'] == $movieId) {
                $filteredResults[] = $movie;
                break;
            }
        }
    }

    curl_multi_remove_handle($multiHandle, $chDetails);
    curl_close($chDetails);
}

curl_multi_close($multiHandle);

// filmes que a equipe adicionou (à mão ou de fora do filtro "brasileiro") também aparecem, na primeira página
if ($page === 1) {
    $conn = connect();
    $ids = array_column($filteredResults, 'id');
    $daEquipe = chatSql($conn, "SELECT id, titulo, capa, dataDeLancamento FROM filmes WHERE adicionado_por IS NOT NULL AND titulo LIKE ? LIMIT 10", "s", '%' . $query . '%');
    $filteredResults = array_merge(array_map('filmeComoTmdb', array_filter($daEquipe, fn($f) => !in_array((int)$f['id'], $ids))), $filteredResults);
}

// Retornar só filmes brasileiros encontrados
responderJson([
    'page' => $searchData['page'] ?? 1,
    'total_pages' => 1,
    'total_results' => count($filteredResults),
    'results' => $filteredResults
]);
