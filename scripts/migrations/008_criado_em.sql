-- ============================================================
-- 008 — Data de criação de contas e listas (calendário de atividade do perfil). Só cria colunas: as linhas que já
-- existem ficam com NULL (data desconhecida) e as novas recebem a data automaticamente. Nenhuma linha é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
-- em dois passos: com o DEFAULT já no ADD COLUMN, todas as linhas antigas ganhariam a data de hoje
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS criado_em DATETIME NULL;
ALTER TABLE usuarios MODIFY criado_em DATETIME NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE listas ADD COLUMN IF NOT EXISTS criado_em DATETIME NULL;
ALTER TABLE listas MODIFY criado_em DATETIME NULL DEFAULT CURRENT_TIMESTAMP;
