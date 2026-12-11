CREATE TABLE IF NOT EXISTS `#__coursemanager_import_map` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `source` varchar(100) NOT NULL COMMENT 'Kennung der Importquelle',
  `entity` varchar(30) NOT NULL,
  `old_id` bigint unsigned NOT NULL,
  `new_id` int unsigned NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_source_entity_old` (`source`, `entity`, `old_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
