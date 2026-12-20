-- Yuneesha Dhungana site: database tables and starting content (schema version 5)
-- Generated on 2026-12-20 by running htdocs/app/lib/Schema.php and Seed.php on MariaDB 10.11.
-- Schema 3 (16 Dec 2026) adds note emails and yd_note_replies; schema 4 (20 Dec 2026) adds
-- hearts: yd_counters (the numbers visitors see) and yd_likes (one per visitor); schema 5
-- (20 Dec 2026) adds Collaborations: yd_brands (companies), yd_products (their products,
-- removed with their company) and yd_collab_images (their logos, covers and photos).
--
-- What it does: creates the 16 tables the site uses (all prefixed yd_), adds the 7 original
-- photos and the 3 social links, and records schema_version = 5 so the site knows the tables
-- are ready and does not create them again. Importing it again drops and recreates these
-- tables (a fresh start: photos, notes, likes and collaborations added since are lost).
-- It holds no passwords and no admin account: create the account at /super-admin with the
-- ADMIN_EMAIL address after the site is connected.
--
-- Already imported an earlier version of this file? Do NOT import this one (it starts fresh).
-- The site adds the new tables by itself on its next visit, or import upgrade-v5.sql, which
-- only adds what is missing and keeps everything you already have.
--
-- Import: InfinityFree client area -> account if0_38007276 -> MySQL Databases -> phpMyAdmin
-- (next to the database) -> Import -> choose this file -> Import/Go.
-- The database must belong to the same hosting account as the site.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `yd_admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `pass_hash` varchar(255) NOT NULL,
  `totp_secret` text DEFAULT NULL,
  `totp_enabled` smallint(6) NOT NULL DEFAULT 0,
  `session_epoch` int(11) NOT NULL DEFAULT 1,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `last_login_at` int(11) NOT NULL DEFAULT 0,
  `last_login_ip` varchar(80) NOT NULL DEFAULT '',
  `email` varchar(190) NOT NULL DEFAULT '',
  `email_verified_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_admins` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_admins` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_api_keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_api_keys` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `provider` varchar(40) NOT NULL,
  `label` varchar(80) NOT NULL DEFAULT '',
  `base_url` varchar(255) NOT NULL DEFAULT '',
  `model` varchar(120) NOT NULL DEFAULT '',
  `secret` text NOT NULL,
  `hint` varchar(16) NOT NULL DEFAULT '',
  `created_at` int(11) NOT NULL DEFAULT 0,
  `last_used_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_api_keys` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_api_keys` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL DEFAULT 0,
  `action` varchar(60) NOT NULL,
  `detail` varchar(500) NOT NULL DEFAULT '',
  `ip_hash` char(64) NOT NULL DEFAULT '',
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `yd_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_audit` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_brands` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL,
  `tagline` varchar(190) NOT NULL DEFAULT '',
  `about` text DEFAULT NULL,
  `website` varchar(600) NOT NULL DEFAULT '',
  `link` varchar(600) NOT NULL DEFAULT '',
  `label` varchar(20) NOT NULL DEFAULT 'collab',
  `code` varchar(60) NOT NULL DEFAULT '',
  `code_note` varchar(120) NOT NULL DEFAULT '',
  `colors` varchar(255) NOT NULL DEFAULT '',
  `promoted` smallint(6) NOT NULL DEFAULT 0,
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `starts_at` int(11) NOT NULL DEFAULT 0,
  `ends_at` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `clicks` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_brands_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_brands` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_brands` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_collab_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_collab_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `uid` varchar(24) NOT NULL,
  `owner` varchar(10) NOT NULL DEFAULT '',
  `owner_id` int(11) NOT NULL DEFAULT 0,
  `role` varchar(10) NOT NULL DEFAULT 'image',
  `data` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_collab_images_uid` (`uid`),
  KEY `yd_collab_images_owner` (`owner`,`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_collab_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_collab_images` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_counters` (
  `k` varchar(60) NOT NULL,
  `n` int(11) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_counters` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_counters` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_likes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `k` varchar(60) NOT NULL,
  `visitor` char(64) NOT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_likes_kv` (`k`,`visitor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_likes` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_likes` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip_hash` char(64) NOT NULL,
  `username` varchar(60) NOT NULL DEFAULT '',
  `success` smallint(6) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `yd_login_attempts_ip` (`ip_hash`,`created_at`),
  KEY `yd_login_attempts_user` (`username`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_login_attempts` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_note_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_note_replies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `note_id` int(11) NOT NULL DEFAULT 0,
  `admin_id` int(11) NOT NULL DEFAULT 0,
  `to_email` varchar(190) NOT NULL DEFAULT '',
  `subject` varchar(190) NOT NULL DEFAULT '',
  `body` text NOT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `yd_note_replies_note` (`note_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_note_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_note_replies` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_notes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL DEFAULT '',
  `contact` varchar(190) NOT NULL DEFAULT '',
  `message` text NOT NULL,
  `ip_hash` char(64) NOT NULL DEFAULT '',
  `is_read` smallint(6) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `email` varchar(190) NOT NULL DEFAULT '',
  `replied_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_notes` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_photos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `uid` varchar(24) NOT NULL,
  `title` varchar(190) NOT NULL DEFAULT '',
  `caption` varchar(600) NOT NULL DEFAULT '',
  `alt` varchar(600) NOT NULL DEFAULT '',
  `meta` varchar(190) NOT NULL DEFAULT '',
  `tags` varchar(600) NOT NULL DEFAULT '[]',
  `width` int(11) NOT NULL DEFAULT 0,
  `height` int(11) NOT NULL DEFAULT 0,
  `focal_x` smallint(6) NOT NULL DEFAULT 50,
  `focal_y` smallint(6) NOT NULL DEFAULT 50,
  `lqip` text DEFAULT NULL,
  `color` varchar(9) NOT NULL DEFAULT '#eadfd6',
  `variants` text DEFAULT NULL,
  `master` varchar(255) NOT NULL DEFAULT '',
  `source` varchar(12) NOT NULL DEFAULT 'upload',
  `watermarked` smallint(6) NOT NULL DEFAULT 0,
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `featured` smallint(6) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_photos_uid` (`uid`),
  KEY `yd_photos_order` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_photos` DISABLE KEYS */;
INSERT INTO `yd_photos` VALUES
(1,'marigold','In Marigold Season','','Yuneesha Dhungana in an ivory saree with pink florals, smiling softly beside a black gate hung with marigold garlands.','Portrait · Festive','[\"portraits\",\"memories\",\"favorites\"]',960,1280,50,30,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAASAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8Ama52Nta+kBzjj/8AVQbry3QrctMcklGIwRgn09hXN6RA892RG6IyLu3P06jj9a1LvTorS8imjYnfvz2A47Vm4IuOupP9rH/PCP8AOiqmaKzsjaxF4b2/apVYA5AIPcYrYvRmCQ5GUBPr2P8ASiit31Mo7GPvooorE1P/2Q==','#7c6a60','{\"jpg\":{\"480\":\"media\\/seed\\/marigold-480.jpg\",\"960\":\"media\\/seed\\/marigold-960.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/marigold-480.webp\",\"960\":\"media\\/seed\\/marigold-960.webp\"}}','storage/originals/seed/marigold.jpg','seed',0,1,1,1,1797780655,1797780655),
(2,'monochrome','Monochrome, in Bloom','','Black-and-white portrait of Yuneesha holding bouquets of lilies and gerberas, glancing to the side with a smile.','Portrait · Celebration','[\"portraits\",\"memories\",\"favorites\"]',746,1280,100,45,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAAOAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8AsWyQf2QLiTd5bOvGMk5xxST6TZtskj/eJIu8H2pxuYE0+G3LKFkYZyMFSDjj8utRXE8khBsUwi/LtJAPA680AV9CWO90hfPcF0kYMzHnB5/maDrsulbljSOT5iu9hywHAOR1+tFFAH//2Q==','#888888','{\"jpg\":{\"480\":\"media\\/seed\\/monochrome-480.jpg\",\"746\":\"media\\/seed\\/monochrome-746.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/monochrome-480.webp\",\"746\":\"media\\/seed\\/monochrome-746.webp\"}}','storage/originals/seed/monochrome.jpg','seed',0,1,1,2,1797780655,1797780655),
(3,'lake','Where the Lake Meets the Sky','','Yuneesha seen from behind in a floral dress, looking out over a blue lake and green hills beneath a wide, cloud-swept sky.','Moment · Outdoors','[\"moments\",\"favorites\"]',960,1280,50,55,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAASAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A1LArDlXkLK3BJU5wfxqC705HZRbfcUlSWI5qCLWZpY9yzxIeoVhjP49KqpqtxOMyShTk8cdPWuj2iTumcXsXKPK0X/7If/nl/wCPD/GioP7Uuxx56/kKKPbvuP6rHs/wMq70y8VFFth1xkEkAkfTtTobJ5otzJtdSdrBsY9jRRXlOo0elYpF7pCV8rpx90UUUVtcVj//2Q==','#698889','{\"jpg\":{\"480\":\"media\\/seed\\/lake-480.jpg\",\"960\":\"media\\/seed\\/lake-960.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/lake-480.webp\",\"960\":\"media\\/seed\\/lake-960.webp\"}}','storage/originals/seed/lake.jpg','seed',0,1,1,3,1797780655,1797780655),
(4,'blush','A Study in Blush','','Yuneesha in a blush-pink embroidered saree, standing at a bridge railing with green hills and a cloudy sky behind her.','Portrait','[\"portraits\",\"favorites\"]',904,1280,50,35,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAARAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A6GbUYFyDMqn6iqj6hbH/AJb5/wCBVjQKLq+JnChWx93K4x26EZ/H1pbm0ht5Qixs4bc3JGc5/wDr0nWt0DkbVzT/ALSs/wDnr/49RWX5Kf8APqfyH+FFR9Z8ibF86dGsyTWu0EEZRxkfh6fyqrqEMUyRmQEBXxgdenb8qKKk6be4yt9ii/v3FFFFOxgf/9k=','#9d958c','{\"jpg\":{\"480\":\"media\\/seed\\/blush-480.jpg\",\"904\":\"media\\/seed\\/blush-904.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/blush-480.webp\",\"904\":\"media\\/seed\\/blush-904.webp\"}}','storage/originals/seed/blush.jpg','seed',0,1,1,4,1797780655,1797780655),
(5,'candles','Candles & Wishes','','Yuneesha in a black dress resting her chin on her hands beside a candle-lit cake and a bouquet of flowers.','Memory · Celebration','[\"memories\",\"moments\"]',960,1280,50,55,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAASAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8AzY5JfLkMe/Zj59ucY96khaewuonn+4y7mC9Vz2NP0Vy2lfcDea5DZOMAA81emhjnjCSyHnqfb0/lSc9TRUrq5P8A8JPbf885P0orGaysmYssuFJyBg8frRTsRyGjpcj2EXlQRgxE5GB3+tRXMbXG4hxGS2SD6UUVnF36GusdUzPNowJCt8vbmiiitOYXMz//2Q==','#7f696a','{\"jpg\":{\"480\":\"media\\/seed\\/candles-480.jpg\",\"960\":\"media\\/seed\\/candles-960.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/candles-480.webp\",\"960\":\"media\\/seed\\/candles-960.webp\"}}','storage/originals/seed/candles.jpg','seed',0,1,0,5,1797780655,1797780655),
(6,'bamboo','Among the Bamboo','','Yuneesha in an ivory kurta with a pink mirror-work yoke and a red tika, standing in front of bamboo leaves.','Portrait · Festive','[\"portraits\",\"memories\"]',960,1280,45,30,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAASAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8AW7YmQKp2gcYFUmVV68vk45/zzWn9m+2MVSRRtwdxXIPOMGqeoWYtvKEzlNwJIYccH/8AVXLGOlx8ulyAyqDg5yPaiqwltgMNI+4dcKOtFPlA6GynitbmOKJTI7uBJzwvv+HGam8UTQyG3RmQ4Ukgjn/PFFFaL4bDa0OSaAbjgrjt8pooopEn/9k=','#84875e','{\"jpg\":{\"480\":\"media\\/seed\\/bamboo-480.jpg\",\"960\":\"media\\/seed\\/bamboo-960.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/bamboo-480.webp\",\"960\":\"media\\/seed\\/bamboo-960.webp\"}}','storage/originals/seed/bamboo.jpg','seed',0,1,0,6,1797780655,1797780655),
(7,'sunlit','Sunlit, Unhurried','','Yuneesha in a floral dress, smiling with her head tilted, in front of a stone-walled cottage.','Moment','[\"moments\",\"portraits\"]',960,1280,50,32,'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNDUK/9sAQwASDA0QDQsSEA4QFBMSFRssHRsYGBs2JykgLEA5REM/OT49R1BmV0dLYU09Pll5WmFpbXJzckVVfYZ8b4VmcHJu/9sAQwETFBQbFxs0HR00bkk+SW5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5ubm5u/8AAEQgAGAASAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8AW3gtY4o7m4wzv0w5XIB5GOv41f3acEV2tE2A5VpDuH61W1C3k/tCzj2r5fmyDHPKlR6fjSa/ATYtHb7Vbryfx7/jUKD6Meli2bmEHH9mR/8Aftf8aKxftV2eftEfP+fSinyvuTzxItQ1GSTVUuYXKMgIVeo7/wAxWpcXJvDEDjaUDfd6NzmiinEiMm2yi1mpY/WiiitCz//Z','#86897e','{\"jpg\":{\"480\":\"media\\/seed\\/sunlit-480.jpg\",\"960\":\"media\\/seed\\/sunlit-960.jpg\"},\"webp\":{\"480\":\"media\\/seed\\/sunlit-480.webp\",\"960\":\"media\\/seed\\/sunlit-960.webp\"}}','storage/originals/seed/sunlit.jpg','seed',0,1,0,7,1797780655,1797780655);
/*!40000 ALTER TABLE `yd_photos` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int(10) unsigned NOT NULL,
  `slug` varchar(80) NOT NULL,
  `name` varchar(160) NOT NULL,
  `summary` varchar(300) NOT NULL DEFAULT '',
  `details` text DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `currency` varchar(8) NOT NULL DEFAULT 'NPR',
  `link` varchar(600) NOT NULL DEFAULT '',
  `code` varchar(60) NOT NULL DEFAULT '',
  `code_note` varchar(120) NOT NULL DEFAULT '',
  `fields` text DEFAULT NULL,
  `colors` varchar(255) NOT NULL DEFAULT '',
  `promoted` smallint(6) NOT NULL DEFAULT 0,
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `clicks` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_products_brand_slug` (`brand_id`,`slug`),
  CONSTRAINT `yd_products_brand_fk` FOREIGN KEY (`brand_id`) REFERENCES `yd_brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_products` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_rate_limits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_rate_limits` (
  `bucket` varchar(160) NOT NULL,
  `hits` int(11) NOT NULL DEFAULT 0,
  `window_start` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`bucket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_rate_limits` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_rate_limits` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_settings` (
  `k` varchar(100) NOT NULL,
  `v` mediumtext NOT NULL,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_settings` DISABLE KEYS */;
INSERT INTO `yd_settings` VALUES
('schema_version','5',1797780655),
('seeded_at','1797780655',1797780655);
/*!40000 ALTER TABLE `yd_settings` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_socials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_socials` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `platform` varchar(40) NOT NULL DEFAULT 'link',
  `label` varchar(80) NOT NULL DEFAULT '',
  `handle` varchar(120) NOT NULL DEFAULT '',
  `url` varchar(600) NOT NULL DEFAULT '',
  `line` varchar(190) NOT NULL DEFAULT '',
  `featured` smallint(6) NOT NULL DEFAULT 0,
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_socials` DISABLE KEYS */;
INSERT INTO `yd_socials` VALUES
(1,'facebook','Facebook','yunisha.dhungana.7','https://www.facebook.com/yunisha.dhungana.7','Say hello, and stay in touch',0,1,1,1797780655,1797780655),
(2,'instagram','Instagram','@___yunisha.d','https://www.instagram.com/___yunisha.d','Moments, as they happen',1,1,2,1797780655,1797780655),
(3,'tiktok','TikTok','@__yunisha.d','https://www.tiktok.com/@__yunisha.d','Little stories, in motion',0,1,3,1797780655,1797780655);
/*!40000 ALTER TABLE `yd_socials` ENABLE KEYS */;
DROP TABLE IF EXISTS `yd_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `yd_tokens` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL DEFAULT 0,
  `purpose` varchar(20) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `data` varchar(190) NOT NULL DEFAULT '',
  `expires_at` int(11) NOT NULL DEFAULT 0,
  `used_at` int(11) NOT NULL DEFAULT 0,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_tokens_hash` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `yd_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `yd_tokens` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

