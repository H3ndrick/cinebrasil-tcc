<?php
    // Coração em filme/artista (acao = filme | pessoa) e interruptor "mostrar meus favoritos" (acao = publicos)
    include "../../includes/conta.php";

    if($_SERVER["REQUEST_METHOD"] !== "POST") responderJson(['sucess' => false, 'mensagem' => 'Método inválido.'], 405);

    $conn = connect();
    $idUser = exigirLogin($conn);
    $acao = $_POST["acao"] ?? '';
    $id = (int)($_POST["id"] ?? 0);

    if($acao === 'publicos'){
        $publicos = ($_POST["valor"] ?? '') === '1' ? 1 : 0;
        chatSql($conn, "UPDATE usuarios SET favoritos_publicos = ? WHERE id = ?", "ii", $publicos, $idUser);
        responderJson(['sucess' => true, 'publicos' => (bool)$publicos, 'mensagem' => $publicos ? 'Seus favoritos agora aparecem para outras pessoas.' : 'Seus favoritos ficaram só para você.']);
    }

    if(!in_array($acao, ['filme', 'pessoa'], true) || $id <= 0){
        responderJson(['sucess' => false, 'mensagem' => 'Pedido inválido.'], 400);
    }

    $pessoa = null;
    if($acao === 'filme'){
        if(!getFilmeById($conn, $id)) responderJson(['sucess' => false, 'mensagem' => 'Filme não encontrado.'], 404);
    }elseif(!ehFavorito($conn, $idUser, 'pessoa', $id)){ // desfavoritar não depende do TMDb; favoritar exige artista ligado a filme do site
        // sem cache cada tentativa custa chamadas ao TMDb: mesmo limite por IP da página do artista
        if(!is_file(__DIR__ . "/../../storage/tmdb/pessoa-$id-v9.json")){
            if(count(tentativasRecentes('pessoa', 60)) >= 30) responderJson(['sucess' => false, 'mensagem' => 'Muitas tentativas. Espere um minuto.'], 429);
            registrarTentativa('pessoa', 60);
        }
        $dados = detalhesPessoa($id);
        if(!$dados || !filmesDaPessoaNoSite($conn, $id)) responderJson(['sucess' => false, 'mensagem' => 'Este artista não está disponível no CineBrasil.'], 404);
        $pessoa = ['nome' => $dados["nome"], 'foto' => $dados["foto"]];
    }

    $favorito = alternarFavorito($conn, $idUser, $acao, $id, $pessoa);
    disconnect($conn);

    responderJson($favorito === null
        ? ['sucess' => false, 'mensagem' => 'Você chegou ao limite de ' . MAX_FAVORITOS . ' favoritos. Remova algum para adicionar outro.']
        : ['sucess' => true, 'favorito' => $favorito]);
