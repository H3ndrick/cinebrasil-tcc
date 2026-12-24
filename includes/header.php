<?php
    // páginas usam o $conn aberto aqui
    $conn = connect();
    $idLogadoHeader = idUsuarioLogado($conn);
    $isAdmHeader = isAdm($conn, $idLogadoHeader);
    $euHeader = $idLogadoHeader ? getUsuarioById($conn, $idLogadoHeader) : null;
    $fotoHeader = $euHeader ? '<img class="nav-foto" src="' . e($euHeader['foto']) . '" alt="">' : '';
    $pendenciasAdm = $isAdmHeader ? contagensAdmin($conn) : null;
    $pendenciasChat = $idLogadoHeader ? chatPendencias($conn, $idLogadoHeader) : 0;
    $naoLidas = $idLogadoHeader ? notificacoesNaoLidas($conn, $idLogadoHeader) : 0;
    // celular: o menu hambúrguer ganha um ponto quando há algo novo lá dentro
    $temNovidade = $naoLidas || $pendenciasChat || ($pendenciasAdm && array_sum($pendenciasAdm));
    $paginaAtual = basename($_SERVER['SCRIPT_NAME']);
    $links = [
        'index.php' => ['Início', 'house'],
        'filmes.php' => ['Filmes', 'camera-reels'],
        'comunidades.php' => ['Comunidades', 'people'],
        'listas.php' => ['Listas', 'collection'],
    ];
    // páginas internas acendem a seção do menu a que pertencem
    $secoes = ['filme.php' => 'filmes.php', 'lista.php' => 'listas.php', 'criarLista.php' => 'listas.php', 'editarLista.php' => 'listas.php',
        'comunidade.php' => 'comunidades.php', 'post.php' => 'comunidades.php', 'publicarComunidade.php' => 'comunidades.php',
        'cadastroComunidades.php' => 'comunidades.php', 'comunidadeEdit.php' => 'comunidades.php', 'gerenciarComunidade.php' => 'comunidades.php',
        'editarPerfil.php' => 'perfil.php'];
    $secaoAtual = $secoes[$paginaAtual] ?? $paginaAtual;
    // a nav é a mesma em todo o site; nas páginas com imagem no topo ela fica por cima da imagem
    $headerSobreposto = in_array($paginaAtual, ['index.php', 'filme.php', 'perfil.php', 'comunidade.php', 'lista.php']);
    // "Voltar" em toda página interna (as do menu e o meu perfil não); sem página anterior, vai para a seção dela
    $temVoltar = !isset($links[$paginaAtual]) && !in_array($paginaAtual, ['login.php', 'cadastro.php'])
        && !($paginaAtual === 'perfil.php' && (int)($_GET['id'] ?? $idLogadoHeader) === (int)$idLogadoHeader);
    $voltarPara = $paginaAtual !== 'perfil.php' && isset($secoes[$paginaAtual]) ? $secaoAtual : 'index.php';
