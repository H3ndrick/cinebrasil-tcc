<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idFilme = (int)($_POST["idFilme"] ?? 0);
        $eu = idUsuarioLogado($conn);
        $isAdm = isAdm($conn, $eu);
        $filme = getFilmeById($conn, $idFilme);
        $analises = getAnalisesFilmeComVotos($conn, $idFilme, $eu);
        foreach ($analises as &$a) {
            $a["menu"] = menuAvaliacaoHtml($conn, $filme, $a["id_usuario"], $a["username"], $a, $eu, $isAdm);
            $a["comentario_html"] = textoComMencoes($conn, $a["comentario"] ?? '');
            $a["selo"] = seloHtml($a["id_usuario"]);
        }
        unset($a);
        $resumo = resumoAnalisesFilme($conn, $idFilme, $eu);
        disconnect($conn);

        responderJson(['sucess' => true, 'idFilme' => $idFilme, 'analises' => $analises, 'resumo' => $resumo]);
    }
