-- ============================================================
-- 005 — Identificador da mensagem gerado no aparelho (uid): reenviar a mesma mensagem depois de uma
-- resposta perdida devolve a mensagem que já existe em vez de gravar outra. Só cria coluna e índice
-- (NULL para as mensagens antigas e para quem não manda uid): pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
ALTER TABLE mensagens
    ADD COLUMN IF NOT EXISTS uid CHAR(36) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_mensagem_uid (id_conversa, id_usuario, uid);
