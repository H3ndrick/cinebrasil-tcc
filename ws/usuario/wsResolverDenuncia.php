<?php
    include "../../includes/functions.php";

    // admin decide a denúncia: OK (descartar), excluir o conteúdo, suspender (3 dias) ou banir o autor
    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $conn = connect();
        $idAdm = exigirAdm($conn);
        $denuncia = getDenunciaById($conn, (int)($_POST["idDenuncia"] ?? 0));
        $acao = $_POST["acao"] ?? '';

        if(!$denuncia || $denuncia["status"] !== 'aberta' || !in_array($acao, ['descartar', 'excluir', 'suspender', 'banir'], true)){
            responderJson(['sucess' => false, 'mensagem' => 'Denúncia inválida ou já resolvida.'], 400);
        }
        $alvo = getUsuarioById($conn, $denuncia["id_denunciado"]);
        if(in_array($acao, ['suspender', 'banir'], true) && (!$alvo || $alvo["role"] !== 'user' || (int)$alvo["id"] === 1)){
            responderJson(['sucess' => false, 'mensagem' => 'Admins não podem ser suspensos nem banidos (tire o cargo antes).'], 403);
        }

        $ok = resolverDenuncia($conn, $denuncia, $idAdm, $acao);
        disconnect($conn);
        responderJson(['sucess' => (bool)$ok, 'mensagem' => $ok ? 'Denúncia resolvida.' : 'Não foi possível resolver.']);
    }
