<?php
include "includes/functions.php";

$conn = connect();
// o perfil dos outros é aberto a visitante; sem ?id= é o meu, que exige conta
$idLogado = isset($_GET["id"]) ? idUsuarioLogado($conn) : exigirLoginPagina($conn);
$idUser = isset($_GET["id"]) ? (int)$_GET["id"] : $idLogado;
$user = getUsuarioById($conn, $idUser);

if(!$user){
    irPara("index.php");
    exit();
}

$tituloPagina = $user["username"];
$proprio = $idUser == $idLogado;
$euBloqueei = !$proprio && bloqueou($conn, $idLogado, $idUser);
$meBloqueou = !$proprio && bloqueou($conn, $idUser, $idLogado);

// quem me bloqueou: só o aviso, sem seguir, mensagem nem conteúdo; dá para bloquear de volta ou denunciar
// (admins continuam vendo o perfil, para moderar)
if ($meBloqueou && !isAdm($conn, $idLogado)) {
    include "includes/head.php";
    include "includes/header.php"; ?>
    <main class="container page">
        <div class="perfil-me-bloqueou">
            <div class="perfil-bloqueado-banner" style="background-image: url('<?= e(bannerPerfil($user["banner"], $idUser)) ?>')"></div>
            <img class="perfil-bloqueado-foto" src="<?= e($user["foto"]) ?>" alt="">
            <h1><?= e($user["username"]) ?></h1>
            <p class="perfil-bloqueado-aviso"><i class="bi bi-slash-circle"></i> <?= e($user["username"]) ?> bloqueou você</p>
            <p class="perfil-bloqueado-texto">Você não pode seguir, mandar mensagem nem ver o conteúdo deste perfil.</p>
            <div class="perfil-bloqueado-acoes">
                <?php if ($euBloqueei): ?>
                    <button type="button" class="btn btn-pilula btn-neutro" data-acao-bloqueio="desbloquear"><i class="bi bi-unlock"></i> Desbloquear</button>
                <?php else: ?>
                    <button type="button" class="btn btn-pilula btn-neutro perigo" data-acao-bloqueio="bloquear"><i class="bi bi-slash-circle"></i> Bloquear</button>
                <?php endif; ?>
                <button type="button" class="btn btn-pilula btn-neutro" data-denunciar="usuario" data-id-usuario="<?= (int)$idUser ?>" data-nome="<?= e($user["username"]) ?>"><i class="bi bi-flag"></i> Denunciar</button>
            </div>
        </div>
    </main>
    <?= modalDenunciaHtml() ?>
    <script>
    document.querySelector('[data-acao-bloqueio]').addEventListener('click', async e => {
        const acao = e.currentTarget.dataset.acaoBloqueio;
        const nome = <?= json_encode($user["username"]) ?>;
        const ok = await confirmar(acao === 'bloquear'
            ? { titulo: `Bloquear ${nome}?`, texto: `${nome} continua sem ver seu perfil e seu conteúdo, mesmo se desbloquear você.`, botao: 'Bloquear', icone: 'bi-slash-circle', tipo: 'perigo' }
            : { titulo: `Desbloquear ${nome}?`, texto: `${nome} ainda bloqueia você, então o perfil continua fechado.`, botao: 'Desbloquear', icone: 'bi-unlock', tipo: 'primario' });
        if (!ok) return;
        const dados = new FormData();
        dados.append('idUsuario', <?= (int)$idUser ?>);
        dados.append('acao', acao);
        const r = await (await fetch('ws/usuario/wsBloquear.php', { method: 'POST', body: dados })).json();
        r.sucess ? location.reload() : falhou(r.mensagem);
    });
    </script>
    <?php $scripts = ['assets/js/denunciar.js'];
    include "includes/fim.php";
    exit();
}

// "Postagens" são só as do feed (as de comunidade ficam nas comunidades); quem nunca postou abre em Avaliações
$postagens = getFeedDoUsuario($conn, $idUser);
$abas = ['postagens', 'avaliacoes', 'comunidades', 'listas'];
// "Favoritos" é a quinta aba: só aparece no nav depois de aberta pelo menu ⋯; para os outros, só com o interruptor do dono ligado
$verFavoritos = !$meBloqueou && !$euBloqueei && podeVerPerfil($conn, $idLogado, $idUser) && podeVerFavoritos($conn, $idLogado, $idUser);
if ($verFavoritos) $abas[] = 'favoritos';
$categorias = array_merge($abas, ['seguidores', 'seguindo']); // as abas na ordem do trilho; seguidores/seguindo abrem o modal
$categoria = in_array($_GET["categoria"] ?? '', $categorias) ? $_GET["categoria"] : ($postagens ? 'postagens' : 'avaliacoes');