?>
<header class="site-header<?= $headerSobreposto ? ' site-header--sobre' : '' ?>" id="siteHeader">
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <?php if ($temVoltar): ?><a class="voltar-link voltar-nav" href="<?= $voltarPara ?>" data-voltar aria-label="Voltar" title="Voltar"><i class="bi bi-arrow-left" aria-hidden="true"></i></a><?php endif; ?>
            <a class="navbar-brand" href="index.php">
                <img src="assets/img/logo-icone.png" alt="CineBrasil" width="40" height="37">
            </a>

            <a class="nav-busca d-lg-none" href="busca.php" aria-label="Buscar"><i class="bi bi-search" aria-hidden="true"></i></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Abrir menu">
                <i class="bi bi-list"></i><?php if ($temNovidade): ?><span class="toggler-ponto" aria-label="Há novidades"></span><?php endif; ?>
            </button>

            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav me-lg-auto nav-principal">
                    <?php foreach ($links as $href => [$rotulo]): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $secaoAtual === $href ? ' active' : '' ?>" href="<?= $href ?>"<?= $secaoAtual === $href ? ' aria-current="page"' : '' ?>><?= $rotulo ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <form class="search-form" action="busca.php" method="GET" role="search">
                    <?php if ($paginaAtual === 'busca.php'): ?><input type="hidden" name="tipo" value="<?= e(is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : 'filmes') ?>"><?php endif; ?>
                    <input type="search" name="q" placeholder="Buscar" maxlength="100" autocomplete="off" aria-label="Buscar filmes, usuários, listas e comunidades" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" required>
                    <button type="submit" aria-label="Pesquisar"><i class="bi bi-search"></i></button>
                </form>

                <ul class="navbar-nav nav-icons">
                    <?php if ($isAdmHeader): ?>
                        <li class="nav-item dropdown">
                            <?php $totalPendencias = $pendenciasAdm['denuncias'] + $pendenciasAdm['retidos'] + $pendenciasAdm['sugestoes']; ?>
                            <a class="nav-link admin-gatilho" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Administração">
                                <i class="bi bi-shield-lock"></i><span class="d-lg-none ms-2">Administração</span>
                                <?php if ($totalPendencias): ?><span class="admin-pendencias" aria-label="<?= $totalPendencias ?> pendências"><?= $totalPendencias > 99 ? '99+' : $totalPendencias ?></span><?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end menu-admin">
                                <li class="menu-admin-titulo">Administração</li>
                                <li><a class="menu-admin-item" href="usuarios.php">
                                    <span class="menu-admin-icone"><i class="bi bi-people"></i></span>
                                    <span><strong>Usuários</strong><small>Buscar e moderar contas</small></span>
                                </a></li>
                                <li><a class="menu-admin-item" href="denuncias.php">
                                    <span class="menu-admin-icone"><i class="bi bi-flag"></i></span>
                                    <span><strong>Denúncias</strong><small>Conteúdo denunciado por usuários</small></span>
                                    <?php if ($pendenciasAdm['denuncias']): ?><span class="menu-admin-qnt"><?= $pendenciasAdm['denuncias'] ?></span><?php endif; ?>
                                </a></li>
                                <li><a class="menu-admin-item" href="comentariosRetidos.php">
                                    <span class="menu-admin-icone"><i class="bi bi-hourglass-split"></i></span>
                                    <span><strong>Comentários retidos</strong><small>Publicações e avaliações em revisão</small></span>
                                    <?php if ($pendenciasAdm['retidos']): ?><span class="menu-admin-qnt"><?= $pendenciasAdm['retidos'] ?></span><?php endif; ?>
                                </a></li>
                                <li><a class="menu-admin-item" href="sugestoes.php">
                                    <span class="menu-admin-icone"><i class="bi bi-lightbulb"></i></span>
                                    <span><strong>Sugestões e catálogo</strong><small>Pedidos de filmes e ajustes no catálogo</small></span>
                                    <?php if ($pendenciasAdm['sugestoes']): ?><span class="menu-admin-qnt"><?= $pendenciasAdm['sugestoes'] ?></span><?php endif; ?>
                                </a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($idLogadoHeader): ?>
                        <li class="nav-item dropdown">
                            <button class="nav-link nav-chat" type="button" id="notifBotao" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="Notificações"><i class="bi bi-bell"></i><span class="d-lg-none ms-2">Notificações</span><span class="admin-pendencias" id="notifBadge"<?= $naoLidas ? '' : ' hidden' ?>><?= $naoLidas ?></span></button>
                            <div class="dropdown-menu dropdown-menu-end menu-notif" aria-labelledby="notifBotao">
                                <h2>Notificações</h2>
                                <div id="notifConteudo"><?= notificacoesMenuHtml($conn, $idLogadoHeader, false) ?></div>
                            </div>
                            <script>
                            // ao abrir, zera o contador; o destaque das novas some na próxima vez
                            // pedidos para seguir: aceitar/recusar sem sair do menu (e da página de notificações)
                            document.addEventListener('click', async e => {
                                const b = e.target.closest('[data-pedido]');
                                if (!b) return;
                                const dados = new FormData();
                                dados.append('idUsuario', b.dataset.id);
                                dados.append('acao', b.dataset.pedido);
                                if (b.dataset.comunidade) dados.append('idComunidade', b.dataset.comunidade);
                                // keepalive: sair da página logo depois de agir não cancela o pedido
                                let r;
                                try { r = await (await fetch(b.dataset.comunidade ? 'ws/comunidade/wsPedidoComunidade.php' : 'ws/usuario/wsPedidoSeguir.php', { method: 'POST', body: dados, keepalive: true })).json(); }
                                catch { return falhou('Não foi possível responder ao pedido agora.'); }
                                const notif = b.closest('.notif');
                                notif.querySelector('.notif-acoes').outerHTML = `<small class="notif-tempo">${r.sucess ? (b.dataset.pedido === 'aceitar' ? 'Pedido aceito' : 'Pedido recusado') : 'Pedido não encontrado'}</small>`;
                            });
                            // voltar pelo histórico traz a página como estava (bfcache): atualiza os selos de notificações e mensagens e o conteúdo do sino
                            addEventListener('pageshow', async e => {
                                if (!e.persisted) return;
                                const r = await (await fetch('ws/usuario/wsNotificacoes.php')).json();
                                if (!r.sucess) return;
                                document.getElementById('notifConteudo').innerHTML = r.html;
                                [['notifBadge', r.notificacoes], ['chatBadge', r.chat]].forEach(([id, n]) => {
                                    const el = document.getElementById(id);
                                    if (el) { el.textContent = n; el.hidden = !n; }
                                });
                            });
                            // as prévias carregam ao abrir (o HTML da página vem sem elas); se a rede falhar, fica a lista simples
                            let cargaNotif = Promise.resolve();
                            document.getElementById('notifBotao').addEventListener('show.bs.dropdown', () => {
                                cargaNotif = (async () => {
                                    try {
                                        const r = await (await fetch('ws/usuario/wsNotificacoes.php')).json();
                                        if (r.sucess) document.getElementById('notifConteudo').innerHTML = r.html;
                                    } catch {}
                                })();
                            });
                            document.getElementById('notifBotao').addEventListener('shown.bs.dropdown', async () => {
                                // espera o GET: os ids vêm do HTML já atualizado (se ele falhar, vale o que já estava na tela)
                                await cargaNotif;
                                // só as que o sino mostra viram lidas; as outras continuam no contador
                                const dados = new URLSearchParams();
                                document.querySelectorAll('#notifConteudo .notif.nova').forEach(n => dados.append('ids[]', n.dataset.id));
                                if (!dados.size) return;
                                fetch('ws/usuario/wsNotificacoes.php', { method: 'POST', body: dados, keepalive: true })
                                    .then(r => r.json())
                                    .then(r => { const badge = document.getElementById('notifBadge'); if (r.sucess) { badge.textContent = r.notificacoes; badge.hidden = !r.notificacoes; } })
                                    .catch(() => {});
                            });
                            </script>
                        </li>
                        <li class="nav-item"><a class="nav-link nav-chat<?= $paginaAtual === 'mensagens.php' ? ' active' : '' ?>" href="mensagens.php" title="Mensagens"><i class="bi bi-envelope"></i><span class="d-lg-none ms-2">Mensagens</span><span class="admin-pendencias" id="chatBadge"<?= $pendenciasChat ? '' : ' hidden' ?>><?= $pendenciasChat ?></span></a></li>
                        <!-- celular: links diretos na lista do menu; computador: menu suspenso na foto -->
                        <li class="nav-item d-lg-none"><a class="nav-link<?= $secaoAtual === 'perfil.php' && $paginaAtual !== 'editarPerfil.php' ? ' active' : '' ?>" href="perfil.php"><?= $fotoHeader ?><span class="ms-2">Meu perfil</span></a></li>
                        <li class="nav-item d-lg-none"><a class="nav-link<?= $paginaAtual === 'editarPerfil.php' ? ' active' : '' ?>" href="editarPerfil.php"><i class="bi bi-gear"></i><span class="ms-2">Configurações</span></a></li>
                        <li class="nav-item d-lg-none"><a class="nav-link nav-sair" href="proc/procLogout.php"><i class="bi bi-box-arrow-right"></i><span class="ms-2">Sair</span></a></li>
                        <li class="nav-item dropdown d-none d-lg-block">
                            <button class="nav-link nav-conta" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Sua conta" aria-label="Sua conta"><?= $fotoHeader ?></button>
                            <ul class="dropdown-menu dropdown-menu-end menu-perfil">
                                <li><a class="menu-perfil-item" href="perfil.php"><?= $fotoHeader ?><strong class="text-truncate"><?= e($euHeader['username']) ?></strong></a></li>
                                <li class="menu-perfil-sep"></li>
                                <li><a class="menu-perfil-item" href="editarPerfil.php"><span class="menu-perfil-icone"><i class="bi bi-gear"></i></span> Configurações</a></li>
                                <li><a class="menu-perfil-item perigo" href="proc/procLogout.php"><span class="menu-perfil-icone"><i class="bi bi-box-arrow-right"></i></span> Sair</a></li>
                            </ul>
                        </li>
                    <?php elseif (!in_array($paginaAtual, ['login.php', 'cadastro.php'])): ?>
                        <li class="nav-item"><a class="btn btn-primary btn-sm px-3" href="login.php">Entrar</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<?php if ($temVoltar): ?>
