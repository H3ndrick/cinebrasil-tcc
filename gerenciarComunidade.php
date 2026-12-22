<?php
    include "includes/functions.php";

    $conn = connect();
    $idLogado = exigirLoginPagina($conn);
    $idComunidade = (int)($_GET["id"] ?? 0);
    $comunidade = getComunidadeById($conn, $idComunidade);
    $isDono = $comunidade && isDonoComunidade($conn, $idComunidade, $idLogado);

    if(!$comunidade || (!$isDono && !isAdmComunidade($conn, $idComunidade, $idLogado))){
        irPara("index.php");
        exit();
    }

    $isDonoJs = $isDono ? 'true' : 'false';
    $idsDonos = getIdsDonosComunidade($conn, $idComunidade);
    // donos primeiro, depois Adms, depois usuários
    $membros = [];
    foreach (getAllIdsMembrosComunidade($conn, $idComunidade, 0) as $linha) {
        $id = (int)$linha["id_usuario"];
        if (!in_array($id, $idsDonos, true)) {
            $membros[] = ['usuario' => getUsuarioById($conn, $id), 'papel' => isAdmComunidade($conn, $idComunidade, $id) ? 'adm' : 'usuario'];
        }
    }
    usort($membros, fn($x, $y) => strcmp($x['papel'], $y['papel']));
    $membros = array_merge(array_map(fn($id) => ['usuario' => getUsuarioById($conn, $id), 'papel' => 'dono'], $idsDonos), $membros);
    $qntMembros = count($membros);
    // o admin principal do site aparece na lista mesmo sem ser membro
    if (!in_array(1, array_map(fn($m) => (int)$m['usuario']['id'], $membros), true) && ($principal = getUsuarioById($conn, 1))) {
        $membros[] = ['usuario' => $principal, 'papel' => 'admsite'];
    }
    $retidos = getPostsRetidosComunidade($conn, $idComunidade);
    $pedidos = getPedidosComunidade($conn, $idComunidade);

    $scripts = ['assets/js/membros.js', 'assets/js/comunidade/tornarAdmComunidade.js', 'assets/js/comunidade/removerAdmComunidade.js',
        'assets/js/comunidade/removerUsuarioComunidade.js', 'assets/js/comunidade/posse.js', 'assets/js/comunidade/deleteComunidade.js', 'assets/js/comunidade/retidos.js', 'assets/js/comunidade/convidar.js'];

    include "includes/head.php";
    include "includes/header.php";
