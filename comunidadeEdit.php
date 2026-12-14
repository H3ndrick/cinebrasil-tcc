<?php
include "includes/functions.php";

$conn = connect();
$idUsuario = exigirLoginPagina($conn);
$comunidade = getComunidadeById($conn, (int)($_GET["idComunidade"] ?? 0));

if(!$comunidade || !isDonoComunidade($conn, $comunidade["id"], $idUsuario)){
    header("Location: comunidades.php");
    exit;
}

$criador = getUsuarioById($conn, $comunidade["criador_id"]);
$qntMembros = (int)getQntUsuariosComunidade($conn, $comunidade["id"])["qntUsers"];

include "includes/head.php";
include "includes/header.php";
    $scripts = ['assets/js/comunidade/editarComunidade.js', 'assets/js/comunidade/previewComunidade.js'];
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-pencil"></i> Editar comunidade</h1>
            </div>
            <a href="comunidade.php?id=<?= (int)$comunidade['id'] ?>" class="comu-chip">
                <img src="<?= e($comunidade["capa"]) ?>" alt="">
                <span><small>Comunidade</small><?= e($comunidade["titulo"]) ?></span>
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="criar-layout">
            <form id="formEditarComunidade" enctype="multipart/form-data" class="painel criar-form">
                <input type="hidden" name="idComunidade" value="<?= (int)$comunidade['id'] ?>">
                <div class="mb-3">
                    <label for="titulo" class="form-label">Nome</label>
                    <input type="text" class="form-control" name="titulo" id="titulo" maxlength="255" value="<?= e($comunidade['titulo']) ?>">
                </div>
                <div class="mb-4">
                    <label for="descricao" class="form-label">Descrição</label>
                    <textarea class="form-control" name="descricao" id="descricao" rows="3"><?= e($comunidade['descricao']) ?></textarea>
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="privada" id="privada" value="1"<?= $comunidade['privada'] ? ' checked' : '' ?>>
                    <label class="form-check-label" for="privada">Comunidade privada</label>
                    <div class="form-text">Só membros veem as publicações.</div>
                </div>

                <div class="upload-grid">
                    <div>
                        <span class="form-label">Capa</span>
                        <label class="upload-zona upload-capa" for="capa" data-atual="<?= e($comunidade['capa']) ?>">
                            <input type="file" name="capa" id="capa" class="visually-hidden" accept=".jpeg,.jpg,.png,.webp">
                            <i class="bi bi-arrow-repeat"></i>
                            <strong>Trocar capa</strong>
                            <small>Quadrada · JPG, PNG ou WEBP</small>
                        </label>
                        <button type="button" id="btnCancelarCapa" class="upload-remover" hidden><i class="bi bi-arrow-counterclockwise"></i> Manter a atual</button>
                        <div class="error" id="capaError"></div>
                    </div>
                    <div>
                        <span class="form-label">Banner</span>
                        <label class="upload-zona upload-banner" for="banner" data-atual="<?= e($comunidade['banner']) ?>">
                            <input type="file" name="banner" id="banner" class="visually-hidden" accept=".jpeg,.jpg,.png,.webp">
                            <i class="bi bi-arrow-repeat"></i>
                            <strong>Trocar banner</strong>
                            <small>Horizontal · JPG, PNG ou WEBP</small>
                        </label>
                        <button type="button" id="btnCancelarBanner" class="upload-remover" hidden><i class="bi bi-arrow-counterclockwise"></i> Manter o atual</button>
                        <div class="error" id="bannerError"></div>
                    </div>
                </div>

                <div class="criar-acoes">
                    <a href="comunidade.php?id=<?= (int)$comunidade['id'] ?>" class="comu-btn">Cancelar</a>
                    <button type="submit" class="btn btn-primary comu-publicar" id="btnEditarComunidade"><i class="bi bi-check2"></i> Salvar alterações</button>
                </div>
            </form>

            <aside class="criar-preview" aria-label="Pré-visualização">
                <span class="painel-rotulo">Pré-visualização</span>
                <div class="comu-card">
                    <div class="comu-banner" id="previewBanner"></div>
                    <div class="comu-body">
                        <img class="comu-avatar" id="previewCapa" src="<?= e($comunidade['capa']) ?>" alt="">
                        <div class="comu-text">
                            <h2 id="previewTitulo"><?= e($comunidade['titulo']) ?></h2>
                            <p id="previewDescricao"><?= e($comunidade['descricao']) ?></p>
                            <span class="comu-meta"><i class="bi bi-people"></i> <?= $qntMembros ?> <?= $qntMembros === 1 ? 'membro' : 'membros' ?> · por <?= e($criador["username"] ?? 'usuário removido') ?></span>
                        </div>
                    </div>
                </div>
                
            </aside>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
