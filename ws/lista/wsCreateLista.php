<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $titulo = mb_substr(trim($_POST["titulo"] ?? ''), 0, 255);
        $descricao = mb_substr(trim($_POST["descricao"] ?? ''), 0, 255);

        if($titulo === ''){
            responderJson(['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
        }

        $idLista = createLista($conn, $titulo, $descricao, $idUser);
        if($idLista) {
            addFilmesInLista($conn, $idLista, $_POST["filmes"] ?? []);
            chatSql($conn, "UPDATE listas SET privada = ? WHERE id = ?", "ii", !empty($_POST["privada"]) ? 1 : 0, $idLista);
        }
        disconnect($conn);

        responderJson($idLista
            ? ['sucess' => true, 'mensagem' => 'Lista criada com sucesso!', 'idLista' => $idLista]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a lista não foi criada com sucesso.']);
    }
