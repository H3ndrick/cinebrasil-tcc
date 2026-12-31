<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $titulo = trim($_POST["titulo"] ?? '');
        $descricao = trim($_POST["descricao"] ?? '');

        if($titulo === '' || $descricao === ''){
            responderJson(['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
        }

        $imagens = imagensDoFormulario(['capa' => "uploads/comunidades/capas", 'banner' => "uploads/comunidades/banners"]);
        $capa = $imagens['capa'] ?? "uploads/comunidades/capas/fotoCapaVazia.png";
        $banner = $imagens['banner'] ?? "uploads/comunidades/banners/bannerVazio.png";

        $idComunidade = createComunidade($conn, mb_substr($titulo, 0, 255), mb_substr($descricao, 0, 255), $idUser, $idUser, date("Y-m-d H:i:s"), $capa, $banner);
        if($idComunidade){
            addMembroComunidade($conn, $idComunidade, $idUser);
            if (!empty($_POST["privada"])) chatSql($conn, "UPDATE comunidades SET privada = 1 WHERE id = ?", "i", $idComunidade);
        }
        disconnect($conn);

        responderJson($idComunidade
            ? ['sucess' => true, 'mensagem' => 'Comunidade criada com sucesso!', 'idComunidade' => $idComunidade]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a comunidade não foi criada com sucesso.']);
    }
