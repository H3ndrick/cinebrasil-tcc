<?php
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] !== "POST") responderJson(['sucess' => false, 'mensagem' => 'Método inválido.'], 405);

    $conn = connect();
    $idUser = exigirLogin($conn);
    $idFilme = (int)($_POST["idFilme"] ?? 0);

    $response = getFilmeById($conn, $idFilme)
        ? ['sucess' => true, 'naWatchlist' => alternarWatchlist($conn, $idUser, $idFilme)]
        : ['sucess' => false, 'mensagem' => 'Filme não encontrado.'];

    disconnect($conn);
    responderJson($response);