<div class="container voltar-linha"><a class="voltar-link" href="<?= $voltarPara ?>" data-voltar aria-label="Voltar" title="Voltar"><i class="bi bi-arrow-left" aria-hidden="true"></i></a></div>
<?php endif; ?>

<!-- celular: navegação fixa embaixo, como em apps de rede social -->
<nav class="tab-bar" aria-label="Navegação principal">
    <?php foreach ($links as $href => [$rotulo, $icone]): $ativo = $secaoAtual === $href; ?>
        <a href="<?= $href ?>" class="<?= $ativo ? 'active' : '' ?>"<?= $ativo ? ' aria-current="page"' : '' ?>>
            <i class="bi bi-<?= $icone ?><?= $ativo ? '-fill' : '' ?>"></i><span><?= $rotulo ?></span>
        </a>
    <?php endforeach; ?>
    <?php $ativo = $secaoAtual === 'perfil.php'; ?>
    <a href="<?= $idLogadoHeader ? 'perfil.php' : 'login.php' ?>" class="<?= $ativo ? 'active' : '' ?>">
        <?= $fotoHeader ?: '<i class="bi bi-person' . ($ativo ? '-fill' : '') . '"></i>' ?><span><?= $idLogadoHeader ? 'Perfil' : 'Entrar' ?></span>
    </a>
