<?php
    include "../includes/functions.php";

    if (!empty($_COOKIE["token"])) {
        $conn = connect();
        try { // este aparelho deixa de receber push; uma falha aqui não pode impedir o logout
            chatSql($conn, "DELETE FROM push_inscricoes WHERE token = ?", "s", $_COOKIE["token"]);
        } catch (mysqli_sql_exception $erro) {
            error_log($erro->getMessage());
        }
        $stmt = mysqli_prepare($conn, "DELETE FROM usuario_token WHERE token = ?");
        mysqli_stmt_bind_param($stmt, "s", $_COOKIE["token"]);
        mysqli_stmt_execute($stmt);
        disconnect($conn);
    }
    setcookie("token", "", ['expires' => time() - 3600, 'path' => '/']);

    header("Location: ../login.php");
    exit();
