<?php 
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/push.php';

    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../storage/php_errors.log');

    if(!headers_sent()){
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
    }

    // corpo acima do post_max_size: o PHP descarta tudo, e o endpoint reclamaria de um campo vazio
    if((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > iniBytes('post_max_size')){
        if(ob_get_length()) ob_clean(); // aviso do próprio PHP, onde os erros aparecem na tela, quebraria o JSON
        responderJson(['sucess' => false, 'success' => false, 'mensagem' => 'O arquivo é grande demais para enviar. Escolha um menor.']);
    }

    // limite do php.ini em bytes ("128M" -> 134217728); sem limite devolve PHP_INT_MAX
    function iniBytes($chave){
        $valor = (string)ini_get($chave);
        $bytes = (int)$valor * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($valor, -1))] ?? 1);
        return $bytes > 0 ? $bytes : PHP_INT_MAX;
    }

    function connect(){
        $conn = mysqli_connect(config('DB_HOST', 'localhost'), config('DB_USER', 'root'), config('DB_PASS'), config('DB_NAME', 'cinema'), (int)config('DB_PORT', '3306'));
        mysqli_set_charset($conn, "utf8mb4");
        return $conn;
    }

    function disconnect($conn){
        if(isset($conn)){
            mysqli_close($conn);
            return true;
        }else{
            return false;
        }
    }

    // shortcut: chave antiga como padrão para clones sem env.php; gere uma nova no TMDb e deixe só no env.php
    define('TMDB_API_KEY', config('TMDB_API_KEY', '8d5b72f8965d9a6a26a450ab2afcee77'));

    // GET na API do TMDb; retorna o JSON decodificado ou null
    function tmdbGet($caminho, $params = []){
        $params = $params + ['api_key' => TMDB_API_KEY, 'language' => 'pt-BR']; // quem chama pode trocar o idioma
        static $ch; // mesma conexão para todas as consultas da página (a hospedagem bloqueia curl_multi_*, então elas vão em série)
        static $falhas = 0; // duas falhas de rede seguidas: as outras consultas da página não esperam de novo
        if($falhas >= 2) return null;
        $ch ??= curl_init();
        curl_setopt_array($ch, [CURLOPT_URL => "https://api.themoviedb.org/3/$caminho?" . http_build_query($params), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 10]);
        $resposta = curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $falhou = $resposta === false || $codigo === 429 || $codigo >= 500; // limite ou erro do TMDb também vem em JSON: não é resposta
        $falhas = $falhou ? $falhas + 1 : 0;
        return $falhou ? null : json_decode($resposta, true);
    }

    // Filme brasileiro: produzido no Brasil E falado em português. Coprodução gringa com participação brasileira não vale.
    function filmeBrasileiro($f){
        return $f && ($f['original_language'] ?? '') === 'pt' && in_array('BR', array_column($f['production_countries'] ?? [], 'iso_3166_1'));
    }

    // filmeBrasileiro() pelo id do TMDb (a busca não traz o país); null se o TMDb não respondeu.
    // Só o "sim" fica em disco: o "não" pode ser um cadastro ainda incompleto lá
    function brasileiroNoTmdb($id){
        $arquivo = __DIR__ . '/../storage/tmdb/brasileiros.json';
        $sim = is_file($arquivo) ? (json_decode(file_get_contents($arquivo), true) ?: []) : [];
        if(isset($sim[$id])) return true;
        $f = tmdbGet("movie/$id");
        if($f === null) return null;
        if(!filmeBrasileiro($f)) return false;
        $sim[$id] = 1;
        @mkdir(dirname($arquivo), 0775, true);
        file_put_contents($arquivo, json_encode($sim), LOCK_EX);
        return true;
    }

    // Relevância mínima para entrar no catálogo: ao menos 35 avaliações no TMDb, ou lançamento do último ano com alguma popularidade (ainda sem votos).
    // Filme independente pouco conhecido fica de fora para o banco não crescer à toa. Sem data, pôster ou sinopse também não entra.
    function filmeRelevante($f){
        if(empty($f['release_date']) || empty($f['poster_path']) || trim((string)($f['overview'] ?? '')) === '') return false;
        return (int)($f['vote_count'] ?? 0) >= 35 || ($f['release_date'] >= date('Y-m-d', strtotime('-1 year')) && (float)($f['popularity'] ?? 0) >= 0.3);
    }

    // Id do filme no TMDb: a coluna id_tmdb; sem ela (cadastro antigo), o próprio id, exceto nos do script inicial (1..FILME_SEED_MAX), que só têm o que os detalhes em cache acharam por título
    const FILME_SEED_MAX = 22;
    function idTmdbFilme($m){
        if(!empty($m["id_tmdb"])) return (int)$m["id_tmdb"];
        if($m["id"] > FILME_SEED_MAX) return $m["id"] < FILME_MANUAL ? (int)$m["id"] : null;
        $arquivo = __DIR__ . "/../storage/tmdb/" . (int)$m["id"] . "-v5.json";
        return is_file($arquivo) ? (json_decode(file_get_contents($arquivo), true)["tmdb"] ?? null) : null;
    }

    // Filmes do CineBrasil em que a pessoa está vinculada, com o(s) papel(is). Só vale o vínculo do próprio site:
    // o que o admin escolheu em filmes.direcao/elenco (JSON) manda; sem escolha, valem os créditos do TMDb. Fora do banco, não aparece.
    function filmesDaPessoaNoSite($conn, $idPessoa){
        $pessoa = detalhesPessoa((int)$idPessoa);
        $creditos = [];
        foreach($pessoa['filmes'] ?? [] as $f) $creditos[$f['id']] = $f;
        $citacao = '"id":' . (int)$idPessoa . ',';
        $ids = array_keys($creditos);
        $sql = "SELECT id, id_tmdb, titulo, dataDeLancamento, capa, direcao, elenco FROM filmes WHERE direcao LIKE ? OR elenco LIKE ? OR id <= " . FILME_SEED_MAX;
        $tipos = "ss"; $args = ["%$citacao%", "%$citacao%"];
        if($ids){ $sql .= " OR COALESCE(id_tmdb, IF(id > " . FILME_SEED_MAX . ", id, 0)) IN (" . implode(',', array_fill(0, count($ids), '?')) . ")"; $tipos .= str_repeat('i', count($ids)); $args = array_merge($args, $ids); }
        $achados = [];
        foreach(chatSql($conn, $sql, $tipos, ...$args) as $m){
            $tmdb = idTmdbFilme($m);
            $papeis = [];
            foreach(['Direção' => 'direcao', 'Atuação' => 'elenco'] as $papel => $coluna){
                $vinculado = !empty($m[$coluna]) ? str_contains($m[$coluna], $citacao) : in_array($papel, $creditos[$tmdb]['papeis'] ?? [], true);
                if($vinculado) $papeis[] = $papel;
            }
            if($papeis) $achados[] = ['id' => (int)$m['id'], 'titulo' => $m['titulo'], 'data' => $m['dataDeLancamento'], 'capa' => $m['capa'],
                'popularidade' => (int)($creditos[$tmdb]['popularidade'] ?? 0), 'papeis' => $papeis];
        }
        return $achados;
    }

    // Backdrop em alta resolução do TMDb (sm = 1280px, lg = original), com cache em disco.
    // Sem resultado: usa a foto cadastrada. shortcut: cache nunca expira; apague storage/backdrops.json para renovar.
    // filmes cadastrados à mão pelos admins (fora do TMDb) usam ids a partir daqui, longe dos ids do TMDb
    const FILME_MANUAL = 900000000;

    function backdropFilme($filme){
        if ((int)$filme['id'] >= FILME_MANUAL) return ['sm' => $filme['foto'], 'lg' => $filme['foto']];
        $arquivo = __DIR__ . '/../storage/backdrops.json';
        $cache = is_file($arquivo) ? (json_decode(file_get_contents($arquivo), true) ?: []) : [];
        $chave = (string)$filme['id'];

        if(!array_key_exists($chave, $cache)){
            $busca = tmdbGet('search/movie', ['query' => $filme['titulo'], 'year' => substr($filme['dataDeLancamento'] ?? '', 0, 4)]);
            $caminho = null;
            foreach($busca['results'] ?? [] as $resultado){
                if(!empty($resultado['backdrop_path'])){ $caminho = $resultado['backdrop_path']; break; }
            }
            if($busca !== null){ // falha de rede não entra no cache
                $cache[$chave] = $caminho;
                @mkdir(dirname($arquivo), 0775, true);
                file_put_contents($arquivo, json_encode($cache), LOCK_EX);
            }
        }

        $caminho = $cache[$chave] ?? null;
        return $caminho
            ? ['sm' => "https://image.tmdb.org/t/p/w1280$caminho", 'lg' => "https://image.tmdb.org/t/p/original$caminho"]
            : ['sm' => $filme['foto'], 'lg' => $filme['foto']];
    }

    // gêneros de filme do TMDb (ids fixos da API), em pt-BR
    const GENEROS = [28 => 'Ação', 12 => 'Aventura', 16 => 'Animação', 35 => 'Comédia', 80 => 'Crime', 99 => 'Documentário', 18 => 'Drama',
        10751 => 'Família', 14 => 'Fantasia', 36 => 'História', 27 => 'Terror', 10402 => 'Música', 9648 => 'Mistério', 10749 => 'Romance',
        878 => 'Ficção científica', 53 => 'Suspense', 10752 => 'Guerra', 37 => 'Faroeste', 10770 => 'Filme para TV'];

    function getGostos($conn, $idUsuario){
        $stmt = mysqli_prepare($conn, "SELECT id_genero FROM usuario_generos WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        return array_map('intval', array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt)), 0));
    }

    function setGostos($conn, $idUsuario, $generos){
        $generos = array_intersect(array_map('intval', (array)$generos), array_keys(GENEROS));
        $stmt = mysqli_prepare($conn, "DELETE FROM usuario_generos WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $stmt = mysqli_prepare($conn, "INSERT INTO usuario_generos (id_usuario, id_genero) VALUES (?, ?)");
        foreach ($generos as $g) { mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $g); mysqli_stmt_execute($stmt); }
    }

    // chips de gênero para escolher os gostos (cadastro e editar perfil)
    function seletorGostosHtml($marcados = []){
        $html = '<div class="gostos">';
        foreach (GENEROS as $id => $nome) {
            $html .= '<label class="gosto"><input type="checkbox" name="generos[]" value="' . $id . '"' . (in_array($id, $marcados) ? ' checked' : '') . '><span>' . e($nome) . '</span></label>';
        }
        return $html . '</div>';
    }

    // Gosto do usuário por gênero: cada gênero marcado no perfil vale +2, e cada filme avaliado soma (nota - 3)
    // em cada gênero dele: 5 estrelas = +2, 3 = neutro, 1 = -2. Cada filme favoritado soma +2 nos gêneros dele e cada filme do site ligado
    // a um artista favoritado soma +1 (favorito não conta como visto). Saldo positivo = recomendar, -1 ou menos = evitar.
    function perfilGosto($conn, $idUsuario, $comFavoritos = true){ // false: perfil público sem permissão para ver os favoritos
        $pontos = array_fill_keys(getGostos($conn, $idUsuario), 2.0);
        $vistos = [];
        // limites: cada filme sem cache vira uma ida ao TMDb
        if($comFavoritos) foreach(chatSql($conn, "SELECT f.* FROM favoritos_filmes x JOIN filmes f ON f.id = x.id_filme WHERE x.id_usuario = ? ORDER BY x.criado_em DESC LIMIT 20", "i", $idUsuario) as $f){
            foreach(detalhesFilme($f)['generos'] ?? [] as $g) $pontos[$g] = ($pontos[$g] ?? 0) + 2;
        }
        if($comFavoritos) foreach(chatSql($conn, "SELECT id_pessoa FROM favoritos_pessoas WHERE id_usuario = ? ORDER BY criado_em DESC LIMIT 5", "i", $idUsuario) as $p){
            foreach(array_slice(filmesDaPessoaNoSite($conn, $p["id_pessoa"]), 0, 5) as $m){
                $f = getFilmeById($conn, $m["id"]);
                if($f) foreach(detalhesFilme($f)['generos'] ?? [] as $g) $pontos[$g] = ($pontos[$g] ?? 0) + 1;
            }
        }
        $stmt = mysqli_prepare($conn, "SELECT f.*, a.nota, EXISTS(SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario) AS retida
            FROM analises a JOIN filmes f ON f.id = a.id_filme WHERE a.id_usuario = ? ORDER BY a.criado_em DESC LIMIT 40");
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC) as $f) {
            $d = detalhesFilme($f);
            $vistos[] = $d['tmdb'] ?? (int)$f['id'];
            if ($f['retida']) continue; // não pesa no gosto (o perfil é público)
            foreach ($d['generos'] ?? [] as $g) $pontos[$g] = ($pontos[$g] ?? 0) + ($f['nota'] - 3);
        }
        arsort($pontos);
        return [
            'gosta' => array_slice(array_keys(array_filter($pontos, fn($p) => $p > 0)), 0, 3),
            'evita' => array_keys(array_filter($pontos, fn($p) => $p <= -1)),
            'vistos' => $vistos,
        ];
    }

    // Favoritos (coração) em filmes do banco e em artistas do TMDb ligados a filme do site; tipo = 'filme' ou 'pessoa'
    const MAX_FAVORITOS = 200;

    // coração do filme/artista; visitante vê o botão e o visitante.js leva ao login
    // $classe: 'acao-filme' (bloco da coluna do filme) ou 'btn-favorito' (pílula da página do artista)
    function botaoFavoritoHtml($tipo, $id, $ativo, $classe = 'btn-favorito'){
        return '<button type="button" class="' . $classe . ' favorito' . ($ativo ? ' ativo' : '') . '" data-favoritar="' . $tipo . '" data-id="' . (int)$id . '" aria-pressed="' . ($ativo ? 'true' : 'false') . '"><i class="bi bi-heart' . ($ativo ? '-fill' : '') . '"></i><span>' . ($ativo ? 'Favoritado' : 'Favoritar') . '</span></button>';
    }

    function favoritosDoUsuario($conn, $idUsuario){
        return [
            'filmes' => chatSql($conn, "SELECT f.id, f.titulo, f.capa FROM favoritos_filmes x JOIN filmes f ON f.id = x.id_filme WHERE x.id_usuario = ? ORDER BY x.criado_em DESC", "i", $idUsuario),
            'pessoas' => chatSql($conn, "SELECT id_pessoa AS id, nome, foto FROM favoritos_pessoas WHERE id_usuario = ? ORDER BY criado_em DESC", "i", $idUsuario),
        ];
    }

    function ehFavorito($conn, $idUsuario, $tipo, $id){
        [$tabela, $coluna] = $tipo === 'filme' ? ['favoritos_filmes', 'id_filme'] : ['favoritos_pessoas', 'id_pessoa'];
        return $idUsuario && chatSql($conn, "SELECT 1 FROM $tabela WHERE id_usuario = ? AND $coluna = ?", "ii", $idUsuario, $id);
    }

    // liga/desliga o coração e devolve o novo estado; null se já tem MAX_FAVORITOS. $pessoa = ['nome', 'foto'] vindo do TMDb, nunca do cliente
    function alternarFavorito($conn, $idUsuario, $tipo, $id, $pessoa = null){
        [$tabela, $coluna] = $tipo === 'filme' ? ['favoritos_filmes', 'id_filme'] : ['favoritos_pessoas', 'id_pessoa'];
        if(ehFavorito($conn, $idUsuario, $tipo, $id)){
            chatSql($conn, "DELETE FROM $tabela WHERE id_usuario = ? AND $coluna = ?", "ii", $idUsuario, $id);
            return false;
        }
        $total = chatSql($conn, "SELECT (SELECT COUNT(*) FROM favoritos_filmes WHERE id_usuario = ?) + (SELECT COUNT(*) FROM favoritos_pessoas WHERE id_usuario = ?) AS n", "ii", $idUsuario, $idUsuario)[0]["n"];
        if($total >= MAX_FAVORITOS) return null;
        $tipo === 'filme'
            ? chatSql($conn, "INSERT IGNORE INTO favoritos_filmes (id_usuario, id_filme) VALUES (?, ?)", "ii", $idUsuario, $id)
            : chatSql($conn, "INSERT IGNORE INTO favoritos_pessoas (id_usuario, id_pessoa, nome, foto) VALUES (?, ?, ?, ?)", "iiss", $idUsuario, $id, $pessoa["nome"], $pessoa["foto"]);
        return true;
    }

    function favoritosPublicos($conn, $idUsuario){
        return (bool)(chatSql($conn, "SELECT favoritos_publicos FROM usuarios WHERE id = ?", "i", $idUsuario)[0]["favoritos_publicos"] ?? 0);
    }

    // o dono sempre vê; os outros só com o perfil aberto para eles E o interruptor "mostrar favoritos" ligado
    function podeVerFavoritos($conn, $eu, $idUsuario){
        return (int)$eu === (int)$idUsuario || (podeVerPerfil($conn, $eu, $idUsuario) && favoritosPublicos($conn, $idUsuario));
    }

    // Notícias dos favoritos (RSS do Google Notícias, sem chave): até 6 favoritos mais recentes, 3 notícias de cada, 8 no total.
    // Cache em disco de 1 h por busca (5 min se veio vazio). Cada visita renova no máximo 2 buscas, em até 2 s; o resto usa o que já está em disco.
    function noticiasDosFavoritos($conn, $idUsuario){
        $termos = array_column(chatSql($conn, "(SELECT CONCAT('\"', f.titulo, '\" filme') AS termo, x.criado_em FROM favoritos_filmes x JOIN filmes f ON f.id = x.id_filme WHERE x.id_usuario = ?)
            UNION ALL (SELECT CONCAT('\"', nome, '\"'), criado_em FROM favoritos_pessoas WHERE id_usuario = ?) ORDER BY criado_em DESC LIMIT 6", "ii", $idUsuario, $idUsuario), 'termo');
        $pasta = __DIR__ . '/../storage/noticias';
        $vencidos = $itens = [];
        foreach($termos as $termo){
            $arquivo = "$pasta/" . md5($termo) . '.json';
            $itens[$termo] = is_file($arquivo) ? (json_decode(file_get_contents($arquivo), true) ?: []) : [];
            $idade = is_file($arquivo) ? time() - filemtime($arquivo) : PHP_INT_MAX;
            if($idade > ($itens[$termo] ? 3600 : 300)) $vencidos[$termo] = $idade;
        }
        arsort($vencidos); // os nunca buscados e os mais antigos primeiro: todo favorito tem a sua vez

        libxml_use_internal_errors(true);
        $ch = curl_init();
        $fim = microtime(true) + 2;
        foreach(array_slice(array_keys($vencidos), 0, 2) as $termo){
            $resta = (int)(($fim - microtime(true)) * 1000);
            if($resta < 1000) break;
            curl_setopt_array($ch, [CURLOPT_URL => 'https://news.google.com/rss/search?' . http_build_query(['q' => $termo, 'hl' => 'pt-BR', 'gl' => 'BR', 'ceid' => 'BR:pt-419']),
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => $resta, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'CineBrasil/1.0']);
            $xml = (string)curl_exec($ch);
            $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 && $xml !== '' && stripos($xml, '<!DOCTYPE') === false && stripos($xml, '<!ENTITY') === false; // sem DTD: nada de XXE
            $rss = $ok ? simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA) : false;
            if($rss !== false){ // falhou: regrava o que havia e só tenta de novo depois do prazo
                $itens[$termo] = [];
                foreach($rss->channel->item ?? [] as $i){
                    $link = (string)$i->link;
                    $fonte = trim((string)$i->source);
                    $titulo = trim(preg_replace('/\s+-\s+' . preg_quote($fonte, '/') . '$/u', '', trim((string)$i->title)));
                    if($titulo === '' || !preg_match('#^https?://#i', $link) || !($ts = strtotime((string)$i->pubDate))) continue;
                    $itens[$termo][] = ['titulo' => mb_substr($titulo, 0, 160), 'link' => $link, 'fonte' => mb_substr($fonte, 0, 60), 'data' => date('Y-m-d H:i:s', $ts)];
                    if(count($itens[$termo]) === 3) break;
                }
            }
            @mkdir($pasta, 0775, true);
            file_put_contents("$pasta/" . md5($termo) . '.json', json_encode($itens[$termo]), LOCK_EX);
        }

        $todas = [];
        foreach($itens as $lista) foreach($lista as $n) $todas[$n['link']] = $n;
        usort($todas, fn($a, $b) => strcmp($b['data'], $a['data']));
        return array_slice($todas, 0, 8);
    }

    // Direção, elenco e onde assistir no Brasil, do TMDb, com cache em disco de 7 dias.
    // Filmes cadastrados pelo site têm o id do TMDb; os do script inicial são achados por título e ano.
    // Direção e elenco escolhidos pelo admin (filmes.direcao/elenco, JSON de pessoas do TMDb) valem mais que os do TMDb e são os únicos dos filmes à mão.
    function detalhesFilme($filme){
        $d = detalhesFilmeTmdb($filme);
        foreach(['direcao', 'elenco'] as $campo){
            if(!empty($filme[$campo]) && ($lista = json_decode($filme[$campo], true))){
                $d[$campo] = array_map(fn($p) => ['id' => (int)$p['id'], 'nome' => $p['nome'], 'personagem' => $p['personagem'] ?? '', 'foto' => $p['foto'] ?? null], $lista);
            }
        }
        return $d;
    }

    function detalhesFilmeTmdb($filme){
        if ((int)$filme['id'] >= FILME_MANUAL) return ['direcao' => [], 'elenco' => [], 'onde' => [], 'link' => null, 'generos' => []];
        $arquivo = __DIR__ . "/../storage/tmdb/" . (int)$filme['id'] . "-v5.json"; // v5: duração
        if(is_file($arquivo) && filemtime($arquivo) > time() - 7 * 86400){
            return json_decode(file_get_contents($arquivo), true);
        }

        $extras = ['append_to_response' => 'credits,watch/providers'];
        $idTmdb = idTmdbFilme($filme); // sabendo o id do TMDb não há o que adivinhar pelo título
        $dados = tmdbGet("movie/" . ($idTmdb ?? (int)$filme['id']), $extras);
        if(!$idTmdb && mb_strtolower($dados['title'] ?? '') !== mb_strtolower($filme['titulo'])){
            $busca = tmdbGet('search/movie', ['query' => $filme['titulo'], 'year' => substr($filme['dataDeLancamento'], 0, 4)]);
            $idTmdb = $busca['results'][0]['id'] ?? null;
            $dados = $idTmdb ? tmdbGet("movie/$idTmdb", $extras) : null;
        }
        if(!$dados || empty($dados['id'])){
            return ['direcao' => [], 'elenco' => [], 'onde' => [], 'link' => null, 'generos' => []]; // falha de rede não entra no cache
        }

        $pessoa = fn($p) => [
            'id' => (int)$p['id'],
            'nome' => $p['name'],
            'personagem' => $p['character'] ?? '',
            'foto' => $p['profile_path'] ? "https://image.tmdb.org/t/p/w185{$p['profile_path']}" : null,
        ];
        $br = $dados['watch/providers']['results']['BR'] ?? [];
        $onde = [];
        foreach(['flatrate' => 'Streaming', 'rent' => 'Alugar', 'buy' => 'Comprar'] as $tipo => $rotulo){
            foreach($br[$tipo] ?? [] as $p){
                $onde[$rotulo][] = ['nome' => $p['provider_name'], 'logo' => "https://image.tmdb.org/t/p/w92{$p['logo_path']}"];
            }
        }
        $detalhes = [
            'direcao' => array_map($pessoa, array_values(array_filter($dados['credits']['crew'] ?? [], fn($c) => $c['job'] === 'Director'))),
            'elenco' => array_map($pessoa, array_slice($dados['credits']['cast'] ?? [], 0, 12)),
            'onde' => $onde,
            'link' => $br['link'] ?? null,
            'generos' => array_column($dados['genres'] ?? [], 'id'),
            'tmdb' => $dados['id'],
            'duracao' => (int)($dados['runtime'] ?? 0),
        ];
        @mkdir(dirname($arquivo), 0775, true);
        file_put_contents($arquivo, json_encode($detalhes), LOCK_EX);
        return $detalhes;
    }

    // Pessoa do TMDb com atuação e direção (mais relevantes primeiro), cache em disco de 7 dias; null se não existir ou a API falhar.
    function detalhesPessoa($idPessoa){
        $idPessoa = (int)$idPessoa;
        $arquivo = __DIR__ . "/../storage/tmdb/pessoa-$idPessoa-v9.json";
        if(is_file($arquivo) && filemtime($arquivo) > time() - 7 * 86400){
            return json_decode(file_get_contents($arquivo), true);
        }

        $dados = tmdbGet("person/$idPessoa", ['append_to_response' => 'movie_credits']);
        if(empty($dados['id']) || !empty($dados['adult'])) return null; // falha de rede ou id inexistente não entra no cache

        $filmes = [];
        $adicionar = function($f, $papel) use (&$filmes){
            if(empty($f['poster_path']) || !empty($f['adult'])) return;
            $filmes[$f['id']] ??= [
                'id' => (int)$f['id'], 'titulo' => $f['title'], 'data' => $f['release_date'] ?? '', 'popularidade' => (int)($f['vote_count'] ?? 0),
                'capa' => "https://image.tmdb.org/t/p/w342{$f['poster_path']}", 'papeis' => [],
            ];
            $filmes[$f['id']]['papeis'][$papel] = $papel;
        };
        foreach($dados['movie_credits']['cast'] ?? [] as $f) $adicionar($f, 'Atuação');
        foreach($dados['movie_credits']['crew'] ?? [] as $f) if($f['job'] === 'Director') $adicionar($f, 'Direção');
        usort($filmes, fn($a, $b) => $b['popularidade'] <=> $a['popularidade']); // mais relevantes primeiro; a página reordena por data

        $pessoa = [
            'id' => (int)$dados['id'],
            'nome' => $dados['name'],
            'nascimento' => $dados['birthday'] ?? null,
            'foto' => !empty($dados['profile_path']) ? "https://image.tmdb.org/t/p/w342{$dados['profile_path']}" : null,
            'local' => $dados['place_of_birth'] ?? null,
            'falecimento' => $dados['deathday'] ?? null,
            'departamento' => $dados['known_for_department'] ?? '',
            'biografia' => trim($dados['biography'] ?? '') ?: trim(tmdbGet("person/$idPessoa", ['language' => 'en-US'])['biography'] ?? ''), // sem texto em português, cai no inglês
            'filmes' => array_map(fn($f) => ['papeis' => array_values($f['papeis'])] + $f, $filmes),
        ];
        @mkdir(dirname($arquivo), 0775, true);
        file_put_contents($arquivo, json_encode($pessoa), LOCK_EX);
        return $pessoa;
    }

    // Caminho para url() dentro de variável CSS (--capa, --fundo-sm): o navegador resolve esse url()
    // a partir do style.css, então caminhos do site viram absolutos (/pasta-do-site/uploads/...)
    function urlCss($caminho){
        if ($caminho === null || $caminho === '' || preg_match('#^(https?:)?//|^/#', $caminho)) return e($caminho ?? '');
        $raiz = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $site = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $base = $raiz && str_starts_with($site, $raiz) ? rtrim(substr($site, strlen($raiz)), '/') . '/' : '';
        return e($base . $caminho);
    }

    // Card padrão de filme (pôster com título no hover), usado em todas as grades de filmes
    function cardFilme($filme){
        return '<a class="poster-container" href="filme.php?id=' . (int)$filme['id'] . '">'
            . '<img src="' . e($filme['capa']) . '" alt="" loading="lazy">'
            . '<span class="overlay">' . e($filme['titulo']) . '</span></a>';
    }

    // filtro de ordem do perfil (ordenar.js reordena o que estiver em $alvo); abre em "Recentes"
    function abasOrdemHtml($alvo, $rotulo, $classe = ''){
        return '<div class="analises-abas mb-3 ' . $classe . '" role="tablist" aria-label="Ordenar" data-alvo="' . $alvo . '">
                <button type="button" role="tab" data-ordem="recentes" aria-selected="true">Recentes</button>
                <button type="button" role="tab" data-ordem="relevantes" aria-selected="false">' . $rotulo . '</button>
            </div>';
    }

    // card de lista: o card inteiro leva à lista; capas dos 4 primeiros filmes empilhadas (abrem em leque no hover)
    function cardListaHtml($conn, $lista){
        $filmes = getFilmesInLista($conn, $lista["id"]);
        $criador = getUsuarioById($conn, $lista["idCriadorLista"]);
        $colagem = '';
        for ($i = 0; $i < 4; $i++) {
            $filme = isset($filmes[$i]) ? getFilmeById($conn, $filmes[$i]["id_filme"]) : null;
            $colagem .= $filme
                ? '<img class="lista-poster" style="--i:' . $i . '" src="' . e($filme["capa"]) . '" alt="" loading="lazy">'
                : '<span class="lista-poster vazio" style="--i:' . $i . '"></span>';
        }
        $qnt = count($filmes);
        $salvos = salvamentosLista($conn, $lista["id"]);
        // fundo: a primeira capa bem desfocada vira um degradê leve com as cores da lista
        $capa = $qnt ? (getFilmeById($conn, $filmes[0]["id_filme"])["capa"] ?? '') : '';
        return '
            <a class="lista-card" href="lista.php?id=' . (int)$lista["id"] . '" data-relevancia="' . $salvos . '" data-data="' . sprintf('%010d', $lista["id"]) . '"' . ($capa ? ' style="--capa: url(\'' . urlCss($capa) . '\')"' : '') . '>
                <div class="lista-pilha">' . $colagem . '</div>
                <div class="lista-info">
                    <h2 class="lista-nome">' . (!empty($lista["watchlist_de"]) ? '<i class="bi bi-bookmark-star-fill" title="Watchlist"></i> ' : '') . e($lista["titulo"]) . '</h2>
                    ' . ($lista["descricao"] !== '' ? '<p class="lista-desc">' . e($lista["descricao"]) . '</p>' : '') . '
                    <div class="lista-meta">
                        <span class="lista-meta-autor"><img src="' . e($criador["foto"] ?? '') . '" alt="">' . e($criador["username"] ?? '') . '</span>
                        <span class="lista-stats">
                            ' . (!empty($lista["privada"]) ? '<span title="Privada"><i class="bi bi-lock-fill"></i></span>' : '') . '
                            <span title="' . $qnt . ($qnt === 1 ? ' filme' : ' filmes') . '"><i class="bi bi-film"></i> ' . $qnt . '</span>
                            <span title="' . $salvos . ($salvos === 1 ? ' salvo' : ' salvos') . '"><i class="bi bi-bookmark-fill"></i> ' . $salvos . '</span>
                        </span>
                    </div>
                </div>
            </a>';
    }

    // painel visual do login/cadastro: mosaico inclinado de pôsteres do catálogo + chamada
    function painelAuthHtml($conn, $titulo){
        $filmes = getAllFilmes($conn);
        shuffle($filmes);
        // 5 colunas que deslizam sem parar (sentidos alternados); cada coluna repete os pôsteres para o laço não ter emenda
        $colunas = '';
        foreach (array_chunk(array_slice($filmes, 0, 30), 6) as $i => $grupo) {
            $imgs = implode('', array_map(fn($f) => '<img src="' . e($f["capa"]) . '" alt="">', $grupo));
            $colunas .= '<div class="auth-coluna" style="--dur: ' . (60 + $i * 9) . 's"><div class="auth-trilho">' . $imgs . $imgs . '</div></div>';
        }
        return '
            <aside class="auth-visual" aria-hidden="true">
                <div class="auth-mosaico">' . $colunas . '</div>
                <div class="auth-visual-texto">
                    <img src="assets/img/logo-icone.png" alt="" class="auth-logo">
                    <h2>' . e($titulo) . '</h2>
                </div>
            </aside>';
    }

    // card de usuário (seguidores/seguindo): banner do perfil no fundo, foto, nome, bio e botão seguir
    function cardUsuarioHtml($conn, $u, $idLogado, $acaoHtml = null, $extraHtml = ''){
        $segue = isFollowing($conn, $idLogado, $u["id"]);
        $pedido = !$segue && temPedidoSeguir($conn, $idLogado, $u["id"]);
        $acao = $acaoHtml ?? ($u["id"] == $idLogado
            ? '<span class="usuario-card-voce">Você</span>'
            : ($pedido
                ? '<button type="button" class="btn btn-pilula btn-neutro" data-seguir="' . (int)$u["id"] . '" data-seguindo="p"><i class="bi bi-hourglass-split"></i> Solicitado</button>'
                : '<button type="button" class="btn btn-pilula ' . ($segue ? 'btn-marcado' : 'btn-primary') . '" data-seguir="' . (int)$u["id"] . '" data-seguindo="' . ($segue ? '1' : '0') . '">'
                . ($segue ? '<i class="bi bi-person-check-fill"></i> Seguindo' : '<i class="bi bi-person-plus"></i> Seguir') . '</button>'));
        return '<article class="usuario-card" data-usuario="' . (int)$u["id"] . '" data-href="perfil.php?id=' . (int)$u["id"] . '">'
            . '<div class="usuario-card-banner" style="background-image: url(\'' . e(bannerPerfil($u["banner"] ?? '', $u["id"])) . '\')"></div>'
            . '<a class="usuario-card-perfil" href="perfil.php?id=' . (int)$u["id"] . '"><img src="' . e($u["foto"]) . '" alt="" loading="lazy"><strong>' . e($u["username"]) . seloHtml($u["id"]) . '</strong></a>'
            . ($u["bio"] ? '<p>' . e($u["bio"]) . '</p>' : '')
            . ($extraHtml ? '<div class="usuario-card-acoes">' . $acao . $extraHtml . '</div>' : $acao) . '</article>';
    }

    function cardCriarListaHtml(){
        return '
            <a class="lista-card lista-criar" href="criarLista.php">
                <div class="lista-pilha">
                    <span class="lista-poster lista-criar-icone" style="--i:0"><i class="bi bi-plus-lg"></i></span>
                    <span class="lista-poster vazio" style="--i:1"></span><span class="lista-poster vazio" style="--i:2"></span><span class="lista-poster vazio" style="--i:3"></span>
                </div>
                <div class="lista-info">
                    <h2 class="lista-nome">Criar lista</h2>
                    <p class="lista-desc">Junte seus filmes favoritos e compartilhe.</p>
                </div>
            </a>';
    }

    // Escapa qualquer valor antes de imprimir em HTML
    function e($valor){
        return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
    }

    // HTML vindo do editor (Quill): mantém só tags de formatação e remove atributos perigosos
    function sanitizeHtml($html){
        $permitidas = ['p','br','strong','b','em','i','u','s','ol','ul','li','blockquote','h1','h2','h3','pre','code','a','span'];
        $html = strip_tags((string)$html, '<' . implode('><', $permitidas) . '>');

        return preg_replace_callback('/<(\w+)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/', function($m) use ($permitidas){
            $tag = strtolower($m[1]);
            if(!in_array($tag, $permitidas)) return '';

            $attrs = '';
            if($tag === 'a' && preg_match('/\bhref\s*=\s*"(https?:\/\/[^"]*)"/i', $m[2], $href)){
                $attrs .= ' href="' . e(html_entity_decode($href[1])) . '" target="_blank" rel="noopener noreferrer"';
            }
            if(preg_match('/\bclass\s*=\s*"((?:ql-[\w-]+\s*)+)"/i', $m[2], $classe)){
                $attrs .= ' class="' . $classe[1] . '"';
            }
            return "<$tag$attrs>";
        }, $html);
    }

    // Retorna o id do usuário do cookie (token válido e não expirado) ou null
    function idUsuarioLogado($conn){
        if(empty($_COOKIE["token"])) return null;
        $token = getIdUsuarioByToken($conn, $_COOKIE["token"]);
        return $token ? (int)$token["id_usuario"] : null;
    }

    function responderJson($response, $status = 200){
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }

    // Para os endpoints ws/: encerra com 401 se não houver login válido
    function exigirLogin($conn){
        $id = idUsuarioLogado($conn);
        if(!$id){
            responderJson(['sucess' => false, 'success' => false, 'mensagem' => 'Faça login para continuar.'], 401);
        }
        return $id;
    }

    // para onde ir depois de entrar: só página deste site ("nome.php?..."), nunca outro domínio nem de volta às telas de conta
    function destinoAposLogin($volta){
        return is_string($volta) && preg_match('/^(?!(?:login|login2fa|cadastro|esqueciSenha|redefinirSenha|verificarEmail|sucessoCadastro)\.php)[a-z0-9]+\.php(?:[?#][!-~]*)?\z/i', $volta) ? $volta : 'perfil.php';
    }

    // Redireciona para uma página do site a partir da raiz: o Location relativo quebra em /filme/2, e o <base> só vale para o HTML
    function irPara($destino){
        header("Location: " . rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/") . "/" . $destino);
        exit();
    }

    // Para páginas: redireciona para o login se não houver sessão válida; depois de entrar, volta para cá
    function exigirLoginPagina($conn){
        $id = idUsuarioLogado($conn);
        if(!$id){
            $volta = basename($_SERVER["SCRIPT_NAME"]) . (empty($_SERVER["QUERY_STRING"]) ? '' : "?{$_SERVER["QUERY_STRING"]}");
            irPara("login.php?volta=" . urlencode($volta));
            exit();
        }
        return $id;
    }

    function exigirAdm($conn){
        $id = exigirLogin($conn);
        if(!isAdm($conn, $id)){
            responderJson(['sucess' => false, 'success' => false, 'mensagem' => 'Acesso negado.'], 403);
        }
        return $id;
    }

    const IMAGEM_MAX = 10 * 1024 * 1024;
    const IMAGEM_TIPOS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];

    // getimagesize() do upload, ou null se não for imagem real dentro do limite
    function imagemValida($arquivo){
        if(($arquivo["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $arquivo["size"] > IMAGEM_MAX) return null;
        $info = @getimagesize($arquivo["tmp_name"]);
        return $info && isset(IMAGEM_TIPOS[$info[2]]) ? $info : null;
    }

    // Salva upload apenas se for imagem real, reduzida a $lado px e com nome aleatório. Retorna o caminho relativo ou null
    function salvarImagemUpload($arquivo, $pasta, $lado = 1600){
        if(!($info = imagemValida($arquivo))) return null;
        $nome = "$pasta/" . bin2hex(random_bytes(16));
        $ext = comprimirImagem($arquivo["tmp_name"], $info, __DIR__ . "/../$nome", $lado);
        if($ext === false) return null;
        if($ext) return "$nome.$ext";
        $nome .= '.' . IMAGEM_TIPOS[$info[2]];
        return move_uploaded_file($arquivo["tmp_name"], __DIR__ . "/../$nome") ? $nome : null;
    }

    // Imagens opcionais de um formulário (campo => pasta). Confere todas antes de salvar a primeira; recusada encerra com o motivo. Campo sem arquivo volta null
    function imagensDoFormulario($pastas, $lado = 1600){
        $enviadas = array_filter($pastas, fn($campo) => ($_FILES[$campo]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE, ARRAY_FILTER_USE_KEY);
        foreach($enviadas as $campo => $pasta){
            if(!imagemValida($_FILES[$campo])) responderJson(['sucess' => false, 'mensagem' => 'Imagem não aceita: use JPG, PNG, WEBP ou GIF de até 10 MB.']);
        }
        $salvas = array_fill_keys(array_keys($pastas), null);
        foreach($enviadas as $campo => $pasta){
            $salvas[$campo] = salvarImagemUpload($_FILES[$campo], $pasta, $lado) ?? responderJson(['sucess' => false, 'mensagem' => 'Não foi possível usar esta imagem. Tente outra.']);
        }
        return $salvas;
    }

    // Reduz a imagem e grava em "$destino.<ext>" (JPEG segue JPEG; PNG e WEBP viram WEBP, que guarda a transparência). Devolve a extensão,
    // null quando vale ficar com o original (GIF, animação, sem GD/EXIF, foto que não cabe na memória, resultado maior) ou false se o arquivo está corrompido
    function comprimirImagem($origem, $info, $destino, $lado){
        [$largura, $altura, $tipo] = $info;
        $jpeg = $tipo === IMAGETYPE_JPEG;
        if($tipo === IMAGETYPE_GIF || !function_exists($jpeg ? 'imagejpeg' : 'imagewebp') || ($jpeg && !function_exists('exif_read_data'))) return null;
        // o GD usa 4 bytes por pixel, e até 8 enquanto abre um PNG; as duas cópias reduzidas entram à parte
        if($largura * $altura * ($tipo === IMAGETYPE_PNG ? 9 : 5) + $lado * $lado * 8 > iniBytes('memory_limit') - memory_get_usage()) return null;
        if(!$jpeg){
            // WEBP animado ou cortado é erro fatal dentro do GD (não dá para capturar); PNG animado perderia a animação
            $inicio = file_get_contents($origem, false, null, 0, 65536);
            if($tipo === IMAGETYPE_WEBP && unpack('V', $inicio, 4)[1] + 8 > filesize($origem)) return false;
            if(preg_match('/ANIM|acTL/', $inicio)) return null;
        }
        $img = $jpeg ? @imagecreatefromjpeg($origem) : ($tipo === IMAGETYPE_PNG ? @imagecreatefrompng($origem) : @imagecreatefromwebp($origem));
        if(!$img) return false;
        if(!$jpeg && imageistruecolor($img) && imagecolortransparent($img) >= 0) return null; // PNG com uma cor transparente (tRNS): a cópia a perderia

        $escala = min(1, $lado / max($largura, $altura));
        $nova = imagecreatetruecolor(max(1, (int)round($largura * $escala)), max(1, (int)round($altura * $escala)));
        imagealphablending($nova, false);
        imagesavealpha($nova, true);
        imagecopyresampled($nova, $img, 0, 0, 0, 0, imagesx($nova), imagesy($nova), $largura, $altura);
        unset($img);
        if($jpeg){ // regravar apaga o EXIF: a rotação da câmera precisa ir para os pixels
            $orientacao = (int)(@exif_read_data($origem)['Orientation'] ?? 1);
            if($giro = [3 => 180, 4 => 180, 5 => -90, 6 => -90, 7 => 90, 8 => 90][$orientacao] ?? 0) $nova = imagerotate($nova, $giro, 0);
            if(in_array($orientacao, [2, 4, 5, 7])) imageflip($nova, IMG_FLIP_HORIZONTAL);
        }

        $ext = $jpeg ? 'jpg' : 'webp';
        $ok = $jpeg ? imagejpeg($nova, "$destino.$ext", 82) : imagewebp($nova, "$destino.$ext", 82);
        if($ok && ($tamanho = filesize("$destino.$ext")) && $tamanho < filesize($origem)) return $ext;
        @unlink("$destino.$ext");
        return null;
    }

    function numeroPraMes($mes){
        $meses = ["Janeiro", "Fevereiro", "Março", "Abril", "Maio", "Junho", "Julho", "Agosto", "Setembro", "Outubro", "Novembro", "Dezembro"];
        return $meses[(int)$mes - 1] ?? '';
    }

    function isAdm($conn, $idUsuario){
        if(!$idUsuario) return false;
        $user = getUsuarioById($conn, $idUsuario);
        return $user && $user["role"] === 'admin';
    }

    // ---------- Moderação: suspensão de 3 dias e banimento ----------
    // Os dois só tiram o acesso: avaliações, posts, listas e seguidores continuam no site.
    function bloqueioConta($conta){
        if (!empty($conta["banido_em"])) return 'Esta conta foi banida por violar as regras do CineBrasil e não pode mais ser acessada.';
        if (!empty($conta["suspenso_ate"]) && strtotime($conta["suspenso_ate"]) > time()) {
            return 'Esta conta está suspensa até ' . date('d/m/Y \à\s H:i', strtotime($conta["suspenso_ate"])) . '. Tente entrar de novo depois disso.';
        }
        return null;
    }

    function moderarUsuario($conn, $idUsuario, $acao){
        $sql = [
            'suspender' => "UPDATE usuarios SET suspenso_ate = NOW() + INTERVAL 3 DAY WHERE id = ?",
            'banir'     => "UPDATE usuarios SET banido_em = NOW(), suspenso_ate = NULL WHERE id = ?",
            'reativar'  => "UPDATE usuarios SET banido_em = NULL, suspenso_ate = NULL WHERE id = ?",
        ][$acao] ?? null;
        if (!$sql) return false;

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        $ok = mysqli_stmt_execute($stmt);

        if ($ok && $acao !== 'reativar') { // derruba as sessões abertas na hora
            $stmt = mysqli_prepare($conn, "DELETE FROM usuario_token WHERE id_usuario = ?");
            mysqli_stmt_bind_param($stmt, "i", $idUsuario);
            mysqli_stmt_execute($stmt);
        }
        return $ok;
    }

    // ---------- Bloqueios ----------
    function bloqueou($conn, $idBloqueador, $idBloqueado){
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM bloqueios WHERE id_bloqueador = ? AND id_bloqueado = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idBloqueador, $idBloqueado);
        mysqli_stmt_execute($stmt);
        return (bool)mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    }

    // ids de quem bloqueou este usuário: o conteúdo dessas pessoas some para ele
    function idsQueMeBloquearam($conn, $idUsuario){
        $stmt = mysqli_prepare($conn, "SELECT id_bloqueador FROM bloqueios WHERE id_bloqueado = ?");
        $idUsuario = (int)$idUsuario;
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        return array_map('intval', array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt)), 0));
    }

    // bloquear desfaz o seguir nos dois sentidos
    function bloquearUsuario($conn, $idBloqueador, $idBloqueado){
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO bloqueios (id_bloqueador, id_bloqueado) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ii", $idBloqueador, $idBloqueado);
        $ok = mysqli_stmt_execute($stmt);
        $stmt = mysqli_prepare($conn, "DELETE FROM seguidores WHERE (id_usuario_seguidor = ? AND id_usuario_seguindo = ?) OR (id_usuario_seguidor = ? AND id_usuario_seguindo = ?)");
        mysqli_stmt_bind_param($stmt, "iiii", $idBloqueador, $idBloqueado, $idBloqueado, $idBloqueador);
        mysqli_stmt_execute($stmt);
        return $ok;
    }

    function desbloquearUsuario($conn, $idBloqueador, $idBloqueado){
        $stmt = mysqli_prepare($conn, "DELETE FROM bloqueios WHERE id_bloqueador = ? AND id_bloqueado = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idBloqueador, $idBloqueado);
        return mysqli_stmt_execute($stmt);
    }

    function getBloqueados($conn, $idUsuario){
        $stmt = mysqli_prepare($conn, "SELECT u.id, u.username, u.foto, u.bio, u.banner FROM bloqueios b JOIN usuarios u ON u.id = b.id_bloqueado WHERE b.id_bloqueador = ? ORDER BY b.criado_em DESC");
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    // ---------- Feed ----------
    // ids com bloqueio em qualquer sentido: somem do feed e das sugestões
    function idsBloqueioMutuo($conn, $eu){
        return array_map('intval', array_column(chatSql($conn, "SELECT id_bloqueado AS id FROM bloqueios WHERE id_bloqueador = ? UNION SELECT id_bloqueador FROM bloqueios WHERE id_bloqueado = ?", "ii", $eu, $eu), 'id'));
    }

    const FEED_PAGINA = 25;

    // linha do tempo: posts do feed (meus e de quem sigo), publicações das minhas comunidades
    // e avaliações de quem sigo, do mais novo ao mais antigo; $antes pagina pela data
    function getFeed($conn, $eu, $antes = null, $limite = FEED_PAGINA){
        $sql = "SELECT * FROM (
            SELECT 'feed' AS tipo, p.id, p.id_usuario AS autor, p.texto, p.id_filme, NULL AS comunidade_id, NULL AS titulo, NULL AS nota, p.midia, p.midia_tipo, p.criado_em AS data
              FROM feed_posts p WHERE p.retido_em IS NULL AND (p.id_usuario = ? OR p.id_usuario IN (SELECT id_usuario_seguindo FROM seguidores WHERE id_usuario_seguidor = ?))
            UNION ALL
            SELECT 'comunidade', po.id, po.usuario_id, po.comentario, NULL, po.comunidade_id, po.titulo, NULL, NULL, NULL, po.data_hora
              FROM post po WHERE po.elemento_pai_id IS NULL AND po.comunidade_id IN (SELECT id_comunidade FROM comunidade_usuarios WHERE id_usuario = ?)
              AND po.id NOT IN (SELECT idPost FROM postsretidos) AND " . sqlPerfilVisivel('po.usuario_id', $eu) . "
            UNION ALL
            SELECT 'avaliacao', NULL, a.id_usuario, a.comentario, a.id_filme, NULL, NULL, a.nota, NULL, NULL, a.criado_em
              FROM analises a WHERE a.id_usuario IN (SELECT id_usuario_seguindo FROM seguidores WHERE id_usuario_seguidor = ?)
              AND NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)
        ) x WHERE data < ? AND autor NOT IN (" . implode(',', idsBloqueioMutuo($conn, $eu) ?: [0]) . ") ORDER BY data DESC LIMIT ?";
        $antes = $antes ?: '9999-12-31';
        // bloqueio filtrado no SQL: a página só vem menor que o limite quando o feed acabou
        return chatSql($conn, $sql, "iiiisi", $eu, $eu, $eu, $eu, $antes, $limite);
    }

    // meu nome fica azul nas minhas postagens e comentários (só eu vejo)
    function classeMeu($idAutor, $eu){
        return $eu && (int)$idAutor === (int)$eu ? ' meu' : '';
    }

    function getFeedDoUsuario($conn, $idUsuario){
        // shortcut: sem limite, para "Mais relevantes" valer sobre todas as postagens; com centenas por perfil, ordenar e paginar no servidor
        return chatSql($conn, "SELECT 'feed' AS tipo, id, id_usuario AS autor, texto, id_filme, midia, midia_tipo, criado_em AS data FROM feed_posts WHERE id_usuario = ? AND retido_em IS NULL ORDER BY criado_em DESC", "i", $idUsuario);
    }

    // menções ficam salvas como @[u:5] (usuário), @[f:12] (filme), @[c:3] (comunidade) e @[l:7] (lista)
    // e viram link com o nome atual; o que não existe mais vira texto simples
    function textoComMencoes($conn, $texto){
        return mencoesParaLinks($conn, nl2br(e($texto)));
    }

    // troca os marcadores num HTML já seguro (texto escapado ou sanitizeHtml) pelos links
    function mencoesParaLinks($conn, $html){
        return preg_replace_callback('/@\[(u|f|c|l):(\d+)\]/', function($m) use ($conn) {
            $id = (int)$m[2];
            if ($m[1] === 'f') $id = idFilmeNoSite($conn, $id) ?? $id;
            [$linha, $href, $nome, $icone] = match ($m[1]) {
                'u' => [$x = getUsuarioById($conn, $id), "perfil.php?id=$id", $x["username"] ?? '', ''],
                'f' => [$x = getFilmeById($conn, $id), "filme.php?id=$id", $x["titulo"] ?? '', 'bi-film'],
                'c' => [$x = getComunidadeById($conn, $id), "comunidade.php?id=$id", $x["titulo"] ?? '', 'bi-people'],
                'l' => [$x = getListaById($conn, $id), "lista.php?id=$id", $x["titulo"] ?? '', 'bi-collection'],
            };
            // lista que eu não posso abrir não vaza o título pela menção
            if ($m[1] === 'l' && $linha && !podeVerLista($conn, idUsuarioLogado($conn), $linha)) $linha = null;
            if (!$linha) return '@menção removida';
            return '<a class="mencao" href="' . $href . '">' . ($icone ? '<i class="bi ' . $icone . '"></i> ' : '@') . e($nome) . '</a>';
        }, $html);
    }

    // marcadores de volta para "@Nome", para editar o texto; devolve [texto, menções para o campo escondido]
    function mencoesParaEdicao($conn, $texto){
        $lista = [];
        $texto = preg_replace_callback('/@\[(u|f|c|l):(\d+)\]/', function($m) use ($conn, &$lista) {
            $id = (int)$m[2];
            if ($m[1] === 'f') $id = idFilmeNoSite($conn, $id) ?? $id;
            $mencionada = $m[1] === 'l' ? getListaById($conn, $id) : null;
            // lista que eu não posso abrir: o marcador fica como está, então salvar de novo não apaga a menção
            if ($mencionada && !podeVerLista($conn, idUsuarioLogado($conn), $mencionada)) return $m[0];
            $nome = match ($m[1]) {
                'u' => getUsuarioById($conn, $id)["username"] ?? null,
                'f' => getFilmeById($conn, $id)["titulo"] ?? null,
                'c' => getComunidadeById($conn, $id)["titulo"] ?? null,
                'l' => $mencionada["titulo"] ?? null,
            };
            if ($nome === null) return '';
            $lista[] = ['tipo' => $m[1], 'id' => $id];
            return '@' . $nome;
        }, $texto ?? '');
        return [$texto, $lista];
    }

    // para trechos dentro de links (prévias), onde não cabe outro link
    function mencoesComoTexto($conn, $texto){
        // o que sobrou como marcador é o que eu não posso ver
        return preg_replace('/@\[l:\d+\]/', '@menção removida', mencoesParaEdicao($conn, $texto)[0]);
    }

    // "@username" digitado à mão (sem o autocompletar, ex.: editor das publicações) também vira menção de pessoa
    function mencoesPorNome($conn, $texto){
        return preg_replace_callback('/(?<![\w@])@([\w.]+)/u', function($m) use ($conn) {
            $nome = rtrim($m[1], '.');
            $id = chatSql($conn, "SELECT id FROM usuarios WHERE username = ?", "s", $nome)[0]["id"] ?? null;
            return $id ? "@[u:$id]" . substr($m[1], strlen($nome)) : $m[0];
        }, $texto);
    }

    // autocompletar + nomes digitados; devolve [texto com marcadores, primeiro filme mencionado].
    // Numa comunidade só membros podem ser mencionados: o resto volta a ser texto simples
    function prepararMencoes($conn, $texto, $mencoesJson, $idComunidade = null){
        [$texto, $filme] = aplicarMencoes($conn, $texto, json_decode($mencoesJson ?? '[]', true));
        $texto = mencoesPorNome($conn, $texto);
        return $idComunidade ? [mencoesSoDeMembros($conn, $texto, $idComunidade), null] : [$texto, $filme];
    }

    function mencoesSoDeMembros($conn, $texto, $idComunidade){
        return preg_replace_callback('/@\[(u|f|c|l):(\d+)\]/', function($m) use ($conn, $idComunidade) {
            if ($m[1] === 'u' && isMembro($conn, $idComunidade, (int)$m[2])) return $m[0];
            return mencoesComoTexto($conn, $m[0]);
        }, $texto);
    }

    // ---------- notificações ----------
    // preferências (migration 006): quem não tem linha está com tudo ligado
    const NOTIFICACAO_CATEGORIAS = [
        'mensagens' => ['Mensagens', 'Novas mensagens nos chats'],
        'seguidores' => ['Novos seguidores', 'Novos seguidores e entradas nas suas comunidades'],
        'mencoes' => ['Menções', 'Quando alguém marcar você com @'],
        'votos' => ['Votos', 'Upvotes e downvotes em posts, publicações e avaliações'],
        'comentarios' => ['Comentários', 'Comentários nos seus posts e publicações'],
        'listas' => ['Listas salvas', 'Quando alguém salvar uma lista sua'],
    ];

    function preferenciasNotificacao($conn, $idUsuario){
        $padrao = array_fill_keys(array_merge(['ativas'], array_keys(NOTIFICACAO_CATEGORIAS)), 1);
        $linha = chatSql($conn, "SELECT * FROM notificacao_preferencias WHERE id_usuario = ?", "i", $idUsuario)[0] ?? [];
        return array_map('intval', array_intersect_key($linha, $padrao) + $padrao);
    }

    // sem categoria só a chave geral desliga: a resposta a um pedido da própria pessoa (sugestão, pedido aceito) e o que espera
    // uma decisão dela (pedido de seguir, pedido de entrada e convite de comunidade, que ela aceita ou recusa)
    function categoriaNotificacao($tipo){
        return match ($tipo) {
            'mencao' => 'mencoes', 'upvote', 'downvote' => 'votos', 'comentario' => 'comentarios', 'salvou' => 'listas',
            'sugestao', 'aceitou', 'aceitocom', 'pedido', 'pedidocom', 'convite' => null, default => 'seguidores', // 'entrou' e 'seguiu'
        };
    }

    function querNotificacao($conn, $idUsuario, $categoria){
        $p = preferenciasNotificacao($conn, $idUsuario);
        return $p["ativas"] && ($categoria === null || $p[$categoria]);
    }

    function salvarPreferenciasNotificacao($conn, $idUsuario, $valores){
        $colunas = array_merge(['ativas'], array_keys(NOTIFICACAO_CATEGORIAS));
        $bits = array_map(fn($c) => empty($valores[$c]) ? 0 : 1, $colunas);
        chatSql($conn, "INSERT INTO notificacao_preferencias (id_usuario, " . implode(', ', $colunas) . ") VALUES (?, " . implode(', ', array_fill(0, count($colunas), '?')) . ")
            ON DUPLICATE KEY UPDATE " . implode(', ', array_map(fn($c) => "$c = VALUES($c)", $colunas)), str_repeat('i', count($colunas) + 1), $idUsuario, ...$bits);
    }

    // seguir de novo só atualiza a notificação antiga; menção e entrada repetidas não notificam outra vez
    function notificar($conn, $para, $de, $tipo, $link, $contexto = ''){
        if (!$para || (int)$para === (int)$de || bloqueou($conn, $para, $de) || bloqueou($conn, $de, $para)) return;
        if (!querNotificacao($conn, $para, categoriaNotificacao($tipo))) return; // desligada: nem no sino nem no push
        $existe = chatSql($conn, "SELECT id, lida, criado_em < NOW() - INTERVAL 1 HOUR AS antiga FROM notificacoes WHERE id_usuario = ? AND id_autor = ? AND tipo = ? AND link = ?", "iiss", $para, $de, $tipo, $link)[0] ?? null;
        // comentar de novo só avisa outra vez depois que o dono leu o aviso anterior
        $renova = $existe && ($tipo === 'seguiu' || ($tipo === 'comentario' && $existe["lida"]));
        if ($renova) chatSql($conn, "UPDATE notificacoes SET lida = 0, criado_em = NOW() WHERE id = ?", "i", $existe["id"]);
        elseif (!$existe) chatSql($conn, "INSERT INTO notificacoes (id_usuario, id_autor, tipo, link, contexto) VALUES (?, ?, ?, ?, ?)", "iisss", $para, $de, $tipo, $link, mb_substr($contexto, 0, 255));
        // seguir e deixar de seguir em sequência não vira uma enxurrada de push
        if (!$existe || ($tipo === 'seguiu' && $existe["antiga"]) || ($renova && $tipo === 'comentario')) agendarPush($para);
    }

    // voto, comentário e lista salva: o dono do conteúdo só vê quem fez se puder ver o perfil dela (voto é anônimo na tela).
    // Sem texto do conteúdo: o contexto é só "no seu post" / "na sua avaliação de <filme>"
    function notificarEvento($conn, $para, $de, $tipo, $link, $contexto){
        if ($para && podeVerPerfil($conn, $para, $de)) notificar($conn, $para, $de, $tipo, $link, $contexto);
    }

    // quem foi mencionado no próprio comentário já recebeu o aviso de menção
    function notificarComentario($conn, $texto, $para, $de, $link, $contexto){
        // só se a menção realmente avisa: com "Menções" desligado o comentário não pode sumir
        if (!str_contains($texto, "@[u:$para]") || !querNotificacao($conn, $para, 'mencoes')) notificarEvento($conn, $para, $de, 'comentario', $link, $contexto);
    }

    // só o voto que ficou (up ou down) avisa; desfazer não avisa e refazer cai na notificação que já existe
    function notificarVoto($conn, $para, $de, $voto, $link, $contexto){
        if ($voto) notificarEvento($conn, $para, $de, $voto > 0 ? 'upvote' : 'downvote', $link, $contexto);
    }

    // voto do usuário no post de comunidade (publicação ou comentário): 1, -1 ou 0
    function votoPostComunidade($conn, $idPost, $idUsuario){
        $v = chatSql($conn, "SELECT up_vote, down_vote FROM votos_posts WHERE id_post = ? AND id_usuario = ?", "ii", $idPost, $idUsuario)[0] ?? null;
        return $v ? (int)$v["up_vote"] - (int)$v["down_vote"] : 0;
    }

    // onde o aviso de um post de comunidade leva e como ele se chama; o dono que perdeu o acesso à comunidade não é avisado
    function notificarVotoPostComunidade($conn, $post, $idUsuario){
        if (!podeVerPost($conn, $post, $post["usuario_id"])) return;
        $comunidade = getComunidadeById($conn, $post["comunidade_id"])["titulo"] ?? '';
        $filho = (bool)$post["elemento_pai_id"];
        $raiz = $post;
        while ($raiz["elemento_pai_id"] && ($acima = getPostById($conn, $raiz["elemento_pai_id"]))) $raiz = $acima; // resposta de resposta: a página é a da publicação
        $link = $filho ? "post.php?idPost={$raiz["id"]}#containerPost-{$post["id"]}" : "post.php?idPost={$post["id"]}";
        notificarVoto($conn, $post["usuario_id"], $idUsuario, votoPostComunidade($conn, $post["id"], $idUsuario), $link, ($filho ? 'no seu comentário em ' : 'na sua publicação em ') . $comunidade);
    }

    function notificarMencoes($conn, $texto, $de, $link, $contexto){
        preg_match_all('/@\[u:(\d+)\]/', $texto, $m);
        foreach (array_unique($m[1]) as $id) notificar($conn, (int)$id, $de, 'mencao', $link, $contexto);
    }

    // SQL: tira o que veio de quem tem bloqueio comigo (o selo, o sino e o push contam o mesmo)
    function sqlNotifSemBloqueados($conn, $eu){
        return "n.id_autor NOT IN (" . implode(',', array_map('intval', idsBloqueioMutuo($conn, $eu) ?: [0])) . ")";
    }

    // $antes = ['em' => criado_em, 'id' => id] da última já mostrada: a página seguinte continua dali (sem pular nem repetir)
    function getNotificacoes($conn, $eu, $limite = 30, $antes = null){
        $tipos = "ii"; $valores = [$eu, $limite]; $depois = '';
        if ($antes) {
            $depois = " AND (n.criado_em < ? OR (n.criado_em = ? AND n.id < ?))";
            $tipos = "issii"; $valores = [$eu, $antes["em"], $antes["em"], (int)$antes["id"], $limite];
        }
        return chatSql($conn, "SELECT n.*, u.username, u.foto FROM notificacoes n JOIN usuarios u ON u.id = n.id_autor
            WHERE n.id_usuario = ? AND " . sqlNotifSemBloqueados($conn, $eu) . "$depois
            ORDER BY n.criado_em DESC, n.id DESC LIMIT ?", $tipos, ...$valores);
    }

    const NOTIFICACOES_MENU = 5, NOTIFICACOES_PAGINA = 20;

    // conteúdo do sino: as 5 mais novas e, havendo mais, o link para a página com todas
    // $previa = false no carregamento da página (sem as ~8 consultas por item); o sino busca o conteúdo completo ao abrir
    function notificacoesMenuHtml($conn, $eu, $previa = true){
        $itens = getNotificacoes($conn, $eu, NOTIFICACOES_MENU + 1);
        if (!$itens) return '<p class="menu-notif-vazio"><i class="bi bi-bell-slash"></i> Nenhuma notificação ainda.</p>';
        return '<div class="menu-notif-lista">' . implode('', array_map(fn($n) => notificacaoHtml($conn, $n, $previa), array_slice($itens, 0, NOTIFICACOES_MENU))) . '</div>'
            . (count($itens) > NOTIFICACOES_MENU ? '<a class="menu-notif-mais" href="notificacoes.php">Ver mais</a>' : '');
    }

    function notificacoesNaoLidas($conn, $eu){
        return (int)chatSql($conn, "SELECT COUNT(*) c FROM notificacoes n WHERE n.id_usuario = ? AND n.lida = 0 AND " . sqlNotifSemBloqueados($conn, $eu), "i", $eu)[0]["c"];
    }

    // o que o autor fez (HTML): usado no sino e, sem as tags, no push
    function notificacaoAcao($n){
        return match ($n["tipo"]) {
            'seguiu' => 'começou a seguir você',
            'pedido' => 'pediu para seguir você',
            'aceitou' => 'aceitou seu pedido para seguir',
            'entrou' => 'entrou em <strong>' . e($n["contexto"]) . '</strong>',
            'convite' => 'convidou você para <strong>' . e($n["contexto"]) . '</strong>',
            'pedidocom' => 'pediu para entrar em <strong>' . e($n["contexto"]) . '</strong>',
            'aceitocom' => 'aceitou você em <strong>' . e($n["contexto"]) . '</strong>',
            'sugestao' => 'adicionou sua sugestão <strong>' . e($n["contexto"]) . '</strong> ao catálogo',
            'upvote' => 'deu upvote ' . e($n["contexto"]),
            'downvote' => 'deu downvote ' . e($n["contexto"]),
            'comentario' => 'comentou ' . e($n["contexto"]),
            'salvou' => 'salvou sua lista <strong>' . e($n["contexto"]) . '</strong>',
            default => 'mencionou você ' . e($n["contexto"]),
        };
    }

    // prévia do que a notificação cita: só conteúdo do PRÓPRIO destinatário (nunca do ator), nunca retido; o post de
    // um comentário (o "pai") só aparece pelo título e se o destinatário ainda pode ver e não tem bloqueio com o autor.
    // Só no sino e na página: o push continua sem trecho
    function notificacaoPrevia($conn, $n){
        if (!in_array($n["tipo"], ['upvote', 'downvote', 'comentario', 'salvou'], true)) return '';
        $eu = (int)$n["id_usuario"];
        $trecho = fn($t) => e(mb_strimwidth(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('~</(p|li|div|h[1-6])>|<br\s*/?>~i', ' ', mencoesComoTexto($conn, (string)$t))), ENT_QUOTES, 'UTF-8'))), 0, 140, '…'));
        $previa = fn($rotulo, $texto, $extra = '', $img = '') => '<span class="notif-previa">' . $img . '<span class="notif-previa-corpo"><small class="notif-previa-rotulo">' . $rotulo . '</small>'
            . ($texto !== '' ? '<span class="notif-previa-texto">' . $texto . '</span>' : '') . $extra . '</span></span>';
        $link = $n["link"];

        if (preg_match('/^postFeed\.php\?id=(\d+)$/', $link, $m)) {
            $p = chatSql($conn, "SELECT texto, midia FROM feed_posts WHERE id = ? AND id_usuario = ? AND retido_em IS NULL", "ii", $m[1], $eu)[0] ?? null;
            return $p ? $previa('Seu post', $trecho($p["texto"]) ?: ($p["midia"] ? 'Post com mídia' : '')) : '';
        }

        if (preg_match('/^post\.php\?idPost=(\d+)(?:#containerPost-(\d+))?$/', $link, $m)) {
            $raiz = getPostById($conn, $m[1]);
            if (!$raiz || $raiz["elemento_pai_id"] || isPostRetido($conn, $raiz["id"]) || !podeVerPost($conn, $raiz, $eu)
                || bloqueou($conn, $eu, $raiz["usuario_id"]) || bloqueou($conn, $raiz["usuario_id"], $eu)) return '';
            if (empty($m[2])) return (int)$raiz["usuario_id"] === $eu ? $previa('Sua publicação', '<strong>' . e($raiz["titulo"]) . '</strong> ' . $trecho($raiz["comentario"])) : '';
            $c = getPostById($conn, $m[2]);
            if (!$c || (int)$c["usuario_id"] !== $eu || (int)$c["comunidade_id"] !== (int)$raiz["comunidade_id"] || isPostRetido($conn, $c["id"])) return '';
            return $previa('Seu comentário', $trecho($c["comentario"]), '<small class="notif-previa-pai"><i class="bi bi-arrow-return-right"></i> em <strong>' . e($raiz["titulo"]) . '</strong></small>');
        }

        if (preg_match('/^filme\.php\?id=(\d+)#avaliacao-\d+-(\d+)$/', $link, $m) && (int)$m[2] === $eu) {
            $idFilme = idFilmeNoSite($conn, (int)$m[1]); $filme = getFilmeById($conn, $idFilme); $a = getAnaliseById($conn, $idFilme, $eu);
            if (!$filme || !$a || isAvaliacaoRetida($conn, $idFilme, $eu)) return '';
            return $previa('Sua avaliação', $trecho($a["comentario"]), '<span class="notif-previa-filme">' . e($filme["titulo"]) . ' ' . gerarEstrelas($a["nota"]) . '</span>',
                '<img class="notif-previa-img" src="' . e($filme["capa"]) . '" alt="">');
        }

        if (preg_match('/^lista\.php\?id=(\d+)$/', $link, $m)) {
            $lista = getListaById($conn, $m[1]);
            if (!$lista || (int)$lista["idCriadorLista"] !== $eu) return '';
            $filmes = getFilmesInLista($conn, $lista["id"]);
            $capa = $filmes ? (getFilmeById($conn, $filmes[0]["id_filme"])["capa"] ?? '') : '';
            return $previa('Sua lista', '<strong>' . e($lista["titulo"]) . '</strong>', '<small class="notif-previa-pai"><i class="bi bi-film"></i> ' . count($filmes) . (count($filmes) === 1 ? ' filme' : ' filmes') . '</small>',
                $capa ? '<img class="notif-previa-img" src="' . e($capa) . '" alt="">' : '');
        }
        return '';
    }

    // data-id/data-em: a página usa o último item mostrado como ponto de partida do "carregar mais" e para marcar como lidas só as exibidas
    function notificacaoHtml($conn, $n, $previa = true){
        $acao = notificacaoAcao($n);
        $dados = ' data-id="' . (int)$n["id"] . '" data-em="' . e($n["criado_em"]) . '"';
        $classe = 'notif' . ($n["lida"] ? '' : ' nova');
        $tempo = '<small class="notif-tempo">' . e(tempoRelativo($n["criado_em"])) . '</small>';
        // pedidos (seguir ou entrar na comunidade): aceitar/recusar ali mesmo (botão não pode ficar dentro do link)
        if ($n["tipo"] === 'pedido' || $n["tipo"] === 'pedidocom') {
            $alvo = $n["tipo"] === 'pedidocom' ? ' data-comunidade="' . (int)preg_replace('/\D/', '', $n["link"]) . '"' : '';
            return '<div class="' . $classe . '"' . $dados . '>
                <a href="perfil.php?id=' . (int)$n["id_autor"] . '"><img src="' . e($n["foto"]) . '" alt=""></a>
                <span class="notif-corpo"><span class="notif-texto"><a href="perfil.php?id=' . (int)$n["id_autor"] . '"><strong>' . e($n["username"]) . seloHtml($n["id_autor"]) . '</strong></a> ' . $acao . '</span>' . $tempo . '
                    <span class="notif-acoes"><button type="button" class="btn btn-primary" data-pedido="aceitar" data-id="' . (int)$n["id_autor"] . '"' . $alvo . '>Aceitar</button><button type="button" class="btn btn-neutro" data-pedido="recusar" data-id="' . (int)$n["id_autor"] . '"' . $alvo . '>Recusar</button></span></span>
            </div>';
        }
        return '<a class="' . $classe . '"' . $dados . ' href="' . e($n["link"]) . '">
                <img src="' . e($n["foto"]) . '" alt="">
                <span class="notif-corpo"><span class="notif-texto"><strong>' . e($n["username"]) . '</strong> ' . $acao . '</span>' . ($previa ? notificacaoPrevia($conn, $n) : '') . $tempo . '</span>
            </a>';
    }

    // troca cada "@Nome" que o autocompletar inseriu pelo marcador @[tipo:id]; o nome vem do banco, nunca do cliente.
    // Devolve [texto, id do primeiro filme mencionado]
    function aplicarMencoes($conn, $texto, $mencoes){
        $primeiroFilme = null;
        foreach (array_slice((array)$mencoes, 0, 20) as $m) {
            $tipo = $m["tipo"] ?? ''; $id = (int)($m["id"] ?? 0);
            $nome = match ($tipo) {
                'u' => getUsuarioById($conn, $id)["username"] ?? null,
                'f' => getFilmeById($conn, $id)["titulo"] ?? null,
                'c' => getComunidadeById($conn, $id)["titulo"] ?? null,
                'l' => getListaById($conn, $id)["titulo"] ?? null,
                default => null,
            };
            $pos = $nome !== null ? mb_strpos($texto, '@' . $nome) : false;
            if ($pos === false) continue;
            $texto = mb_substr($texto, 0, $pos) . "@[$tipo:$id]" . mb_substr($texto, $pos + mb_strlen($nome) + 1);
            if ($tipo === 'f' && !$primeiroFilme) $primeiroFilme = $id;
        }
        return [$texto, $primeiroFilme];
    }

    // mídia do post: imagem (mesmas regras das outras imagens do site) ou vídeo MP4/WebM de até 25 MB
    function salvarMidiaFeed($arquivo){
        if (($imagem = salvarImagemUpload($arquivo, "uploads/feed"))) return [$imagem, 'imagem'];
        if (($arquivo["error"] ?? 1) !== UPLOAD_ERR_OK || $arquivo["size"] > 25 * 1024 * 1024) return [null, null];
        $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm'][(new finfo(FILEINFO_MIME_TYPE))->file($arquivo["tmp_name"])] ?? null;
        if (!$ext) return [null, null];
        $nome = "uploads/feed/" . bin2hex(random_bytes(16)) . ".$ext";
        return move_uploaded_file($arquivo["tmp_name"], __DIR__ . "/../$nome") ? [$nome, 'video'] : [null, null];
    }

    function votosFeedHtml($conn, $idPost, $eu){
        $v = chatSql($conn, "SELECT COALESCE(SUM(voto = 1), 0) AS up, COALESCE(SUM(voto = -1), 0) AS down, COALESCE(MAX(CASE WHEN id_usuario = ? THEN voto END), 0) AS meu FROM feed_votos WHERE id_post = ?", "ii", $eu, $idPost)[0];
        return str_replace('data-post=', 'data-feed=', votosPostHtml($idPost, (int)$v["up"], (int)$v["down"], (int)$v["meu"]));
    }

    // card do feed (post livre, publicação de comunidade ou avaliação)
    // um post do feed no mesmo formato de getFeed (para a página do post)
    function getFeedPost($conn, $id){
        return chatSql($conn, "SELECT 'feed' AS tipo, id, id_usuario AS autor, texto, id_filme, midia, midia_tipo, criado_em AS data, retido_em IS NOT NULL AS retido FROM feed_posts WHERE id = ?", "i", $id)[0] ?? null;
    }

    // quantos comentários o post tem: conta os de conta privada também (só o cartão some de quem não pode ver o perfil)
    function contarFeedComentarios($conn, $idPost, $eu){
        $bloqueio = idsBloqueioMutuo($conn, $eu) ?: [0];
        return (int)chatSql($conn, "SELECT COUNT(*) n FROM feed_comentarios WHERE id_post = ? AND id_usuario NOT IN (" . implode(',', array_map('intval', $bloqueio)) . ")", "i", $idPost)[0]["n"];
    }

    // comentários do post, sem os de quem tem bloqueio comigo
    function getFeedComentarios($conn, $idPost, $eu){
        $bloqueio = idsBloqueioMutuo($conn, $eu) ?: [0];
        return chatSql($conn, "SELECT c.*, u.username, u.foto FROM feed_comentarios c JOIN usuarios u ON u.id = c.id_usuario
            WHERE c.id_post = ? AND c.id_usuario NOT IN (" . implode(',', array_map('intval', $bloqueio)) . ") AND " . sqlPerfilVisivel('c.id_usuario', $eu) . " ORDER BY c.criado_em, c.id", "i", $idPost);
    }

    // ---------- menu ⋯ ----------
    // um só menu para tudo o que aparece: compartilhar sempre; denunciar, reter e excluir conforme quem vê.
    // $dados vira data-*: menu.js trata compartilhar, imagem, reter e excluir; denunciar.js trata denunciar
    function itemMenuHtml($icone, $rotulo, $dados, $perigo = false){
        $attrs = '';
        foreach ($dados as $nome => $valor) $attrs .= ' data-' . $nome . '="' . e($valor) . '"';
        return '<li><button type="button" class="menu-perfil-item' . ($perigo ? ' perigo' : '') . '"' . $attrs . '><span class="menu-perfil-icone"><i class="bi bi-' . $icone . '"></i></span> ' . $rotulo . '</button></li>';
    }

    function menuHtml($link, $itens = ''){
        // fixed: não é cortado por card nem pelo trilho do perfil; a folga faz abrir para cima antes de entrar nas barras fixas
        $popper = '{"strategy":"fixed","modifiers":[{"name":"offset","options":{"offset":[0,2]}},{"name":"flip","options":{"padding":{"top":70,"bottom":80}}}]}';
        return '<div class="dropdown menu-mais"><button type="button" class="menu-mais-botao" data-bs-toggle="dropdown" data-bs-popper-config=\'' . $popper . '\' aria-expanded="false" aria-label="Mais opções"><i class="bi bi-three-dots"></i></button><ul class="dropdown-menu dropdown-menu-end menu-perfil">'
            . itemMenuHtml('link-45deg', 'Compartilhar link', ['compartilhar' => $link]) . $itens . '</ul></div>';
    }

    // publicação ou comentário de comunidade
    function menuPostHtml($post, $nomeAutor, $eu, $podeModerar, $retido = false){
        $id = (int)$post["id"];
        $meu = $eu && (int)$post["usuario_id"] === (int)$eu;
        $link = $post["elemento_pai_id"] ? 'post.php?idPost=' . (int)$post["elemento_pai_id"] . "#containerPost-$id" : "post.php?idPost=$id";
        return menuHtml($link,
            (!$meu ? itemMenuHtml('flag', 'Denunciar', ['denunciar' => 'post', 'id-post' => $id, 'nome' => $nomeAutor]) : '')
            . ($podeModerar ? itemMenuHtml('eye-slash', 'Reter', ['reter' => 'post', 'id' => $id]) : '')
            . ($meu && !$retido ? itemMenuHtml('trash3', 'Excluir', ['excluir' => 'post', 'id' => $id], true) : '')); // retido: só leitura para o autor
    }

    // avaliação: além do link, vira imagem (menu.js desenha com estes dados)
    function dadosImagemAvaliacao($conn, $filme, $nomeAutor, $analise){
        return ['imagem' => $filme["titulo"], 'capa' => $filme["capa"], 'usuario' => $nomeAutor, 'nota' => (float)$analise["nota"], 'texto' => mencoesComoTexto($conn, $analise["comentario"] ?? '')];
    }

    function menuAvaliacaoHtml($conn, $filme, $idAutor, $nomeAutor, $analise, $eu, $isAdm){
        $idFilme = (int)$filme["id"];
        $meu = $eu && (int)$idAutor === (int)$eu;
        return menuHtml("filme.php?id=$idFilme#avaliacao-$idFilme-" . (int)$idAutor,
            itemMenuHtml('image', 'Compartilhar imagem', dadosImagemAvaliacao($conn, $filme, $nomeAutor, $analise))
            . (!$meu ? itemMenuHtml('flag', 'Denunciar', ['denunciar' => 'analise', 'id-filme' => $idFilme, 'id-autor' => (int)$idAutor, 'nome' => $nomeAutor]) : '')
            . ($isAdm ? itemMenuHtml('eye-slash', 'Reter', ['reter' => 'analise', 'id' => $idFilme, 'autor' => (int)$idAutor]) : '')
            . ($meu ? itemMenuHtml('trash3', 'Excluir', ['excluir' => 'analise', 'id' => $idFilme, 'autor' => (int)$idAutor], true) : ''));
    }

    // o autor do comentário e o dono do post podem apagar
    function feedComentarioHtml($conn, $c, $eu, $donoPost){
        $menu = menuHtml('postFeed.php?id=' . (int)$c["id_post"] . '#comentario-' . (int)$c["id"],
            $eu == $c["id_usuario"] || $eu == $donoPost ? itemMenuHtml('trash3', 'Excluir', ['excluir' => 'comentario', 'id' => (int)$c["id"]], true) : '');
        return '<article class="feed-comentario" id="comentario-' . (int)$c["id"] . '">
                <a href="perfil.php?id=' . (int)$c["id_usuario"] . '"><img class="feed-avatar" src="' . e($c["foto"]) . '" alt=""></a>
                <div class="feed-corpo">
                    <header><a href="perfil.php?id=' . (int)$c["id_usuario"] . '" class="feed-nome' . classeMeu($c["id_usuario"], $eu) . '">' . e($c["username"]) . seloHtml($c["id_usuario"]) . '</a> <time datetime="' . e($c["criado_em"]) . '">' . tempoRelativo($c["criado_em"]) . '</time></header>
                    <p class="feed-texto recolhivel">' . textoComMencoes($conn, $c["texto"]) . '</p>
                </div>
                ' . $menu . '
            </article>';
    }

    function feedItemHtml($conn, $item, $eu){
        $autor = getUsuarioById($conn, $item["autor"]);
        if (!$autor) return '';
        $filme = $item["id_filme"] ? getFilmeById($conn, $item["id_filme"]) : null;
        $filmeHtml = $filme ? '<a class="feed-filme" href="filme.php?id=' . (int)$filme["id"] . '"><img src="' . e($filme["capa"]) . '" alt=""><span><strong>' . e($filme["titulo"]) . '</strong><small>' . e(substr($filme["dataDeLancamento"], 0, 4)) . '</small></span></a>' : '';
        $acao = ''; $corpo = ''; $rodape = '';

        if ($item["tipo"] === 'feed') {
            $midia = '';
            if ($item["midia"]) $midia = $item["midia_tipo"] === 'video'
                ? '<video class="feed-midia" src="' . e($item["midia"]) . '" controls preload="metadata"></video>'
                : '<a href="' . e($item["midia"]) . '" target="_blank" rel="noopener"><img class="feed-midia" src="' . e($item["midia"]) . '" alt="" loading="lazy"></a>';
            $corpo = '<p class="feed-texto recolhivel">' . textoComMencoes($conn, $item["texto"]) . '</p>' . $midia . $filmeHtml;
            $destino = 'postFeed.php?id=' . (int)$item["id"];
            $nComentarios = contarFeedComentarios($conn, $item["id"], $eu);
            $rodape = votosFeedHtml($conn, $item["id"], $eu)
                . '<a class="feed-acao" href="postFeed.php?id=' . (int)$item["id"] . '#comentarios"><i class="bi bi-chat"></i> ' . ($nComentarios ?: 'Comentar') . '</a>';
            $menu = menuHtml($destino, ($item["autor"] == $eu ? '' : itemMenuHtml('flag', 'Denunciar', ['denunciar' => 'feed', 'id-feed' => (int)$item["id"], 'nome' => $autor["username"]]))
                . ($eu && isAdm($conn, $eu) ? itemMenuHtml('eye-slash', 'Reter', ['reter' => 'feed', 'id' => (int)$item["id"]]) : '')
                . ($item["autor"] == $eu ? itemMenuHtml('trash3', 'Excluir', ['excluir' => 'feed', 'id' => (int)$item["id"]], true) : ''));
        } elseif ($item["tipo"] === 'comunidade') {
            $comunidade = getComunidadeById($conn, $item["comunidade_id"]);
            $acao = 'publicou em <a href="comunidade.php?id=' . (int)$item["comunidade_id"] . '">' . e($comunidade["titulo"] ?? 'comunidade') . '</a>';
            $destino = 'post.php?idPost=' . (int)$item["id"];
            $menu = menuPostHtml(['id' => $item["id"], 'usuario_id' => $item["autor"], 'elemento_pai_id' => null], $autor["username"], $eu, podeModerarComunidade($conn, $item["comunidade_id"], $eu));
            $corpo = '<a class="feed-publicacao" href="post.php?idPost=' . (int)$item["id"] . '"><strong>' . e($item["titulo"]) . '</strong>'
                . '<p>' . e(mb_strimwidth(trim(html_entity_decode(strip_tags(mencoesComoTexto($conn, $item["texto"])))), 0, 280, '…')) . '</p></a>';
        } else {
            $acao = 'avaliou <a href="filme.php?id=' . (int)$filme["id"] . '">' . e($filme["titulo"] ?? '') . '</a>';
            $destino = 'filme.php?id=' . (int)$filme["id"] . '#avaliacao-' . (int)$filme["id"] . '-' . (int)$item["autor"];
            $menu = menuAvaliacaoHtml($conn, $filme, $item["autor"], $autor["username"], ['nota' => $item["nota"], 'comentario' => $item["texto"]], $eu, isAdm($conn, $eu));
            $corpo = '<div class="feed-avaliacao">' . $filmeHtml . '<div>' . gerarEstrelas($item["nota"]) . ($item["texto"] !== '' ? '<p class="feed-texto recolhivel">' . textoComMencoes($conn, $item["texto"]) . '</p>' : '') . '</div></div>';
        }

        return '<article class="feed-item" data-tipo="' . $item["tipo"] . '"' . ($item["tipo"] === 'feed' ? ' id="feed-' . (int)$item["id"] . '"' : '') . ' data-data="' . e($item["data"]) . '" data-href="' . $destino . '">
                <a href="perfil.php?id=' . (int)$autor["id"] . '"><img class="feed-avatar" src="' . e($autor["foto"]) . '" alt=""></a>
                <div class="feed-corpo">
                    <header><a href="perfil.php?id=' . (int)$autor["id"] . '" class="feed-nome' . classeMeu($autor["id"], $eu) . '">' . e($autor["username"]) . seloHtml($autor["id"]) . '</a>' . ($acao ? ' <span class="feed-verbo">' . $acao . '</span>' : '') . ' <time datetime="' . e($item["data"]) . '">' . tempoRelativo($item["data"]) . '</time></header>
                    ' . $corpo . ($rodape ? '<footer class="feed-rodape">' . $rodape . '</footer>' : '') . '
                </div>
                ' . $menu . '
            </article>';
    }



    // quem é seguido por quem eu sigo (amigos de amigos), depois quem tem mais seguidores
    function quemSeguir($conn, $eu, $limite = 4){
        $bloqueio = idsBloqueioMutuo($conn, $eu);
        $gente = chatSql($conn, "SELECT u.id, u.username, u.foto,
                (SELECT COUNT(*) FROM seguidores s WHERE s.id_usuario_seguindo = u.id AND s.id_usuario_seguidor IN (SELECT id_usuario_seguindo FROM seguidores WHERE id_usuario_seguidor = ?)) AS em_comum,
                (SELECT COUNT(*) FROM seguidores s WHERE s.id_usuario_seguindo = u.id) AS seguidores
            FROM usuarios u WHERE u.id <> ? AND u.banido_em IS NULL
            AND u.id NOT IN (SELECT id_usuario_seguindo FROM seguidores WHERE id_usuario_seguidor = ?)
            ORDER BY em_comum DESC, seguidores DESC LIMIT 20", "iii", $eu, $eu, $eu);
        return array_slice(array_values(array_filter($gente, fn($u) => !in_array((int)$u["id"], $bloqueio, true))), 0, $limite);
    }


    // ---------- lateral do feed ----------
    // filmes mais comentados no site na semana (avaliações + posts do feed com o filme); sem nada, o mês
    function emAlta($conn, $limite = 5){
        foreach ([7, 30] as $dias) {
            $r = chatSql($conn, "SELECT f.id, f.titulo, f.capa, COUNT(*) AS n FROM (
                    SELECT id_filme FROM analises a WHERE criado_em > NOW() - INTERVAL ? DAY
                        AND NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)
                    UNION ALL SELECT id_filme FROM feed_posts WHERE id_filme IS NOT NULL AND retido_em IS NULL AND criado_em > NOW() - INTERVAL ? DAY
                ) x JOIN filmes f ON f.id = x.id_filme GROUP BY f.id ORDER BY n DESC LIMIT ?", "iii", $dias, $dias, $limite);
            if ($r) return [$r, $dias];
        }
        return [[], 0];
    }

    // mais avaliados (quantidade) ou melhor nota média; a média exige 2+ avaliações para um 5 solitário não liderar
    function rankingAvaliacoes($conn, $porNota, $limite = 5){
        return chatSql($conn, "SELECT f.id, f.titulo, f.capa, COUNT(*) AS n, ROUND(AVG(a.nota), 1) AS media FROM analises a JOIN filmes f ON f.id = a.id_filme
            WHERE NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)
            GROUP BY f.id " . ($porNota ? "HAVING n >= 2 ORDER BY media DESC, n DESC" : "ORDER BY n DESC, media DESC") . " LIMIT ?", "i", $limite);
    }

    // filmes do site que fazem aniversário de lançamento nesta semana (3 dias para cada lado)
    function nestaSemanaNaHistoria($conn, $limite = 3){
        return chatSql($conn, "SELECT id, titulo, capa, dataDeLancamento, YEAR(CURDATE()) - YEAR(dataDeLancamento) AS anos FROM filmes
            WHERE YEAR(dataDeLancamento) < YEAR(CURDATE())
            AND ABS(DATEDIFF(DATE(CONCAT(YEAR(CURDATE()), DATE_FORMAT(dataDeLancamento, '-%m-%d'))), CURDATE())) <= 3
            ORDER BY anos DESC LIMIT ?", "i", $limite);
    }

    // números do usuário para a lateral: avaliações, média, gênero favorito, posts e saldo de votos
    function meusNumeros($conn, $eu, $comFavoritos = true){
        // o perfil é aberto a visitante: avaliação retida não entra nos números (senão o filme e a nota vazam)
        $visivel = "NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)";
        $a = chatSql($conn, "SELECT COUNT(*) AS n, AVG(nota) AS media FROM analises a WHERE id_usuario = ? AND $visivel", "i", $eu)[0];
        $p = chatSql($conn, "SELECT COUNT(DISTINCT p.id) AS posts, COALESCE(SUM(v.voto), 0) AS saldo FROM feed_posts p LEFT JOIN feed_votos v ON v.id_post = p.id WHERE p.id_usuario = ? AND p.retido_em IS NULL", "i", $eu)[0];
        $gosto = perfilGosto($conn, $eu, $comFavoritos)['gosta'][0] ?? null;
        // quantas avaliações em cada nota, de meia em meia estrela: chave = nota x 2 (1 = 0,5 ... 10 = 5)
        $dist = array_fill(1, 10, 0);
        foreach (chatSql($conn, "SELECT ROUND(nota * 2) AS e, COUNT(*) AS n FROM analises a WHERE id_usuario = ? AND $visivel GROUP BY e", "i", $eu) as $r) if (isset($dist[(int)$r["e"]])) $dist[(int)$r["e"]] = (int)$r["n"];
        return ['avaliacoes' => (int)$a["n"], 'media' => $a["media"] ? round($a["media"], 1) : null, 'genero' => GENEROS[$gosto] ?? null, 'posts' => (int)$p["posts"], 'saldo' => (int)$p["saldo"], 'dist' => $dist];
    }

    // ---------- calendário de atividade do perfil ----------
    // ações por dia ('Y-m-d' => quantas): posts e comentários do feed, publicações e comentários de comunidade,
    // avaliações e listas criadas (a watchlist nasce sozinha, não conta). Retido pela moderação não conta
    function atividadePorDia($conn, $idUsuario){
        $linhas = chatSql($conn, "SELECT dia, COUNT(*) AS n FROM (
                SELECT DATE(criado_em) AS dia FROM feed_posts WHERE id_usuario = ? AND retido_em IS NULL
                UNION ALL SELECT DATE(criado_em) FROM feed_comentarios WHERE id_usuario = ?
                UNION ALL SELECT DATE(data_hora) FROM post WHERE usuario_id = ? AND id NOT IN (SELECT idPost FROM postsretidos)
                UNION ALL SELECT DATE(a.criado_em) FROM analises a WHERE a.id_usuario = ?
                    AND NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)
                UNION ALL SELECT DATE(criado_em) FROM listas WHERE idCriadorLista = ? AND watchlist_de IS NULL AND criado_em IS NOT NULL
            ) x GROUP BY dia", "iiiii", $idUsuario, $idUsuario, $idUsuario, $idUsuario, $idUsuario);
        return array_column($linhas, 'n', 'dia');
    }

    // dia em que a conta nasceu; conta anterior à migration 008 não tem a data: vale o rastro mais antigo que houver
    function inicioConta($conn, $idUsuario, $atividade){
        $u = chatSql($conn, "SELECT criado_em, email_verificado_em, termos_aceitos_em FROM usuarios WHERE id = ?", "i", $idUsuario)[0];
        $datas = $u["criado_em"] ? [$u["criado_em"]] : array_filter([$u["email_verificado_em"], $u["termos_aceitos_em"]]);
        if ($atividade) $datas[] = min(array_keys($atividade));
        return substr($datas ? min($datas) : date('Y-m-d'), 0, 10);
    }

    // um mês por vez, estilo GitHub (semanas em colunas, domingo em cima). Todos os meses vêm prontos,
    // do mês de criação da conta até o atual; calendario.js só troca o que aparece
    function calendarioAtividadeHtml($atividade, $inicio, $hoje = null){
        $hoje = $hoje ?: date('Y-m-d');
        $inicio = min($inicio, $hoje); // banco em outro fuso pode datar a conta "amanhã"
        $meses = [];
        for ($mes = new DateTime(substr($inicio, 0, 7) . '-01'); $mes->format('Y-m') <= substr($hoje, 0, 7); $mes->modify('+1 month')) $meses[] = clone $mes;
        $html = '';
        foreach ($meses as $i => $mes) {
            $celulas = str_repeat('<i class="vazio"></i>', (int)$mes->format('w'));
            $acoes = 0;
            for ($d = 1; $d <= (int)$mes->format('t'); $d++) {
                $dia = $mes->format('Y-m-') . sprintf('%02d', $d);
                if ($dia < $inicio || $dia > $hoje) { $celulas .= '<i class="fora"></i>'; continue; }
                $n = (int)($atividade[$dia] ?? 0);
                $acoes += $n;
                $celulas .= '<i class="n' . ($n >= 6 ? 4 : ($n >= 4 ? 3 : min($n, 2))) . '"></i>'; // níveis: 1, 2-3, 4-5, 6+
            }
            $nome = numeroPraMes($mes->format('n'));
            $html .= '<div class="atividade-mes" data-mes="' . mb_substr($nome, 0, 3) . '" data-ano="' . $mes->format('Y') . '"' . ($i < count($meses) - 1 ? ' hidden' : '') . '>'
                . '<div class="atividade-dias" role="img" aria-label="Atividade em ' . $nome . ' de ' . $mes->format('Y') . ': ' . $acoes . ($acoes === 1 ? ' ação' : ' ações') . '">' . $celulas . '</div></div>';
        }
        $atual = end($meses);
        return '<div class="perfil-atividade" id="atividade">
                <div class="atividade-nav">
                    <button type="button" aria-label="Mês anterior"' . (count($meses) > 1 ? '' : ' disabled') . '><i class="bi bi-chevron-left"></i></button>
                    <p aria-live="polite"><strong>' . mb_substr(numeroPraMes($atual->format('n')), 0, 3) . '</strong><small>' . $atual->format('Y') . '</small></p>
                    <button type="button" aria-label="Próximo mês" disabled><i class="bi bi-chevron-right"></i></button>
                </div>
                ' . $html . '
            </div>';
    }

    // ---------- Chat ----------
    function chatSql($conn, $sql, $tipos = '', ...$valores){
        $stmt = mysqli_prepare($conn, $sql);
        if ($tipos) mysqli_stmt_bind_param($stmt, $tipos, ...$valores);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        return $r ? mysqli_fetch_all($r, MYSQLI_ASSOC) : mysqli_stmt_affected_rows($stmt);
    }

    function membrosConversa($conn, $idConversa){
        return chatSql($conn, "SELECT u.id, u.username, u.foto, m.status FROM conversa_membros m JOIN usuarios u ON u.id = m.id_usuario WHERE m.id_conversa = ? ORDER BY u.username", "i", $idConversa);
    }

    // a conversa como o usuário a vê (com o status dele), ou null se ele não participa
    function conversaDoUsuario($conn, $idConversa, $idUsuario){
        $c = chatSql($conn, "SELECT c.*, m.status, m.lida_ate FROM conversas c JOIN conversa_membros m ON m.id_conversa = c.id AND m.id_usuario = ? WHERE c.id = ?", "ii", $idUsuario, $idConversa)[0] ?? null;
        if (!$c) return null;
        $c["membros"] = membrosConversa($conn, $idConversa);
        $outros = array_values(array_filter($c["membros"], fn($m) => $m["id"] != $idUsuario));
        $c["outro"] = $c["grupo"] ? null : ($outros[0] ?? null);
        // conversa privada com bloqueio em qualquer sentido fica só leitura
        $c["bloqueada"] = $c["outro"] && (bloqueou($conn, $idUsuario, $c["outro"]["id"]) || bloqueou($conn, $c["outro"]["id"], $idUsuario));
        return $c;
    }

    function getConversas($conn, $idUsuario){
        $lista = [];
        foreach (chatSql($conn, "SELECT m.id_conversa FROM conversa_membros m JOIN conversas c ON c.id = m.id_conversa WHERE m.id_usuario = ? ORDER BY c.atualizada_em DESC", "i", $idUsuario) as $r) {
            $c = conversaDoUsuario($conn, $r["id_conversa"], $idUsuario);
            // convidado de grupo só vê as mensagens depois de aceitar
            $c["ultima"] = $c["grupo"] && $c["status"] !== 'aceito' ? null : chatSql($conn, "SELECT m.texto, m.criada_em, m.id_usuario, u.username FROM mensagens m LEFT JOIN usuarios u ON u.id = m.id_usuario WHERE m.id_conversa = ? ORDER BY m.id DESC LIMIT 1", "i", $c["id"])[0] ?? null;
            $c["nao_lidas"] = (int)chatSql($conn, "SELECT COUNT(*) n FROM mensagens WHERE id_conversa = ? AND id > ? AND (id_usuario IS NULL OR id_usuario <> ?)", "iii", $c["id"], $c["lida_ate"], $idUsuario)[0]["n"];
            $lista[] = $c;
        }
        return $lista;
    }

    // número no ícone de mensagens: solicitações recebidas + conversas com mensagem não lida
    function chatPendencias($conn, $idUsuario){
        return (int)chatSql($conn, "SELECT COUNT(*) n FROM conversa_membros m WHERE m.id_usuario = ? AND (m.status = 'pendente'
            OR EXISTS (SELECT 1 FROM mensagens x WHERE x.id_conversa = m.id_conversa AND x.id > m.lida_ate AND (x.id_usuario IS NULL OR x.id_usuario <> m.id_usuario)))", "i", $idUsuario)[0]["n"];
    }

    // conversa privada já existente entre os dois, ou uma nova: quem chama já aceita, o outro recebe a solicitação
    function abrirConversaPrivada($conn, $idUsuario, $idOutro){
        $existente = chatSql($conn, "SELECT c.id FROM conversas c JOIN conversa_membros a ON a.id_conversa = c.id AND a.id_usuario = ?
            JOIN conversa_membros b ON b.id_conversa = c.id AND b.id_usuario = ? WHERE c.grupo = 0 LIMIT 1", "ii", $idUsuario, $idOutro);
        if ($existente) return (int)$existente[0]["id"];
        chatSql($conn, "INSERT INTO conversas (grupo, criador_id) VALUES (0, ?)", "i", $idUsuario);
        $id = mysqli_insert_id($conn);
        chatSql($conn, "INSERT INTO conversa_membros (id_conversa, id_usuario, status) VALUES (?, ?, 'aceito'), (?, ?, 'pendente')", "iiii", $id, $idUsuario, $id, $idOutro);
        return $id;
    }

    function criarGrupo($conn, $idUsuario, $nome, $membros){
        chatSql($conn, "INSERT INTO conversas (grupo, nome, criador_id) VALUES (1, ?, ?)", "si", $nome, $idUsuario);
        $id = mysqli_insert_id($conn);
        chatSql($conn, "INSERT INTO conversa_membros (id_conversa, id_usuario, status) VALUES (?, ?, 'aceito')", "ii", $id, $idUsuario);
        foreach ($membros as $m) chatSql($conn, "INSERT IGNORE INTO conversa_membros (id_conversa, id_usuario, status) VALUES (?, ?, 'pendente')", "ii", $id, $m);
        return $id;
    }

    // na ordem da conversa. Abrindo: as 200 últimas. Atualizando: as 200 seguintes, e a próxima consulta traz o resto
    function getMensagens($conn, $idConversa, $depoisDe = 0){
        $msgs = chatSql($conn, "SELECT m.id, m.uid, m.texto, m.criada_em, m.id_usuario, u.username, u.foto FROM mensagens m LEFT JOIN usuarios u ON u.id = m.id_usuario
            WHERE m.id_conversa = ? AND m.id > ? ORDER BY m.id " . ($depoisDe > 0 ? 'ASC' : 'DESC') . " LIMIT 200", "ii", $idConversa, $depoisDe);
        return $depoisDe > 0 ? $msgs : array_reverse($msgs);
    }

    // até onde os outros leram, para o "Visto". Solicitação pendente (de qualquer lado) e conversa bloqueada não revelam leitura
    function vistoConversa($conn, $c, $idUsuario){
        if ($c["bloqueada"] || $c["status"] !== 'aceito') return [];
        // responder avança lida_ate sem mudar visto_em: data anterior à última mensagem não vale para ela
        return array_map(fn($m) => ['id' => (int)$m["id"], 'username' => $m["username"], 'ate' => (int)$m["ate"], 'ha' => $m["ha"] === null ? null : (int)$m["ha"]],
            chatSql($conn, "SELECT u.id, u.username, m.lida_ate AS ate,
                IF(m.visto_em >= (SELECT x.criada_em FROM mensagens x WHERE x.id_conversa = m.id_conversa ORDER BY x.id DESC LIMIT 1), TIMESTAMPDIFF(SECOND, m.visto_em, NOW()), NULL) AS ha
                FROM conversa_membros m JOIN usuarios u ON u.id = m.id_usuario
                WHERE m.id_conversa = ? AND m.id_usuario <> ? AND m.status = 'aceito' ORDER BY u.username", "ii", $c["id"], $idUsuario));
    }

    function enviarMensagem($conn, $idConversa, $idUsuario, $texto, $uid = null){
        // uid repetido (reenvio): o índice único barra a cópia e devolvemos a mensagem que já existe, sem avisar de novo
        chatSql($conn, "INSERT IGNORE INTO mensagens (id_conversa, id_usuario, texto, uid) VALUES (?, ?, ?, ?)", "iiss", $idConversa, $idUsuario, $texto, $uid);
        $id = mysqli_insert_id($conn);
        if (!$id) return (int)chatSql($conn, "SELECT id FROM mensagens WHERE id_conversa = ? AND id_usuario = ? AND uid = ?", "iis", $idConversa, $idUsuario, $uid)[0]["id"];
        // primeira mensagem = conversa nunca atualizada: contar mensagens deixaria apagar e reenviar avisar de novo.
        // Marcar e saber se era a primeira é um passo só: dois envios juntos não avisam duas vezes
        $primeira = chatSql($conn, "UPDATE conversas SET atualizada_em = criada_em + INTERVAL 1 SECOND WHERE id = ? AND atualizada_em = criada_em", "i", $idConversa);
        chatSql($conn, "UPDATE conversas SET atualizada_em = GREATEST(NOW(), atualizada_em) WHERE id = ?", "i", $idConversa);
        chatSql($conn, "UPDATE conversa_membros SET lida_ate = ? WHERE id_conversa = ? AND id_usuario = ?", "iii", $id, $idConversa, $idUsuario);
        // push para os outros; solicitação ainda não aceita avisa só na primeira mensagem (contra spam)
        $outros = array_column(chatSql($conn, "SELECT m.id_usuario FROM conversa_membros m JOIN conversas c ON c.id = m.id_conversa
            WHERE m.id_conversa = ? AND m.id_usuario <> ? AND (m.status = 'aceito' OR (c.grupo = 0 AND ? = 1))",
            "iii", $idConversa, $idUsuario, $primeira), 'id_usuario');
        agendarPush(...array_values(array_filter(array_diff($outros, idsBloqueioMutuo($conn, $idUsuario)), fn($id) => querNotificacao($conn, $id, 'mensagens'))));
        return $id;
    }

    // ---------- Denúncias ----------
    function motivosDenuncia(){
        return [
            'spam' => 'Spam ou propaganda',
            'assedio' => 'Assédio ou bullying',
            'odio' => 'Discurso de ódio ou discriminação',
            'ofensivo' => 'Conteúdo ofensivo ou impróprio',
            'spoiler' => 'Spoilers sem aviso',
            'falso' => 'Perfil falso ou se passando por outra pessoa',
            'outro' => 'Outro motivo',
        ];
    }

    // o mesmo alvo (perfil, publicação ou avaliação) só tem uma denúncia aberta por pessoa
    function temDenunciaAberta($conn, $idDenunciante, $tipo, $idDenunciado, $idPost = null, $idFilme = null, $idFeed = null){
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM denuncias WHERE id_denunciante = ? AND tipo = ? AND id_denunciado = ? AND id_post <=> ? AND id_filme <=> ? AND id_feed <=> ? AND status = 'aberta'");
        mysqli_stmt_bind_param($stmt, "isiiii", $idDenunciante, $tipo, $idDenunciado, $idPost, $idFilme, $idFeed);
        mysqli_stmt_execute($stmt);
        return (bool)mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    }

    function criarDenuncia($conn, $idDenunciante, $tipo, $idDenunciado, $idPost, $idFilme, $motivo, $detalhes, $idFeed = null){
        $stmt = mysqli_prepare($conn, "INSERT INTO denuncias (tipo, id_denunciante, id_denunciado, id_post, id_filme, id_feed, motivo, detalhes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "siiiiiss", $tipo, $idDenunciante, $idDenunciado, $idPost, $idFilme, $idFeed, $motivo, $detalhes);
        return mysqli_stmt_execute($stmt);
    }

    // modal de denúncia do site inteiro; denunciar.js preenche o alvo a partir do botão [data-denunciar] clicado
    function modalDenunciaHtml(){
        $motivos = '';
        foreach (motivosDenuncia() as $chave => $nome) {
            $motivos .= '<label class="denuncia-motivo" data-motivo="' . e($chave) . '"><input type="radio" name="motivo" value="' . e($chave) . '"><span>' . e($nome) . '</span><i class="bi bi-check-circle-fill"></i></label>';
        }
        return '
    <div class="modal fade" id="modalDenunciar" tabindex="-1" aria-labelledby="modalDenunciarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content denuncia" id="formDenuncia" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalDenunciarTitulo"><i class="bi bi-flag"></i> <span>Denunciar</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="denuncia-sub">Quem foi denunciado não fica sabendo quem denunciou.</p>
                    <div class="denuncia-motivos">' . $motivos . '</div>
                    <label for="denunciaDetalhes" class="form-label mt-3">Detalhes <span class="text-white-50">(opcional)</span></label>
                    <textarea class="form-control" id="denunciaDetalhes" name="detalhes" rows="3" maxlength="500"></textarea>
                    <div class="error mt-2" id="denunciaErro" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" id="btnEnviarDenuncia"><i class="bi bi-send"></i> Enviar denúncia</button>
                </div>
            </form>
            <div class="modal-content denuncia denuncia-enviada" hidden>
                <div class="modal-body">
                    <span class="excluir-icone" data-tipo="sucesso"><i class="bi bi-check-lg"></i></span>
                    <h5>Denúncia enviada</h5>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal">Fechar</button></div>
            </div>
        </div>
    </div>';
    }

    // filtro SQL que pega todas as denúncias abertas sobre o mesmo conteúdo da denúncia $d
    function filtroConteudoDenuncia($d){
        if ($d["tipo"] === 'feed') return ["tipo = 'feed' AND id_feed = ?", "i", [(int)$d["id_feed"]]];
        return $d["tipo"] === 'post'
            ? ["tipo = 'post' AND id_post = ?", "i", [(int)$d["id_post"]]]
            : ["tipo = 'analise' AND id_filme = ? AND id_denunciado = ?", "ii", [(int)$d["id_filme"], (int)$d["id_denunciado"]]];
    }

    function excluirConteudoDenunciado($conn, $d){
        if ($d["tipo"] === 'post') return !$d["id_post"] || deletarPost($conn, $d["id_post"]);
        if ($d["tipo"] === 'analise') return deleteAnalise($conn, $d["id_filme"], $d["id_denunciado"]);
        if ($d["tipo"] === 'feed') return !$d["id_feed"] || chatSql($conn, "DELETE FROM feed_posts WHERE id = ?", "i", $d["id_feed"]) !== false;
        return true;
    }

    function getDenuncias($conn, $status){
        $stmt = mysqli_prepare($conn, "SELECT d.*, a.username AS denunciante, a.foto AS foto_denunciante,
                b.username AS denunciado, b.foto AS foto_denunciado, b.role AS role_denunciado, b.banido_em, b.suspenso_ate,
                (SELECT COUNT(*) FROM denuncias x WHERE x.id_denunciado = d.id_denunciado AND x.status = 'aberta') AS abertas_contra,
                p.titulo AS post_titulo, p.comentario AS post_texto, p.elemento_pai_id AS post_pai, c.id AS comunidade_id, c.titulo AS comunidade,
                an.comentario AS analise_texto, an.nota AS analise_nota, f.titulo AS filme, f.capa AS filme_capa, fp.texto AS feed_texto
            FROM denuncias d JOIN usuarios a ON a.id = d.id_denunciante JOIN usuarios b ON b.id = d.id_denunciado
            LEFT JOIN post p ON p.id = d.id_post LEFT JOIN comunidades c ON c.id = p.comunidade_id
            LEFT JOIN analises an ON d.tipo = 'analise' AND an.id_filme = d.id_filme AND an.id_usuario = d.id_denunciado
            LEFT JOIN filmes f ON f.id = d.id_filme LEFT JOIN feed_posts fp ON fp.id = d.id_feed
            WHERE d.status = ? ORDER BY " . ($status === 'aberta' ? 'd.criada_em' : 'd.resolvida_em DESC LIMIT 30'));
        mysqli_stmt_bind_param($stmt, "s", $status);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    function getDenunciaById($conn, $id){
        $stmt = mysqli_prepare($conn, "SELECT * FROM denuncias WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: false;
    }

    // descartar (OK) fecha a denúncia (num conteúdo, todas sobre ele); excluir apaga o conteúdo e fecha as dele;
    // suspender/banir pune o autor, fecha todas as abertas contra a pessoa e, numa aba de conteúdo,
    // apaga tudo dela que foi denunciado naquela aba (comentários ou avaliações)
    function resolverDenuncia($conn, $d, $idAdm, $acao){
        $conteudo = $d["tipo"] !== 'usuario';
        $punir = in_array($acao, ['suspender', 'banir'], true);
        if ($acao === 'excluir' && !$conteudo) return false;
        if ($punir && !moderarUsuario($conn, $d["id_denunciado"], $acao)) return false;
        $apagar = [$d];
        if ($punir && $conteudo) {
            $stmt = mysqli_prepare($conn, "SELECT * FROM denuncias WHERE status = 'aberta' AND id_denunciado = ? AND tipo = ?");
            mysqli_stmt_bind_param($stmt, "is", $d["id_denunciado"], $d["tipo"]);
            mysqli_stmt_execute($stmt);
            $apagar = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        }

        if ($punir) [$onde, $tipos, $valores] = ["id_denunciado = ?", "i", [(int)$d["id_denunciado"]]];
        elseif ($conteudo) [$onde, $tipos, $valores] = filtroConteudoDenuncia($d);
        else [$onde, $tipos, $valores] = ["id = ?", "i", [(int)$d["id"]]];

        // fecha antes de apagar: o id_post vira NULL quando a publicação some
        $stmt = mysqli_prepare($conn, "UPDATE denuncias SET status = 'resolvida', acao = ?, resolvida_por = ?, resolvida_em = NOW() WHERE status = 'aberta' AND $onde");
        mysqli_stmt_bind_param($stmt, "si" . $tipos, $acao, $idAdm, ...$valores);
        if (!mysqli_stmt_execute($stmt)) return false;
        if ($acao === 'descartar' || !$conteudo) return true;
        foreach ($apagar as $x) excluirConteudoDenunciado($conn, $x);
        return true;
    }

    function getAllusuarios($conn){
        $command = "SELECT id, username, email, foto, bio, role, suspenso_ate, banido_em FROM usuarios ORDER BY username";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $usuarios = array();

        if($result){
            while($usuario = mysqli_fetch_assoc($result)){
                array_push($usuarios, $usuario);
            }
        }

        return $usuarios;
    }

    function getUsuarioById($conn, $idUsuario){
        $command = "SELECT id, username, foto, bio, role, banner, privado FROM usuarios WHERE id = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $user = false;

        if($result){
            $user = mysqli_fetch_assoc($result);
        }

        return $user;
    }

    function getIdUsuarioByToken($conn,$token){
       
        // conta banida ou suspensa não tem sessão válida, mesmo com token antigo
        $sql = "SELECT t.id_usuario, t.data_expiracao FROM usuario_token t JOIN usuarios u ON u.id = t.id_usuario
                WHERE t.token = ? AND t.data_expiracao > NOW() AND u.banido_em IS NULL AND (u.suspenso_ate IS NULL OR u.suspenso_ate <= NOW())";
    
        $usuarioToken = false;
    
        $stmt = mysqli_prepare($conn, $sql);
    
        mysqli_stmt_bind_param($stmt, "s", $token);
    
        mysqli_stmt_execute($stmt);
    
        $resultado = mysqli_stmt_get_result($stmt);
    
        if($resultado){
            $usuarioToken = mysqli_fetch_assoc($resultado);
        }
    
        return $usuarioToken;
    }

    //cadastro
    function verificarUsernameUsuario($conn, $username){
        $command = "SELECT count(*) AS usernameEmUso FROM usuarios WHERE username = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $usernameEmUso = false;

        if($result){
            $usernameEmUso = mysqli_fetch_assoc($result);
        }

        return $usernameEmUso["usernameEmUso"];
    }

    function verificarEmailUsuario($conn, $email){
        $command = "SELECT count(*) AS emailEmUso FROM usuarios WHERE email = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $emailEmUso = false;

        if($result){
            $emailEmUso = mysqli_fetch_assoc($result);
        }

        return $emailEmUso["emailEmUso"];
    }

    function createUsuario($conn, $username, $email, $password, $foto){
        $command = "INSERT INTO usuarios(username, email, senha, foto) VALUES (?, ?, ?, ?)";

        $passwordCripto = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $passwordCripto, $foto);
        $result = mysqli_stmt_execute($stmt);

        return $result ? mysqli_insert_id($conn) : false;
    }

    // banners pré-definidos do perfil: slug => nome (arquivo em assets/img/banners/<slug>.jpg)
    function bannersPerfil(){
        return ['azul' => 'Azul', 'roxo' => 'Roxo', 'neon' => 'Neon', 'oceano' => 'Oceano', 'aurora' => 'Aurora',
                'floresta' => 'Floresta', 'por-do-sol' => 'Pôr do sol', 'brasa' => 'Brasa', 'cinema' => 'Cinema'];
    }

    // "cinebrasil" (arte da marca) é opção exclusiva de admins
    function bannersDisponiveis($idUsuario){
        return bannersPerfil() + ($idUsuario && ehAdmSite($idUsuario) ? ['cinebrasil' => 'CineBrasil'] : []);
    }

    function bannerPerfil($slug, $idUsuario = null){
        return 'assets/img/banners/' . (isset(bannersDisponiveis($idUsuario)[$slug]) ? $slug : 'azul') . '.jpg';
    }

    // admins do site e contas oficiais ganham o selo; lidos uma vez por requisição
    function marcasUsuarios(){
        static $m;
        if ($m === null) {
            $c = connect();
            $m = ['adm' => [], 'oficial' => []];
            foreach (chatSql($c, "SELECT id, role = 'admin' AS adm, verificado FROM usuarios WHERE role = 'admin' OR verificado = 1") as $u) {
                if ($u["adm"]) $m['adm'][] = (int)$u["id"];
                if ($u["verificado"]) $m['oficial'][] = (int)$u["id"];
            }
            disconnect($c);
        }
        return $m;
    }
    function ehAdmSite($id){ return in_array((int)$id, marcasUsuarios()['adm'], true); }
    function ehOficial($id){ return in_array((int)$id, marcasUsuarios()['oficial'], true); }
    function seloHtml($id){
        return ehAdmSite($id) || ehOficial($id) ? '<i class="bi bi-patch-check-fill selo-oficial" title="Conta verificada" aria-label="Conta verificada"></i>' : '';
    }

    function updateUsuario($conn, $id, $username, $foto, $bio, $banner){
        $command = "UPDATE `usuarios` SET `username`= ?,`foto`= ?, `bio`= ?, `banner` = ?   WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ssssi", $username, $foto, $bio, $banner, $id);
        $result = mysqli_stmt_execute($stmt);

        // o nome da watchlist não é editável: acompanha o username
        $stmt = mysqli_prepare($conn, "UPDATE listas SET titulo = CONCAT('Watchlist de ', ?) WHERE watchlist_de = ?");
        mysqli_stmt_bind_param($stmt, "si", $username, $id);
        mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function tornarAdm($conn, $id){
        $command = "UPDATE `usuarios` SET `role`= 'admin' WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $id);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function removerAdm($conn, $id){
        $command = "UPDATE `usuarios` SET `role`= 'user' WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $id);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    //login
    // Hash descartável com o custo atual do PASSWORD_DEFAULT, guardado em arquivo para ser gerado uma só vez (e não a cada login falho)
    function hashFalsoLogin(){
        static $hash;
        if(!$hash){
            $arquivo = __DIR__ . '/../storage/hash_falso.txt';
            $hash = trim((string)@file_get_contents($arquivo));
            if(!$hash || password_needs_rehash($hash, PASSWORD_DEFAULT)){
                $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                @file_put_contents($arquivo, $hash, LOCK_EX);
            }
        }
        return $hash;
    }

    // $identificador: e-mail, "@usuario" ou "usuario" (o username nunca tem "@", então não há ambiguidade)
    function validaLogin($conn, $identificador, $password){
        $identificador = trim($identificador);
        $porEmail = !str_starts_with($identificador, '@') && str_contains($identificador, '@');
        $campo = $porEmail ? 'email' : 'username';
        $valor = $porEmail ? $identificador : ltrim($identificador, '@');

        $stmt = mysqli_prepare($conn, "SELECT id, username, email, senha, foto, role FROM usuarios WHERE $campo = ?");
        mysqli_stmt_bind_param($stmt, "s", $valor);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: false;

        // conta inexistente também gasta uma verificação de hash: o tempo não revela se o login existe
        $hash = $user ? $user["senha"] : hashFalsoLogin();
        if(!password_verify($password, $hash) || !$user) return false;

        unset($user["senha"]);
        return $user;
    }

    function gerarToken($conn, $user){
        $bytes = random_bytes(16);
        $token = bin2hex($bytes);
    
        $validade = date('Y-m-d H:i:s', strtotime('+30 days'));
    
        $sql = "Insert into usuario_token(id_usuario, token, data_expiracao) values (?, ?, ?)";
    
        $stmt = mysqli_prepare($conn, $sql);
    
        mysqli_stmt_bind_param($stmt,"iss",$user["id"], $token, $validade);
    
        $result = mysqli_stmt_execute($stmt);
    
        return $result ? $token : false;    
    }

    //filme
    // link limpo da página da pessoa (.htaccess): pessoa/52583-wagner-moura
    function urlPessoa($id, $nome){
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(strtr((string)$nome, ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n','Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','É'=>'E','Ê'=>'E','Í'=>'I','Ó'=>'O','Ô'=>'O','Õ'=>'O','Ú'=>'U','Ç'=>'C']))), '-');
        return "pessoa/" . (int)$id . ($slug !== '' ? "-$slug" : '');
    }

    // lista de créditos (direção/elenco) vinda do formulário: JSON [{id, nome, personagem}] só com pessoas do TMDb, normalizado
    function creditosJson($bruto, $max = 40){
        $lista = [];
        foreach((array)json_decode((string)$bruto, true) as $p){
            if(!is_array($p) || (int)($p['id'] ?? 0) <= 0 || trim((string)($p['nome'] ?? '')) === '') continue;
            $foto = (string)($p['foto'] ?? '');
            $lista[(int)$p['id']] = ['id' => (int)$p['id'], 'nome' => mb_substr(trim($p['nome']), 0, 100), 'personagem' => mb_substr(trim((string)($p['personagem'] ?? '')), 0, 100),
                'foto' => str_starts_with($foto, 'https://image.tmdb.org/t/p/') && strlen($foto) < 200 ? $foto : null];
        }
        return $lista ? json_encode(array_slice(array_values($lista), 0, $max), JSON_UNESCAPED_UNICODE) : null;
    }

    // campo de direção/elenco com busca de pessoas (creditos.js); $valor é o JSON salvo
    function campoCreditos($rotulo, $nome, $valor, $comPersonagem, $id){
        return '<div class="creditos-campo" data-personagem="' . ($comPersonagem ? 1 : 0) . '">
            <label class="form-label" for="' . $id . '">' . e($rotulo) . '</label>
            <input type="hidden" name="' . $nome . '" value="' . e((string)$valor) . '">
            <div class="creditos-chips"></div>
            <input type="search" class="form-control" id="' . $id . '" placeholder="Buscar pessoa pelo nome" autocomplete="off" maxlength="100">
            <ul class="tmdb-resultados creditos-resultados" aria-live="polite"></ul>
        </div>';
    }

    // texto de formulário opcional: vazio vira NULL, com limite de tamanho
    function textoOuNulo($texto, $max){ return mb_substr(trim((string)$texto), 0, $max) ?: null; }

    function createFilme($conn, $id, $titulo, $dataLancamento, $sinopse, $capa, $foto, $idTmdb = null){
        $command = "INSERT INTO filmes(id, id_tmdb, titulo, dataDeLancamento, sinopse, capa, foto) values (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "iisssss", $id, $idTmdb, $titulo, $dataLancamento, $sinopse, $capa, $foto);
        $result = mysqli_stmt_execute($stmt);

        return $result ? $id : false;
    }

    // id do filme que responde por $id: ele mesmo ou, se for o id do TMDb de um filme cadastrado com outro id, o desse filme; null se não há
    function idFilmeNoSite($conn, $id){
        $linha = chatSql($conn, "SELECT id FROM filmes WHERE id = ? OR id_tmdb = ? ORDER BY id = ? DESC, id LIMIT 1", "iii", $id, $id, $id)[0] ?? null;
        return $linha ? (int)$linha["id"] : null;
    }

    function getFilmeById($conn, $id){
        $command = "SELECT id, id_tmdb, titulo, dataDeLancamento ,sinopse, capa, foto, direcao, elenco FROM filmes WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $filme = false;

        if($result){
            $filme = mysqli_fetch_assoc($result);
        }

        return $filme;
    }

    function getAllFilmes($conn){
        $command = "SELECT id, titulo, capa, foto, dataDeLancamento FROM filmes";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $filmes = array();

        if($result){
            while($filme = mysqli_fetch_assoc($result)){
                array_push($filmes, $filme);
            }
        }

        return $filmes;
    }

    function deleteFilme($conn, $id){
        $command = "DELETE FROM filmes WHERE id = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $id);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    //analise
    function createAnalise($conn, $idFilme, $idUsuario, $comentario, $nota){
        $command = "INSERT INTO analises(id_filme, id_usuario, comentario, nota) values (?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "iisd", $idFilme, $idUsuario, $comentario, $nota);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function deleteAnalise($conn, $idFilme, $idUsuario){
        permitirAvaliacaoRetida($conn, $idFilme, $idUsuario);
        $command = "DELETE FROM analises WHERE id_filme = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function updateAnalise($conn, $idFilme, $idUsuario, $comentario, $nota){
        $command = "UPDATE `analises` SET `comentario`= ?,`nota`= ?  WHERE id_filme = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "sdii", $comentario, $nota, $idFilme, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    // ---------- Watchlist ----------
    // a watchlist é uma lista comum do usuário marcada com watchlist_de = id do dono (UNIQUE: uma por usuário).
    // Sempre existe: é criada na primeira vez que alguém pede por ela. Pode ser editada, nunca excluída.
    function idWatchlist($conn, $idUsuario){
        $buscar = function() use ($conn, $idUsuario){
            $stmt = mysqli_prepare($conn, "SELECT id FROM listas WHERE watchlist_de = ?");
            mysqli_stmt_bind_param($stmt, "i", $idUsuario);
            mysqli_stmt_execute($stmt);
            return mysqli_fetch_row(mysqli_stmt_get_result($stmt))[0] ?? null;
        };
        $id = $buscar();
        if (!$id) {
            $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO listas (titulo, descricao, idCriadorLista, watchlist_de) SELECT CONCAT('Watchlist de ', username), '', id, id FROM usuarios WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $idUsuario);
            mysqli_stmt_execute($stmt);
            $id = $buscar();
        }
        return (int)$id;
    }

    function naWatchlist($conn, $idUsuario, $idFilme){
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM lista_filmes lf JOIN listas l ON l.id = lf.id_lista WHERE l.watchlist_de = ? AND lf.id_filme = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idFilme);
        mysqli_stmt_execute($stmt);
        return (bool)mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    }

    // adiciona se não está, remove se está; devolve o novo estado
    function alternarWatchlist($conn, $idUsuario, $idFilme){
        $esta = naWatchlist($conn, $idUsuario, $idFilme);
        $esta ? removeFilmeLista($conn, idWatchlist($conn, $idUsuario), $idFilme)
              : addFilmeInLista($conn, idWatchlist($conn, $idUsuario), $idFilme);
        return !$esta;
    }

    function removerDaWatchlist($conn, $idUsuario, $idFilme){
        $stmt = mysqli_prepare($conn, "DELETE lf FROM lista_filmes lf JOIN listas l ON l.id = lf.id_lista WHERE l.watchlist_de = ? AND lf.id_filme = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idFilme);
        mysqli_stmt_execute($stmt);
    }

    function getWatchlist($conn, $idUsuario){
        $stmt = mysqli_prepare($conn, "SELECT f.id, f.titulo, f.capa FROM lista_filmes lf JOIN listas l ON l.id = lf.id_lista JOIN filmes f ON f.id = lf.id_filme WHERE l.watchlist_de = ? ORDER BY lf.ordem");
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    function jaAnalisei($conn, $idFilme, $idUsuario){
        $command = "SELECT count(*) AS existeAnalise FROM analises WHERE id_filme = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $analisou = false;

        if($result){
            $ExisteAnalise = mysqli_fetch_assoc($result);
        }

        if($ExisteAnalise["existeAnalise"] == 1){
            $analisou = true;
        }

        return $analisou;
    }

    function getAnalisesByIdFilme($conn, $idFilme){
        $command = "SELECT id_filme, id_usuario, comentario, nota, curtidas FROM analises WHERE id_filme = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idFilme);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $analises = array();

        if($result){
            while($analise = mysqli_fetch_assoc($result)){
                if(!isAvaliacaoRetida($conn, $analise["id_filme"], $analise["id_usuario"])){
                    array_push($analises, $analise);
                }
            }
        }

        return $analises;
    }

    // análises visíveis do filme com autor, contagem de votos e o voto de quem está logado
    function getAnalisesFilmeComVotos($conn, $idFilme, $idLogado){
        $command = "SELECT a.id_filme, a.id_usuario, a.comentario, a.nota, a.criado_em, u.username, u.foto,
                COALESCE(SUM(v.voto = 1), 0) AS up, COALESCE(SUM(v.voto = -1), 0) AS down,
                COALESCE(MAX(CASE WHEN v.id_usuario = ? THEN v.voto END), 0) AS meu_voto
            FROM analises a
            JOIN usuarios u ON u.id = a.id_usuario
            LEFT JOIN votos_analises v ON v.id_filme = a.id_filme AND v.id_autor = a.id_usuario
            WHERE a.id_filme = ?
              AND NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)
              AND NOT EXISTS (SELECT 1 FROM bloqueios b WHERE b.id_bloqueador = a.id_usuario AND b.id_bloqueado = ?)
              AND " . sqlPerfilVisivel('a.id_usuario', $idLogado) . "
            GROUP BY a.id_filme, a.id_usuario
            ORDER BY a.criado_em DESC";
        $stmt = mysqli_prepare($conn, $command);
        $idLogado = (int)$idLogado;
        mysqli_stmt_bind_param($stmt, "iii", $idLogado, $idFilme, $idLogado);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    // mesmo voto de novo desfaz; voto oposto troca
    function votarAnalise($conn, $idFilme, $idAutor, $idUsuario, $voto){
        $stmt = mysqli_prepare($conn, "SELECT voto FROM votos_analises WHERE id_filme = ? AND id_autor = ? AND id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "iii", $idFilme, $idAutor, $idUsuario);
        mysqli_stmt_execute($stmt);
        $atual = mysqli_fetch_row(mysqli_stmt_get_result($stmt));

        if ($atual && (int)$atual[0] === $voto) {
            $stmt = mysqli_prepare($conn, "DELETE FROM votos_analises WHERE id_filme = ? AND id_autor = ? AND id_usuario = ?");
            mysqli_stmt_bind_param($stmt, "iii", $idFilme, $idAutor, $idUsuario);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO votos_analises (id_filme, id_autor, id_usuario, voto) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE voto = VALUES(voto)");
            mysqli_stmt_bind_param($stmt, "iiii", $idFilme, $idAutor, $idUsuario, $voto);
        }
        return mysqli_stmt_execute($stmt);
    }

    function getAnalisesByIdUsuario($conn, $idUsuario){
        $command = "SELECT id_filme, id_usuario, comentario, nota, curtidas, criado_em FROM analises WHERE id_usuario = ? ORDER BY criado_em DESC";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $analises = array();

        if($result){
            while($analise = mysqli_fetch_assoc($result)){
                if(!isAvaliacaoRetida($conn, $analise["id_filme"], $analise["id_usuario"])){
                    array_push($analises, $analise);
                }
            }
        }

        return $analises;
    }

    function getAnaliseById($conn, $idFilme, $idUsuario){
        $command = "SELECT id_filme, id_usuario, comentario, nota, curtidas FROM analises WHERE id_filme = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $analise = false;

        if($result){
            $analise = mysqli_fetch_assoc($result);
        }

        return $analise;
    }

    function isAnaliseRetida($conn, $idFilme, $idUsuario){
        $command = "SELECT count(*) as isRetida FROM `avaliacoesretidas` WHERE idFilme = ? AND idUsuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $analise = false;

        if($result){
            $analise = mysqli_fetch_assoc($result);
        }

        if($analise["isRetida"] > 0){
            return true;
        }

        return false;
    }

    // estrela com preenchimento parcial (0–100%): a parte vazia fica apagada
    function estrelaHtml($pct, $valor = null){
        return '<span class="est"' . ($valor ? ' data-value="' . (int)$valor . '"' : '') . ' style="--p:' . (int)$pct . '%"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></span>';
    }

    function gerarEstrelas($nota){
        $estrelas = '';
        for ($i = 1; $i <= 5; $i++) $estrelas .= estrelaHtml(max(0, min(1, $nota - $i + 1)) * 100);
        return '<span class="estrelas" aria-label="' . number_format((float)$nota, 1, '.', '') . ' de 5">' . $estrelas . '</span>';
    }

    //lista
    function createLista($conn, $titulo, $descricao, $idUsuarioCriador){
        $command = "INSERT INTO listas(titulo, descricao, idCriadorLista) values (?, ?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ssi", $titulo, $descricao, $idUsuarioCriador);
        $result = mysqli_stmt_execute($stmt);

        return $result ? mysqli_insert_id($conn) : false;
    }

    function deleteLista($conn, $idLista){
        removeAllFilmesLista($conn, $idLista);
        removeAllListasSalvas($conn, $idLista);

        $command = "DELETE FROM listas WHERE id = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idLista);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function updateLista($conn, $idLista, $novoNome, $novaDescricao){
        $command = "UPDATE `listas` SET `titulo`= ?, `descricao` = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ssi", $novoNome, $novaDescricao, $idLista);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function getListaById($conn, $idLista){
        $command = "SELECT id, titulo, descricao, idCriadorLista, watchlist_de, privada FROM listas WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idLista);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $lista = false;

        if($result){
            $lista = mysqli_fetch_assoc($result);
        }

        return $lista;
    }

    function getAllListas($conn){
        $command = "SELECT id, titulo, descricao, idCriadorLista, watchlist_de, privada FROM listas WHERE watchlist_de IS NULL"; // watchlists não entram na vitrine pública

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $listas = array();

        if($result){
            while($lista = mysqli_fetch_assoc($result)){
                array_push($listas, $lista);
            }
        }

        return $listas;
    }

    function addFilmeInLista($conn, $idLista, $idFilme){
        $command = "INSERT INTO lista_filmes(id_lista, id_filme) values(?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idLista, $idFilme);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    // adiciona vários filmes de uma vez; ignora ids que não são filmes e os que já estão na lista
    function addFilmesInLista($conn, $idLista, $idsFilmes){
        $validos = array_intersect(array_map('intval', (array)$idsFilmes), array_map('intval', array_column(getAllFilmes($conn), 'id')));
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO lista_filmes(id_lista, id_filme) VALUES (?, ?)");
        foreach (array_unique($validos) as $idFilme) {
            mysqli_stmt_bind_param($stmt, "ii", $idLista, $idFilme);
            mysqli_stmt_execute($stmt);
        }
        return count($validos);
    }

    // aba (modal) com todos os filmes e busca; os que já estão na lista aparecem marcados e travados
    function seletorFilmesHtml($conn, $idsNaLista = [], $botao = 'Adicionar'){
        $itens = '';
        $filmes = getAllFilmes($conn);
        usort($filmes, fn($a, $b) => strcoll($a["titulo"], $b["titulo"]));
        foreach ($filmes as $filme) {
            $naLista = in_array((int)$filme["id"], array_map('intval', $idsNaLista), true);
            $itens .= '<button type="button" class="seletor-filme" data-id="' . (int)$filme["id"] . '" data-busca="' . e(mb_strtolower($filme["titulo"])) . '" aria-pressed="' . ($naLista ? 'true' : 'false') . '"' . ($naLista ? ' disabled title="Já está na lista"' : '') . '>'
                . '<img src="' . e($filme["capa"]) . '" alt="" loading="lazy"><span class="seletor-check"><i class="bi bi-check-lg"></i></span>'
                . '<span class="seletor-nome">' . e($filme["titulo"]) . '<small>' . e(substr($filme["dataDeLancamento"] ?? '', 0, 4)) . '</small></span></button>';
        }
        return '
        <div class="modal fade" id="modalSeletorFilmes" tabindex="-1" aria-labelledby="modalSeletorFilmesTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
                <div class="modal-content seletor">
                    <div class="modal-header seletor-topo">
                        <h5 class="modal-title" id="modalSeletorFilmesTitulo">Adicionar filmes</h5>
                        <label class="seletor-busca"><i class="bi bi-search"></i><input type="search" id="buscaSeletor" maxlength="100" placeholder="Buscar filme" autocomplete="off" aria-label="Buscar filme"></label>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="seletor-grid">' . $itens . '</div>
                        <p class="empty-note" id="seletorVazio" hidden>Nenhum filme encontrado.</p>
                    </div>
                    <div class="modal-footer seletor-rodape">
                        <span id="seletorQnt">Nenhum filme selecionado</span>
                        <button type="button" class="comu-btn" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary btn-pilula" id="seletorConfirmar" disabled><i class="bi bi-plus-lg"></i> ' . e($botao) . '</button>
                    </div>
                </div>
            </div>
        </div>';
    }

    function removeFilmeLista($conn, $idLista, $idFilme){
        $command = "DELETE FROM lista_filmes WHERE id_lista = ? AND id_filme = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idLista, $idFilme);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function removeAllFilmesLista($conn, $idLista){
        $command = "DELETE FROM lista_filmes WHERE id_lista = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idLista);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function removeAllListasSalvas($conn, $idLista){
        $command = "DELETE FROM listas_salvas WHERE id_lista = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idLista);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    // a watchlist vem sempre primeiro
    function getListasByIdUsuario($conn, $idUsuario){
        idWatchlist($conn, $idUsuario);
        $command = "SELECT id, titulo, descricao, idCriadorLista, watchlist_de, privada FROM listas WHERE idCriadorLista = ? ORDER BY watchlist_de IS NULL, id";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $listas = array();

        if($result){
            while($lista = mysqli_fetch_assoc($result)){
                array_push($listas, $lista);
            }
        }

        return $listas;
    }

    function getIdListasUsuarioByIdFilme($conn, $idFilme, $idCriador){
        $command = "SELECT lf.id_lista 
                    FROM lista_filmes lf 
                    INNER JOIN listas l ON lf.id_lista = l.id 
                    WHERE lf.id_filme = ? AND l.idCriadorLista = ?";
    
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idCriador);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $listas = array();

        if($result){
            while($lista = mysqli_fetch_assoc($result)){
                array_push($listas, $lista);
            }
        }

        return $listas;
    }


    function getFilmesInLista($conn, $idLista){
        $command = "SELECT id_filme FROM lista_filmes WHERE id_lista = ? ORDER BY ordem"; // ordem de inserção: o primeiro adicionado vem primeiro

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idLista);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $filmes = array();

        if($result){
            while($filme = mysqli_fetch_assoc($result)){
                array_push($filmes, $filme);
            }
        }

        return $filmes;
    }

    // vezes que a lista foi salva por outras pessoas (é a relevância dela)
    function salvamentosLista($conn, $idLista){
        return (int)chatSql($conn, "SELECT COUNT(*) AS n FROM listas_salvas s JOIN listas l ON l.id = s.id_lista WHERE s.id_lista = ? AND s.id_usuario <> l.idCriadorLista", "i", $idLista)[0]["n"];
    }

    function salvarLista($conn, $idLista, $idUsuario){
        $command = "INSERT INTO listas_salvas(id_lista, id_usuario) values(?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idLista, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function removerListaSalva($conn, $idLista, $idUsuario){
        $command = "DELETE FROM listas_salvas WHERE id_lista = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idLista, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function getListasSalvas($conn, $idUsuario){
        $command = "SELECT id_lista FROM listas_salvas WHERE id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $listas = array();

        if($result){
            while($lista = mysqli_fetch_assoc($result)){
                array_push($listas, $lista);
            }
        }

        return $listas;
    }

    //comunidade
    function createComunidade($conn, $titulo, $descricao, $criadorId, $donoId, $dataCriacao, $capa, $banner){
        $command = "INSERT INTO comunidades(titulo, descricao, criador_id, dono_id, criado_em, capa, banner) VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ssiisss", $titulo, $descricao, $criadorId, $donoId, $dataCriacao, $capa, $banner);
        $result = mysqli_stmt_execute($stmt);
        if(!$result) return false;

        $idComunidade = mysqli_insert_id($conn);
        tornarDonoComunidade($conn, $idComunidade, $donoId);
        return $idComunidade;
    }

    function cardComunidadeHtml($conn, $comunidade){
        $qntMembros = getQntUsuariosComunidade($conn, $comunidade["id"])["qntUsers"];
        $criador = getUsuarioById($conn, $comunidade["criador_id"]);
        return '<a class="comu-card" href="comunidade.php?id=' . (int)$comunidade["id"] . '" data-relevancia="' . (int)$qntMembros . '" data-data="' . e($comunidade["criado_em"] ?? '') . '">
                <div class="comu-banner" style="background-image: url(\'' . e($comunidade["banner"]) . '\')"></div>
                <div class="comu-body">
                    <img class="comu-avatar" src="' . e($comunidade["capa"]) . '" alt="">
                    <div class="comu-text">
                        <h2>' . (!empty($comunidade["privada"]) ? '<i class="bi bi-lock-fill" title="Privada"></i> ' : '') . e($comunidade["titulo"]) . '</h2>
                        <p>' . e($comunidade["descricao"]) . '</p>
                        <span class="comu-meta"><i class="bi bi-people"></i> ' . (int)$qntMembros . ' membros · por ' . e($criador["username"] ?? 'usuário removido') . '</span>
                    </div>
                </div>
            </a>';
    }

    // busca geral: texto em qualquer parte do campo; % e _ digitados valem como texto
    function buscarNaTabela($conn, $sql, $termo){
        $like = '%' . addcslashes($termo, '%_\\') . '%';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $like);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    function getAllComunidades($conn){
        $command = "SELECT id, titulo, descricao, criador_id, capa, banner, privada, criado_em FROM comunidades";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $comunidades = array();

        if($result){
            while($comunidade = mysqli_fetch_assoc($result)){
                array_push($comunidades, $comunidade);
            }
        }

        return $comunidades;
    }

    function getComunidadeById($conn, $id){
        $command = "SELECT id, titulo, descricao, criador_id, dono_id, criado_em, capa, banner, dono_id, privada FROM comunidades WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $comunidade = false;

        if($result){
            $comunidade = mysqli_fetch_assoc($result);
        }

        return $comunidade;
    }

    function getIdsComunidadesByIdUsuario($conn, $idUsuario){
        $command = "SELECT id_comunidade, id_usuario FROM comunidade_usuarios WHERE id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $idsComunidades = array();

        if($result){
            while($idComunidade = mysqli_fetch_assoc($result)){
                array_push($idsComunidades, $idComunidade);
            }
        }

        return $idsComunidades;
    }

    function getQntUsuariosComunidade($conn, $idComunidade){
        $command = "SELECT count(id_comunidade) as qntUsers FROM comunidade_usuarios WHERE id_comunidade = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idComunidade);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $qntUsuarios = false;

        if($result){
            $qntUsuarios = mysqli_fetch_assoc($result);
        }

        return $qntUsuarios;
    }

    function getAllIdsMembrosComunidade($conn, $idComunidade, $idDono){
        $command = "SELECT id_usuario FROM comunidade_usuarios WHERE id_comunidade = ? AND id_usuario != ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idDono);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $idsUsuarios = array();

        if($result){
            while($idUsuario = mysqli_fetch_assoc($result)){
                array_push($idsUsuarios, $idUsuario);
            }
        }

        return $idsUsuarios;
    }

    function addMembroComunidade($conn, $idComunidade, $idUsuario){
        $command = "INSERT INTO comunidade_usuarios(id_comunidade, id_usuario) values(?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function removeMembroComunidade($conn, $idComunidade, $idUsuario){
        $command = "DELETE FROM `comunidade_usuarios` WHERE id_comunidade = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function isMembro($conn, $idComunidade, $idUsuario){
        $command = "SELECT id_usuario FROM comunidade_usuarios WHERE id_comunidade = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $user = false;

        if($result){
            $user = mysqli_fetch_assoc($result);
        }

        return $user;
    }

    function tornarAdmComunidade($conn, $idComunidade, $idUsuario){
        $command = "INSERT INTO comunidade_adm(id_comunidade, id_usuario) VALUES (?,?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii",$idComunidade, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function removerAdmComunidade($conn, $idComunidade, $idUsuario){
        $command = "DELETE FROM comunidade_adm WHERE id_comunidade = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    // admin do site, dono ou Adm da comunidade podem reter/liberar/excluir conteúdo dela
    function podeModerarComunidade($conn, $idComunidade, $idUsuario){
        if(!$idUsuario) return false;
        $comunidade = getComunidadeById($conn, $idComunidade);
        return $comunidade && (isAdm($conn, $idUsuario) || isDonoComunidade($conn, $idComunidade, $idUsuario) || isAdmComunidade($conn, $idComunidade, $idUsuario));
    }

    // para endpoints de moderação: o post existe e quem chama pode moderar a comunidade dele, senão encerra
    function exigirModeradorDoPost($conn, $idPost){
        $idUsuario = exigirLogin($conn);
        $post = getPostById($conn, $idPost);
        if(!$post || !podeModerarComunidade($conn, $post["comunidade_id"], $idUsuario)){
            responderJson(['sucess' => false, 'success' => false, 'mensagem' => 'Acesso negado.'], 403);
        }
        // quem modera a comunidade não libera nem apaga a própria publicação retida: só o admin do site decide
        if($post["usuario_id"] == $idUsuario && !isAdm($conn, $idUsuario) && isPostRetido($conn, $post["id"])){
            responderJson(['sucess' => false, 'success' => false, 'mensagem' => 'Sua publicação está em revisão pela moderação do site.'], 403);
        }
        return $post;
    }

    // cartão de conteúdo retido: chip com o tipo, onde foi feito, autor, conteúdo e a origem (post respondido ou filme)
    function cartaoRetidoHtml($tipo, $rotulo, $icone, $ondeHtml, $autor, $dataHora, $extraAutor, $corpoHtml, $origemHtml, $dados, $comAcoes = true){
        return '
            <article class="retido" data-tipo-retido="' . $tipo . '" ' . $dados . '>
                <header class="retido-cab">
                    <span class="retido-tipo"><i class="bi ' . $icone . '"></i> ' . $rotulo . '</span>
                    ' . ($ondeHtml ? '<span class="retido-onde">' . $ondeHtml . '</span>' : '') . '
                    <time datetime="' . e($dataHora) . '">' . tempoRelativo($dataHora) . '</time>
                </header>
                <div class="retido-autor">
                    <a href="perfil.php?id=' . (int)$autor["id"] . '"><img src="' . e($autor["foto"]) . '" alt="" class="membro-foto"></a>
                    <a href="perfil.php?id=' . (int)$autor["id"] . '" class="membro-nome">' . e($autor["username"]) . '</a>
                    ' . $extraAutor . '
                </div>
                ' . $corpoHtml . '
                ' . $origemHtml . '
                ' . ($comAcoes ? '<footer class="retido-rodape">
                    <div class="membro-acoes retido-acoes">
                        <a href="#" data-retido="excluir"><i class="bi bi-trash3"></i> Excluir</a>
                        <a href="#" data-retido="liberar"><i class="bi bi-check2"></i> Liberar</a>
                    </div>
                </footer>' : '<footer class="retido-rodape"><span class="painel-aviso"><i class="bi bi-hourglass-split"></i> Em revisão pelo admin do site</span></footer>') . '

            </article>';
    }

    // aba Retidos do gerenciar comunidade e central de comentários retidos ($comComunidade mostra em qual comunidade foi feito)
    function retidoHtml($conn, $post, $comComunidade = false){
        $autor = getUsuarioById($conn, $post["usuario_id"]);
        $id = (int)$post["id"];
        $pai = $post["elemento_pai_id"] ? getPostById($conn, $post["elemento_pai_id"]) : null;
        $ehResposta = $pai && $pai["elemento_pai_id"];
        $raiz = $ehResposta ? getPostById($conn, $pai["elemento_pai_id"]) : $pai;

        if (!$post["elemento_pai_id"]) [$tipo, $rotulo, $icone] = ['publicacao', 'Publicação', 'bi-file-earmark-text'];
        elseif ($ehResposta) [$tipo, $rotulo, $icone] = ['comentario', 'Resposta', 'bi-reply'];
        else [$tipo, $rotulo, $icone] = ['comentario', 'Comentário', 'bi-chat-left-text'];

        $comunidade = $comComunidade ? getComunidadeById($conn, $post["comunidade_id"]) : null;
        $onde = $comunidade ? 'em <a href="comunidade.php?id=' . (int)$comunidade["id"] . '"><i class="bi bi-people"></i> ' . e($comunidade["titulo"]) . '</a>' : '';

        $origem = '';
        if ($pai) {
            $autorPai = getUsuarioById($conn, $pai["usuario_id"]);
            $trecho = mb_strimwidth(trim(html_entity_decode(strip_tags(mencoesComoTexto($conn, $pai["comentario"])), ENT_QUOTES, 'UTF-8')), 0, 140, '…');
            $origem = '
                <a class="retido-origem" href="post.php?idPost=' . (int)($raiz["id"] ?? 0) . '#comentarios">
                    <span class="retido-origem-rotulo">' . ($ehResposta ? 'Respondendo a' : 'Na publicação') . '</span>
                    <span class="retido-origem-linha">
                        <img src="' . e($autorPai["foto"] ?? '') . '" alt="" class="retido-origem-foto">
                        <span class="retido-origem-texto">
                            <strong>' . ($ehResposta ? '@' . e($autorPai["username"] ?? '') : e($pai["titulo"])) . '</strong>
                            <small>' . e($trecho) . '</small>
                        </span>
                        <i class="bi bi-arrow-up-right"></i>
                    </span>
                </a>';
        }
        $corpo = ($post["titulo"] !== '' && !$post["elemento_pai_id"] ? '<h3 class="retido-titulo">' . e($post["titulo"]) . '</h3>' : '')
            . '<div class="post-conteudo retido-conteudo">' . mencoesParaLinks($conn, sanitizeHtml($post["comentario"])) . '</div>';

        return cartaoRetidoHtml($tipo, $rotulo, $icone, $onde, $autor, $post["data_hora"], '', $corpo, $origem,
            'id="retido-' . $id . '" data-tipo="post" data-id="' . $id . '"',
            !($post["usuario_id"] == idUsuarioLogado($conn) && !isAdm($conn, idUsuarioLogado($conn)))); // o autor-moderador só vê
    }

    // ---------- Central de comentários retidos (admin do site) ----------
    function getTodosPostsRetidos($conn){
        return mysqli_fetch_all(mysqli_query($conn, "SELECT p.* FROM postsretidos r JOIN post p ON p.id = r.idPost ORDER BY p.data_hora DESC"), MYSQLI_ASSOC);
    }

    function getTodosFeedRetidos($conn){
        return chatSql($conn, "SELECT id, id_usuario, texto, midia, midia_tipo, id_filme, retido_em FROM feed_posts WHERE retido_em IS NOT NULL ORDER BY retido_em DESC");
    }

    function feedRetidoHtml($conn, $p){
        $autor = getUsuarioById($conn, $p["id_usuario"]);
        $midia = $p["midia"] ? ($p["midia_tipo"] === 'video' ? '<video class="feed-midia" src="' . e($p["midia"]) . '" controls preload="metadata"></video>' : '<img class="feed-midia" src="' . e($p["midia"]) . '" alt="" loading="lazy">') : '';
        $corpo = '<div class="post-conteudo retido-conteudo">' . textoComMencoes($conn, $p["texto"]) . '</div>' . $midia;
        return cartaoRetidoHtml('feed', 'Post do feed', 'bi-chat-square-text', '', $autor, $p["retido_em"], '', $corpo, '', 'id="retido-feed-' . (int)$p["id"] . '" data-tipo="feed" data-id="' . (int)$p["id"] . '"');
    }

    function getTodasAvaliacoesRetidas($conn){
        return mysqli_fetch_all(mysqli_query($conn, "SELECT a.id_filme, a.id_usuario, a.comentario, a.nota, a.criado_em, f.titulo AS filme, f.capa AS filme_capa, f.dataDeLancamento
            FROM avaliacoesretidas r JOIN analises a ON a.id_filme = r.idFilme AND a.id_usuario = r.idUsuario JOIN filmes f ON f.id = a.id_filme
            ORDER BY a.criado_em DESC"), MYSQLI_ASSOC);
    }

    function avaliacaoRetidaHtml($conn, $a){
        $autor = getUsuarioById($conn, $a["id_usuario"]);
        $onde = 'em <a href="filme.php?id=' . (int)$a["id_filme"] . '"><i class="bi bi-film"></i> ' . e($a["filme"]) . '</a>';
        $temTexto = $a["comentario"] !== '' && $a["comentario"] !== null;
        $corpo = '
                <div class="retido-avaliacao">
                    <a href="filme.php?id=' . (int)$a["id_filme"] . '" class="retido-poster" title="' . e($a["filme"]) . '"><img src="' . e($a["filme_capa"]) . '" alt=""><span>' . e(substr($a["dataDeLancamento"] ?? '', 0, 4)) . '</span></a>
                    ' . ($temTexto ? '<div class="post-conteudo retido-conteudo">' . textoComMencoes($conn, $a["comentario"]) . '</div>' : '<p class="retido-sem-texto">Só a nota, sem comentário.</p>') . '
                </div>';
        return cartaoRetidoHtml('avaliacao', 'Avaliação', 'bi-star-fill', $onde, $autor, $a["criado_em"], '<span class="retido-nota">' . gerarEstrelas($a["nota"]) . '</span>', $corpo, '',
            'data-tipo="avaliacao" data-filme="' . (int)$a["id_filme"] . '" data-usuario="' . (int)$a["id_usuario"] . '"');
    }

    // pendências mostradas no menu de administração
    function contagensAdmin($conn){
        $r = mysqli_fetch_row(mysqli_query($conn, "SELECT (SELECT COUNT(*) FROM denuncias WHERE status = 'aberta'),
            (SELECT COUNT(*) FROM postsretidos) + (SELECT COUNT(*) FROM avaliacoesretidas),
            (SELECT COUNT(*) FROM sugestoes WHERE status = 'aberta') + (SELECT COUNT(DISTINCT id_filme) FROM reportes_filme WHERE status = 'aberto')"));
        return ['denuncias' => (int)$r[0], 'retidos' => (int)$r[1], 'sugestoes' => (int)$r[2]];
    }

    // filme no formato do TMDb (id, title, poster_path...) para as grades de JS; poster_url vale para capa local
    function filmeComoTmdb($f){
        return ['id' => (int)$f['id'], 'title' => $f['titulo'], 'release_date' => $f['dataDeLancamento'], 'poster_path' => null, 'poster_url' => $f['capa']];
    }

    function motivosReporteFilme(){
        return ['info' => 'Título, data ou sinopse errados', 'imagem' => 'Capa ou imagem errada', 'nao_br' => 'Não é um filme brasileiro',
            'duplicado' => 'Filme duplicado', 'improprio' => 'Conteúdo impróprio', 'outro' => 'Outro motivo'];
    }

    // fecha os reportes abertos de um filme com a ação tomada (ok, editado ou excluido)
    function resolverReportesFilme($conn, $idFilme, $acao, $eu){
        chatSql($conn, "UPDATE reportes_filme SET status = 'resolvido', acao = ?, resolvido_por = ?, resolvido_em = NOW() WHERE id_filme = ? AND status = 'aberto'", "sii", $acao, $eu, $idFilme);
    }

    // apaga o filme e tudo o que depende dele; ele entra em filmes_removidos para não voltar pelo TMDb
    function excluirFilme($conn, $idFilme, $eu){
        $filme = getFilmeById($conn, $idFilme);
        if (!$filme) return false;
        mysqli_begin_transaction($conn);
        try {
            chatSql($conn, "INSERT IGNORE INTO filmes_removidos (id, titulo, removido_por) VALUES (?, ?, ?)", "isi", $idFilme, $filme["titulo"], $eu);
            // o id do TMDb também, senão abrir o filme por lá o cadastraria de novo
            chatSql($conn, "INSERT IGNORE INTO filmes_removidos (id, titulo, removido_por) SELECT id_tmdb, titulo, ? FROM filmes WHERE id = ? AND id_tmdb IS NOT NULL", "ii", $eu, $idFilme);
            foreach (["DELETE FROM votos_analises WHERE id_filme = ?", "DELETE FROM avaliacoesretidas WHERE idFilme = ?", "DELETE FROM analises WHERE id_filme = ?",
                "DELETE FROM lista_filmes WHERE id_filme = ?", "DELETE FROM watchlist WHERE id_filme = ?", "UPDATE feed_posts SET id_filme = NULL WHERE id_filme = ?",
                "UPDATE sugestoes SET id_filme = NULL WHERE id_filme = ?", "DELETE FROM filmes WHERE id = ?"] as $sql) chatSql($conn, $sql, "i", $idFilme);
            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            return false;
        }
        resolverReportesFilme($conn, $idFilme, 'excluido', $eu);
        foreach ([$filme["capa"], $filme["foto"]] as $arquivo) {
            if (str_starts_with($arquivo, 'uploads/filmes/') && is_file(__DIR__ . "/../$arquivo")) @unlink(__DIR__ . "/../$arquivo");
        }
        @unlink(__DIR__ . "/../storage/tmdb/" . (int)$idFilme . "-v5.json");
        return true;
    }

    // marca a sugestão como atendida e avisa quem sugeriu
    function atenderSugestao($conn, $idSugestao, $idFilme, $eu){
        $s = chatSql($conn, "SELECT * FROM sugestoes WHERE id = ? AND status = 'aberta'", "i", $idSugestao)[0] ?? null;
        if (!$s) return;
        chatSql($conn, "UPDATE sugestoes SET status = 'adicionada', id_filme = ?, resolvido_por = ?, resolvido_em = NOW() WHERE id = ?", "iii", $idFilme, $eu, $idSugestao);
        notificar($conn, $s["id_usuario"], $eu, 'sugestao', "filme.php?id=$idFilme", getFilmeById($conn, $idFilme)["titulo"] ?? $s["titulo"]);
    }

    function getPostsRetidosComunidade($conn, $idComunidade){
        $stmt = mysqli_prepare($conn, "SELECT p.* FROM postsretidos r JOIN post p ON p.id = r.idPost WHERE p.comunidade_id = ? ORDER BY p.data_hora DESC");
        mysqli_stmt_bind_param($stmt, "i", $idComunidade);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    function isAdmComunidade($conn, $idComunidade, $idUsuario){
        $command = "SELECT count(id_usuario) as isAdm FROM comunidade_adm WHERE id_comunidade = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $isAdm = false;

        if($result){
            $isAdm = mysqli_fetch_assoc($result);
        }

        if($isAdm["isAdm"] == 0){
            return false;
        }

        return true;
    }

    function removerUsuarioComunidade($conn, $idComunidade, $idUsuario){
        $command = "DELETE FROM comunidade_usuarios WHERE id_comunidade = ? AND id_usuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function isDonoComunidade($conn, $idComunidade, $idUsuario){
        $stmt = mysqli_prepare($conn, "SELECT 1 FROM comunidade_donos WHERE id_comunidade = ? AND id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        mysqli_stmt_execute($stmt);
        return (bool)mysqli_fetch_row(mysqli_stmt_get_result($stmt));
    }

    function getIdsDonosComunidade($conn, $idComunidade){
        $stmt = mysqli_prepare($conn, "SELECT id_usuario FROM comunidade_donos WHERE id_comunidade = ?");
        mysqli_stmt_bind_param($stmt, "i", $idComunidade);
        mysqli_stmt_execute($stmt);
        return array_map('intval', array_column(mysqli_fetch_all(mysqli_stmt_get_result($stmt)), 0));
    }

    // dono novo deixa de ser Adm (dono já pode tudo)
    function tornarDonoComunidade($conn, $idComunidade, $idUsuario){
        removerAdmComunidade($conn, $idComunidade, $idUsuario);
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO comunidade_donos (id_comunidade, id_usuario) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        return mysqli_stmt_execute($stmt);
    }

    // só renuncia quem não é o último dono; se era o dono principal, outro dono assume a coluna dono_id
    function renunciarPosseComunidade($conn, $idComunidade, $idUsuario){
        $outros = array_values(array_diff(getIdsDonosComunidade($conn, $idComunidade), [$idUsuario]));
        if(!$outros || !isDonoComunidade($conn, $idComunidade, $idUsuario)) return false;

        $stmt = mysqli_prepare($conn, "DELETE FROM comunidade_donos WHERE id_comunidade = ? AND id_usuario = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idComunidade, $idUsuario);
        mysqli_stmt_execute($stmt);

        $stmt = mysqli_prepare($conn, "UPDATE comunidades SET dono_id = ? WHERE id = ? AND dono_id = ?");
        mysqli_stmt_bind_param($stmt, "iii", $outros[0], $idComunidade, $idUsuario);
        return mysqli_stmt_execute($stmt);
    }

    // sem transação própria (excluirContaUsuario já abre a dela); erro vira exceção.
    // ordem importa por causa das FKs: votos/retidos -> posts (soltos do pai antes, por causa das respostas aninhadas) -> membros/adms -> comunidade
    function apagarDadosComunidade($conn, $idComunidade){
        foreach ([
            "DELETE v FROM votos_posts v JOIN post p ON p.id = v.id_post WHERE p.comunidade_id = ?",
            "DELETE r FROM postsretidos r JOIN post p ON p.id = r.idPost WHERE p.comunidade_id = ?",
            "UPDATE post SET elemento_pai_id = NULL WHERE comunidade_id = ?",
            "DELETE FROM post WHERE comunidade_id = ?",
            "DELETE FROM comunidade_usuarios WHERE id_comunidade = ?",
            "DELETE FROM comunidade_adm WHERE id_comunidade = ?",
            "DELETE FROM comunidades WHERE id = ?",
        ] as $sql) chatSql($conn, $sql, "i", $idComunidade);
    }

    function excluirComunidade($conn, $idComunidade) {
        mysqli_begin_transaction($conn);
        try {
            apagarDadosComunidade($conn, $idComunidade);
            return mysqli_commit($conn);
        } catch (mysqli_sql_exception $erro) {
            mysqli_rollback($conn);
            error_log($erro->getMessage());
            return false;
        }
    }

    //postagem comunidade

    function createPost($conn, $idElementoPai ,$idComunidade, $idUsuario, $titulo, $conteudo, $dataHora){
        $command = "INSERT INTO post(elemento_pai_id, comunidade_id, usuario_id, titulo, comentario, data_hora) VALUES (?,?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "iiisss", $idElementoPai, $idComunidade, $idUsuario, $titulo, $conteudo, $dataHora);
        $result = mysqli_stmt_execute($stmt);

        return $result ? mysqli_insert_id($conn) : false;
    }

    function getAllPostsByIdComunidade($conn, $idComunidade){
        $command = "SELECT id, elemento_pai_id, comunidade_id, usuario_id, titulo, comentario, data_hora, up_votes, down_votes FROM post WHERE comunidade_id = ? AND elemento_pai_id IS NULL ORDER BY data_hora DESC";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idComunidade);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $posts = array();

        if($result){
            while($post = mysqli_fetch_assoc($result)){
                array_push($posts, $post);
            }
        }

        return $posts;
    }

    function getPostById($conn, $idPost){
        $command = "SELECT id, elemento_pai_id, comunidade_id, usuario_id, titulo, comentario, data_hora, up_votes, down_votes FROM post WHERE id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idPost);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $post = false;

        if($result){
            $post = mysqli_fetch_assoc($result);
        }

        return $post;
    }

    // linha da lista de membros (gerenciar comunidade e administração de usuários).
    // Os ids role-usuario-X e gerenciar-usuario-X são atualizados pelos scripts de promover/remover.
    function membroHtml($usuario, $tag, $status, $acoes = '', $email = null){
        $id = (int)$usuario["id"];
        return '
            <div class="membro" id="tr-usuario-' . $id . '">
                <a href="perfil.php?id=' . $id . '"><img src="' . e($usuario["foto"]) . '" alt="" class="membro-foto"></a>
                <div class="membro-info">
                    <span class="membro-linha">
                        <a href="perfil.php?id=' . $id . '" class="membro-nome">' . e($usuario["username"]) . seloHtml($id) . '</a>
                        <span class="membro-status" id="role-usuario-' . $id . '"><span class="badge rounded-pill ' . $tag . '">' . $status . '</span></span>
                    </span>
                    ' . ($email !== null ? '<small>' . e($email) . '</small>' : '') . '
                </div>
                <div class="membro-acoes" id="gerenciar-usuario-' . $id . '">' . $acoes . '</div>
            </div>';
    }

    // "há 3 dias" para datas recentes, data por extenso para as antigas
    function tempoRelativo($dataHora){
        $ts = strtotime($dataHora);
        $dias = (int)floor((time() - $ts) / 86400);
        if ($dias < 1) return 'hoje';
        if ($dias === 1) return 'ontem';
        if ($dias < 30) return "há $dias dias";
        return date('j', $ts) . ' de ' . mb_strtolower(numeroPraMes(date('n', $ts))) . ' de ' . date('Y', $ts);
    }

    // [up, down, voto de quem está logado (1, -1 ou 0)]
    function getVotosPost($conn, $idPost, $idUsuario){
        $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(up_vote), 0), COALESCE(SUM(down_vote), 0),
                COALESCE(MAX(CASE WHEN id_usuario = ? THEN up_vote - down_vote END), 0) FROM votos_posts WHERE id_post = ?");
        $idUsuario = (int)$idUsuario;
        mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idPost);
        mysqli_stmt_execute($stmt);
        return array_map('intval', mysqli_fetch_row(mysqli_stmt_get_result($stmt)));
    }

    // comentários de uma publicação, sem os retidos nem os de quem me bloqueou; conta privada entra na conta
    function getQntComentarios($conn, $idPost, $idUsuario = 0){
        return (int)chatSql($conn, "SELECT COUNT(*) n FROM post WHERE elemento_pai_id = ? AND id NOT IN (SELECT idPost FROM postsretidos)
            AND usuario_id NOT IN (" . implode(',', idsQueMeBloquearam($conn, $idUsuario) ?: [0]) . ")", "i", $idPost)[0]["n"];
    }

    // publicações da comunidade (sem as retidas nem as de quem me bloqueou); conta privada entra na conta
    function getQntPostsComunidade($conn, $idComunidade, $idUsuario = 0){
        return (int)chatSql($conn, "SELECT COUNT(*) n FROM post WHERE comunidade_id = ? AND elemento_pai_id IS NULL AND id NOT IN (SELECT idPost FROM postsretidos)
            AND usuario_id NOT IN (" . implode(',', idsQueMeBloquearam($conn, $idUsuario) ?: [0]) . ")", "i", $idComunidade)[0]["n"];
    }

    // nota média, histograma (de meia em meia estrela, 0,5 ... 5) e quantidade de avaliações do filme. Conta TODAS as avaliações não
    // retidas, inclusive de conta privada; só o cartão (texto e autor) some de quem não pode ver o perfil. Só totais globais do filme
    function resumoAnalisesFilme($conn, $idFilme, $idLogado){
        $contagem = array_fill(0, 10, 0); $total = 0; $soma = 0.0;
        foreach (chatSql($conn, "SELECT ROUND(a.nota * 2) AS e, COUNT(*) AS n FROM analises a WHERE a.id_filme = ?
                AND NOT EXISTS (SELECT 1 FROM avaliacoesretidas r WHERE r.idFilme = a.id_filme AND r.idUsuario = a.id_usuario)
                AND NOT EXISTS (SELECT 1 FROM bloqueios b WHERE b.id_bloqueador = a.id_usuario AND b.id_bloqueado = ?) GROUP BY e", "ii", $idFilme, (int)$idLogado) as $r) {
            $i = (int)$r["e"] - 1;
            if ($i < 0 || $i > 9) continue;
            $contagem[$i] = (int)$r["n"]; $total += (int)$r["n"]; $soma += (int)$r["n"] * ($i + 1) / 2;
        }
        return ['total' => $total, 'media' => $total ? round($soma / $total, 1) : null, 'contagem' => $contagem];
    }

    // pílula de up/downvote, a mesma das análises; votosPost.js cuida do clique
    function votosPostHtml($idPost, $up, $down, $meu){
        return '<div class="votos" data-post="' . (int)$idPost . '" data-meu="' . (int)$meu . '">
                <button type="button" class="voto voto-up' . ($meu === 1 ? ' ativo' : '') . '" data-voto="1" aria-label="Upvote" aria-pressed="' . ($meu === 1 ? 'true' : 'false') . '"><i class="bi bi-arrow-up"></i><span>' . $up . '</span></button>
                <span class="votos-sep"></span>
                <button type="button" class="voto voto-down' . ($meu === -1 ? ' ativo' : '') . '" data-voto="-1" aria-label="Downvote" aria-pressed="' . ($meu === -1 ? 'true' : 'false') . '"><i class="bi bi-arrow-down"></i><span>' . $down . '</span></button>
            </div>';
    }

    // card de publicação: no feed vira link para o post; $completo mostra o texto inteiro (página do post)
    function exibirPost($conn, $post, $idUsuario, $isAdm = false, $completo = false, $retido = false){
        $autor = getUsuarioById($conn, $post["usuario_id"]);
        [$up, $down, $meu] = getVotosPost($conn, $post["id"], $idUsuario);
        $qntComentarios = getQntComentarios($conn, $post["id"], $idUsuario);
        $link = 'post.php?idPost=' . (int)$post["id"];
        $titulo = e($post["titulo"]);

        echo '
            <article class="post-card' . ($completo ? ' post-completo' : '') . '" id="containerPost-' . (int)$post["id"] . '" data-post-id="' . (int)$post["id"] . '" data-data="' . e($post["data_hora"]) . '"' . ($completo ? '' : ' data-href="' . $link . '"') . '>
                <header class="post-autor">
                    <a href="perfil.php?id=' . (int)$autor["id"] . '"><img src="' . e($autor["foto"]) . '" alt="" class="analise-avatar"></a>
                    <a href="perfil.php?id=' . (int)$autor["id"] . '" class="post-nome' . classeMeu($autor["id"], $idUsuario) . '">' . e($autor["username"]) . seloHtml($autor["id"]) . '</a>
                    <time datetime="' . e($post["data_hora"]) . '">' . tempoRelativo($post["data_hora"]) . '</time>
                </header>
                ' . menuPostHtml($post, $autor["username"], $idUsuario, $isAdm, $retido) . '
                ' . ($completo ? '<h1 class="post-titulo">' . $titulo . '</h1>' : '<h3 class="post-titulo"><a href="' . $link . '" class="post-link">' . $titulo . '</a></h3>') . '
                <div class="post-conteudo' . ($completo ? '' : ' recolhivel') . '">' . mencoesParaLinks($conn, sanitizeHtml($post["comentario"])) . '</div>
                <footer class="post-rodape">
                    ' . ($retido ? '<span class="painel-aviso"><i class="bi bi-hourglass-split"></i> Em revisão pela moderação</span>' : votosPostHtml($post["id"], $up, $down, $meu)) . '
                    <a href="' . $link . '#comentarios" class="post-acao"><i class="bi bi-chat"></i> ' . $qntComentarios . '</a>
                </footer>
            </article>';
    }

    function reterPostParaAnalise($conn, $idPost){
        $command = "INSERT INTO postsretidos(idPost) VALUES (?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idPost);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function permitirPostRetido($conn, $idPost){
        $command = "DELETE FROM postsretidos WHERE idPost = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idPost);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function reterAvaliacaoParaAnalise($conn, $idFilme, $idUsuario){
        $command = "INSERT INTO avaliacoesretidas(idFilme, idUsuario) VALUES (?,?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function permitirAvaliacaoRetida($conn, $idFilme, $idUsuario){
        $command = "DELETE FROM avaliacoesretidas WHERE idFilme = ? AND idUsuario = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        $result = mysqli_stmt_execute($stmt);

        return $result;
    }

    function isPostRetido($conn, $idPost){
        $command = "SELECT count(*) AS isRetido FROM postsretidos WHERE idPost = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idPost);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $retido = false;

        if($result){
            $isRetido = mysqli_fetch_assoc($result);
        }

        if($isRetido["isRetido"] == 1){
            $retido = true;
        }

        return $retido;
    }

    function isAvaliacaoRetida($conn, $idFilme, $idUsuario){
        $command = "SELECT count(*) AS isRetido FROM avaliacoesretidas WHERE idFilme = ? and idUsuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idFilme, $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $retido = false;

        if($result){
            $isRetido = mysqli_fetch_assoc($result);
        }

        if($isRetido["isRetido"] == 1){
            $retido = true;
        }

        return $retido;
    }

    function getIdPostsRetidos($conn){
        $command = "SELECT idPost FROM postsretidos";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $posts = array();

        if($result){
            while($post = mysqli_fetch_assoc($result)){
                array_push($posts, $post);
            }
        }

        return $posts;
    }

    function getIdAvaliacoesRetidas($conn){
        $command = "SELECT idFilme, idUsuario FROM avaliacoesretidas";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $avaliacoes = array();

        if($result){
            while($avaliacao = mysqli_fetch_assoc($result)){
                array_push($avaliacoes, $avaliacao);
            }
        }

        return $avaliacoes;
    }

    function getComentariosByIdElementoPai($conn, $idElementoPai){
        $command = "SELECT id, elemento_pai_id, comunidade_id, usuario_id, titulo, comentario, data_hora FROM post WHERE elemento_pai_id = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idElementoPai);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $comentarios = array();

        if($result){
            while($post = mysqli_fetch_assoc($result)){
                array_push($comentarios, $post);
            }
        }

        return $comentarios;
    }

    function votouPost($conn, $idPost, $idUser){
        $command = "SELECT count(*) AS existeVoto FROM votos_posts WHERE id_post = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $votou = false;

        if($result){
            $ExisteVoto = mysqli_fetch_assoc($result);
        }

        if($ExisteVoto["existeVoto"] == 1){
            $votou = true;
        }

        return $votou;
    }

    function votouUpPost($conn, $idPost, $idUser){
        $command = "SELECT count(*) AS existeVoto, up_vote FROM votos_posts WHERE id_post = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $votou = false;

        if($result){
            $ExisteVoto = mysqli_fetch_assoc($result);
        }

        if($ExisteVoto["existeVoto"] == 1 and $ExisteVoto["up_vote"] == 1){
            $votou = true;
        }

        return $votou;
    }

    function votouDownPost($conn, $idPost, $idUser){
        $command = "SELECT count(*) AS existeVoto, down_vote FROM votos_posts WHERE id_post = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $votou = false;

        if($result){
            $ExisteVoto = mysqli_fetch_assoc($result);
        }

        if($ExisteVoto["existeVoto"] == 1 and $ExisteVoto["down_vote"] == 1){
            $votou = true;
        }

        return $votou;
    }

    function criarVoto($conn, $idPost, $idUser, $upVote, $downVote){
        $command = "INSERT INTO votos_posts(id_post, id_usuario, up_vote, down_vote) VALUES (?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "iiii", $idPost, $idUser, $upVote, $downVote);
        return mysqli_stmt_execute($stmt);
    }

    function upVote($conn, $idPost, $idUser){
        $command = "SELECT up_vote, down_vote FROM votos_posts WHERE id_post = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $voto = false;

        if($result){
            $voto = mysqli_fetch_assoc($result);
        }

        if($voto["down_vote"] == 1){
            $command = "UPDATE `votos_posts` SET `up_vote`= 1,`down_vote`= 0 WHERE id_post = ? AND id_usuario = ?";
        } else if($voto["up_vote"] == 1){
            $command = "UPDATE `votos_posts` SET `up_vote`= 0 WHERE id_post = ? AND id_usuario = ?";
        } else{
            $command = "UPDATE `votos_posts` SET `up_vote`= 1 WHERE id_post = ? AND id_usuario = ?";
        }

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function downVote($conn, $idPost, $idUser){
        $command = "SELECT up_vote, down_vote FROM votos_posts WHERE id_post = ? AND id_usuario = ?";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $voto = false;

        if($result){
            $voto = mysqli_fetch_assoc($result);
        }

        if($voto["up_vote"] == 1){
            $command = "UPDATE `votos_posts` SET `up_vote`= 0, `down_vote`= 1 WHERE id_post = ? AND id_usuario = ?";
        } else if($voto["down_vote"] == 1){
            $command = "UPDATE `votos_posts` SET `down_vote`= 0 WHERE id_post = ? AND id_usuario = ?";
        } else{
            $command = "UPDATE `votos_posts` SET `down_vote`= 1 WHERE id_post = ? AND id_usuario = ?";
        }

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "ii", $idPost, $idUser);
        mysqli_stmt_execute($stmt);

        return $result ? true : false;
    }

    function getQntUpVotes($conn, $idPost){
        $command = "SELECT count(*) AS upVotes FROM votos_posts WHERE id_post = ? AND up_vote = 1";
        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idPost);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $qntUpVotes = false;

        if($result){
            $qntUpVotes = mysqli_fetch_assoc($result)["upVotes"];
        }

        return $qntUpVotes;
    }

    // ---------- privacidade ----------
    // perfil privado: só o dono, quem segue e admins do site veem avaliações, listas e atividade
    // (vale para tudo o que a pessoa publica: avaliações, listas, feed, publicações e comentários em comunidades)
    function podeVerPerfil($conn, $eu, $idUsuario){
        static $cache = [];
        if ((int)$eu === (int)$idUsuario) return true;
        return $cache["$eu-$idUsuario"] ??= (function() use ($conn, $eu, $idUsuario) {
            $u = getUsuarioById($conn, $idUsuario);
            return $u && (!$u["privado"] || isFollowing($conn, $eu, $idUsuario)); // vale até para admin do site
        })();
    }

    // publicação/comentário de comunidade: comunidade aberta para mim e autor com perfil aberto para mim
    function podeVerPost($conn, $post, $eu){
        return podeVerPerfil($conn, $eu, $post["usuario_id"]) && podeVerComunidade($conn, getComunidadeById($conn, $post["comunidade_id"]), $eu);
    }

    // lista privada só para o dono; as outras seguem o perfil do dono
    function podeVerLista($conn, $eu, $lista){
        if ((int)$eu === (int)$lista["idCriadorLista"]) return true;
        return !$lista["privada"] && podeVerPerfil($conn, $eu, $lista["idCriadorLista"]);
    }

    // SQL: o autor (coluna $colAutor) tem perfil aberto para mim
    function sqlPerfilVisivel($colAutor, $eu){
        $eu = (int)$eu;
        return "($colAutor = $eu OR NOT EXISTS (SELECT 1 FROM usuarios pv WHERE pv.id = $colAutor AND pv.privado = 1)
            OR EXISTS (SELECT 1 FROM seguidores sv WHERE sv.id_usuario_seguidor = $eu AND sv.id_usuario_seguindo = $colAutor))";
    }

    function temConviteComunidade($conn, $idComunidade, $idUsuario){
        return (bool)chatSql($conn, "SELECT 1 FROM comunidade_convites WHERE id_comunidade = ? AND id_usuario = ?", "ii", $idComunidade, $idUsuario);
    }

    // comunidade privada: publicações só para membros (e admins do site, para moderar)
    function podeVerComunidade($conn, $comunidade, $eu){
        return !$comunidade["privada"] || isMembro($conn, $comunidade["id"], $eu); // vale até para admin do site
    }

    function temPedidoComunidade($conn, $idComunidade, $idUsuario){
        return (bool)chatSql($conn, "SELECT 1 FROM comunidade_pedidos WHERE id_comunidade = ? AND id_usuario = ?", "ii", $idComunidade, $idUsuario);
    }

    // donos e admins da comunidade (quem recebe pedidos de entrada e avisos de novos membros)
    function moderadoresComunidade($conn, $idComunidade){
        return array_map('intval', array_column(chatSql($conn, "SELECT id_usuario FROM comunidade_donos WHERE id_comunidade = ? UNION SELECT id_usuario FROM comunidade_adm WHERE id_comunidade = ?", "ii", $idComunidade, $idComunidade), 'id_usuario'));
    }

    // aceitar: vira membro e recebe o aviso; recusar/cancelar só apaga o pedido e os avisos dos moderadores
    function resolverPedidoComunidade($conn, $idComunidade, $idUsuario, $aceitar, $quem){
        if (!temPedidoComunidade($conn, $idComunidade, $idUsuario)) return false;
        chatSql($conn, "DELETE FROM comunidade_pedidos WHERE id_comunidade = ? AND id_usuario = ?", "ii", $idComunidade, $idUsuario);
        chatSql($conn, "DELETE FROM notificacoes WHERE id_autor = ? AND tipo = 'pedidocom' AND link = ?", "is", $idUsuario, "comunidade.php?id=$idComunidade");
        if ($aceitar) {
            addMembroComunidade($conn, $idComunidade, $idUsuario);
            notificar($conn, $idUsuario, $quem, 'aceitocom', "comunidade.php?id=$idComunidade", getComunidadeById($conn, $idComunidade)["titulo"]);
        }
        return true;
    }

    function getPedidosComunidade($conn, $idComunidade){
        return chatSql($conn, "SELECT u.id, u.username, u.foto, u.bio, p.criado_em FROM comunidade_pedidos p JOIN usuarios u ON u.id = p.id_usuario WHERE p.id_comunidade = ? ORDER BY p.criado_em", "i", $idComunidade);
    }

    function getPedidosSeguir($conn, $eu){
        return chatSql($conn, "SELECT u.id, u.username, u.foto, u.bio, u.banner, p.criado_em FROM pedidos_seguir p JOIN usuarios u ON u.id = p.id_solicitante WHERE p.id_alvo = ? ORDER BY p.criado_em DESC", "i", $eu);
    }

    function temPedidoSeguir($conn, $de, $para){
        return (bool)chatSql($conn, "SELECT 1 FROM pedidos_seguir WHERE id_solicitante = ? AND id_alvo = ?", "ii", $de, $para);
    }

    // aceitar: passa a seguir e avisa quem pediu; recusar/cancelar só apaga o pedido e o aviso
    function resolverPedidoSeguir($conn, $de, $para, $aceitar){
        if (!temPedidoSeguir($conn, $de, $para)) return false;
        chatSql($conn, "DELETE FROM pedidos_seguir WHERE id_solicitante = ? AND id_alvo = ?", "ii", $de, $para);
        chatSql($conn, "DELETE FROM notificacoes WHERE id_usuario = ? AND id_autor = ? AND tipo = 'pedido'", "ii", $para, $de);
        if ($aceitar) {
            followUser($conn, $de, $para);
            notificar($conn, $de, $para, 'aceitou', "perfil.php?id=$para");
        }
        return true;
    }

    function isFollowing($conn, $idSeguidor, $idSeguido) {
        $stmt = $conn->prepare("SELECT 1 FROM seguidores WHERE id_usuario_seguidor = ? AND id_usuario_seguindo = ?");
        $stmt->bind_param("ii", $idSeguidor, $idSeguido);
        $stmt->execute();
        $stmt->store_result();
        return $stmt->num_rows > 0;
    }
    
    function followUser($conn, $idSeguidor, $idSeguido) {
        $stmt = $conn->prepare("INSERT IGNORE INTO seguidores (id_usuario_seguidor, id_usuario_seguindo) VALUES (?, ?)");
        $stmt->bind_param("ii", $idSeguidor, $idSeguido);
        return $stmt->execute();
    }
    
    function unfollowUser($conn, $idSeguidor, $idSeguido) {
        $stmt = $conn->prepare("DELETE FROM seguidores WHERE id_usuario_seguidor = ? AND id_usuario_seguindo = ?");
        $stmt->bind_param("ii", $idSeguidor, $idSeguido);
        return $stmt->execute();
    }
    
    function getFollowersCount($conn, $idUsuario) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE id_usuario_seguindo = ?");
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'] ?? 0;
    }
    
    function getFollowingCount($conn, $idUsuario) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE id_usuario_seguidor = ?");
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['total'] ?? 0;
    }

    function getFollowingIds($conn, $idUsuario) {
        $command = "SELECT id_usuario_seguindo FROM seguidores WHERE id_usuario_seguidor = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $idsUsuarios = array();

        if($result){
            while($usuarioId = mysqli_fetch_assoc($result)){
                array_push($idsUsuarios, $usuarioId);
            }
        }

        return $idsUsuarios;
    }

    function getFollowersIds($conn, $idUsuario){
        $command = "SELECT id_usuario_seguidor FROM seguidores WHERE id_usuario_seguindo = ?";

        $stmt = mysqli_prepare($conn, $command);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $idsUsuarios = array();

        if($result){
            while($usuarioId = mysqli_fetch_assoc($result)){
                array_push($idsUsuarios, $usuarioId);
            }
        }

        return $idsUsuarios;
    }

    //abraham linconler
    function updateComunidade($conn, $idComunidade, $titulo, $descricao, $capa, $banner){
        $stmt = $conn->prepare("UPDATE comunidades SET titulo=?, descricao=?, capa=?, banner=? WHERE id=?");
        $stmt->bind_param("ssssi", $titulo, $descricao, $capa, $banner, $idComunidade);
        return $stmt->execute();
    }

    function deleteVotosPost($conn, $idPost){
        $command = "DELETE FROM votos_posts WHERE id_post = ?"; 

        $stmt = mysqli_prepare($conn, $command); 
        mysqli_stmt_bind_param($stmt, "i", $idPost); 
        $result = mysqli_stmt_execute($stmt); 

        return $result; 
    }

    function deletarPost($conn, $idPost){
        foreach (getComentariosByIdElementoPai($conn, $idPost) as $comentario) deletarPost($conn, $comentario["id"]);
        deleteVotosPost($conn, $idPost);
        permitirPostRetido($conn, $idPost);
        
        $command = "DELETE FROM post WHERE id = ?"; 

        $stmt = mysqli_prepare($conn, $command); 
        mysqli_stmt_bind_param($stmt, "i", $idPost); 
        $result = mysqli_stmt_execute($stmt); 

        return $result; 
    }
