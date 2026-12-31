-- ============================================================
-- 006 — Preferências de notificação (mestre + por tipo) e um índice de consulta em notificacoes. Só cria tabela e índice: quem não tem linha está com
-- tudo ligado (padrão), então nenhuma linha existente é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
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
