<?php
    include "includes/functions.php";

    $conn = connect();
    $idLista = (int)($_GET["id"] ?? 0);
    $lista = getListaById($conn, $idLista);

    if(!$lista){
        exigirLoginPagina($conn); // visitante vai ao login, igual para lista privada: nada é revelado
        irPara("listas.php");
        exit();
    }

    $idFilmes = getFilmesInLista($conn, $idLista);
    $criadorLista = getUsuarioById($conn, $lista["idCriadorLista"]);
    $idUserAtual = idUsuarioLogado($conn);

    // quem bloqueou o visitante não aparece para ele
    // lista privada ou de conta privada que não sigo também não abre
    if (($idUserAtual && bloqueou($conn, $lista["idCriadorLista"], $idUserAtual)) || !podeVerLista($conn, $idUserAtual, $lista)) {
        exigirLoginPagina($conn); // pode ser o dono ou um seguidor deslogado: entra e volta
        irPara("listas.php");
        exit();
    }
    $isCriador = $idUserAtual && $criadorLista["id"] == $idUserAtual;
    $isWatchlist = (bool)$lista["watchlist_de"]; // não pode ser excluída
    $isSalva = $idUserAtual && in_array($idLista, array_column(getListasSalvas($conn, $idUserAtual), "id_lista"));
    $qnt = count($idFilmes);
    $salvos = salvamentosLista($conn, $idLista);
    $banner = $idFilmes ? (getFilmeById($conn, $idFilmes[0]["id_filme"])["foto"] ?? '') : '';

    $scripts = [];
    if ($idUserAtual && !$isCriador) $scripts[] = 'assets/js/lista/salvarLista.js';
    if ($isCriador) array_push($scripts, 'assets/js/lista/seletorFilmes.js', 'assets/js/lista/adicionarFilmes.js', 'assets/js/lista/removerFilme.js');
    if ($isCriador && !$isWatchlist) $scripts[] = 'assets/js/lista/deleteLista.js';

    $tituloPagina = $lista["titulo"];
    include "includes/head.php";
    include "includes/header.php";