</nav>

<?php if (!$idLogadoHeader): ?>
<script src="assets/js/visitante.js?v=<?= @filemtime(__DIR__ . '/../assets/js/visitante.js') ?>"></script>
<?php endif; ?>

<script>
    // "Voltar": volta no histórico quando a página anterior é do próprio site; senão segue o link
    document.querySelectorAll('[data-voltar]').forEach(v => v.addEventListener('click', e => {
        const antes = document.referrer ? new URL(document.referrer) : null;
        if (e.ctrlKey || e.metaKey || !antes || antes.origin !== location.origin || antes.href === location.href
            || history.length < 2<?php if ($idLogadoHeader): // logado não volta para a tela de entrar ?> || /\/(login|login2fa|cadastro)(\.php)?$/.test(antes.pathname)<?php endif; ?>) return;
        e.preventDefault();
        history.back();
    }));

    // voltar pelo histórico traz a página como estava (bfcache): o menu não pode voltar aberto
    addEventListener('pageshow', e => {
        if (!e.persisted) return;
        document.querySelectorAll('.site-header :is(.navbar-collapse, .dropdown-menu, [data-bs-toggle="dropdown"]).show').forEach(el => el.classList.remove('show'));
        document.querySelectorAll('.site-header [aria-expanded="true"]').forEach(el => el.setAttribute('aria-expanded', 'false'));
    });

    // a nav escurece aos poucos conforme a rolagem (0 no topo, 1 após 300px)
    (() => {
        const header = document.getElementById('siteHeader');
        const atualizar = () => header.style.setProperty('--escurecer', Math.min(scrollY / 300, 1).toFixed(3));
        addEventListener('scroll', atualizar, { passive: true });
        atualizar();
    })();
</script>
