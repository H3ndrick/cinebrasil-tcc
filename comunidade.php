<?php
    include "includes/functions.php";

    $conn = connect();
    $idUsuario = idUsuarioLogado($conn); // leitura aberta; o privado continua só para membros
    $idComunidade = (int)($_GET["id"] ?? 0);
    $comunidade = getComunidadeById($conn, $idComunidade);

    if(!$comunidade){
        irPara("comunidades.php");
        exit();
    }

    $criador = getUsuarioById($conn, $comunidade["criador_id"]);
    $membro = isMembro($conn, $idComunidade, $idUsuario);
    $dono = isDonoComunidade($conn, $idComunidade, $idUsuario);
    $podeGerenciar = $dono || isAdmComunidade($conn, $idComunidade, $idUsuario);
    $isAdm = isAdm($conn, $idUsuario);
    $podeVer = podeVerComunidade($conn, $comunidade, $idUsuario);
    $convidado = !$membro && temConviteComunidade($conn, $idComunidade, $idUsuario);
    $pediu = !$membro && !$convidado && temPedidoComunidade($conn, $idComunidade, $idUsuario);
    $bloqueadoPor = idsQueMeBloquearam($conn, $idUsuario); // publicações de quem me bloqueou somem
    $posts = array_values(array_filter(getAllPostsByIdComunidade($conn, $idComunidade), fn($p) => !isPostRetido($conn, $p["id"]) && !in_array((int)$p["usuario_id"], $bloqueadoPor, true) && podeVerPerfil($conn, $idUsuario, $p["usuario_id"])));
    $qntMembros = (int)getQntUsuariosComunidade($conn, $idComunidade)["qntUsers"];
    $qntPublicacoes = getQntPostsComunidade($conn, $idComunidade, $idUsuario); // inclui as de conta privada
    [$ano, $mes, $dia] = explode('-', substr($comunidade["criado_em"], 0, 10));

    if ($podeGerenciar) {
        $qtdPedidos = count(getPedidosComunidade($conn, $idComunidade));
        $qtdRetidos = count(getPostsRetidosComunidade($conn, $idComunidade));
    }
    $scripts = ['assets/js/comunidade/convidar.js', 'assets/js/comunidade/main.js', 'assets/js/comunidade/votosPost.js', 'assets/js/comunidade/ordenar.js', 'assets/js/comunidade/entrarComunidade.js', 'assets/js/comunidade/sairComunidade.js', 'assets/js/denunciar.js'];

    $tituloPagina = $comunidade["titulo"];
    include "includes/head.php";
    include "includes/header.php";
