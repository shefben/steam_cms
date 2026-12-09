-- advanced_news 1.0.0 - initial tables
-- Idempotent: the same tables are also declared through cms_register_plugin_table(),
-- so this migration must be safe to run against a database that already has them.

CREATE TABLE IF NOT EXISTS `advanced_news_articles` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  -- Must match news.id (BIGINT(20)) or InnoDB rejects the foreign key (errno 150).
  `core_news_id` BIGINT(20) NOT NULL,
  `featured_priority` INT(3) DEFAULT 0,
  `featured_expires` DATETIME NULL,
  `custom_excerpt` TEXT NULL,
  `tags` VARCHAR(500) NULL,
  `reading_time_minutes` INT(4) NULL,
  `author_bio` TEXT NULL,
  `social_image` VARCHAR(255) NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_core_news` (`core_news_id`),
  INDEX `idx_featured` (`featured_priority`, `featured_expires`),
  INDEX `idx_tags` (`tags`),
  FOREIGN KEY (`core_news_id`) REFERENCES `news`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `advanced_news_comments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `article_id` INT(11) NOT NULL,
  `author_name` VARCHAR(100) NOT NULL,
  `author_email` VARCHAR(255) NOT NULL,
  `comment_text` TEXT NOT NULL,
  `is_approved` BOOLEAN DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_article` (`article_id`),
  INDEX `idx_approved` (`is_approved`),
  INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
