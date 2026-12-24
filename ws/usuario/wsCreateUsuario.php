<?php 
    include "../../includes/conta.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $username = trim($_POST["username"] ?? '');
        $email = trim($_POST["email"] ?? '');
        $password = $_POST["password"] ?? '';

        if(!usernameValido($username)){
            responderJson(['sucess' => false, 'mensagem' => 'O username deve ter de 3 a 20 letras, números, espaços, "_", "." ou "-".']);
        }
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            responderJson(['sucess' => false, 'mensagem' => 'Digite um e-mail válido.']);
        }
        if($erro = erroSenha($password)){
            responderJson(['sucess' => false, 'mensagem' => $erro]);
        }
        if(($_POST["termos"] ?? '') !== '1'){
            responderJson(['sucess' => false, 'mensagem' => 'Você precisa aceitar os Termos de Uso e a Política de Privacidade.']);
        }
        if(count(tentativasRecentes('cadastro', 3600)) >= 5){
            responderJson(['sucess' => false, 'mensagem' => 'Muitos cadastros a partir desta rede. Tente mais tarde.']);
        }

        $conn = connect();

        if(verificarUsernameUsuario($conn, $username) > 0){
            responderJson(['sucess' => false, 'mensagem' => 'Esse username já está sendo usado por outra conta.']);
        }
        if(verificarEmailUsuario($conn, $email) > 0){
            responderJson(['sucess' => false, 'mensagem' => 'Esse e-mail já está associado a outra conta.']);
        }

        $foto = imagensDoFormulario(['imgUser' => "uploads/users/fotoPerfil"], 512)['imgUser'] ?? "assets/img/fotoPerfilVazia.png";
        $idUsuario = createUsuario($conn, $username, $email, $password, $foto);

        if($idUsuario){
            registrarTentativa('cadastro', 3600);
            setGostos($conn, $idUsuario, $_POST["generos"] ?? []);
            // prova do aceite (LGPD): data, hora e versão dos termos
            $versao = TERMOS_VERSAO;
            $stmt = mysqli_prepare($conn, "UPDATE usuarios SET termos_aceitos_em = NOW(), termos_versao = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $versao, $idUsuario);
            mysqli_stmt_execute($stmt);
            enviarConfirmacaoEmail($conn, ['id' => $idUsuario, 'username' => $username, 'email' => $email]);
        }
        disconnect($conn);

        responderJson($idUsuario
            ? ['sucess' => true, 'mensagem' => 'Conta registrada! Enviamos um link de confirmação para o seu e-mail.']
            : ['sucess' => false, 'mensagem' => 'Não foi possível cadastrar o usuário.']);
    }