?>
    <main>
        <div class="filme-backdrop comu-backdrop" style="background-image: url('<?= e($comunidade["banner"]) ?>')" role="img" aria-label="Banner de <?= e($comunidade["titulo"]) ?>"></div>

        <div class="container filme-pagina comu-pagina">
            <aside class="filme-poster comu-capa">
                <img src="<?= e($comunidade["capa"]) ?>" alt="Capa de <?= e($comunidade["titulo"]) ?>" draggable="false">
            </aside>

            <!-- "Sobre" fica embaixo da foto (mesma área do "onde assistir" na página de filme) -->
                <div class="painel comu-sobre filme-onde">
                    <div class="painel-titulo">
                        <span>Sobre</span>
                        <?php if ($membro): ?><span class="analise-tag"><i class="bi bi-check2"></i> Membro</span><?php endif; ?>
                    </div>
                    <div class="comu-stats">
                        <div><strong><?= $qntMembros ?></strong><span><?= $qntMembros === 1 ? 'membro' : 'membros' ?></span></div>
                        <div><strong><?= $qntPublicacoes ?></strong><span><?= $qntPublicacoes === 1 ? 'publicação' : 'publicações' ?></span></div>
                    </div>
                    <ul class="comu-info">
                        <li><i class="bi bi-person-circle"></i> Criada por <a href="perfil.php?id=<?= (int)($criador["id"] ?? 0) ?>"><?= e($criador["username"] ?? 'usuário removido') ?></a></li>
                        <li><i class="bi bi-calendar3"></i> <?= (int)$dia ?> de <?= mb_strtolower(numeroPraMes($mes)) ?> de <?= e($ano) ?></li>
                    </ul>
                </div>

            <div class="filme-meio">
                <header class="filme-titulo">
                    <div class="comu-titulo-linha"><h1><?= e($comunidade["titulo"]) ?></h1><?= menuHtml("comunidade.php?id=$idComunidade") ?></div>
                    <p class="filme-meta"><i class="bi bi-people"></i> <?= $qntMembros ?> <?= $qntMembros === 1 ? 'membro' : 'membros' ?> · <?= $qntPublicacoes ?> <?= $qntPublicacoes === 1 ? 'publicação' : 'publicações' ?></p>
                </header>

                <div class="filme-sinopse">
                    <p><?= e($comunidade["descricao"]) ?></p>
                </div>

                <section class="filme-analises">
                    <div class="analises-topo">
                        <h2 class="secao-rotulo">Publicações</h2>
                        <?php if (count($posts) > 1): ?>
                        <div class="analises-abas" role="tablist" aria-label="Ordenar" data-alvo="#post-list">
                        <button type="button" role="tab" data-ordem="relevantes" aria-selected="true">Mais relevantes</button>
                        <button type="button" role="tab" data-ordem="recentes" aria-selected="false">Recentes</button>
                    </div>
                        <?php endif; ?>
                    </div>
                    <div id="post-list" class="post-feed">
                        <?php if (!$podeVer): ?>
                            <p class="empty-note"><i class="bi bi-lock"></i> Comunidade privada</p>
                        <?php elseif ($posts): ?>
                            <?php foreach ($posts as $post) exibirPost($conn, $post, $idUsuario, $isAdm || $podeGerenciar); ?>
                        <?php elseif ($qntPublicacoes): ?>
                            <p class="empty-note">As publicações desta comunidade não estão visíveis para você.</p>
                        <?php else: ?>
                            <p class="empty-note">Nenhuma publicação nesta comunidade ainda.</p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <aside class="filme-lateral">
                <input type="hidden" id="inputIdComunidade" value="<?= $idComunidade ?>">
                <div class="comu-acoes">
                    <?php if ($membro): ?>
                        <a href="publicarComunidade.php?idComunidade=<?= $idComunidade ?>" class="btn btn-primary comu-publicar"><i class="bi bi-pencil-square"></i> Nova publicação</a>
                        <?php if ($podeGerenciar): ?>
                            <!-- moderação: atalhos grandes com o que está pendente -->
                            <nav class="comu-moderar" aria-label="Moderação">
                                <span class="comu-moderar-titulo"><i class="bi bi-shield-check"></i> Moderação</span>
                                <a href="gerenciarComunidade.php?id=<?= $idComunidade ?>&aba=<?= $qtdPedidos ? 'pedidos' : 'membros' ?>" class="comu-tile">
                                    <i class="bi bi-people"></i><span><strong>Membros</strong><?php if ($qtdPedidos): ?><small><?= $qtdPedidos . ($qtdPedidos > 1 ? ' pedidos' : ' pedido') ?></small><?php endif; ?></span>
                                    <?php if ($qtdPedidos): ?><b class="comu-tile-qnt"><?= $qtdPedidos ?></b><?php endif; ?>
                                </a>
                                <a href="gerenciarComunidade.php?id=<?= $idComunidade ?>&aba=retidos" class="comu-tile">
                                    <i class="bi bi-flag"></i><span><strong>Retidos</strong><?php if ($qtdRetidos): ?><small><?= $qtdRetidos ?> aguardando</small><?php endif; ?></span>
                                    <?php if ($qtdRetidos): ?><b class="comu-tile-qnt"><?= $qtdRetidos ?></b><?php endif; ?>
                                </a>
                                <button type="button" class="comu-tile" data-bs-toggle="modal" data-bs-target="#modalConvidar">
                                    <i class="bi bi-person-plus"></i><span><strong>Convidar</strong></span>
                                </button>
                                <?php if ($dono): ?>
                                    <a href="comunidadeEdit.php?idComunidade=<?= $idComunidade ?>" class="comu-tile">
                                        <i class="bi bi-pencil"></i><span><strong>Editar</strong></span>
                                    </a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                        <?php if (!$dono): ?>
                            <button type="button" class="comu-btn perigo" id="btnSair"><i class="bi bi-box-arrow-right"></i> Sair da comunidade</button>
                        <?php endif; ?>
                    <?php elseif ($comunidade["privada"] && !$convidado): ?>
                        <?php if ($pediu): ?>
                            <button type="button" class="btn comu-publicar comu-privada" data-pedido-comunidade="cancelar"><i class="bi bi-hourglass-split"></i> Pedido enviado</button>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary comu-publicar" data-pedido-comunidade="pedir"><i class="bi bi-lock-fill"></i> Pedir para entrar</button>
                        <?php endif; ?>
                        <script>
                        document.querySelector('[data-pedido-comunidade]').addEventListener('click', async e => {
                            const dados = new FormData();
                            dados.append('idComunidade', <?= $idComunidade ?>);
                            dados.append('acao', e.currentTarget.dataset.pedidoComunidade);
                            const r = await (await fetch('ws/comunidade/wsPedidoComunidade.php', { method: 'POST', body: dados })).json();
                            r.sucess ? location.reload() : falhou(r.mensagem);
                        });
                        </script>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary comu-publicar" id="btnEntrarComunidade"><i class="bi bi-person-plus"></i> <?= $convidado ? 'Aceitar convite' : 'Entrar na comunidade' ?></button>
                    <?php endif; ?>
                </div>

            </aside>
        </div>
    </main>
<?= modalDenunciaHtml() ?>
<?php if ($podeGerenciar): ?>
    <div class="modal fade" id="modalConvidar" tabindex="-1" aria-labelledby="modalConvidarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="formConvidar">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="modalConvidarTitulo">Convidar para <?= e($comunidade["titulo"]) ?></h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <label for="convidarUsuario" class="form-label">Buscar pessoas</label>
                    <input type="search" class="form-control" id="convidarUsuario" maxlength="100" placeholder="Digite o nome de usuário" autocomplete="off">
                    <ul class="convidar-lista" id="convidarLista" data-comunidade="<?= $idComunidade ?>" aria-live="polite"></ul>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?php include "includes/fim.php"; ?>
