-- ============================================================
-- SKYWEB.AZ — Şikayət və Təklif (Complaints & Suggestions)
-- İki tərəfli şəxsi yazışma cədvəlləri
-- Təhlükəsiz, idempotent (CREATE TABLE IF NOT EXISTS) — mövcud
-- məlumatlara toxunmur, heç nə silmir.
-- MySQL 5.7+ / MariaDB 10.2+ / utf8mb4
-- ============================================================

CREATE TABLE IF NOT EXISTS `sky_feedback_threads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(16) NOT NULL DEFAULT 'suggestion',
  `status` VARCHAR(16) NOT NULL DEFAULT 'open',
  `user_unread` INT UNSIGNED NOT NULL DEFAULT 0,
  `admin_unread` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_message_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fb_threads_user` (`user_id`, `last_message_at`),
  KEY `idx_fb_threads_status` (`status`),
  KEY `idx_fb_threads_admin_unread` (`admin_unread`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sky_feedback_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `thread_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `sender_role` VARCHAR(8) NOT NULL DEFAULT 'user',
  `body` VARCHAR(255) NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fb_msgs_thread` (`thread_id`, `id`),
  KEY `idx_fb_msgs_read` (`thread_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
