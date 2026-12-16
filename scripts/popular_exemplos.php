<?php
// Popula o banco local com exemplos de moderação e chat: denúncias (perfis, comentários e avaliações),
// conteúdo retido e conversas/grupos. Uso: php scripts/popular_exemplos.php — roda uma vez só.
if (PHP_SAPI !== 'cli') exit; // grava no banco: nunca pela web
require __DIR__ . '/../includes/functions.php';
$conn = connect();
$q = fn($sql) => mysqli_query($conn, $sql);
$um = fn($sql) => mysqli_fetch_row($q($sql))[0] ?? null;
$txt = fn($s) => "'" . mysqli_real_escape_string($conn, $s) . "'";

$id = fn($username) => (int)$um("SELECT id FROM usuarios WHERE username = " . $txt($username));
foreach (['Administrador', 'marina.cine', 'joaopipoca', 'ana_curtas', 'rafa.noir', 'lucas_sertao', 'bia.mostra', 'tiago.cineclube',
          'carol.frames', 'pedro.roteiro', 'lu_tropicalia', 'gabi.drama', 'henrique.docs', 'nina.animada', 'davi.western', 'Novo123'] as $n) {
    $u[$n] = $id($n) or exit("Usuário $n não encontrado.\n");
}
mysqli_begin_transaction($conn);

// ---------- posts do feed (só se o feed estiver vazio) ----------
if (!$um("SELECT COUNT(*) FROM feed_posts")) {
    $filme = fn($titulo) => $um("SELECT id FROM filmes WHERE titulo LIKE " . $txt("%$titulo%") . " LIMIT 1") ?: 'NULL';
    $posts = [
        ['marina.cine', 'Revi Central do Brasil hoje e chorei no mesmo lugar de sempre. A Fernanda Montenegro na carta é cinema puro.', 'Central do Brasil', 50],
        ['joaopipoca', 'Alguém mais acha que O Auto da Compadecida melhora a cada vez que passa na TV?', 'Auto da Compadecida', 300],
        ['bia.mostra', 'Maratona de domingo: Bacurau, O Som ao Redor e Aquarius. Kleber Mendonça Filho day 🎬', 'Bacurau', 1500],
        ['tiago.cineclube', 'Sessão do cineclube confirmada para domingo às 19h. Quem vier, traz pipoca!', null, 90],
        ['carol.frames', 'A fotografia de Cidade de Deus continua absurda 20 anos depois. Aquele frame da galinha...', 'Cidade de Deus', 720],
        ['henrique.docs', 'Indicação da semana: documentário brasileiro também é cinema. Comecem por Edifício Master.', null, 2000],
        ['nina.animada', 'O Menino e o Mundo deveria ser obrigatório nas escolas. Que animação.', 'Menino e o Mundo', 200],
        ['davi.western', 'Tropa de Elite ou Tropa de Elite 2? Eu fico com o segundo, sem pensar.', 'Tropa de Elite', 30],
        ['ana_curtas', 'Terminei meu primeiro curta! Ainda sem nome, mas a trilha ficou linda.', null, 2900],
        ['gabi.drama', 'Que Horas Ela Volta? me desmontou. Regina Casé merecia todos os prêmios.', 'Que Horas Ela Volta', 4000],
    ];
    foreach ($posts as [$autor, $texto, $titulo, $minutos]) {
        $q("INSERT INTO feed_posts (id_usuario, texto, id_filme, criado_em) VALUES ({$u[$autor]}, " . $txt($texto) . ", " . ($titulo ? $filme($titulo) : 'NULL') . ", NOW() - INTERVAL $minutos MINUTE)");
        // upvotes de algumas pessoas sorteadas
        $idPost = mysqli_insert_id($conn);
        foreach (array_rand($u, rand(2, 7)) as $quem) if ($quem !== $autor) $q("INSERT IGNORE INTO feed_votos (id_post, id_usuario, voto) VALUES ($idPost, {$u[$quem]}, 1)");
    }
    echo "Feed populado.\n";
}
if ($um("SELECT id FROM conversas WHERE nome = 'Cineclube de domingo'")) { mysqli_commit($conn); exit("Moderação e chat já populados.\n"); }