?>
    <main class="container page">
        <div class="page-head">
            <div>
                <h1 class="page-eyebrow"><i class="bi bi-sliders"></i> Gerenciar comunidade</h1>
            </div>
            <a href="comunidade.php?id=<?= $idComunidade ?>" class="comu-chip">
                <img src="<?= e($comunidade["capa"]) ?>" alt="">
                <span><small>Comunidade</small><?= e($comunidade["titulo"]) ?></span>
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="gerenciar-layout">
            <div>
            <div class="analises-abas gerenciar-abas" role="tablist" aria-label="Seções">
                <button type="button" role="tab" id="aba-membros" aria-controls="painel-membros" aria-selected="true"><i class="bi bi-people"></i> Membros <span class="post-qnt"><?= $qntMembros ?></span></button>
                <button type="button" role="tab" id="aba-pedidos" aria-controls="painel-pedidos" aria-selected="false"><i class="bi bi-door-open"></i> Pedidos <?php if ($pedidos): ?><span class="aba-alerta" id="qntPedidos"><?= count($pedidos) ?></span><?php else: ?><span class="post-qnt">0</span><?php endif; ?></button>
                <button type="button" role="tab" id="aba-convidar" aria-controls="painel-convidar" aria-selected="false"><i class="bi bi-person-plus"></i> Convidar</button>
                <button type="button" role="tab" id="aba-retidos" aria-controls="painel-retidos" aria-selected="false" class="aba-retidos"><i class="bi bi-flag-fill"></i> Retidos <span class="post-qnt" id="qntRetidos"><?= count($retidos) ?></span></button>
            </div>

            <div id="painel-membros" role="tabpanel" aria-labelledby="aba-membros">
            <section class="painel membros-painel">
                <div class="membros" id="tbody-usuarios-comunidade" data-filtro>
                    <?php foreach ($membros as ['usuario' => $membro, 'papel' => $papel]):
                        $id = (int)$membro["id"];
                        $args = $idComunidade . ', ' . $id;
                        $tornarDono = $isDono ? '<a href="#" onclick="tornarDono(' . $args . ')">Tornar dono</a>' : '';
                        if ($papel === 'dono') {
                            // dono não é removido por ninguém; só ele mesmo renuncia, e só se houver outro dono
                            $acoes = $id === $idLogado && count($idsDonos) > 1 ? '<a href="#" onclick="renunciarPosse(' . $idComunidade . ')">Renunciar</a>' : '';
                        } elseif ($id === $idLogado || $papel === 'admsite') {
                            $acoes = '';
                        } elseif ($papel === 'adm') {
                            $acoes = $tornarDono . '<a href="#" onclick="removerAdmComunidade(' . $args . ', ' . $isDonoJs . ')">Remover Adm</a>';
                        } else {
                            $acoes = $tornarDono . '<a href="#" onclick="tornarAdmComunidade(' . $args . ', ' . $isDonoJs . ')">Tornar Adm</a>'
                                . '<a href="#" onclick="removerUsuarioComunidade(' . $args . ')">Remover usuário</a>';
                        }
                        echo membroHtml($membro, 'tag-' . $papel, ['dono' => 'Dono', 'adm' => 'Adm', 'usuario' => 'Usuário', 'admsite' => 'Admin do site'][$papel], $acoes);
                    endforeach; ?>
                </div>
            </section>
            </div>

            <div id="painel-pedidos" role="tabpanel" aria-labelledby="aba-pedidos" hidden>
                <section class="painel gerenciar-bloco" id="blocoPedidos" data-id="<?= (int)$idComunidade ?>">
                    <div class="painel-titulo"><span><i class="bi bi-door-open"></i> Pedidos para entrar</span></div>
                    <div class="pedidos-grid">
                        <?php foreach ($pedidos as $p): ?>
                            <article class="pedido-card" data-id="<?= (int)$p["id"] ?>">
                                <a href="perfil.php?id=<?= (int)$p["id"] ?>"><img src="<?= e($p["foto"]) ?>" alt=""></a>
                                <span class="pedido-info"><a href="perfil.php?id=<?= (int)$p["id"] ?>"><strong><?= e($p["username"]) ?></strong></a><small><?= tempoRelativo($p["criado_em"]) ?></small></span>
                                <span class="pedido-acoes">
                                    <button type="button" class="btn btn-primary btn-sm" data-pedido-com="aceitar">Aceitar</button>
                                    <button type="button" class="btn btn-sm pedido-recusar" data-pedido-com="recusar" aria-label="Recusar" title="Recusar"><i class="bi bi-x-lg"></i></button>
                                </span>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="empty-note" id="semPedidos" <?= $pedidos ? 'hidden' : '' ?>>Nenhum pedido para entrar.</p>
                </section>
            </div>

            <div id="painel-convidar" role="tabpanel" aria-labelledby="aba-convidar" hidden>
            <section class="painel gerenciar-bloco">
                <form class="convidar-busca" role="search"><i class="bi bi-search"></i><input type="search" id="convidarUsuario" class="form-control" maxlength="100" placeholder="Buscar pelo nome de usuário" autocomplete="off"></form>
                <ul class="convidar-lista" id="convidarLista" data-comunidade="<?= $idComunidade ?>" aria-live="polite"></ul>
            </section>
            </div>

            <div id="painel-retidos" role="tabpanel" aria-labelledby="aba-retidos" hidden>
            <section class="painel membros-painel">
                <div class="retidos" id="listaRetidos">
                    <?php foreach ($retidos as $retido) echo retidoHtml($conn, $retido); ?>
                </div>
                <p class="empty-note" id="semRetidos" <?= $retidos ? 'hidden' : '' ?>>Nada retido por aqui.</p>
            </section>
            </div>
            </div>

            <aside class="gerenciar-lateral">
                <?php if ($isDono): ?>
                    <a href="comunidadeEdit.php?idComunidade=<?= $idComunidade ?>" class="comu-btn"><i class="bi bi-pencil"></i> Editar comunidade</a>
                <?php endif; ?>
                <div class="painel">
                    <div class="painel-titulo"><span>Permissões</span></div>
                    <ul class="comu-info">
                        <li><span class="badge rounded-pill tag-dono">Dono</span> Edita, exclui e adiciona donos</li>
                        <li><span class="badge rounded-pill tag-adm">Adm</span> Remove membros e modera</li>
                        <li><span class="badge rounded-pill tag-usuario">Usuário</span> Publica e comenta</li>
                    </ul>
                </div>
                <?php if ($isDono): ?>
                <div class="painel zona-perigo">
                    <div class="painel-titulo"><span><i class="bi bi-exclamation-triangle"></i> Zona de perigo</span></div>
                    <p class="painel-dica">Excluir apaga a comunidade, as publicações e os comentários. Não dá para desfazer.</p>
                    <button type="button" class="comu-btn perigo" data-bs-toggle="modal" data-bs-target="#modalExcluir"><i class="bi bi-trash3"></i> Excluir comunidade</button>
                </div>
                <?php endif; ?>
            </aside>
        </div>
    </main>

    <?php if ($isDono): ?>
        <div class="modal fade" id="modalExcluir" tabindex="-1" aria-labelledby="modalExcluirLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-body excluir-corpo">
                        <span class="excluir-icone"><i class="bi bi-trash3"></i></span>
                        <h5 id="modalExcluirLabel">Excluir a comunidade?</h5>
                        <p>Publicações, comentários e membros serão removidos. Essa ação não pode ser desfeita.</p>
                    </div>
                    <div class="modal-footer excluir-rodape">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger" onclick="deleteComunidade(<?= $idComunidade ?>)">Excluir</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php include "includes/fim.php"; ?>
