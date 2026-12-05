-- Latafa live import
-- Schema is complete. Dummy operational rows are removed.
-- Kept: pages, page sections, settings, redirects, categories,
--       collections, fabrics, tags, size charts, staff roles, migrations,
--       and the super admin account (admin@latafa.com).
-- Removed: products, orders, coupons, customers, inbox, stock logs,
--          activity logs, sessions, cache, and demo staff accounts.
-- Import into an empty database:
--   mysql -u USER -p DATABASE_NAME < latafa-live.sql
-- Change the admin password immediately after import.

-- MySQL dump 10.13  Distrib 8.4.9, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: latafa
-- ------------------------------------------------------
-- Server version	8.4.9

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `event` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `properties` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_created_at_index` (`created_at`),
  KEY `activity_logs_user_id_created_at_index` (`user_id`,`created_at`),
  KEY `activity_logs_module_created_at_index` (`module`,`created_at`),
  KEY `activity_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `addresses`
--

DROP TABLE IF EXISTS `addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `addresses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Home',
  `recipient_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_dhaka_metro` tinyint(1) NOT NULL DEFAULT '0',
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `addresses_user_id_foreign` (`user_id`),
  CONSTRAINT `addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `addresses`
--

LOCK TABLES `addresses` WRITE;
/*!40000 ALTER TABLE `addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `addresses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_bn` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `banner_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `show_in_nav` tinyint(1) NOT NULL DEFAULT '1',
  `show_on_home` tinyint(1) NOT NULL DEFAULT '1',
  `collection_settings` json DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_title_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `meta_description_bn` text COLLATE utf8mb4_unicode_ci,
  `og_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `robots_index` tinyint(1) NOT NULL DEFAULT '1',
  `robots_follow` tinyint(1) NOT NULL DEFAULT '1',
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (2,'Chiffon Luxe',NULL,'chiffon-luxe','Fluid chiffon silhouettes with restrained embroidery and soft movement for evening and festive wear.',NULL,'/images/lookbook/chiffon-luxe.webp','/images/lookbook/chiffon-luxe.webp',2,1,1,1,'{\"filters\": [\"price\", \"fabric\", \"stitching\", \"size\", \"tag\"], \"promo_url\": \"/contact\", \"promo_text\": \"Complimentary fabric video on request\", \"empty_state\": \"This edit is being refreshed. Browse bestsellers meanwhile.\", \"default_sort\": \"newest\"}','Chiffon Luxe | Latafa',NULL,'Shop Chiffon Luxe at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.',NULL,'/images/lookbook/chiffon-luxe.webp','2026-11-27 00:57:56','2026-11-27 00:57:57',1,1,NULL);
INSERT INTO `categories` VALUES (3,'Ready-to-Wear',NULL,'ready-to-wear','Pret silhouettes tailored for immediate wear—clean lines, considered proportions, quiet luxury.',NULL,'/images/lookbook/ready-to-wear.webp','/images/lookbook/ready-to-wear.webp',3,1,1,1,'{\"filters\": [\"price\", \"fabric\", \"stitching\", \"size\", \"tag\"], \"promo_url\": \"/contact\", \"promo_text\": \"Complimentary fabric video on request\", \"empty_state\": \"This edit is being refreshed. Browse bestsellers meanwhile.\", \"default_sort\": \"newest\"}','Ready-to-Wear | Latafa',NULL,'Shop Ready-to-Wear at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.',NULL,'/images/lookbook/ready-to-wear.webp','2026-11-27 00:57:56','2026-11-27 00:57:57',1,1,NULL);
INSERT INTO `categories` VALUES (4,'Festive Edit',NULL,'festive-edit','Celebratory pieces with antique gold accents, refined embellishment, and heirloom-ready fabrics.',NULL,'/images/lookbook/festive-edit.webp','/images/lookbook/festive-edit.webp',4,1,1,1,'{\"filters\": [\"price\", \"fabric\", \"stitching\", \"size\", \"tag\"], \"promo_url\": \"/contact\", \"promo_text\": \"Complimentary fabric video on request\", \"empty_state\": \"This edit is being refreshed. Browse bestsellers meanwhile.\", \"default_sort\": \"newest\"}','Festive Edit | Latafa',NULL,'Shop Festive Edit at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.',NULL,'/images/lookbook/festive-edit.webp','2026-11-27 00:57:56','2026-11-27 00:57:57',1,1,NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `collection_product`
--

DROP TABLE IF EXISTS `collection_product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `collection_product` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `collection_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `collection_product_collection_id_product_id_unique` (`collection_id`,`product_id`),
  KEY `collection_product_product_id_foreign` (`product_id`),
  CONSTRAINT `collection_product_collection_id_foreign` FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `collection_product_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `collection_product`
--

LOCK TABLES `collection_product` WRITE;
/*!40000 ALTER TABLE `collection_product` DISABLE KEYS */;
/*!40000 ALTER TABLE `collection_product` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `collections`
--

DROP TABLE IF EXISTS `collections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `collections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_bn` text COLLATE utf8mb4_unicode_ci,
  `hero_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_title_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `meta_description_bn` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `robots_index` tinyint(1) NOT NULL DEFAULT '1',
  `robots_follow` tinyint(1) NOT NULL DEFAULT '1',
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `collections_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `collections`
--

LOCK TABLES `collections` WRITE;
/*!40000 ALTER TABLE `collections` DISABLE KEYS */;
INSERT INTO `collections` VALUES (1,'Eid Moonlight',NULL,'eid-moonlight','Festive chiffon and tissue for evening gatherings.',NULL,'/images/lookbook/festive-edit.webp',1,'2026-11-20 03:39:24','2026-12-27 03:39:24','Eid Moonlight Edit',NULL,'Latafa festive edit for Eid.',NULL,'2026-11-27 00:57:57','2026-11-27 03:39:24',1,1,NULL);
INSERT INTO `collections` VALUES (2,'Dhaka Summer Lawn',NULL,'dhaka-summer-lawn','Breathable lawn for humid days.',NULL,'/images/lookbook/unstitched-lawn.webp',1,NULL,NULL,'Dhaka Summer Lawn',NULL,NULL,NULL,'2026-11-27 00:57:57','2026-11-27 00:57:57',1,1,NULL);
/*!40000 ALTER TABLE `collections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_message_replies`
--

DROP TABLE IF EXISTS `contact_message_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_message_replies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contact_message_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_message_replies_user_id_foreign` (`user_id`),
  KEY `contact_message_replies_contact_message_id_created_at_index` (`contact_message_id`,`created_at`),
  CONSTRAINT `contact_message_replies_contact_message_id_foreign` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contact_message_replies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_message_replies`
--

LOCK TABLES `contact_message_replies` WRITE;
/*!40000 ALTER TABLE `contact_message_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_message_replies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contact',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `matched_order_id` bigint unsigned DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `assigned_to` bigint unsigned DEFAULT NULL,
  `opened_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `last_reply_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_messages_user_id_foreign` (`user_id`),
  KEY `contact_messages_matched_order_id_foreign` (`matched_order_id`),
  KEY `contact_messages_assigned_to_foreign` (`assigned_to`),
  KEY `contact_messages_type_status_index` (`type`,`status`),
  KEY `contact_messages_email_index` (`email`),
  KEY `contact_messages_phone_index` (`phone`),
  CONSTRAINT `contact_messages_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contact_messages_matched_order_id_foreign` FOREIGN KEY (`matched_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `contact_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `value` int unsigned NOT NULL,
  `min_subtotal` int unsigned NOT NULL DEFAULT '0',
  `max_uses` int unsigned DEFAULT NULL,
  `used_count` int unsigned NOT NULL DEFAULT '0',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `show_on_checkout` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupons`
--

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabrics`
--

DROP TABLE IF EXISTS `fabrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fabrics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fabrics_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabrics`
--

LOCK TABLES `fabrics` WRITE;
/*!40000 ALTER TABLE `fabrics` DISABLE KEYS */;
INSERT INTO `fabrics` VALUES (1,'Premium Lawn','premium-lawn',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (2,'Voil Lawn','voil-lawn',2,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (3,'Cambric Lawn','cambric-lawn',3,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (4,'Pure Chiffon','pure-chiffon',4,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (5,'Silk Chiffon','silk-chiffon',5,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (6,'Cotton Silk','cotton-silk',6,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (7,'Linen Blend','linen-blend',7,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (8,'Khaddar','khaddar',8,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (9,'Tissue Silk','tissue-silk',9,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (10,'Organza','organza',10,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `fabrics` VALUES (11,'Banarsi Silk','banarsi-silk',11,'2026-11-27 00:57:56','2026-11-27 00:57:56');
/*!40000 ALTER TABLE `fabrics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `measurements`
--

DROP TABLE IF EXISTS `measurements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `measurements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `profile_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'My Measurements',
  `chest` decimal(5,1) DEFAULT NULL,
  `waist` decimal(5,1) DEFAULT NULL,
  `hip` decimal(5,1) DEFAULT NULL,
  `kameez_length` decimal(5,1) DEFAULT NULL,
  `sleeve_length` decimal(5,1) DEFAULT NULL,
  `shoulder` decimal(5,1) DEFAULT NULL,
  `armhole` decimal(5,1) DEFAULT NULL,
  `trouser_length` decimal(5,1) DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inch',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `measurements_user_id_foreign` (`user_id`),
  CONSTRAINT `measurements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `measurements`
--

LOCK TABLES `measurements` WRITE;
/*!40000 ALTER TABLE `measurements` DISABLE KEYS */;
/*!40000 ALTER TABLE `measurements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` VALUES (4,'2026_11_27_120000_create_categories_table',1);
INSERT INTO `migrations` VALUES (5,'2026_11_27_120100_create_products_table',1);
INSERT INTO `migrations` VALUES (6,'2026_11_27_140000_add_phone_to_users_table',1);
INSERT INTO `migrations` VALUES (7,'2026_11_27_140100_create_orders_table',1);
INSERT INTO `migrations` VALUES (8,'2026_11_27_140200_create_addresses_table',1);
INSERT INTO `migrations` VALUES (9,'2026_11_27_140300_create_measurements_table',1);
INSERT INTO `migrations` VALUES (10,'2026_11_27_160000_unified_dynamic_schema',1);
INSERT INTO `migrations` VALUES (11,'2026_11_27_170000_add_primary_image_alt_to_products',1);
INSERT INTO `migrations` VALUES (12,'2026_11_27_180000_create_stock_alerts_table',1);
INSERT INTO `migrations` VALUES (13,'2026_11_27_200000_add_catalog_fields_to_products',1);
INSERT INTO `migrations` VALUES (14,'2026_11_29_111600_add_order_advance_and_product_cost_margin',2);
INSERT INTO `migrations` VALUES (15,'2026_11_29_121500_add_bilingual_fields_to_catalog',3);
INSERT INTO `migrations` VALUES (16,'2026_12_01_160000_add_courier_gateway_fields_to_orders',4);
INSERT INTO `migrations` VALUES (17,'2026_12_02_005725_create_staff_roles_table',4);
INSERT INTO `migrations` VALUES (18,'2026_12_02_011153_add_show_on_checkout_to_coupons_table',4);
INSERT INTO `migrations` VALUES (19,'2026_12_02_011304_encrypt_stored_capi_token',4);
INSERT INTO `migrations` VALUES (20,'2026_12_02_011540_add_inventory_integrity_fields',4);
INSERT INTO `migrations` VALUES (21,'2026_12_02_073915_upgrade_stock_alerts_for_work_queue',4);
INSERT INTO `migrations` VALUES (22,'2026_12_02_074605_add_cod_settlement_fields_to_orders',4);
INSERT INTO `migrations` VALUES (23,'2026_12_02_075233_create_notifications_table',4);
INSERT INTO `migrations` VALUES (24,'2026_12_02_075234_upgrade_contact_messages_for_inbox',4);
INSERT INTO `migrations` VALUES (25,'2026_12_02_075235_create_contact_message_replies_table',4);
INSERT INTO `migrations` VALUES (26,'2026_12_02_080155_upgrade_activity_logs_for_audit',4);
INSERT INTO `migrations` VALUES (27,'2026_12_02_080911_add_staff_management_fields_to_users',4);
INSERT INTO `migrations` VALUES (28,'2026_12_02_082038_add_type_to_page_sections',4);
INSERT INTO `migrations` VALUES (29,'2026_12_02_083719_create_stored_files_table',4);
INSERT INTO `migrations` VALUES (30,'2026_12_02_085549_create_not_found_hits_table',4);
INSERT INTO `migrations` VALUES (31,'2026_12_05_100000_add_phase2_seo_fields',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `not_found_hits`
--

DROP TABLE IF EXISTS `not_found_hits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `not_found_hits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hits` int unsigned NOT NULL DEFAULT '1',
  `last_referer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_hit_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `not_found_hits_path_unique` (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `not_found_hits`
--

LOCK TABLES `not_found_hits` WRITE;
/*!40000 ALTER TABLE `not_found_hits` DISABLE KEYS */;
/*!40000 ALTER TABLE `not_found_hits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stitching` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unstitched',
  `size` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_price_bdt` int unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `restocked_qty` int unsigned NOT NULL DEFAULT '0',
  `damaged_qty` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_dhaka_metro` tinyint(1) NOT NULL DEFAULT '0',
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_note` text COLLATE utf8mb4_unicode_ci,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cod',
  `payment_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `promo_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coupon_released_at` timestamp NULL DEFAULT NULL,
  `subtotal_bdt` int unsigned NOT NULL,
  `shipping_bdt` int unsigned NOT NULL,
  `discount_bdt` int unsigned NOT NULL DEFAULT '0',
  `total_bdt` int unsigned NOT NULL,
  `advance_bdt` int unsigned NOT NULL DEFAULT '0',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'processing',
  `stock_deducted_at` timestamp NULL DEFAULT NULL,
  `stock_released_at` timestamp NULL DEFAULT NULL,
  `quality_checked_at` timestamp NULL DEFAULT NULL,
  `handed_to_courier_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `courier_tracking_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `courier_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `courier_tracking_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `courier_provider` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consignment_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `courier_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delivery_fee_bdt` int unsigned DEFAULT NULL,
  `courier_raw` json DEFAULT NULL,
  `courier_synced_at` timestamp NULL DEFAULT NULL,
  `cod_settled_at` timestamp NULL DEFAULT NULL,
  `cod_settled_amount_bdt` int unsigned DEFAULT NULL,
  `cod_settlement_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cod_settled_by` bigint unsigned DEFAULT NULL,
  `staff_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_number_unique` (`number`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_consignment_id_index` (`consignment_id`),
  KEY `orders_cod_settled_by_foreign` (`cod_settled_by`),
  KEY `orders_courier_provider_status_index` (`courier_provider`,`status`),
  CONSTRAINT `orders_cod_settled_by_foreign` FOREIGN KEY (`cod_settled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `page_sections`
--

DROP TABLE IF EXISTS `page_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `page_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `page_id` bigint unsigned NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `content` json DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_sections_page_id_key_unique` (`page_id`,`key`),
  CONSTRAINT `page_sections_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `page_sections`
--

LOCK TABLES `page_sections` WRITE;
/*!40000 ALTER TABLE `page_sections` DISABLE KEYS */;
INSERT INTO `page_sections` VALUES (1,1,'hero','hero',1,'{\"image\": \"/images/lookbook/hero.webp\", \"title\": \"LATAFA\", \"cta_url\": \"/collections/festive-edit\", \"eyebrow\": \"Pakistani Atelier · Est. Quiet Luxury\", \"subtitle\": \"Editorial ethnic wear and pret—warm, tactile, and made for considered dressing.\", \"cta_label\": \"Explore the Edit\"}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (2,1,'lookbook','lookbook',2,'{\"title\": \"Lookbook\", \"subtitle\": \"Muted vertical studies of drape, texture, and light.\"}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (3,2,'manifesto','manifesto',0,'{\"body\": \"Latafa brings authentic Pakistani craftsmanship and accessible luxury—starting from BDT 1,500+—to Bangladeshi women.\", \"title\": \"Quiet luxury, rooted in craft.\", \"eyebrow\": \"Our Manifesto\"}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (4,3,'intro','intro',0,'{\"body\": \"Ask for real fabric videos, stitching advice, or order help.\", \"title\": \"We’re here before you buy—and after.\", \"eyebrow\": \"Concierge\"}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (5,5,'items','items',0,'{\"items\": [{\"a\": \"Yes, Cash on Delivery is available across Bangladesh.\", \"q\": \"Do you offer COD?\"}, {\"a\": \"Many pieces offer custom stitching with size selection at checkout.\", \"q\": \"Can I get custom stitching?\"}]}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (6,6,'body','body',0,'{\"sections\": [{\"id\": \"shipping-rates\", \"body\": \"Dhaka Metro BDT 80. Outside Dhaka Metro BDT 150.\", \"heading\": \"Shipping Rates\"}, {\"id\": \"cod\", \"body\": \"COD available nationwide with call/SMS confirmation for high-value orders.\", \"heading\": \"Cash on Delivery\"}, {\"id\": \"open-box\", \"body\": \"Inspect with courier present; refuse defects and contact concierge within 24 hours.\", \"heading\": \"Open-Box Inspection\"}, {\"id\": \"exchanges\", \"body\": \"Ready-to-wear size exchanges within 7 days if unused with tags.\", \"heading\": \"Exchanges\"}, {\"id\": \"returns\", \"body\": \"We accept returns. Unstitched and ready-to-wear pieces can be returned within 7 days if unused with tags. Custom-stitched pieces can also be returned when there is a clear size or atelier issue; contact us within 48 hours of delivery.\", \"body_bn\": \"আমরা রিটার্ন নিই। আনস্টিচড ও রেডি-টু-ওয়্যার পিস ট্যাগসহ অব্যবহৃত অবস্থায় ৭ দিনের মধ্যে ফেরত দেওয়া যায়। কাস্টম-স্টিচড পিসে সাইজ বা অ্যাটেলিয়ে সমস্যা থাকলে ডেলিভারির ৪৮ ঘণ্টার মধ্যে যোগাযোগ করলে রিটার্ন নেওয়া হয়।\", \"heading\": \"Returns\"}]}',1,'2026-11-27 00:57:56','2026-11-29 04:13:51');
INSERT INTO `page_sections` VALUES (7,7,'body','body',0,'{\"sections\": [{\"id\": \"collect\", \"body\": \"Name, phone, address, and order details for fulfilment.\", \"heading\": \"Information We Collect\"}, {\"id\": \"use\", \"body\": \"Fulfilment, concierge, and service messages.\", \"heading\": \"How We Use Data\"}, {\"id\": \"sharing\", \"body\": \"Only with couriers/payment partners as needed. We do not sell data.\", \"heading\": \"Sharing\"}, {\"id\": \"rights\", \"body\": \"Request access or deletion via hello@latafa.com.\", \"heading\": \"Your Rights\"}]}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (8,8,'body','body',0,'{\"sections\": [{\"id\": \"orders\", \"body\": \"Placing an order is an offer to purchase.\", \"heading\": \"Orders\"}, {\"id\": \"stitching\", \"body\": \"Confirmed custom pieces are made-to-order.\", \"heading\": \"Custom Stitching\"}, {\"id\": \"pricing\", \"body\": \"Prices are in BDT and may change before confirmation.\", \"heading\": \"Pricing\"}, {\"id\": \"liability\", \"body\": \"Liability is limited to order value.\", \"heading\": \"Liability\"}]}',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `page_sections` VALUES (9,2,'block_edit','block_edit',0,'{\"body\": \"From breathable lawn for Dhaka summers to festive chiffon for celebrations.\", \"image\": \"/images/lookbook/chiffon-luxe.webp\", \"title\": \"Designed for Bangladesh, sourced with intention\", \"eyebrow\": \"The Edit\"}',1,'2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `page_sections` VALUES (10,2,'block_craft','block_craft',0,'{\"body\": \"Colour fidelity, stitch integrity, and finish checked before dispatch.\", \"image\": \"/images/lookbook/lookbook-1.webp\", \"title\": \"Verified before it leaves us\", \"eyebrow\": \"Craftsmanship & Fabric\"}',1,'2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `page_sections` VALUES (11,2,'cta','cta',0,'{\"body\": \"Prefer a fabric drape video before you buy? WhatsApp concierge is ready.\", \"title\": \"An atelier you can message\", \"cta_url\": \"/contact\", \"cta_label\": \"Meet Concierge\"}',1,'2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `page_sections` VALUES (12,4,'intro','intro',0,'{\"body\": \"Use our standard chart or save custom measurements for atelier stitching.\", \"title\": \"Size Guide & Custom Stitching\", \"eyebrow\": \"Atelier Fit\"}',1,'2026-11-27 00:57:57','2026-11-27 00:57:57');
/*!40000 ALTER TABLE `page_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_title_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `meta_description_bn` text COLLATE utf8mb4_unicode_ci,
  `og_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `robots_index` tinyint(1) NOT NULL DEFAULT '1',
  `robots_follow` tinyint(1) NOT NULL DEFAULT '1',
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'home','Home',NULL,1,'Home',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (2,'about','About Latafa',NULL,1,'About Latafa',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (3,'contact','Contact',NULL,1,'Contact',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (4,'size-guide','Size Guide',NULL,1,'Size Guide',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (5,'faq','FAQ',NULL,1,'FAQ',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (6,'policy-delivery-returns','Delivery & Returns',NULL,1,'Delivery & Returns',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (7,'policy-privacy','Privacy Policy',NULL,1,'Privacy Policy',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
INSERT INTO `pages` VALUES (8,'policy-terms','Terms & Conditions',NULL,1,'Terms & Conditions',NULL,NULL,NULL,NULL,'2026-11-27 00:57:56','2026-11-27 00:57:56',1,1,NULL);
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_related`
--

DROP TABLE IF EXISTS `product_related`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_related` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `related_product_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_related_product_id_related_product_id_unique` (`product_id`,`related_product_id`),
  KEY `product_related_related_product_id_foreign` (`related_product_id`),
  CONSTRAINT `product_related_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_related_related_product_id_foreign` FOREIGN KEY (`related_product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_related`
--

LOCK TABLES `product_related` WRITE;
/*!40000 ALTER TABLE `product_related` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_related` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_tag`
--

DROP TABLE IF EXISTS `product_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_tag` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_tag_product_id_tag_id_unique` (`product_id`,`tag_id`),
  KEY `product_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `product_tag_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_tag`
--

LOCK TABLES `product_tag` WRITE;
/*!40000 ALTER TABLE `product_tag` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_tag` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `fabric_id` bigint unsigned DEFAULT NULL,
  `size_chart_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fabric` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtitle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtitle_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_bdt` int unsigned NOT NULL,
  `cost_bdt` int unsigned DEFAULT NULL,
  `profit_margin_percent` decimal(8,2) DEFAULT NULL,
  `compare_at_bdt` int unsigned DEFAULT NULL,
  `stitched_price_bdt` int unsigned DEFAULT NULL,
  `sku` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_bestseller` tinyint(1) NOT NULL DEFAULT '0',
  `is_new` tinyint(1) NOT NULL DEFAULT '0',
  `is_stitched_available` tinyint(1) NOT NULL DEFAULT '0',
  `is_unstitched_available` tinyint(1) NOT NULL DEFAULT '1',
  `primary_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_image_alt` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_image_alt_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gallery` json DEFAULT NULL,
  `video_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catalog_pdf` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catalog_images` json DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_bn` text COLLATE utf8mb4_unicode_ci,
  `care` text COLLATE utf8mb4_unicode_ci,
  `care_bn` text COLLATE utf8mb4_unicode_ci,
  `measurements` text COLLATE utf8mb4_unicode_ci,
  `measurements_bn` text COLLATE utf8mb4_unicode_ci,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_title_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `meta_description_bn` text COLLATE utf8mb4_unicode_ci,
  `og_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `in_stock` tinyint(1) NOT NULL DEFAULT '1',
  `stock_qty` int unsigned NOT NULL DEFAULT '0',
  `low_stock_threshold` int unsigned NOT NULL DEFAULT '5',
  `track_inventory` tinyint(1) NOT NULL DEFAULT '1',
  `enabled_sizes` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `robots_index` tinyint(1) NOT NULL DEFAULT '1',
  `robots_follow` tinyint(1) NOT NULL DEFAULT '1',
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `products_fabric_id_foreign` (`fabric_id`),
  KEY `products_size_chart_id_foreign` (`size_chart_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `products_fabric_id_foreign` FOREIGN KEY (`fabric_id`) REFERENCES `fabrics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_size_chart_id_foreign` FOREIGN KEY (`size_chart_id`) REFERENCES `size_charts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `redirects`
--

DROP TABLE IF EXISTS `redirects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `redirects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `from_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_code` smallint unsigned NOT NULL DEFAULT '301',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `redirects_from_path_unique` (`from_path`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `redirects`
--

LOCK TABLES `redirects` WRITE;
/*!40000 ALTER TABLE `redirects` DISABLE KEYS */;
INSERT INTO `redirects` VALUES (1,'/old-lawn','/collections/unstitched-lawn',301,'2026-11-27 00:57:57','2026-11-27 00:57:57',1);
INSERT INTO `redirects` VALUES (2,'/shop','/',302,'2026-11-27 00:57:57','2026-11-27 00:57:57',1);
/*!40000 ALTER TABLE `redirects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `return_requests`
--

DROP TABLE IF EXISTS `return_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `return_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'return',
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `items` json DEFAULT NULL,
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `return_requests_order_id_foreign` (`order_id`),
  CONSTRAINT `return_requests_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `return_requests`
--

LOCK TABLES `return_requests` WRITE;
/*!40000 ALTER TABLE `return_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `return_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sequences`
--

DROP TABLE IF EXISTS `sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sequences_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sequences`
--

LOCK TABLES `sequences` WRITE;
/*!40000 ALTER TABLE `sequences` DISABLE KEYS */;
INSERT INTO `sequences` VALUES (1,'order_number',0,'2026-12-02 06:45:29','2026-12-02 06:45:29');
/*!40000 ALTER TABLE `sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_group_key_unique` (`group`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'checkout','dhaka_fee','80','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (2,'checkout','outside_fee','150','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (3,'checkout','cod_threshold','10000','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (4,'checkout','pay_cod','true','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (5,'checkout','pay_bkash','true','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (6,'checkout','pay_nagad','true','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (7,'checkout','pay_card','true','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (8,'checkout','sla_dhaka','\"2–3 days within Dhaka Metro\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (9,'checkout','sla_outside','\"3–5 days nationwide\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (10,'general','brand_name','\"LATAFA\"','2026-11-27 00:57:56','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (11,'general','announcement','\"Complimentary atelier consultation on festive orders\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (12,'general','announcement_enabled','true','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (13,'general','whatsapp','\"8801700000000\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (14,'general','phone','\"+880 9611-900000\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (15,'general','email','\"hello@latafa.com\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (16,'general','hours','\"Sat–Thu · 11:00 AM – 7:00 PM\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (17,'general','copyright','\"© 2026 Latafa. All rights reserved.\"','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `settings` VALUES (18,'auth','google_login','true','2026-11-27 00:57:56','2026-11-27 03:39:24');
INSERT INTO `settings` VALUES (19,'auth','facebook_login','true','2026-11-27 00:57:56','2026-11-27 03:39:24');
INSERT INTO `settings` VALUES (20,'general','instagram','\"https://instagram.com/latafa\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (21,'general','facebook','\"https://facebook.com/latafa\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (22,'general','logo',NULL,'2026-11-27 00:57:57','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (23,'general','favicon',NULL,'2026-11-27 00:57:57','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (24,'general','maintenance','false','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (25,'general','menus','[{\"url\": \"/size-guide\", \"label\": \"Size Guide\", \"location\": \"footer\"}, {\"url\": \"/faq\", \"label\": \"FAQ\", \"location\": \"footer\"}, {\"url\": \"/track-order\", \"label\": \"Track Order\", \"location\": \"footer\"}, {\"url\": \"/about\", \"label\": \"About\", \"location\": \"footer\"}, {\"url\": \"/contact\", \"label\": \"Contact\", \"location\": \"footer\"}, {\"url\": \"/edits/eid-moonlight\", \"label\": \"Eid Moonlight\", \"location\": \"header\"}]','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (26,'seo','default_og',NULL,'2026-11-27 00:57:57','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (27,'seo','pixel_id','\"000000000000000\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (28,'seo','capi_token','\"\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (29,'seo','capi_test_code','\"TEST12345\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (30,'seo','catalog_feed_enabled','true','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (31,'seo','robots','\"User-agent: *\\nAllow: /\\nSitemap: http://localhost:8000/sitemap.xml\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (32,'seo','head_scripts','\"<!-- demo head script -->\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (33,'seo','body_scripts','\"<!-- demo body script -->\"','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (34,'seo','boost_domain_verified','true','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (35,'seo','boost_pixel_installed','true','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (36,'seo','boost_catalog_connected','false','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (37,'seo','boost_capi_tested','false','2026-11-27 00:57:57','2026-11-27 00:57:57');
INSERT INTO `settings` VALUES (38,'checkout','instruction_cod','\"Pay when your parcel arrives.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (39,'checkout','instruction_bkash','\"Pay via bKash before dispatch. Instructions sent by SMS.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (40,'checkout','instruction_nagad','\"Pay via Nagad before dispatch. Instructions sent by SMS.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (41,'checkout','instruction_card','\"Visa / Mastercard. Confirmation required before packing.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (42,'notifications','notify_order_placed','\"Your Latafa order {{order_number}} has been received.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (43,'notifications','notify_shipped','\"Your order {{order_number}} is on the way.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (44,'notifications','notify_delivered','\"Your order {{order_number}} was delivered. Thank you.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (45,'notifications','notify_cancelled','\"Your order {{order_number}} was cancelled.\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (46,'seo','google_site_verification','\"\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (47,'seo','bing_site_verification','\"\"','2026-11-28 22:42:08','2026-11-28 22:42:08');
INSERT INTO `settings` VALUES (48,'courier_gateways','default_provider','\"pathao\"','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (49,'courier_gateways','pathao.enabled','true','2026-12-02 06:49:09','2026-12-02 06:59:34');
INSERT INTO `settings` VALUES (50,'courier_gateways','pathao.environment','\"live\"','2026-12-02 06:49:09','2026-12-02 07:13:35');
INSERT INTO `settings` VALUES (51,'courier_gateways','pathao.client_id','\"l9av6rXaG1\"','2026-12-02 06:49:09','2026-12-02 07:10:50');
INSERT INTO `settings` VALUES (52,'courier_gateways','pathao.username','\"latafa.com.bd@gmail.com\"','2026-12-02 06:49:09','2026-12-02 10:29:22');
INSERT INTO `settings` VALUES (53,'courier_gateways','pathao.store_id',NULL,'2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (54,'courier_gateways','pathao.balance_path',NULL,'2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (55,'courier_gateways','pathao.default_weight','0.5','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (56,'courier_gateways','pathao.delivery_type','48','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (57,'courier_gateways','steadfast.enabled','true','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (58,'courier_gateways','steadfast.api_key','\"encrypted:eyJpdiI6InBpaXVjYnVTUytvSk5aalhObUI5ZGc9PSIsInZhbHVlIjoiZFJDdnk5alArYmZHek9BWm9aNDllWWRHTW5hZmw0UUxlRk1TaDZQaGdlMlV4eGFMM2lqMkpFbXVjV0tIcDJJRiIsIm1hYyI6IjZmYzIzNmEzNGNhNzNhZGE3Mjc4NDQwNjg1ZTA3ZjM4OTFiZDA3ZGZiZjc3YjBmYjZiOTExNWZjNjc4NzQ0ZTQiLCJ0YWciOiIifQ==\"','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (59,'courier_gateways','steadfast.secret_key','\"encrypted:eyJpdiI6ImpteXlFL0pUa3VKZHVIVmRhV01Mbnc9PSIsInZhbHVlIjoiRHR3bVI1MzhYdkY3NEs5TG9QZC9Jenh4SVl0VTljbnNtZXBTWi9lcXFKMD0iLCJtYWMiOiJmZTE3ODc1MjhlZDhmOGVkNTY3ZGZhZmRmNTJjNGQ5NDBiYmQyNDJjYjMyZDBkODA2ZjY3YTA0NjlmZDExM2E5IiwidGFnIjoiIn0=\"','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (60,'courier_gateways','steadfast.delivery_type','0','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (61,'checkout','free_delivery_over','0','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (62,'delivery','low_wallet_bdt','500','2026-12-02 06:49:09','2026-12-02 06:49:09');
INSERT INTO `settings` VALUES (63,'courier_gateways','pathao.client_secret','\"encrypted:eyJpdiI6Ik1hb0p0SnIrOXExcEptUDJwOWlVNWc9PSIsInZhbHVlIjoiZmVqczFIeGtOL0pERldqTFpaVjdWbjdjM0ozV3FrMXMwblJmQVZweWJXR0o0VFhlbUowVXg0ZThRMXNDemI4cSIsIm1hYyI6IjlhNzM4YjNjNGFkMzI0ZmQzYmJmY2RmMTRjYjdkNzU2NzJmYzM4YTU3MzJiNjE2ZWNiYmI0MTJkODY5ZjVmODEiLCJ0YWciOiIifQ==\"','2026-12-02 06:59:34','2026-12-02 07:10:50');
INSERT INTO `settings` VALUES (64,'courier_gateways','pathao.password','\"encrypted:eyJpdiI6Im16ZFhtSk5qSkJTNzlsU3h6Ym91UWc9PSIsInZhbHVlIjoiUGFGM3k1YU9EZlBhdS9pS2RKRTArQT09IiwibWFjIjoiNWZmZDJiODM3ZTcyMjZkZjYyYzQ4MWMxOWFkZTQyNDg2ZmViYTgzOTBlOTk1NTM3NDg5MGQ0MWI1ZDk0Y2FiYyIsInRhZyI6IiJ9\"','2026-12-02 06:59:34','2026-12-02 10:29:22');
INSERT INTO `settings` VALUES (65,'mail','from_name','\"Latafa\"','2026-12-05 04:33:39','2026-12-05 04:33:39');
INSERT INTO `settings` VALUES (66,'mail','from_address','\"hello@latafa.com\"','2026-12-05 04:33:39','2026-12-05 04:33:39');
INSERT INTO `settings` VALUES (67,'mail','reply_to','\"\"','2026-12-05 04:33:39','2026-12-05 04:33:39');
INSERT INTO `settings` VALUES (68,'mail','staff_alert_email','\"hello@latafa.com\"','2026-12-05 04:33:39','2026-12-05 04:33:39');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `size_charts`
--

DROP TABLE IF EXISTS `size_charts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `size_charts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inch',
  `rows` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `size_charts`
--

LOCK TABLES `size_charts` WRITE;
/*!40000 ALTER TABLE `size_charts` DISABLE KEYS */;
INSERT INTO `size_charts` VALUES (1,'Women Pret Standard','inch','[{\"hip\": 34, \"size\": \"XS\", \"chest\": 32, \"waist\": 26, \"kameez\": 36, \"sleeve\": 18, \"trouser\": 37}, {\"hip\": 36, \"size\": \"S\", \"chest\": 34, \"waist\": 28, \"kameez\": 37, \"sleeve\": 18.5, \"trouser\": 38}, {\"hip\": 38, \"size\": \"M\", \"chest\": 36, \"waist\": 30, \"kameez\": 38, \"sleeve\": 19, \"trouser\": 39}, {\"hip\": 40, \"size\": \"L\", \"chest\": 38, \"waist\": 32, \"kameez\": 39, \"sleeve\": 19.5, \"trouser\": 40}, {\"hip\": 42, \"size\": \"XL\", \"chest\": 40, \"waist\": 34, \"kameez\": 40, \"sleeve\": 20, \"trouser\": 41}, {\"hip\": 44, \"size\": \"XXL\", \"chest\": 42, \"waist\": 36, \"kameez\": 41, \"sleeve\": 20.5, \"trouser\": 42}]',1,'2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `size_charts` VALUES (2,'Kids / Petite','inch','[{\"hip\": 32, \"size\": \"XS\", \"chest\": 30, \"waist\": 24, \"kameez\": 34, \"sleeve\": 16, \"trouser\": 35}, {\"hip\": 34, \"size\": \"S\", \"chest\": 32, \"waist\": 26, \"kameez\": 35, \"sleeve\": 17, \"trouser\": 36}]',1,'2026-11-27 00:57:57','2026-11-27 00:57:57');
/*!40000 ALTER TABLE `size_charts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_roles`
--

DROP TABLE IF EXISTS `staff_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permissions` json DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_roles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_roles`
--

LOCK TABLES `staff_roles` WRITE;
/*!40000 ALTER TABLE `staff_roles` DISABLE KEYS */;
INSERT INTO `staff_roles` VALUES (1,'Super admin','super_admin','[\"catalog\", \"orders\", \"content\", \"customers\", \"system\"]',1,'2026-12-02 06:45:28','2026-12-02 06:45:28');
INSERT INTO `staff_roles` VALUES (2,'Order manager','order_manager','[\"orders\", \"customers\"]',1,'2026-12-02 06:45:28','2026-12-02 06:45:28');
INSERT INTO `staff_roles` VALUES (3,'Content editor','content_editor','[\"catalog\", \"content\"]',1,'2026-12-02 06:45:28','2026-12-02 06:45:28');
/*!40000 ALTER TABLE `staff_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_alerts`
--

DROP TABLE IF EXISTS `stock_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_alerts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bn',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'waiting',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'storefront',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notified` tinyint(1) NOT NULL DEFAULT '0',
  `notified_at` timestamp NULL DEFAULT NULL,
  `email_sent_at` timestamp NULL DEFAULT NULL,
  `whatsapp_done_at` timestamp NULL DEFAULT NULL,
  `done_at` timestamp NULL DEFAULT NULL,
  `handled_by` bigint unsigned DEFAULT NULL,
  `unsubscribed_at` timestamp NULL DEFAULT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_alerts_product_id_email_unique` (`product_id`,`email`),
  UNIQUE KEY `stock_alerts_token_unique` (`token`),
  UNIQUE KEY `stock_alerts_product_id_phone_unique` (`product_id`,`phone`),
  KEY `stock_alerts_user_id_foreign` (`user_id`),
  KEY `stock_alerts_handled_by_foreign` (`handled_by`),
  KEY `stock_alerts_status_product_id_index` (`status`,`product_id`),
  CONSTRAINT `stock_alerts_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_alerts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_alerts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_alerts`
--

LOCK TABLES `stock_alerts` WRITE;
/*!40000 ALTER TABLE `stock_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_alerts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `delta` int NOT NULL,
  `balance_after` int DEFAULT NULL,
  `unit_cost_bdt` int unsigned DEFAULT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_order_id_foreign` (`order_id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `stock_movements_product_id_created_at_index` (`product_id`,`created_at`),
  KEY `stock_movements_type_created_at_index` (`type`,`created_at`),
  CONSTRAINT `stock_movements_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stored_files`
--

DROP TABLE IF EXISTS `stored_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stored_files` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `path` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` bigint unsigned DEFAULT NULL,
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stored_files_path_unique` (`path`),
  KEY `stored_files_uploaded_by_foreign` (`uploaded_by`),
  KEY `stored_files_disk_index` (`disk`),
  CONSTRAINT `stored_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stored_files`
--

LOCK TABLES `stored_files` WRITE;
/*!40000 ALTER TABLE `stored_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `stored_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tags`
--

DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tags`
--

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
INSERT INTO `tags` VALUES (1,'New In','new-in','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `tags` VALUES (2,'Festive','festive','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `tags` VALUES (3,'Bestseller','bestseller','2026-11-27 00:57:56','2026-11-27 00:57:56');
INSERT INTO `tags` VALUES (4,'Restocked','restocked','2026-11-27 00:57:56','2026-11-27 00:57:56');
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `login_count` int unsigned NOT NULL DEFAULT '0',
  `has_email_authentication` tinyint(1) NOT NULL DEFAULT '0',
  `activity_log_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facebook_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `cod_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  UNIQUE KEY `users_facebook_id_unique` (`facebook_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Latafa Admin','admin@latafa.com',NULL,NULL,'$2y$12$hcSrVpU.A2ddAPm6lv/0yucagsExugrdVomXCzcrKKkvdF.1C2ZJK','super_admin',1,'2026-12-05 03:24:57',9,0,1,NULL,NULL,NULL,0,'2LKGjWlSkWwQtDlbzA7cf875ZcNdKWzt0wlCzVn6ZWZe8v6Bi58IwwO4WKV5','2026-11-27 00:57:56','2026-12-05 03:24:57');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wishlists`
--

DROP TABLE IF EXISTS `wishlists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wishlists` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wishlists_user_id_product_id_unique` (`user_id`,`product_id`),
  KEY `wishlists_product_id_foreign` (`product_id`),
  CONSTRAINT `wishlists_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wishlists`
--

LOCK TABLES `wishlists` WRITE;
/*!40000 ALTER TABLE `wishlists` DISABLE KEYS */;
/*!40000 ALTER TABLE `wishlists` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'latafa'
--

--
-- Dumping routines for database 'latafa'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-05 10:59:08
