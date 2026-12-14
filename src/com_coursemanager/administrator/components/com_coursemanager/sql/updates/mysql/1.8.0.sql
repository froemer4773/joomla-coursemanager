ALTER TABLE `#__coursemanager_bookings` ADD COLUMN `photo_consent_at` datetime NULL DEFAULT NULL COMMENT 'Fotoeinwilligung erteilt am (UTC), NULL = keine' AFTER `refunded_at`;
