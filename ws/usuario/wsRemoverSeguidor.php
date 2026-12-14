<?php
    include "../../includes/functions.php";

    // tira alguém dos meus seguidores (ele deixa de me seguir; nada é avisado)
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $conn = connect();
        $eu = exigirLogin($conn);
        $id = (int)($_POST["idUsuario"] ?? 0);
        if (!isFollowing($conn, $id, $eu)) responderJson(['sucess' => false, 'mensagem' => 'Essa pessoa não segue você.'], 404);
        unfollowUser($conn, $id, $eu);
        $total = getFollowersCount($conn, $eu);
        disconnect($conn);
        responderJson(['sucess' => true, 'seguidores' => $total]);
    }
