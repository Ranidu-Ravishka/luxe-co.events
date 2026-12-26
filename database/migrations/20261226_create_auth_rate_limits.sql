CREATE TABLE IF NOT EXISTS `auth_rate_limits` (
  `identifier_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `attempts` smallint unsigned NOT NULL DEFAULT 0,
  `window_started_at` datetime NOT NULL,
  `locked_until` datetime DEFAULT NULL,
  PRIMARY KEY (`identifier_hash`),
  KEY `idx_auth_rate_limits_window` (`window_started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
