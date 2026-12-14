-- ============================================================
-- 001 — Confirmação de e-mail, recuperação de senha, 2FA por e-mail e aceite dos termos (LGPD)
-- Só para bancos criados ANTES desta versão (o scripts/banco.sql já inclui tudo). Rode uma vez.
-- ============================================================
USE cinema;

ALTER TABLE usuarios
    ADD COLUMN email_verificado_em DATETIME NULL,
    ADD COLUMN twofa_email TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN login_codigo_hash CHAR(64) NULL,
    ADD COLUMN login_codigo_expira DATETIME NULL,
    ADD COLUMN termos_aceitos_em DATETIME NULL,
    ADD COLUMN termos_versao VARCHAR(20) NULL;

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
