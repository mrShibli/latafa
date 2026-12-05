-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 05, 2026 at 06:44 AM
-- Server version: 8.4.9
-- PHP Version: 8.5.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `latafa`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `event` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint UNSIGNED DEFAULT NULL,
  `properties` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `module`, `event`, `description`, `subject_type`, `subject_id`, `properties`, `ip_address`, `user_agent`, `created_at`, `updated_at`) VALUES
(1, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 1, '{\"status\": \"pending_confirmation\"}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(2, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 2, '{\"status\": \"processing\"}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(3, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 3, '{\"status\": \"quality_checked\"}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(4, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 4, '{\"status\": \"shipped\"}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(5, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 5, '{\"status\": \"delivered\"}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(6, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 6, '{\"status\": \"cancelled\"}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(7, NULL, 'demo.seeded', 'demo', 'seeded', NULL, NULL, NULL, '{\"note\": \"Full admin feature demo dataset\", \"staff\": [\"admin@latafa.com\", \"orders@latafa.com\", \"content@latafa.com\"], \"customers\": [\"ayesha@example.com\", \"nusrat@example.com\", \"farhana@example.com\", \"sadia@example.com\"]}', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(8, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 1, '{\"status\": \"pending_confirmation\"}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(9, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 2, '{\"status\": \"processing\"}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(10, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 3, '{\"status\": \"quality_checked\"}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(11, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 4, '{\"status\": \"shipped\"}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(12, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 5, '{\"status\": \"delivered\"}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(13, 1, 'order.seeded', 'order', 'seeded', NULL, 'App\\Models\\Order', 6, '{\"status\": \"cancelled\"}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(14, NULL, 'demo.seeded', 'demo', 'seeded', NULL, NULL, NULL, '{\"note\": \"Full admin feature demo dataset\", \"staff\": [\"admin@latafa.com\", \"orders@latafa.com\", \"content@latafa.com\"], \"customers\": [\"ayesha@example.com\", \"nusrat@example.com\", \"farhana@example.com\", \"sadia@example.com\"]}', NULL, NULL, '2026-11-27 03:39:24', '2026-11-27 03:39:24'),
(15, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.default_provider', 'App\\Models\\Setting', 48, '{\"new\": {\"id\": 48, \"key\": \"default_provider\", \"group\": \"courier_gateways\", \"value\": \"pathao\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(16, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.enabled', 'App\\Models\\Setting', 49, '{\"new\": {\"id\": 49, \"key\": \"pathao.enabled\", \"group\": \"courier_gateways\", \"value\": false}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(17, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.environment', 'App\\Models\\Setting', 50, '{\"new\": {\"id\": 50, \"key\": \"pathao.environment\", \"group\": \"courier_gateways\", \"value\": \"sandbox\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(18, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.client_id', 'App\\Models\\Setting', 51, '{\"new\": {\"id\": 51, \"key\": \"pathao.client_id\", \"group\": \"courier_gateways\", \"value\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(19, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.username', 'App\\Models\\Setting', 52, '{\"new\": {\"id\": 52, \"key\": \"pathao.username\", \"group\": \"courier_gateways\", \"value\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(20, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.store_id', 'App\\Models\\Setting', 53, '{\"new\": {\"id\": 53, \"key\": \"pathao.store_id\", \"group\": \"courier_gateways\", \"value\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(21, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.balance_path', 'App\\Models\\Setting', 54, '{\"new\": {\"id\": 54, \"key\": \"pathao.balance_path\", \"group\": \"courier_gateways\", \"value\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(22, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.default_weight', 'App\\Models\\Setting', 55, '{\"new\": {\"id\": 55, \"key\": \"pathao.default_weight\", \"group\": \"courier_gateways\", \"value\": 0.5}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(23, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.delivery_type', 'App\\Models\\Setting', 56, '{\"new\": {\"id\": 56, \"key\": \"pathao.delivery_type\", \"group\": \"courier_gateways\", \"value\": 48}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(24, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.steadfast.enabled', 'App\\Models\\Setting', 57, '{\"new\": {\"id\": 57, \"key\": \"steadfast.enabled\", \"group\": \"courier_gateways\", \"value\": true}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(25, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.steadfast.api_key', 'App\\Models\\Setting', 58, '{\"new\": {\"id\": \"••••••\", \"key\": \"••••••\", \"group\": \"••••••\", \"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(26, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.steadfast.secret_key', 'App\\Models\\Setting', 59, '{\"new\": {\"id\": \"••••••\", \"key\": \"••••••\", \"group\": \"••••••\", \"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(27, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.steadfast.delivery_type', 'App\\Models\\Setting', 60, '{\"new\": {\"id\": 60, \"key\": \"steadfast.delivery_type\", \"group\": \"courier_gateways\", \"value\": 0}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(28, 1, 'settings.setting_created', 'settings', 'setting_created', 'Setting created · checkout.free_delivery_over', 'App\\Models\\Setting', 61, '{\"new\": {\"id\": 61, \"key\": \"free_delivery_over\", \"group\": \"checkout\", \"value\": 0}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(29, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · delivery.low_wallet_bdt', 'App\\Models\\Setting', 62, '{\"new\": {\"id\": 62, \"key\": \"low_wallet_bdt\", \"group\": \"delivery\", \"value\": 500}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(30, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.enabled (value)', 'App\\Models\\Setting', 49, '{\"new\": {\"value\": true}, \"old\": {\"value\": false}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:59:34', '2026-12-02 06:59:34'),
(31, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.environment (value)', 'App\\Models\\Setting', 50, '{\"new\": {\"value\": \"live\"}, \"old\": {\"value\": \"sandbox\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:59:34', '2026-12-02 06:59:34'),
(32, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.client_id (value)', 'App\\Models\\Setting', 51, '{\"new\": {\"value\": \"l9av6rXaG1\"}, \"old\": {\"value\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:59:34', '2026-12-02 06:59:34'),
(33, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.client_secret', 'App\\Models\\Setting', 63, '{\"new\": {\"id\": \"••••••\", \"key\": \"••••••\", \"group\": \"••••••\", \"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:59:34', '2026-12-02 06:59:34'),
(34, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.username (value)', 'App\\Models\\Setting', 52, '{\"new\": {\"value\": \"test@pathao.com\"}, \"old\": {\"value\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:59:34', '2026-12-02 06:59:34'),
(35, 1, 'delivery.setting_created', 'delivery', 'setting_created', 'Setting created · courier_gateways.pathao.password', 'App\\Models\\Setting', 64, '{\"new\": {\"id\": \"••••••\", \"key\": \"••••••\", \"group\": \"••••••\", \"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 06:59:34', '2026-12-02 06:59:34'),
(36, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.environment (value)', 'App\\Models\\Setting', 50, '{\"new\": {\"value\": \"sandbox\"}, \"old\": {\"value\": \"live\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:03:32', '2026-12-02 07:03:32'),
(37, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.client_id (value)', 'App\\Models\\Setting', 51, '{\"new\": {\"value\": \"7N1aMJQbWm\"}, \"old\": {\"value\": \"l9av6rXaG1\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:06:07', '2026-12-02 07:06:07'),
(38, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.client_secret (value)', 'App\\Models\\Setting', 63, '{\"new\": {\"value\": \"••••••\"}, \"old\": {\"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:06:07', '2026-12-02 07:06:07'),
(39, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.password (value)', 'App\\Models\\Setting', 64, '{\"new\": {\"value\": \"••••••\"}, \"old\": {\"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:06:07', '2026-12-02 07:06:07'),
(40, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.client_id (value)', 'App\\Models\\Setting', 51, '{\"new\": {\"value\": \"l9av6rXaG1\"}, \"old\": {\"value\": \"7N1aMJQbWm\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:10:50', '2026-12-02 07:10:50'),
(41, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.client_secret (value)', 'App\\Models\\Setting', 63, '{\"new\": {\"value\": \"••••••\"}, \"old\": {\"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:10:50', '2026-12-02 07:10:50'),
(42, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.environment (value)', 'App\\Models\\Setting', 50, '{\"new\": {\"value\": \"live\"}, \"old\": {\"value\": \"sandbox\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 07:13:35', '2026-12-02 07:13:35'),
(43, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 10:21:01', '2026-12-02 10:21:01'),
(44, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 10:21:02', '2026-12-02 10:21:02'),
(45, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 10:21:03', '2026-12-02 10:21:03'),
(46, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.username (value)', 'App\\Models\\Setting', 52, '{\"new\": {\"value\": \"latafa.com.bd@gmail.com\"}, \"old\": {\"value\": \"test@pathao.com\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 10:29:22', '2026-12-02 10:29:22'),
(47, 1, 'delivery.setting_updated', 'delivery', 'setting_updated', 'Setting updated · courier_gateways.pathao.password (value)', 'App\\Models\\Setting', 64, '{\"new\": {\"value\": \"••••••\"}, \"old\": {\"value\": \"••••••\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 10:29:22', '2026-12-02 10:29:22'),
(48, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 11:47:10', '2026-12-03 11:47:10'),
(49, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 11:48:49', '2026-12-03 11:48:49'),
(50, 1, 'catalog.category_deleted', 'catalog', 'category_deleted', 'Category deleted · Unstitched Lawn', 'App\\Models\\Category', 1, '{\"old\": {\"id\": 1, \"name\": \"Unstitched Lawn\", \"slug\": \"unstitched-lawn\", \"image\": \"/images/lookbook/unstitched-lawn.webp\", \"name_bn\": null, \"og_image\": \"/images/lookbook/unstitched-lawn.webp\", \"is_active\": 1, \"meta_title\": \"Unstitched Lawn | Latafa\", \"sort_order\": 1, \"description\": \"Breathable lawn edits cut for custom atelier finishing—light, layered, and made for warm-season dressing.\", \"show_in_nav\": 1, \"banner_image\": \"/images/lookbook/unstitched-lawn.webp\", \"show_on_home\": 1, \"meta_title_bn\": null, \"description_bn\": null, \"meta_description\": \"Shop Unstitched Lawn at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.\", \"collection_settings\": \"{\\\"filters\\\": [\\\"price\\\", \\\"fabric\\\", \\\"stitching\\\", \\\"size\\\", \\\"tag\\\"], \\\"promo_url\\\": \\\"/contact\\\", \\\"promo_text\\\": \\\"Complimentary fabric video on request\\\", \\\"empty_state\\\": \\\"This edit is being refreshed. Browse bestsellers meanwhile.\\\", \\\"default_sort\\\": \\\"newest\\\"}\", \"meta_description_bn\": null}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 12:52:37', '2026-12-03 12:52:37'),
(51, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 02:31:26', '2026-12-04 02:31:26'),
(52, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 02:31:37', '2026-12-04 02:31:37'),
(53, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-05 03:24:56', '2026-12-05 03:24:56'),
(54, 1, 'auth.login', 'auth', 'login', 'Signed in · Latafa Admin', 'App\\Models\\User', 1, '[]', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-05 03:24:57', '2026-12-05 03:24:57'),
(55, 1, 'settings.setting_created', 'settings', 'setting_created', 'Setting created · mail.from_name', 'App\\Models\\Setting', 65, '{\"new\": {\"id\": 65, \"key\": \"from_name\", \"group\": \"mail\", \"value\": \"Latafa\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-05 04:33:39', '2026-12-05 04:33:39'),
(56, 1, 'settings.setting_created', 'settings', 'setting_created', 'Setting created · mail.from_address', 'App\\Models\\Setting', 66, '{\"new\": {\"id\": 66, \"key\": \"from_address\", \"group\": \"mail\", \"value\": \"hello@latafa.com\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-05 04:33:39', '2026-12-05 04:33:39'),
(57, 1, 'settings.setting_created', 'settings', 'setting_created', 'Setting created · mail.reply_to', 'App\\Models\\Setting', 67, '{\"new\": {\"id\": 67, \"key\": \"reply_to\", \"group\": \"mail\", \"value\": \"\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-05 04:33:39', '2026-12-05 04:33:39'),
(58, 1, 'settings.setting_created', 'settings', 'setting_created', 'Setting created · mail.staff_alert_email', 'App\\Models\\Setting', 68, '{\"new\": {\"id\": 68, \"key\": \"staff_alert_email\", \"group\": \"mail\", \"value\": \"hello@latafa.com\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-05 04:33:39', '2026-12-05 04:33:39');

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Home',
  `recipient_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_dhaka_metro` tinyint(1) NOT NULL DEFAULT '0',
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `addresses`
--

INSERT INTO `addresses` (`id`, `user_id`, `label`, `recipient_name`, `phone`, `district`, `is_dhaka_metro`, `address`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 4, 'Home', 'Ayesha Rahman', '01711112222', 'Dhaka Metro - Gulshan / Banani / Baridhara', 1, 'House 12, Road 3', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(2, 5, 'Home', 'Nusrat Jahan', '01822223333', 'Chattogram', 0, 'House 13, Road 4', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(3, 6, 'Home', 'Farhana Islam', '01933334444', 'Dhaka Metro - Gulshan / Banani / Baridhara', 1, 'House 14, Road 5', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(4, 7, 'Home', 'Sadia Chowdhury', '01644445555', 'Chattogram', 0, 'House 15, Road 6', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('latafa-cache-courier.wallet.pathao', 'a:4:{s:2:\"ok\";b:0;s:7:\"balance\";N;s:7:\"message\";s:129:\"Pathao does not expose a public wallet balance endpoint. Set Balance API path if Pathao provided one, or use the merchant portal.\";s:9:\"supported\";b:0;}', 1796442471),
('latafa-cache-courier.wallet.steadfast', 'a:4:{s:2:\"ok\";b:1;s:7:\"balance\";d:0;s:7:\"message\";s:16:\"Balance fetched.\";s:9:\"supported\";b:1;}', 1796442472),
('latafa-cache-pathao.access_token.8e6e80e7440a1b362760e5902d20e68c', 's:981:\"eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiI1NzAzMjUiLCJhdWQiOlsiNDk0MTAiXSwiZXhwIjoxODAzOTgzMzY3LCJuYmYiOjE3OTYyMDczNjcsImlhdCI6MTc5NjIwNzM2NywianRpIjoiNjdiYTQyODA3ZjQ1YmQwOTFlZDhlODk3NGU5YmU0MjJlOTBhYTc5MjNhYzM1MzQyN2MyNjI3NDEyMmQ0NTkyMyIsIm1lcmNoYW50X2lkIjoiV1pkUHp6MWxhSyIsInNjb3BlcyI6W119.ms0HRg7FXBQAspW5rl4_0QXy7LM91_SjxeIeaEsrrMXPtMJ76ftn4ORGvJGt6CjhTnQ0froCEciCfPaMqG7c_d0CyCZkhe4-SrRs9OinwwzhqtcQTD6XhT4cjJ9Z30MgajtrY6-I-qU0T31fbdk78Dza0c7MCCXajGCG7M46yufwtk91Ia53Y4zzdzhfoBqWtunxmyoSDpRMkEOaprPse9Dmv2-jDejhEL3BG_jNY_bw7J9d8fQp2ERUyKVS0lOm_3XQR76CGfzY5gOQS3A8QLBzBfjFbhKU1h6vYEjjNcDXVOq5TYhf3qbkvAEEH3m4EWLvSoT5cpiJd7-p1wCksr3LVUYxoGBQSUNEkqFH2xb1rjO4WyzitDTJFxPP55eEJEh99dNx0NtCKiABmUy6Zgi_ZkV8EKKh9dzI8PGIjgqYC1p19hT39pfitpR-wawodhkV86LPCq4QMDimvoJvKOUVLI9QMaxRrOq-hcEJTsjupkDIYCqBtSJLl-hQ8-Mn6J3hdw40-_2b2lUo1q0Ej2mpkFtlO-NJKgBNfPoL2cRMWVH5OSy3pBJhoacr-XQeXcSRXi9P9yuF-hL6dIhW6gObh4kW-CEbRmh8fHTc-k09q3y2iWjsWKXnQ_je_s4M7QxKWTvomJ_MAeOQSkDDPlGHgI9t7Edj9Pp-UQSwnbc\";', 1803983308),
('latafa-cache-pathao.access_token.8e6e80e7440a1b362760e5902d20e68c.refresh', 's:696:\"def5020069904de9a5c42693ec4b715ec8f6e1df0a9482c4395d81fc2b4e066d2c12e8a79b3774990443fb1e3c5adc612d221925bfa1dc89540fb8dd491b76bed505cf3bac760ec4ade1651cab2be80df681f7616416cfe1a26f68361cd31eed419267cc5061319ff6ed54d4e42f82378dedc58b5580c9e8012dd79a51588d5f501fce9a2f778d48108894a9adae42d28a50c0d0b93c509bd27baf2f82a70de66ffd4e048bdcaa6abd591e299a39f2ff73fa88d2a2ada3001b5115e00c29a8c51b7bba92736a219ad0bbeb7f7d999de7a67da54a47d4fd5af1c68fc8597d3e72dcf8a2e42244792c6d930aefcf8d7d909e5226821563a251391afcfb6b9a3f87714a68a9f90a6df7136b80719c8b3920cfb6607af53358f7f4ff161067c6e1369d3c17600a0f675fa48932667d1a41fe9915f6a4c0ab88aa576a0d3be75a173e4c4a5b600365e8b072be52a02b195dfbb0f4f3b0fc3ad3c9660151fb\";', 1798799368),
('latafa-cache-pathao.access_token.e58fdfcda0bda4143922135bb567b166', 's:972:\"eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIzIiwiYXVkIjpbIjI2NyJdLCJleHAiOjE4MDM5NzExNzEsIm5iZiI6MTc5NjE5NTE3MSwiaWF0IjoxNzk2MTk1MTcxLCJqdGkiOiJmZjFhODE4NWYxZDcxN2ViZTY5ZDJkYjE5OWVkNTY4ZDJkNTdmZjg2YzViYzcxZTRmNjJkYzUxNGU2MGZmZWYyIiwibWVyY2hhbnRfaWQiOiJPcG5lbDVhS0J6Iiwic2NvcGVzIjpbXX0.KX0sW2jQoVK58X_e1XWw1xmE6LvjJH34QGjWu59niTqdF9G2mnP7rBAH-gPl-yUWWwn__Ly5vGupiYPqvyXD4AUtTvNhNy_gZ53QFLMDpRu0XX3UaqEgcLGq6ipvk4v8ezpqvb4ngGunLGmHJM5WZ-UbLC9kXcS8WqdmztsoibXV1swE9V_wexjJI_3xc5b3uGS1gMw_8ngRbw5QUS96fO_cs6w8Xak8RtjlqtT9fCtbshDBocnVN8uhx2sgVahS4-MdYGqe7Wnq2vtyKAUZQsiy2LsX4h5D4ktJRmJ8bypCqnknUlhhOpkeVV1ZYN2lB5VvbYa8iY5OzfehCyKNiZS87iB0RyKRgrflZDkuR8UGFOw47wmH7gaBdXi-YLtkb_sYO02W1SPBz6jiI1KwFOrQkH1cINjDfxRVH1GCK67PW-CZRM4M_Uf9MKXlz-UPX5agdQUh2Bc6UPZuHYw7DIqLlYmopVVgpWDKpKizvMdCjf5jiRgJEIdv89ULpetNATsxjnNdfuYc2lvL0ikm9r3Y5Z2k0yLGC7BfJgy2RzeviuoqMO5qd97oyTh89bZUdhU8-lViMPZYbf3wkyVnDHBx9l3qCP_2tEn-hroFIlPMSlnTfSBHg83BVOgA2Wf4ZliDyo_FZbZ5xCNpoRv3GPw0pBBFpuDkCM94lznRvL0\";', 1803971112),
('latafa-cache-pathao.access_token.e58fdfcda0bda4143922135bb567b166.refresh', 's:686:\"def5020065a42048f39ed2c82e8e9fc7049dabd7e3624a13d8382145d271f2fe36aaeeb120cb359857082070cd88249ee2d1c01a7f16f9aea0905b90afe68be864f372ac77b7d29e66e523469ea3c98f767560f3ce7d0f9f567e5a3ed399aa678b6e1ce9f5dc5a52f46035a91ae630c668c614a2f8a6a21e02c89737f4b1fdd333d8195b0730caa24521f5282c0d77d5d2cac55e00831682a118425b306b28e1280d9023e0b210b02ee0752afa04d22102f2935a36102094479a6e443c006da3ce51c402187f28625bb6e081d6f340730dc88c30a4f8adb77336f4fd04b519187d43d97b610a284b4102f463315d06068b07e46c3f91e7f5ad6773f3485f5057ddaa12078fa9ce296884fab8ef3261d1ee7248e3a03d6e8f25cda4d2f0d968d5e28c3ccc7ef6f459ae0101316f700fbe7f3e1dfe06d7d056b5b6274813ad9741633f0372e5d3324d2170aa886d2f4773d0ea6e8a7a13ad\";', 1798787172),
('latafa-cache-settings.activity', 'a:0:{}', 1796445279),
('latafa-cache-settings.auth', 'a:2:{s:14:\"facebook_login\";b:1;s:12:\"google_login\";b:1;}', 1796452978),
('latafa-cache-settings.checkout', 'a:14:{s:13:\"cod_threshold\";i:10000;s:9:\"dhaka_fee\";i:80;s:18:\"free_delivery_over\";i:0;s:17:\"instruction_bkash\";s:56:\"Pay via bKash before dispatch. Instructions sent by SMS.\";s:16:\"instruction_card\";s:56:\"Visa / Mastercard. Confirmation required before packing.\";s:15:\"instruction_cod\";s:29:\"Pay when your parcel arrives.\";s:17:\"instruction_nagad\";s:56:\"Pay via Nagad before dispatch. Instructions sent by SMS.\";s:11:\"outside_fee\";i:150;s:9:\"pay_bkash\";b:1;s:8:\"pay_card\";b:1;s:7:\"pay_cod\";b:1;s:9:\"pay_nagad\";b:1;s:9:\"sla_dhaka\";s:29:\"2–3 days within Dhaka Metro\";s:11:\"sla_outside\";s:21:\"3–5 days nationwide\";}', 1796452861),
('latafa-cache-settings.courier_gateways', 'a:15:{s:16:\"default_provider\";s:6:\"pathao\";s:19:\"pathao.balance_path\";N;s:16:\"pathao.client_id\";s:10:\"l9av6rXaG1\";s:20:\"pathao.client_secret\";s:266:\"encrypted:eyJpdiI6Ik1hb0p0SnIrOXExcEptUDJwOWlVNWc9PSIsInZhbHVlIjoiZmVqczFIeGtOL0pERldqTFpaVjdWbjdjM0ozV3FrMXMwblJmQVZweWJXR0o0VFhlbUowVXg0ZThRMXNDemI4cSIsIm1hYyI6IjlhNzM4YjNjNGFkMzI0ZmQzYmJmY2RmMTRjYjdkNzU2NzJmYzM4YTU3MzJiNjE2ZWNiYmI0MTJkODY5ZjVmODEiLCJ0YWciOiIifQ==\";s:21:\"pathao.default_weight\";d:0.5;s:20:\"pathao.delivery_type\";i:48;s:14:\"pathao.enabled\";b:1;s:18:\"pathao.environment\";s:4:\"live\";s:15:\"pathao.password\";s:210:\"encrypted:eyJpdiI6Im16ZFhtSk5qSkJTNzlsU3h6Ym91UWc9PSIsInZhbHVlIjoiUGFGM3k1YU9EZlBhdS9pS2RKRTArQT09IiwibWFjIjoiNWZmZDJiODM3ZTcyMjZkZjYyYzQ4MWMxOWFkZTQyNDg2ZmViYTgzOTBlOTk1NTM3NDg5MGQ0MWI1ZDk0Y2FiYyIsInRhZyI6IiJ9\";s:15:\"pathao.store_id\";N;s:15:\"pathao.username\";s:23:\"latafa.com.bd@gmail.com\";s:17:\"steadfast.api_key\";s:266:\"encrypted:eyJpdiI6InBpaXVjYnVTUytvSk5aalhObUI5ZGc9PSIsInZhbHVlIjoiZFJDdnk5alArYmZHek9BWm9aNDllWWRHTW5hZmw0UUxlRk1TaDZQaGdlMlV4eGFMM2lqMkpFbXVjV0tIcDJJRiIsIm1hYyI6IjZmYzIzNmEzNGNhNzNhZGE3Mjc4NDQwNjg1ZTA3ZjM4OTFiZDA3ZGZiZjc3YjBmYjZiOTExNWZjNjc4NzQ0ZTQiLCJ0YWciOiIifQ==\";s:23:\"steadfast.delivery_type\";i:0;s:17:\"steadfast.enabled\";b:1;s:20:\"steadfast.secret_key\";s:238:\"encrypted:eyJpdiI6ImpteXlFL0pUa3VKZHVIVmRhV01Mbnc9PSIsInZhbHVlIjoiRHR3bVI1MzhYdkY3NEs5TG9QZC9Jenh4SVl0VTljbnNtZXBTWi9lcXFKMD0iLCJtYWMiOiJmZTE3ODc1MjhlZDhmOGVkNTY3ZGZhZmRmNTJjNGQ5NDBiYmQyNDJjYjMyZDBkODA2ZjY3YTA0NjlmZDExM2E5IiwidGFnIjoiIn0=\";}', 1796441921),
('latafa-cache-settings.delivery', 'a:1:{s:14:\"low_wallet_bdt\";i:500;}', 1796441931),
('latafa-cache-settings.general', 'a:14:{s:12:\"announcement\";s:52:\"Complimentary atelier consultation on festive orders\";s:20:\"announcement_enabled\";b:1;s:10:\"brand_name\";s:6:\"LATAFA\";s:9:\"copyright\";s:36:\"© 2026 Latafa. All rights reserved.\";s:5:\"email\";s:16:\"hello@latafa.com\";s:8:\"facebook\";s:27:\"https://facebook.com/latafa\";s:7:\"favicon\";N;s:5:\"hours\";s:33:\"Sat–Thu · 11:00 AM – 7:00 PM\";s:9:\"instagram\";s:28:\"https://instagram.com/latafa\";s:4:\"logo\";N;s:11:\"maintenance\";b:0;s:5:\"menus\";a:6:{i:0;a:3:{s:3:\"url\";s:11:\"/size-guide\";s:5:\"label\";s:10:\"Size Guide\";s:8:\"location\";s:6:\"footer\";}i:1;a:3:{s:3:\"url\";s:4:\"/faq\";s:5:\"label\";s:3:\"FAQ\";s:8:\"location\";s:6:\"footer\";}i:2;a:3:{s:3:\"url\";s:12:\"/track-order\";s:5:\"label\";s:11:\"Track Order\";s:8:\"location\";s:6:\"footer\";}i:3;a:3:{s:3:\"url\";s:6:\"/about\";s:5:\"label\";s:5:\"About\";s:8:\"location\";s:6:\"footer\";}i:4;a:3:{s:3:\"url\";s:8:\"/contact\";s:5:\"label\";s:7:\"Contact\";s:8:\"location\";s:6:\"footer\";}i:5;a:3:{s:3:\"url\";s:20:\"/edits/eid-moonlight\";s:5:\"label\";s:13:\"Eid Moonlight\";s:8:\"location\";s:6:\"header\";}}s:5:\"phone\";s:16:\"+880 9611-900000\";s:8:\"whatsapp\";s:13:\"8801700000000\";}', 1796452924),
('latafa-cache-settings.mail', 'a:4:{s:12:\"from_address\";s:16:\"hello@latafa.com\";s:9:\"from_name\";s:6:\"Latafa\";s:8:\"reply_to\";s:0:\"\";s:17:\"staff_alert_email\";s:16:\"hello@latafa.com\";}', 1796452924),
('latafa-cache-settings.navigation', 'a:0:{}', 1796452978),
('latafa-cache-settings.notifications', 'a:4:{s:16:\"notify_cancelled\";s:42:\"Your order {{order_number}} was cancelled.\";s:16:\"notify_delivered\";s:53:\"Your order {{order_number}} was delivered. Thank you.\";s:19:\"notify_order_placed\";s:53:\"Your Latafa order {{order_number}} has been received.\";s:14:\"notify_shipped\";s:42:\"Your order {{order_number}} is on the way.\";}', 1796445248),
('latafa-cache-settings.seo', 'a:14:{s:22:\"bing_site_verification\";s:0:\"\";s:12:\"body_scripts\";s:25:\"<!-- demo body script -->\";s:17:\"boost_capi_tested\";b:0;s:23:\"boost_catalog_connected\";b:0;s:21:\"boost_domain_verified\";b:1;s:21:\"boost_pixel_installed\";b:1;s:14:\"capi_test_code\";s:9:\"TEST12345\";s:10:\"capi_token\";s:0:\"\";s:20:\"catalog_feed_enabled\";b:1;s:10:\"default_og\";N;s:24:\"google_site_verification\";s:0:\"\";s:12:\"head_scripts\";s:25:\"<!-- demo head script -->\";s:8:\"pixel_id\";s:15:\"000000000000000\";s:6:\"robots\";s:65:\"User-agent: *\nAllow: /\nSitemap: http://localhost:8000/sitemap.xml\";}', 1796452978),
('latafa-cache-settings.sitemap', 'a:0:{}', 1796442126),
('latafa-cache-settings.storage', 'a:0:{}', 1796445224);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_bn` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `banner_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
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
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `name_bn`, `slug`, `description`, `description_bn`, `image`, `banner_image`, `sort_order`, `is_active`, `show_in_nav`, `show_on_home`, `collection_settings`, `meta_title`, `meta_title_bn`, `meta_description`, `meta_description_bn`, `og_image`, `created_at`, `updated_at`, `robots_index`, `robots_follow`, `canonical_url`) VALUES
(2, 'Chiffon Luxe', NULL, 'chiffon-luxe', 'Fluid chiffon silhouettes with restrained embroidery and soft movement for evening and festive wear.', NULL, '/images/lookbook/chiffon-luxe.webp', '/images/lookbook/chiffon-luxe.webp', 2, 1, 1, 1, '{\"filters\": [\"price\", \"fabric\", \"stitching\", \"size\", \"tag\"], \"promo_url\": \"/contact\", \"promo_text\": \"Complimentary fabric video on request\", \"empty_state\": \"This edit is being refreshed. Browse bestsellers meanwhile.\", \"default_sort\": \"newest\"}', 'Chiffon Luxe | Latafa', NULL, 'Shop Chiffon Luxe at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.', NULL, '/images/lookbook/chiffon-luxe.webp', '2026-11-27 00:57:56', '2026-11-27 00:57:57', 1, 1, NULL),
(3, 'Ready-to-Wear', NULL, 'ready-to-wear', 'Pret silhouettes tailored for immediate wear—clean lines, considered proportions, quiet luxury.', NULL, '/images/lookbook/ready-to-wear.webp', '/images/lookbook/ready-to-wear.webp', 3, 1, 1, 1, '{\"filters\": [\"price\", \"fabric\", \"stitching\", \"size\", \"tag\"], \"promo_url\": \"/contact\", \"promo_text\": \"Complimentary fabric video on request\", \"empty_state\": \"This edit is being refreshed. Browse bestsellers meanwhile.\", \"default_sort\": \"newest\"}', 'Ready-to-Wear | Latafa', NULL, 'Shop Ready-to-Wear at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.', NULL, '/images/lookbook/ready-to-wear.webp', '2026-11-27 00:57:56', '2026-11-27 00:57:57', 1, 1, NULL),
(4, 'Festive Edit', NULL, 'festive-edit', 'Celebratory pieces with antique gold accents, refined embellishment, and heirloom-ready fabrics.', NULL, '/images/lookbook/festive-edit.webp', '/images/lookbook/festive-edit.webp', 4, 1, 1, 1, '{\"filters\": [\"price\", \"fabric\", \"stitching\", \"size\", \"tag\"], \"promo_url\": \"/contact\", \"promo_text\": \"Complimentary fabric video on request\", \"empty_state\": \"This edit is being refreshed. Browse bestsellers meanwhile.\", \"default_sort\": \"newest\"}', 'Festive Edit | Latafa', NULL, 'Shop Festive Edit at Latafa — quiet luxury Pakistani ethnic wear in Bangladesh.', NULL, '/images/lookbook/festive-edit.webp', '2026-11-27 00:57:56', '2026-11-27 00:57:57', 1, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `collections`
--

CREATE TABLE `collections` (
  `id` bigint UNSIGNED NOT NULL,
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
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `collections`
--

INSERT INTO `collections` (`id`, `name`, `name_bn`, `slug`, `description`, `description_bn`, `hero_image`, `is_published`, `starts_at`, `ends_at`, `meta_title`, `meta_title_bn`, `meta_description`, `meta_description_bn`, `created_at`, `updated_at`, `robots_index`, `robots_follow`, `canonical_url`) VALUES
(1, 'Eid Moonlight', NULL, 'eid-moonlight', 'Festive chiffon and tissue for evening gatherings.', NULL, '/images/lookbook/festive-edit.webp', 1, '2026-11-20 03:39:24', '2026-12-27 03:39:24', 'Eid Moonlight Edit', NULL, 'Latafa festive edit for Eid.', NULL, '2026-11-27 00:57:57', '2026-11-27 03:39:24', 1, 1, NULL),
(2, 'Dhaka Summer Lawn', NULL, 'dhaka-summer-lawn', 'Breathable lawn for humid days.', NULL, '/images/lookbook/unstitched-lawn.webp', 1, NULL, NULL, 'Dhaka Summer Lawn', NULL, NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57', 1, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `collection_product`
--

CREATE TABLE `collection_product` (
  `id` bigint UNSIGNED NOT NULL,
  `collection_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `collection_product`
--

INSERT INTO `collection_product` (`id`, `collection_id`, `product_id`, `sort_order`) VALUES
(1, 1, 4, 1),
(2, 1, 5, 2),
(3, 1, 9, 3),
(4, 1, 10, 4);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` bigint UNSIGNED NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'contact',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `matched_order_id` bigint UNSIGNED DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `opened_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `last_reply_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `type`, `name`, `contact`, `email`, `phone`, `user_id`, `order_id`, `matched_order_id`, `message`, `status`, `assigned_to`, `opened_at`, `closed_at`, `last_reply_at`, `created_at`, `updated_at`) VALUES
(1, 'contact', 'Ayesha Rahman', '01711112222', NULL, '01711112222', NULL, NULL, NULL, 'Can I get a fabric video for Noor Garden Lawn?', 'new', NULL, NULL, NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(2, 'contact', 'Nusrat Jahan', 'hello@example.com', 'hello@example.com', NULL, NULL, 'LTF-DEMO-1004', 4, 'Where is my order LTF-DEMO-1004?', 'open', NULL, NULL, NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(3, 'contact', 'Farhana Islam', '01933334444', NULL, '01933334444', NULL, NULL, NULL, 'Do you stitch gharara with custom length?', 'closed', NULL, NULL, NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(4, 'wholesale', 'Shibli Raihan', 'shibli.raihan.bangli@gmail.com', 'shibli.raihan.bangli@gmail.com', NULL, NULL, NULL, NULL, 'Shibli Raihan', 'new', NULL, NULL, NULL, NULL, '2026-11-29 04:08:15', '2026-11-29 04:08:15');

-- --------------------------------------------------------

--
-- Table structure for table `contact_message_replies`
--

CREATE TABLE `contact_message_replies` (
  `id` bigint UNSIGNED NOT NULL,
  `contact_message_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `value` int UNSIGNED NOT NULL,
  `min_subtotal` int UNSIGNED NOT NULL DEFAULT '0',
  `max_uses` int UNSIGNED DEFAULT NULL,
  `used_count` int UNSIGNED NOT NULL DEFAULT '0',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `show_on_checkout` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `type`, `value`, `min_subtotal`, `max_uses`, `used_count`, `starts_at`, `ends_at`, `is_active`, `show_on_checkout`, `created_at`, `updated_at`) VALUES
(1, 'LATAFA10', 'percent', 10, 0, NULL, 0, NULL, NULL, 1, 0, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(2, 'EID500', 'fixed', 500, 3000, 100, 0, '2026-11-26 03:39:24', '2026-12-27 03:39:24', 1, 0, '2026-11-27 00:57:57', '2026-11-27 03:39:24'),
(3, 'EXPIRED', 'percent', 20, 0, NULL, 0, NULL, '2026-11-17 03:39:24', 0, 0, '2026-11-27 00:57:57', '2026-11-27 03:39:24');

-- --------------------------------------------------------

--
-- Table structure for table `fabrics`
--

CREATE TABLE `fabrics` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fabrics`
--

INSERT INTO `fabrics` (`id`, `name`, `slug`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Premium Lawn', 'premium-lawn', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(2, 'Voil Lawn', 'voil-lawn', 2, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(3, 'Cambric Lawn', 'cambric-lawn', 3, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(4, 'Pure Chiffon', 'pure-chiffon', 4, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(5, 'Silk Chiffon', 'silk-chiffon', 5, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(6, 'Cotton Silk', 'cotton-silk', 6, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(7, 'Linen Blend', 'linen-blend', 7, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(8, 'Khaddar', 'khaddar', 8, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(9, 'Tissue Silk', 'tissue-silk', 9, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(10, 'Organza', 'organza', 10, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(11, 'Banarsi Silk', 'banarsi-silk', 11, '2026-11-27 00:57:56', '2026-11-27 00:57:56');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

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
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `measurements`
--

CREATE TABLE `measurements` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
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
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `measurements`
--

INSERT INTO `measurements` (`id`, `user_id`, `profile_name`, `chest`, `waist`, `hip`, `kameez_length`, `sleeve_length`, `shoulder`, `armhole`, `trouser_length`, `unit`, `created_at`, `updated_at`) VALUES
(1, 4, 'Primary', 34.0, 28.0, 36.0, 37.0, 18.5, 14.0, 16.0, 38.0, 'inch', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(2, 5, 'Primary', 35.0, 29.0, 37.0, 37.0, 18.5, 14.0, 16.0, 38.0, 'inch', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(3, 6, 'Primary', 36.0, 30.0, 38.0, 37.0, 18.5, 14.0, 16.0, 38.0, 'inch', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(4, 7, 'Primary', 37.0, 31.0, 39.0, 37.0, 18.5, 14.0, 16.0, 38.0, 'inch', '2026-11-27 00:57:57', '2026-11-27 00:57:57');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_27_120000_create_categories_table', 1),
(5, '2026_11_27_120100_create_products_table', 1),
(6, '2026_11_27_140000_add_phone_to_users_table', 1),
(7, '2026_11_27_140100_create_orders_table', 1),
(8, '2026_11_27_140200_create_addresses_table', 1),
(9, '2026_11_27_140300_create_measurements_table', 1),
(10, '2026_11_27_160000_unified_dynamic_schema', 1),
(11, '2026_11_27_170000_add_primary_image_alt_to_products', 1),
(12, '2026_11_27_180000_create_stock_alerts_table', 1),
(13, '2026_11_27_200000_add_catalog_fields_to_products', 1),
(14, '2026_11_29_111600_add_order_advance_and_product_cost_margin', 2),
(15, '2026_11_29_121500_add_bilingual_fields_to_catalog', 3),
(16, '2026_12_01_160000_add_courier_gateway_fields_to_orders', 4),
(17, '2026_12_02_005725_create_staff_roles_table', 4),
(18, '2026_12_02_011153_add_show_on_checkout_to_coupons_table', 4),
(19, '2026_12_02_011304_encrypt_stored_capi_token', 4),
(20, '2026_12_02_011540_add_inventory_integrity_fields', 4),
(21, '2026_12_02_073915_upgrade_stock_alerts_for_work_queue', 4),
(22, '2026_12_02_074605_add_cod_settlement_fields_to_orders', 4),
(23, '2026_12_02_075233_create_notifications_table', 4),
(24, '2026_12_02_075234_upgrade_contact_messages_for_inbox', 4),
(25, '2026_12_02_075235_create_contact_message_replies_table', 4),
(26, '2026_12_02_080155_upgrade_activity_logs_for_audit', 4),
(27, '2026_12_02_080911_add_staff_management_fields_to_users', 4),
(28, '2026_12_02_082038_add_type_to_page_sections', 4),
(29, '2026_12_02_083719_create_stored_files_table', 4),
(30, '2026_12_02_085549_create_not_found_hits_table', 4),
(31, '2026_12_05_100000_add_phase2_seo_fields', 5);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint UNSIGNED NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `not_found_hits`
--

CREATE TABLE `not_found_hits` (
  `id` bigint UNSIGNED NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hits` int UNSIGNED NOT NULL DEFAULT '1',
  `last_referer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_hit_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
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
  `subtotal_bdt` int UNSIGNED NOT NULL,
  `shipping_bdt` int UNSIGNED NOT NULL,
  `discount_bdt` int UNSIGNED NOT NULL DEFAULT '0',
  `total_bdt` int UNSIGNED NOT NULL,
  `advance_bdt` int UNSIGNED NOT NULL DEFAULT '0',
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
  `delivery_fee_bdt` int UNSIGNED DEFAULT NULL,
  `courier_raw` json DEFAULT NULL,
  `courier_synced_at` timestamp NULL DEFAULT NULL,
  `cod_settled_at` timestamp NULL DEFAULT NULL,
  `cod_settled_amount_bdt` int UNSIGNED DEFAULT NULL,
  `cod_settlement_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cod_settled_by` bigint UNSIGNED DEFAULT NULL,
  `staff_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `number`, `customer_name`, `phone`, `email`, `district`, `is_dhaka_metro`, `address`, `delivery_note`, `payment_method`, `payment_status`, `payment_reference`, `promo_code`, `coupon_released_at`, `subtotal_bdt`, `shipping_bdt`, `discount_bdt`, `total_bdt`, `advance_bdt`, `status`, `stock_deducted_at`, `stock_released_at`, `quality_checked_at`, `handed_to_courier_at`, `delivered_at`, `courier_tracking_url`, `courier_name`, `courier_tracking_number`, `courier_provider`, `consignment_id`, `courier_status`, `delivery_fee_bdt`, `courier_raw`, `courier_synced_at`, `cod_settled_at`, `cod_settled_amount_bdt`, `cod_settlement_reference`, `cod_settled_by`, `staff_notes`, `created_at`, `updated_at`) VALUES
(1, 4, 'LTF-DEMO-1001', 'Ayesha Rahman', '01711112222', 'ayesha@example.com', 'Dhaka Metro - Dhanmondi / Mohammadpur', 1, 'Demo address 0', NULL, 'cod', 'unpaid', NULL, NULL, NULL, 2850, 80, 0, 2930, 0, 'pending_confirmation', '2026-11-21 03:39:24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Demo order for pending_confirmation', '2026-11-21 03:39:24', '2026-11-27 03:39:24'),
(2, 5, 'LTF-DEMO-1002', 'Nusrat Jahan', '01822223333', 'nusrat@example.com', 'Sylhet', 0, 'Demo address 1', NULL, 'bkash', 'unpaid', NULL, 'LATAFA10', NULL, 3200, 150, 320, 3030, 0, 'processing', '2026-11-22 03:39:24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Demo order for processing', '2026-11-22 03:39:24', '2026-11-27 03:39:24'),
(3, 6, 'LTF-DEMO-1003', 'Farhana Islam', '01933334444', 'farhana@example.com', 'Dhaka Metro - Dhanmondi / Mohammadpur', 1, 'Demo address 2', NULL, 'nagad', 'unpaid', NULL, NULL, NULL, 2450, 80, 0, 2530, 0, 'quality_checked', '2026-11-23 03:39:24', NULL, '2026-11-25 03:39:24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Demo order for quality_checked', '2026-11-23 03:39:24', '2026-11-27 03:39:24'),
(4, 7, 'LTF-DEMO-1004', 'Sadia Chowdhury', '01644445555', 'sadia@example.com', 'Sylhet', 0, 'Demo address 3', NULL, 'card', 'paid', NULL, NULL, NULL, 6800, 150, 0, 6950, 0, 'shipped', '2026-11-24 03:39:24', NULL, '2026-11-25 03:39:24', '2026-11-26 03:39:24', NULL, 'https://example.com/track/PTH3', 'Pathao Parcel', 'PTH39988', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Demo order for shipped', '2026-11-24 03:39:24', '2026-11-27 03:39:24'),
(5, 4, 'LTF-DEMO-1005', 'Ayesha Rahman', '01711112222', 'ayesha@example.com', 'Dhaka Metro - Dhanmondi / Mohammadpur', 1, 'Demo address 4', NULL, 'cod', 'paid', 'TRX-DEMO-4', NULL, NULL, 7400, 80, 0, 7480, 0, 'delivered', '2026-11-25 03:39:24', NULL, '2026-11-25 03:39:24', '2026-11-26 03:39:24', '2026-11-27 03:39:24', 'https://example.com/track/PTH4', 'Pathao Parcel', 'PTH49988', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Demo order for delivered', '2026-11-25 03:39:24', '2026-11-27 03:39:24'),
(6, 5, 'LTF-DEMO-1006', 'Nusrat Jahan', '01822223333', 'nusrat@example.com', 'Sylhet', 0, 'Demo address 5', NULL, 'bkash', 'unpaid', NULL, NULL, NULL, 4500, 150, 0, 4650, 0, 'cancelled', '2026-11-26 03:39:24', '2026-11-27 03:39:24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Demo order for cancelled', '2026-11-26 03:39:24', '2026-11-27 03:39:24');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED DEFAULT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stitching` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unstitched',
  `size` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_price_bdt` int UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `restocked_qty` int UNSIGNED NOT NULL DEFAULT '0',
  `damaged_qty` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `product_slug`, `image`, `stitching`, `size`, `unit_price_bdt`, `quantity`, `restocked_qty`, `damaged_qty`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Noor Garden Lawn', 'noor-garden-lawn', '/images/products/noor-garden-front.webp', 'unstitched', NULL, 2850, 1, 0, 0, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(2, 2, NULL, 'Saffron Meadow', 'saffron-meadow', '/images/products/saffron-meadow-front.webp', 'stitched', 'M', 3200, 1, 0, 0, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(3, 3, NULL, 'Ivory Darya', 'ivory-darya', '/images/products/ivory-darya-front.webp', 'unstitched', NULL, 2450, 1, 0, 0, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(4, 4, 4, 'Moonlit Chiffon', 'moonlit-chiffon', '/images/products/moonlit-chiffon-front.webp', 'stitched', 'M', 6800, 1, 0, 0, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(5, 5, 5, 'Amber Veil', 'amber-veil', '/images/products/amber-veil-front.webp', 'unstitched', NULL, 7400, 1, 0, 0, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(6, 6, 6, 'Karachi Kurta Set', 'karachi-kurta-set', '/images/products/karachi-kurta-front.webp', 'unstitched', NULL, 4500, 1, 0, 0, '2026-11-27 00:57:57', '2026-11-27 00:57:57');

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` bigint UNSIGNED NOT NULL,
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
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `slug`, `title`, `title_bn`, `is_published`, `meta_title`, `meta_title_bn`, `meta_description`, `meta_description_bn`, `og_image`, `created_at`, `updated_at`, `robots_index`, `robots_follow`, `canonical_url`) VALUES
(1, 'home', 'Home', NULL, 1, 'Home', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(2, 'about', 'About Latafa', NULL, 1, 'About Latafa', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(3, 'contact', 'Contact', NULL, 1, 'Contact', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(4, 'size-guide', 'Size Guide', NULL, 1, 'Size Guide', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(5, 'faq', 'FAQ', NULL, 1, 'FAQ', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(6, 'policy-delivery-returns', 'Delivery & Returns', NULL, 1, 'Delivery & Returns', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(7, 'policy-privacy', 'Privacy Policy', NULL, 1, 'Privacy Policy', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL),
(8, 'policy-terms', 'Terms & Conditions', NULL, 1, 'Terms & Conditions', NULL, NULL, NULL, NULL, '2026-11-27 00:57:56', '2026-11-27 00:57:56', 1, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `page_sections`
--

CREATE TABLE `page_sections` (
  `id` bigint UNSIGNED NOT NULL,
  `page_id` bigint UNSIGNED NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `content` json DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `page_sections`
--

INSERT INTO `page_sections` (`id`, `page_id`, `key`, `type`, `sort_order`, `content`, `is_visible`, `created_at`, `updated_at`) VALUES
(1, 1, 'hero', 'hero', 1, '{\"image\": \"/images/lookbook/hero.webp\", \"title\": \"LATAFA\", \"cta_url\": \"/collections/festive-edit\", \"eyebrow\": \"Pakistani Atelier · Est. Quiet Luxury\", \"subtitle\": \"Editorial ethnic wear and pret—warm, tactile, and made for considered dressing.\", \"cta_label\": \"Explore the Edit\"}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(2, 1, 'lookbook', 'lookbook', 2, '{\"title\": \"Lookbook\", \"subtitle\": \"Muted vertical studies of drape, texture, and light.\"}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(3, 2, 'manifesto', 'manifesto', 0, '{\"body\": \"Latafa brings authentic Pakistani craftsmanship and accessible luxury—starting from BDT 1,500+—to Bangladeshi women.\", \"title\": \"Quiet luxury, rooted in craft.\", \"eyebrow\": \"Our Manifesto\"}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(4, 3, 'intro', 'intro', 0, '{\"body\": \"Ask for real fabric videos, stitching advice, or order help.\", \"title\": \"We’re here before you buy—and after.\", \"eyebrow\": \"Concierge\"}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(5, 5, 'items', 'items', 0, '{\"items\": [{\"a\": \"Yes, Cash on Delivery is available across Bangladesh.\", \"q\": \"Do you offer COD?\"}, {\"a\": \"Many pieces offer custom stitching with size selection at checkout.\", \"q\": \"Can I get custom stitching?\"}]}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(6, 6, 'body', 'body', 0, '{\"sections\": [{\"id\": \"shipping-rates\", \"body\": \"Dhaka Metro BDT 80. Outside Dhaka Metro BDT 150.\", \"heading\": \"Shipping Rates\"}, {\"id\": \"cod\", \"body\": \"COD available nationwide with call/SMS confirmation for high-value orders.\", \"heading\": \"Cash on Delivery\"}, {\"id\": \"open-box\", \"body\": \"Inspect with courier present; refuse defects and contact concierge within 24 hours.\", \"heading\": \"Open-Box Inspection\"}, {\"id\": \"exchanges\", \"body\": \"Ready-to-wear size exchanges within 7 days if unused with tags.\", \"heading\": \"Exchanges\"}, {\"id\": \"returns\", \"body\": \"We accept returns. Unstitched and ready-to-wear pieces can be returned within 7 days if unused with tags. Custom-stitched pieces can also be returned when there is a clear size or atelier issue; contact us within 48 hours of delivery.\", \"body_bn\": \"আমরা রিটার্ন নিই। আনস্টিচড ও রেডি-টু-ওয়্যার পিস ট্যাগসহ অব্যবহৃত অবস্থায় ৭ দিনের মধ্যে ফেরত দেওয়া যায়। কাস্টম-স্টিচড পিসে সাইজ বা অ্যাটেলিয়ে সমস্যা থাকলে ডেলিভারির ৪৮ ঘণ্টার মধ্যে যোগাযোগ করলে রিটার্ন নেওয়া হয়।\", \"heading\": \"Returns\"}]}', 1, '2026-11-27 00:57:56', '2026-11-29 04:13:51'),
(7, 7, 'body', 'body', 0, '{\"sections\": [{\"id\": \"collect\", \"body\": \"Name, phone, address, and order details for fulfilment.\", \"heading\": \"Information We Collect\"}, {\"id\": \"use\", \"body\": \"Fulfilment, concierge, and service messages.\", \"heading\": \"How We Use Data\"}, {\"id\": \"sharing\", \"body\": \"Only with couriers/payment partners as needed. We do not sell data.\", \"heading\": \"Sharing\"}, {\"id\": \"rights\", \"body\": \"Request access or deletion via hello@latafa.com.\", \"heading\": \"Your Rights\"}]}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(8, 8, 'body', 'body', 0, '{\"sections\": [{\"id\": \"orders\", \"body\": \"Placing an order is an offer to purchase.\", \"heading\": \"Orders\"}, {\"id\": \"stitching\", \"body\": \"Confirmed custom pieces are made-to-order.\", \"heading\": \"Custom Stitching\"}, {\"id\": \"pricing\", \"body\": \"Prices are in BDT and may change before confirmation.\", \"heading\": \"Pricing\"}, {\"id\": \"liability\", \"body\": \"Liability is limited to order value.\", \"heading\": \"Liability\"}]}', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(9, 2, 'block_edit', 'block_edit', 0, '{\"body\": \"From breathable lawn for Dhaka summers to festive chiffon for celebrations.\", \"image\": \"/images/lookbook/chiffon-luxe.webp\", \"title\": \"Designed for Bangladesh, sourced with intention\", \"eyebrow\": \"The Edit\"}', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(10, 2, 'block_craft', 'block_craft', 0, '{\"body\": \"Colour fidelity, stitch integrity, and finish checked before dispatch.\", \"image\": \"/images/lookbook/lookbook-1.webp\", \"title\": \"Verified before it leaves us\", \"eyebrow\": \"Craftsmanship & Fabric\"}', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(11, 2, 'cta', 'cta', 0, '{\"body\": \"Prefer a fabric drape video before you buy? WhatsApp concierge is ready.\", \"title\": \"An atelier you can message\", \"cta_url\": \"/contact\", \"cta_label\": \"Meet Concierge\"}', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(12, 4, 'intro', 'intro', 0, '{\"body\": \"Use our standard chart or save custom measurements for atelier stitching.\", \"title\": \"Size Guide & Custom Stitching\", \"eyebrow\": \"Atelier Fit\"}', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint UNSIGNED NOT NULL,
  `category_id` bigint UNSIGNED NOT NULL,
  `fabric_id` bigint UNSIGNED DEFAULT NULL,
  `size_chart_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fabric` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtitle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtitle_bn` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_bdt` int UNSIGNED NOT NULL,
  `cost_bdt` int UNSIGNED DEFAULT NULL,
  `profit_margin_percent` decimal(8,2) DEFAULT NULL,
  `compare_at_bdt` int UNSIGNED DEFAULT NULL,
  `stitched_price_bdt` int UNSIGNED DEFAULT NULL,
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
  `stock_qty` int UNSIGNED NOT NULL DEFAULT '0',
  `low_stock_threshold` int UNSIGNED NOT NULL DEFAULT '5',
  `track_inventory` tinyint(1) NOT NULL DEFAULT '1',
  `enabled_sizes` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `robots_index` tinyint(1) NOT NULL DEFAULT '1',
  `robots_follow` tinyint(1) NOT NULL DEFAULT '1',
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `fabric_id`, `size_chart_id`, `name`, `name_bn`, `slug`, `fabric`, `subtitle`, `subtitle_bn`, `price_bdt`, `cost_bdt`, `profit_margin_percent`, `compare_at_bdt`, `stitched_price_bdt`, `sku`, `status`, `is_featured`, `is_bestseller`, `is_new`, `is_stitched_available`, `is_unstitched_available`, `primary_image`, `cover_image`, `primary_image_alt`, `primary_image_alt_bn`, `hover_image`, `gallery`, `video_url`, `catalog_pdf`, `catalog_images`, `description`, `description_bn`, `care`, `care_bn`, `measurements`, `measurements_bn`, `meta_title`, `meta_title_bn`, `meta_description`, `meta_description_bn`, `og_image`, `published_at`, `in_stock`, `stock_qty`, `low_stock_threshold`, `track_inventory`, `enabled_sizes`, `created_at`, `updated_at`, `deleted_at`, `robots_index`, `robots_follow`, `canonical_url`) VALUES
(4, 2, 4, 1, 'Moonlit Chiffon', NULL, 'moonlit-chiffon', 'Pure Chiffon', 'Sheer layers · Soft gold thread', NULL, 6800, NULL, NULL, 7820, 9800, 'LTF-CL-001', 'published', 1, 1, 0, 1, 1, '/images/products/moonlit-chiffon-front.webp', '/images/products/moonlit-chiffon-front.webp', 'Moonlit Chiffon — Latafa ethnic wear', NULL, '/images/products/moonlit-chiffon-detail.webp', '[\"/images/products/moonlit-chiffon-front.webp\", \"/images/products/moonlit-chiffon-detail.webp\", \"/images/products/moonlit-chiffon-alt.webp\"]', NULL, 'catalogs/LTF-CL-001-moonlit-chiffon-20261127093925.pdf', '[\"/images/products/moonlit-chiffon-front.webp\", \"/images/products/moonlit-chiffon-detail.webp\", \"/images/products/moonlit-chiffon-alt.webp\"]', 'Moonlit Chiffon is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, 'Moonlit Chiffon | Latafa', NULL, 'Moonlit Chiffon is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, '/images/products/moonlit-chiffon-front.webp', '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:25', NULL, 1, 1, NULL),
(5, 2, 5, 1, 'Amber Veil', NULL, 'amber-veil', 'Silk Chiffon', 'Warm amber wash · Festive drape', NULL, 7400, NULL, NULL, NULL, 10500, 'LTF-CL-002', 'published', 0, 0, 0, 1, 1, '/images/products/amber-veil-front.webp', '/images/products/amber-veil-front.webp', 'Amber Veil — Latafa', NULL, '/images/products/amber-veil-detail.webp', '[\"/images/products/amber-veil-front.webp\", \"/images/products/amber-veil-detail.webp\", \"/images/products/amber-veil-alt.webp\"]', NULL, 'catalogs/LTF-CL-002-amber-veil-20261127093925.pdf', '[\"/images/products/amber-veil-front.webp\", \"/images/products/amber-veil-detail.webp\", \"/images/products/amber-veil-alt.webp\"]', 'Amber Veil is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:25', NULL, 1, 1, NULL),
(6, 3, 6, 1, 'Karachi Kurta Set', NULL, 'karachi-kurta-set', 'Cotton Silk', 'Ready-to-wear · Relaxed fit', NULL, 4500, NULL, NULL, NULL, NULL, 'LTF-RT-001', 'published', 0, 0, 0, 0, 1, '/images/products/karachi-kurta-front.webp', '/images/products/karachi-kurta-front.webp', 'Karachi Kurta Set — Latafa', NULL, '/images/products/karachi-kurta-detail.webp', '[\"/images/products/karachi-kurta-front.webp\", \"/images/products/karachi-kurta-detail.webp\", \"/images/products/karachi-kurta-alt.webp\"]', NULL, 'catalogs/LTF-RT-001-karachi-kurta-set-20261127093926.pdf', '[\"/images/products/karachi-kurta-front.webp\", \"/images/products/karachi-kurta-detail.webp\", \"/images/products/karachi-kurta-alt.webp\"]', 'Karachi Kurta Set is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:26', NULL, 1, 1, NULL),
(7, 3, 7, 1, 'Lahore Linen Co-ord', NULL, 'lahore-linen-coord', 'Linen Blend', 'Two-piece · Tailored ease', NULL, 5200, NULL, NULL, NULL, NULL, 'LTF-RT-002', 'published', 0, 0, 0, 0, 1, '/images/products/lahore-linen-front.webp', '/images/products/lahore-linen-front.webp', 'Lahore Linen Co-ord — Latafa', NULL, '/images/products/lahore-linen-detail.webp', '[\"/images/products/lahore-linen-front.webp\", \"/images/products/lahore-linen-detail.webp\", \"/images/products/lahore-linen-alt.webp\"]', NULL, 'catalogs/LTF-RT-002-lahore-linen-co-ord-20261127093926.pdf', '[\"/images/products/lahore-linen-front.webp\", \"/images/products/lahore-linen-detail.webp\", \"/images/products/lahore-linen-alt.webp\"]', 'Lahore Linen Co-ord is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:26', NULL, 1, 1, NULL),
(8, 3, 8, 1, 'Quiet Ivory Pret', NULL, 'quiet-ivory-pret', 'Khaddar', 'Winter pret · Minimal embroidery', NULL, 3900, NULL, NULL, NULL, NULL, 'LTF-RT-003', 'published', 0, 0, 0, 0, 1, '/images/products/quiet-ivory-front.webp', '/images/products/quiet-ivory-front.webp', 'Quiet Ivory Pret — Latafa', NULL, '/images/products/quiet-ivory-detail.webp', '[\"/images/products/quiet-ivory-front.webp\", \"/images/products/quiet-ivory-detail.webp\", \"/images/products/quiet-ivory-alt.webp\"]', NULL, 'catalogs/LTF-RT-003-quiet-ivory-pret-20261127093926.pdf', '[\"/images/products/quiet-ivory-front.webp\", \"/images/products/quiet-ivory-detail.webp\", \"/images/products/quiet-ivory-alt.webp\"]', 'Quiet Ivory Pret is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:26', NULL, 1, 1, NULL),
(9, 4, 9, 1, 'Heirloom Tissue', NULL, 'heirloom-tissue', 'Tissue Silk', 'Antique gold · Ceremony ready', NULL, 12500, NULL, NULL, NULL, 16800, 'LTF-FE-001', 'published', 0, 0, 0, 1, 1, '/images/products/heirloom-tissue-front.webp', '/images/products/heirloom-tissue-front.webp', 'Heirloom Tissue — Latafa', NULL, '/images/products/heirloom-tissue-detail.webp', '[\"/images/products/heirloom-tissue-front.webp\", \"/images/products/heirloom-tissue-detail.webp\", \"/images/products/heirloom-tissue-alt.webp\"]', NULL, 'catalogs/LTF-FE-001-heirloom-tissue-20261127093926.pdf', '[\"/images/products/heirloom-tissue-front.webp\", \"/images/products/heirloom-tissue-detail.webp\", \"/images/products/heirloom-tissue-alt.webp\"]', 'Heirloom Tissue is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:26', NULL, 1, 1, NULL),
(10, 4, 10, 1, 'Rosewood Gharara', NULL, 'rosewood-gharara', 'Organza', 'Layered flare · Soft rose tones', NULL, 14800, NULL, NULL, NULL, 19200, 'LTF-FE-002', 'published', 0, 0, 0, 1, 1, '/images/products/rosewood-gharara-front.webp', '/images/products/rosewood-gharara-front.webp', 'Rosewood Gharara — Latafa', NULL, '/images/products/rosewood-gharara-detail.webp', '[\"/images/products/rosewood-gharara-front.webp\", \"/images/products/rosewood-gharara-detail.webp\", \"/images/products/rosewood-gharara-alt.webp\"]', NULL, 'catalogs/LTF-FE-002-rosewood-gharara-20261127093926.pdf', '[\"/images/products/rosewood-gharara-front.webp\", \"/images/products/rosewood-gharara-detail.webp\", \"/images/products/rosewood-gharara-alt.webp\"]', 'Rosewood Gharara is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:27', NULL, 1, 1, NULL),
(11, 4, 11, 1, 'Sitaray Banarsi', NULL, 'sitaray-banarsi', 'Banarsi Silk', 'Woven motif · Statement drape', NULL, 16200, NULL, NULL, NULL, 21500, 'LTF-FE-003', 'published', 0, 0, 0, 1, 1, '/images/products/sitaray-banarsi-front.webp', '/images/products/sitaray-banarsi-front.webp', 'Sitaray Banarsi — Latafa', NULL, '/images/products/sitaray-banarsi-detail.webp', '[\"/images/products/sitaray-banarsi-front.webp\", \"/images/products/sitaray-banarsi-detail.webp\", \"/images/products/sitaray-banarsi-alt.webp\"]', NULL, 'catalogs/LTF-FE-003-sitaray-banarsi-20261127093927.pdf', '[\"/images/products/sitaray-banarsi-front.webp\", \"/images/products/sitaray-banarsi-detail.webp\", \"/images/products/sitaray-banarsi-alt.webp\"]', 'Sitaray Banarsi is crafted for Latafa\'s quiet luxury edit—editorial proportions, tactile fabric, and restrained detailing.', NULL, 'Dry clean recommended. Store flat or on padded hangers. Avoid direct sunlight for prolonged periods.', NULL, 'Unstitched lengths follow standard 3-piece cuts. Custom stitching available in sizes XS–XL with atelier measurement guide.', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 03:39:22', 1, 25, 5, 1, '[\"XS\", \"S\", \"M\", \"L\", \"XL\"]', '2026-11-27 00:57:56', '2026-11-27 03:39:27', NULL, 1, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_related`
--

CREATE TABLE `product_related` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `related_product_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_related`
--

INSERT INTO `product_related` (`id`, `product_id`, `related_product_id`) VALUES
(13, 4, 5),
(14, 4, 11);

-- --------------------------------------------------------

--
-- Table structure for table `product_tag`
--

CREATE TABLE `product_tag` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `tag_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_tag`
--

INSERT INTO `product_tag` (`id`, `product_id`, `tag_id`) VALUES
(7, 4, 1),
(8, 4, 3);

-- --------------------------------------------------------

--
-- Table structure for table `redirects`
--

CREATE TABLE `redirects` (
  `id` bigint UNSIGNED NOT NULL,
  `from_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_code` smallint UNSIGNED NOT NULL DEFAULT '301',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `redirects`
--

INSERT INTO `redirects` (`id`, `from_path`, `to_path`, `status_code`, `created_at`, `updated_at`, `is_active`) VALUES
(1, '/old-lawn', '/collections/unstitched-lawn', 301, '2026-11-27 00:57:57', '2026-11-27 00:57:57', 1),
(2, '/shop', '/', 302, '2026-11-27 00:57:57', '2026-11-27 00:57:57', 1);

-- --------------------------------------------------------

--
-- Table structure for table `return_requests`
--

CREATE TABLE `return_requests` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'return',
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `items` json DEFAULT NULL,
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `return_requests`
--

INSERT INTO `return_requests` (`id`, `order_id`, `type`, `reason`, `status`, `items`, `admin_notes`, `created_at`, `updated_at`) VALUES
(1, 4, 'return', 'Demo return — size issue', 'pending', NULL, NULL, '2026-11-27 00:57:57', '2026-11-27 00:57:57');

-- --------------------------------------------------------

--
-- Table structure for table `sequences`
--

CREATE TABLE `sequences` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` bigint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sequences`
--

INSERT INTO `sequences` (`id`, `name`, `value`, `created_at`, `updated_at`) VALUES
(1, 'order_number', 1053, '2026-12-02 06:45:29', '2026-12-02 06:45:29');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('evDNbY8F9Mv4bjROyk20G6jUHSlUWi01Uytcl6OO', NULL, '127.0.0.1', 'curl/8.21.0', 'eyJfdG9rZW4iOiJGSWZ6QlU0emhqVHkzcVVTM0NaUjhLTW1LaVlMUUNUaFk1cTFRQ2VFIiwiZmlsYW1lbnQiOnsibm90aWZpY2F0aW9ucyI6eyJtYWlsYm94IjoiZTc5Njc0NzFkNjkyYWM4YjE5OWZjMDYxYTAwZjVhYmQ1NGIxYWYwMzcxMDk3ZTgyNjJhNmZlZWYyZjk5MDZiOSJ9fSwibG9jYWxlIjoiZW4iLCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbGF0YWZhLnRlc3QiLCJyb3V0ZSI6ImhvbWUifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1796443090),
('gbQPWs2pP4JLKRTmLDCXaO3DJOdSAyf8uFxvpnUB', NULL, '127.0.0.1', 'curl/8.21.0', 'eyJfdG9rZW4iOiJ5eFNTNXJaWG5pbmhvVXBqckwxTlczNGtQY3I0ZTBEOWxENEVCY0pzIiwiZmlsYW1lbnQiOnsibm90aWZpY2F0aW9ucyI6eyJtYWlsYm94IjoiMjRlOGYwOWJkMWVmN2RhNzE0YTYxYjliNDVlODU4MGFmN2FjZmY3OWY5Yzc5YjNmMmU0Y2RmOGIyYjE0NzRjNyJ9fSwibG9jYWxlIjoiZW4iLCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbGF0YWZhLnRlc3QiLCJyb3V0ZSI6ImhvbWUifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1796442728),
('h7b3nDHZasBpWHKoVxl138dwn8rsWGsE7TiFV5Q6', NULL, '127.0.0.1', 'curl/8.21.0', 'eyJfdG9rZW4iOiJIekVNZmRBUEhhRUVmeUwxMXo1cXFCeHpxYlFLUlFWdkgwOHREWFBiIiwiZmlsYW1lbnQiOnsibm90aWZpY2F0aW9ucyI6eyJtYWlsYm94IjoiYTc2M2QyNjFmYzdhY2EzYjM0ZjZhMWNlZjk5MmNjZDA3YWQ3MWFlNzdlYTA2NDVmYWZiNzZiMjgzZTU5NjJlZiJ9fSwibG9jYWxlIjoiZW4iLCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbGF0YWZhLnRlc3QiLCJyb3V0ZSI6ImhvbWUifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1796445454),
('HmORdpNdmTP73SsJs92jitmEYLtg7ziZQVaNt7p5', NULL, '127.0.0.1', 'curl/8.21.0', 'eyJfdG9rZW4iOiJ3MG13U1A2bUJkWGJkVWNUN3BQMEN1aXk0c2lpTjlEbVlQSUx1VThzIiwiZmlsYW1lbnQiOnsibm90aWZpY2F0aW9ucyI6eyJtYWlsYm94IjoiZmE3NWE3NDdkNDViNWZiNGRlNjVhYmFmZmJmNzc0MWM4OGE2N2RhYWY1ZGIyZWI2MzAwMTNmMDQzMWRhM2U1NSJ9fSwibG9jYWxlIjoiZW4iLCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbGF0YWZhLnRlc3QiLCJyb3V0ZSI6ImhvbWUifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1796443049),
('rBTP09Apa9kcMv334ea50zxRK1OSSibOq2kcruA0', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJkcEZHdzRJc3VDRVBwSkE4NFBtYllpVmtUTkw5N3NMVUE4TTFocmNQIiwiZmlsYW1lbnQiOnsibm90aWZpY2F0aW9ucyI6eyJtYWlsYm94IjoiRVpHZ0FWYzNnenZhZEFwT0JEWUp3YlpKS3pwTXVTVVY4OEo5TWJEaiJ9LCJ0YWJsZXMiOnsiMzkwYjRiNWE0YjBmYmIwNmQ2OTU5YjI1ODBiMmYyMWJiMzY0YzI0Yjc4YmE3NTM5NGJkZTA3OTBmZTAyNzE5ZCI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im5hbWUiLCJsYWJlbCI6Ik5hbWUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic2x1ZyIsImxhYmVsIjoiU2x1ZyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzb3J0X29yZGVyIiwibGFiZWwiOiJTb3J0IG9yZGVyIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IkNyZWF0ZWQgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidXBkYXRlZF9hdCIsImxhYmVsIjoiVXBkYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJpbWFnZSIsImxhYmVsIjoiSW1hZ2UiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiYmFubmVyX2ltYWdlIiwibGFiZWwiOiJCYW5uZXIgaW1hZ2UiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiaXNfYWN0aXZlIiwibGFiZWwiOiJJcyBhY3RpdmUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic2hvd19pbl9uYXYiLCJsYWJlbCI6IlNob3cgaW4gbmF2IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNob3dfb25faG9tZSIsImxhYmVsIjoiU2hvdyBvbiBob21lIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im1ldGFfdGl0bGUiLCJsYWJlbCI6Ik1ldGEgdGl0bGUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoib2dfaW1hZ2UiLCJsYWJlbCI6Ik9nIGltYWdlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH1dfSwiNDMwZWZiNWY5ZWFjNjlhMGZjZGFhN2YwMWVhZjkyMjZiODExNzExMTM2NzYyNTgzYmIwODI3ODUyZDk3MjQ2YiI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im51bWJlciIsImxhYmVsIjoiT3JkZXIiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3VzdG9tZXJfbmFtZSIsImxhYmVsIjoiQ3VzdG9tZXIiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoicGhvbmUiLCJsYWJlbCI6IlBob25lIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImVtYWlsIiwibGFiZWwiOiJFbWFpbCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJkaXN0cmljdCIsImxhYmVsIjoiRGlzdHJpY3QiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidG90YWxfYmR0IiwibGFiZWwiOiJUb3RhbCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJhZHZhbmNlX2JkdCIsImxhYmVsIjoiQWR2YW5jZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJkdWVfYmFsYW5jZSIsImxhYmVsIjoiRHVlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InBheW1lbnRfc3RhdHVzIiwibGFiZWwiOiJQYXltZW50IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InBheW1lbnRfbWV0aG9kIiwibGFiZWwiOiJNZXRob2QiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic3RhdHVzIiwibGFiZWwiOiJTdGF0dXMiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY291cmllcl9uYW1lIiwibGFiZWwiOiJDb3VyaWVyIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNvdXJpZXJfcHJvdmlkZXIiLCJsYWJlbCI6IkdhdGV3YXkiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY29uc2lnbm1lbnRfaWQiLCJsYWJlbCI6IkNvbnNpZ25tZW50IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNvdXJpZXJfc3RhdHVzIiwibGFiZWwiOiJDb3VyaWVyIHN0YXR1cyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjb3VyaWVyX3RyYWNraW5nX251bWJlciIsImxhYmVsIjoiVHJhY2tpbmcgIyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjcmVhdGVkX2F0IiwibGFiZWwiOiJQbGFjZWQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidXBkYXRlZF9hdCIsImxhYmVsIjoiVXBkYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9XSwiZmlsdGVycyI6eyJzdGF0dXMiOnsidmFsdWVzIjpbXX0sInBheW1lbnRfc3RhdHVzIjp7InZhbHVlcyI6W119LCJwYXltZW50X21ldGhvZCI6eyJ2YWx1ZSI6bnVsbH0sImRpc3RyaWN0Ijp7InZhbHVlIjpudWxsfSwiYmFsYW5jZSI6eyJ2YWx1ZSI6bnVsbH0sInBsYWNlZF9iZXR3ZWVuIjp7ImZyb20iOm51bGwsInVudGlsIjpudWxsfSwiaGFzX3dhaXRpbmdfc3RvY2tfYWxlcnQiOnsiaXNBY3RpdmUiOmZhbHNlfX0sImNvbHVtbl9zZWFyY2giOltdfSwiMmQ2ZmU2M2E1ZjVkODgyMWNlNjM1NTQ4ZWI3Y2RmOWIzZmJmMWQ1YzBlOWUwMjYxNTk4ZGY5NGZmYmRlZThjZSI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InByb2R1Y3RfbmFtZSIsImxhYmVsIjoiUHJvZHVjdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGl0Y2hpbmciLCJsYWJlbCI6IlN0aXRjaGluZyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzaXplIiwibGFiZWwiOiJTaXplIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InF1YW50aXR5IiwibGFiZWwiOiJRdWFudGl0eSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ1bml0X3ByaWNlX2JkdCIsImxhYmVsIjoiVW5pdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJsaW5lX3RvdGFsIiwibGFiZWwiOiJMaW5lIHRvdGFsIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH1dfSwiOGQ5YzllNjk1YjQ0OTIyN2U0MzFjNWU5MWIyMDY2ZGQ3ZTViYTMwNmJmOTdkNTFlMzJjNGEwYzI1MDhhYWNjMyI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im5hbWUiLCJsYWJlbCI6Ik5hbWUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiZW1haWwiLCJsYWJlbCI6IkVtYWlsIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InBob25lIiwibGFiZWwiOiJQaG9uZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjb2RfYmxvY2tlZCIsImxhYmVsIjoiQ09EIGJsb2NrZWQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoib3JkZXJzX2NvdW50IiwibGFiZWwiOiJPcmRlcnMiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoid2FpdGluZ19hbGVydHNfY291bnQiLCJsYWJlbCI6IlJlc3RvY2sgYWxlcnRzIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IkNyZWF0ZWQgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfV19LCJmMzUwOTA5MTM0ODRlNDQ5YTZlZjExODY1ZTk4NTIwYzI4YTZjNDlkYzFmYjhhOGI4ZTNjYTQ0YTUwMGJiMzkwIjp7ImNvbHVtbnMiOlt7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoibmFtZSIsImxhYmVsIjoiTmFtZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ0eXBlIiwibGFiZWwiOiJUeXBlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im1lc3NhZ2UiLCJsYWJlbCI6Ik1lc3NhZ2UiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoib3JkZXJfaWQiLCJsYWJlbCI6Ik9yZGVyIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpmYWxzZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InN0YXR1cyIsImxhYmVsIjoiU3RhdHVzIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImFzc2lnbmVlLm5hbWUiLCJsYWJlbCI6IkFzc2lnbmVkIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpmYWxzZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InJlcGxpZXNfY291bnQiLCJsYWJlbCI6IlJlcGxpZXMiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOmZhbHNlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3JlYXRlZF9hdCIsImxhYmVsIjoiUmVjZWl2ZWQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfV19LCI3NmY0NjU4NGM3YzFlNjM5ZjhhODJhOGJiZGJmYzBhZThkY2E1ODgwMTk2ZTZhYzJlZjQ0NmE5Njk2MGM5OGQ4Ijp7ImNvbHVtbnMiOlt7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiZnJvbV9wYXRoIiwibGFiZWwiOiJGcm9tIHBhdGgiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidG9fcGF0aCIsImxhYmVsIjoiVG8gcGF0aCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGF0dXNfY29kZSIsImxhYmVsIjoiU3RhdHVzIGNvZGUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3JlYXRlZF9hdCIsImxhYmVsIjoiQ3JlYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ1cGRhdGVkX2F0IiwibGFiZWwiOiJVcGRhdGVkIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX1dfSwiOGRkZjg5N2QyMTlmNjUwN2NlYmMwNjQwM2U2NTIzZjU2YmE4NDEzZGY1OGZmNDFkYmQzMmU4ZGMzZDNlY2JkYiI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IldoZW4iLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidXNlci5uYW1lIiwibGFiZWwiOiJTdGFmZiIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJtb2R1bGUiLCJsYWJlbCI6IkZlYXR1cmUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiZGVzY3JpcHRpb24iLCJsYWJlbCI6IkRlc2NyaXB0aW9uIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImlwX2FkZHJlc3MiLCJsYWJlbCI6IklQIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InVzZXJfYWdlbnQiLCJsYWJlbCI6IkRldmljZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9XX0sImI0NTgxMDFiOTIwN2U3N2FlMTdhZDYwODRhZDMzZWFlM2QxZjJmYzA5MmQzZjExMzBiOTQzMGE2N2E4ZTIxOGQiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJuYW1lIiwibGFiZWwiOiJOYW1lIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InJvbGUiLCJsYWJlbCI6IlJvbGUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiaXNfYWN0aXZlIiwibGFiZWwiOiJBY3RpdmUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiaGFzX2VtYWlsX2F1dGhlbnRpY2F0aW9uIiwibGFiZWwiOiIyLXN0ZXAiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOmZhbHNlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoibGFzdF9sb2dpbl9hdCIsImxhYmVsIjoiTGFzdCBzaWduLWluIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImxvZ2luX2NvdW50IiwibGFiZWwiOiJTaWduLWlucyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6ZmFsc2V9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjcmVhdGVkX2F0IiwibGFiZWwiOiJBZGRlZCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9XX0sIjEwY2UzMmY0NDk4MzMzMDlkYjE4N2IwNDgxZGJlZGQxMjE4NzQ4MTMzODQ3NmM5NzI5YmJkYWIwMzUyNTQ0Y2EiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJuYW1lIiwibGFiZWwiOiJOYW1lIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNsdWciLCJsYWJlbCI6IlNsdWciLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoicGVybWlzc2lvbnMiLCJsYWJlbCI6IlBlcm1pc3Npb25zIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImlzX3N5c3RlbSIsImxhYmVsIjoiU3lzdGVtIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InVzZXJzX2NvdW50IiwibGFiZWwiOiJTdGFmZiIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9XX0sImRhM2U0ZTdkZGVmNTE1MTZkNjdmNDk4MzUyM2ViZTEwZDliMGFjYjM3YTlmZTNiZWExMjA0MWVjNTYxNTdmYmUiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJudW1iZXIiLCJsYWJlbCI6Ik9yZGVyIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImhhbmRlZF90b19jb3VyaWVyX2F0IiwibGFiZWwiOiJIYW5kZWQgb3ZlciIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjb3VyaWVyX3Byb3ZpZGVyIiwibGFiZWwiOiJDb3VyaWVyIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNvbnNpZ25tZW50X2lkIiwibGFiZWwiOiJDb25zaWdubWVudCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6ZmFsc2V9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGF0dXMiLCJsYWJlbCI6IlN0YXR1cyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzaGlwcGluZ19iZHQiLCJsYWJlbCI6IkN1c3RvbWVyIHBhaWQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiZGVsaXZlcnlfZmVlX2JkdCIsImxhYmVsIjoiQ291cmllciBjb3N0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImRlbGl2ZXJ5X2RpZmZlcmVuY2UiLCJsYWJlbCI6IkRpZmZlcmVuY2UiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiZXhwZWN0ZWRfcGF5b3V0IiwibGFiZWwiOiJDb3VyaWVyIG93ZXMiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY29kX3NldHRsZWRfYXQiLCJsYWJlbCI6Ik1vbmV5IHJlY2VpdmVkIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH1dfSwiYTZmZDA1MDNjYjY3MzUxMDIzMWY4YWVkOTczMjMxOTEwYjY4ZTkwODZmY2UwZmI1NDU0OTA3ZGY0ZTk3ODgxYiI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNsdWciLCJsYWJlbCI6IlNsdWciLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidGl0bGUiLCJsYWJlbCI6IlRpdGxlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImlzX3B1Ymxpc2hlZCIsImxhYmVsIjoiSXMgcHVibGlzaGVkIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im1ldGFfdGl0bGUiLCJsYWJlbCI6Ik1ldGEgdGl0bGUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoib2dfaW1hZ2UiLCJsYWJlbCI6Ik9nIGltYWdlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IkNyZWF0ZWQgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidXBkYXRlZF9hdCIsImxhYmVsIjoiVXBkYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9XX0sIjFjY2ZlN2FlOTA5YWRlMWYzZmVkMjE2OWUyZWIyZmU4MTVhMjA4YzhjZTkwMDE5MTM2ZTI0NTVkMGEzNTY2ZTUiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjb3Zlcl9wcmV2aWV3IiwibGFiZWwiOiJDb3ZlciIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJuYW1lIiwibGFiZWwiOiJOYW1lIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNrdSIsImxhYmVsIjoiU0tVIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpmYWxzZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNhdGVnb3J5Lm5hbWUiLCJsYWJlbCI6IkNhdGVnb3J5IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImZhYnJpY1R5cGUubmFtZSIsImxhYmVsIjoiRmFicmljIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNvc3RfYmR0IiwibGFiZWwiOiJDb3N0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InByb2ZpdF9tYXJnaW5fcGVyY2VudCIsImxhYmVsIjoiTWFyZ2luICUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoicHJpY2VfYmR0IiwibGFiZWwiOiJTZWxsaW5nIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InN0b2NrX3F0eSIsImxhYmVsIjoiU3RvY2siLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY2F0YWxvZ19wZGYiLCJsYWJlbCI6IlBERiIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6ZmFsc2V9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGF0dXMiLCJsYWJlbCI6IlN0YXR1cyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJpc19mZWF0dXJlZCIsImxhYmVsIjoiSXMgZmVhdHVyZWQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOmZhbHNlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiaXNfYmVzdHNlbGxlciIsImxhYmVsIjoiSXMgYmVzdHNlbGxlciIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJpc19uZXciLCJsYWJlbCI6IklzIG5ldyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ1cGRhdGVkX2F0IiwibGFiZWwiOiJVcGRhdGVkIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX1dLCJmaWx0ZXJzIjp7InN0YXR1cyI6eyJ2YWx1ZXMiOltdfSwiY2F0ZWdvcnkiOnsidmFsdWVzIjpbXX0sInN0b2NrIjp7InZhbHVlIjpudWxsfSwiZmFicmljVHlwZSI6eyJ2YWx1ZXMiOltdfSwidGFncyI6eyJ2YWx1ZXMiOltdfSwiY29sbGVjdGlvbnMiOnsidmFsdWVzIjpbXX0sImlzX2ZlYXR1cmVkIjp7InZhbHVlIjpudWxsfSwiaXNfYmVzdHNlbGxlciI6eyJ2YWx1ZSI6bnVsbH0sImlzX25ldyI6eyJ2YWx1ZSI6bnVsbH0sImlzX3N0aXRjaGVkX2F2YWlsYWJsZSI6eyJ2YWx1ZSI6bnVsbH0sImlzX3Vuc3RpdGNoZWRfYXZhaWxhYmxlIjp7InZhbHVlIjpudWxsfSwibWVkaWEiOnsidmFsdWUiOm51bGx9LCJwcmljZV9yYW5nZSI6eyJtaW4iOm51bGwsIm1heCI6bnVsbH0sInRyYXNoZWQiOnsidmFsdWUiOm51bGx9fX0sImNlNWVlODM1OTdkZDQ5NTg0YmU1MTUyYTVmMWY2YzIwOGY0NjI0NWQ0OGE4NDg3MTVlODNhYTMyNWVlN2M4ZDMiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjb3Zlcl9wcmV2aWV3IiwibGFiZWwiOiIiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoibmFtZSIsImxhYmVsIjoiTmFtZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJza3UiLCJsYWJlbCI6IlNLVSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6ZmFsc2V9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjYXRlZ29yeS5uYW1lIiwibGFiZWwiOiJDYXRlZ29yeSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6ZmFsc2V9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdG9ja19xdHkiLCJsYWJlbCI6IlF0eSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJsb3dfc3RvY2tfdGhyZXNob2xkIiwibGFiZWwiOiJMb3cgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOmZhbHNlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic3RvY2tfc3RhdHVzIiwibGFiZWwiOiJTdGF0dXMiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic3RvY2tfdmFsdWUiLCJsYWJlbCI6IlZhbHVlIGF0IGNvc3QiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic29sZF8zMGQiLCJsYWJlbCI6IlNvbGQgMzBkIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImRheXNfbGVmdCIsImxhYmVsIjoiRGF5cyBsZWZ0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Imxhc3RfbW92ZW1lbnRfYXQiLCJsYWJlbCI6Ikxhc3QgbW92ZW1lbnQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOmZhbHNlfV19LCI1MGFmNDE3ZTNiYTBjNWQ4M2Q1NTZmYTBjMGFhYmZhYjBkNDBkYmJhNDhhNjE3OTNhOGVjN2NjZWNjMTBmYWM3Ijp7ImNvbHVtbnMiOlt7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY29kZSIsImxhYmVsIjoiQ29kZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ0eXBlIiwibGFiZWwiOiJUeXBlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InZhbHVlIiwibGFiZWwiOiJWYWx1ZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJtaW5fc3VidG90YWwiLCJsYWJlbCI6Ik1pbiBzdWJ0b3RhbCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJtYXhfdXNlcyIsImxhYmVsIjoiTWF4IHVzZXMiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidXNlZF9jb3VudCIsImxhYmVsIjoiVXNlZCBjb3VudCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGFydHNfYXQiLCJsYWJlbCI6IlN0YXJ0cyBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJlbmRzX2F0IiwibGFiZWwiOiJFbmRzIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImlzX2FjdGl2ZSIsImxhYmVsIjoiSXMgYWN0aXZlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNob3dfb25fY2hlY2tvdXQiLCJsYWJlbCI6IlB1YmxpYyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjcmVhdGVkX2F0IiwibGFiZWwiOiJDcmVhdGVkIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InVwZGF0ZWRfYXQiLCJsYWJlbCI6IlVwZGF0ZWQgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfV19LCIxNmRiOTYxY2RiNTg2ODJmYjExMGQ3YzVlN2M0ZTM4NTczMmM5NGU1MmJkODUxMDljNDgxMWE4ZTBhOWE0NTgzIjp7ImNvbHVtbnMiOlt7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoibmFtZSIsImxhYmVsIjoiTmFtZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzbHVnIiwibGFiZWwiOiJTbHVnIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNvcnRfb3JkZXIiLCJsYWJlbCI6IlNvcnQgb3JkZXIiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3JlYXRlZF9hdCIsImxhYmVsIjoiQ3JlYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ1cGRhdGVkX2F0IiwibGFiZWwiOiJVcGRhdGVkIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX1dfSwiNjU0MTJjMTc3YWIyMGYyMmFlZThlMmE1NzVmOTNlMDYzYmQ5YTczN2NmYTYzYWZiY2ExNjRmOTMyMjNjMDFiNCI6eyJjb2x1bW5zIjpbeyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im5hbWUiLCJsYWJlbCI6Ik5hbWUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoic2x1ZyIsImxhYmVsIjoiU2x1ZyIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJjcmVhdGVkX2F0IiwibGFiZWwiOiJDcmVhdGVkIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InVwZGF0ZWRfYXQiLCJsYWJlbCI6IlVwZGF0ZWQgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfV19LCI3NjZiMjIwZGZkNjk4NzBjNmM5NWE1ZDFiNTFkMjcyMzI4Mzk1MTRkOGI0ZjU2ZGUwYjkxNWZlMTQxMjdhMDY1Ijp7ImNvbHVtbnMiOlt7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoibmFtZSIsImxhYmVsIjoiTmFtZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ1bml0IiwibGFiZWwiOiJVbml0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImlzX2FjdGl2ZSIsImxhYmVsIjoiSXMgYWN0aXZlIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6ImNyZWF0ZWRfYXQiLCJsYWJlbCI6IkNyZWF0ZWQgYXQiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6ZmFsc2UsImlzVG9nZ2xlYWJsZSI6dHJ1ZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0Ijp0cnVlfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoidXBkYXRlZF9hdCIsImxhYmVsIjoiVXBkYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9XX0sImU1Y2NjNTYzYWU1YmZiYzYzOWNkZTM5M2IwYmE0MzFmODRkZDRhYTZjOWI2NGJkMjM4NWFlNzdiNjlmNzVlNGQiOnsiY29sdW1ucyI6W3sidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJuYW1lIiwibGFiZWwiOiJOYW1lIiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6InNsdWciLCJsYWJlbCI6IlNsdWciLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiaGVyb19pbWFnZSIsImxhYmVsIjoiSGVybyBpbWFnZSIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJpc19wdWJsaXNoZWQiLCJsYWJlbCI6IklzIHB1Ymxpc2hlZCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJzdGFydHNfYXQiLCJsYWJlbCI6IlN0YXJ0cyBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjp0cnVlLCJpc1RvZ2dsZWFibGUiOmZhbHNlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOm51bGx9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJlbmRzX2F0IiwibGFiZWwiOiJFbmRzIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOnRydWUsImlzVG9nZ2xlYWJsZSI6ZmFsc2UsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6bnVsbH0seyJ0eXBlIjoiY29sdW1uIiwibmFtZSI6Im1ldGFfdGl0bGUiLCJsYWJlbCI6Ik1ldGEgdGl0bGUiLCJpc0hpZGRlbiI6ZmFsc2UsImlzVG9nZ2xlZCI6dHJ1ZSwiaXNUb2dnbGVhYmxlIjpmYWxzZSwiaXNUb2dnbGVkSGlkZGVuQnlEZWZhdWx0IjpudWxsfSx7InR5cGUiOiJjb2x1bW4iLCJuYW1lIjoiY3JlYXRlZF9hdCIsImxhYmVsIjoiQ3JlYXRlZCBhdCIsImlzSGlkZGVuIjpmYWxzZSwiaXNUb2dnbGVkIjpmYWxzZSwiaXNUb2dnbGVhYmxlIjp0cnVlLCJpc1RvZ2dsZWRIaWRkZW5CeURlZmF1bHQiOnRydWV9LHsidHlwZSI6ImNvbHVtbiIsIm5hbWUiOiJ1cGRhdGVkX2F0IiwibGFiZWwiOiJVcGRhdGVkIGF0IiwiaXNIaWRkZW4iOmZhbHNlLCJpc1RvZ2dsZWQiOmZhbHNlLCJpc1RvZ2dsZWFibGUiOnRydWUsImlzVG9nZ2xlZEhpZGRlbkJ5RGVmYXVsdCI6dHJ1ZX1dfX19LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6ImExZWYzYzlkNDRiM2UzOGVkZjdkNDA5MjgxMjdkZDBmNjk1MDUxNzM0YTY5NzcyZmY0ODFhOWE4MGVlMDJlODQiLCJhZG1pbiI6eyJ0YWJsZV9wYWdlX3NpemVfdmVyc2lvbiI6Mn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC9sYXRhZmEudGVzdCIsInJvdXRlIjoiaG9tZSJ9LCJsb2NhbGUiOiJlbiJ9', 1796452918);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `group` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'checkout', 'dhaka_fee', '80', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(2, 'checkout', 'outside_fee', '150', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(3, 'checkout', 'cod_threshold', '10000', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(4, 'checkout', 'pay_cod', 'true', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(5, 'checkout', 'pay_bkash', 'true', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(6, 'checkout', 'pay_nagad', 'true', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(7, 'checkout', 'pay_card', 'true', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(8, 'checkout', 'sla_dhaka', '\"2–3 days within Dhaka Metro\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(9, 'checkout', 'sla_outside', '\"3–5 days nationwide\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(10, 'general', 'brand_name', '\"LATAFA\"', '2026-11-27 00:57:56', '2026-11-28 22:42:08'),
(11, 'general', 'announcement', '\"Complimentary atelier consultation on festive orders\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(12, 'general', 'announcement_enabled', 'true', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(13, 'general', 'whatsapp', '\"8801700000000\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(14, 'general', 'phone', '\"+880 9611-900000\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(15, 'general', 'email', '\"hello@latafa.com\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(16, 'general', 'hours', '\"Sat–Thu · 11:00 AM – 7:00 PM\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(17, 'general', 'copyright', '\"© 2026 Latafa. All rights reserved.\"', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(18, 'auth', 'google_login', 'true', '2026-11-27 00:57:56', '2026-11-27 03:39:24'),
(19, 'auth', 'facebook_login', 'true', '2026-11-27 00:57:56', '2026-11-27 03:39:24'),
(20, 'general', 'instagram', '\"https://instagram.com/latafa\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(21, 'general', 'facebook', '\"https://facebook.com/latafa\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(22, 'general', 'logo', NULL, '2026-11-27 00:57:57', '2026-11-28 22:42:08'),
(23, 'general', 'favicon', NULL, '2026-11-27 00:57:57', '2026-11-28 22:42:08'),
(24, 'general', 'maintenance', 'false', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(25, 'general', 'menus', '[{\"url\": \"/size-guide\", \"label\": \"Size Guide\", \"location\": \"footer\"}, {\"url\": \"/faq\", \"label\": \"FAQ\", \"location\": \"footer\"}, {\"url\": \"/track-order\", \"label\": \"Track Order\", \"location\": \"footer\"}, {\"url\": \"/about\", \"label\": \"About\", \"location\": \"footer\"}, {\"url\": \"/contact\", \"label\": \"Contact\", \"location\": \"footer\"}, {\"url\": \"/edits/eid-moonlight\", \"label\": \"Eid Moonlight\", \"location\": \"header\"}]', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(26, 'seo', 'default_og', NULL, '2026-11-27 00:57:57', '2026-11-28 22:42:08'),
(27, 'seo', 'pixel_id', '\"000000000000000\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(28, 'seo', 'capi_token', '\"\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(29, 'seo', 'capi_test_code', '\"TEST12345\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(30, 'seo', 'catalog_feed_enabled', 'true', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(31, 'seo', 'robots', '\"User-agent: *\\nAllow: /\\nSitemap: http://localhost:8000/sitemap.xml\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(32, 'seo', 'head_scripts', '\"<!-- demo head script -->\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(33, 'seo', 'body_scripts', '\"<!-- demo body script -->\"', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(34, 'seo', 'boost_domain_verified', 'true', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(35, 'seo', 'boost_pixel_installed', 'true', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(36, 'seo', 'boost_catalog_connected', 'false', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(37, 'seo', 'boost_capi_tested', 'false', '2026-11-27 00:57:57', '2026-11-27 00:57:57'),
(38, 'checkout', 'instruction_cod', '\"Pay when your parcel arrives.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(39, 'checkout', 'instruction_bkash', '\"Pay via bKash before dispatch. Instructions sent by SMS.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(40, 'checkout', 'instruction_nagad', '\"Pay via Nagad before dispatch. Instructions sent by SMS.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(41, 'checkout', 'instruction_card', '\"Visa / Mastercard. Confirmation required before packing.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(42, 'notifications', 'notify_order_placed', '\"Your Latafa order {{order_number}} has been received.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(43, 'notifications', 'notify_shipped', '\"Your order {{order_number}} is on the way.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(44, 'notifications', 'notify_delivered', '\"Your order {{order_number}} was delivered. Thank you.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(45, 'notifications', 'notify_cancelled', '\"Your order {{order_number}} was cancelled.\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(46, 'seo', 'google_site_verification', '\"\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(47, 'seo', 'bing_site_verification', '\"\"', '2026-11-28 22:42:08', '2026-11-28 22:42:08'),
(48, 'courier_gateways', 'default_provider', '\"pathao\"', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(49, 'courier_gateways', 'pathao.enabled', 'true', '2026-12-02 06:49:09', '2026-12-02 06:59:34'),
(50, 'courier_gateways', 'pathao.environment', '\"live\"', '2026-12-02 06:49:09', '2026-12-02 07:13:35'),
(51, 'courier_gateways', 'pathao.client_id', '\"l9av6rXaG1\"', '2026-12-02 06:49:09', '2026-12-02 07:10:50'),
(52, 'courier_gateways', 'pathao.username', '\"latafa.com.bd@gmail.com\"', '2026-12-02 06:49:09', '2026-12-02 10:29:22'),
(53, 'courier_gateways', 'pathao.store_id', NULL, '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(54, 'courier_gateways', 'pathao.balance_path', NULL, '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(55, 'courier_gateways', 'pathao.default_weight', '0.5', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(56, 'courier_gateways', 'pathao.delivery_type', '48', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(57, 'courier_gateways', 'steadfast.enabled', 'true', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(58, 'courier_gateways', 'steadfast.api_key', '\"encrypted:eyJpdiI6InBpaXVjYnVTUytvSk5aalhObUI5ZGc9PSIsInZhbHVlIjoiZFJDdnk5alArYmZHek9BWm9aNDllWWRHTW5hZmw0UUxlRk1TaDZQaGdlMlV4eGFMM2lqMkpFbXVjV0tIcDJJRiIsIm1hYyI6IjZmYzIzNmEzNGNhNzNhZGE3Mjc4NDQwNjg1ZTA3ZjM4OTFiZDA3ZGZiZjc3YjBmYjZiOTExNWZjNjc4NzQ0ZTQiLCJ0YWciOiIifQ==\"', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(59, 'courier_gateways', 'steadfast.secret_key', '\"encrypted:eyJpdiI6ImpteXlFL0pUa3VKZHVIVmRhV01Mbnc9PSIsInZhbHVlIjoiRHR3bVI1MzhYdkY3NEs5TG9QZC9Jenh4SVl0VTljbnNtZXBTWi9lcXFKMD0iLCJtYWMiOiJmZTE3ODc1MjhlZDhmOGVkNTY3ZGZhZmRmNTJjNGQ5NDBiYmQyNDJjYjMyZDBkODA2ZjY3YTA0NjlmZDExM2E5IiwidGFnIjoiIn0=\"', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(60, 'courier_gateways', 'steadfast.delivery_type', '0', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(61, 'checkout', 'free_delivery_over', '0', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(62, 'delivery', 'low_wallet_bdt', '500', '2026-12-02 06:49:09', '2026-12-02 06:49:09'),
(63, 'courier_gateways', 'pathao.client_secret', '\"encrypted:eyJpdiI6Ik1hb0p0SnIrOXExcEptUDJwOWlVNWc9PSIsInZhbHVlIjoiZmVqczFIeGtOL0pERldqTFpaVjdWbjdjM0ozV3FrMXMwblJmQVZweWJXR0o0VFhlbUowVXg0ZThRMXNDemI4cSIsIm1hYyI6IjlhNzM4YjNjNGFkMzI0ZmQzYmJmY2RmMTRjYjdkNzU2NzJmYzM4YTU3MzJiNjE2ZWNiYmI0MTJkODY5ZjVmODEiLCJ0YWciOiIifQ==\"', '2026-12-02 06:59:34', '2026-12-02 07:10:50'),
(64, 'courier_gateways', 'pathao.password', '\"encrypted:eyJpdiI6Im16ZFhtSk5qSkJTNzlsU3h6Ym91UWc9PSIsInZhbHVlIjoiUGFGM3k1YU9EZlBhdS9pS2RKRTArQT09IiwibWFjIjoiNWZmZDJiODM3ZTcyMjZkZjYyYzQ4MWMxOWFkZTQyNDg2ZmViYTgzOTBlOTk1NTM3NDg5MGQ0MWI1ZDk0Y2FiYyIsInRhZyI6IiJ9\"', '2026-12-02 06:59:34', '2026-12-02 10:29:22'),
(65, 'mail', 'from_name', '\"Latafa\"', '2026-12-05 04:33:39', '2026-12-05 04:33:39'),
(66, 'mail', 'from_address', '\"hello@latafa.com\"', '2026-12-05 04:33:39', '2026-12-05 04:33:39'),
(67, 'mail', 'reply_to', '\"\"', '2026-12-05 04:33:39', '2026-12-05 04:33:39'),
(68, 'mail', 'staff_alert_email', '\"hello@latafa.com\"', '2026-12-05 04:33:39', '2026-12-05 04:33:39');

-- --------------------------------------------------------

--
-- Table structure for table `size_charts`
--

CREATE TABLE `size_charts` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'inch',
  `rows` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `size_charts`
--

INSERT INTO `size_charts` (`id`, `name`, `unit`, `rows`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Women Pret Standard', 'inch', '[{\"hip\": 34, \"size\": \"XS\", \"chest\": 32, \"waist\": 26, \"kameez\": 36, \"sleeve\": 18, \"trouser\": 37}, {\"hip\": 36, \"size\": \"S\", \"chest\": 34, \"waist\": 28, \"kameez\": 37, \"sleeve\": 18.5, \"trouser\": 38}, {\"hip\": 38, \"size\": \"M\", \"chest\": 36, \"waist\": 30, \"kameez\": 38, \"sleeve\": 19, \"trouser\": 39}, {\"hip\": 40, \"size\": \"L\", \"chest\": 38, \"waist\": 32, \"kameez\": 39, \"sleeve\": 19.5, \"trouser\": 40}, {\"hip\": 42, \"size\": \"XL\", \"chest\": 40, \"waist\": 34, \"kameez\": 40, \"sleeve\": 20, \"trouser\": 41}, {\"hip\": 44, \"size\": \"XXL\", \"chest\": 42, \"waist\": 36, \"kameez\": 41, \"sleeve\": 20.5, \"trouser\": 42}]', 1, '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(2, 'Kids / Petite', 'inch', '[{\"hip\": 32, \"size\": \"XS\", \"chest\": 30, \"waist\": 24, \"kameez\": 34, \"sleeve\": 16, \"trouser\": 35}, {\"hip\": 34, \"size\": \"S\", \"chest\": 32, \"waist\": 26, \"kameez\": 35, \"sleeve\": 17, \"trouser\": 36}]', 1, '2026-11-27 00:57:57', '2026-11-27 00:57:57');

-- --------------------------------------------------------

--
-- Table structure for table `staff_roles`
--

CREATE TABLE `staff_roles` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permissions` json DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_roles`
--

INSERT INTO `staff_roles` (`id`, `name`, `slug`, `permissions`, `is_system`, `created_at`, `updated_at`) VALUES
(1, 'Super admin', 'super_admin', '[\"catalog\", \"orders\", \"content\", \"customers\", \"system\"]', 1, '2026-12-02 06:45:28', '2026-12-02 06:45:28'),
(2, 'Order manager', 'order_manager', '[\"orders\", \"customers\"]', 1, '2026-12-02 06:45:28', '2026-12-02 06:45:28'),
(3, 'Content editor', 'content_editor', '[\"catalog\", \"content\"]', 1, '2026-12-02 06:45:28', '2026-12-02 06:45:28');

-- --------------------------------------------------------

--
-- Table structure for table `stock_alerts`
--

CREATE TABLE `stock_alerts` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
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
  `handled_by` bigint UNSIGNED DEFAULT NULL,
  `unsubscribed_at` timestamp NULL DEFAULT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `delta` int NOT NULL,
  `balance_after` int DEFAULT NULL,
  `unit_cost_bdt` int UNSIGNED DEFAULT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stored_files`
--

CREATE TABLE `stored_files` (
  `id` bigint UNSIGNED NOT NULL,
  `path` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` bigint UNSIGNED DEFAULT NULL,
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tags`
--

CREATE TABLE `tags` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tags`
--

INSERT INTO `tags` (`id`, `name`, `slug`, `created_at`, `updated_at`) VALUES
(1, 'New In', 'new-in', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(2, 'Festive', 'festive', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(3, 'Bestseller', 'bestseller', '2026-11-27 00:57:56', '2026-11-27 00:57:56'),
(4, 'Restocked', 'restocked', '2026-11-27 00:57:56', '2026-11-27 00:57:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `login_count` int UNSIGNED NOT NULL DEFAULT '0',
  `has_email_authentication` tinyint(1) NOT NULL DEFAULT '0',
  `activity_log_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facebook_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `cod_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `email_verified_at`, `password`, `role`, `is_active`, `last_login_at`, `login_count`, `has_email_authentication`, `activity_log_enabled`, `google_id`, `facebook_id`, `admin_notes`, `cod_blocked`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Latafa Admin', 'admin@latafa.com', NULL, NULL, '$2y$12$hcSrVpU.A2ddAPm6lv/0yucagsExugrdVomXCzcrKKkvdF.1C2ZJK', 'super_admin', 1, '2026-12-05 03:24:57', 9, 0, 1, NULL, NULL, NULL, 0, '2LKGjWlSkWwQtDlbzA7cf875ZcNdKWzt0wlCzVn6ZWZe8v6Bi58IwwO4WKV5', '2026-11-27 00:57:56', '2026-12-05 03:24:57'),
(2, 'Order Manager', 'orders@latafa.com', '01710000001', NULL, '$2y$12$d5Knlp55.KdxCAmQH5F07.XjUW6fmIbrz79v225tMpvUkJhdqc/S2', 'order_manager', 1, NULL, 0, 0, 1, NULL, NULL, NULL, 0, NULL, '2026-11-27 00:57:56', '2026-11-27 03:39:22'),
(3, 'Content Editor', 'content@latafa.com', '01710000002', NULL, '$2y$12$l136Wq0Q8ycE411vbtVjqOQttIgbCiN1ssOSRqJvjV66wQQtVioOi', 'content_editor', 1, NULL, 0, 0, 1, NULL, NULL, NULL, 0, NULL, '2026-11-27 00:57:57', '2026-11-27 03:39:22'),
(4, 'Ayesha Rahman', 'ayesha@example.com', '01711112222', NULL, '$2y$12$7bqPe/szzAYxpkKfEts4oOor8Dr8Ba3bHe4p.1zxqa1lK6i7o/Lyy', NULL, 1, NULL, 0, 0, 1, NULL, NULL, NULL, 0, NULL, '2026-11-27 00:57:57', '2026-11-27 03:39:23'),
(5, 'Nusrat Jahan', 'nusrat@example.com', '01822223333', NULL, '$2y$12$mGmaLNxUNpC6oqO.5ZrJ8.CIHrH/uedD6Fc7/lxH.RA12nN5FaWUm', NULL, 1, NULL, 0, 0, 1, NULL, NULL, NULL, 0, NULL, '2026-11-27 00:57:57', '2026-11-27 03:39:23'),
(6, 'Farhana Islam', 'farhana@example.com', '01933334444', NULL, '$2y$12$iqt4qj0RiorDWYVxtSzx8Ok/9.zapI9aK5XpDlU39GKEyZVbePaCm', NULL, 1, NULL, 0, 0, 1, NULL, NULL, NULL, 0, NULL, '2026-11-27 00:57:57', '2026-11-27 03:39:23'),
(7, 'Sadia Chowdhury', 'sadia@example.com', '01644445555', NULL, '$2y$12$2mDH38iu7fMBTyjlc5CMbOA3NUpqPmXIPE3kFr1qVu.jcX2eUkzBC', NULL, 1, NULL, 0, 0, 1, NULL, NULL, NULL, 0, NULL, '2026-11-27 00:57:57', '2026-11-27 03:39:24');

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlists`
--

INSERT INTO `wishlists` (`id`, `user_id`, `product_id`, `created_at`, `updated_at`) VALUES
(4, 7, 4, '2026-11-27 00:57:57', '2026-11-27 00:57:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `activity_logs_created_at_index` (`created_at`),
  ADD KEY `activity_logs_user_id_created_at_index` (`user_id`,`created_at`),
  ADD KEY `activity_logs_module_created_at_index` (`module`,`created_at`),
  ADD KEY `activity_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`);

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `addresses_user_id_foreign` (`user_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `categories_slug_unique` (`slug`);

--
-- Indexes for table `collections`
--
ALTER TABLE `collections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `collections_slug_unique` (`slug`);

--
-- Indexes for table `collection_product`
--
ALTER TABLE `collection_product`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `collection_product_collection_id_product_id_unique` (`collection_id`,`product_id`),
  ADD KEY `collection_product_product_id_foreign` (`product_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_messages_user_id_foreign` (`user_id`),
  ADD KEY `contact_messages_matched_order_id_foreign` (`matched_order_id`),
  ADD KEY `contact_messages_assigned_to_foreign` (`assigned_to`),
  ADD KEY `contact_messages_type_status_index` (`type`,`status`),
  ADD KEY `contact_messages_email_index` (`email`),
  ADD KEY `contact_messages_phone_index` (`phone`);

--
-- Indexes for table `contact_message_replies`
--
ALTER TABLE `contact_message_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_message_replies_user_id_foreign` (`user_id`),
  ADD KEY `contact_message_replies_contact_message_id_created_at_index` (`contact_message_id`,`created_at`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `coupons_code_unique` (`code`);

--
-- Indexes for table `fabrics`
--
ALTER TABLE `fabrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `fabrics_slug_unique` (`slug`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `measurements`
--
ALTER TABLE `measurements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `measurements_user_id_foreign` (`user_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`);

--
-- Indexes for table `not_found_hits`
--
ALTER TABLE `not_found_hits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `not_found_hits_path_unique` (`path`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_number_unique` (`number`),
  ADD KEY `orders_user_id_foreign` (`user_id`),
  ADD KEY `orders_consignment_id_index` (`consignment_id`),
  ADD KEY `orders_cod_settled_by_foreign` (`cod_settled_by`),
  ADD KEY `orders_courier_provider_status_index` (`courier_provider`,`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_product_id_foreign` (`product_id`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pages_slug_unique` (`slug`);

--
-- Indexes for table `page_sections`
--
ALTER TABLE `page_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `page_sections_page_id_key_unique` (`page_id`,`key`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_slug_unique` (`slug`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_category_id_foreign` (`category_id`),
  ADD KEY `products_fabric_id_foreign` (`fabric_id`),
  ADD KEY `products_size_chart_id_foreign` (`size_chart_id`);

--
-- Indexes for table `product_related`
--
ALTER TABLE `product_related`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_related_product_id_related_product_id_unique` (`product_id`,`related_product_id`),
  ADD KEY `product_related_related_product_id_foreign` (`related_product_id`);

--
-- Indexes for table `product_tag`
--
ALTER TABLE `product_tag`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_tag_product_id_tag_id_unique` (`product_id`,`tag_id`),
  ADD KEY `product_tag_tag_id_foreign` (`tag_id`);

--
-- Indexes for table `redirects`
--
ALTER TABLE `redirects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `redirects_from_path_unique` (`from_path`);

--
-- Indexes for table `return_requests`
--
ALTER TABLE `return_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `return_requests_order_id_foreign` (`order_id`);

--
-- Indexes for table `sequences`
--
ALTER TABLE `sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sequences_name_unique` (`name`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_group_key_unique` (`group`,`key`);

--
-- Indexes for table `size_charts`
--
ALTER TABLE `size_charts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff_roles`
--
ALTER TABLE `staff_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_roles_slug_unique` (`slug`);

--
-- Indexes for table `stock_alerts`
--
ALTER TABLE `stock_alerts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stock_alerts_product_id_email_unique` (`product_id`,`email`),
  ADD UNIQUE KEY `stock_alerts_token_unique` (`token`),
  ADD UNIQUE KEY `stock_alerts_product_id_phone_unique` (`product_id`,`phone`),
  ADD KEY `stock_alerts_user_id_foreign` (`user_id`),
  ADD KEY `stock_alerts_handled_by_foreign` (`handled_by`),
  ADD KEY `stock_alerts_status_product_id_index` (`status`,`product_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_movements_order_id_foreign` (`order_id`),
  ADD KEY `stock_movements_user_id_foreign` (`user_id`),
  ADD KEY `stock_movements_product_id_created_at_index` (`product_id`,`created_at`),
  ADD KEY `stock_movements_type_created_at_index` (`type`,`created_at`);

--
-- Indexes for table `stored_files`
--
ALTER TABLE `stored_files`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stored_files_path_unique` (`path`),
  ADD KEY `stored_files_uploaded_by_foreign` (`uploaded_by`),
  ADD KEY `stored_files_disk_index` (`disk`);

--
-- Indexes for table `tags`
--
ALTER TABLE `tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tags_slug_unique` (`slug`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_phone_unique` (`phone`),
  ADD UNIQUE KEY `users_google_id_unique` (`google_id`),
  ADD UNIQUE KEY `users_facebook_id_unique` (`facebook_id`);

--
-- Indexes for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wishlists_user_id_product_id_unique` (`user_id`,`product_id`),
  ADD KEY `wishlists_product_id_foreign` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `collections`
--
ALTER TABLE `collections`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `collection_product`
--
ALTER TABLE `collection_product`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `contact_message_replies`
--
ALTER TABLE `contact_message_replies`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `fabrics`
--
ALTER TABLE `fabrics`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `measurements`
--
ALTER TABLE `measurements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `not_found_hits`
--
ALTER TABLE `not_found_hits`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `page_sections`
--
ALTER TABLE `page_sections`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `product_related`
--
ALTER TABLE `product_related`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `product_tag`
--
ALTER TABLE `product_tag`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `redirects`
--
ALTER TABLE `redirects`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `return_requests`
--
ALTER TABLE `return_requests`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sequences`
--
ALTER TABLE `sequences`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `size_charts`
--
ALTER TABLE `size_charts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `staff_roles`
--
ALTER TABLE `staff_roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `stock_alerts`
--
ALTER TABLE `stock_alerts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stored_files`
--
ALTER TABLE `stored_files`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tags`
--
ALTER TABLE `tags`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `wishlists`
--
ALTER TABLE `wishlists`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `collection_product`
--
ALTER TABLE `collection_product`
  ADD CONSTRAINT `collection_product_collection_id_foreign` FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `collection_product_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `contact_messages_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contact_messages_matched_order_id_foreign` FOREIGN KEY (`matched_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `contact_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `contact_message_replies`
--
ALTER TABLE `contact_message_replies`
  ADD CONSTRAINT `contact_message_replies_contact_message_id_foreign` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_message_replies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `measurements`
--
ALTER TABLE `measurements`
  ADD CONSTRAINT `measurements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_cod_settled_by_foreign` FOREIGN KEY (`cod_settled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `page_sections`
--
ALTER TABLE `page_sections`
  ADD CONSTRAINT `page_sections_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_fabric_id_foreign` FOREIGN KEY (`fabric_id`) REFERENCES `fabrics` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_size_chart_id_foreign` FOREIGN KEY (`size_chart_id`) REFERENCES `size_charts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_related`
--
ALTER TABLE `product_related`
  ADD CONSTRAINT `product_related_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_related_related_product_id_foreign` FOREIGN KEY (`related_product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_tag`
--
ALTER TABLE `product_tag`
  ADD CONSTRAINT `product_tag_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `return_requests`
--
ALTER TABLE `return_requests`
  ADD CONSTRAINT `return_requests_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_alerts`
--
ALTER TABLE `stock_alerts`
  ADD CONSTRAINT `stock_alerts_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_alerts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_alerts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stored_files`
--
ALTER TABLE `stored_files`
  ADD CONSTRAINT `stored_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
