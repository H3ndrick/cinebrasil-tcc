<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $idElementoPai = (int)($_POST["idElementoPai"] ?? 0);
        $postPai = $idElementoPai ? getPostById($conn, $idElementoPai) : false;
        [$comentario] = prepararMencoes($conn, trim($_POST["comentario"] ?? ''), $_POST["mencoes"] ?? '[]', $postPai["comunidade_id"] ?? null);

        if($postPai && !podeVerPost($conn, $postPai, $idUser)){
            $response = ['sucess' => false, 'mensagem' => 'Você não tem acesso a esta publicação.'];
        } else if($postPai && isPostRetido($conn, $postPai["id"])){
            $response = ['sucess' => false, 'mensagem' => 'Esta publicação está em revisão pela moderação.'];
        } else if($comentario === '' || !$postPai){
            $response = ['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.'];
        } else {
            // a comunidade vem do post pai, não do cliente
            $idPost = createPost($conn, $idElementoPai, $postPai["comunidade_id"], $idUser, '', e($comentario), date("Y-m-d H:i:s"));
            if ($idPost) notificarMencoes($conn, $comentario, $idUser, "post.php?idPost=$idElementoPai#containerPost-$idPost", 'num comentário em ' . getComunidadeById($conn, $postPai["comunidade_id"])["titulo"]);

            $response = $idPost
                ? ['sucess' => true, 'mensagem' => 'Comentario criado com sucesso!', 'idComunidade' => $postPai["comunidade_id"], 'idComentario' => $idPost]
                : ['sucess' => false, 'mensagem' => 'Algo deu errado, o comentário não foi criado com sucesso.'];
        }

        disconnect($conn);
        responderJson($response);
    }
