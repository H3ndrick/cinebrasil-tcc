<?php 
    include "../../includes/conta.php";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = trim($_POST["email"] ?? '');
        $senha = $_POST["password"] ?? '';
        $volta = destinoAposLogin($_POST["volta"] ?? null);

        if ($email === '' || $senha === '') {
            responderJson(['success' => false, 'mensagem' => 'Usuário e senha devem estar preenchidos']);
        }
        if (count(tentativasRecentes('login', 900)) >= 5) {
            responderJson(['success' => false, 'mensagem' => 'Muitas tentativas. Aguarde 15 minutos.']);
        }

        $conn = connect();
        $user = validaLogin($conn, $email, $senha);

        if (!$user) {
            registrarTentativa('login', 900);
            responderJson(['success' => false, 'mensagem' => 'E-mail ou senha inválidos']);
        }

        $conta = getContaById($conn, $user["id"]);

        // senha certa, mas conta banida/suspensa: avisa o motivo e não abre sessão
        if ($bloqueio = bloqueioConta($conta)) {
            disconnect($conn);
            responderJson(['success' => false, 'bloqueada' => true, 'mensagem' => $bloqueio]);
        }

        if ($conta["twofa_email"]) {
            // 2ª etapa: o usuário pendente fica só na sessão deste navegador
            session_regenerate_id(true);
            $_SESSION['2fa_pendente'] = ['id' => $conta["id"], 'email' => $conta["email"], 'em' => time(), 'erros' => 0, 'volta' => $volta];
            enviarCodigoLogin($conn, $conta);
            disconnect($conn);
            responderJson(['success' => true, 'doisFatores' => true, 'mensagem' => 'Enviamos um código para o seu e-mail.']);
        }

        limparTentativas('login');
        iniciarSessaoUsuario($conn, $conta["id"]);
        disconnect($conn);
        responderJson(['success' => true, 'mensagem' => 'Login efetuado com sucesso', 'redirect' => $volta]);
    }
