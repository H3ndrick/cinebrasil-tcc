<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuario = exigirLoginPagina($conn);
    $idComunidade = (int)($_GET["idComunidade"] ?? 0);
    $comunidade = getComunidadeById($conn, $idComunidade);
    if(!$comunidade || !isMembro($conn, $idComunidade, $idUsuario)){
        header("Location: comunidades.php");
        exit();
    }

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js', 'assets/js/comunidade/createPost.js', 'assets/js/comunidade/editorPost.js'];
?>
    <main class="container page page-centro">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-pencil-square"></i> Nova publicação</h1>
            </div>
            <a href="comunidade.php?id=<?= $idComunidade ?>" class="comu-chip">
                <img src="<?= e($comunidade["capa"]) ?>" alt="">
                <span><small>Comunidade</small><?= e($comunidade["titulo"]) ?></span>
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="criar-unico">
            <form method="post" id="formPost" class="painel criar-form">
                <input type="hidden" name="idComunidade" value="<?= $idComunidade ?>">
                <input type="hidden" name="idElementoPai" value="0">

                <label for="titulo" class="visually-hidden">Título</label>
                <input type="text" name="titulo" id="titulo" class="post-titulo-campo" maxlength="255" placeholder="Título da publicação">
                <div class="error" id="tituloError"></div>

                <div class="editor-post">
                    <div id="toolbar-container">
                        <span class="ql-formats">
                            <button class="ql-bold" aria-label="Negrito"></button>
                            <button class="ql-italic" aria-label="Itálico"></button>
                            <button class="ql-underline" aria-label="Sublinhado"></button>
                            <button class="ql-strike" aria-label="Riscado"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-header" value="2" aria-label="Subtítulo"></button>
                            <button class="ql-blockquote" aria-label="Citação"></button>
                            <button class="ql-code-block" aria-label="Código"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-list" value="ordered" aria-label="Lista numerada"></button>
                            <button class="ql-list" value="bullet" aria-label="Lista"></button>
                            <button class="ql-link" aria-label="Link"></button>
                        </span>
                        <span class="ql-formats">
                            <button class="ql-clean" aria-label="Limpar formatação"></button>
                        </span>
                    </div>
                    <div id="editor" data-mencoes-quill data-comunidade="<?= (int)$idComunidade ?>"></div>
                </div>
                <div class="d-flex align-items-start gap-2"><div class="error" id="erroConteudo"></div><span class="feed-contador" id="contadorPost">500</span></div>

                <div class="criar-acoes">
                    <a href="comunidade.php?id=<?= $idComunidade ?>" class="comu-btn">Cancelar</a>
                    <button class="btn btn-primary comu-publicar" id="btnCriarPublicacao"><i class="bi bi-send"></i> Publicar</button>
                </div>
            </form>

        </div>
    </main>
<?php include "includes/fim.php"; ?>
