-- SkyWeb Satış Elanları — MySQL schema (utf8mb4 / InnoDB)
-- Tables are also auto-created on first request by elanlar/bootstrap.php (el_ensure_schema).
-- Charset: utf8mb4, collation: utf8mb4_unicode_ci

CREATE TABLE IF NOT EXISTS `sky_stores` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(170) NOT NULL,
  `category` VARCHAR(64) NOT NULL DEFAULT 'diger',
  `city` VARCHAR(80) NOT NULL DEFAULT 'Bakı',
  `address` VARCHAR(200) NOT NULL DEFAULT '',
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `email` VARCHAR(160) NOT NULL DEFAULT '',
  `description` TEXT NOT NULL,
  `status` VARCHAR(16) NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sky_stores_slug` (`slug`),
  UNIQUE KEY `uq_sky_stores_user` (`user_id`),
  KEY `idx_sky_stores_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_ads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `store_id` INT UNSIGNED NULL DEFAULT NULL,
  `category` VARCHAR(64) NOT NULL,
  `subcategory` VARCHAR(96) NOT NULL DEFAULT '',
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(12,2) NULL DEFAULT NULL,
  `currency` VARCHAR(8) NOT NULL DEFAULT 'AZN',
  `price_type` VARCHAR(16) NOT NULL DEFAULT 'fixed',
  `condition_type` VARCHAR(16) NOT NULL DEFAULT 'used',
  `city` VARCHAR(80) NOT NULL DEFAULT 'Bakı',
  `address` VARCHAR(200) NOT NULL DEFAULT '',
  `contact_name` VARCHAR(120) NOT NULL DEFAULT '',
  `contact_phone` VARCHAR(40) NOT NULL DEFAULT '',
  `contact_email` VARCHAR(160) NOT NULL DEFAULT '',
  `show_phone` TINYINT(1) NOT NULL DEFAULT 1,
  `delivery` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(16) NOT NULL DEFAULT 'active',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `sold_at` DATETIME NULL DEFAULT NULL,
  `expires_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sky_ads_cat` (`category`, `subcategory`),
  KEY `idx_sky_ads_status` (`status`, `created_at`),
  KEY `idx_sky_ads_user` (`user_id`),
  KEY `idx_sky_ads_city` (`city`),
  KEY `idx_sky_ads_store` (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_ad_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sky_ad_images_ad` (`ad_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `ad_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sky_fav` (`user_id`, `ad_id`),
  KEY `idx_sky_fav_ad` (`ad_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sky_messages_recv` (`receiver_id`, `is_read`),
  KEY `idx_sky_messages_ad` (`ad_id`, `sender_id`, `receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
