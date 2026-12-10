-- Migration 0003: registra tentativas de login com falha, para limitar
-- ataques de força bruta (5 por e-mail e 20 por IP a cada 15 minutos).

CREATE TABLE IF NOT EXISTS `tentativas_login` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tentativas_email` (`email`, `criado_em`),
  KEY `idx_tentativas_ip` (`ip`, `criado_em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
