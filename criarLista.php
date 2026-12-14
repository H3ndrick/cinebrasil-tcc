<?php
    include "includes/functions.php";
    $conn = connect();
    exigirLoginPagina($conn);
    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/lista/seletorFilmes.js', 'assets/js/lista/createLista.js'];
?>
    <main class="container page page-centro">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-collection"></i> Criar lista</h1>
            </div>
        </div>

        <div class="criar-unico">
            <form method="post" id="formCriarLista" class="painel criar-form">
                <div class="mb-3">
                    <label for="titulo" class="form-label">Título</label>
                    <input type="text" name="titulo" id="titulo" class="form-control" maxlength="255" required>
                    <div class="error" id="tituloError"></div>
                </div>
                <div class="mb-3">
                    <label for="descricao" class="form-label">Descrição <span class="text-white-50">(opcional)</span></label>
                    <textarea name="descricao" id="descricao" class="form-control" rows="3" maxlength="255"></textarea>
                    <div class="error" id="descricaoError"></div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="privada" id="privada" value="1">
                    <label class="form-check-label" for="privada">Lista privada</label>
                    <div class="form-text">Só você vê esta lista.</div>
                </div>
                <div class="mb-3">
                    <div class="filmes-escolhidos-topo">
                        <span class="form-label mb-0">Filmes <span class="text-white-50">(opcional)</span></span>
                        <span class="painel-dica mb-0" id="qntEscolhidos"></span>
                    </div>
                    <!-- o createLista.js troca o conteúdo por miniaturas (com inputs filmes[]) + o bloco de adicionar -->
                    <div class="filmes-escolhidos" id="filmesEscolhidos">
                        <button type="button" class="filmes-vazio" data-bs-toggle="modal" data-bs-target="#modalSeletorFilmes">
                            <span class="filmes-vazio-icone"><i class="bi bi-film"></i></span>
                            <strong>Adicionar filmes à lista</strong>
                            <small>Busque e escolha quantos quiser. Dá para adicionar mais depois.</small>
                        </button>
                    </div>
                </div>
                <div class="error mb-2" id="erroCadastro" role="alert"></div>
                <div class="criar-acoes">
                    <a href="listas.php" class="comu-btn">Cancelar</a>
                    <button class="btn btn-primary comu-publicar" id="btnCriarLista"><i class="bi bi-check2"></i> Criar lista</button>
                </div>
            </form>
        </div>
    </main>
    <?= str_replace('id="modalSeletorFilmes"', 'id="modalSeletorFilmes" data-permitir-vazio="1"', seletorFilmesHtml($conn, [], 'Concluir')) ?>
<?php include "includes/fim.php"; ?>
