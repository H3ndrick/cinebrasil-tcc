<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuarioLogado = exigirLoginPagina($conn);
    $lista = getListaById($conn, (int)($_GET["id"] ?? 0));

    if(!$lista || $lista["idCriadorLista"] != $idUsuarioLogado){
        header("Location: listas.php");
        exit();
    }
    // a watchlist é imutável: só os filmes mudam (pela própria página da lista)
    if($lista["watchlist_de"]){
        header("Location: lista.php?id=" . (int)$lista["id"]);
        exit();
    }

    include "includes/head.php";
    include "includes/header.php";
    $scripts = ['assets/js/lista/updateLista.js'];
?>
    <main class="container page page-centro">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-pencil"></i> Editar lista</h1>
            </div>
        </div>

        <div class="criar-unico">
            <form method="post" id="formEditarLista" class="painel criar-form">
                <input type="hidden" name="idLista" value="<?= (int)$lista["id"] ?>">
                <div class="mb-3">
                    <label for="titulo" class="form-label">Título</label>
                    <input type="text" name="titulo" id="titulo" class="form-control" maxlength="255" value="<?= e($lista["titulo"]) ?>" required>
                    <div class="error" id="tituloError"></div>
                </div>
                <div class="mb-3">
                    <label for="descricao" class="form-label">Descrição <span class="text-white-50">(opcional)</span></label>
                    <textarea name="descricao" id="descricao" class="form-control" rows="3" maxlength="255"><?= e($lista["descricao"]) ?></textarea>
                    <div class="error" id="descricaoError"></div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="privada" id="privada" value="1"<?= $lista["privada"] ? ' checked' : '' ?>>
                    <label class="form-check-label" for="privada">Lista privada</label>
                    <div class="form-text">Só você vê esta lista.</div>
                </div>
                <div class="error mb-2" id="erroCadastro" role="alert"></div>
                <div class="criar-acoes">
                    <a href="lista.php?id=<?= (int)$lista["id"] ?>" class="comu-btn">Cancelar</a>
                    <button type="button" class="btn btn-primary comu-publicar" id="btnEditarLista"><i class="bi bi-check2"></i> Salvar alterações</button>
                </div>
            </form>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
