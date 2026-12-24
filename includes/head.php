<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <?php
    // os links do site são relativos à raiz do site: com o endereço limpo (/filme/598) eles precisam do <base>
    $baseHref = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
    // endereço limpo: nome da página sem .php e o id como parte do caminho; o resto da query continua query
    $paginaScript = basename($_SERVER['SCRIPT_NAME'], '.php');
    $paramId = ['post' => 'idPost', 'comunidadeEdit' => 'idComunidade', 'publicarComunidade' => 'idComunidade'][$paginaScript] ?? 'id';
    $resto = $_GET;
    $idUrl = isset($resto[$paramId]) && is_string($resto[$paramId]) && ctype_digit($resto[$paramId]) && in_array($paginaScript, ['filme', 'perfil', 'lista', 'comunidade', 'pessoa', 'postFeed', 'editarLista', 'gerenciarComunidade', 'post', 'comunidadeEdit', 'publicarComunidade']) ? $resto[$paramId] : null;
    if ($idUrl !== null) unset($resto[$paramId]);
    $urlLimpa = $baseHref . ($paginaScript === 'index' ? '' : $paginaScript . ($idUrl !== null ? "/$idUrl" : '')) . ($resto ? '?' . http_build_query($resto) : '');
    $jaLimpa = $paginaScript === '404' || !preg_match('/\.php|[?&](id|idPost|idComunidade)=/', $_SERVER['REQUEST_URI']);
    ?>
    <base href="<?= e($baseHref) ?>">
    <meta name="pagina-php" content="<?= e($paginaScript === '404' ? 'index.php' : basename($_SERVER["SCRIPT_NAME"]) . (empty($_SERVER["QUERY_STRING"]) ? '' : '?' . $_SERVER["QUERY_STRING"])) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#13141b">
    <?php
    // nome da página na aba do navegador; páginas de um item (filme, lista...) definem $tituloPagina antes do include
    $tituloPagina ??= ['app' => 'Instalar o app', 'busca' => 'Buscar', 'cadastro' => 'Criar conta', 'cadastroComunidades' => 'Criar comunidade',
        'comentariosRetidos' => 'Comentários retidos', 'comunidadeEdit' => 'Editar comunidade', 'comunidades' => 'Comunidades', 'criarLista' => 'Criar lista',
        'denuncias' => 'Denúncias', 'editarLista' => 'Editar lista', 'editarPerfil' => 'Configurações', 'esqueciSenha' => 'Recuperar senha', 'filmes' => 'Filmes',
        'gerenciarComunidade' => 'Gerenciar comunidade', 'listas' => 'Listas', 'login' => 'Entrar', 'login2fa' => 'Verificação em duas etapas', 'verificarEmail' => 'Confirmar e-mail', 'sucessoCadastro' => 'Conta criada', 'mensagens' => 'Mensagens', 'notificacoes' => 'Notificações',
        'post' => 'Publicação', 'postFeed' => 'Post', 'publicarComunidade' => 'Nova publicação', 'redefinirSenha' => 'Nova senha', 'sugestoes' => 'Sugestões e catálogo',
        'termos' => 'Termos e privacidade', 'usuarios' => 'Usuários'][$paginaScript] ?? '';
    ?>
    <title><?= $tituloPagina !== '' ? e($tituloPagina) . ' | ' : '' ?>Cine Brasil</title>
    <link rel="icon" href="assets/img/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <!-- use-credentials: sem o cookie anti-robô do InfinityFree o manifest volta como página HTML -->
    <link rel="manifest" href="manifest.webmanifest" crossorigin="use-credentials">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preload" href="assets/fonts/gabarito-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <script src="assets/js/util.js"></script>
    <script src="assets/js/esqueletos.js?v=<?= @filemtime(__DIR__ . '/../assets/js/esqueletos.js') ?>"></script>
    <script src="assets/js/transicao.js?v=<?= @filemtime(__DIR__ . '/../assets/js/transicao.js') ?>" defer></script>
    <script src="assets/js/vidro.js?v=<?= @filemtime(__DIR__ . '/../assets/js/vidro.js') ?>" defer></script>
    <script src="assets/js/menu.js?v=<?= @filemtime(__DIR__ . '/../assets/js/menu.js') ?>" defer></script>
    <script src="assets/js/mencoes.js?v=<?= @filemtime(__DIR__ . '/../assets/js/mencoes.js') ?>" defer></script>
    <?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$jaLimpa): ?><script>history.replaceState(history.state, '', <?= json_encode($urlLimpa) ?> + location.hash);</script><?php endif; ?>
</head>
<body>
