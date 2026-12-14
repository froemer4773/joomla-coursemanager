-- com_coursemanager 1.0.0
-- Alle DATETIME-Spalten in UTC (PRD §14 Technik).
-- Keine Fremdschlüssel: Löschsperren werden in den Models geprüft (PRD §14.6).

CREATE TABLE IF NOT EXISTS `#__coursemanager_courses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` mediumtext,
  `article_id` int unsigned NULL DEFAULT NULL COMMENT 'Joomla-Beitrag mit weiteren Informationen',
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_trainers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `email` varchar(255) NULL DEFAULT NULL,
  `phone` varchar(50) NULL DEFAULT NULL,
  `bio` text,
  `photo_url` varchar(255) NULL DEFAULT NULL,
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_dates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int unsigned NOT NULL,
  `trainer_id` int unsigned NULL DEFAULT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NULL DEFAULT NULL,
  `registration_deadline` datetime NULL DEFAULT NULL,
  `location` varchar(255) NULL DEFAULT NULL,
  `max_participants` int unsigned NULL DEFAULT NULL COMMENT 'NULL = unbegrenzt',
  `price` decimal(10,2) NULL DEFAULT NULL,
  `registrations_count` int unsigned NOT NULL DEFAULT 0 COMMENT 'Altfeld, manuell pflegbar',
  `notes` text,
  `recurrence` text NULL COMMENT 'Regel der Kursreihe (JSON), nur zur Anzeige/Neuerzeugung',
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active|inactive|cancelled',
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NULL DEFAULT NULL,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_course` (`course_id`),
  KEY `idx_trainer` (`trainer_id`),
  KEY `idx_status_start` (`status`, `start_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_participants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) NULL DEFAULT NULL,
  `confirmed_at` datetime NULL DEFAULT NULL,
  `anonymized_at` datetime NULL DEFAULT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_bookings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `date_id` int unsigned NOT NULL,
  `participant_id` int unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'offen' COMMENT 'offen|bestaetigt|anfrage|warteliste|storniert',
  `waitlist_position` int unsigned NULL DEFAULT NULL,
  `price` decimal(10,2) NULL DEFAULT NULL COMMENT 'Preis zum Buchungszeitpunkt, NULL = Terminpreis',
  `paid_at` datetime NULL DEFAULT NULL COMMENT 'bezahlt am (UTC), NULL = offen',
  `refund_amount` decimal(10,2) NULL DEFAULT NULL,
  `refunded_at` datetime NULL DEFAULT NULL,
  `photo_consent_at` datetime NULL DEFAULT NULL COMMENT 'Fotoeinwilligung erteilt am (UTC), NULL = keine',
  `created` datetime NOT NULL,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_date_status` (`date_id`, `status`),
  KEY `idx_participant` (`participant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_mail_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `template_type` varchar(32) NOT NULL COMMENT 'admin|participant',
  `subject` varchar(255) NOT NULL,
  `body_html` mediumtext NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_template_type` (`template_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_booking_tokens` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int unsigned NOT NULL,
  `token_hash` char(64) NOT NULL COMMENT 'sha256 des Tokens, der Klartext steht nur im Mail-Link',
  `purpose` varchar(20) NOT NULL COMMENT 'cancel',
  `expires_at` datetime NOT NULL,
  `used_at` datetime NULL DEFAULT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_token_hash` (`token_hash`),
  KEY `idx_booking` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_rate_limits` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip_hash` char(64) NOT NULL,
  `action` varchar(20) NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_action_created` (`ip_hash`, `action`, `created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__coursemanager_date_costs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `date_id` int unsigned NOT NULL,
  `label` varchar(200) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `per_session` tinyint NOT NULL DEFAULT 0 COMMENT '1 = Betrag je nicht abgesagter Einheit',
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_date` (`date_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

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
