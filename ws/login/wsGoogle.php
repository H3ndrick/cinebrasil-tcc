<?php
    include "../../includes/google.php";

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        responderJson(['success' => false, 'mensagem' => 'Método não permitido.'], 405);
    }
    responderJson(googleResponder(connect(), $_POST));
