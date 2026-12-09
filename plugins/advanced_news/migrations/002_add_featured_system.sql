-- advanced_news 1.1.0 - featured articles system
-- Idempotent: 001 already declares these columns, so ADD ... IF NOT EXISTS is required.

ALTER TABLE `advanced_news_articles`
  ADD COLUMN IF NOT EXISTS `featured_priority` INT(3) DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `featured_expires` DATETIME NULL;

ALTER TABLE `advanced_news_articles`
  ADD INDEX IF NOT EXISTS `idx_featured` (`featured_priority`, `featured_expires`);
