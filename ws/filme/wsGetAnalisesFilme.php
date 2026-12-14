<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idFilme = (int)($_POST["idFilme"] ?? 0);
        $analises = getAnalisesFilmeComVotos($conn, $idFilme, idUsuarioLogado($conn));
        foreach ($analises as &$a) {
            $a["comentario_html"] = textoComMencoes($conn, $a["comentario"] ?? '');
            $a["adm"] = ehAdmSite($a["id_usuario"]);
            $a["selo"] = seloHtml($a["id_usuario"]);
        }
        unset($a);
        disconnect($conn);

        responderJson(['sucess' => true, 'idFilme' => $idFilme, 'analises' => $analises]);
    }
