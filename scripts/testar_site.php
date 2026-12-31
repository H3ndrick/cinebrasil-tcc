<?php
// Teste do site no ar: sobe o servidor do PHP e o usa por HTTP (páginas, login, busca, voto e notificação).
// Uso: php scripts/testar_site.php (precisa do MySQL ligado). Recria o banco cinema_teste; o banco cinema nunca é tocado.
// shortcut: o servidor embutido ignora o .htaccess, então as URLs limpas ficam de fora; testar contra o Apache quando houver imagem Docker
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

const BANCO = 'cinema_teste', SITE = 'http://127.0.0.1:8099', SENHA = 'Teste123';
// valem também para o servidor, que herda o ambiente
putenv('DB_NAME=' . BANCO);
putenv('SMTP_HOST=127.0.0.1'); // porta sem ninguém ouvindo: nenhum e-mail sai de verdade, mesmo com SMTP no env.php
putenv('SMTP_PORT=1');
require __DIR__ . '/../config/config.php';

$raiz = dirname(__DIR__);
$log = "$raiz/storage/php_errors.log";
if (!is_dir("$raiz/storage")) mkdir("$raiz/storage", 0775, true);
$tamanhoLog = is_file($log) ? filesize($log) : 0;

$confere = function($ok, $oque) { if (!$ok) throw new RuntimeException($oque); echo "ok: $oque\n"; };

// requisição ao site; devolve [status, corpo, token do cookie de login]
$pede = function($caminho, $post = null, $token = '') {
    $ch = curl_init(SITE . "/$caminho");
    $novo = '';
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $token ? "token=$token" : '',
        CURLOPT_HEADERFUNCTION => function($ch, $linha) use (&$novo) {
            if (preg_match('/^Set-Cookie: token=([0-9a-f]+)/i', $linha, $m)) $novo = $m[1];
            return strlen($linha);
        }]);
    if ($post !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    $corpo = curl_exec($ch);
    return [curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string)$corpo, $novo];
};

// no Windows um segundo servidor sobe na mesma porta sem erro, e quem responderia é o antigo
if (@fsockopen('127.0.0.1', 8099, $n, $m, 1)) { fwrite(STDERR, "FALHOU: a porta 8099 já está em uso\n"); exit(1); }

$servidor = null;
$falha = null;
try {
    // só as linhas DROP, CREATE e USE do começo citam o nome do banco
    [$inicio, $resto] = explode("CREATE TABLE", file_get_contents(__DIR__ . '/banco.sql'), 2);
    $inicio = preg_replace('/\bcinema\b/', BANCO, $inicio, -1, $trocas);
    if ($trocas !== 3 || preg_match('/^\s*(USE\s|(DROP|CREATE)\s+(SCHEMA|DATABASE)\b)/mi', $resto)) throw new RuntimeException('o banco.sql cita o nome do banco fora do começo: confira antes de rodar');
    $conn = mysqli_connect(config('DB_HOST', 'localhost'), config('DB_USER', 'root'), config('DB_PASS'), '', (int)config('DB_PORT', '3306'));
    mysqli_set_charset($conn, 'utf8mb4');
    mysqli_multi_query($conn, "{$inicio}CREATE TABLE$resto");
    while (mysqli_more_results($conn)) mysqli_next_result($conn);
    $confere(mysqli_fetch_row(mysqli_query($conn, "SELECT DATABASE()"))[0] === BANCO, 'banco.sql importado');

    $senha = password_hash(SENHA, PASSWORD_DEFAULT);
    mysqli_query($conn, "INSERT INTO usuarios (username, email, senha, foto, email_verificado_em) VALUES
        ('ana_teste', 'ana@example.com', '$senha', 'assets/img/profile.png', NOW()), ('bia_teste', 'bia@example.com', '$senha', 'assets/img/profile.png', NOW())");
    $ana = mysqli_insert_id($conn);

    $servidor = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-S', substr(SITE, 7), '-t', $raiz], [1 => ['file', "$raiz/storage/servidor-teste.log", 'w'], 2 => ['redirect', 1]], $canos);
    // display_errors=0: com ele ligado (padrão do XAMPP), página com erro de sintaxe responde 200
    for ($i = 0; $i < 50 && $pede('termos.php')[0] === 0; $i++) usleep(100000);

    foreach (['index.php', 'login.php', 'filmes.php', 'filme.php?id=2', 'listas.php', 'comunidades.php', 'perfil.php?id=' . $ana] as $pagina)
        $confere($pede($pagina)[0] === 200, "$pagina abre sem login");

    $entrar = fn($quem, $senha) => $pede('ws/login/wsLogin.php', ['email' => $quem, 'password' => $senha]);
    $confere(json_decode($entrar('ana@example.com', 'errada')[1], true)['success'] === false, 'senha errada é recusada');
    [, $corpo, $tokenAna] = $entrar('ana@example.com', SENHA);
    $confere(json_decode($corpo, true)['success'] === true && $tokenAna !== '', 'login por e-mail');
    $tokenBia = $entrar('@bia_teste', SENHA)[2];
    $confere($tokenBia !== '', 'login por @usuário');

    $confere(str_contains($pede('busca.php?tipo=usuarios&q=bia_t')[1], 'bia_teste'), 'a busca acha o usuário');
    $confere(!str_contains($pede('busca.php?tipo=usuarios&q=naoexiste')[1], 'bia_teste'), 'a busca não traz quem não corresponde');

    $feed = 'ws/feed/wsFeed.php';
    $confere($pede($feed, ['acao' => 'publicar', 'texto' => 'oi'])[0] === 401, 'publicar sem login é recusado');
    $confere($pede($feed, ['acao' => 'publicar', 'texto' => 'Vi Bacurau ontem'], $tokenAna)[0] === 200, 'Ana publica no feed');
    $post = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT id FROM feed_posts WHERE id_usuario = $ana"))[0];
    $conta = fn($sql) => (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM $sql"))[0];

    $pede($feed, ['acao' => 'votar', 'id' => $post, 'voto' => 1], $tokenBia);
    $confere($conta("feed_votos WHERE id_post = $post AND voto = 1") === 1, 'Bia vota no post');
    $confere($conta("notificacoes WHERE id_usuario = $ana AND tipo = 'upvote' AND lida = 0") === 1, 'Ana recebe a notificação do voto');
    $pede($feed, ['acao' => 'votar', 'id' => $post, 'voto' => 1], $tokenBia);
    $confere($conta("feed_votos WHERE id_post = $post") === 0, 'votar de novo desfaz o voto');

    clearstatcache();
    if (is_file($log) && filesize($log) > $tamanhoLog) throw new RuntimeException('o site registrou erros');
} catch (Throwable $erro) {
    $falha = $erro->getMessage();
} finally {
    if ($servidor) proc_terminate($servidor);
}

if ($falha !== null) {
    fwrite(STDERR, "FALHOU: $falha\n" . (is_file($log) ? file_get_contents($log, offset: $tamanhoLog) : ''));
    exit(1);
}
echo "OK\n";
