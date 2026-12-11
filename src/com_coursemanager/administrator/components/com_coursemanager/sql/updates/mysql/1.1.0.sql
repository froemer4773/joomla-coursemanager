ALTER TABLE `#__coursemanager_bookings` ADD COLUMN `paid_at` datetime NULL DEFAULT NULL COMMENT 'bezahlt am (UTC), NULL = offen' AFTER `waitlist_position`;
ALTER TABLE `#__coursemanager_participants` ADD COLUMN `anonymized_at` datetime NULL DEFAULT NULL AFTER `confirmed_at`;

CREATE TABLE IF NOT EXISTS `#__coursemanager_date_costs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `date_id` int unsigned NOT NULL,
  `label` varchar(200) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_date` (`date_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
