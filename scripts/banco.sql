DROP SCHEMA IF EXISTS cinema;
CREATE SCHEMA IF NOT EXISTS cinema;

USE cinema;

CREATE TABLE IF NOT EXISTS usuarios(
    id int auto_increment PRIMARY KEY,
    username varchar(255) not null,
    email varchar(255) not null,
    senha varchar(255) not null,
    foto varchar(255),
    bio varchar(140),
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    email_verificado_em DATETIME NULL,
    twofa_email TINYINT(1) NOT NULL DEFAULT 0,
    login_codigo_hash CHAR(64) NULL,
    login_codigo_expira DATETIME NULL,
    termos_aceitos_em DATETIME NULL,
    termos_versao VARCHAR(20) NULL,
    banner VARCHAR(30) NULL,
    suspenso_ate DATETIME NULL, -- suspensão de 3 dias aplicada por um admin
    banido_em DATETIME NULL,    -- banimento: perde o acesso, os registros continuam no site
    google_sub VARCHAR(64) NULL, -- id estável da conta Google vinculada (login com Google)
    UNIQUE KEY uk_usuarios_email (email),
    UNIQUE KEY uk_usuarios_username (username),
    UNIQUE KEY uk_usuarios_google_sub (google_sub)
);

-- Tokens guardados só como SHA-256: quem ler o banco não consegue usar os links
CREATE TABLE IF NOT EXISTS email_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    CONSTRAINT FK_EMAIL_TOKEN_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expira_em DATETIME NOT NULL,
    CONSTRAINT FK_RESET_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- FILMES

CREATE TABLE IF NOT EXISTS filmes(
    id int auto_increment PRIMARY KEY,
    titulo varchar(255) not null,
    dataDeLancamento date not null,
    sinopse text not null,
    capa varchar(255) not null,
    foto varchar(255) not null,
    direcao text NULL,
    elenco text NULL,
    id_tmdb int NULL,
    INDEX idx_filmes_id_tmdb (id_tmdb)
);

