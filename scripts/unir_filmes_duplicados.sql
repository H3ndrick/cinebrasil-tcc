-- Une os filmes repetidos: fica o do banco original (id 1 a 20), que recebe avaliações, votos, listas, favoritos
-- e posts do registro repetido (id do TMDb). Depois o id do TMDb vira apelido do original (filmes.id_tmdb):
-- links antigos continuam abrindo e o filme não é cadastrado de novo.
--
-- Quando rodar: DEPOIS da migração 009 e DEPOIS de publicar o código que usa idFilmeNoSite(). Faça backup antes.
-- Pode rodar mais de uma vez. Nenhuma avaliação é apagada: se a mesma pessoa avaliou os dois registros,
-- aquele par fica como está e aparece no resultado como "revisar à mão".

SET NAMES utf8mb4; -- sem isto, títulos com acento não casam e são pulados

DROP TABLE IF EXISTS unir_filmes_tmp;
CREATE TABLE unir_filmes_tmp (id_original INT PRIMARY KEY, id_tmdb INT NOT NULL UNIQUE, titulo VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO unir_filmes_tmp VALUES
    (1, 154634, 'Os carrinhos'), (2, 598, 'Cidade de Deus'), (3, 7347, 'Tropa de Elite'), (5, 310569, 'Que Horas Ela Volta?'),
    (6, 258722, 'Ursinho da Pesada'), (7, 199739, 'Ratatoing'), (8, 666, 'Central do Brasil'), (9, 446159, 'Bacurau'),
    (10, 52328, 'Os carrinhos 2'), (11, 40096, 'Auto da Compadecida'), (12, 223706, 'O Menino e o Mundo'), (13, 8440, 'Carandiru'),
    (14, 49367, '2 Filhos de Francisco'), (15, 46689, 'Lixo Extraordinário'), (16, 79934, 'O Palhaço'), (17, 548544, 'A Vida Invisível'),
    (18, 97989, 'O Som ao Redor'), (19, 377273, 'Aquarius'), (20, 237791, 'Hoje Eu Quero Voltar Sozinho');
-- 4 (Astronauta) não existe no TMDb

-- só vale se o id baixo ainda for aquele filme: num banco com outra numeração nada acontece
DELETE u FROM unir_filmes_tmp u LEFT JOIN filmes o ON o.id = u.id_original
WHERE o.id IS NULL OR CONVERT(o.titulo USING utf8mb4) COLLATE utf8mb4_general_ci <> u.titulo COLLATE utf8mb4_general_ci;

START TRANSACTION;

SELECT 'antes' AS momento, (SELECT COUNT(*) FROM filmes) AS filmes, (SELECT COUNT(*) FROM analises) AS avaliacoes, (SELECT COUNT(*) FROM votos_analises) AS votos;

SELECT 'revisar à mão: a mesma pessoa avaliou os dois' AS aviso, u.titulo, u.id_original, u.id_tmdb, a.id_usuario
FROM unir_filmes_tmp u JOIN analises a ON a.id_filme = u.id_original JOIN analises b ON b.id_filme = u.id_tmdb AND b.id_usuario = a.id_usuario;
DELETE u FROM unir_filmes_tmp u JOIN analises a ON a.id_filme = u.id_original JOIN analises b ON b.id_filme = u.id_tmdb AND b.id_usuario = a.id_usuario;

-- os votos são presos à avaliação (FK sem ON UPDATE): copia a avaliação, move os votos e só então remove a antiga
INSERT INTO analises (id_filme, id_usuario, comentario, nota, curtidas, criado_em)
    SELECT u.id_original, x.id_usuario, x.comentario, x.nota, x.curtidas, x.criado_em FROM analises x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb;
UPDATE votos_analises x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
DELETE x FROM analises x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb;
UPDATE IGNORE avaliacoesretidas x JOIN unir_filmes_tmp u ON x.idFilme = u.id_tmdb SET x.idFilme = u.id_original;
UPDATE IGNORE lista_filmes x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
UPDATE IGNORE favoritos_filmes x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
UPDATE IGNORE watchlist x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
UPDATE feed_posts x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
UPDATE denuncias x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
UPDATE reportes_filme x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;
UPDATE sugestoes x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb SET x.id_filme = u.id_original;

-- sobra só o que já existia igual no original (ex.: a lista tinha os dois)
DELETE x FROM avaliacoesretidas x JOIN unir_filmes_tmp u ON x.idFilme = u.id_tmdb;
DELETE x FROM lista_filmes x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb;
DELETE x FROM favoritos_filmes x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb;
DELETE x FROM watchlist x JOIN unir_filmes_tmp u ON x.id_filme = u.id_tmdb;

-- direção e elenco escolhidos à mão no repetido só entram onde o original não tem
UPDATE filmes o JOIN unir_filmes_tmp u ON o.id = u.id_original JOIN filmes r ON r.id = u.id_tmdb
    SET o.direcao = COALESCE(o.direcao, r.direcao), o.elenco = COALESCE(o.elenco, r.elenco), o.adicionado_por = COALESCE(o.adicionado_por, r.adicionado_por);
DELETE f FROM filmes f JOIN unir_filmes_tmp u ON f.id = u.id_tmdb;
UPDATE filmes o JOIN unir_filmes_tmp u ON o.id = u.id_original SET o.id_tmdb = u.id_tmdb;

SELECT 'depois' AS momento, (SELECT COUNT(*) FROM filmes) AS filmes, (SELECT COUNT(*) FROM analises) AS avaliacoes, (SELECT COUNT(*) FROM votos_analises) AS votos;

COMMIT;
DROP TABLE unir_filmes_tmp;
