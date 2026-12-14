<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuario = exigirLoginPagina($conn);
    $usuario = getUsuarioById($conn, $idUsuario);

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/comunidade/createComunidade.js', 'assets/js/comunidade/previewComunidade.js'];
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-plus-lg"></i> Criar comunidade</h1>
            </div>
        </div>

        <div class="criar-layout">
            <form method="post" enctype="multipart/form-data" id="formCadastroComunidade" class="painel criar-form">
                <div class="mb-3">
                    <label for="titulo" class="form-label">Nome</label>
                    <input type="text" name="titulo" id="titulo" class="form-control" maxlength="255" placeholder="Ex.: Cineclube do Nordeste">
                    <div class="error" id="tituloError"></div>
                </div>
                <div class="mb-4">
                    <label for="descricao" class="form-label">Descrição</label>
                    <textarea name="descricao" id="descricao" class="form-control" rows="3" placeholder="Sobre o que a comunidade vai conversar?"></textarea>
                    <div class="error" id="descricaoError"></div>
                </div>

                <div class="upload-grid">
                    <div>
                        <span class="form-label">Capa</span>
                        <label class="upload-zona upload-capa" for="capa">
                            <input type="file" name="capa" id="capa" class="visually-hidden" accept=".jpeg,.jpg,.png,.webp">
                            <i class="bi bi-image"></i>
                            <strong>Escolher capa</strong>
                            <small>Quadrada · JPG, PNG ou WEBP</small>
                        </label>
                        <button type="button" id="btnCancelarCapa" class="upload-remover" hidden><i class="bi bi-x-lg"></i> Remover</button>
                        <div class="error" id="capaError"></div>
                    </div>
                    <div>
                        <span class="form-label">Banner</span>
                        <label class="upload-zona upload-banner" for="banner">
                            <input type="file" name="banner" id="banner" class="visually-hidden" accept=".jpeg,.jpg,.png,.webp">
                            <i class="bi bi-card-image"></i>
                            <strong>Escolher banner</strong>
                            <small>Horizontal · JPG, PNG ou WEBP</small>
                        </label>
                        <button type="button" id="btnCancelarBanner" class="upload-remover" hidden><i class="bi bi-x-lg"></i> Remover</button>
                        <div class="error" id="bannerError"></div>
                    </div>
                </div>

                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="privada" id="privada" value="1">
                    <label class="form-check-label" for="privada">Comunidade privada</label>
                    <div class="form-text">Só membros veem as publicações.</div>
                </div>

                <div class="error mt-3" id="erroCadastro" role="alert"></div>
                <div class="criar-acoes">
                    <a href="comunidades.php" class="comu-btn">Cancelar</a>
                    <button class="btn btn-primary comu-publicar" id="btnCadastrarComunidade"><i class="bi bi-check2"></i> Criar comunidade</button>
                </div>
            </form>

            <aside class="criar-preview" aria-label="Pré-visualização">
                <span class="painel-rotulo">Pré-visualização</span>
                <div class="comu-card">
                    <div class="comu-banner" id="previewBanner"></div>
                    <div class="comu-body">
                        <img class="comu-avatar" id="previewCapa" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="">
                        <div class="comu-text">
                            <h2 id="previewTitulo">Nome da comunidade</h2>
                            <p id="previewDescricao">A descrição aparece aqui.</p>
                            <span class="comu-meta"><i class="bi bi-people"></i> 1 membro · por <?= e($usuario["username"]) ?></span>
                        </div>
                    </div>
                </div>
                
            </aside>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
