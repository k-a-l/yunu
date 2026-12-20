-- Yuneesha Dhungana site: upgrade an existing database to schema version 5 (Collaborations).
-- Safe to import into the database the site already uses: it only ADDS what is missing and
-- never deletes or changes your photos, notes, likes, settings or account.
--
-- You do not have to import it: the site adds these tables by itself the first time the new
-- version runs. Import it only if you prefer to set the database up by hand.
--
-- What it adds (each only if it is not there yet):
--   yd_counters, yd_likes          hearts (schema 4)
--   yd_brands                      companies you collaborate with (schema 5)
--   yd_products                    their products; removed together with their company
--   yd_collab_images               the companies' logos and covers and the products' photos
-- and then records schema_version = 5 when the database was at version 3 or 4.
--
-- Import: InfinityFree client area -> MySQL Databases -> phpMyAdmin (next to the database)
-- -> Import -> choose this file -> Import/Go.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `yd_counters` (
  `k` varchar(60) NOT NULL,
  `n` int(11) NOT NULL DEFAULT 0,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yd_likes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `k` varchar(60) NOT NULL,
  `visitor` char(64) NOT NULL,
  `created_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `yd_likes_kv` (`k`,`visitor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `yd_brands` (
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

CREATE TABLE IF NOT EXISTS `yd_collab_images` (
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

CREATE TABLE IF NOT EXISTS `yd_products` (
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

UPDATE `yd_settings` SET `v` = '5', `updated_at` = UNIX_TIMESTAMP()
 WHERE `k` = 'schema_version' AND CAST(`v` AS UNSIGNED) IN (3, 4);
