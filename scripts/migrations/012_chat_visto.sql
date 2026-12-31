-- ============================================================
-- 012 — "Visto" no chat: quando cada pessoa leu a conversa. Só cria a coluna; nenhuma linha é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
ALTER TABLE conversa_membros ADD COLUMN IF NOT EXISTS visto_em DATETIME NULL;
