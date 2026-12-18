<?php
    include "includes/functions.php";

    $conn = connect();
    $idLogado = exigirLoginPagina($conn);
    // o InfinityFree bloqueia (403) qualquer arquivo chamado chat.js: por isso conversas.js
    $scripts = ['assets/js/denunciar.js', 'assets/js/chat/conversas.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page">
        <div class="chat" id="chat" data-eu="<?= (int)$idLogado ?>" data-com="<?= (int)($_GET["com"] ?? 0) ?>" data-abrir="<?= (int)($_GET["c"] ?? 0) ?>">
            <aside class="chat-lateral">
                <div class="chat-lateral-topo">
                    <a href="index.php" class="btn-icone chat-sair" aria-label="Sair das mensagens" title="Voltar"><i class="bi bi-arrow-left"></i></a>
                    <h1 class="chat-titulo">Mensagens</h1>
                    <button type="button" class="btn-icone" data-bs-toggle="modal" data-bs-target="#modalNovaConversa" data-modo="privada" title="Nova mensagem" aria-label="Nova mensagem"><i class="bi bi-pencil-square"></i></button>
                    <button type="button" class="btn-icone" data-bs-toggle="modal" data-bs-target="#modalNovaConversa" data-modo="grupo" title="Novo grupo" aria-label="Novo grupo"><i class="bi bi-people"></i></button>
                </div>
                <div class="chat-filtro" role="tablist">
                    <button type="button" role="tab" aria-selected="true" data-filtro="aceito">Conversas</button>
                    <button type="button" role="tab" aria-selected="false" data-filtro="pendente">Solicitações <span class="chat-qnt" id="qntSolicitacoes" hidden></span></button>
                </div>
                <ul class="chat-lista" id="chatLista"></ul>
            </aside>

            <section class="chat-janela" id="chatJanela">
                <div class="chat-vazio"><i class="bi bi-envelope"></i><p>Escolha uma conversa ou comece uma nova.</p></div>
            </section>
        </div>
    </main>

    <!-- nova conversa (uma pessoa) ou novo grupo (nome + várias pessoas) -->
    <div class="modal fade" id="modalNovaConversa" tabindex="-1" aria-labelledby="novaConversaTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="formNovaConversa" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="novaConversaTitulo">Nova mensagem</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 so-grupo">
                        <label for="nomeGrupo" class="form-label">Nome do grupo</label>
                        <input type="text" id="nomeGrupo" class="form-control" maxlength="60">
                    </div>
                    <div class="chat-escolhidos so-grupo" id="chatEscolhidos"></div>
                    <label for="buscaPessoa" class="form-label">Para</label>
                    <input type="search" id="buscaPessoa" class="form-control" maxlength="100" placeholder="Nome de usuário" autocomplete="off">
                    <ul class="chat-busca" id="chatBusca"></ul>
                    <div class="error mt-2" id="novaConversaErro" role="alert"></div>
                </div>
                <div class="modal-footer so-grupo">
                    <button type="submit" class="btn btn-primary">Criar grupo</button>
                </div>
            </form>
        </div>
    </div>
    <?= modalDenunciaHtml() ?>
<?php include "includes/fim.php"; ?>
