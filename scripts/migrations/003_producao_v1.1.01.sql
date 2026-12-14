-- ============================================================
-- 003 — Atualiza um banco v1.0 para a v1.1.01 SEM alterar dados existentes.
-- Só cria tabelas e colunas novas (IF NOT EXISTS): pode rodar mais de uma vez.
-- Não apaga, não renomeia e não atualiza nenhuma linha que já exista.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- Faça um backup (Exportar) antes.
-- ============================================================

-- USUÁRIOS: colunas novas (todas vazias ou com 0 para as contas atuais)
ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS email_verificado_em DATETIME NULL,
    ADD COLUMN IF NOT EXISTS twofa_email TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS login_codigo_hash CHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS login_codigo_expira DATETIME NULL,
    ADD COLUMN IF NOT EXISTS termos_aceitos_em DATETIME NULL,
    ADD COLUMN IF NOT EXISTS termos_versao VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS banner VARCHAR(30) NULL,
    ADD COLUMN IF NOT EXISTS suspenso_ate DATETIME NULL,
    ADD COLUMN IF NOT EXISTS banido_em DATETIME NULL,
    ADD COLUMN IF NOT EXISTS privado TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS verificado TINYINT(1) NOT NULL DEFAULT 0;

-- ANÁLISES: data da avaliação (as que já existem recebem a data em que o script rodar)
-- e comentário maior (só aumenta o limite, nenhum texto muda)
ALTER TABLE analises ADD COLUMN IF NOT EXISTS criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE analises MODIFY comentario VARCHAR(600);

-- LISTAS
ALTER TABLE listas
    ADD COLUMN IF NOT EXISTS watchlist_de INT NULL UNIQUE,
    ADD COLUMN IF NOT EXISTS privada TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE lista_filmes ADD COLUMN IF NOT EXISTS ordem INT NOT NULL AUTO_INCREMENT UNIQUE;

-- COMUNIDADES E FILMES
ALTER TABLE comunidades ADD COLUMN IF NOT EXISTS privada TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE filmes ADD COLUMN IF NOT EXISTS adicionado_por INT NULL;

-- CONTA: confirmação de e-mail e redefinição de senha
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

CREATE TABLE IF NOT EXISTS seguidores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario_seguidor INT NOT NULL,
  id_usuario_seguindo INT NOT NULL,
  UNIQUE KEY (id_usuario_seguidor, id_usuario_seguindo)
);

-- tabela antiga da watchlist: o código ainda a limpa ao excluir um filme
CREATE TABLE IF NOT EXISTS watchlist (
  id_usuario INT NOT NULL,
  id_filme INT NOT NULL,
  adicionado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario, id_filme),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS votos_analises (
  id_filme INT NOT NULL,
  id_autor INT NOT NULL,
  id_usuario INT NOT NULL,
  voto TINYINT NOT NULL,
  PRIMARY KEY (id_filme, id_autor, id_usuario),
  FOREIGN KEY (id_filme, id_autor) REFERENCES analises(id_filme, id_usuario) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- vários donos por comunidade
CREATE TABLE IF NOT EXISTS comunidade_donos (
    id_comunidade INT NOT NULL,
    id_usuario INT NOT NULL,
    PRIMARY KEY (id_comunidade, id_usuario),
    CONSTRAINT FK_DONO_COMUNIDADE FOREIGN KEY (id_comunidade) REFERENCES comunidades (id) ON DELETE CASCADE,
    CONSTRAINT FK_DONO_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios (id) ON DELETE CASCADE
);
-- copia o dono atual de cada comunidade para a tabela nova (sem isso os donos perdem o controle
-- das próprias comunidades). Não altera a tabela comunidades.
INSERT IGNORE INTO comunidade_donos (id_comunidade, id_usuario) SELECT id, dono_id FROM comunidades;

-- MODERAÇÃO
CREATE TABLE IF NOT EXISTS bloqueios (
  id_bloqueador INT NOT NULL,
  id_bloqueado INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_bloqueador, id_bloqueado),
  FOREIGN KEY (id_bloqueador) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_bloqueado) REFERENCES usuarios(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS usuario_generos (
  id_usuario INT NOT NULL,
  id_genero INT NOT NULL,
  PRIMARY KEY (id_usuario, id_genero),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- FEED
CREATE TABLE IF NOT EXISTS feed_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  texto VARCHAR(1000) NOT NULL,
  id_filme INT NULL,
  midia VARCHAR(255) NULL,
  midia_tipo VARCHAR(10) NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (criado_em),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS feed_votos (
  id_post INT NOT NULL,
  id_usuario INT NOT NULL,
  voto TINYINT NOT NULL,
  PRIMARY KEY (id_post, id_usuario),
  FOREIGN KEY (id_post) REFERENCES feed_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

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

-- DENÚNCIAS (já no formato final: perfis, avaliações, posts de comunidade e do feed)
CREATE TABLE IF NOT EXISTS denuncias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(10) NOT NULL DEFAULT 'usuario',
  id_denunciante INT NOT NULL,
  id_denunciado INT NOT NULL,
  id_post INT NULL,
  id_filme INT NULL,
  id_feed INT NULL,
  motivo VARCHAR(30) NOT NULL,
  detalhes VARCHAR(500) NOT NULL DEFAULT '',
  criada_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status ENUM('aberta', 'resolvida') NOT NULL DEFAULT 'aberta',
  acao VARCHAR(20) NULL,
  resolvida_por INT NULL,
  resolvida_em DATETIME NULL,
  FOREIGN KEY (id_denunciante) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_denunciado) REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_denuncia_post FOREIGN KEY (id_post) REFERENCES post(id) ON DELETE SET NULL,
  CONSTRAINT fk_denuncia_feed FOREIGN KEY (id_feed) REFERENCES feed_posts(id) ON DELETE SET NULL
);

-- MENSAGENS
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

-- NOTIFICAÇÕES
CREATE TABLE IF NOT EXISTS notificacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT NOT NULL,
  id_autor INT NOT NULL,
  tipo VARCHAR(10) NOT NULL,
  link VARCHAR(255) NOT NULL,
  contexto VARCHAR(255) NOT NULL DEFAULT '',
  lida TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (id_usuario, lida),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_autor) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- PRIVACIDADE: pedidos para seguir e convites/pedidos de comunidade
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

CREATE TABLE IF NOT EXISTS comunidade_pedidos (
  id_comunidade INT NOT NULL,
  id_usuario INT NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_comunidade, id_usuario),
  FOREIGN KEY (id_comunidade) REFERENCES comunidades(id) ON DELETE CASCADE,
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- CATÁLOGO: sugestões, reportes e filmes excluídos pela equipe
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
