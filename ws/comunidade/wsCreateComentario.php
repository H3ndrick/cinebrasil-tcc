<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $idElementoPai = (int)($_POST["idElementoPai"] ?? 0);
        $postPai = $idElementoPai ? getPostById($conn, $idElementoPai) : false;
        $digitado = trim(str_replace("\r\n", "\n", $_POST["comentario"] ?? '')); // o FormData manda \r\n: a quebra conta 1, como no navegador
        [$comentario] = prepararMencoes($conn, $digitado, $_POST["mencoes"] ?? '[]', $postPai["comunidade_id"] ?? null);

        if(mb_strlen($digitado) > 500){
            $response = ['sucess' => false, 'mensagem' => 'O comentário pode ter no máximo 500 caracteres.'];
        } else if($postPai && !podeVerPost($conn, $postPai, $idUser)){
            $response = ['sucess' => false, 'mensagem' => 'Você não tem acesso a esta publicação.'];
        } else if($postPai && $postPai["elemento_pai_id"]){
            $response = ['sucess' => false, 'mensagem' => 'Só dá para comentar em publicações, não em outro comentário.'];
        } else if($postPai && isPostRetido($conn, $postPai["id"])){
            $response = ['sucess' => false, 'mensagem' => 'Esta publicação está em revisão pela moderação.'];
        } else if($comentario === '' || !$postPai){
            $response = ['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.'];
        } else {
            // a comunidade vem do post pai, não do cliente
            $idPost = createPost($conn, $idElementoPai, $postPai["comunidade_id"], $idUser, '', e($comentario), date("Y-m-d H:i:s"));
            $comunidade = getComunidadeById($conn, $postPai["comunidade_id"])["titulo"];
            if ($idPost) notificarMencoes($conn, $comentario, $idUser, "post.php?idPost=$idElementoPai#containerPost-$idPost", 'num comentário em ' . $comunidade);
            if ($idPost && podeVerPost($conn, $postPai, $postPai["usuario_id"])) notificarComentario($conn, $comentario, $postPai["usuario_id"], $idUser, "post.php?idPost=$idElementoPai", 'na sua publicação em ' . $comunidade);

            $response = $idPost
                ? ['sucess' => true, 'mensagem' => 'Comentario criado com sucesso!', 'idComunidade' => $postPai["comunidade_id"], 'idComentario' => $idPost]
                : ['sucess' => false, 'mensagem' => 'Algo deu errado, o comentário não foi criado com sucesso.'];
        }

        disconnect($conn);
        responderJson($response);
    }
