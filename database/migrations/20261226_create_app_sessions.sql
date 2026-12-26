CREATE TABLE IF NOT EXISTS `app_sessions` (
  `session_id` varchar(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `session_data` mediumblob NOT NULL,
  `expires_at` bigint unsigned NOT NULL,
  PRIMARY KEY (`session_id`),
  KEY `idx_app_sessions_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
