<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $titulo = trim($_POST["titulo"] ?? '');
        $idComunidade = (int)($_POST["idComunidade"] ?? 0);
        $conteudo = mencoesSoDeMembros($conn, mencoesPorNome($conn, sanitizeHtml($_POST["conteudo"] ?? '')), $idComunidade);

        if($titulo === '' || trim(strip_tags($conteudo)) === '' || !$idComunidade){
            $response = ['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.'];
        } else if(!isMembro($conn, $idComunidade, $idUser)){
            $response = ['sucess' => false, 'mensagem' => 'Entre na comunidade para publicar.'];
        } else {
            $idPost = createPost($conn, null, $idComunidade, $idUser, mb_substr($titulo, 0, 255), $conteudo, date("Y-m-d H:i:s"));
            if ($idPost) notificarMencoes($conn, $conteudo, $idUser, "post.php?idPost=$idPost", 'em ' . getComunidadeById($conn, $idComunidade)["titulo"]);

            $response = $idPost
                ? ['sucess' => true, 'mensagem' => 'Publicação criada com sucesso!', 'idComunidade' => $idComunidade]
                : ['sucess' => false, 'mensagem' => 'Algo deu errado, a publicação não foi criada.'];
        }

        disconnect($conn);
        responderJson($response);
    }
