-- 1.5.0: Kursreihen (Termin mit Einheiten), Preis und Erstattung je Buchung, Kosten pro Einheit (PRD §14 "Kursreihen").

CREATE TABLE IF NOT EXISTS `#__coursemanager_date_sessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `date_id` int unsigned NOT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active|cancelled',
  `note` varchar(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_date_start` (`date_id`, `start_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `#__coursemanager_dates` ADD COLUMN `recurrence` text NULL AFTER `notes`;

ALTER TABLE `#__coursemanager_bookings` ADD COLUMN `price` decimal(10,2) NULL DEFAULT NULL AFTER `waitlist_position`;
ALTER TABLE `#__coursemanager_bookings` ADD COLUMN `refund_amount` decimal(10,2) NULL DEFAULT NULL AFTER `paid_at`;
ALTER TABLE `#__coursemanager_bookings` ADD COLUMN `refunded_at` datetime NULL DEFAULT NULL AFTER `refund_amount`;

ALTER TABLE `#__coursemanager_date_costs` ADD COLUMN `per_session` tinyint NOT NULL DEFAULT 0 AFTER `amount`;

-- Bestandsbuchungen: Preis zum heutigen Stand festschreiben.
UPDATE `#__coursemanager_bookings` AS `b`
  INNER JOIN `#__coursemanager_dates` AS `d` ON `d`.`id` = `b`.`date_id`
  SET `b`.`price` = `d`.`price`
  WHERE `b`.`price` IS NULL;
