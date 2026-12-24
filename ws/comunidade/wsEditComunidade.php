<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $comunidade = getComunidadeById($conn, (int)($_POST["idComunidade"] ?? 0));
        $titulo = trim($_POST["titulo"] ?? '');
        $descricao = trim($_POST["descricao"] ?? '');

        if(!$comunidade || !isDonoComunidade($conn, $comunidade["id"], $idUser)){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para editar esta comunidade.'], 403);
        }

        if($titulo === '' || $descricao === ''){
            responderJson(['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
        }

        $imagens = imagensDoFormulario(['capa' => "uploads/comunidades/capas", 'banner' => "uploads/comunidades/banners"]);
        $capa = $imagens['capa'] ?? $comunidade["capa"];
        $banner = $imagens['banner'] ?? $comunidade["banner"];

        $ok = updateComunidade($conn, $comunidade["id"], mb_substr($titulo, 0, 255), mb_substr($descricao, 0, 255), $capa, $banner);
        if ($ok) chatSql($conn, "UPDATE comunidades SET privada = ? WHERE id = ?", "ii", !empty($_POST["privada"]) ? 1 : 0, $comunidade["id"]);
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Comunidade atualizada com sucesso!', 'idComunidade' => $comunidade["id"]]
            : ['sucess' => false, 'mensagem' => 'Erro ao atualizar comunidade.']);
    }
