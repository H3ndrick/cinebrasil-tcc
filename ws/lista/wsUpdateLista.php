<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);

        $lista = getListaById($conn, (int)($_POST["idLista"] ?? 0));
        $titulo = mb_substr(trim($_POST["titulo"] ?? ''), 0, 255);
        $descricao = mb_substr(trim($_POST["descricao"] ?? ''), 0, 255);

        if(!$lista || $lista["idCriadorLista"] != $idUser){
            responderJson(['sucess' => false, 'mensagem' => 'Você não tem permissão para editar essa lista.'], 403);
        }
        if($titulo === ''){
            responderJson(['sucess' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
        }

        if($lista["watchlist_de"]){
            responderJson(['sucess' => false, 'mensagem' => 'A watchlist não pode ser editada.'], 403);
        }

        $ok = updateLista($conn, $lista["id"], $titulo, $descricao);
        if ($ok) chatSql($conn, "UPDATE listas SET privada = ? WHERE id = ?", "ii", !empty($_POST["privada"]) ? 1 : 0, $lista["id"]);
        disconnect($conn);

        responderJson($ok
            ? ['sucess' => true, 'mensagem' => 'Lista atualizada com sucesso.', 'id' => $lista["id"]]
            : ['sucess' => false, 'mensagem' => 'Não foi possível atualizar a lista.']);
    }
