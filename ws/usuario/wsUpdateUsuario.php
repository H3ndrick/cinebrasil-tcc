<?php 
    include "../../includes/conta.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $id = exigirLogin($conn);

        $usuario = getUsuarioById($conn, $id);
        $username = trim($_POST["username"] ?? '');
        $bio = mb_substr(trim($_POST["bio"] ?? ''), 0, 140);

        if(!usernameValido($username)){
            responderJson(['sucess' => false, 'mensagem' => 'O username deve ter de 3 a 20 letras, números, espaços, "_", "." ou "-".']);
        }
        if($username !== $usuario["username"] && verificarUsernameUsuario($conn, $username) > 0){
            responderJson(['sucess' => false, 'mensagem' => 'Esse username já está sendo usado por outra conta.']);
        }

        // a foto atual vem do banco, nunca do formulário
        $foto = imagensDoFormulario(['imgUser' => "uploads/users/fotoPerfil"], 512)['imgUser'] ?? $usuario["foto"];
        // só aceita um dos banners pré-definidos
        $banner = isset(bannersDisponiveis($id)[$_POST["banner"] ?? '']) ? $_POST["banner"] : $usuario["banner"];
        $ok = updateUsuario($conn, $id, $username, $foto, $bio, $banner);
        if($ok) setGostos($conn, $id, $_POST["generos"] ?? []);
        if($ok) {
            $privado = !empty($_POST["privado"]) ? 1 : 0;
            chatSql($conn, "UPDATE usuarios SET privado = ? WHERE id = ?", "ii", $privado, $id);
            // ao abrir a conta, quem estava esperando passa a seguir
            if (!$privado) foreach (chatSql($conn, "SELECT id_solicitante FROM pedidos_seguir WHERE id_alvo = ?", "i", $id) as $p) resolverPedidoSeguir($conn, (int)$p["id_solicitante"], $id, true);
        }
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Perfil atualizado com sucesso.']
            : ['sucess' => false, 'mensagem' => 'Não foi possível atualizar o perfil.']);
    }
