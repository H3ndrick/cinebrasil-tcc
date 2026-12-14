<?php
    include "../includes/functions.php";

    if (!empty($_COOKIE["token"])) {
        $conn = connect();
        $stmt = mysqli_prepare($conn, "DELETE FROM usuario_token WHERE token = ?");
        mysqli_stmt_bind_param($stmt, "s", $_COOKIE["token"]);
        mysqli_stmt_execute($stmt);
        disconnect($conn);
    }
    setcookie("token", "", ['expires' => time() - 3600, 'path' => '/']);

    header("Location: ../login.php");
    exit();
