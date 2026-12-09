/*!999999\- enable the sandbox mode */
-- MariaDB dump 10.19-11.4.2-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: steamcms
-- ------------------------------------------------------
-- Server version	11.4.2-MariaDB-log

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Current Database: `steamcms`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `steamcms` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `steamcms`;

--
-- Table structure for table `0405_storefront_games`
--

DROP TABLE IF EXISTS `0405_storefront_games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `0405_storefront_games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appid` int(11) DEFAULT NULL,
  `title` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_thumb` text DEFAULT NULL,
  `image_screenshot` text DEFAULT NULL,
  `purchaseButtonStr` varchar(255) DEFAULT NULL,
  `isHidden` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appid` (`appid`)
) ENGINE=InnoDB AUTO_INCREMENT=1015 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `0405_storefront_packages`
--

DROP TABLE IF EXISTS `0405_storefront_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `0405_storefront_packages` (
  `subid` int(11) NOT NULL,
  `title` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_thumb` text DEFAULT NULL,
  `image_screenshot` text DEFAULT NULL,
  `price` text DEFAULT NULL,
  `steamOnlyBadge` tinyint(1) NOT NULL DEFAULT 0,
  `isHidden` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`subid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `0405_storefront_thirdpartgames`
--

DROP TABLE IF EXISTS `0405_storefront_thirdpartgames`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `0405_storefront_thirdpartgames` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_thumb` text DEFAULT NULL,
  `image_screenshot` text DEFAULT NULL,
  `websiteUrl` text DEFAULT NULL,
  `isHidden` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `admin_logs`
--

DROP TABLE IF EXISTS `admin_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user` int(11) DEFAULT NULL,
  `action` text DEFAULT NULL,
  `ts` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_admin_logs_ts` (`ts` DESC),
  KEY `idx_admin_logs_user` (`user`),
  KEY `idx_admin_logs_user_ts` (`user`,`ts` DESC),
  CONSTRAINT `admin_logs_ibfk_1` FOREIGN KEY (`user`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_admin_logs_user` FOREIGN KEY (`user`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `admin_roles`
--

DROP TABLE IF EXISTS `admin_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `permissions` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `admin_tokens`
--

DROP TABLE IF EXISTS `admin_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_tokens` (
  `token_hash` varchar(64) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `expires` datetime DEFAULT NULL,
  PRIMARY KEY (`token_hash`),
  KEY `idx_admin_tokens_expires` (`expires`),
  KEY `idx_admin_tokens_user_id` (`user_id`),
  CONSTRAINT `admin_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_admin_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `admin_users`
--

DROP TABLE IF EXISTS `admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) DEFAULT NULL,
  `email` text DEFAULT NULL,
  `first_name` text DEFAULT NULL,
  `last_name` text DEFAULT NULL,
  `language` varchar(8) DEFAULT 'en',
  `permissions` text DEFAULT NULL,
  `role_id` int(11) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `unread_notifications` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_admin_users_role` (`role_id`),
  CONSTRAINT `admin_users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`),
  CONSTRAINT `fk_admin_users_role` FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `app_categories`
--

DROP TABLE IF EXISTS `app_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `app_categories` (
  `appid` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  PRIMARY KEY (`appid`,`category_id`),
  KEY `fk_app_categories_cat` (`category_id`),
  CONSTRAINT `fk_app_categories_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_categories_cat` FOREIGN KEY (`category_id`) REFERENCES `store_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `app_links`
--

DROP TABLE IF EXISTS `app_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `app_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appid` int(11) NOT NULL,
  `linked_appid` int(11) NOT NULL,
  `link_type` varchar(50) NOT NULL DEFAULT 'parent',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_link` (`appid`,`linked_appid`,`link_type`),
  KEY `idx_appid` (`appid`),
  KEY `idx_linked_appid` (`linked_appid`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `boards`
--

DROP TABLE IF EXISTS `boards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `boards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ordering` int(11) DEFAULT 0,
  `moderators` text DEFAULT NULL,
  `thread_count` int(11) NOT NULL DEFAULT 0,
  `post_count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bug_reports`
--

DROP TABLE IF EXISTS `bug_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bug_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email_address` varchar(256) NOT NULL,
  `description` text DEFAULT NULL,
  `reproducible` varchar(10) DEFAULT NULL,
  `repro_steps` text DEFAULT NULL,
  `os` varchar(50) DEFAULT NULL,
  `connection_type` varchar(50) DEFAULT NULL,
  `file_system` varchar(50) DEFAULT NULL,
  `reporter_comments` text DEFAULT NULL,
  `created` datetime DEFAULT current_timestamp(),
  `updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bw_history`
--

DROP TABLE IF EXISTS `bw_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bw_history` (
  `ts` timestamp NOT NULL,
  `mbps` int(10) unsigned NOT NULL,
  PRIMARY KEY (`ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cafe_directory`
--

DROP TABLE IF EXISTS `cafe_directory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cafe_directory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url` text DEFAULT NULL,
  `name` text DEFAULT NULL,
  `phone` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city_state` text DEFAULT NULL,
  `zip` text DEFAULT NULL,
  `ord` int(11) DEFAULT 0,
  `country` char(2) NOT NULL DEFAULT 'US',
  `state` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=732 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cafe_directory_names`
--

DROP TABLE IF EXISTS `cafe_directory_names`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cafe_directory_names` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `country_code` char(2) NOT NULL,
  `state_code` varchar(20) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('country','state') NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_location` (`country_code`,`state_code`,`type`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cafe_representatives`
--

DROP TABLE IF EXISTS `cafe_representatives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cafe_representatives` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url` text DEFAULT NULL,
  `website` text DEFAULT NULL,
  `email` text DEFAULT NULL,
  `rep_name` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city_province` text DEFAULT NULL,
  `zip` text DEFAULT NULL,
  `country` text DEFAULT NULL,
  `phone` text DEFAULT NULL,
  `ord` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ccafe_registration`
--

DROP TABLE IF EXISTS `ccafe_registration`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ccafe_registration` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created` datetime DEFAULT NULL,
  `company` text DEFAULT NULL,
  `address1` text DEFAULT NULL,
  `address2` text DEFAULT NULL,
  `city` text DEFAULT NULL,
  `state` text DEFAULT NULL,
  `zip` text DEFAULT NULL,
  `country` text DEFAULT NULL,
  `firstname` text DEFAULT NULL,
  `lastname` text DEFAULT NULL,
  `email` text DEFAULT NULL,
  `phone` text DEFAULT NULL,
  `fax` text DEFAULT NULL,
  `locations` int(11) DEFAULT NULL,
  `seats` int(11) DEFAULT NULL,
  `prepaid_hours` text DEFAULT NULL,
  `ship_name` text DEFAULT NULL,
  `ship_address1` text DEFAULT NULL,
  `ship_address2` text DEFAULT NULL,
  `ship_city` text DEFAULT NULL,
  `ship_state` text DEFAULT NULL,
  `ship_zip` text DEFAULT NULL,
  `ship_country` text DEFAULT NULL,
  `directory` text DEFAULT NULL,
  `contact_email` text DEFAULT NULL,
  `ship_phone` text DEFAULT NULL,
  `wire_transfer` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `content_servers`
--

DROP TABLE IF EXISTS `content_servers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `content_servers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `ip` varchar(100) DEFAULT NULL,
  `port` int(11) DEFAULT NULL,
  `total_capacity` int(11) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `filtered` tinyint(1) NOT NULL DEFAULT 0,
  `website` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=108 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `custom_pages`
--

DROP TABLE IF EXISTS `custom_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) NOT NULL,
  `page_name` varchar(255) DEFAULT NULL,
  `title` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `theme` varchar(255) DEFAULT NULL,
  `template` varchar(255) DEFAULT NULL,
  `header_image` varchar(255) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  `status` varchar(20) DEFAULT 'draft',
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug_theme` (`slug`,`theme`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `custom_titles`
--

DROP TABLE IF EXISTS `custom_titles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_titles` (
  `uniqueid` int(11) NOT NULL AUTO_INCREMENT,
  `title_name` varchar(100) DEFAULT NULL,
  `themes` varchar(255) DEFAULT NULL,
  `title_content` text NOT NULL,
  PRIMARY KEY (`uniqueid`),
  UNIQUE KEY `title_name` (`title_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `developers`
--

DROP TABLE IF EXISTS `developers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `developers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_categories`
--

DROP TABLE IF EXISTS `download_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_file_mirrors`
--

DROP TABLE IF EXISTS `download_file_mirrors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_file_mirrors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL,
  `host` varchar(255) DEFAULT NULL,
  `url` text DEFAULT NULL,
  `ord` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_mirrors_file_id` (`file_id`),
  KEY `idx_mirrors_order` (`ord`),
  CONSTRAINT `download_file_mirrors_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `download_files` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=253 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER increment_mirror_count
AFTER INSERT ON download_file_mirrors
FOR EACH ROW
BEGIN
    UPDATE download_files
    SET mirror_count = mirror_count + 1
    WHERE id = NEW.file_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER update_mirror_count
AFTER UPDATE ON download_file_mirrors
FOR EACH ROW
BEGIN
    IF OLD.file_id != NEW.file_id THEN
        UPDATE download_files
        SET mirror_count = mirror_count - 1
        WHERE id = OLD.file_id;
        UPDATE download_files
        SET mirror_count = mirror_count + 1
        WHERE id = NEW.file_id;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER decrement_mirror_count
AFTER DELETE ON download_file_mirrors
FOR EACH ROW
BEGIN
    UPDATE download_files
    SET mirror_count = mirror_count - 1
    WHERE id = OLD.file_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `download_file_versions`
--

DROP TABLE IF EXISTS `download_file_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_file_versions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL,
  `theme` varchar(32) NOT NULL,
  `page_version` varchar(32) NOT NULL,
  `is_visible` tinyint(1) DEFAULT 1,
  `render_type` enum('title_size_mirrors_buttons','title_size_mirrors_links','title_no_size_mirrors_links','mirrors_buttons_no_title','single_button','single_link','title_single_link_with_size','floating_box_single_link','floating_box_title_mirrors_links','black_buttons_table') DEFAULT 'title_size_mirrors_buttons',
  `location` varchar(32) DEFAULT 'main_content',
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_file_theme_version` (`file_id`,`theme`,`page_version`),
  KEY `idx_theme_version` (`theme`,`page_version`),
  KEY `idx_visible_sort` (`is_visible`,`sort_order`),
  CONSTRAINT `download_file_versions_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `download_files` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=183 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_files`
--

DROP TABLE IF EXISTS `download_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` mediumtext DEFAULT NULL,
  `file_size` varchar(50) DEFAULT NULL,
  `main_url` text DEFAULT NULL,
  `visibleontheme` varchar(64) DEFAULT NULL,
  `usingbutton` tinyint(1) NOT NULL DEFAULT 0,
  `buttonText` varchar(64) NOT NULL DEFAULT '',
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  `mirror_count` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_download_files_created` (`created`),
  KEY `idx_download_files_updated` (`updated`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_links`
--

DROP TABLE IF EXISTS `download_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `version` varchar(50) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `label` varchar(255) DEFAULT NULL,
  `url` text DEFAULT NULL,
  `ord` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `version` (`version`),
  CONSTRAINT `download_links_ibfk_1` FOREIGN KEY (`version`) REFERENCES `download_pages` (`version`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=114 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_page_visibility`
--

DROP TABLE IF EXISTS `download_page_visibility`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_page_visibility` (
  `theme` varchar(32) NOT NULL,
  `version` int(11) NOT NULL,
  `file_id` int(11) NOT NULL,
  PRIMARY KEY (`theme`,`version`,`file_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_pages`
--

DROP TABLE IF EXISTS `download_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `version` varchar(50) DEFAULT NULL,
  `years` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `version` (`version`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `download_system_requirements`
--

DROP TABLE IF EXISTS `download_system_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `download_system_requirements` (
  `theme` varchar(32) NOT NULL,
  `version` int(11) NOT NULL,
  `content` text NOT NULL,
  PRIMARY KEY (`theme`,`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `error_logs`
--

DROP TABLE IF EXISTS `error_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `error_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `level` varchar(20) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `file` text DEFAULT NULL,
  `line` int(11) DEFAULT NULL,
  `created` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=620 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `faq_categories`
--

DROP TABLE IF EXISTS `faq_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faq_categories` (
  `id1` bigint(20) NOT NULL,
  `id2` bigint(20) NOT NULL,
  `name` text DEFAULT NULL,
  `hidden` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id1`,`id2`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `faq_content`
--

DROP TABLE IF EXISTS `faq_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faq_content` (
  `catid1` bigint(20) DEFAULT NULL,
  `catid2` bigint(20) DEFAULT NULL,
  `faqid1` bigint(20) NOT NULL,
  `faqid2` bigint(20) NOT NULL,
  `title` text DEFAULT NULL,
  `body` text DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  PRIMARY KEY (`faqid1`,`faqid2`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_categories`
--

DROP TABLE IF EXISTS `game_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_categories` (
  `app_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  PRIMARY KEY (`app_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `game_categories_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE,
  CONSTRAINT `game_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_details`
--

DROP TABLE IF EXISTS `game_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_details` (
  `app_id` int(11) NOT NULL,
  `developer_id` int(11) DEFAULT NULL,
  `publisher_id` int(11) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `game_rating` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`app_id`),
  KEY `developer_id` (`developer_id`),
  KEY `publisher_id` (`publisher_id`),
  CONSTRAINT `game_details_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE,
  CONSTRAINT `game_details_ibfk_2` FOREIGN KEY (`developer_id`) REFERENCES `developers` (`id`),
  CONSTRAINT `game_details_ibfk_3` FOREIGN KEY (`publisher_id`) REFERENCES `publishers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_languages`
--

DROP TABLE IF EXISTS `game_languages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_languages` (
  `app_id` int(11) NOT NULL,
  `language_id` int(11) NOT NULL,
  PRIMARY KEY (`app_id`,`language_id`),
  KEY `language_id` (`language_id`),
  CONSTRAINT `game_languages_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE,
  CONSTRAINT `game_languages_ibfk_2` FOREIGN KEY (`language_id`) REFERENCES `languages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_options`
--

DROP TABLE IF EXISTS `game_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_options` (
  `app_id` int(11) NOT NULL,
  `option_name` varchar(100) NOT NULL,
  `option_value` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`app_id`,`option_name`),
  CONSTRAINT `game_options_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_packages`
--

DROP TABLE IF EXISTS `game_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_id` int(11) NOT NULL,
  `sub_id` int(11) DEFAULT NULL,
  `package_name` varchar(255) DEFAULT NULL,
  `price` varchar(50) DEFAULT NULL,
  `discount_percent` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_app_sub` (`app_id`,`sub_id`),
  CONSTRAINT `game_packages_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_stats`
--

DROP TABLE IF EXISTS `game_stats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_stats` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `game_name` varchar(255) NOT NULL,
  `game_website` varchar(255) DEFAULT NULL,
  `current_players` int(10) unsigned NOT NULL DEFAULT 0,
  `current_servers` int(10) unsigned NOT NULL DEFAULT 0,
  `player_minutes_per_month` bigint(20) unsigned NOT NULL DEFAULT 0,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_game_stats_name` (`game_name`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `game_trailers`
--

DROP TABLE IF EXISTS `game_trailers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `game_trailers` (
  `app_id` int(11) NOT NULL,
  `trailer_app_id` int(11) NOT NULL,
  PRIMARY KEY (`app_id`,`trailer_app_id`),
  KEY `trailer_app_id` (`trailer_app_id`),
  CONSTRAINT `game_trailers_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE,
  CONSTRAINT `game_trailers_ibfk_2` FOREIGN KEY (`trailer_app_id`) REFERENCES `trailers` (`trailer_app_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `games`
--

DROP TABLE IF EXISTS `games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `games` (
  `app_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `metascore` int(11) DEFAULT NULL,
  `metascore_url` text DEFAULT NULL,
  `trailer_app_id` int(11) DEFAULT NULL,
  `about_game_description` text DEFAULT NULL,
  `header_image_filename` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`app_id`),
  KEY `idx_title` (`title`),
  KEY `idx_metascore` (`metascore`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `help_texts`
--

DROP TABLE IF EXISTS `help_texts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `help_texts` (
  `page` varchar(64) NOT NULL,
  `field` varchar(64) NOT NULL,
  `content` text DEFAULT NULL,
  PRIMARY KEY (`page`,`field`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `languages`
--

DROP TABLE IF EXISTS `languages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `languages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `legacy_form_pages`
--

DROP TABLE IF EXISTS `legacy_form_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `legacy_form_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `form_type` varchar(50) NOT NULL,
  `version` varchar(50) NOT NULL,
  `content` mediumtext NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_form_version` (`form_type`,`version`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `map_contest_entries`
--

DROP TABLE IF EXISTS `map_contest_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `map_contest_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `full_name` varchar(255) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `zip` varchar(20) DEFAULT NULL,
  `dob` varchar(20) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `group_name` varchar(255) DEFAULT NULL,
  `group_member1` varchar(255) DEFAULT NULL,
  `group_member2` varchar(255) DEFAULT NULL,
  `group_member3` varchar(255) DEFAULT NULL,
  `group_member4` varchar(255) DEFAULT NULL,
  `map_name` varchar(255) DEFAULT NULL,
  `map_file` varchar(255) DEFAULT NULL,
  `source_files` varchar(255) DEFAULT NULL,
  `map_description` text DEFAULT NULL,
  `recommended_players` varchar(50) DEFAULT NULL,
  `game_mode` varchar(50) DEFAULT NULL,
  `development_time` varchar(50) DEFAULT NULL,
  `tools` varchar(255) DEFAULT NULL,
  `inspiration` text DEFAULT NULL,
  `screenshot1` varchar(255) DEFAULT NULL,
  `screenshot2` varchar(255) DEFAULT NULL,
  `screenshot3` varchar(255) DEFAULT NULL,
  `previous_experience` text DEFAULT NULL,
  `additional_comments` text DEFAULT NULL,
  `how_did_you_hear` varchar(255) DEFAULT NULL,
  `original_work` tinyint(1) DEFAULT 0,
  `agree_rules` tinyint(1) DEFAULT 0,
  `agree_license` tinyint(1) DEFAULT 0,
  `confirm_age` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_name_email` (`full_name`,`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `marketing`
--

DROP TABLE IF EXISTS `marketing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `marketing` (
  `msgtype` varchar(50) NOT NULL,
  `language` varchar(30) NOT NULL,
  `content` text NOT NULL,
  PRIMARY KEY (`msgtype`,`language`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `marketingmessages`
--

DROP TABLE IF EXISTS `marketingmessages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `marketingmessages` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `GID` varchar(255) NOT NULL,
  `DATETIME` timestamp NULL DEFAULT current_timestamp(),
  `HTML` longtext DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `idx_gid` (`GID`),
  KEY `idx_datetime` (`DATETIME`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `media`
--

DROP TABLE IF EXISTS `media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` text DEFAULT NULL,
  `uploaded` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `media_links`
--

DROP TABLE IF EXISTS `media_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `media_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_id` int(11) NOT NULL,
  `link_type` varchar(50) NOT NULL,
  `url` text NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_app_type` (`app_id`,`link_type`),
  CONSTRAINT `media_links_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `mod_log`
--

DROP TABLE IF EXISTS `mod_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mod_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `target_type` varchar(20) NOT NULL,
  `target_id` int(11) NOT NULL,
  `details` text DEFAULT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_mod_log_created` (`created`),
  CONSTRAINT `mod_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `multicapsule`
--

DROP TABLE IF EXISTS `multicapsule`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `multicapsule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group` varchar(100) NOT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `appid` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group` (`group`),
  KEY `idx_group_order` (`group`,`order`),
  KEY `appid` (`appid`),
  CONSTRAINT `multicapsule_ibfk_1` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `title` text DEFAULT NULL,
  `author` text DEFAULT NULL,
  `category` varchar(100) DEFAULT '',
  `publish_date` int(11) DEFAULT 0,
  `publish_at` int(11) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `content` text DEFAULT NULL,
  `products` text DEFAULT NULL,
  `is_official` tinyint(1) DEFAULT 1,
  `status` varchar(20) DEFAULT 'draft',
  `associated_appids` text DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `publish_date` (`publish_date`),
  KEY `publish_at` (`publish_at`),
  KEY `idx_news_status` (`status`),
  KEY `idx_news_author` (`author`(768)),
  KEY `idx_news_publish_date` (`publish_date` DESC),
  KEY `idx_news_views` (`views`),
  KEY `idx_news_status_date` (`status`,`publish_date` DESC),
  FULLTEXT KEY `idx_news_title_fulltext` (`title`)
) ENGINE=InnoDB AUTO_INCREMENT=20992 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT 0,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `is_read` tinyint(1) DEFAULT 0,
  `created` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_admin_id` (`admin_id`),
  KEY `idx_notifications_is_read` (`is_read`),
  KEY `idx_notifications_admin_read` (`admin_id`,`is_read`),
  KEY `idx_notifications_created` (`created` DESC)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER increment_notification_count
AFTER INSERT ON notifications
FOR EACH ROW
BEGIN
    IF NEW.is_read = 0 THEN
        UPDATE admin_users
        SET unread_notifications = unread_notifications + 1
        WHERE id = NEW.admin_id;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER decrement_notification_count
AFTER UPDATE ON notifications
FOR EACH ROW
BEGIN
    IF OLD.is_read = 0 AND NEW.is_read = 1 THEN
        UPDATE admin_users
        SET unread_notifications = unread_notifications - 1
        WHERE id = NEW.admin_id;
    END IF;
    IF OLD.is_read = 1 AND NEW.is_read = 0 THEN
        UPDATE admin_users
        SET unread_notifications = unread_notifications + 1
        WHERE id = NEW.admin_id;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER delete_notification_count
AFTER DELETE ON notifications
FOR EACH ROW
BEGIN
    IF OLD.is_read = 0 THEN
        UPDATE admin_users
        SET unread_notifications = unread_notifications - 1
        WHERE id = OLD.admin_id;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `page_views`
--

DROP TABLE IF EXISTS `page_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_views` (
  `date` date NOT NULL,
  `page` varchar(255) NOT NULL,
  `views` int(11) DEFAULT 0,
  PRIMARY KEY (`date`,`page`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_acl_groups`
--

DROP TABLE IF EXISTS `phpbb_acl_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_acl_groups` (
  `group_id` int(10) unsigned DEFAULT 0,
  `forum_id` int(10) unsigned DEFAULT 0,
  `auth_option_id` int(10) unsigned DEFAULT 0,
  `auth_role_id` int(10) unsigned DEFAULT 0,
  `auth_setting` tinyint(2) DEFAULT 0,
  KEY `group_id` (`group_id`),
  KEY `auth_opt_id` (`auth_option_id`),
  KEY `auth_role_id` (`auth_role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_acl_options`
--

DROP TABLE IF EXISTS `phpbb_acl_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_acl_options` (
  `auth_option_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `auth_option` varchar(50) DEFAULT '',
  `is_global` tinyint(1) unsigned DEFAULT 0,
  `is_local` tinyint(1) unsigned DEFAULT 0,
  `founder_only` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`auth_option_id`),
  UNIQUE KEY `auth_option` (`auth_option`)
) ENGINE=InnoDB AUTO_INCREMENT=126 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_acl_roles`
--

DROP TABLE IF EXISTS `phpbb_acl_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_acl_roles` (
  `role_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_name` varchar(255) DEFAULT '',
  `role_description` text NOT NULL,
  `role_type` varchar(10) DEFAULT '',
  `role_order` smallint(4) unsigned DEFAULT 0,
  PRIMARY KEY (`role_id`),
  KEY `role_type` (`role_type`),
  KEY `role_order` (`role_order`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_acl_roles_data`
--

DROP TABLE IF EXISTS `phpbb_acl_roles_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_acl_roles_data` (
  `role_id` int(10) unsigned NOT NULL DEFAULT 0,
  `auth_option_id` int(10) unsigned NOT NULL DEFAULT 0,
  `auth_setting` tinyint(2) DEFAULT 0,
  PRIMARY KEY (`role_id`,`auth_option_id`),
  KEY `ath_op_id` (`auth_option_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_acl_users`
--

DROP TABLE IF EXISTS `phpbb_acl_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_acl_users` (
  `user_id` bigint(20) unsigned DEFAULT 0,
  `forum_id` int(10) unsigned DEFAULT 0,
  `auth_option_id` int(10) unsigned DEFAULT 0,
  `auth_role_id` int(10) unsigned DEFAULT 0,
  `auth_setting` tinyint(2) DEFAULT 0,
  KEY `user_id` (`user_id`),
  KEY `auth_option_id` (`auth_option_id`),
  KEY `auth_role_id` (`auth_role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_attachments`
--

DROP TABLE IF EXISTS `phpbb_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_attachments` (
  `attach_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `post_msg_id` bigint(20) unsigned DEFAULT 0,
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `in_message` tinyint(1) unsigned DEFAULT 0,
  `poster_id` bigint(20) unsigned DEFAULT 0,
  `is_orphan` tinyint(1) unsigned DEFAULT 1,
  `physical_filename` varchar(255) DEFAULT '',
  `real_filename` varchar(255) DEFAULT '',
  `download_count` int(10) unsigned DEFAULT 0,
  `attach_comment` text NOT NULL,
  `extension` varchar(100) DEFAULT '',
  `mimetype` varchar(100) DEFAULT '',
  `filesize` int(10) unsigned DEFAULT 0,
  `filetime` int(11) unsigned DEFAULT 0,
  `thumbnail` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`attach_id`),
  KEY `filetime` (`filetime`),
  KEY `post_msg_id` (`post_msg_id`),
  KEY `topic_id` (`topic_id`),
  KEY `poster_id` (`poster_id`),
  KEY `is_orphan` (`is_orphan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_banlist`
--

DROP TABLE IF EXISTS `phpbb_banlist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_banlist` (
  `ban_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ban_userid` bigint(20) unsigned DEFAULT 0,
  `ban_ip` varchar(40) DEFAULT '',
  `ban_email` varchar(100) DEFAULT '',
  `ban_start` int(11) unsigned DEFAULT 0,
  `ban_end` int(11) unsigned DEFAULT 0,
  `ban_exclude` tinyint(1) unsigned DEFAULT 0,
  `ban_reason` varchar(255) DEFAULT '',
  `ban_give_reason` varchar(255) DEFAULT '',
  PRIMARY KEY (`ban_id`),
  KEY `ban_end` (`ban_end`),
  KEY `ban_user` (`ban_userid`,`ban_exclude`),
  KEY `ban_email` (`ban_email`,`ban_exclude`),
  KEY `ban_ip` (`ban_ip`,`ban_exclude`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_bbcodes`
--

DROP TABLE IF EXISTS `phpbb_bbcodes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_bbcodes` (
  `bbcode_id` smallint(4) unsigned NOT NULL DEFAULT 0,
  `bbcode_tag` varchar(16) DEFAULT '',
  `bbcode_helpline` text NOT NULL,
  `display_on_posting` tinyint(1) unsigned DEFAULT 0,
  `bbcode_match` text NOT NULL,
  `bbcode_tpl` mediumtext NOT NULL,
  `first_pass_match` mediumtext NOT NULL,
  `first_pass_replace` mediumtext NOT NULL,
  `second_pass_match` mediumtext NOT NULL,
  `second_pass_replace` mediumtext NOT NULL,
  PRIMARY KEY (`bbcode_id`),
  KEY `display_on_post` (`display_on_posting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_bookmarks`
--

DROP TABLE IF EXISTS `phpbb_bookmarks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_bookmarks` (
  `topic_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`topic_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_bots`
--

DROP TABLE IF EXISTS `phpbb_bots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_bots` (
  `bot_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bot_active` tinyint(1) unsigned DEFAULT 1,
  `bot_name` text NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `bot_agent` varchar(255) DEFAULT '',
  `bot_ip` varchar(255) DEFAULT '',
  PRIMARY KEY (`bot_id`),
  KEY `bot_active` (`bot_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_config`
--

DROP TABLE IF EXISTS `phpbb_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_config` (
  `config_name` varchar(255) NOT NULL DEFAULT '',
  `config_value` varchar(255) DEFAULT '',
  `is_dynamic` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`config_name`),
  KEY `is_dynamic` (`is_dynamic`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_config_text`
--

DROP TABLE IF EXISTS `phpbb_config_text`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_config_text` (
  `config_name` varchar(255) NOT NULL DEFAULT '',
  `config_value` mediumtext NOT NULL,
  PRIMARY KEY (`config_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_confirm`
--

DROP TABLE IF EXISTS `phpbb_confirm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_confirm` (
  `confirm_id` char(32) NOT NULL DEFAULT '',
  `session_id` char(32) NOT NULL DEFAULT '',
  `confirm_type` tinyint(3) DEFAULT 0,
  `code` varchar(8) DEFAULT '',
  `seed` int(10) unsigned DEFAULT 0,
  `attempts` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`session_id`,`confirm_id`),
  KEY `confirm_type` (`confirm_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_disallow`
--

DROP TABLE IF EXISTS `phpbb_disallow`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_disallow` (
  `disallow_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `disallow_username` varchar(255) DEFAULT '',
  PRIMARY KEY (`disallow_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_drafts`
--

DROP TABLE IF EXISTS `phpbb_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_drafts` (
  `draft_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `forum_id` int(10) unsigned DEFAULT 0,
  `save_time` int(11) unsigned DEFAULT 0,
  `draft_subject` text NOT NULL,
  `draft_message` mediumtext NOT NULL,
  PRIMARY KEY (`draft_id`),
  KEY `save_time` (`save_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_ext`
--

DROP TABLE IF EXISTS `phpbb_ext`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_ext` (
  `ext_name` varchar(255) DEFAULT '',
  `ext_active` tinyint(1) unsigned DEFAULT 0,
  `ext_state` text NOT NULL,
  UNIQUE KEY `ext_name` (`ext_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_extension_groups`
--

DROP TABLE IF EXISTS `phpbb_extension_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_extension_groups` (
  `group_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_name` varchar(255) DEFAULT '',
  `cat_id` tinyint(2) DEFAULT 0,
  `allow_group` tinyint(1) unsigned DEFAULT 0,
  `download_mode` tinyint(1) unsigned DEFAULT 1,
  `upload_icon` varchar(255) DEFAULT '',
  `max_filesize` int(10) unsigned DEFAULT 0,
  `allowed_forums` text NOT NULL,
  `allow_in_pm` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`group_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_extensions`
--

DROP TABLE IF EXISTS `phpbb_extensions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_extensions` (
  `extension_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_id` int(10) unsigned DEFAULT 0,
  `extension` varchar(100) DEFAULT '',
  PRIMARY KEY (`extension_id`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_forums`
--

DROP TABLE IF EXISTS `phpbb_forums`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_forums` (
  `forum_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int(10) unsigned DEFAULT 0,
  `left_id` int(10) unsigned DEFAULT 0,
  `right_id` int(10) unsigned DEFAULT 0,
  `forum_parents` mediumtext NOT NULL,
  `forum_name` text NOT NULL,
  `forum_desc` text NOT NULL,
  `forum_desc_bitfield` varchar(255) DEFAULT '',
  `forum_desc_options` int(10) unsigned DEFAULT 7,
  `forum_desc_uid` varchar(8) DEFAULT '',
  `forum_link` varchar(255) DEFAULT '',
  `forum_password` varchar(255) DEFAULT '',
  `forum_style` int(10) unsigned DEFAULT 0,
  `forum_image` varchar(255) DEFAULT '',
  `forum_rules` text NOT NULL,
  `forum_rules_link` varchar(255) DEFAULT '',
  `forum_rules_bitfield` varchar(255) DEFAULT '',
  `forum_rules_options` int(10) unsigned DEFAULT 7,
  `forum_rules_uid` varchar(8) DEFAULT '',
  `forum_topics_per_page` smallint(4) unsigned DEFAULT 0,
  `forum_type` tinyint(4) DEFAULT 0,
  `forum_status` tinyint(4) DEFAULT 0,
  `forum_last_post_id` bigint(20) unsigned DEFAULT 0,
  `forum_last_poster_id` bigint(20) unsigned DEFAULT 0,
  `forum_last_post_subject` text NOT NULL,
  `forum_last_post_time` int(11) unsigned DEFAULT 0,
  `forum_last_poster_name` varchar(255) DEFAULT '',
  `forum_last_poster_colour` varchar(6) DEFAULT '',
  `forum_flags` tinyint(4) DEFAULT 32,
  `display_on_index` tinyint(1) unsigned DEFAULT 1,
  `enable_indexing` tinyint(1) unsigned DEFAULT 1,
  `enable_icons` tinyint(1) unsigned DEFAULT 1,
  `enable_prune` tinyint(1) unsigned DEFAULT 0,
  `prune_next` int(11) unsigned DEFAULT 0,
  `prune_days` int(10) unsigned DEFAULT 0,
  `prune_viewed` int(10) unsigned DEFAULT 0,
  `prune_freq` int(10) unsigned DEFAULT 0,
  `display_subforum_list` tinyint(1) unsigned DEFAULT 1,
  `display_subforum_limit` tinyint(1) unsigned DEFAULT 0,
  `forum_options` int(10) unsigned DEFAULT 0,
  `enable_shadow_prune` tinyint(1) unsigned DEFAULT 0,
  `prune_shadow_days` int(10) unsigned DEFAULT 7,
  `prune_shadow_freq` int(10) unsigned DEFAULT 1,
  `prune_shadow_next` int(11) DEFAULT 0,
  `forum_posts_approved` int(10) unsigned DEFAULT 0,
  `forum_posts_unapproved` int(10) unsigned DEFAULT 0,
  `forum_posts_softdeleted` int(10) unsigned DEFAULT 0,
  `forum_topics_approved` int(10) unsigned DEFAULT 0,
  `forum_topics_unapproved` int(10) unsigned DEFAULT 0,
  `forum_topics_softdeleted` int(10) unsigned DEFAULT 0,
  `is_historical` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`forum_id`),
  KEY `left_right_id` (`left_id`,`right_id`),
  KEY `forum_lastpost_id` (`forum_last_post_id`),
  KEY `idx_forums_historical` (`is_historical`)
) ENGINE=InnoDB AUTO_INCREMENT=1908 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_forums_access`
--

DROP TABLE IF EXISTS `phpbb_forums_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_forums_access` (
  `forum_id` int(10) unsigned NOT NULL DEFAULT 0,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `session_id` char(32) NOT NULL DEFAULT '',
  PRIMARY KEY (`forum_id`,`user_id`,`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_forums_track`
--

DROP TABLE IF EXISTS `phpbb_forums_track`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_forums_track` (
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `forum_id` int(10) unsigned NOT NULL DEFAULT 0,
  `mark_time` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`user_id`,`forum_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_forums_watch`
--

DROP TABLE IF EXISTS `phpbb_forums_watch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_forums_watch` (
  `forum_id` int(10) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `notify_status` tinyint(1) unsigned DEFAULT 0,
  KEY `forum_id` (`forum_id`),
  KEY `user_id` (`user_id`),
  KEY `notify_stat` (`notify_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_groups`
--

DROP TABLE IF EXISTS `phpbb_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_groups` (
  `group_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_type` tinyint(4) DEFAULT 1,
  `group_founder_manage` tinyint(1) unsigned DEFAULT 0,
  `group_skip_auth` tinyint(1) unsigned DEFAULT 0,
  `group_name` varchar(255) DEFAULT '',
  `group_desc` text NOT NULL,
  `group_desc_bitfield` varchar(255) DEFAULT '',
  `group_desc_options` int(10) unsigned DEFAULT 7,
  `group_desc_uid` varchar(8) DEFAULT '',
  `group_display` tinyint(1) unsigned DEFAULT 0,
  `group_avatar` varchar(255) DEFAULT '',
  `group_avatar_type` varchar(255) DEFAULT '',
  `group_avatar_width` smallint(4) unsigned DEFAULT 0,
  `group_avatar_height` smallint(4) unsigned DEFAULT 0,
  `group_rank` int(10) unsigned DEFAULT 0,
  `group_colour` varchar(6) DEFAULT '',
  `group_sig_chars` int(10) unsigned DEFAULT 0,
  `group_receive_pm` tinyint(1) unsigned DEFAULT 0,
  `group_message_limit` int(10) unsigned DEFAULT 0,
  `group_legend` int(10) unsigned DEFAULT 0,
  `group_max_recipients` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`group_id`),
  KEY `group_legend_name` (`group_legend`,`group_name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_icons`
--

DROP TABLE IF EXISTS `phpbb_icons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_icons` (
  `icons_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `icons_url` varchar(255) DEFAULT '',
  `icons_width` tinyint(4) DEFAULT 0,
  `icons_height` tinyint(4) DEFAULT 0,
  `icons_alt` varchar(255) DEFAULT '',
  `icons_order` int(10) unsigned DEFAULT 0,
  `display_on_posting` tinyint(1) unsigned DEFAULT 1,
  PRIMARY KEY (`icons_id`),
  KEY `display_on_posting` (`display_on_posting`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_lang`
--

DROP TABLE IF EXISTS `phpbb_lang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_lang` (
  `lang_id` tinyint(4) NOT NULL AUTO_INCREMENT,
  `lang_iso` varchar(30) DEFAULT '',
  `lang_dir` varchar(30) DEFAULT '',
  `lang_english_name` varchar(100) DEFAULT '',
  `lang_local_name` varchar(255) DEFAULT '',
  `lang_author` varchar(255) DEFAULT '',
  PRIMARY KEY (`lang_id`),
  KEY `lang_iso` (`lang_iso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_log`
--

DROP TABLE IF EXISTS `phpbb_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_log` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `log_type` tinyint(4) DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `forum_id` int(10) unsigned DEFAULT 0,
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `post_id` bigint(20) unsigned DEFAULT 0,
  `reportee_id` bigint(20) unsigned DEFAULT 0,
  `log_ip` varchar(40) DEFAULT '',
  `log_time` int(11) unsigned DEFAULT 0,
  `log_operation` text NOT NULL,
  `log_data` mediumtext NOT NULL,
  PRIMARY KEY (`log_id`),
  KEY `log_type` (`log_type`),
  KEY `forum_id` (`forum_id`),
  KEY `topic_id` (`topic_id`),
  KEY `reportee_id` (`reportee_id`),
  KEY `user_id` (`user_id`),
  KEY `log_time` (`log_time`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_login_attempts`
--

DROP TABLE IF EXISTS `phpbb_login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_login_attempts` (
  `attempt_ip` varchar(40) DEFAULT '',
  `attempt_browser` varchar(150) DEFAULT '',
  `attempt_forwarded_for` varchar(255) DEFAULT '',
  `attempt_time` int(11) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `username` varchar(255) DEFAULT '0',
  `username_clean` varchar(255) DEFAULT '0',
  KEY `att_ip` (`attempt_ip`,`attempt_time`),
  KEY `att_for` (`attempt_forwarded_for`,`attempt_time`),
  KEY `att_time` (`attempt_time`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_migrations`
--

DROP TABLE IF EXISTS `phpbb_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_migrations` (
  `migration_name` varchar(255) NOT NULL DEFAULT '',
  `migration_depends_on` text NOT NULL,
  `migration_schema_done` tinyint(1) unsigned DEFAULT 0,
  `migration_data_done` tinyint(1) unsigned DEFAULT 0,
  `migration_data_state` text NOT NULL,
  `migration_start_time` int(11) unsigned DEFAULT 0,
  `migration_end_time` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`migration_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_moderator_cache`
--

DROP TABLE IF EXISTS `phpbb_moderator_cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_moderator_cache` (
  `forum_id` int(10) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `username` varchar(255) DEFAULT '',
  `group_id` int(10) unsigned DEFAULT 0,
  `group_name` varchar(255) DEFAULT '',
  `display_on_index` tinyint(1) unsigned DEFAULT 1,
  KEY `disp_idx` (`display_on_index`),
  KEY `forum_id` (`forum_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_modules`
--

DROP TABLE IF EXISTS `phpbb_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_modules` (
  `module_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `module_enabled` tinyint(1) unsigned DEFAULT 1,
  `module_display` tinyint(1) unsigned DEFAULT 1,
  `module_basename` varchar(255) DEFAULT '',
  `module_class` varchar(10) DEFAULT '',
  `parent_id` int(10) unsigned DEFAULT 0,
  `left_id` int(10) unsigned DEFAULT 0,
  `right_id` int(10) unsigned DEFAULT 0,
  `module_langname` varchar(255) DEFAULT '',
  `module_mode` varchar(255) DEFAULT '',
  `module_auth` varchar(255) DEFAULT '',
  PRIMARY KEY (`module_id`),
  KEY `left_right_id` (`left_id`,`right_id`),
  KEY `module_enabled` (`module_enabled`),
  KEY `class_left_id` (`module_class`,`left_id`)
) ENGINE=InnoDB AUTO_INCREMENT=146 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_notification_emails`
--

DROP TABLE IF EXISTS `phpbb_notification_emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_notification_emails` (
  `notification_type_id` smallint(4) unsigned NOT NULL DEFAULT 0,
  `item_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `item_parent_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`notification_type_id`,`item_id`,`item_parent_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_notification_types`
--

DROP TABLE IF EXISTS `phpbb_notification_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_notification_types` (
  `notification_type_id` smallint(4) unsigned NOT NULL AUTO_INCREMENT,
  `notification_type_name` varchar(255) DEFAULT '',
  `notification_type_enabled` tinyint(1) unsigned DEFAULT 1,
  PRIMARY KEY (`notification_type_id`),
  UNIQUE KEY `type` (`notification_type_name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_notifications`
--

DROP TABLE IF EXISTS `phpbb_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_notifications` (
  `notification_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `notification_type_id` smallint(4) unsigned DEFAULT 0,
  `item_id` int(10) unsigned DEFAULT 0,
  `item_parent_id` int(10) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `notification_read` tinyint(1) unsigned DEFAULT 0,
  `notification_time` int(11) unsigned DEFAULT 1,
  `notification_data` text NOT NULL,
  PRIMARY KEY (`notification_id`),
  KEY `item_ident` (`notification_type_id`,`item_id`),
  KEY `user` (`user_id`,`notification_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_oauth_accounts`
--

DROP TABLE IF EXISTS `phpbb_oauth_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_oauth_accounts` (
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `provider` varchar(255) NOT NULL DEFAULT '',
  `oauth_provider_id` text NOT NULL,
  PRIMARY KEY (`user_id`,`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_oauth_states`
--

DROP TABLE IF EXISTS `phpbb_oauth_states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_oauth_states` (
  `user_id` bigint(20) unsigned DEFAULT 0,
  `session_id` char(32) DEFAULT '',
  `provider` varchar(255) DEFAULT '',
  `oauth_state` varchar(255) DEFAULT '',
  KEY `user_id` (`user_id`),
  KEY `provider` (`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_oauth_tokens`
--

DROP TABLE IF EXISTS `phpbb_oauth_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_oauth_tokens` (
  `user_id` bigint(20) unsigned DEFAULT 0,
  `session_id` char(32) DEFAULT '',
  `provider` varchar(255) DEFAULT '',
  `oauth_token` mediumtext NOT NULL,
  KEY `user_id` (`user_id`),
  KEY `provider` (`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_poll_options`
--

DROP TABLE IF EXISTS `phpbb_poll_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_poll_options` (
  `poll_option_id` tinyint(4) DEFAULT 0,
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `poll_option_text` text NOT NULL,
  `poll_option_total` int(10) unsigned DEFAULT 0,
  KEY `poll_opt_id` (`poll_option_id`),
  KEY `topic_id` (`topic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_poll_votes`
--

DROP TABLE IF EXISTS `phpbb_poll_votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_poll_votes` (
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `poll_option_id` tinyint(4) DEFAULT 0,
  `vote_user_id` bigint(20) unsigned DEFAULT 0,
  `vote_user_ip` varchar(40) DEFAULT '',
  KEY `topic_id` (`topic_id`),
  KEY `vote_user_id` (`vote_user_id`),
  KEY `vote_user_ip` (`vote_user_ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_posts`
--

DROP TABLE IF EXISTS `phpbb_posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_posts` (
  `post_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `forum_id` int(10) unsigned DEFAULT 0,
  `poster_id` bigint(20) unsigned DEFAULT 0,
  `icon_id` int(10) unsigned DEFAULT 0,
  `poster_ip` varchar(40) DEFAULT '',
  `post_time` int(11) unsigned DEFAULT 0,
  `post_reported` tinyint(1) unsigned DEFAULT 0,
  `enable_bbcode` tinyint(1) unsigned DEFAULT 1,
  `enable_smilies` tinyint(1) unsigned DEFAULT 1,
  `enable_magic_url` tinyint(1) unsigned DEFAULT 1,
  `enable_sig` tinyint(1) unsigned DEFAULT 1,
  `post_username` varchar(255) DEFAULT '',
  `post_subject` text NOT NULL,
  `post_text` mediumtext NOT NULL,
  `post_checksum` varchar(32) DEFAULT '',
  `post_attachment` tinyint(1) unsigned DEFAULT 0,
  `bbcode_bitfield` varchar(255) DEFAULT '',
  `bbcode_uid` varchar(8) DEFAULT '',
  `post_postcount` tinyint(1) unsigned DEFAULT 1,
  `post_edit_time` int(11) unsigned DEFAULT 0,
  `post_edit_reason` text NOT NULL,
  `post_edit_user` bigint(20) unsigned DEFAULT 0,
  `post_edit_count` smallint(4) unsigned DEFAULT 0,
  `post_edit_locked` tinyint(1) unsigned DEFAULT 0,
  `post_visibility` tinyint(3) DEFAULT 0,
  `post_delete_time` int(11) unsigned DEFAULT 0,
  `post_delete_reason` text NOT NULL,
  `post_delete_user` bigint(20) unsigned DEFAULT 0,
  `is_historical` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`post_id`),
  KEY `forum_id` (`forum_id`),
  KEY `topic_id` (`topic_id`),
  KEY `poster_ip` (`poster_ip`),
  KEY `poster_id` (`poster_id`),
  KEY `tid_post_time` (`topic_id`,`post_time`),
  KEY `post_username` (`post_username`),
  KEY `post_visibility` (`post_visibility`),
  KEY `is_historical` (`is_historical`),
  KEY `idx_posts_historical` (`is_historical`),
  KEY `idx_posts_topic_historical` (`topic_id`,`is_historical`),
  KEY `idx_posts_forum_historical` (`forum_id`,`is_historical`)
) ENGINE=InnoDB AUTO_INCREMENT=15326272 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_privmsgs`
--

DROP TABLE IF EXISTS `phpbb_privmsgs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_privmsgs` (
  `msg_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `root_level` int(10) unsigned DEFAULT 0,
  `author_id` bigint(20) unsigned DEFAULT 0,
  `icon_id` int(10) unsigned DEFAULT 0,
  `author_ip` varchar(40) DEFAULT '',
  `message_time` int(11) unsigned DEFAULT 0,
  `enable_bbcode` tinyint(1) unsigned DEFAULT 1,
  `enable_smilies` tinyint(1) unsigned DEFAULT 1,
  `enable_magic_url` tinyint(1) unsigned DEFAULT 1,
  `enable_sig` tinyint(1) unsigned DEFAULT 1,
  `message_subject` text NOT NULL,
  `message_text` mediumtext NOT NULL,
  `message_edit_reason` text NOT NULL,
  `message_edit_user` bigint(20) unsigned DEFAULT 0,
  `message_attachment` tinyint(1) unsigned DEFAULT 0,
  `bbcode_bitfield` varchar(255) DEFAULT '',
  `bbcode_uid` varchar(8) DEFAULT '',
  `message_edit_time` int(11) unsigned DEFAULT 0,
  `message_edit_count` smallint(4) unsigned DEFAULT 0,
  `to_address` text NOT NULL,
  `bcc_address` text NOT NULL,
  `message_reported` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`msg_id`),
  KEY `author_ip` (`author_ip`),
  KEY `message_time` (`message_time`),
  KEY `author_id` (`author_id`),
  KEY `root_level` (`root_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_privmsgs_folder`
--

DROP TABLE IF EXISTS `phpbb_privmsgs_folder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_privmsgs_folder` (
  `folder_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `folder_name` varchar(255) DEFAULT '',
  `pm_count` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`folder_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_privmsgs_rules`
--

DROP TABLE IF EXISTS `phpbb_privmsgs_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_privmsgs_rules` (
  `rule_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `rule_check` int(10) unsigned DEFAULT 0,
  `rule_connection` int(10) unsigned DEFAULT 0,
  `rule_string` varchar(255) DEFAULT '',
  `rule_user_id` bigint(20) unsigned DEFAULT 0,
  `rule_group_id` int(10) unsigned DEFAULT 0,
  `rule_action` int(10) unsigned DEFAULT 0,
  `rule_folder_id` int(11) DEFAULT 0,
  PRIMARY KEY (`rule_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_privmsgs_to`
--

DROP TABLE IF EXISTS `phpbb_privmsgs_to`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_privmsgs_to` (
  `msg_id` bigint(20) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `author_id` bigint(20) unsigned DEFAULT 0,
  `pm_deleted` tinyint(1) unsigned DEFAULT 0,
  `pm_new` tinyint(1) unsigned DEFAULT 1,
  `pm_unread` tinyint(1) unsigned DEFAULT 1,
  `pm_replied` tinyint(1) unsigned DEFAULT 0,
  `pm_marked` tinyint(1) unsigned DEFAULT 0,
  `pm_forwarded` tinyint(1) unsigned DEFAULT 0,
  `folder_id` int(11) DEFAULT 0,
  KEY `msg_id` (`msg_id`),
  KEY `author_id` (`author_id`),
  KEY `usr_flder_id` (`user_id`,`folder_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_profile_fields`
--

DROP TABLE IF EXISTS `phpbb_profile_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_profile_fields` (
  `field_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `field_name` varchar(255) DEFAULT '',
  `field_type` varchar(100) DEFAULT '',
  `field_ident` varchar(20) DEFAULT '',
  `field_length` varchar(20) DEFAULT '',
  `field_minlen` varchar(255) DEFAULT '',
  `field_maxlen` varchar(255) DEFAULT '',
  `field_novalue` varchar(255) DEFAULT '',
  `field_default_value` varchar(255) DEFAULT '',
  `field_validation` varchar(128) DEFAULT '',
  `field_required` tinyint(1) unsigned DEFAULT 0,
  `field_show_on_reg` tinyint(1) unsigned DEFAULT 0,
  `field_hide` tinyint(1) unsigned DEFAULT 0,
  `field_no_view` tinyint(1) unsigned DEFAULT 0,
  `field_active` tinyint(1) unsigned DEFAULT 0,
  `field_order` int(10) unsigned DEFAULT 0,
  `field_show_profile` tinyint(1) unsigned DEFAULT 0,
  `field_show_on_vt` tinyint(1) unsigned DEFAULT 0,
  `field_show_novalue` tinyint(1) unsigned DEFAULT 0,
  `field_show_on_pm` tinyint(1) unsigned DEFAULT 0,
  `field_show_on_ml` tinyint(1) unsigned DEFAULT 0,
  `field_is_contact` tinyint(1) unsigned DEFAULT 0,
  `field_contact_desc` varchar(255) DEFAULT '',
  `field_contact_url` varchar(255) DEFAULT '',
  PRIMARY KEY (`field_id`),
  KEY `fld_type` (`field_type`),
  KEY `fld_ordr` (`field_order`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_profile_fields_data`
--

DROP TABLE IF EXISTS `phpbb_profile_fields_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_profile_fields_data` (
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `pf_phpbb_interests` mediumtext NOT NULL,
  `pf_phpbb_occupation` mediumtext NOT NULL,
  `pf_phpbb_location` varchar(255) DEFAULT '',
  `pf_phpbb_facebook` varchar(255) DEFAULT '',
  `pf_phpbb_icq` varchar(255) DEFAULT '',
  `pf_phpbb_skype` varchar(255) DEFAULT '',
  `pf_phpbb_twitter` varchar(255) DEFAULT '',
  `pf_phpbb_youtube` varchar(255) DEFAULT '',
  `pf_phpbb_website` varchar(255) DEFAULT '',
  `pf_phpbb_yahoo` varchar(255) DEFAULT '',
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_profile_fields_lang`
--

DROP TABLE IF EXISTS `phpbb_profile_fields_lang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_profile_fields_lang` (
  `field_id` int(10) unsigned NOT NULL DEFAULT 0,
  `lang_id` int(10) unsigned NOT NULL DEFAULT 0,
  `option_id` int(10) unsigned NOT NULL DEFAULT 0,
  `field_type` varchar(100) DEFAULT '',
  `lang_value` varchar(255) DEFAULT '',
  PRIMARY KEY (`field_id`,`lang_id`,`option_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_profile_lang`
--

DROP TABLE IF EXISTS `phpbb_profile_lang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_profile_lang` (
  `field_id` int(10) unsigned NOT NULL DEFAULT 0,
  `lang_id` int(10) unsigned NOT NULL DEFAULT 0,
  `lang_name` varchar(255) DEFAULT '',
  `lang_explain` text NOT NULL,
  `lang_default_value` varchar(255) DEFAULT '',
  PRIMARY KEY (`field_id`,`lang_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_ranks`
--

DROP TABLE IF EXISTS `phpbb_ranks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_ranks` (
  `rank_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rank_title` varchar(255) DEFAULT '',
  `rank_min` int(10) unsigned DEFAULT 0,
  `rank_special` tinyint(1) unsigned DEFAULT 0,
  `rank_image` varchar(255) DEFAULT '',
  PRIMARY KEY (`rank_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_reports`
--

DROP TABLE IF EXISTS `phpbb_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_reports` (
  `report_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reason_id` smallint(4) unsigned DEFAULT 0,
  `post_id` bigint(20) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `user_notify` tinyint(1) unsigned DEFAULT 0,
  `report_closed` tinyint(1) unsigned DEFAULT 0,
  `report_time` int(11) unsigned DEFAULT 0,
  `report_text` mediumtext NOT NULL,
  `pm_id` bigint(20) unsigned DEFAULT 0,
  `reported_post_enable_bbcode` tinyint(1) unsigned DEFAULT 1,
  `reported_post_enable_smilies` tinyint(1) unsigned DEFAULT 1,
  `reported_post_enable_magic_url` tinyint(1) unsigned DEFAULT 1,
  `reported_post_text` mediumtext NOT NULL,
  `reported_post_uid` varchar(8) DEFAULT '',
  `reported_post_bitfield` varchar(255) DEFAULT '',
  PRIMARY KEY (`report_id`),
  KEY `post_id` (`post_id`),
  KEY `pm_id` (`pm_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_reports_reasons`
--

DROP TABLE IF EXISTS `phpbb_reports_reasons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_reports_reasons` (
  `reason_id` smallint(4) unsigned NOT NULL AUTO_INCREMENT,
  `reason_title` varchar(255) DEFAULT '',
  `reason_description` mediumtext NOT NULL,
  `reason_order` smallint(4) unsigned DEFAULT 0,
  PRIMARY KEY (`reason_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_search_results`
--

DROP TABLE IF EXISTS `phpbb_search_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_search_results` (
  `search_key` varchar(32) NOT NULL DEFAULT '',
  `search_time` int(11) unsigned DEFAULT 0,
  `search_keywords` mediumtext NOT NULL,
  `search_authors` mediumtext NOT NULL,
  PRIMARY KEY (`search_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_search_wordlist`
--

DROP TABLE IF EXISTS `phpbb_search_wordlist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_search_wordlist` (
  `word_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `word_text` varchar(255) DEFAULT '',
  `word_common` tinyint(1) unsigned DEFAULT 0,
  `word_count` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`word_id`),
  UNIQUE KEY `wrd_txt` (`word_text`),
  KEY `wrd_cnt` (`word_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_search_wordmatch`
--

DROP TABLE IF EXISTS `phpbb_search_wordmatch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_search_wordmatch` (
  `post_id` bigint(20) unsigned DEFAULT 0,
  `word_id` bigint(20) unsigned DEFAULT 0,
  `title_match` tinyint(1) unsigned DEFAULT 0,
  UNIQUE KEY `un_mtch` (`word_id`,`post_id`,`title_match`),
  KEY `word_id` (`word_id`),
  KEY `post_id` (`post_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_sessions`
--

DROP TABLE IF EXISTS `phpbb_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_sessions` (
  `session_id` char(32) NOT NULL DEFAULT '',
  `session_user_id` bigint(20) unsigned DEFAULT 0,
  `session_last_visit` int(11) unsigned DEFAULT 0,
  `session_start` int(11) unsigned DEFAULT 0,
  `session_time` int(11) unsigned DEFAULT 0,
  `session_ip` varchar(40) DEFAULT '',
  `session_browser` varchar(150) DEFAULT '',
  `session_forwarded_for` varchar(255) DEFAULT '',
  `session_page` varchar(255) DEFAULT '',
  `session_viewonline` tinyint(1) unsigned DEFAULT 1,
  `session_autologin` tinyint(1) unsigned DEFAULT 0,
  `session_admin` tinyint(1) unsigned DEFAULT 0,
  `session_forum_id` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`session_id`),
  KEY `session_time` (`session_time`),
  KEY `session_user_id` (`session_user_id`),
  KEY `session_fid` (`session_forum_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_sessions_keys`
--

DROP TABLE IF EXISTS `phpbb_sessions_keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_sessions_keys` (
  `key_id` char(32) NOT NULL DEFAULT '',
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `last_ip` varchar(40) DEFAULT '',
  `last_login` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`key_id`,`user_id`),
  KEY `last_login` (`last_login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_sitelist`
--

DROP TABLE IF EXISTS `phpbb_sitelist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_sitelist` (
  `site_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `site_ip` varchar(40) DEFAULT '',
  `site_hostname` varchar(255) DEFAULT '',
  `ip_exclude` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`site_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_smilies`
--

DROP TABLE IF EXISTS `phpbb_smilies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_smilies` (
  `smiley_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) DEFAULT '',
  `emotion` varchar(255) DEFAULT '',
  `smiley_url` varchar(50) DEFAULT '',
  `smiley_width` smallint(4) unsigned DEFAULT 0,
  `smiley_height` smallint(4) unsigned DEFAULT 0,
  `smiley_order` int(10) unsigned DEFAULT 0,
  `display_on_posting` tinyint(1) unsigned DEFAULT 1,
  PRIMARY KEY (`smiley_id`),
  KEY `display_on_post` (`display_on_posting`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_styles`
--

DROP TABLE IF EXISTS `phpbb_styles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_styles` (
  `style_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `style_name` varchar(255) DEFAULT '',
  `style_copyright` varchar(255) DEFAULT '',
  `style_active` tinyint(1) unsigned DEFAULT 1,
  `style_path` varchar(100) DEFAULT '',
  `bbcode_bitfield` varchar(255) DEFAULT 'kNg=',
  `style_parent_id` int(10) unsigned DEFAULT 0,
  `style_parent_tree` text NOT NULL,
  PRIMARY KEY (`style_id`),
  UNIQUE KEY `style_name` (`style_name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_teampage`
--

DROP TABLE IF EXISTS `phpbb_teampage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_teampage` (
  `teampage_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_id` int(10) unsigned DEFAULT 0,
  `teampage_name` varchar(255) DEFAULT '',
  `teampage_position` int(10) unsigned DEFAULT 0,
  `teampage_parent` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`teampage_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_topics`
--

DROP TABLE IF EXISTS `phpbb_topics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_topics` (
  `topic_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `forum_id` int(10) unsigned DEFAULT 0,
  `icon_id` int(10) unsigned DEFAULT 0,
  `topic_attachment` tinyint(1) unsigned DEFAULT 0,
  `topic_reported` tinyint(1) unsigned DEFAULT 0,
  `topic_title` text NOT NULL,
  `topic_poster` bigint(20) unsigned DEFAULT 0,
  `topic_time` int(11) unsigned DEFAULT 0,
  `topic_time_limit` int(11) unsigned DEFAULT 0,
  `topic_views` bigint(20) unsigned DEFAULT 0,
  `topic_status` tinyint(3) DEFAULT 0,
  `topic_type` tinyint(3) DEFAULT 0,
  `topic_first_post_id` bigint(20) unsigned DEFAULT 0,
  `topic_first_poster_name` varchar(255) DEFAULT '',
  `topic_first_poster_colour` varchar(6) DEFAULT '',
  `topic_last_post_id` bigint(20) unsigned DEFAULT 0,
  `topic_last_poster_id` bigint(20) unsigned DEFAULT 0,
  `topic_last_poster_name` varchar(255) DEFAULT '',
  `topic_last_poster_colour` varchar(6) DEFAULT '',
  `topic_last_post_subject` text NOT NULL,
  `topic_last_post_time` int(11) unsigned DEFAULT 0,
  `topic_last_view_time` int(11) unsigned DEFAULT 0,
  `topic_moved_id` bigint(20) unsigned DEFAULT 0,
  `topic_bumped` tinyint(1) unsigned DEFAULT 0,
  `topic_bumper` int(10) unsigned DEFAULT 0,
  `poll_title` text NOT NULL,
  `poll_start` int(11) unsigned DEFAULT 0,
  `poll_length` int(11) unsigned DEFAULT 0,
  `poll_max_options` tinyint(4) DEFAULT 1,
  `poll_last_vote` int(11) unsigned DEFAULT 0,
  `poll_vote_change` tinyint(1) unsigned DEFAULT 0,
  `topic_visibility` tinyint(3) DEFAULT 0,
  `topic_delete_time` int(11) unsigned DEFAULT 0,
  `topic_delete_reason` text NOT NULL,
  `topic_delete_user` bigint(20) unsigned DEFAULT 0,
  `topic_posts_approved` int(10) unsigned DEFAULT 0,
  `topic_posts_unapproved` int(10) unsigned DEFAULT 0,
  `topic_posts_softdeleted` int(10) unsigned DEFAULT 0,
  `is_historical` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`topic_id`),
  KEY `forum_id` (`forum_id`),
  KEY `forum_id_type` (`forum_id`,`topic_type`),
  KEY `last_post_time` (`topic_last_post_time`),
  KEY `fid_time_moved` (`forum_id`,`topic_last_post_time`,`topic_moved_id`),
  KEY `topic_visibility` (`topic_visibility`),
  KEY `forum_vis_last` (`forum_id`,`topic_visibility`,`topic_last_post_id`),
  KEY `latest_topics` (`forum_id`,`topic_last_post_time`,`topic_last_post_id`,`topic_moved_id`),
  KEY `is_historical` (`is_historical`),
  KEY `idx_topics_historical` (`is_historical`)
) ENGINE=InnoDB AUTO_INCREMENT=1298023 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_topics_posted`
--

DROP TABLE IF EXISTS `phpbb_topics_posted`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_topics_posted` (
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `topic_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `topic_posted` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`user_id`,`topic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_topics_track`
--

DROP TABLE IF EXISTS `phpbb_topics_track`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_topics_track` (
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `topic_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `forum_id` int(10) unsigned DEFAULT 0,
  `mark_time` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`user_id`,`topic_id`),
  KEY `forum_id` (`forum_id`),
  KEY `topic_id` (`topic_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_topics_watch`
--

DROP TABLE IF EXISTS `phpbb_topics_watch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_topics_watch` (
  `topic_id` bigint(20) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `notify_status` tinyint(1) unsigned DEFAULT 0,
  KEY `topic_id` (`topic_id`),
  KEY `user_id` (`user_id`),
  KEY `notify_stat` (`notify_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_user_group`
--

DROP TABLE IF EXISTS `phpbb_user_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_user_group` (
  `group_id` int(10) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `group_leader` tinyint(1) unsigned DEFAULT 0,
  `user_pending` tinyint(1) unsigned DEFAULT 1,
  KEY `group_id` (`group_id`),
  KEY `user_id` (`user_id`),
  KEY `group_leader` (`group_leader`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_user_notifications`
--

DROP TABLE IF EXISTS `phpbb_user_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_user_notifications` (
  `item_type` varchar(165) DEFAULT '',
  `item_id` bigint(20) unsigned DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `method` varchar(165) DEFAULT '',
  `notify` tinyint(1) unsigned DEFAULT 1,
  UNIQUE KEY `itm_usr_mthd` (`item_type`,`item_id`,`user_id`,`method`),
  KEY `user_id` (`user_id`),
  KEY `uid_itm_id` (`user_id`,`item_id`),
  KEY `usr_itm_tpe` (`user_id`,`item_type`,`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_users`
--

DROP TABLE IF EXISTS `phpbb_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_users` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_type` tinyint(2) DEFAULT 0,
  `group_id` int(10) unsigned DEFAULT 3,
  `user_permissions` mediumtext NOT NULL,
  `user_perm_from` int(10) unsigned DEFAULT 0,
  `user_ip` varchar(40) DEFAULT '',
  `user_regdate` int(11) unsigned DEFAULT 0,
  `username` varchar(255) DEFAULT '',
  `username_clean` varchar(255) DEFAULT '',
  `user_password` varchar(255) DEFAULT '',
  `user_passchg` int(11) unsigned DEFAULT 0,
  `user_email` varchar(100) DEFAULT '',
  `user_birthday` varchar(10) DEFAULT '',
  `user_lastvisit` int(11) unsigned DEFAULT 0,
  `user_last_active` int(11) unsigned DEFAULT 0,
  `user_lastmark` int(11) unsigned DEFAULT 0,
  `user_lastpost_time` int(11) unsigned DEFAULT 0,
  `user_lastpage` varchar(200) DEFAULT '',
  `user_last_confirm_key` varchar(10) DEFAULT '',
  `user_last_search` int(11) unsigned DEFAULT 0,
  `user_warnings` tinyint(4) DEFAULT 0,
  `user_last_warning` int(11) unsigned DEFAULT 0,
  `user_login_attempts` tinyint(4) DEFAULT 0,
  `user_inactive_reason` tinyint(2) DEFAULT 0,
  `user_inactive_time` int(11) unsigned DEFAULT 0,
  `user_posts` int(10) unsigned DEFAULT 0,
  `user_lang` varchar(30) DEFAULT '',
  `user_timezone` varchar(100) DEFAULT '',
  `user_dateformat` varchar(64) DEFAULT 'd M Y H:i',
  `user_style` int(10) unsigned DEFAULT 0,
  `user_rank` int(10) unsigned DEFAULT 0,
  `user_colour` varchar(6) DEFAULT '',
  `user_new_privmsg` int(4) DEFAULT 0,
  `user_unread_privmsg` int(4) DEFAULT 0,
  `user_last_privmsg` int(11) unsigned DEFAULT 0,
  `user_message_rules` tinyint(1) unsigned DEFAULT 0,
  `user_full_folder` int(11) DEFAULT -3,
  `user_emailtime` int(11) unsigned DEFAULT 0,
  `user_topic_show_days` smallint(4) unsigned DEFAULT 0,
  `user_topic_sortby_type` varchar(1) DEFAULT 't',
  `user_topic_sortby_dir` varchar(1) DEFAULT 'd',
  `user_post_show_days` smallint(4) unsigned DEFAULT 0,
  `user_post_sortby_type` varchar(1) DEFAULT 't',
  `user_post_sortby_dir` varchar(1) DEFAULT 'a',
  `user_notify` tinyint(1) unsigned DEFAULT 0,
  `user_notify_pm` tinyint(1) unsigned DEFAULT 1,
  `user_notify_type` tinyint(4) DEFAULT 0,
  `user_allow_pm` tinyint(1) unsigned DEFAULT 1,
  `user_allow_viewonline` tinyint(1) unsigned DEFAULT 1,
  `user_allow_viewemail` tinyint(1) unsigned DEFAULT 1,
  `user_allow_massemail` tinyint(1) unsigned DEFAULT 1,
  `user_options` int(10) unsigned DEFAULT 230271,
  `user_avatar` varchar(255) DEFAULT '',
  `user_avatar_type` varchar(255) DEFAULT '',
  `user_avatar_width` smallint(4) unsigned DEFAULT 0,
  `user_avatar_height` smallint(4) unsigned DEFAULT 0,
  `user_sig` mediumtext NOT NULL,
  `user_sig_bbcode_uid` varchar(8) DEFAULT '',
  `user_sig_bbcode_bitfield` varchar(255) DEFAULT '',
  `user_jabber` varchar(255) DEFAULT '',
  `user_actkey` varchar(32) DEFAULT '',
  `user_actkey_expiration` int(11) unsigned DEFAULT 0,
  `reset_token` varchar(64) DEFAULT '',
  `reset_token_expiration` int(11) unsigned DEFAULT 0,
  `user_newpasswd` varchar(255) DEFAULT '',
  `user_form_salt` varchar(32) DEFAULT '',
  `user_new` tinyint(1) unsigned DEFAULT 1,
  `user_reminded` tinyint(4) DEFAULT 0,
  `user_reminded_time` int(11) unsigned DEFAULT 0,
  `is_historical` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username_clean` (`username_clean`),
  KEY `user_birthday` (`user_birthday`),
  KEY `user_type` (`user_type`),
  KEY `user_email` (`user_email`),
  KEY `is_historical` (`is_historical`)
) ENGINE=InnoDB AUTO_INCREMENT=429086 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_warnings`
--

DROP TABLE IF EXISTS `phpbb_warnings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_warnings` (
  `warning_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT 0,
  `post_id` bigint(20) unsigned DEFAULT 0,
  `log_id` bigint(20) unsigned DEFAULT 0,
  `warning_time` int(11) unsigned DEFAULT 0,
  PRIMARY KEY (`warning_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_words`
--

DROP TABLE IF EXISTS `phpbb_words`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_words` (
  `word_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `word` varchar(255) DEFAULT '',
  `replacement` varchar(255) DEFAULT '',
  PRIMARY KEY (`word_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `phpbb_zebra`
--

DROP TABLE IF EXISTS `phpbb_zebra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `phpbb_zebra` (
  `user_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `zebra_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `friend` tinyint(1) unsigned DEFAULT 0,
  `foe` tinyint(1) unsigned DEFAULT 0,
  PRIMARY KEY (`user_id`,`zebra_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `platform_update_history`
--

DROP TABLE IF EXISTS `platform_update_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `platform_update_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appid` int(11) NOT NULL,
  `date` date NOT NULL,
  `title` text DEFAULT NULL,
  `content` longtext NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_appid` (`appid`),
  KEY `idx_date` (`date`)
) ENGINE=InnoDB AUTO_INCREMENT=1844 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `player_history`
--

DROP TABLE IF EXISTS `player_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_history` (
  `ts` timestamp NOT NULL,
  `players` int(10) unsigned NOT NULL,
  `game_servers` int(10) unsigned NOT NULL,
  PRIMARY KEY (`ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `player_sessions`
--

DROP TABLE IF EXISTS `player_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `player_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `session_start` datetime NOT NULL,
  `session_end` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`session_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `plugin_migrations`
--

DROP TABLE IF EXISTS `plugin_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plugin_migrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plugin_name` varchar(100) NOT NULL,
  `version` varchar(50) NOT NULL,
  `executed_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `plugin_version` (`plugin_name`,`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `plugin_settings`
--

DROP TABLE IF EXISTS `plugin_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plugin_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plugin_name` varchar(100) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` varchar(20) DEFAULT 'string',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `plugin_setting` (`plugin_name`,`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `thread_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `message` mediumtext DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `edited` datetime DEFAULT NULL,
  `ip_addr` varchar(45) DEFAULT NULL,
  `hidden` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `thread_id` (`thread_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`thread_id`) REFERENCES `threads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `posts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_posts_insert AFTER INSERT ON posts
FOR EACH ROW
BEGIN
    UPDATE users SET post_count = post_count + 1 WHERE id = NEW.user_id;
    UPDATE boards b JOIN threads t ON t.board_id = b.id SET b.post_count = b.post_count + 1 WHERE t.id = NEW.thread_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_posts_delete AFTER DELETE ON posts
FOR EACH ROW
BEGIN
    UPDATE users SET post_count = post_count - 1 WHERE id = OLD.user_id;
    UPDATE boards b JOIN threads t ON t.board_id = b.id SET b.post_count = b.post_count - 1 WHERE t.id = OLD.thread_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `private_messages`
--

DROP TABLE IF EXISTS `private_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `private_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_user` int(11) NOT NULL,
  `to_user` int(11) NOT NULL,
  `subject` varchar(120) DEFAULT NULL,
  `message` mediumtext DEFAULT NULL,
  `sent_at` datetime NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `deleted_by_sender` tinyint(1) NOT NULL DEFAULT 0,
  `deleted_by_receiver` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pm_to_user` (`to_user`),
  KEY `idx_pm_from_user` (`from_user`),
  CONSTRAINT `private_messages_ibfk_1` FOREIGN KEY (`from_user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `private_messages_ibfk_2` FOREIGN KEY (`to_user`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `product_content_overlays`
--

DROP TABLE IF EXISTS `product_content_overlays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_content_overlays` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appid` int(11) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `content` text DEFAULT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_appid` (`appid`),
  KEY `idx_active` (`active`),
  KEY `idx_dates` (`start_date`,`end_date`),
  CONSTRAINT `fk_product_content_overlays_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `product_discounts`
--

DROP TABLE IF EXISTS `product_discounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_discounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appid` int(11) DEFAULT NULL,
  `package_id` int(11) DEFAULT NULL,
  `discount_type` enum('percentage','fixed_amount') NOT NULL DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_label` varchar(255) NOT NULL DEFAULT 'Discount',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_appid` (`appid`),
  KEY `idx_package_id` (`package_id`),
  KEY `idx_active` (`active`),
  KEY `idx_dates` (`start_date`,`end_date`),
  CONSTRAINT `fk_product_discounts_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE,
  CONSTRAINT `fk_product_discounts_package` FOREIGN KEY (`package_id`) REFERENCES `subscriptions` (`subid`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `publishers`
--

DROP TABLE IF EXISTS `publishers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publishers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `random_content`
--

DROP TABLE IF EXISTS `random_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `random_content` (
  `uniqueid` int(11) NOT NULL AUTO_INCREMENT,
  `tag_name` varchar(64) NOT NULL,
  `content` text NOT NULL,
  `group_id` int(11) NOT NULL,
  PRIMARY KEY (`uniqueid`),
  KEY `group_id` (`group_id`),
  CONSTRAINT `random_content_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `random_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `random_groups`
--

DROP TABLE IF EXISTS `random_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `random_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `redirects`
--

DROP TABLE IF EXISTS `redirects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `redirects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `target` text DEFAULT NULL,
  `hits` int(11) DEFAULT 0,
  `created` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `scheduled_content`
--

DROP TABLE IF EXISTS `scheduled_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scheduled_content` (
  `content_id` int(11) NOT NULL AUTO_INCREMENT,
  `theme_name` varchar(64) DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `tag_name` varchar(25) NOT NULL,
  `content` text NOT NULL,
  `schedule_type` enum('every_n_days','day_of_month','fixed_range') NOT NULL,
  `every_n_days` int(11) DEFAULT NULL,
  `day_of_month` tinyint(4) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `fixed_start_datetime` datetime DEFAULT NULL,
  `fixed_end_datetime` datetime DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `screenshots`
--

DROP TABLE IF EXISTS `screenshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `screenshots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_app_order` (`app_id`,`sort_order`),
  CONSTRAINT `screenshots_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `server_stats`
--

DROP TABLE IF EXISTS `server_stats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `server_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `server_id` int(11) DEFAULT NULL,
  `available_bandwidth` int(11) DEFAULT NULL,
  `unique_connections` int(11) DEFAULT NULL,
  `last_checked` datetime DEFAULT NULL,
  `status` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=108 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `key` varchar(64) NOT NULL,
  `value` text DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_entry_themes`
--

DROP TABLE IF EXISTS `sidebar_entry_themes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_entry_themes` (
  `entry_id` int(11) NOT NULL,
  `theme` varchar(50) NOT NULL,
  PRIMARY KEY (`entry_id`,`theme`),
  KEY `idx_theme` (`theme`),
  KEY `idx_entry_id` (`entry_id`),
  CONSTRAINT `sidebar_entry_themes_ibfk_1` FOREIGN KEY (`entry_id`) REFERENCES `sidebar_section_entries` (`entry_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_section_entries`
--

DROP TABLE IF EXISTS `sidebar_section_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_section_entries` (
  `entry_id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_variant_id` int(11) NOT NULL,
  `entry_order` int(11) NOT NULL DEFAULT 0,
  `theme_list` varchar(255) DEFAULT NULL,
  `entry_content` text NOT NULL,
  PRIMARY KEY (`entry_id`),
  KEY `idx_sidebar_entry_variant` (`parent_variant_id`),
  KEY `idx_sidebar_entry_order` (`entry_order`),
  CONSTRAINT `sidebar_section_entries_ibfk_1` FOREIGN KEY (`parent_variant_id`) REFERENCES `sidebar_section_variants` (`variant_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_section_entry_fields`
--

DROP TABLE IF EXISTS `sidebar_section_entry_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_section_entry_fields` (
  `entry_id` int(11) NOT NULL,
  `field_key` varchar(100) NOT NULL,
  `field_value` text NOT NULL,
  PRIMARY KEY (`entry_id`,`field_key`),
  CONSTRAINT `sidebar_section_entry_fields_ibfk_1` FOREIGN KEY (`entry_id`) REFERENCES `sidebar_section_entries` (`entry_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_section_type_fields`
--

DROP TABLE IF EXISTS `sidebar_section_type_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_section_type_fields` (
  `field_id` int(11) NOT NULL AUTO_INCREMENT,
  `type_name` varchar(100) NOT NULL,
  `field_key` varchar(100) NOT NULL,
  `field_label` varchar(255) NOT NULL,
  `field_type` varchar(50) NOT NULL,
  `field_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`field_id`),
  KEY `type_name` (`type_name`),
  CONSTRAINT `sidebar_section_type_fields_ibfk_1` FOREIGN KEY (`type_name`) REFERENCES `sidebar_section_types` (`type_name`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3173 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_section_types`
--

DROP TABLE IF EXISTS `sidebar_section_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_section_types` (
  `type_name` varchar(100) NOT NULL,
  `title` varchar(255) NOT NULL,
  `theme_list` varchar(255) DEFAULT NULL,
  `entry_template` text NOT NULL,
  PRIMARY KEY (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_section_variants`
--

DROP TABLE IF EXISTS `sidebar_section_variants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_section_variants` (
  `variant_id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `theme_list` varchar(255) NOT NULL,
  `html_content` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_collapsible` tinyint(1) NOT NULL DEFAULT 0,
  `collapsible_id` varchar(255) DEFAULT NULL,
  `icon_path` varchar(255) DEFAULT NULL,
  `has_icicles` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`variant_id`),
  KEY `idx_sidebar_variant_section` (`section_id`),
  KEY `idx_sidebar_variant_sort` (`sort_order`),
  CONSTRAINT `sidebar_section_variants_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `sidebar_sections` (`section_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_sections`
--

DROP TABLE IF EXISTS `sidebar_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_sections` (
  `section_id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `sidebar_name` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`section_id`),
  KEY `idx_sidebar_sections_name` (`sidebar_name`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sidebar_variant_themes`
--

DROP TABLE IF EXISTS `sidebar_variant_themes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sidebar_variant_themes` (
  `variant_id` int(11) NOT NULL,
  `theme` varchar(50) NOT NULL,
  PRIMARY KEY (`variant_id`,`theme`),
  KEY `idx_theme` (`theme`),
  KEY `idx_variant_id` (`variant_id`),
  CONSTRAINT `sidebar_variant_themes_ibfk_1` FOREIGN KEY (`variant_id`) REFERENCES `sidebar_section_variants` (`variant_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `single_large_capsule`
--

DROP TABLE IF EXISTS `single_large_capsule`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `single_large_capsule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `theme` varchar(50) NOT NULL,
  `appid` int(11) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `url` varchar(255) NOT NULL DEFAULT '',
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_theme` (`theme`),
  KEY `idx_theme_order` (`theme`,`order`),
  KEY `appid` (`appid`),
  CONSTRAINT `single_large_capsule_ibfk_1` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `steam_marketing`
--

DROP TABLE IF EXISTS `steam_marketing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `steam_marketing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `title` varchar(500) NOT NULL,
  `content` longtext NOT NULL,
  `date_published` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `filename` (`filename`),
  KEY `idx_filename` (`filename`),
  KEY `idx_date_published` (`date_published`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_apps`
--

DROP TABLE IF EXISTS `store_apps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_apps` (
  `appid` int(11) NOT NULL,
  `parent_appid` int(11) DEFAULT NULL,
  `name` text DEFAULT NULL,
  `developer` text DEFAULT NULL,
  `availability` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `metacritic` text DEFAULT NULL,
  `metacritic_url` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sysreq` text DEFAULT NULL,
  `sysreq_min` text DEFAULT NULL,
  `sysreq_rec` text DEFAULT NULL,
  `trailer_url` text DEFAULT NULL,
  `hide_trailer` tinyint(4) DEFAULT 0,
  `main_image` text DEFAULT NULL,
  `images` text DEFAULT NULL,
  `show_metascore` tinyint(4) DEFAULT 0,
  `is_preload` tinyint(4) DEFAULT 0,
  `preload_start` date DEFAULT NULL,
  `preload_end` date DEFAULT NULL,
  `release_state` enum('released','prerelease','coming_soon') NOT NULL DEFAULT 'released',
  `release_date` datetime DEFAULT NULL,
  `preorder_available` tinyint(1) NOT NULL DEFAULT 0,
  `preload_available` tinyint(1) NOT NULL DEFAULT 0,
  `preorder_bonus_text` text DEFAULT NULL,
  PRIMARY KEY (`appid`),
  KEY `idx_storefront_products_appid` (`appid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_capsules`
--

DROP TABLE IF EXISTS `store_capsules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_capsules` (
  `position` varchar(20) NOT NULL,
  `image` text DEFAULT NULL,
  `appid` int(11) DEFAULT NULL,
  PRIMARY KEY (`position`),
  KEY `fk_store_capsules_app` (`appid`),
  CONSTRAINT `fk_store_capsules_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_categories`
--

DROP TABLE IF EXISTS `store_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_categories` (
  `id` int(11) NOT NULL,
  `name` text DEFAULT NULL,
  `ord` int(11) DEFAULT NULL,
  `visible` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_developers`
--

DROP TABLE IF EXISTS `store_developers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_developers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `logo_image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_pages`
--

DROP TABLE IF EXISTS `store_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_pages` (
  `slug` varchar(20) NOT NULL,
  `title` text DEFAULT NULL,
  `title_image` text DEFAULT NULL,
  PRIMARY KEY (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_screenshots`
--

DROP TABLE IF EXISTS `store_screenshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_screenshots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `appid` int(11) DEFAULT NULL,
  `filename` text DEFAULT NULL,
  `hidden` tinyint(4) DEFAULT 0,
  `ord` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_store_screenshots_app` (`appid`),
  CONSTRAINT `fk_store_screenshots_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_sidebar_links`
--

DROP TABLE IF EXISTS `store_sidebar_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `store_sidebar_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `label` text DEFAULT NULL,
  `url` text DEFAULT NULL,
  `type` varchar(10) DEFAULT 'link',
  `ord` int(11) DEFAULT NULL,
  `visible` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `storefront_capsule_items`
--

DROP TABLE IF EXISTS `storefront_capsule_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `storefront_capsule_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `theme` varchar(20) DEFAULT NULL,
  `type` varchar(10) DEFAULT NULL,
  `appid` int(11) DEFAULT NULL,
  `image_path` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `title` text DEFAULT NULL,
  `content` text DEFAULT NULL,
  `ord` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_storefront_capsule_items_app` (`appid`),
  CONSTRAINT `fk_storefront_capsule_items_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `storefront_capsules_all`
--

DROP TABLE IF EXISTS `storefront_capsules_all`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `storefront_capsules_all` (
  `position` varchar(20) NOT NULL,
  `size` varchar(10) DEFAULT NULL,
  `image_path` text DEFAULT NULL,
  `appid` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `hidden` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`position`),
  KEY `fk_storefront_capsules_all_app` (`appid`),
  CONSTRAINT `fk_storefront_capsules_all_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `storefront_capsules_per_theme`
--

DROP TABLE IF EXISTS `storefront_capsules_per_theme`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `storefront_capsules_per_theme` (
  `theme` varchar(20) NOT NULL,
  `ord` int(11) NOT NULL,
  `size` varchar(10) DEFAULT NULL,
  `image_path` text DEFAULT NULL,
  `appid` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `hidden` tinyint(4) DEFAULT 0,
  `title` text DEFAULT NULL,
  `content` text DEFAULT NULL,
  PRIMARY KEY (`theme`,`ord`),
  KEY `fk_storefront_capsules_per_theme_app` (`appid`),
  CONSTRAINT `fk_storefront_capsules_per_theme_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `storefront_tab_games`
--

DROP TABLE IF EXISTS `storefront_tab_games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `storefront_tab_games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tab_id` int(11) DEFAULT NULL,
  `appid` int(11) DEFAULT NULL,
  `image_path` text DEFAULT NULL,
  `ord` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_storefront_tab_games_tab` (`tab_id`),
  KEY `fk_storefront_tab_games_app` (`appid`),
  CONSTRAINT `fk_storefront_tab_games_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE,
  CONSTRAINT `fk_storefront_tab_games_tab` FOREIGN KEY (`tab_id`) REFERENCES `storefront_tabs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `storefront_tabs`
--

DROP TABLE IF EXISTS `storefront_tabs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `storefront_tabs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `theme` varchar(20) DEFAULT NULL,
  `title` text DEFAULT NULL,
  `ord` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `subscription_apps`
--

DROP TABLE IF EXISTS `subscription_apps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscription_apps` (
  `subid` int(11) NOT NULL,
  `appid` int(11) NOT NULL,
  PRIMARY KEY (`subid`,`appid`),
  KEY `fk_subscription_apps_app` (`appid`),
  CONSTRAINT `fk_subscription_apps_app` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE,
  CONSTRAINT `fk_subscription_apps_sub` FOREIGN KEY (`subid`) REFERENCES `subscriptions` (`subid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscriptions` (
  `subid` int(11) NOT NULL,
  `name` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`subid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `support_page_faqs`
--

DROP TABLE IF EXISTS `support_page_faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support_page_faqs` (
  `support_id` int(11) NOT NULL,
  `faqid1` bigint(20) DEFAULT NULL,
  `faqid2` bigint(20) DEFAULT NULL,
  `ord` int(11) NOT NULL,
  PRIMARY KEY (`support_id`,`ord`),
  CONSTRAINT `support_page_faqs_ibfk_1` FOREIGN KEY (`support_id`) REFERENCES `support_pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `support_page_years`
--

DROP TABLE IF EXISTS `support_page_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support_page_years` (
  `page_id` int(11) NOT NULL,
  `year_theme` varchar(20) NOT NULL,
  PRIMARY KEY (`page_id`,`year_theme`),
  KEY `idx_year_theme` (`year_theme`),
  KEY `idx_page_id` (`page_id`),
  CONSTRAINT `support_page_years_ibfk_1` FOREIGN KEY (`page_id`) REFERENCES `support_pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `support_pages`
--

DROP TABLE IF EXISTS `support_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `version` varchar(50) DEFAULT NULL,
  `years` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `version` (`version`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `support_requests`
--

DROP TABLE IF EXISTS `support_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page` varchar(64) NOT NULL,
  `language` varchar(8) NOT NULL,
  `f1` text DEFAULT NULL,
  `f2` text DEFAULT NULL,
  `f3` text DEFAULT NULL,
  `f4` text DEFAULT NULL,
  `f5` text DEFAULT NULL,
  `f6` text DEFAULT NULL,
  `f7` text DEFAULT NULL,
  `f8` text DEFAULT NULL,
  `f9` text DEFAULT NULL,
  `f10` text DEFAULT NULL,
  `created` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `survey_categories`
--

DROP TABLE IF EXISTS `survey_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `survey_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `ord` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `survey_entries`
--

DROP TABLE IF EXISTS `survey_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `survey_entries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `label` varchar(255) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `count` int(11) DEFAULT NULL,
  `ord` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `survey_entries_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `survey_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `survey_info`
--

DROP TABLE IF EXISTS `survey_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `survey_info` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `unique_samples` int(11) DEFAULT NULL,
  `start_date` datetime DEFAULT NULL,
  `last_updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `system_requirements`
--

DROP TABLE IF EXISTS `system_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_requirements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_id` int(11) NOT NULL,
  `requirement_type` enum('minimum','recommended') NOT NULL,
  `os` varchar(255) DEFAULT NULL,
  `processor` varchar(255) DEFAULT NULL,
  `memory` varchar(100) DEFAULT NULL,
  `graphics` varchar(255) DEFAULT NULL,
  `directx` varchar(100) DEFAULT NULL,
  `hard_drive` varchar(100) DEFAULT NULL,
  `sound` varchar(255) DEFAULT NULL,
  `network` varchar(255) DEFAULT NULL,
  `other_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_req_type` (`app_id`,`requirement_type`),
  CONSTRAINT `system_requirements_ibfk_1` FOREIGN KEY (`app_id`) REFERENCES `games` (`app_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tabbed_capsule_games`
--

DROP TABLE IF EXISTS `tabbed_capsule_games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tabbed_capsule_games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tab_id` int(11) NOT NULL,
  `appid` int(11) NOT NULL,
  `game_order` int(11) NOT NULL DEFAULT 0,
  `image_path` varchar(255) DEFAULT NULL,
  `custom_name` varchar(255) DEFAULT NULL,
  `custom_price` decimal(10,2) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `appid` (`appid`),
  KEY `idx_tab_order` (`tab_id`,`game_order`),
  CONSTRAINT `tabbed_capsule_games_ibfk_1` FOREIGN KEY (`tab_id`) REFERENCES `tabbed_capsules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tabbed_capsule_games_ibfk_2` FOREIGN KEY (`appid`) REFERENCES `store_apps` (`appid`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tabbed_capsules`
--

DROP TABLE IF EXISTS `tabbed_capsules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tabbed_capsules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tab_name` varchar(255) NOT NULL,
  `tab_order` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order` (`tab_order`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `theme_footers`
--

DROP TABLE IF EXISTS `theme_footers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `theme_footers` (
  `theme` varchar(50) NOT NULL,
  `html` mediumtext DEFAULT NULL,
  PRIMARY KEY (`theme`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `theme_headers`
--

DROP TABLE IF EXISTS `theme_headers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `theme_headers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `theme` varchar(50) DEFAULT NULL,
  `page` varchar(50) DEFAULT '',
  `ord` int(11) DEFAULT 0,
  `logo` text DEFAULT NULL,
  `text` text DEFAULT NULL,
  `img` text DEFAULT NULL,
  `hover` text DEFAULT NULL,
  `depressed` text DEFAULT NULL,
  `url` text DEFAULT NULL,
  `visible` tinyint(1) DEFAULT 1,
  `bold` tinyint(1) DEFAULT 0,
  `spacer` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `theme` (`theme`),
  KEY `page` (`page`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `theme_settings`
--

DROP TABLE IF EXISTS `theme_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `theme_settings` (
  `theme` varchar(50) NOT NULL,
  `name` varchar(50) NOT NULL,
  `value` text DEFAULT NULL,
  PRIMARY KEY (`theme`,`name`),
  KEY `idx_theme_settings_theme` (`theme`),
  KEY `idx_theme_settings_name` (`name`),
  KEY `idx_theme_settings_theme_name` (`theme`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `themes`
--

DROP TABLE IF EXISTS `themes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `themes` (
  `name` varchar(255) NOT NULL,
  `css_path` text DEFAULT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `threads`
--

DROP TABLE IF EXISTS `threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `threads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `board_id` int(11) NOT NULL,
  `subject` varchar(120) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `last_post` datetime DEFAULT NULL,
  `locked` tinyint(1) DEFAULT 0,
  `sticky` tinyint(1) DEFAULT 0,
  `hidden` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `board_id` (`board_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `threads_ibfk_1` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
  CONSTRAINT `threads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_threads_insert AFTER INSERT ON threads
FOR EACH ROW
BEGIN
    UPDATE boards SET thread_count = thread_count + 1 WHERE id = NEW.board_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_threads_delete AFTER DELETE ON threads
FOR EACH ROW
BEGIN
    UPDATE boards SET thread_count = thread_count - 1 WHERE id = OLD.board_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `tournament_audit_log`
--

DROP TABLE IF EXISTS `tournament_audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournament_audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tournament_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(64) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tournament_id` (`tournament_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `tournament_audit_log_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tournament_audit_log_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tournament_content_blocks`
--

DROP TABLE IF EXISTS `tournament_content_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournament_content_blocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `page_slug` varchar(64) NOT NULL,
  `theme` varchar(64) NOT NULL,
  `block_key` varchar(64) NOT NULL,
  `block_label` varchar(255) NOT NULL,
  `content` mediumtext NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tournament_content_block` (`page_slug`,`theme`,`block_key`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tournament_game_selection`
--

DROP TABLE IF EXISTS `tournament_game_selection`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournament_game_selection` (
  `tournament_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  PRIMARY KEY (`tournament_id`,`game_id`),
  KEY `game_id` (`game_id`),
  CONSTRAINT `tournament_game_selection_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tournament_game_selection_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `tournament_games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tournament_games`
--

DROP TABLE IF EXISTS `tournament_games`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournament_games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(32) NOT NULL,
  `label` varchar(150) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tournament_game_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tournament_registration_options`
--

DROP TABLE IF EXISTS `tournament_registration_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournament_registration_options` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(32) NOT NULL,
  `label` varchar(120) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tournament_registration_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tournament_registration_selection`
--

DROP TABLE IF EXISTS `tournament_registration_selection`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournament_registration_selection` (
  `tournament_id` int(11) NOT NULL,
  `option_id` int(11) NOT NULL,
  PRIMARY KEY (`tournament_id`,`option_id`),
  KEY `option_id` (`option_id`),
  CONSTRAINT `tournament_registration_selection_ibfk_1` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tournament_registration_selection_ibfk_2` FOREIGN KEY (`option_id`) REFERENCES `tournament_registration_options` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tournaments`
--

DROP TABLE IF EXISTS `tournaments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tournaments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `submission_reference` char(36) NOT NULL,
  `title` varchar(255) NOT NULL,
  `organizer_name` varchar(255) DEFAULT NULL,
  `organizer_first_name` varchar(100) DEFAULT NULL,
  `organizer_last_name` varchar(100) DEFAULT NULL,
  `organizer_company` varchar(255) DEFAULT NULL,
  `organizer_type` varchar(100) DEFAULT NULL,
  `organizer_is_cafe` tinyint(1) NOT NULL DEFAULT 0,
  `organizer_email` varchar(255) NOT NULL,
  `organizer_phone` varchar(50) DEFAULT NULL,
  `organizer_fax` varchar(50) DEFAULT NULL,
  `organizer_address1` varchar(255) DEFAULT NULL,
  `organizer_address2` varchar(255) DEFAULT NULL,
  `organizer_city` varchar(120) DEFAULT NULL,
  `organizer_state` varchar(120) DEFAULT NULL,
  `organizer_postal_code` varchar(32) DEFAULT NULL,
  `organizer_country` varchar(120) DEFAULT NULL,
  `venue_name` varchar(255) DEFAULT NULL,
  `venue_address1` varchar(255) DEFAULT NULL,
  `venue_address2` varchar(255) DEFAULT NULL,
  `venue_city` varchar(120) DEFAULT NULL,
  `venue_state` varchar(120) DEFAULT NULL,
  `venue_postal_code` varchar(32) DEFAULT NULL,
  `venue_country` varchar(120) DEFAULT NULL,
  `is_online_only` tinyint(1) NOT NULL DEFAULT 0,
  `event_website` varchar(255) DEFAULT NULL,
  `event_email` varchar(255) DEFAULT NULL,
  `lan_or_online` enum('lan','online','both') DEFAULT NULL,
  `expected_participants` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `timezone` varchar(64) DEFAULT NULL,
  `requested_calendar_listing` tinyint(1) NOT NULL DEFAULT 0,
  `show_on_calendar` tinyint(1) NOT NULL DEFAULT 0,
  `show_on_sidebar` tinyint(1) NOT NULL DEFAULT 0,
  `show_on_landing` tinyint(1) NOT NULL DEFAULT 0,
  `temporary_accounts_requested` tinyint(1) NOT NULL DEFAULT 0,
  `temporary_accounts_quantity` int(11) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `game_list_summary` text DEFAULT NULL,
  `registration_notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `moderator_notes` mediumtext DEFAULT NULL,
  `status_reason` text DEFAULT NULL,
  `status_changed_at` datetime DEFAULT NULL,
  `status_changed_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `confirmation_sent_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tournaments_reference` (`submission_reference`),
  KEY `idx_tournaments_status` (`status`),
  KEY `idx_tournaments_start_date` (`start_date`),
  KEY `idx_tournaments_calendar` (`show_on_calendar`,`start_date`),
  KEY `idx_tournaments_sidebar` (`show_on_sidebar`,`start_date`),
  KEY `fk_tournaments_status_admin` (`status_changed_by`),
  CONSTRAINT `fk_tournaments_status_admin` FOREIGN KEY (`status_changed_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trailer_languages`
--

DROP TABLE IF EXISTS `trailer_languages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trailer_languages` (
  `trailer_app_id` int(11) NOT NULL,
  `language_id` int(11) NOT NULL,
  PRIMARY KEY (`trailer_app_id`,`language_id`),
  KEY `language_id` (`language_id`),
  CONSTRAINT `trailer_languages_ibfk_1` FOREIGN KEY (`trailer_app_id`) REFERENCES `trailers` (`trailer_app_id`) ON DELETE CASCADE,
  CONSTRAINT `trailer_languages_ibfk_2` FOREIGN KEY (`language_id`) REFERENCES `languages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `trailers`
--

DROP TABLE IF EXISTS `trailers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trailers` (
  `trailer_app_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `producer` varchar(255) DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `resolution` varchar(50) DEFAULT NULL,
  `length` varchar(20) DEFAULT NULL,
  `header_image_filename` varchar(255) DEFAULT NULL,
  `video_asset_path` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`trailer_app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `troubleshooter_pages`
--

DROP TABLE IF EXISTS `troubleshooter_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `troubleshooter_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lang` varchar(8) NOT NULL,
  `slug` varchar(64) NOT NULL,
  `title` text DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `created` datetime DEFAULT current_timestamp(),
  `updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `lang` (`lang`,`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(20) NOT NULL,
  `passhash` char(60) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `registered` datetime NOT NULL,
  `last_login` datetime DEFAULT NULL,
  `signature` text DEFAULT NULL,
  `is_mod` tinyint(1) NOT NULL DEFAULT 0,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `banned` tinyint(1) NOT NULL DEFAULT 0,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `post_count` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping events for database 'steamcms'
--

--
-- Dumping routines for database 'steamcms'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `migrate_sidebar_entry_themes` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `migrate_sidebar_entry_themes`()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE entry_id_var INT;
    DECLARE theme_list_var TEXT;
    DECLARE theme_item VARCHAR(50);
    DECLARE entries_cursor CURSOR FOR
        SELECT entry_id, theme_list FROM sidebar_section_entries
        WHERE theme_list IS NOT NULL AND theme_list != '';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    OPEN entries_cursor;
    read_loop: LOOP
        FETCH entries_cursor INTO entry_id_var, theme_list_var;
        IF done THEN
            LEAVE read_loop;
        END IF;
        SET @theme_list = CONCAT(theme_list_var, ',');
        WHILE LOCATE(',', @theme_list) > 0 DO
            SET theme_item = TRIM(SUBSTRING_INDEX(@theme_list, ',', 1));
            SET @theme_list = SUBSTRING(@theme_list, LOCATE(',', @theme_list) + 1);
            IF theme_item != '' THEN
                INSERT IGNORE INTO sidebar_entry_themes (entry_id, theme)
                VALUES (entry_id_var, theme_item);
            END IF;
        END WHILE;
    END LOOP;
    CLOSE entries_cursor;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `migrate_sidebar_variant_themes` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `migrate_sidebar_variant_themes`()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE variant_id_var INT;
    DECLARE theme_list_var TEXT;
    DECLARE theme_item VARCHAR(50);
    DECLARE themes_cursor CURSOR FOR
        SELECT variant_id, theme_list FROM sidebar_section_variants
        WHERE theme_list IS NOT NULL AND theme_list != '';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    OPEN themes_cursor;
    read_loop: LOOP
        FETCH themes_cursor INTO variant_id_var, theme_list_var;
        IF done THEN
            LEAVE read_loop;
        END IF;
        SET @theme_list = CONCAT(theme_list_var, ',');
        WHILE LOCATE(',', @theme_list) > 0 DO
            SET theme_item = TRIM(SUBSTRING_INDEX(@theme_list, ',', 1));
            SET @theme_list = SUBSTRING(@theme_list, LOCATE(',', @theme_list) + 1);
            IF theme_item != '' THEN
                INSERT IGNORE INTO sidebar_variant_themes (variant_id, theme)
                VALUES (variant_id_var, theme_item);
            END IF;
        END WHILE;
    END LOOP;
    CLOSE themes_cursor;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `migrate_support_page_years` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `migrate_support_page_years`()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE page_id_var INT;
    DECLARE years_var TEXT;
    DECLARE year_item VARCHAR(20);
    DECLARE years_cursor CURSOR FOR
        SELECT id, years FROM support_pages WHERE years IS NOT NULL AND years != '';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    OPEN years_cursor;
    read_loop: LOOP
        FETCH years_cursor INTO page_id_var, years_var;
        IF done THEN
            LEAVE read_loop;
        END IF;
        SET @years_list = CONCAT(years_var, ',');
        WHILE LOCATE(',', @years_list) > 0 DO
            SET year_item = TRIM(SUBSTRING_INDEX(@years_list, ',', 1));
            SET @years_list = SUBSTRING(@years_list, LOCATE(',', @years_list) + 1);
            IF year_item != '' THEN
                INSERT IGNORE INTO support_page_years (page_id, year_theme)
                VALUES (page_id_var, year_item);
            END IF;
        END WHILE;
    END LOOP;
    CLOSE years_cursor;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `rebuild_denormalized_counts` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `rebuild_denormalized_counts`()
BEGIN
    UPDATE download_files df
    SET mirror_count = (
        SELECT COUNT(*)
        FROM download_file_mirrors dfm
        WHERE dfm.file_id = df.id
    );
    UPDATE admin_users au
    SET unread_notifications = (
        SELECT COUNT(*)
        FROM notifications n
        WHERE n.admin_id = au.id AND n.is_read = 0
    );
    SELECT 'Denormalized counts rebuilt successfully' as result;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-08-22 15:59:47