?>
    <main>
        <!-- banner: imagem de fundo do primeiro filme (lista vazia fica só com o degradê) -->
        <div class="filme-backdrop lista-backdrop" <?= $banner ? 'style="background-image: url(\'' . e($banner) . '\')"' : '' ?> aria-hidden="true"></div>

        <div class="container lista-pagina">
        <section class="lista-hero">
            <div class="lista-hero-info">
                <?php if ($lista["privada"]): ?><span class="lista-selo"><i class="bi bi-lock-fill"></i> <?= $isWatchlist ? 'Watchlist privada' : 'Lista privada' ?></span><?php endif; ?>
                <h1 class="lista-titulo"><?= e($lista["titulo"]) ?></h1>
                <p class="lista-hero-meta">
                    <a href="perfil.php?id=<?= (int)$criadorLista["id"] ?>" class="lista-autor"><img src="<?= e($criadorLista["foto"]) ?>" alt=""><?= e($criadorLista["username"]) ?></a>
                    <span>·</span> <span id="qntFilmesLista"><?= $qnt ?> <?= $qnt == 1 ? 'filme' : 'filmes' ?></span>
                    <span>·</span> <span id="qntSalvosLista"><?= $salvos ?> <?= $salvos === 1 ? 'Salvo' : 'Salvos' ?></span>
                </p>
                <?php if ($lista["descricao"] !== ''): ?><p class="lista-descricao"><?= e($lista["descricao"]) ?></p><?php endif; ?>

                <div class="lista-acoes">
                    <?php if ($isCriador): // a própria lista não se salva ?>
                        <input type="hidden" id="idLista" value="<?= $idLista ?>">
                    <?php elseif ($idUserAtual): ?>
                        <input type="hidden" id="idLista" value="<?= $idLista ?>">
                        <button type="button" class="btn btn-pilula btn-primary <?= $isSalva ? 'hidden' : '' ?>" id="btnSalvarLista"><i class="bi bi-bookmark"></i> Salvar lista</button>
                        <button type="button" class="btn btn-pilula btn-marcado <?= $isSalva ? '' : 'hidden' ?>" id="btnRemoverListaSalva"><i class="bi bi-bookmark-check-fill"></i> Lista salva</button>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-pilula btn-primary"><i class="bi bi-bookmark"></i> Entre para salvar</a>
                    <?php endif; ?>
                    <?php if ($isCriador): ?>
                        <button type="button" class="btn btn-pilula btn-neutro" data-bs-toggle="modal" data-bs-target="#modalSeletorFilmes"><i class="bi bi-plus-lg"></i> Adicionar filmes</button>
                        <?php if ($isWatchlist): // watchlist: nome e descrição fixos, só dá para trocar a privacidade ?>
                            <button type="button" class="btn btn-pilula btn-neutro" id="btnPrivacidadeLista" data-privada="<?= (int)$lista["privada"] ?>"><i class="bi bi-<?= $lista["privada"] ? 'unlock' : 'lock' ?>"></i> <?= $lista["privada"] ? 'Tornar pública' : 'Tornar privada' ?></button>
                            <script>
                            document.addEventListener('click', async e => { // delegado: o botão é trocado sem recarregar
                                const botao = e.target.closest('#btnPrivacidadeLista');
                                if (!botao) return;
                                const dados = new FormData();
                                dados.append('idLista', <?= $idLista ?>);
                                dados.append('privada', botao.dataset.privada === '1' ? '0' : '1');
                                const r = await (await fetch('ws/lista/wsPrivacidadeLista.php', { method: 'POST', body: dados })).json();
                                if (!r.sucess) return falhou(r.mensagem);
                                await atualizarPartes('.lista-hero-info');
                                sucesso(botao.dataset.privada === '1' ? 'Agora a lista é pública' : 'Agora a lista é privada');
                            });
                            </script>
                        <?php else: ?>
                            <a href="editarLista.php?id=<?= $idLista ?>" class="btn btn-pilula btn-neutro"><i class="bi bi-pencil"></i> Editar</a>
                            <button type="button" class="btn btn-pilula btn-neutro perigo" data-bs-toggle="modal" data-bs-target="#modalConfirmarExcluirLista"><i class="bi bi-trash3"></i> Excluir</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="page-section" id="listaFilmes">
            <?php if ($idFilmes): ?>
                <div class="poster-grid">
                    <?php foreach ($idFilmes as $item): $filme = getFilmeById($conn, $item["id_filme"]); ?>
                        <?php if ($isCriador): ?>
                            <div class="filme-removivel">
                                <?= cardFilme($filme) ?>
                                <button type="button" class="remover-filme" data-id-filme="<?= (int)$filme["id"] ?>" data-titulo="<?= e($filme["titulo"]) ?>" aria-label="Remover <?= e($filme["titulo"]) ?> da lista"><i class="bi bi-x-lg"></i></button>
                            </div>
                        <?php else: ?>
                            <?= cardFilme($filme) ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Nenhum filme foi adicionado a esta lista ainda.</p>
                <?php if ($isCriador): ?>
                    <p class="text-center"><button type="button" class="btn btn-pilula btn-primary" data-bs-toggle="modal" data-bs-target="#modalSeletorFilmes"><i class="bi bi-plus-lg"></i> Adicionar filmes</button></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        </div>
    </main>

    <?php if ($isCriador): ?>
        <?= seletorFilmesHtml($conn, array_column($idFilmes, 'id_filme')) ?>
        <input type="hidden" id="idListaSeletor" value="<?= $idLista ?>">
    <?php endif; ?>
    <?php if ($isCriador && !$isWatchlist): ?>
        <div class="modal fade" id="modalConfirmarExcluirLista" tabindex="-1" aria-labelledby="modalConfirmarExcluirListaLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-body excluir-corpo">
                        <span class="excluir-icone"><i class="bi bi-trash3"></i></span>
                        <h5 id="modalConfirmarExcluirListaLabel">Excluir a lista?</h5>
                        <p>A lista <strong><?= e($lista["titulo"]) ?></strong> será apagada. Os filmes continuam no site.</p>
                    </div>
                    <div class="modal-footer excluir-rodape">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger" id="btnDeletarLista">Excluir</button>
                        <form method="post" id="formExluirLista"><input type="hidden" name="idLista" value="<?= $idLista ?>"></form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php include "includes/fim.php"; ?>
