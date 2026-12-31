<?php
    include "../../includes/functions.php";

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $conn = connect();
        $idUser = exigirLogin($conn);
        $post = getPostById($conn, (int)($_POST["idPost"] ?? 0));

        if (!$post) {
            $response = ['success' => false, 'mensagem' => 'Post não encontrado.'];
        } else {
            $idComunidade = $post["comunidade_id"];
            $podeExcluir = $post["usuario_id"] == $idUser
                || isDonoComunidade($conn, $idComunidade, $idUser)
                || isAdmComunidade($conn, $idComunidade, $idUser);

            if ($post["usuario_id"] == $idUser && !isAdm($conn, $idUser) && isPostRetido($conn, $post["id"])) {
                // excluir libera a retenção: o autor só vê; quem modera decide na aba Retidos
                $response = ['success' => false, 'mensagem' => 'Esta publicação está em revisão pela moderação e não pode ser excluída agora.'];
            } else if (!$podeExcluir) {
                $response = ['success' => false, 'mensagem' => 'Você não tem permissão para excluir este post.'];
            } else {
                $response = deletarPost($conn, $post["id"])
                    ? ['success' => true, 'mensagem' => 'Post excluído com sucesso', 'idComunidade' => $idComunidade, 'idPostPai' => $post["elemento_pai_id"]]
                    : ['success' => false, 'mensagem' => 'Erro ao excluir post'];
            }
        }

        disconnect($conn);
        responderJson($response);
    }