CREATE TABLE IF NOT EXISTS analises(
    id_filme INT NOT NULL,
    id_usuario INT NOT NULL,
    comentario varchar(255),
    nota DECIMAL(2,1) not null,
    curtidas INT DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(id_filme, id_usuario),
    CONSTRAINT FK_ANALISE_FILME FOREIGN KEY (id_filme) REFERENCES filmes(id),
    CONSTRAINT FK_ANALISE_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

-- LISTAS

CREATE TABLE IF NOT EXISTS listas(
    id INT auto_increment PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descricao varchar(255) NOT NULL,
    idCriadorLista INT NOT NULL,
    watchlist_de INT NULL UNIQUE, -- id do dono quando a lista é a watchlist dele (uma por usuário, não pode ser excluída)
    CONSTRAINT fk_listas FOREIGN KEY (idCriadorLista) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS lista_filmes (
    id_lista INT NOT NULL,
    id_filme INT NOT NULL,
    ordem INT NOT NULL AUTO_INCREMENT UNIQUE, -- ordem de inserção (filmes da lista saem em FIFO)
    PRIMARY KEY (id_lista, id_filme),
    CONSTRAINT FK_LISTA FOREIGN KEY (id_lista) REFERENCES listas(id),
    CONSTRAINT FK_FILME FOREIGN KEY (id_filme) REFERENCES filmes(id)
);

CREATE TABLE IF NOT EXISTS listas_salvas (
    id_lista INT NOT NULL,
    id_usuario INT NOT NULL,
    PRIMARY KEY (id_lista, id_usuario),
    CONSTRAINT FK_LISTA_SALVA FOREIGN KEY (id_lista) REFERENCES listas(id),
    CONSTRAINT FK_LISTA_SALVA_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

-- COMUNIDADES
CREATE TABLE IF NOT EXISTS comunidades(
    id INT auto_increment PRIMARY KEY,
    titulo varchar(255) not null,
    descricao varchar(255),
    criador_id int not null,
    dono_id int not null,
    criado_em DATETIME not null,
    atualizado_em DATETIME,
    categoria_id int,
    capa varchar(255),
    banner varchar(255),
    CONSTRAINT FK_COMUNIDADE_CRIADOR FOREIGN KEY (criador_id) REFERENCES usuarios(id),
    CONSTRAINT FK_COMUNIDADE_DONO FOREIGN KEY (dono_id) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS post(
    id INT auto_increment PRIMARY KEY,
    elemento_pai_id int null,
    comunidade_id int not null,
    usuario_id int not null,
    titulo varchar(255) not null,
    comentario TEXT not null,
    data_hora DATETIME not null,
    up_votes int default 0,
    down_votes int default 0,
    CONSTRAINT FK_POST_USUARIO FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT FK_POST_COMUNIDADE FOREIGN KEY (comunidade_id) REFERENCES comunidades(id),
    CONSTRAINT FK_ELEMENTO_PAI FOREIGN KEY (elemento_pai_id) REFERENCES post(id)
);

CREATE TABLE IF NOT EXISTS postsRetidos(
    idPost int not null PRIMARY KEY,
    CONSTRAINT FK_POST_RETIDO_ID FOREIGN KEY (idPost) REFERENCES post(id)
);

CREATE TABLE IF NOT EXISTS avaliacoesRetidas(
    idFilme int not null,
    idUsuario int not null,
    PRIMARY KEY(idFilme, idUsuario),
    CONSTRAINT FK_FILME_AVALIACAO_RETIDO_ID FOREIGN KEY (idFilme) REFERENCES filmes(id),
    CONSTRAINT FK_USUARIO_AVALIACAO_RETIDO_ID FOREIGN KEY (idUsuario) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS votos_posts(
    id_post INT NOT NULL,
    id_usuario INT NOT NULL,
    up_vote BOOLEAN NOT NULL DEFAULT FALSE,
    down_vote BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY(id_post, id_usuario),
    CONSTRAINT FK_VOTO_POST_ID FOREIGN KEY (id_post) REFERENCES post(id),
    CONSTRAINT FK_VOTO_USUARIO_ID FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS comunidade_usuarios(
    id_comunidade INT NOT NULL,
    id_usuario INT NOT NULL,
    PRIMARY KEY(id_comunidade, id_usuario),
    CONSTRAINT FK_COMUNIDADE_ID FOREIGN KEY (id_comunidade) REFERENCES comunidades(id),
    CONSTRAINT FK_COMUNIDADE_USUARIO_ID FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

CREATE TABLE IF NOT EXISTS comunidade_adm(
    id_comunidade INT NOT NULL,
    id_usuario INT NOT NULL,
    PRIMARY KEY(id_comunidade, id_usuario),
    CONSTRAINT FK_COMUNIDADE_ADM_ID FOREIGN KEY (id_comunidade) REFERENCES comunidades(id),
    CONSTRAINT FK_COMUNIDADE_USUARIO_ADM_ID FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

-- TOKEN
CREATE TABLE IF NOT EXISTS usuario_token (
    id_usuario INT,
    token VARCHAR(255),
    data_expiracao DATETIME,
    PRIMARY KEY (id_usuario, token)
);

ALTER TABLE usuario_token
ADD CONSTRAINT FK_USUARIOS_TOKEN
FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
ON DELETE CASCADE
ON UPDATE CASCADE;

CREATE TABLE IF NOT EXISTS seguidores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario_seguidor INT NOT NULL,
  id_usuario_seguindo INT NOT NULL,
  UNIQUE KEY (id_usuario_seguidor, id_usuario_seguindo)
);

-- filmes que o usuário quer assistir (separada das listas personalizadas)
CREATE TABLE IF NOT EXISTS watchlist (
  id_usuario INT NOT NULL,
  id_filme INT NOT NULL,
  adicionado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario, id_filme),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE CASCADE
);

-- up/downvote nas análises: voto = 1 ou -1, um por usuário
CREATE TABLE IF NOT EXISTS votos_analises (
  id_filme INT NOT NULL,
  id_autor INT NOT NULL,
  id_usuario INT NOT NULL,
  voto TINYINT NOT NULL,
  PRIMARY KEY (id_filme, id_autor, id_usuario),
  FOREIGN KEY (id_filme, id_autor) REFERENCES analises(id_filme, id_usuario) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

INSERT INTO usuarios (username, email, senha, foto, bio, role, email_verificado_em) VALUES (
  'Administrador',
  'admin@cinebrasil.com',
  '$2y$10$mn8RmhHEfcS7aE1/PxKKLuWwx/c7.daI1zgMCvxdCkyxcyXo.U5Ei',
  'assets/img/logo.png',
  'Conta oficial',
  'admin',
  NOW()
);




INSERT INTO `filmes`(`titulo`, `dataDeLancamento`, `sinopse`, `capa`, `foto`) VALUES 
('Os carrinhos', '2006-06-20', 'Aqueçam seus motores e preparem-se para conhecer Rodópolis, uma cidade onde os carros falam e pensam como gente. Tudo nesse lugar gira em torno da velocidade, e todo mundo só pensa em corridas. Tonny trabalha numa companhia de entregas da cidade e é um dos maiores fãs do automobilismo. Seus dois grandes sonhos são se tornar um corredor profissional e conquistar o coração da sobrinha do patrão.', 'uploads/filmes/capas/os-carrinhos.webp','uploads/filmes/fotos/os-carrinhos.jpg'),
('Cidade de Deus','2002-08-30','Baseado em fatos reais, retrata a ascensão do crime organizado na favela Cidade de Deus, no Rio de Janeiro.','uploads/filmes/capas/cidade-de-deus.jpg','uploads/filmes/fotos/cidade-de-deus.jpg'),
('Tropa de Elite','2007-10-12','Capitão Nascimento lidera operações do BOPE enquanto lida com a corrupção policial e o tráfico de drogas no Rio de Janeiro.','uploads/filmes/capas/tropa-de-elite.jpg','uploads/filmes/fotos/tropa-de-elite.jpg'),
('Astronauta','2024-10-18','Em Astronauta, após integrantes da renomada Agência de Pesquisa Espacial Brasileira, a BRASA, desaparecerem em uma misteriosa missão na Lua, visões estranhas começam a perturbar Pereira, um astronauta recém-afastado da organização. Agora, que seus colegas precisam de um resgate urgente, ele vê a oportunidade perfeita para seguir para o espaço buscando compreender a estranha abdução que vivenciou cinco anos antes.','uploads/filmes/capas/astronauta.jpg','uploads/filmes/fotos/astronauta.jpeg'),
('Que Horas Ela Volta?','2015-08-27','Uma empregada doméstica vive em São Paulo na casa de seus patrões, até que a chegada da filha muda toda a dinâmica da casa.','uploads/filmes/capas/que-horas-ela-volta.jpg','uploads/filmes/fotos/que-horas-ela-volta.jpg'),
('Ursinho da Pesada','2008-06-20','Pancada é um faxineiro que trabalha no Bear Bar Box e seu maior sonho é estrelar um espetáculo de dança. Quando finalmente consegue dar asas à sua fantasia, seus planos mudam por uma brilhante ideia.','uploads/filmes/capas/ursinho-da-pesada.webp','uploads/filmes/fotos/ursinho-da-pesada.jpg'),
('Ratatoing','2007-08-20','Ratatoing conta a história de Marcell Toing, um rato que é o chef mais talentoso no Rio de Janeiro. Ele é dono do restaurante famoso "Ratatoing", juntamente com sua tripulação, composta por ratos colegas Carol e Greg. Eles planejam incursões semanais para a cozinha humana para adquirir ingredientes frescos para uso em seus pratos. No entanto, os proprietários do restaurante rival estão desesperados para descobrir os segredos de Marcell e estão dispostos a arriscar colocando seus próprios restaurantes fora do negócio para desenterrá-los.','uploads/filmes/capas/ratatoing.jpg','uploads/filmes/fotos/ratatoing.jpg'),
('Central do Brasil','1998-04-03','Uma ex-professora ajuda um menino a encontrar o pai no interior do Brasil, formando um vínculo inesperado.','uploads/filmes/capas/central-do-brasil.jpg','uploads/filmes/fotos/central-do-brasil.webp'),
('Bacurau','2019-08-29','Moradores de um vilarejo do sertão enfrentam visitantes estrangeiros e descobrem que estão sendo caçados.','uploads/filmes/capas/bacurau.jpeg','uploads/filmes/fotos/bacurau.jpg'),
('Os carrinhos 2', '2006-06-20', 'Os Carrinhos estão de volta com mais ação nas pistas nesta coleção de três aventuras animadas para crianças. Combo tenta salvar sua empresa de entregas provando ser o caminhão mais rápido da Rodópolis Race. Cris espera que uma transformação a ajude a se enturmar. Um artigo de jornal acusa Cruise de trapaça insinuando que a denúncia partiu de Combo. Será que Cruise conseguirá recuperar sua reputação e consertar a amizade?', 'uploads/filmes/capas/os-carrinhos-2.jpg','uploads/filmes/fotos/os-carrinhos-2.jpg'),
('Auto da Compadecida','2000-09-10','As aventuras de João Grilo e Chicó no sertão nordestino misturam humor e crítica social.','uploads/filmes/capas/auto-da-compadecida.jpg','uploads/filmes/fotos/auto-da-compadecida.jpg'),
('O Menino e o Mundo','2013-12-17','Animação que mostra um menino em busca do pai desaparecido, explorando o contraste entre campo e cidade.','uploads/filmes/capas/o-menino-e-o-mundo.jpg','uploads/filmes/fotos/o-menino-e-o-mundo.jpg'),
('Carandiru','2003-04-11','Médico narra as histórias dos detentos da Casa de Detenção de São Paulo antes do massacre.','uploads/filmes/capas/carandiru.jpg','uploads/filmes/fotos/carandiru.jpg'),
('2 Filhos de Francisco','2005-08-19','A trajetória da dupla Zezé Di Camargo & Luciano desde a infância humilde até o sucesso.','uploads/filmes/capas/2-filhos-de-francisco.jpg','uploads/filmes/fotos/2-filhos-de-francisco.jpg'),
('Lixo Extraordinário','2010-10-22','Documentário sobre o trabalho do artista Vik Muniz com catadores do lixão de Gramacho.','uploads/filmes/capas/lixo-extraordinario.jpg','uploads/filmes/fotos/lixo-extraordinario.jpg'),
('O Palhaço','2011-10-28','Benjamim é um palhaço que vive em circo itinerante, mas sente que lhe falta algo.','uploads/filmes/capas/o-palhaco.jpg','uploads/filmes/fotos/o-palhaco.jpg'),
('A Vida Invisível','2019-11-21','Duas irmãs são separadas pela sociedade conservadora dos anos 1950 e vivem vidas paralelas.','uploads/filmes/capas/a-vida-invisivel.jpg','uploads/filmes/fotos/a-vida-invisivel.webp'),
('O Som ao Redor','2013-01-04','A chegada de uma empresa de segurança muda a rotina de um bairro em Recife.','uploads/filmes/capas/o-som-ao-redor.jpg','uploads/filmes/fotos/o-som-ao-redor.jpg'),
('Aquarius','2016-09-01','Uma mulher resiste à pressão de uma construtora para deixar seu apartamento em Recife.','uploads/filmes/capas/aquarius.jpg','uploads/filmes/fotos/aquarius.jpg'),
('Hoje Eu Quero Voltar Sozinho','2014-03-28','Adolescente cego enfrenta mudanças com a chegada de um novo aluno em sua escola.','uploads/filmes/capas/hoje-eu-quero-voltar-sozinho.jpeg','uploads/filmes/fotos/hoje-eu-quero-voltar-sozinho.jpg');
-- vários donos por comunidade; comunidades.dono_id continua sendo um deles (o "principal")
CREATE TABLE IF NOT EXISTS comunidade_donos (
    id_comunidade INT NOT NULL,
    id_usuario INT NOT NULL,
    PRIMARY KEY (id_comunidade, id_usuario),
    CONSTRAINT FK_DONO_COMUNIDADE FOREIGN KEY (id_comunidade) REFERENCES comunidades (id) ON DELETE CASCADE,
    CONSTRAINT FK_DONO_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT IGNORE INTO comunidade_donos (id_comunidade, id_usuario) SELECT id, dono_id FROM comunidades;

-- banner pré-definido escolhido pelo usuário (slug de assets/img/banners)
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS banner VARCHAR(30) NULL;

-- filmes das listas saem na ordem em que foram adicionados
ALTER TABLE lista_filmes ADD COLUMN IF NOT EXISTS ordem INT NOT NULL AUTO_INCREMENT UNIQUE;

-- a watchlist virou uma lista do usuário (listas.watchlist_de); a tabela watchlist antiga só serve para migrar
ALTER TABLE listas ADD COLUMN IF NOT EXISTS watchlist_de INT NULL UNIQUE;
INSERT IGNORE INTO listas (titulo, descricao, idCriadorLista, watchlist_de) SELECT CONCAT('Watchlist de ', username), '', id, id FROM usuarios;
UPDATE listas SET descricao = '' WHERE watchlist_de IS NOT NULL AND descricao = 'Filmes que quero assistir';
UPDATE listas l JOIN usuarios u ON u.id = l.watchlist_de SET l.titulo = CONCAT('Watchlist de ', u.username) WHERE l.titulo = 'Watchlist';
INSERT IGNORE INTO lista_filmes (id_lista, id_filme) SELECT l.id, w.id_filme FROM watchlist w JOIN listas l ON l.watchlist_de = w.id_usuario ORDER BY w.adicionado_em;

-- moderação: suspensão (3 dias) e banimento de usuários
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS suspenso_ate DATETIME NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS banido_em DATETIME NULL;

-- bloqueios: quem bloqueou não aparece para o bloqueado (perfil, listas, avaliações, publicações) e os dois deixam de se seguir
CREATE TABLE IF NOT EXISTS bloqueios (
  id_bloqueador INT NOT NULL,
  id_bloqueado INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_bloqueador, id_bloqueado),
  FOREIGN KEY (id_bloqueador) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_bloqueado) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- denúncias de usuários: ficam abertas até um admin decidir (descartar, suspender ou banir)
CREATE TABLE IF NOT EXISTS denuncias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_denunciante INT NOT NULL,
  id_denunciado INT NOT NULL,
  motivo VARCHAR(30) NOT NULL,
  detalhes VARCHAR(500) NOT NULL DEFAULT '',
  criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('aberta', 'resolvida') NOT NULL DEFAULT 'aberta',
  acao VARCHAR(20) NULL,
  resolvida_por INT NULL,
  resolvida_em DATETIME NULL,
  FOREIGN KEY (id_denunciante) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_denunciado) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- gostos: gêneros do TMDb que o usuário marcou no perfil (entram na recomendação "Para você")
CREATE TABLE IF NOT EXISTS usuario_generos (
  id_usuario INT NOT NULL,
  id_genero INT NOT NULL,
  PRIMARY KEY (id_usuario, id_genero),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- denúncias de conteúdo: além de perfis, avaliações (id_filme + id_denunciado = autor) e publicações/comentários (id_post)
ALTER TABLE denuncias
  ADD COLUMN tipo VARCHAR(10) NOT NULL DEFAULT 'usuario' AFTER id,
  ADD COLUMN id_post INT NULL AFTER id_denunciado,
  ADD COLUMN id_filme INT NULL AFTER id_post,
  ADD CONSTRAINT fk_denuncia_post FOREIGN KEY (id_post) REFERENCES post(id) ON DELETE SET NULL;

-- chat: conversas privadas (grupo = 0, duas pessoas) e grupos. Quem é chamado entra como 'pendente'
-- (solicitação de contato) e só vira 'aceito' quando aprova. lida_ate = id da última mensagem lida.
CREATE TABLE IF NOT EXISTS conversas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  grupo TINYINT(1) NOT NULL DEFAULT 0,
  nome VARCHAR(60) NULL,
  criador_id INT NULL,
  criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (criador_id) REFERENCES usuarios(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS conversa_membros (
  id_conversa INT NOT NULL,
  id_usuario INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pendente',
  lida_ate INT NOT NULL DEFAULT 0,
  visto_em DATETIME NULL, -- quando leu, enviar não conta (migration 012)
  PRIMARY KEY (id_conversa, id_usuario),
  FOREIGN KEY (id_conversa) REFERENCES conversas(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS mensagens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_conversa INT NOT NULL,
  id_usuario INT NULL,
  texto TEXT NOT NULL,
  criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (id_conversa, id),
  FOREIGN KEY (id_conversa) REFERENCES conversas(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE SET NULL
);

-- feed: posts livres (fora de comunidade), com filme marcado opcional, e curtidas
CREATE TABLE IF NOT EXISTS feed_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  texto VARCHAR(500) NOT NULL,
  id_filme INT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (criado_em),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS feed_curtidas (
  id_post INT NOT NULL,
  id_usuario INT NOT NULL,
  PRIMARY KEY (id_post, id_usuario),
  FOREIGN KEY (id_post) REFERENCES feed_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- denúncia de post do feed
ALTER TABLE denuncias
  ADD COLUMN id_feed INT NULL AFTER id_filme,
  ADD CONSTRAINT fk_denuncia_feed FOREIGN KEY (id_feed) REFERENCES feed_posts(id) ON DELETE SET NULL;

-- feed: upvote/downvote no lugar de curtida (curtidas antigas viram upvote) e uma mídia (imagem ou vídeo) por post
CREATE TABLE IF NOT EXISTS feed_votos (
  id_post INT NOT NULL,
  id_usuario INT NOT NULL,
  voto TINYINT NOT NULL,
  PRIMARY KEY (id_post, id_usuario),
  FOREIGN KEY (id_post) REFERENCES feed_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);
INSERT IGNORE INTO feed_votos (id_post, id_usuario, voto) SELECT id_post, id_usuario, 1 FROM feed_curtidas;
DROP TABLE feed_curtidas;
ALTER TABLE feed_posts ADD COLUMN midia VARCHAR(255) NULL AFTER id_filme, ADD COLUMN midia_tipo VARCHAR(10) NULL AFTER midia;

ALTER TABLE feed_posts ADD COLUMN retido_em DATETIME NULL;
ALTER TABLE feed_posts MODIFY texto VARCHAR(1000) NOT NULL; -- menções viram @[tipo:id] e podem ficar maiores que o texto digitado

-- notificações: alguém me seguiu, me mencionou (feed, avaliação, comunidade) ou entrou numa comunidade que eu administro
CREATE TABLE IF NOT EXISTS notificacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  id_autor INT NOT NULL,
  tipo VARCHAR(10) NOT NULL, -- seguiu | mencao | entrou
  link VARCHAR(255) NOT NULL,
  contexto VARCHAR(255) NOT NULL DEFAULT '',
  lida TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (id_usuario, lida),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_autor) REFERENCES usuarios(id) ON DELETE CASCADE
);
ALTER TABLE analises MODIFY comentario VARCHAR(600); -- menções viram @[u:id] e podem passar dos 255 digitados

-- comentários nos posts do feed
CREATE TABLE IF NOT EXISTS feed_comentarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_post INT NOT NULL,
  id_usuario INT NOT NULL,
  texto VARCHAR(1000) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (id_post),
  FOREIGN KEY (id_post) REFERENCES feed_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);
-- notificações de menção em post do feed passam a abrir a página do post
UPDATE notificacoes SET link = CONCAT('postFeed.php?id=', SUBSTRING_INDEX(link, '#feed-', -1)) WHERE link LIKE 'perfil.php?%#feed-%';

-- privacidade: perfil privado (seguir vira pedido), lista privada e comunidade privada (entrada por convite)
ALTER TABLE usuarios ADD COLUMN privado TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE listas ADD COLUMN privada TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE comunidades ADD COLUMN privada TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS pedidos_seguir (
  id_solicitante INT NOT NULL,
  id_alvo INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_solicitante, id_alvo),
  FOREIGN KEY (id_solicitante) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_alvo) REFERENCES usuarios(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS comunidade_convites (
  id_comunidade INT NOT NULL,
  id_usuario INT NOT NULL,
  id_autor INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_comunidade, id_usuario),
  FOREIGN KEY (id_comunidade) REFERENCES comunidades(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_autor) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- pedidos para entrar em comunidade privada (o dono ou um admin aceita pelas notificações)
CREATE TABLE IF NOT EXISTS comunidade_pedidos (
  id_comunidade INT NOT NULL,
  id_usuario INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_comunidade, id_usuario),
  FOREIGN KEY (id_comunidade) REFERENCES comunidades(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- sugestões de filmes (usuários -> administradores) e filmes adicionados pela equipe
CREATE TABLE IF NOT EXISTS sugestoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    ano SMALLINT NULL,
    direcao VARCHAR(120) NULL,
    link VARCHAR(255) NULL,
    motivo VARCHAR(500) NULL,
    status ENUM('aberta', 'adicionada', 'dispensada') NOT NULL DEFAULT 'aberta',
    id_filme INT NULL,
    resolvido_por INT NULL,
    resolvido_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (status, criado_em),
    CONSTRAINT FK_SUGESTAO_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);
ALTER TABLE filmes ADD COLUMN IF NOT EXISTS adicionado_por INT NULL;

-- reportes de filmes (usuários -> administradores) e filmes excluídos pela equipe (não voltam pelo TMDb)
CREATE TABLE IF NOT EXISTS reportes_filme (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_filme INT NOT NULL,
    filme_titulo VARCHAR(255) NOT NULL,
    id_usuario INT NOT NULL,
    motivo VARCHAR(20) NOT NULL,
    detalhes VARCHAR(500) NULL,
    status ENUM('aberto', 'resolvido') NOT NULL DEFAULT 'aberto',
    acao VARCHAR(10) NULL,
    resolvido_por INT NULL,
    resolvido_em DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (status, id_filme),
    CONSTRAINT FK_REPORTE_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS filmes_removidos (
    id INT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    removido_por INT NULL,
    removido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- selo de conta oficial (verificada)
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS verificado TINYINT(1) NOT NULL DEFAULT 0;
UPDATE usuarios SET verificado = 1, email_verificado_em = COALESCE(email_verificado_em, NOW()) WHERE id = 1;

-- inscrições de Web Push (um aparelho por linha)
CREATE TABLE IF NOT EXISTS push_inscricoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    token VARCHAR(255) NOT NULL,          -- sessão que ativou: sem sessão válida não há envio
    endpoint VARCHAR(1000) NOT NULL,
    endpoint_hash CHAR(64) NOT NULL UNIQUE,
    ultima_msg INT NOT NULL DEFAULT 0,    -- até onde o aparelho já foi avisado
    ultima_notif DATETIME NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (id_usuario),
    CONSTRAINT FK_PUSH_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- identificador da mensagem gerado no aparelho: reenviar não duplica (migration 005)
ALTER TABLE mensagens
    ADD COLUMN IF NOT EXISTS uid CHAR(36) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_mensagem_uid (id_conversa, id_usuario, uid);

-- preferências de notificação: sem linha = tudo ligado (migration 006)
CREATE TABLE IF NOT EXISTS notificacao_preferencias (
    id_usuario INT NOT NULL PRIMARY KEY,
    ativas TINYINT(1) NOT NULL DEFAULT 1,       -- chave geral: desligada, nada é gravado nem enviado por push
    mensagens TINYINT(1) NOT NULL DEFAULT 1,
    seguidores TINYINT(1) NOT NULL DEFAULT 1,   -- seguidores, pedidos e convites
    mencoes TINYINT(1) NOT NULL DEFAULT 1,
    votos TINYINT(1) NOT NULL DEFAULT 1,
    comentarios TINYINT(1) NOT NULL DEFAULT 1,
    listas TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT FK_NOTIFPREF_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- consulta de "essa notificação já existe?" (voto, comentário, lista salva): só cria índice
ALTER TABLE notificacoes ADD INDEX IF NOT EXISTS idx_notif_dedup (id_usuario, id_autor, tipo, link(100));

-- data de criação de contas e listas: linhas antigas ficam NULL, novas recebem a data (migration 008)
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS criado_em DATETIME NULL;
ALTER TABLE usuarios MODIFY criado_em DATETIME NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE listas ADD COLUMN IF NOT EXISTS criado_em DATETIME NULL;
ALTER TABLE listas MODIFY criado_em DATETIME NULL DEFAULT CURRENT_TIMESTAMP;

-- favoritos (coração) em filmes e artistas; aba visível a outros só se favoritos_publicos = 1 (migration 010)
CREATE TABLE IF NOT EXISTS favoritos_filmes (
    id_usuario INT NOT NULL,
    id_filme INT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_filme),
    CONSTRAINT FK_FAVFILME_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT FK_FAVFILME_FILME FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE CASCADE
);

-- artista é do TMDb: guarda nome e foto do momento em que foi favoritado
CREATE TABLE IF NOT EXISTS favoritos_pessoas (
    id_usuario INT NOT NULL,
    id_pessoa INT NOT NULL,
    nome VARCHAR(255) NOT NULL,
    foto VARCHAR(255) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_pessoa),
    CONSTRAINT FK_FAVPESSOA_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS favoritos_publicos TINYINT(1) NOT NULL DEFAULT 0;