include "includes/head.php";
?>
<div class="container-fluid p-0">
    <?php
    include "includes/header.php";
    $isFollowing = isFollowing($conn, $idLogado, $idUser);
    $pedidoFeito = !$isFollowing && temPedidoSeguir($conn, $idLogado, $idUser);
    $podeVer = podeVerPerfil($conn, $idLogado, $idUser);
    $followersCount = getFollowersCount($conn, $idUser);
    $followingCount = getFollowingCount($conn, $idUser);
    $usuarioLogado = $idLogado ? getUsuarioById($conn, $idLogado) : null;
    ?>

    <main class="">
        <section class="banner-perfil" style="background-image: linear-gradient(to bottom, transparent, var(--bg) 98%), url('<?= e(bannerPerfil($user["banner"], $idUser)) ?>')">
        </section>
        <section class="container hero-info">
            <img src="<?= e($user["foto"]) ?>" alt="Foto de <?= e($user["username"]) ?>" class="hero-avatar rounded-circle" draggable="false">

            <div class="hero-text">
                <h1 class="hero-title"><?= e($user["username"]) . seloHtml($idUser) ?></h1>
                <?php if ($user["bio"]): ?><p class="hero-sub"><?= e($user["bio"]) ?></p><?php endif; ?>
                <?php if (!$euBloqueei): ?>
                <div class="perfil-follow-info">
                    <?php $abrir = $podeVer ? ' data-bs-toggle="modal" data-bs-target="#modalConexoes"' : ' disabled'; ?>
                    <button type="button" class="perfil-conexao"<?= $abrir ?> data-aba="0"><strong id="qtdSeguidores"><?= $followersCount ?></strong> Seguidores</button>
                    <span aria-hidden="true">·</span>
                    <button type="button" class="perfil-conexao"<?= $abrir ?> data-aba="1"><strong id="qtdSeguindo"><?= $followingCount ?></strong> Seguindo</button>
                    <?php if ($user["privado"]): ?><span class="perfil-privado-tag"><i class="bi bi-lock-fill"></i> Privado</span><?php endif; ?>
                    <?php if ($proprio && ($qtdPedidosSeguir = count(getPedidosSeguir($conn, $idLogado)))): ?>
                        <button type="button" class="perfil-pedidos-tag" data-bs-toggle="modal" data-bs-target="#modalPedidos"><i class="bi bi-person-plus-fill"></i> <span id="qtdPedidosSeguir"><?= $qtdPedidosSeguir ?></span> <?= $qtdPedidosSeguir > 1 ? 'pedidos' : 'pedido' ?> para seguir</button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="hero-actions">
                <?php if ($euBloqueei): ?>
                    <button type="button" class="btn btn-pilula btn-neutro" data-desbloquear="<?= $idUser ?>"><i class="bi bi-unlock"></i> Desbloquear</button>
                <?php elseif (!$proprio): ?>
                    <a href="mensagens.php?com=<?= $idUser ?>" class="btn btn-pilula btn-neutro"><i class="bi bi-envelope"></i> Mensagem</a>
                    <?php if ($pedidoFeito): ?>
                        <button type="button" id="followBtn" data-seguir="<?= $idUser ?>" data-seguindo="p" class="btn btn-pilula btn-neutro"><i class="bi bi-hourglass-split"></i> Solicitado</button>
                    <?php else: ?>
                        <button type="button" id="followBtn" data-seguir="<?= $idUser ?>" data-seguindo="<?= $isFollowing ? '1' : '0' ?>" class="btn btn-pilula <?= $isFollowing ? 'btn-marcado' : 'btn-primary' ?>">
                            <?= $isFollowing ? '<i class="bi bi-person-check-fill"></i> Seguindo' : '<i class="bi bi-person-plus"></i> Seguir' ?>
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="dropdown">
                        <button type="button" class="btn btn-pilula btn-neutro btn-mais" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opções da conta"><i class="bi bi-three-dots"></i></button>
                        <?php $qtdBloqueados = count(getBloqueados($conn, $idLogado)); ?>
                        <ul class="dropdown-menu dropdown-menu-end menu-perfil">
                            <?= itemMenuHtml('link-45deg', 'Compartilhar perfil', ['compartilhar' => "perfil.php?id=$idUser"]) ?>
                            <?= itemMenuHtml('heart', 'Favoritos', ['abrir-aba' => 'favoritos-perfil']) ?>
                            <?php if ($user["privado"] || !empty($qtdPedidosSeguir)): // conta pública não recebe pedidos ?>
                                <li><button type="button" class="menu-perfil-item" data-bs-toggle="modal" data-bs-target="#modalPedidos"><span class="menu-perfil-icone"><i class="bi bi-person-plus"></i></span> Pedidos para seguir<?php if (!empty($qtdPedidosSeguir)): ?><span class="menu-perfil-qnt"><?= $qtdPedidosSeguir ?></span><?php endif; ?></button></li>
                            <?php endif; ?>
                            <li><button type="button" class="menu-perfil-item" data-bs-toggle="modal" data-bs-target="#modalBloqueados"><span class="menu-perfil-icone"><i class="bi bi-slash-circle"></i></span> Bloqueados<?php if ($qtdBloqueados): ?><span class="menu-perfil-qnt"><?= $qtdBloqueados ?></span><?php endif; ?></button></li>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php if (!$proprio): ?>
                    <div class="dropdown">
                        <button type="button" class="btn btn-pilula btn-neutro btn-mais" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mais opções"><i class="bi bi-three-dots"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end menu-perfil">
                            <?= itemMenuHtml('link-45deg', 'Compartilhar perfil', ['compartilhar' => "perfil.php?id=$idUser"]) ?>
                            <?php if ($verFavoritos) echo itemMenuHtml('heart', 'Favoritos', ['abrir-aba' => 'favoritos-perfil']); ?>
                            <?php if (!$euBloqueei && isFollowing($conn, $idUser, $idLogado)): ?>
                                <li><button type="button" class="menu-perfil-item" data-remover-seguidor="<?= $idUser ?>"><span class="menu-perfil-icone"><i class="bi bi-person-x"></i></span> Remover seguidor</button></li>
                            <?php endif; ?>
                            <li><button type="button" class="menu-perfil-item" data-denunciar="usuario" data-id-usuario="<?= $idUser ?>" data-nome="<?= e($user["username"]) ?>"><span class="menu-perfil-icone"><i class="bi bi-flag"></i></span> Denunciar</button></li>
                            <?php if (!$euBloqueei): ?>
                                <li><button type="button" class="menu-perfil-item perigo" data-bloquear="<?= $idUser ?>"><span class="menu-perfil-icone"><i class="bi bi-slash-circle"></i></span> Bloquear</button></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($euBloqueei): ?>
            <section class="container">
                <div class="perfil-indisponivel perfil-bloqueado">
                    <i class="bi bi-slash-circle"></i>
                    <h2>Você bloqueou <?= e($user["username"]) ?></h2>
                    <p><?= e($user["username"]) ?> não vê seu perfil, suas avaliações, listas e publicações, e vocês não se seguem mais.</p>
                </div>
            </section>
        <?php elseif (!$podeVer): ?>
            <section class="container">
                <div class="perfil-indisponivel">
                    <i class="bi bi-lock"></i>
                    <h2>Esta conta é privada</h2>
                    <p><?= $pedidoFeito ? 'Seu pedido foi enviado. Quando ' . e($user["username"]) . ' aceitar, você verá as avaliações, listas e postagens.' : 'Siga ' . e($user["username"]) . ' para ver as avaliações, listas e postagens.' ?></p>
                </div>
            </section>
        <?php else: ?>
        <nav class="container tabs-perfil" id="abasPerfil" aria-label="Seções do perfil">
            <a class="categoria-perfil<?= $categoria == 'postagens' ? ' ativa' : '' ?>" id="postagens-perfil">Postagens</a>
            <a class="categoria-perfil<?= $categoria == 'avaliacoes' ? ' ativa' : '' ?>" id="avaliacoes-perfil">Avaliações</a>
            <a class="categoria-perfil<?= $categoria == 'comunidades' ? ' ativa' : '' ?>" id="comunidades-perfil">Comunidades</a>
            <a class="categoria-perfil<?= $categoria == 'listas' ? ' ativa' : '' ?>" id="listas-perfil">Listas</a>
            <?php if ($verFavoritos): ?><a class="categoria-perfil<?= $categoria == 'favoritos' ? ' ativa' : '' ?>" id="favoritos-perfil"<?= $categoria == 'favoritos' ? '' : ' hidden' ?>>Favoritos</a><?php endif; ?>
            <span class="tabs-indicador" aria-hidden="true"></span>
        </nav>

        <div class="container">
        <div class="perfil-janela" id="janelaPerfil" data-aba="<?= (int)array_search($categoria, $abas) ?>">
        <div class="perfil-trilho">

        <section class="page-section" id="postagens">
            <?php if (count($postagens) > 1) echo abasOrdemHtml('#feedLista', 'Mais relevantes'); ?>
            <div class="feed-lista feed-perfil" id="feedLista"><?php foreach ($postagens as $item) echo feedItemHtml($conn, $item, $idLogado); ?></div>
            <p class="empty-note"><?= e($user["username"]) ?> ainda não postou nada no feed.</p>
        </section>

        <section class="page-section perfil-avaliacoes" id="linha-do-tempo">
            <?php $num = meusNumeros($conn, $idUser, $verFavoritos); $maior = max($num['dist']) ?: 1; ?>
            <aside class="perfil-stats" aria-label="<?= $proprio ? 'Seu cinema' : 'Cinema de ' . e($user["username"]) ?>">
                <div class="perfil-stats-topo">
                    <div><strong><?= $num['avaliacoes'] ?></strong><small><?= $num['avaliacoes'] == 1 ? 'avaliação' : 'avaliações' ?></small></div>
                    <div><strong><?= $num['media'] !== null ? number_format($num['media'], 1, ',', '') : '–' ?><i class="bi bi-star-fill"></i></strong><small>nota média</small></div>
                </div>
                <?php if ($num['avaliacoes']): ?>
                <div class="perfil-stats-dist" title="Avaliações por nota">
                    <?php foreach ($num['dist'] as $meias => $qtd): $nota = number_format($meias / 2, 1, ',', ''); ?>
                        <span style="--h: <?= round($qtd / $maior * 100) ?>%" title="<?= $nota ?> <?= $meias <= 2 ? 'estrela' : 'estrelas' ?>: <?= $qtd ?> <?= $qtd == 1 ? 'avaliação' : 'avaliações' ?>"><i></i><small><?= $meias % 2 ? '' : $meias / 2 ?></small></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <ul>
                    <?php if ($num['genero']): ?><li><i class="bi bi-film"></i><span>Gênero favorito</span><b><?= e($num['genero']) ?></b></li><?php endif; ?>
                    <li><i class="bi bi-chat-square-text"></i><span>Publicações</span><b><?= $num['posts'] ?></b></li>
                </ul>
                <?php $atividade = atividadePorDia($conn, $idUser);
                echo calendarioAtividadeHtml($atividade, inicioConta($conn, $idUser, $atividade)); ?>
            </aside>
            <div class="review-list" id="listaAvaliacoes">
                    <?php
                    $analises = getAnalisesByIdUsuario($conn, $idUser);
                    if (count($analises) > 1) echo abasOrdemHtml('#listaAvaliacoes', 'Melhores avaliados', 'align-self-start');
                    $admLogado = isAdm($conn, $idLogado);
                    if (sizeof($analises) > 0) {
                        foreach ($analises as $i => $analise) {
                            $filme = getFilmeById($conn, $analise["id_filme"]);
                            echo '
                                        <article class="review-card" style="background-image: url(\''.e($filme["foto"]).'\')" data-href="filme.php?id='.(int)$filme["id"].'#avaliacao-'.(int)$filme["id"].'-'.$idUser.'" data-data="'.e($analise["criado_em"]).'" data-relevancia="'.(float)$analise["nota"].'">
                                            <a href="filme.php?id='.e($filme["id"]).'" class="review-poster"><img src="'.e($filme["capa"]).'" alt="Pôster de '.e($filme["titulo"]).'"></a>
                                            <div class="review-body">
                                                <h3><a href="filme.php?id='.e($filme["id"]).'">'.e($filme["titulo"]).'</a></h3>
                                                ' . gerarEstrelas($analise["nota"]) . '
                                                <p class="recolhivel">' . textoComMencoes($conn, $analise["comentario"]) . '</p>
                                            </div>
                                            ' . menuAvaliacaoHtml($conn, $filme, $idUser, $user["username"], $analise, $idLogado, $admLogado) . '
                                        </article>
                                    ';
                        }
                    } else {
                        echo '<p class="empty-note">'.e($user["username"]).' ainda não avaliou nenhum filme.</p>';
                    }
                    ?>
            </div>
        </section>

        <section class="page-section" id="minhas-comunidades">
            <?php
            $comunidades = [];
            foreach (getIdsComunidadesByIdUsuario($conn, $idUser) as $idComunidade) {
                $c = getComunidadeById($conn, $idComunidade["id_comunidade"]);
                if ($c && podeVerComunidade($conn, $c, $idLogado)) $comunidades[] = $c; // privada: só quem é membro dela vê
            }
            ?>
            <?php if ($comunidades): ?>
                <div class="comu-grid">
                    <?php foreach ($comunidades as $comunidade):
                        $qntMembros = getQntUsuariosComunidade($conn, $comunidade["id"])["qntUsers"];
                        $criador = getUsuarioById($conn, $comunidade["criador_id"]);
                    ?>
                        <a class="comu-card" href="comunidade.php?id=<?= (int)$comunidade["id"] ?>">
                            <div class="comu-banner" style="background-image: url('<?= e($comunidade["banner"]) ?>')"></div>
                            <div class="comu-body">
                                <img class="comu-avatar" src="<?= e($comunidade["capa"]) ?>" alt="">
                                <div class="comu-text">
                                    <h2><?= e($comunidade["titulo"]) ?></h2>
                                    <p><?= e($comunidade["descricao"]) ?></p>
                                    <span class="comu-meta"><i class="bi bi-people"></i> <?= (int)$qntMembros ?> membros · por <?= e($criador["username"] ?? 'usuário removido') ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note"><?= e($user["username"]) ?> ainda não faz parte de nenhuma comunidade.</p>
            <?php endif; ?>
        </section>

        <section class="page-section" id="minhas-listas">
            <h2 class="secao-rotulo listas-titulo"><?= $idUser == $idLogado ? 'Minhas listas' : 'Listas de ' . e($user["username"]) ?></h2>
            <?php $listas = array_filter(getListasByIdUsuario($conn, $idUser), fn($l) => podeVerLista($conn, $idLogado, $l));
            $listasSalvas = array_filter(array_map(fn($l) => getListaById($conn, $l["id_lista"]), getListasSalvas($conn, $idUser)), fn($l) => $l && podeVerLista($conn, $idLogado, $l));
            // um filtro só, para as duas grades
            if (count($listas) > 1 || count($listasSalvas) > 1) echo abasOrdemHtml('#minhas-listas .listas-grid', 'Mais relevantes'); ?>
            <?php if ($listas || $idUser == $idLogado): ?>
                <div class="listas-grid" id="listasProprias">
                    <?php if ($idUser == $idLogado) echo cardCriarListaHtml(); ?>
                    <?php foreach ($listas as $lista) echo cardListaHtml($conn, $lista); ?>
                </div>
            <?php else: ?>
                <p class="empty-note"><?= e($user["username"]) ?> ainda não criou nenhuma lista.</p>
            <?php endif; ?>

            <h2 class="secao-rotulo listas-titulo listas-salvas-titulo">Listas salvas</h2>
            <?php if ($listasSalvas): ?>
                <div class="listas-grid">
                    <?php foreach ($listasSalvas as $lista) echo cardListaHtml($conn, $lista); ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Nenhuma lista salva.</p>
            <?php endif; ?>
        </section>

        <?php if ($verFavoritos): $favoritos = favoritosDoUsuario($conn, $idUser); ?>
        <section class="page-section" id="favoritos">
            <?php if ($proprio): ?>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="favoritosPublicos" data-favoritos-publicos<?= favoritosPublicos($conn, $idUser) ? ' checked' : '' ?>>
                    <label class="form-check-label" for="favoritosPublicos">Mostrar meus favoritos para outras pessoas</label>
                </div>
            <?php endif; ?>
            <h2 class="secao-rotulo">Filmes</h2>
            <?php if ($favoritos['filmes']): ?>
                <div class="poster-grid mb-4"><?php foreach ($favoritos['filmes'] as $f) echo cardFilme($f); ?></div>
            <?php else: ?>
                <p class="empty-note"><?= $proprio ? 'Você ainda não favoritou' : e($user["username"]) . ' ainda não favoritou' ?> nenhum filme.</p>
            <?php endif; ?>
            <h2 class="secao-rotulo">Artistas</h2>
            <?php if ($favoritos['pessoas']): ?>
                <ul class="elenco favoritos-artistas">
                    <?php foreach ($favoritos['pessoas'] as $p): ?>
                        <li><a href="pessoa.php?id=<?= (int)$p['id'] ?>">
                            <?php if ($p['foto']): ?><img src="<?= e($p['foto']) ?>" alt="" loading="lazy"><?php else: ?><span class="elenco-sem-foto"><i class="bi bi-person"></i></span><?php endif; ?>
                            <strong><?= e($p['nome']) ?></strong>
                        </a></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-note"><?= $proprio ? 'Você ainda não favoritou' : e($user["username"]) . ' ainda não favoritou' ?> nenhum artista.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        </div>
        </div>
        </div>
        <?php endif; ?>
    </main>

    <?php
    $seguidores = array_filter(array_map(fn($r) => getUsuarioById($conn, $r["id_usuario_seguidor"]), getFollowersIds($conn, $idUser)));
    $seguindo = array_filter(array_map(fn($r) => getUsuarioById($conn, $r["id_usuario_seguindo"]), getFollowingIds($conn, $idUser)));
    ?>
    <?php if (!$euBloqueei && $podeVer): ?>
    <!-- seguidores/seguindo: fora do trilho dos tópicos, com o próprio scroll entre as duas abas -->
    <div class="modal fade" id="modalConexoes" tabindex="-1" aria-labelledby="modalConexoesTitulo" aria-hidden="true" data-aba="<?= $categoria == 'seguindo' ? 1 : 0 ?>">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content conexoes">
                <div class="modal-header">
                    <h5 class="visually-hidden" id="modalConexoesTitulo">Conexões de <?= e($user["username"]) ?></h5>
                    <nav class="tabs-perfil conexoes-abas" id="abasConexoes" aria-label="Seguidores e seguindo">
                        <a class="categoria-perfil">Seguidores</a>
                        <a class="categoria-perfil">Seguindo</a>
                        <span class="tabs-indicador" aria-hidden="true"></span>
                    </nav>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="perfil-janela" id="janelaConexoes">
                        <div class="perfil-trilho">
                            <section>
                                <div class="usuarios-grid" id="gridSeguidores"><?php foreach ($seguidores as $u) echo cardUsuarioHtml($conn, $u, $idLogado, null, $proprio ? '<button type="button" class="btn btn-pilula btn-neutro perigo" data-remover-seguidor="' . (int)$u["id"] . '" title="Remover seguidor"><i class="bi bi-person-x"></i> Remover</button>' : ''); ?></div>
                                <p class="empty-note"><?= e($user["username"]) ?> ainda não é seguido por ninguém.</p>
                            </section>
                            <section>
                                <div class="usuarios-grid" id="gridSeguindo"><?php foreach ($seguindo as $u) echo cardUsuarioHtml($conn, $u, $idLogado); ?></div>
                                <p class="empty-note"><?= e($user["username"]) ?> ainda não segue ninguém.</p>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($proprio): ?>
    <div class="modal fade" id="modalPedidos" tabindex="-1" aria-labelledby="modalPedidosTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content conexoes">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPedidosTitulo">Pedidos para seguir</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body" id="meus-pedidos">
                    <div class="usuarios-grid"><?php foreach (getPedidosSeguir($conn, $idLogado) as $u) echo cardUsuarioHtml($conn, $u, $idLogado, '<span class="pedido-acoes"><button type="button" class="btn btn-primary btn-sm" data-pedido-seguir="aceitar" data-id="' . (int)$u["id"] . '">Aceitar</button><button type="button" class="btn btn-pilula btn-neutro btn-sm" data-pedido-seguir="recusar" data-id="' . (int)$u["id"] . '">Recusar</button></span>'); ?></div>
                    <p class="empty-note">Nenhum pedido pendente.</p>
                </div>
            </div>
        </div>
    </div>
    <script>
    // aceitar ou recusar sem sair do modal; o card sai da lista
    document.getElementById('meus-pedidos').addEventListener('click', async e => {
        const b = e.target.closest('[data-pedido-seguir]');
        if (!b) return;
        const card = b.closest('.usuario-card');
        card.querySelectorAll('button').forEach(x => x.disabled = true);
        const dados = new FormData();
        dados.append('idUsuario', b.dataset.id);
        dados.append('acao', b.dataset.pedidoSeguir);
        const r = await (await fetch('ws/usuario/wsPedidoSeguir.php', { method: 'POST', body: dados })).json();
        if (!r.sucess) { falhou(r.mensagem); card.querySelectorAll('button').forEach(x => x.disabled = false); return; }
        card.remove();
        if (b.dataset.pedidoSeguir === 'aceitar') { const s = document.getElementById('qtdSeguidores'); s.textContent = +s.textContent + 1; }
        const resto = document.querySelectorAll('#meus-pedidos .usuario-card').length;
        const qnt = document.getElementById('qtdPedidosSeguir');
        if (qnt) resto ? qnt.textContent = resto : qnt.closest('.perfil-pedidos-tag').remove();
    });
    </script>
    <div class="modal fade" id="modalBloqueados" tabindex="-1" aria-labelledby="modalBloqueadosTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content conexoes">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalBloqueadosTitulo">Bloqueados</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body" id="meus-bloqueados">
                    <div class="usuarios-grid"><?php foreach (getBloqueados($conn, $idLogado) as $u) echo cardUsuarioHtml($conn, $u, $idLogado, '<button type="button" class="btn btn-pilula btn-neutro" data-desbloquear="' . (int)$u["id"] . '"><i class="bi bi-unlock"></i> Desbloquear</button>'); ?></div>
                    <p class="empty-note">Ninguém bloqueado.</p>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- denúncia: motivo obrigatório, detalhes opcionais (obrigatórios em "Outro motivo") -->
    <?= modalDenunciaHtml() ?>
    <?php endif; ?>
    <?php if ($idLogado): ?><template id="cardEu"><?= cardUsuarioHtml($conn, $usuarioLogado, $idLogado) ?></template><?php endif; ?>

    <?php
        include ('includes/footer.php'); 
    ?>
