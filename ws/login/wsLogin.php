<?php 
    include "../../includes/conta.php";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $login = trim($_POST["email"] ?? ''); // e-mail ou @usuário (o campo continua se chamando email)
        $senha = $_POST["password"] ?? '';
        $volta = destinoAposLogin($_POST["volta"] ?? null);

        if ($login === '' || $senha === '') {
            responderJson(['success' => false, 'mensagem' => 'E-mail ou usuário e senha devem estar preenchidos']);
        }
        if (count(tentativasRecentes('login', 900)) >= 5) {
            responderJson(['success' => false, 'mensagem' => 'Muitas tentativas. Aguarde 15 minutos.']);
        }

        $conn = connect();
        $user = validaLogin($conn, $login, $senha);

        if (!$user) {
            registrarTentativa('login', 900);
            responderJson(['success' => false, 'mensagem' => 'E-mail, usuário ou senha inválidos']);
        }

        responderJson(concluirLogin($conn, getContaById($conn, $user["id"]), $volta));
    }
