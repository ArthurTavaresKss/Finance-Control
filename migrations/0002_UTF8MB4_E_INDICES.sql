-- Migration 0002: converte as tabelas para utf8mb4 (aceita emoji e qualquer
-- caractere Unicode) e cria índices para as consultas por usuário e data.
-- Idempotente: pode rodar de novo sem efeito colateral.

ALTER TABLE `usuarios`               CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `transacoes`             CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `transacoes_recorrentes` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `predefinicoes`          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE INDEX IF NOT EXISTS `idx_transacoes_usuario_data` ON `transacoes` (`id_usuario`, `data_transacao`);
CREATE INDEX IF NOT EXISTS `idx_recorrentes_usuario_inicio` ON `transacoes_recorrentes` (`id_usuario`, `data_transacao_inicio`);
