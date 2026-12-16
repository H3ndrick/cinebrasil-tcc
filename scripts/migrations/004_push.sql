-- ============================================================
-- 004 — Inscrições de Web Push (um aparelho por linha). Só cria a tabela: pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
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