// ---------- conteúdo novo (comentários, publicação e avaliações problemáticas) ----------
function comentario($conn, $q, $um, $txt, $pai, $autor, $texto, $horas){
    $comunidade = (int)$um("SELECT comunidade_id FROM post WHERE id = " . (int)$pai);
    $q("INSERT INTO post (elemento_pai_id, comunidade_id, usuario_id, titulo, comentario, data_hora) VALUES (" . ($pai ?: 'NULL') . ", $comunidade, $autor, '', " . $txt($texto) . ", NOW() - INTERVAL $horas HOUR)");
    return mysqli_insert_id($conn);
}
// avaliação num filme que a pessoa ainda não avaliou
function avaliacao($conn, $q, $um, $txt, $autor, $nota, $texto, $horas, $pular = 0){
    $filme = (int)$um("SELECT id FROM filmes WHERE id NOT IN (SELECT id_filme FROM analises WHERE id_usuario = $autor) ORDER BY id LIMIT $pular, 1");
    $q("INSERT INTO analises (id_filme, id_usuario, comentario, nota, criado_em) VALUES ($filme, $autor, " . $txt($texto) . ", $nota, NOW() - INTERVAL $horas HOUR)");
    return $filme;
}
$ofensa = (int)$um("SELECT id FROM post WHERE comentario = 'quem discorda é burro kkkk' LIMIT 1")
    ?: comentario($conn, $q, $um, $txt, 99, $u['pedro.roteiro'], 'quem discorda é burro kkkk', 30);
$spamComentario = comentario($conn, $q, $um, $txt, 41, $u['lu_tropicalia'], 'Sigam meu perfil e confiram meu canal de cortes de filmes, link na bio!!! 🔥🔥', 20);
$spoilerComentario = comentario($conn, $q, $um, $txt, 62, $u['rafa.noir'], 'No final o personagem principal morre, é por isso que o filme é tão bom.', 9);
$comunidadeSpam = (int)$um("SELECT comunidade_id FROM post WHERE id = 7");
$q("INSERT INTO post (elemento_pai_id, comunidade_id, usuario_id, titulo, comentario, data_hora) VALUES (NULL, $comunidadeSpam, {$u['pedro.roteiro']}, 'LINK PRA ASSISTIR TUDO DE GRAÇA', '<p>Baixem todos os lançamentos nacionais no meu site, sem anúncio e sem cadastro.</p>', NOW() - INTERVAL 5 HOUR)");
$spamPost = mysqli_insert_id($conn);

$odio = avaliacao($conn, $q, $um, $txt, $u['pedro.roteiro'], 0.5, 'Filme lacrador, quem gosta disso não entende nada de cinema.', 26);
$spoiler = avaliacao($conn, $q, $um, $txt, $u['rafa.noir'], 4.0, 'SPOILER: o pai morre no final e ela descobre que tudo era mentira. Mesmo assim, que filme.', 14);
$spamAvaliacao = avaliacao($conn, $q, $um, $txt, $u['lu_tropicalia'], 5.0, 'Melhor filme!! Ingresso com desconto no meu link 👉 cinepromo.exemplo', 3);

// ---------- denúncias abertas ----------
function denuncia($q, $txt, $tipo, $de, $contra, $post, $filme, $motivo, $detalhes, $horas){
    $q("INSERT INTO denuncias (tipo, id_denunciante, id_denunciado, id_post, id_filme, motivo, detalhes, criada_em) VALUES ('$tipo', $de, $contra, " . ($post ?: 'NULL') . ", " . ($filme ?: 'NULL') . ", '$motivo', " . $txt($detalhes) . ", NOW() - INTERVAL $horas HOUR)");
}
denuncia($q, $txt, 'usuario', $u['lucas_sertao'], $u['pedro.roteiro'], 0, 0, 'assedio', 'Me xingou em vários comentários depois que discordei dele.', 28);
denuncia($q, $txt, 'usuario', $u['carol.frames'], $u['pedro.roteiro'], 0, 0, 'assedio', 'Responde todo mundo com ofensa.', 22);
denuncia($q, $txt, 'usuario', $u['bia.mostra'], $u['pedro.roteiro'], 0, 0, 'ofensivo', '', 6);
denuncia($q, $txt, 'usuario', $u['nina.animada'], $u['lu_tropicalia'], 0, 0, 'spam', 'Manda link de canal em toda publicação.', 19);
denuncia($q, $txt, 'usuario', $u['tiago.cineclube'], $u['rafa.noir'], 0, 0, 'falso', 'Está se passando por um crítico conhecido.', 40);

