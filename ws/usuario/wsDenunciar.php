<?php
    include "../../includes/functions.php";

    // denúncia de perfil, avaliação ou publicação/comentário: vai para a área de denúncias dos admins
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idLogado = exigirLogin($conn);
        $tipo = $_POST["tipo"] ?? 'usuario';
        $motivo = $_POST["motivo"] ?? '';
        $detalhes = mb_substr(trim($_POST["detalhes"] ?? ''), 0, 500);
        $idPost = $idFilme = $idFeed = null;

        // o autor sempre vem do banco, nunca do cliente (exceto na avaliação, cuja chave é filme + autor)
        if($tipo === 'post'){
            $post = getPostById($conn, (int)($_POST["idPost"] ?? 0));
            $idPost = $post ? (int)$post["id"] : null;
            $id = $post ? (int)$post["usuario_id"] : 0;
        } elseif($tipo === 'feed'){
            $feed = chatSql($conn, "SELECT id, id_usuario FROM feed_posts WHERE id = ?", "i", (int)($_POST["idFeed"] ?? 0))[0] ?? null;
            $idFeed = $feed ? (int)$feed["id"] : null;
            $id = $feed ? (int)$feed["id_usuario"] : 0;
        } elseif($tipo === 'analise'){
            $idFilme = (int)($_POST["idFilme"] ?? 0);
            $id = (int)($_POST["idAutor"] ?? 0);
            if(!getAnaliseById($conn, $idFilme, $id)) $id = 0;
        } else {
            $tipo = 'usuario';
            $id = (int)($_POST["idUsuario"] ?? 0);
            if(!getUsuarioById($conn, $id)) $id = 0;
        }

        if(!$id || $id === $idLogado){
            responderJson(['sucess' => false, 'mensagem' => 'Não é possível denunciar isto.'], 400);
        }
        if(!isset(motivosDenuncia()[$motivo])){
            responderJson(['sucess' => false, 'mensagem' => 'Escolha um motivo.']);
        }
        if($motivo === 'outro' && $detalhes === ''){
            responderJson(['sucess' => false, 'mensagem' => 'Conte rapidamente o que aconteceu.']);
        }
        if(temDenunciaAberta($conn, $idLogado, $tipo, $id, $idPost, $idFilme, $idFeed)){
            responderJson(['sucess' => false, 'mensagem' => 'Você já denunciou isto. A denúncia está em análise.']);
        }

        $ok = criarDenuncia($conn, $idLogado, $tipo, $id, $idPost, $idFilme, $motivo, $detalhes, $idFeed);
        disconnect($conn);
        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Denúncia enviada.']
            : ['sucess' => false, 'mensagem' => 'Não foi possível enviar a denúncia agora.']);
    }
