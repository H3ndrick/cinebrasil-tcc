<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idUser = exigirLogin($conn);
        $idFilme = (int)($_POST["idFilme"] ?? 0);

        // só considera listas que pertencem ao usuário logado
        $minhasListas = array_column(getListasByIdUsuario($conn, $idUser), 'id');
        $selecionadas = array_intersect(array_map('intval', explode(',', $_POST["listas"] ?? '')), $minhasListas);
        $atuais = array_column(getIdListasUsuarioByIdFilme($conn, $idFilme, $idUser), 'id_lista');

        if($idFilme && getFilmeById($conn, $idFilme)){
            foreach (array_diff($selecionadas, $atuais) as $idLista) addFilmeInLista($conn, $idLista, $idFilme);
            foreach (array_diff($atuais, $selecionadas) as $idLista) removeFilmeLista($conn, $idLista, $idFilme);
        }

        $result = count(getIdListasUsuarioByIdFilme($conn, $idFilme, $idUser)) == count($selecionadas);
        disconnect($conn);

        responderJson($result
            ? ['sucess' => true, 'mensagem' => 'Lista atualizada com sucesso!', 'idsLista' => array_values($selecionadas)]
            : ['sucess' => false, 'mensagem' => 'Algo deu errado, a lista não foi atualizada com sucesso.']);
    }