denuncia($q, $txt, 'post', $u['lucas_sertao'], $u['pedro.roteiro'], $ofensa, 0, 'assedio', '', 27);
denuncia($q, $txt, 'post', $u['carol.frames'], $u['pedro.roteiro'], $ofensa, 0, 'ofensivo', 'Xingou quem discordou.', 21);
denuncia($q, $txt, 'post', $u['nina.animada'], $u['lu_tropicalia'], $spamComentario, 0, 'spam', '', 18);
denuncia($q, $txt, 'post', $u['marina.cine'], $u['lu_tropicalia'], $spamComentario, 0, 'spam', '', 12);
denuncia($q, $txt, 'post', $u['pedro.roteiro'], $u['rafa.noir'], $spoilerComentario, 0, 'spoiler', 'Contou o final sem aviso.', 8);
denuncia($q, $txt, 'post', $u['marina.cine'], $u['pedro.roteiro'], $spamPost, 0, 'spam', 'Divulgando site pirata.', 4);
denuncia($q, $txt, 'post', $u['joaopipoca'], $u['pedro.roteiro'], $spamPost, 0, 'spam', '', 3);
denuncia($q, $txt, 'post', $u['ana_curtas'], $u['pedro.roteiro'], $spamPost, 0, 'outro', 'Pirataria.', 2);

denuncia($q, $txt, 'analise', $u['bia.mostra'], $u['pedro.roteiro'], 0, $odio, 'odio', '', 25);
denuncia($q, $txt, 'analise', $u['tiago.cineclube'], $u['pedro.roteiro'], 0, $odio, 'ofensivo', 'Não fala nada do filme, só ataca quem gostou.', 24);
denuncia($q, $txt, 'analise', $u['gabi.drama'], $u['rafa.noir'], 0, $spoiler, 'spoiler', 'Estragou o final logo na primeira linha.', 13);
denuncia($q, $txt, 'analise', $u['henrique.docs'], $u['lu_tropicalia'], 0, $spamAvaliacao, 'spam', '', 2);