</div>


<script src="assets/js/main.js?v=<?= @filemtime(__DIR__ . '/assets/js/main.js') ?>"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="assets/js/confirmar.js?v=<?= @filemtime(__DIR__ . '/assets/js/confirmar.js') ?>"></script>
<script src="assets/js/cards.js?v=<?= @filemtime(__DIR__ . '/assets/js/cards.js') ?>"></script>
<script src="assets/js/denunciar.js?v=<?= @filemtime(__DIR__ . '/assets/js/denunciar.js') ?>"></script>
<script src="assets/js/feed/feed.js?v=<?= @filemtime(__DIR__ . '/assets/js/feed/feed.js') ?>"></script>
<script src="assets/js/comunidade/ordenar.js?v=<?= @filemtime(__DIR__ . '/assets/js/comunidade/ordenar.js') ?>"></script>
<script src="assets/js/usuario/calendario.js?v=<?= @filemtime(__DIR__ . '/assets/js/usuario/calendario.js') ?>"></script>
<script src="assets/js/favoritos.js?v=<?= @filemtime(__DIR__ . '/assets/js/favoritos.js') ?>"></script>

<script>
    // seguir/deixar de seguir: vale para o botão do topo e para os cards dos modais
    const ID_PERFIL = <?= (int)$idUser ?>, ID_LOGADO = <?= (int)$idLogado ?>;
    // estado: '1' seguindo, '0' não segue, 'p' pedido enviado (perfil privado)
    const estadoSeguir = (b, estado) => {
        b.dataset.seguindo = estado;
        b.classList.toggle('btn-marcado', estado === '1');
        b.classList.toggle('btn-primary', estado === '0');
        b.classList.toggle('btn-neutro', estado === 'p');
        b.innerHTML = { '1': '<i class="bi bi-person-check-fill"></i> Seguindo', '0': '<i class="bi bi-person-plus"></i> Seguir', p: '<i class="bi bi-hourglass-split"></i> Solicitado' }[estado];
    };
    // nos cards do modal a confirmação aparece por cima do próprio card (um modal sobre o outro não funciona bem no Bootstrap)
    const confirmarNoCard = (card, op = {}) => new Promise(resolve => {
        const caixa = document.createElement('div');
        caixa.className = 'usuario-card-confirmar';
        caixa.innerHTML = `<span class="excluir-icone" data-tipo="perigo"><i class="bi ${op.icone || 'bi-person-dash'}"></i></span><p></p>`
            + `<button type="button" class="btn btn-danger btn-pilula" data-resposta="1">${op.botao || 'Deixar de seguir'}</button>`
            + '<button type="button" class="btn btn-pilula btn-neutro" data-resposta="0">Cancelar</button>';
        caixa.querySelector('p').textContent = op.texto || `Deixar de seguir ${card.querySelector('strong').textContent}?`;
        caixa.addEventListener('click', e => {
            const r = e.target.closest('[data-resposta]');
            if (!r) return;
            caixa.remove();
            resolve(r.dataset.resposta === '1');
        });
        card.append(caixa);
        caixa.querySelector('[data-resposta="0"]').focus();
    });

    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-seguir]');
        if (!b) return;
        const id = +b.dataset.seguir, seguir = b.dataset.seguindo === '0', cancelarPedido = b.dataset.seguindo === 'p';
        if (!seguir && !cancelarPedido && b.id !== 'followBtn' && !await confirmarNoCard(b.closest('.usuario-card'))) return;
        if (!seguir && !cancelarPedido && b.id === 'followBtn' && !await confirmar({ titulo: `Deixar de seguir ${<?= json_encode($user["username"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>}?`, texto: 'Você deixará de ver as atividades dessa pessoa.', botao: 'Deixar de seguir', icone: 'bi-person-dash', tipo: 'perigo' })) return;
        b.disabled = true;
        try {
            const r = await (await fetch('proc/followUser.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `idPerfil=${id}&action=${seguir ? 'follow' : 'unfollow'}`,
            })).json();
            if (!r.success) throw new Error(r.message);
            // pedido enviado ou cancelado: só muda o botão
            if (cancelarPedido || r.action === 'solicitado') {
                document.querySelectorAll(`[data-seguir="${id}"]`).forEach(x => estadoSeguir(x, cancelarPedido ? '0' : 'p'));
                return;
            }
            // a mesma pessoa pode aparecer no topo e nas duas listas
            document.querySelectorAll(`[data-seguir="${id}"]`).forEach(x => estadoSeguir(x, seguir ? '1' : '0'));
            if (id === ID_PERFIL && !seguir && <?= $user["privado"] && !$proprio ? 'true' : 'false' ?>) return location.reload(); // deixou de seguir conta privada: fecha o perfil
            if (id === ID_PERFIL) {
                document.getElementById('qtdSeguidores').textContent = r.followers;
                const grid = document.getElementById('gridSeguidores');
                if (seguir) grid.prepend(document.getElementById('cardEu').content.cloneNode(true));
                else grid.querySelector(`[data-usuario="${ID_LOGADO}"]`)?.remove();
            }
            if (ID_PERFIL === ID_LOGADO) {
                // no próprio perfil a aba "Seguindo" acompanha na hora: sai quem deixei de seguir, entra quem passei a seguir
                const qtd = document.getElementById('qtdSeguindo');
                qtd.textContent = +qtd.textContent + (seguir ? 1 : -1);
                const gridSeguindo = document.getElementById('gridSeguindo');
                const naLista = gridSeguindo.querySelector(`[data-usuario="${id}"]`);
                if (!seguir && naLista) {
                    naLista.animate([{ opacity: 1 }, { opacity: 0, transform: 'scale(.96)' }], { duration: 180 }).onfinish = () => naLista.remove();
                } else if (seguir && !naLista) {
                    gridSeguindo.prepend(b.closest('.usuario-card').cloneNode(true));
                }
            }
        } catch {
            falhou('Não foi possível atualizar agora. Tente de novo.');
        } finally {
            b.disabled = false;
        }
    });

    // ---------- bloquear / desbloquear / denunciar ----------
    const NOME_PERFIL = <?= json_encode($user["username"], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const postar = async (url, campos) => {
        const dados = new FormData();
        for (const [k, v] of Object.entries(campos)) dados.append(k, v);
        return (await fetch(url, { method: 'POST', body: dados })).json();
    };

    document.addEventListener('click', async (e) => {
        const remover = e.target.closest('[data-remover-seguidor]');
        if (remover) {
            const card = remover.closest('.usuario-card');
            const nome = card ? card.querySelector('strong').textContent : NOME_PERFIL;
            // no modal a confirmação vai por cima do próprio card (modal sobre modal não funciona bem)
            const ok = card
                ? await confirmarNoCard(card, { texto: `Remover ${nome} dos seus seguidores?`, botao: 'Remover', icone: 'bi-person-x' })
                : await confirmar({ titulo: `Remover ${nome} dos seus seguidores?`, texto: `${nome} não será avisado e pode voltar a seguir você.`, botao: 'Remover', icone: 'bi-person-x', tipo: 'perigo' });
            if (!ok) return;
            const r = await postar('ws/usuario/wsRemoverSeguidor.php', { idUsuario: remover.dataset.removerSeguidor });
            if (!r.sucess) return falhou(r.mensagem);
            if (!card) return location.reload();
            card.animate([{ opacity: 1 }, { opacity: 0, transform: 'scale(.96)' }], { duration: 180 }).onfinish = () => card.remove();
            document.getElementById('qtdSeguidores').textContent = r.seguidores;
            return;
        }

        const bloquear = e.target.closest('[data-bloquear]');
        if (bloquear) {
            const ok = await confirmar({ titulo: `Bloquear ${NOME_PERFIL}?`, texto: `${NOME_PERFIL} não vai mais ver seu perfil, suas avaliações, listas e publicações, e vocês deixam de se seguir. Você pode desbloquear quando quiser.`, botao: 'Bloquear', icone: 'bi-slash-circle', tipo: 'perigo' });
            if (!ok) return;
            const r = await postar('ws/usuario/wsBloquear.php', { idUsuario: bloquear.dataset.bloquear, acao: 'bloquear' });
            return r.sucess ? location.reload() : falhou(r.mensagem);
        }

        const desbloquear = e.target.closest('[data-desbloquear]');
        if (desbloquear) {
            const card = desbloquear.closest('.usuario-card');
            const nome = card ? card.querySelector('strong').textContent : NOME_PERFIL;
            const ok = await confirmar({ titulo: `Desbloquear ${nome}?`, texto: `${nome} volta a ver seu perfil e seu conteúdo. Vocês não voltam a se seguir automaticamente.`, botao: 'Desbloquear', icone: 'bi-unlock', tipo: 'primario' });
            if (!ok) return;
            const r = await postar('ws/usuario/wsBloquear.php', { idUsuario: desbloquear.dataset.desbloquear, acao: 'desbloquear' });
            if (!r.sucess) return falhou(r.mensagem);
            // na aba Bloqueados o card só sai da lista; no perfil da pessoa a página volta ao normal
            if (!card) return location.reload();
            card.animate([{ opacity: 1 }, { opacity: 0, transform: 'scale(.96)' }], { duration: 180 }).onfinish = () => card.remove();
        }
    });

    <?php if ($podeVer && !$euBloqueei && in_array($categoria, ['seguidores', 'seguindo'])): ?>
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConexoes')).show();
    <?php endif; ?>
</script>

</body>
</html>