// ---------- histórico (já resolvidas) ----------
$q("INSERT INTO denuncias (tipo, id_denunciante, id_denunciado, motivo, detalhes, criada_em, status, acao, resolvida_por, resolvida_em) VALUES
    ('usuario', {$u['rafa.noir']}, {$u['joaopipoca']}, 'spoiler', '', NOW() - INTERVAL 4 DAY, 'resolvida', 'descartar', {$u['Administrador']}, NOW() - INTERVAL 3 DAY),
    ('usuario', {$u['lu_tropicalia']}, {$u['gabi.drama']}, 'ofensivo', 'Achei a resposta grossa.', NOW() - INTERVAL 3 DAY, 'resolvida', 'descartar', {$u['Administrador']}, NOW() - INTERVAL 2 DAY),
    ('post', {$u['ana_curtas']}, {$u['pedro.roteiro']}, 'odio', '', NOW() - INTERVAL 2 DAY, 'resolvida', 'excluir', {$u['Administrador']}, NOW() - INTERVAL 1 DAY)");

// ---------- conteúdo retido (escondido até um admin decidir) ----------
$q("INSERT INTO postsretidos (idPost) VALUES (" . comentario($conn, $q, $um, $txt, 100, $u['rafa.noir'], 'Esse filme é lixo e quem indicou também.', 11) . "),
    (" . comentario($conn, $q, $um, $txt, 102, $u['lu_tropicalia'], 'Promo de streaming pirata no meu perfil, corre!!', 7) . ")");
$q("INSERT INTO avaliacoesretidas (idFilme, idUsuario) VALUES
    (" . avaliacao($conn, $q, $um, $txt, $u['pedro.roteiro'], 1.0, 'Diretor incompetente, deveria ser proibido de filmar.', 10, 1) . ", {$u['pedro.roteiro']}),
    (" . avaliacao($conn, $q, $um, $txt, $u['rafa.noir'], 0.5, 'O final: todo mundo morre no incêndio. Pronto, economizei duas horas de vocês.', 6, 1) . ", {$u['rafa.noir']})");

// ---------- chat ----------
function conversa($conn, $q, $txt, $grupo, $nome, $criador, $membros, $mensagens){
    $q("INSERT INTO conversas (grupo, nome, criador_id) VALUES ($grupo, " . ($nome ? $txt($nome) : 'NULL') . ", $criador)");
    $c = mysqli_insert_id($conn);
    foreach ($membros as $m => $status) $q("INSERT INTO conversa_membros (id_conversa, id_usuario, status) VALUES ($c, $m, '$status')");
    $ultima = 0;
    foreach ($mensagens as [$autor, $texto, $minutos]) {
        $q("INSERT INTO mensagens (id_conversa, id_usuario, texto, criada_em) VALUES ($c, $autor, " . $txt($texto) . ", NOW() - INTERVAL $minutos MINUTE)");
        $ultima = mysqli_insert_id($conn);
    }
    // quem mandou a última já leu tudo; os outros ficam com mensagens novas
    $q("UPDATE conversa_membros SET lida_ate = $ultima WHERE id_conversa = $c AND id_usuario = " . (end($mensagens)[0] ?? 0));
    $q("UPDATE conversas SET atualizada_em = NOW() - INTERVAL " . (end($mensagens)[2] ?? 0) . " MINUTE WHERE id = $c");
}
$adm = $u['Administrador']; $novo = $u['Novo123'];
conversa($conn, $q, $txt, 0, null, $u['marina.cine'], [$u['marina.cine'] => 'aceito', $adm => 'aceito'], [
    [$u['marina.cine'], 'Oi! Vi que você modera o site. Dá para criar uma comunidade só de curtas?', 300],
    [$adm, 'Oi, Marina! Dá sim, qualquer pessoa pode criar em Comunidades.', 290],
    [$u['marina.cine'], 'Perfeito, vou montar hoje então.', 285],
    [$u['marina.cine'], 'Criei! Se puder dar uma olhada depois 🙂', 40],
]);
conversa($conn, $q, $txt, 0, null, $u['bia.mostra'], [$u['bia.mostra'] => 'aceito', $novo => 'aceito'], [
    [$u['bia.mostra'], 'Você já viu Aquarius? Lembrei de você na hora.', 180],
    [$novo, 'Ainda não! Está na minha watchlist faz tempo.', 170],
    [$u['bia.mostra'], 'Assiste esse fim de semana e me conta o que achou da Sonia Braga.', 165],
]);
conversa($conn, $q, $txt, 0, null, $u['joaopipoca'], [$u['joaopipoca'] => 'aceito', $novo => 'pendente'], [
    [$u['joaopipoca'], 'Oi! Curti suas listas, posso te mandar umas indicações de comédia?', 95],
]);
conversa($conn, $q, $txt, 0, null, $u['pedro.roteiro'], [$u['pedro.roteiro'] => 'aceito', $adm => 'pendente'], [
    [$u['pedro.roteiro'], 'Por que denunciaram meu comentário? Não fiz nada de errado.', 50],
]);
conversa($conn, $q, $txt, 1, 'Cineclube de domingo', $u['tiago.cineclube'],
    [$u['tiago.cineclube'] => 'aceito', $adm => 'aceito', $u['marina.cine'] => 'aceito', $u['ana_curtas'] => 'aceito', $u['carol.frames'] => 'aceito', $novo => 'pendente'], [
    [$u['tiago.cineclube'], 'Pessoal, qual vai ser o filme de domingo?', 600],
    [$u['ana_curtas'], 'Voto em O Som ao Redor!', 590],
    [$u['carol.frames'], 'Bacurau de novo 😅', 585],
    [$u['marina.cine'], 'Som ao Redor + debate depois, fechou?', 400],
    [$u['tiago.cineclube'], 'Fechado: domingo, 19h, O Som ao Redor.', 30],
]);
conversa($conn, $q, $txt, 1, 'Terror nacional', $u['nina.animada'],
    [$u['nina.animada'] => 'aceito', $u['rafa.noir'] => 'aceito', $u['lu_tropicalia'] => 'aceito', $adm => 'pendente'], [
    [$u['nina.animada'], 'Criei o grupo para a maratona de terror 👻', 1440],
    [$u['rafa.noir'], 'As Boas Maneiras abre a maratona!', 1430],
    [$u['lu_tropicalia'], 'E fecha com Morto Não Fala.', 1400],
]);

mysqli_commit($conn);
echo "Pronto: denúncias, retidos e conversas de exemplo criados.\n";
