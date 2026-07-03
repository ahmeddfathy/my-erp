-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 03 يوليو 2026 الساعة 20:10
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `elmagic2`
--

-- --------------------------------------------------------

--
-- بنية الجدول `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `entity_type` varchar(255) NOT NULL,
  `entity_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(255) NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `bosta_webhook_events`
--

CREATE TABLE `bosta_webhook_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `shipment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bosta_id` varchar(255) DEFAULT NULL,
  `tracking_number` varchar(255) DEFAULT NULL,
  `state` int(11) DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `business_reference` varchar(255) DEFAULT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `processing_status` varchar(255) DEFAULT NULL,
  `processing_error` text DEFAULT NULL,
  `event_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('magyk-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1782898124),
('magyk-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1782898124;', 1782898124),
('magyk-cache-spatie.permission.cache', 'a:3:{s:5:\"alias\";a:4:{s:1:\"a\";s:2:\"id\";s:1:\"b\";s:4:\"name\";s:1:\"c\";s:10:\"guard_name\";s:1:\"r\";s:5:\"roles\";}s:11:\"permissions\";a:89:{i:0;a:4:{s:1:\"a\";i:1369;s:1:\"b\";s:10:\"users.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:1;a:4:{s:1:\"a\";i:1370;s:1:\"b\";s:12:\"users.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:2;a:4:{s:1:\"a\";i:1371;s:1:\"b\";s:10:\"users.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:3;a:4:{s:1:\"a\";i:1372;s:1:\"b\";s:12:\"users.delete\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:4;a:4:{s:1:\"a\";i:1373;s:1:\"b\";s:10:\"roles.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:5;a:4:{s:1:\"a\";i:1374;s:1:\"b\";s:12:\"roles.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:6;a:4:{s:1:\"a\";i:1375;s:1:\"b\";s:13:\"stores.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:7;a:4:{s:1:\"a\";i:1376;s:1:\"b\";s:12:\"catalog.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:8;a:4:{s:1:\"a\";i:1377;s:1:\"b\";s:14:\"catalog.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:9;a:3:{s:1:\"a\";i:1378;s:1:\"b\";s:16:\"procurement.view\";s:1:\"c\";s:3:\"web\";}i:10;a:3:{s:1:\"a\";i:1379;s:1:\"b\";s:18:\"procurement.manage\";s:1:\"c\";s:3:\"web\";}i:11;a:4:{s:1:\"a\";i:1380;s:1:\"b\";s:15:\"orders.view_all\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:381;i:1;i:383;i:2;i:384;i:3;i:385;}}i:12;a:4:{s:1:\"a\";i:1381;s:1:\"b\";s:15:\"orders.view_own\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:13;a:4:{s:1:\"a\";i:1382;s:1:\"b\";s:13:\"orders.create\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:383;}}i:14;a:4:{s:1:\"a\";i:1383;s:1:\"b\";s:11:\"orders.edit\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:381;i:1;i:383;i:2;i:384;}}i:15;a:4:{s:1:\"a\";i:1384;s:1:\"b\";s:13:\"orders.assign\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:16;a:4:{s:1:\"a\";i:1385;s:1:\"b\";s:14:\"orders.confirm\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:384;}}i:17;a:4:{s:1:\"a\";i:1386;s:1:\"b\";s:16:\"orders.follow_up\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:384;}}i:18;a:4:{s:1:\"a\";i:1387;s:1:\"b\";s:13:\"orders.cancel\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:19;a:4:{s:1:\"a\";i:1388;s:1:\"b\";s:16:\"orders.add_notes\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:381;i:1;i:383;i:2;i:384;}}i:20;a:4:{s:1:\"a\";i:1389;s:1:\"b\";s:14:\"inventory.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:387;}}i:21;a:4:{s:1:\"a\";i:1390;s:1:\"b\";s:16:\"inventory.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:387;}}i:22;a:4:{s:1:\"a\";i:1391;s:1:\"b\";s:14:\"warehouse.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:387;}}i:23;a:4:{s:1:\"a\";i:1392;s:1:\"b\";s:16:\"warehouse.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:387;}}i:24;a:4:{s:1:\"a\";i:1393;s:1:\"b\";s:13:\"shipping.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:385;}}i:25;a:4:{s:1:\"a\";i:1394;s:1:\"b\";s:15:\"shipping.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:385;}}i:26;a:4:{s:1:\"a\";i:1395;s:1:\"b\";s:12:\"returns.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:5:{i:0;i:381;i:1;i:383;i:2;i:384;i:3;i:387;i:4;i:389;}}i:27;a:4:{s:1:\"a\";i:1396;s:1:\"b\";s:14:\"returns.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:4:{i:0;i:381;i:1;i:383;i:2;i:384;i:3;i:387;}}i:28;a:4:{s:1:\"a\";i:1397;s:1:\"b\";s:15:\"accounting.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:389;}}i:29;a:4:{s:1:\"a\";i:1398;s:1:\"b\";s:17:\"accounting.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:389;}}i:30;a:4:{s:1:\"a\";i:1399;s:1:\"b\";s:12:\"finance.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:389;}}i:31;a:3:{s:1:\"a\";i:1400;s:1:\"b\";s:7:\"hr.view\";s:1:\"c\";s:3:\"web\";}i:32;a:3:{s:1:\"a\";i:1401;s:1:\"b\";s:9:\"hr.manage\";s:1:\"c\";s:3:\"web\";}i:33;a:4:{s:1:\"a\";i:1402;s:1:\"b\";s:8:\"crm.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:34;a:4:{s:1:\"a\";i:1403;s:1:\"b\";s:10:\"crm.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:35;a:4:{s:1:\"a\";i:1404;s:1:\"b\";s:12:\"reports.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:36;a:3:{s:1:\"a\";i:1405;s:1:\"b\";s:10:\"hr.approve\";s:1:\"c\";s:3:\"web\";}i:37;a:4:{s:1:\"a\";i:1406;s:1:\"b\";s:15:\"settings.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:38;a:4:{s:1:\"a\";i:1407;s:1:\"b\";s:16:\"templates.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:381;}}i:39;a:4:{s:1:\"a\";i:1408;s:1:\"b\";s:22:\"orders.edit_financials\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:384;}}i:40;a:4:{s:1:\"a\";i:1409;s:1:\"b\";s:17:\"orders.set_status\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:385;}}i:41;a:4:{s:1:\"a\";i:1410;s:1:\"b\";s:17:\"warehouse.reports\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:387;}}i:42;a:4:{s:1:\"a\";i:1411;s:1:\"b\";s:17:\"shipping.waybills\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:385;}}i:43;a:4:{s:1:\"a\";i:1412;s:1:\"b\";s:20:\"accounting.reconcile\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:389;}}i:44;a:4:{s:1:\"a\";i:1413;s:1:\"b\";s:21:\"finance.profitability\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:389;}}i:45;a:4:{s:1:\"a\";i:1414;s:1:\"b\";s:17:\"reports.financial\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:381;i:1;i:389;}}i:46;a:3:{s:1:\"a\";i:1415;s:1:\"b\";s:10:\"users.view\";s:1:\"c\";s:7:\"sanctum\";}i:47;a:3:{s:1:\"a\";i:1416;s:1:\"b\";s:12:\"users.create\";s:1:\"c\";s:7:\"sanctum\";}i:48;a:3:{s:1:\"a\";i:1417;s:1:\"b\";s:10:\"users.edit\";s:1:\"c\";s:7:\"sanctum\";}i:49;a:3:{s:1:\"a\";i:1418;s:1:\"b\";s:12:\"users.delete\";s:1:\"c\";s:7:\"sanctum\";}i:50;a:3:{s:1:\"a\";i:1419;s:1:\"b\";s:10:\"roles.view\";s:1:\"c\";s:7:\"sanctum\";}i:51;a:3:{s:1:\"a\";i:1420;s:1:\"b\";s:12:\"roles.manage\";s:1:\"c\";s:7:\"sanctum\";}i:52;a:3:{s:1:\"a\";i:1421;s:1:\"b\";s:13:\"stores.manage\";s:1:\"c\";s:7:\"sanctum\";}i:53;a:3:{s:1:\"a\";i:1422;s:1:\"b\";s:15:\"settings.manage\";s:1:\"c\";s:7:\"sanctum\";}i:54;a:3:{s:1:\"a\";i:1423;s:1:\"b\";s:16:\"templates.manage\";s:1:\"c\";s:7:\"sanctum\";}i:55;a:3:{s:1:\"a\";i:1424;s:1:\"b\";s:12:\"catalog.view\";s:1:\"c\";s:7:\"sanctum\";}i:56;a:3:{s:1:\"a\";i:1425;s:1:\"b\";s:14:\"catalog.manage\";s:1:\"c\";s:7:\"sanctum\";}i:57;a:3:{s:1:\"a\";i:1426;s:1:\"b\";s:15:\"orders.view_all\";s:1:\"c\";s:7:\"sanctum\";}i:58;a:3:{s:1:\"a\";i:1427;s:1:\"b\";s:15:\"orders.view_own\";s:1:\"c\";s:7:\"sanctum\";}i:59;a:3:{s:1:\"a\";i:1428;s:1:\"b\";s:13:\"orders.create\";s:1:\"c\";s:7:\"sanctum\";}i:60;a:3:{s:1:\"a\";i:1429;s:1:\"b\";s:11:\"orders.edit\";s:1:\"c\";s:7:\"sanctum\";}i:61;a:3:{s:1:\"a\";i:1430;s:1:\"b\";s:22:\"orders.edit_financials\";s:1:\"c\";s:7:\"sanctum\";}i:62;a:3:{s:1:\"a\";i:1431;s:1:\"b\";s:13:\"orders.assign\";s:1:\"c\";s:7:\"sanctum\";}i:63;a:3:{s:1:\"a\";i:1432;s:1:\"b\";s:14:\"orders.confirm\";s:1:\"c\";s:7:\"sanctum\";}i:64;a:3:{s:1:\"a\";i:1433;s:1:\"b\";s:17:\"orders.set_status\";s:1:\"c\";s:7:\"sanctum\";}i:65;a:3:{s:1:\"a\";i:1434;s:1:\"b\";s:16:\"orders.follow_up\";s:1:\"c\";s:7:\"sanctum\";}i:66;a:3:{s:1:\"a\";i:1435;s:1:\"b\";s:13:\"orders.cancel\";s:1:\"c\";s:7:\"sanctum\";}i:67;a:3:{s:1:\"a\";i:1436;s:1:\"b\";s:16:\"orders.add_notes\";s:1:\"c\";s:7:\"sanctum\";}i:68;a:3:{s:1:\"a\";i:1437;s:1:\"b\";s:14:\"inventory.view\";s:1:\"c\";s:7:\"sanctum\";}i:69;a:3:{s:1:\"a\";i:1438;s:1:\"b\";s:16:\"inventory.manage\";s:1:\"c\";s:7:\"sanctum\";}i:70;a:3:{s:1:\"a\";i:1439;s:1:\"b\";s:14:\"warehouse.view\";s:1:\"c\";s:7:\"sanctum\";}i:71;a:3:{s:1:\"a\";i:1440;s:1:\"b\";s:16:\"warehouse.manage\";s:1:\"c\";s:7:\"sanctum\";}i:72;a:3:{s:1:\"a\";i:1441;s:1:\"b\";s:17:\"warehouse.reports\";s:1:\"c\";s:7:\"sanctum\";}i:73;a:3:{s:1:\"a\";i:1442;s:1:\"b\";s:13:\"shipping.view\";s:1:\"c\";s:7:\"sanctum\";}i:74;a:3:{s:1:\"a\";i:1443;s:1:\"b\";s:15:\"shipping.manage\";s:1:\"c\";s:7:\"sanctum\";}i:75;a:3:{s:1:\"a\";i:1444;s:1:\"b\";s:17:\"shipping.waybills\";s:1:\"c\";s:7:\"sanctum\";}i:76;a:3:{s:1:\"a\";i:1445;s:1:\"b\";s:12:\"returns.view\";s:1:\"c\";s:7:\"sanctum\";}i:77;a:3:{s:1:\"a\";i:1446;s:1:\"b\";s:14:\"returns.manage\";s:1:\"c\";s:7:\"sanctum\";}i:78;a:3:{s:1:\"a\";i:1447;s:1:\"b\";s:15:\"accounting.view\";s:1:\"c\";s:7:\"sanctum\";}i:79;a:3:{s:1:\"a\";i:1448;s:1:\"b\";s:17:\"accounting.manage\";s:1:\"c\";s:7:\"sanctum\";}i:80;a:3:{s:1:\"a\";i:1449;s:1:\"b\";s:20:\"accounting.reconcile\";s:1:\"c\";s:7:\"sanctum\";}i:81;a:3:{s:1:\"a\";i:1450;s:1:\"b\";s:12:\"finance.view\";s:1:\"c\";s:7:\"sanctum\";}i:82;a:3:{s:1:\"a\";i:1451;s:1:\"b\";s:21:\"finance.profitability\";s:1:\"c\";s:7:\"sanctum\";}i:83;a:3:{s:1:\"a\";i:1452;s:1:\"b\";s:7:\"hr.view\";s:1:\"c\";s:7:\"sanctum\";}i:84;a:3:{s:1:\"a\";i:1453;s:1:\"b\";s:9:\"hr.manage\";s:1:\"c\";s:7:\"sanctum\";}i:85;a:3:{s:1:\"a\";i:1454;s:1:\"b\";s:8:\"crm.view\";s:1:\"c\";s:7:\"sanctum\";}i:86;a:3:{s:1:\"a\";i:1455;s:1:\"b\";s:10:\"crm.manage\";s:1:\"c\";s:7:\"sanctum\";}i:87;a:3:{s:1:\"a\";i:1456;s:1:\"b\";s:12:\"reports.view\";s:1:\"c\";s:7:\"sanctum\";}i:88;a:3:{s:1:\"a\";i:1457;s:1:\"b\";s:17:\"reports.financial\";s:1:\"c\";s:7:\"sanctum\";}}s:5:\"roles\";a:6:{i:0;a:3:{s:1:\"a\";i:381;s:1:\"b\";s:5:\"admin\";s:1:\"c\";s:3:\"web\";}i:1;a:3:{s:1:\"a\";i:383;s:1:\"b\";s:10:\"moderation\";s:1:\"c\";s:3:\"web\";}i:2;a:3:{s:1:\"a\";i:384;s:1:\"b\";s:12:\"confirmation\";s:1:\"c\";s:3:\"web\";}i:3;a:3:{s:1:\"a\";i:385;s:1:\"b\";s:13:\"shipping_team\";s:1:\"c\";s:3:\"web\";}i:4;a:3:{s:1:\"a\";i:387;s:1:\"b\";s:17:\"warehouse_manager\";s:1:\"c\";s:3:\"web\";}i:5;a:3:{s:1:\"a\";i:389;s:1:\"b\";s:10:\"accountant\";s:1:\"c\";s:3:\"web\";}}}', 1782926175);

-- --------------------------------------------------------

--
-- بنية الجدول `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `campaigns`
--

CREATE TABLE `campaigns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `platform` varchar(30) NOT NULL,
  `budget` decimal(12,2) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `cash_accounts`
--

CREATE TABLE `cash_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `account_type` varchar(30) NOT NULL DEFAULT 'cash',
  `institution` varchar(255) DEFAULT NULL,
  `account_identifier` varchar(80) DEFAULT NULL,
  `bank_account_number` varchar(40) DEFAULT NULL,
  `iban` varchar(34) DEFAULT NULL,
  `branch` varchar(120) DEFAULT NULL,
  `current_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `cash_accounts`
--

INSERT INTO `cash_accounts` (`id`, `name`, `account_type`, `institution`, `account_identifier`, `bank_account_number`, `iban`, `branch`, `current_balance`, `is_active`, `sort_order`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'فودافون كاش', 'e_wallet', 'فودافون كاش', '01095797517', NULL, NULL, NULL, 0.00, 1, 0, NULL, 22, '2026-05-12 16:35:38', '2026-07-01 10:06:12'),
(2, 'خزينة اختبار', 'cash', NULL, NULL, NULL, NULL, NULL, 9910.00, 1, 0, NULL, 14, '2026-07-01 09:24:19', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `cash_account_transactions`
--

CREATE TABLE `cash_account_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cash_account_id` bigint(20) UNSIGNED NOT NULL,
  `direction` varchar(10) NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `balance_after` decimal(14,2) NOT NULL,
  `reference_type` varchar(40) NOT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `cash_account_transactions`
--

INSERT INTO `cash_account_transactions` (`id`, `cash_account_id`, `direction`, `amount`, `balance_after`, `reference_type`, `reference_id`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 2, 'out', 90.00, 9910.00, 'order_return', 1, 'رد مبلغ مرتجع للطلب #ORD-TEST-A-1782901043', 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(2, 2, 'out', 90.00, 9910.00, 'order_return', 4, 'رد مبلغ مرتجع للطلب #ORD-TEST-A-1782901367', 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `collections`
--

CREATE TABLE `collections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `collection_type` varchar(50) NOT NULL DEFAULT 'order_collection',
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `shipment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `financial_status` varchar(30) NOT NULL,
  `source` varchar(40) DEFAULT NULL,
  `external_reference` varchar(120) DEFAULT NULL,
  `collected_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gross_cod_amount` decimal(12,2) DEFAULT NULL,
  `net_collected_amount` decimal(12,2) DEFAULT NULL,
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_cost_diff` decimal(12,2) NOT NULL DEFAULT 0.00,
  `provider_total_fees` decimal(12,2) DEFAULT NULL,
  `provider_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_payload`)),
  `reconciled_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `collections`
--

INSERT INTO `collections` (`id`, `order_id`, `collection_type`, `reference_type`, `reference_id`, `shipment_id`, `financial_status`, `source`, `external_reference`, `collected_amount`, `gross_cod_amount`, `net_collected_amount`, `shipping_cost`, `shipping_cost_diff`, `provider_total_fees`, `provider_payload`, `reconciled_at`, `notes`, `approved_by`, `approved_at`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 2, 'failure_fee', 'order_return', 2, 2, 'returned', NULL, NULL, 0.00, NULL, NULL, 15.00, 0.00, NULL, NULL, NULL, 'تسجيل فشل شحن مرتجع (التحمل: المتجر)', NULL, NULL, 14, NULL, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(2, 3, 'failure_fee', 'order_return', 3, 3, 'returned', NULL, NULL, 0.00, NULL, NULL, 20.00, 0.00, NULL, NULL, NULL, 'تسجيل فشل شحن مرتجع (التحمل: العميل)', NULL, NULL, 14, NULL, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(3, 5, 'failure_fee', 'order_return', 5, 5, 'returned', NULL, NULL, 0.00, NULL, NULL, 15.00, 0.00, NULL, NULL, NULL, 'تسجيل فشل شحن مرتجع (التحمل: المتجر)', NULL, NULL, 14, NULL, '2026-07-01 10:22:48', '2026-07-01 10:22:48'),
(4, 6, 'failure_fee', 'order_return', 6, 6, 'returned', NULL, NULL, 0.00, NULL, NULL, 20.00, 0.00, NULL, NULL, NULL, 'تسجيل فشل شحن مرتجع (التحمل: العميل)', NULL, NULL, 14, NULL, '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `colors`
--

CREATE TABLE `colors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `hex_code` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `colors`
--

INSERT INTO `colors` (`id`, `name`, `hex_code`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'احمر', '#cf2a2a', 74, NULL, '2026-04-20 20:45:43', '2026-04-20 20:45:43'),
(2, 'mmm', '#000000', 22, NULL, '2026-05-27 15:17:01', '2026-05-27 15:17:01'),
(3, 'أسود', '#000000', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(4, 'أبيض', '#FFFFFF', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(5, 'بني', '#8B4513', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(6, 'كحلي', '#1B2A4A', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(7, 'رمادي', '#808080', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(8, 'بيج', '#F5F0E8', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(9, 'أحمر', '#CC0000', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(10, 'كاميل', '#C19A6B', 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18');

-- --------------------------------------------------------

--
-- بنية الجدول `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `secondary_phone` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `governorate` varchar(255) DEFAULT NULL,
  `follow_up_status` varchar(255) DEFAULT NULL,
  `last_order_date` timestamp NULL DEFAULT NULL,
  `total_purchases` decimal(12,2) NOT NULL DEFAULT 0.00,
  `orders_count` int(11) NOT NULL DEFAULT 0,
  `region` varchar(255) DEFAULT NULL,
  `total_orders` int(11) NOT NULL DEFAULT 0,
  `total_spent` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_returned` int(11) NOT NULL DEFAULT 0,
  `is_blacklisted` tinyint(1) NOT NULL DEFAULT 0,
  `blacklist_reason` varchar(255) DEFAULT NULL,
  `last_order_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `customer_followups`
--

CREATE TABLE `customer_followups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `followup_type_id` bigint(20) UNSIGNED NOT NULL,
  `scheduled_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_date` timestamp NULL DEFAULT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled','missed') NOT NULL DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `next_followup_date` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `customer_refunds`
--

CREATE TABLE `customer_refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `order_return_id` bigint(20) UNSIGNED DEFAULT NULL,
  `exchange_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `paid_by` bigint(20) UNSIGNED DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `customer_refunds`
--

INSERT INTO `customer_refunds` (`id`, `order_id`, `order_return_id`, `exchange_id`, `amount`, `status`, `paid_by`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 3, 1, NULL, 90.00, 'paid', 14, '2026-07-01 09:24:23', '2026-07-01 09:24:23', '2026-07-01 09:24:23'),
(2, 6, 4, NULL, 90.00, 'paid', 14, '2026-07-01 09:45:21', '2026-07-01 09:45:21', '2026-07-01 09:45:21'),
(3, 9, 7, NULL, 90.00, 'paid', 14, '2026-07-01 09:45:48', '2026-07-01 09:45:48', '2026-07-01 09:45:48'),
(4, 1, 1, NULL, 90.00, 'paid', 14, '2026-07-01 09:59:00', '2026-07-01 09:59:00', '2026-07-01 09:59:00'),
(5, 2, 1, NULL, 90.00, 'paid', 14, '2026-07-01 10:05:14', '2026-07-01 10:05:14', '2026-07-01 10:05:14'),
(6, 1, 1, NULL, 90.00, 'paid', 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(7, 4, 4, NULL, 90.00, 'paid', 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `departments`
--

CREATE TABLE `departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `department_approvers`
--

CREATE TABLE `department_approvers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `employees`
--

CREATE TABLE `employees` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `base_salary` decimal(10,2) NOT NULL DEFAULT 0.00,
  `hire_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `employee_advances`
--

CREATE TABLE `employee_advances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `advance_date` date NOT NULL,
  `status` enum('pending','deducted','cancelled') NOT NULL DEFAULT 'pending',
  `rejection_reason` varchar(255) DEFAULT NULL,
  `submitted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `deducted_in_period_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `exchanges`
--

CREATE TABLE `exchanges` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `new_order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `new_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `reason` varchar(500) NOT NULL,
  `reason_category` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `return_waybill` varchar(255) DEFAULT NULL,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delegate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actual_shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `loss_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee_bearer` varchar(30) NOT NULL DEFAULT 'customer',
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `price_difference` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refund_status` varchar(30) NOT NULL DEFAULT 'pending',
  `warehouse_received_at` timestamp NULL DEFAULT NULL,
  `accountant_approved_at` timestamp NULL DEFAULT NULL,
  `accountant_approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `refund_approved_at` timestamp NULL DEFAULT NULL,
  `refund_approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `cash_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `refund_paid_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category` varchar(50) NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sub_category` varchar(100) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` varchar(500) NOT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expense_scope` varchar(20) NOT NULL DEFAULT 'business',
  `beneficiary_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cash_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `expense_date` date NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `expenses`
--

INSERT INTO `expenses` (`id`, `category`, `category_id`, `sub_category`, `amount`, `description`, `receipt_path`, `recorded_by`, `store_id`, `reference_type`, `reference_id`, `expense_scope`, `beneficiary_user_id`, `cash_account_id`, `expense_date`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'مصاريف الشحن', 12, 'return_pickup_failed', 15.00, 'تكلفة فشل استرجاع للطلب ORD-TEST-B-1782901043 (متحملها: المتجر)', NULL, NULL, 48, 'return_pickup_failed', 2, 'business', NULL, NULL, '2026-07-01', 14, NULL, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL),
(2, 'مصاريف الشحن', 12, 'return_pickup_failed', 20.00, 'تكلفة فشل استرجاع للطلب ORD-TEST-C-1782901043 (متحملها: العميل)', NULL, NULL, 48, 'return_pickup_failed', 3, 'business', NULL, NULL, '2026-07-01', 14, NULL, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL),
(3, 'مصاريف الشحن', 12, 'return_pickup_failed', 15.00, 'تكلفة فشل استرجاع للطلب ORD-TEST-B-1782901368 (متحملها: المتجر)', NULL, NULL, 48, 'return_pickup_failed', 5, 'business', NULL, NULL, '2026-07-01', 14, NULL, '2026-07-01 10:22:48', '2026-07-01 10:22:48', NULL),
(4, 'مصاريف الشحن', 12, 'return_pickup_failed', 20.00, 'تكلفة فشل استرجاع للطلب ORD-TEST-C-1782901368 (متحملها: العميل)', NULL, NULL, 48, 'return_pickup_failed', 6, 'business', NULL, NULL, '2026-07-01', 14, NULL, '2026-07-01 10:22:48', '2026-07-01 10:22:48', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#64748b',
  `icon` varchar(50) NOT NULL DEFAULT 'circle',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `color`, `icon`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'إيجارات', '#6366f1', 'home', 1, 1, NULL, '2026-04-14 15:40:07', '2026-04-14 15:40:07', NULL),
(2, 'رواتب وأجور', '#0ea5e9', 'users', 2, 1, NULL, '2026-04-14 15:40:07', '2026-04-14 15:40:07', NULL),
(3, 'تسويق وإعلانات', '#f59e0b', 'megaphone', 3, 1, NULL, '2026-04-14 15:40:07', '2026-04-14 15:40:07', NULL),
(9, 'ايجار', '#dc2626', 'circle', 0, 1, 22, '2026-05-12 16:01:20', '2026-05-12 16:01:20', NULL),
(12, 'مصاريف الشحن', '#dc2626', 'truck', 0, 1, 14, '2026-07-01 09:24:23', '2026-07-01 09:24:23', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `expense_category_items`
--

CREATE TABLE `expense_category_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `expense_category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `expense_category_items`
--

INSERT INTO `expense_category_items` (`id`, `expense_category_id`, `name`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 9, 'ايجار', 0, 1, 22, '2026-05-14 19:22:11', '2026-05-14 19:22:11'),
(2, 2, 'قبض محمد احمد', 0, 1, 22, '2026-05-27 15:28:31', '2026-05-27 15:28:31'),
(3, 2, 'قبض ابراهيم', 0, 1, 22, '2026-05-27 15:28:38', '2026-05-27 15:28:38');

-- --------------------------------------------------------

--
-- بنية الجدول `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `followup_logs`
--

CREATE TABLE `followup_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_followup_id` bigint(20) UNSIGNED NOT NULL,
  `action_type` enum('call','sms','whatsapp','email','note') NOT NULL DEFAULT 'note',
  `contact_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`contact_details`)),
  `message_content` text DEFAULT NULL,
  `response` text DEFAULT NULL,
  `status` enum('successful','failed','pending') NOT NULL DEFAULT 'pending',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `followup_types`
--

CREATE TABLE `followup_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `default_message` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `followup_types`
--

INSERT INTO `followup_types` (`id`, `store_id`, `name`, `description`, `default_message`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, NULL, 'انتظار رد العميل', 'متابعة تلقائية عندما لا يرد العميل ويوضع الطلب في قيد الانتظار', 'مرحباً {customer_name}، نود تذكيرك بطلبك رقم {order_number}. يرجى الرد لتأكيد الطلب.', 1, NULL, '2026-05-20 17:00:02', '2026-05-20 17:00:02'),
(2, NULL, 'متابعة طلب جديد', 'متابعة مع العميل بعد تقديم الطلب للتأكيد', 'مرحباً {customer_name}، نشكرك على طلبك رقم {order_number}. نود التأكيد على تفاصيل الطلب.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(3, NULL, 'متابعة بعد التوصيل', 'متابعة مع العميل بعد استلام الطلب', 'مرحباً {customer_name}، نأمل أن يكون طلبك قد وصل بحالة جيدة. نود معرفة رأيك في المنتج.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(4, NULL, 'متابعة طلب ملغي', 'متابعة مع العميل بعد إلغاء الطلب لمعرفة السبب', 'مرحباً {customer_name}، لاحظنا أنك ألغيت طلبك. نود معرفة السبب لتحسين خدماتنا.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(5, NULL, 'متابعة عميل غير نشط', 'متابعة مع العملاء الذين لم يطلبوا منذ فترة', 'مرحباً {customer_name}، اشتقنا لك! لدينا عروض جديدة قد تهمك.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(6, NULL, 'متابعة شكوى', 'متابعة مع العميل بعد تقديم شكوى', 'مرحباً {customer_name}، نود التأكد من حل مشكلتك بشكل مرضي.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(7, NULL, 'متابعة مرتجع', 'متابعة مع العميل بعد إرجاع منتج', 'مرحباً {customer_name}، نود التأكد من استلامك للمبلغ المسترد أو المنتج البديل.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(8, NULL, 'متابعة عرض خاص', 'متابعة مع العملاء المميزين لعروض خاصة', 'مرحباً {customer_name}، لديك عرض خاص كعميل مميز!', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(9, NULL, 'تذكير بسلة مهجورة', 'تذكير العميل بمنتجات في السلة لم يكمل شراءها', 'مرحباً {customer_name}، لاحظنا أنك تركت منتجات في سلتك. هل تحتاج مساعدة؟', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(10, NULL, 'طلب تقييم', 'طلب تقييم من العميل بعد الشراء', 'مرحباً {customer_name}، نود أن نسمع رأيك في تجربتك معنا.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(11, NULL, 'متابعة دورية', 'متابعة دورية مع العملاء المهمين', 'مرحباً {customer_name}، نود الاطمئنان عليك ومعرفة إذا كنت تحتاج أي شيء.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(12, NULL, 'انتظار رد العميل', 'متابعة تلقائية عندما لا يرد العميل ويوضع الطلب في قيد الانتظار', 'مرحباً {customer_name}، نود تذكيرك بطلبك رقم {order_number}. يرجى الرد لتأكيد الطلب.', 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19');

-- --------------------------------------------------------

--
-- بنية الجدول `follow_up_messages`
--

CREATE TABLE `follow_up_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `follow_up_id` bigint(20) UNSIGNED NOT NULL,
  `message_content` text NOT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `delivery_status` varchar(255) DEFAULT NULL,
  `response_received_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `import_logs`
--

CREATE TABLE `import_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `filename` varchar(255) NOT NULL,
  `total_rows` int(11) NOT NULL DEFAULT 0,
  `imported_count` int(11) NOT NULL DEFAULT 0,
  `updated_count` int(11) NOT NULL DEFAULT 0,
  `skipped_count` int(11) NOT NULL DEFAULT 0,
  `errors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`errors`)),
  `column_mapping` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`column_mapping`)),
  `status` enum('processing','completed','failed') NOT NULL DEFAULT 'processing',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `internal_notifications`
--

CREATE TABLE `internal_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `internal_notifications`
--

INSERT INTO `internal_notifications` (`id`, `user_id`, `type`, `title`, `body`, `data`, `is_read`, `read_at`, `reference_type`, `reference_id`, `created_at`, `updated_at`) VALUES
(8, 73, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-6EENZXD4IOVC ومحتاج توزيع', '{\"order_id\":45}', 0, NULL, 'order', 45, '2026-04-20 20:52:56', '2026-04-20 20:52:56'),
(10, 15, 'order_assigned', 'تم تعيين أوردر لك', 'تم تعيين الأوردر #ORD-ZTZCOLVMA3YB لك للمتابعة', '{\"order_id\":5}', 0, NULL, 'order', 5, '2026-05-15 16:11:56', '2026-05-15 16:11:56'),
(12, 15, 'order_assigned', 'تم تعيين أوردر لك', 'تم تعيين الأوردر #ORD-7VRJDNE4AWRO لك للمتابعة', '{\"order_id\":6}', 0, NULL, 'order', 6, '2026-05-15 16:24:58', '2026-05-15 16:24:58'),
(13, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-I4ITXSQAGTV7 ومحتاج توزيع', '{\"order_id\":21}', 0, NULL, 'order', 21, '2026-05-22 08:58:14', '2026-05-22 08:58:14'),
(14, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-I4ITXSQAGTV7 ومحتاج توزيع', '{\"order_id\":21}', 0, NULL, 'order', 21, '2026-05-22 08:58:14', '2026-05-22 08:58:14'),
(15, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-WUBY31QHG1ET ومحتاج توزيع', '{\"order_id\":22}', 0, NULL, 'order', 22, '2026-05-28 10:04:40', '2026-05-28 10:04:40'),
(16, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-WUBY31QHG1ET ومحتاج توزيع', '{\"order_id\":22}', 0, NULL, 'order', 22, '2026-05-28 10:04:40', '2026-05-28 10:04:40'),
(17, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-SXQVAQMYTDA9 ومحتاج توزيع', '{\"order_id\":23}', 0, NULL, 'order', 23, '2026-05-28 12:21:50', '2026-05-28 12:21:50'),
(18, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-SXQVAQMYTDA9 ومحتاج توزيع', '{\"order_id\":23}', 0, NULL, 'order', 23, '2026-05-28 12:21:50', '2026-05-28 12:21:50'),
(19, 15, 'order_assigned', 'تم تعيين أوردر لك', 'تم تعيين الأوردر #ORD-WUBY31QHG1ET لك للمتابعة', '{\"order_id\":22}', 0, NULL, 'order', 22, '2026-05-30 07:34:53', '2026-05-30 07:34:53'),
(20, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-ZSFVLEARGPFN ومحتاج توزيع', '{\"order_id\":24}', 0, NULL, 'order', 24, '2026-05-30 08:55:15', '2026-05-30 08:55:15'),
(21, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-ZSFVLEARGPFN ومحتاج توزيع', '{\"order_id\":24}', 0, NULL, 'order', 24, '2026-05-30 08:55:15', '2026-05-30 08:55:15'),
(22, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-XA4K1N0VC1SR ومحتاج توزيع', '{\"order_id\":26}', 0, NULL, 'order', 26, '2026-05-30 09:11:15', '2026-05-30 09:11:15'),
(23, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-XA4K1N0VC1SR ومحتاج توزيع', '{\"order_id\":26}', 0, NULL, 'order', 26, '2026-05-30 09:11:15', '2026-05-30 09:11:15'),
(24, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-06-30 19:56:43', '2026-06-30 19:56:43'),
(25, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-06-30 19:56:43', '2026-06-30 19:56:43'),
(26, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-06-30 20:00:40', '2026-06-30 20:00:40'),
(27, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-06-30 20:00:40', '2026-06-30 20:00:40'),
(28, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-06-30 20:05:17', '2026-06-30 20:05:17'),
(29, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-06-30 20:05:17', '2026-06-30 20:05:17'),
(30, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-2 ومحتاج توزيع', '{\"order_id\":2}', 0, NULL, 'order', 2, '2026-06-30 20:19:46', '2026-06-30 20:19:46'),
(31, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-2 ومحتاج توزيع', '{\"order_id\":2}', 0, NULL, 'order', 2, '2026-06-30 20:19:46', '2026-06-30 20:19:46'),
(32, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-07-01 09:52:04', '2026-07-01 09:52:04'),
(33, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-07-01 09:52:04', '2026-07-01 09:52:04'),
(34, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":4}', 0, NULL, 'order', 4, '2026-07-01 09:59:21', '2026-07-01 09:59:21'),
(35, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":4}', 0, NULL, 'order', 4, '2026-07-01 09:59:21', '2026-07-01 09:59:21'),
(36, 22, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-07-01 10:03:19', '2026-07-01 10:03:19'),
(37, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع', '{\"order_id\":1}', 0, NULL, 'order', 1, '2026-07-01 10:03:19', '2026-07-01 10:03:19');

-- --------------------------------------------------------

--
-- بنية الجدول `inventory_records`
--

CREATE TABLE `inventory_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` enum('inbound','outbound','reserved','unreserved','inventory') NOT NULL COMMENT 'Operation type',
  `quantity` int(11) NOT NULL COMMENT 'Quantity (positive or negative)',
  `reference_type` varchar(255) DEFAULT NULL COMMENT 'Polymorphic reference type',
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Polymorphic reference ID',
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `jobs`
--

INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(26, 'default', '{\"uuid\":\"471a6481-addb-4b8b-ad2c-3582874541cd\",\"displayName\":\"App\\\\Events\\\\ExpenseCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:30:\\\"App\\\\Events\\\\ExpenseCreatedEvent\\\":5:{s:9:\\\"expenseId\\\";i:2;s:6:\\\"action\\\";s:7:\\\"created\\\";s:6:\\\"amount\\\";d:2000;s:8:\\\"category\\\";s:10:\\\"ايجار\\\";s:7:\\\"storeId\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779895757,\"delay\":null}', 0, NULL, 1779895757, 1779895757),
(27, 'default', '{\"uuid\":\"56ad3ee1-163d-40bf-94c0-84d5468b281e\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-WUBY31QHG1ET ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:22;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-28T10:04:40.623584Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779962680,\"delay\":null}', 0, NULL, 1779962680, 1779962680),
(28, 'default', '{\"uuid\":\"1f2f0b59-dd9b-4221-a64f-53db1cc6c852\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-WUBY31QHG1ET ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:22;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-28T10:04:40.623584Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779962680,\"delay\":null}', 0, NULL, 1779962680, 1779962680),
(29, 'default', '{\"uuid\":\"a9c3cb0f-bb0a-4280-99ce-7f0f79ccf30b\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:22;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-WUBY31QHG1ET\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";s:11:\\\"totalAmount\\\";d:200;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779962680,\"delay\":null}', 0, NULL, 1779962680, 1779962680),
(30, 'default', '{\"uuid\":\"058198a8-2025-4541-a702-9e5562967d18\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-SXQVAQMYTDA9 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:23;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-28T12:21:50.143483Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779970911,\"delay\":null}', 0, NULL, 1779970911, 1779970911),
(31, 'default', '{\"uuid\":\"9c8a06c6-099e-4a4f-8582-149225583468\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-SXQVAQMYTDA9 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:23;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-28T12:21:50.143483Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779970911,\"delay\":null}', 0, NULL, 1779970911, 1779970911),
(32, 'default', '{\"uuid\":\"10e8214a-e1ac-43dc-9fa4-4d100702ed37\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:23;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-SXQVAQMYTDA9\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";s:11:\\\"totalAmount\\\";d:200;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1779970911,\"delay\":null}', 0, NULL, 1779970911, 1779970911),
(33, 'default', '{\"uuid\":\"70d5a8d9-dd90-4d28-b52e-eeed45a782f6\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:21;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-I4ITXSQAGTV7\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780091516,\"delay\":null}', 0, NULL, 1780091516, 1780091516),
(34, 'default', '{\"uuid\":\"41f994b7-f795-4daa-bd6a-c1be8440c526\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:23;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-SXQVAQMYTDA9\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780091590,\"delay\":null}', 0, NULL, 1780091590, 1780091590),
(35, 'default', '{\"uuid\":\"e3b4d169-a937-4275-a9a6-45d2661b25c8\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:15;s:14:\\\"notificationId\\\";i:19;s:4:\\\"type\\\";s:14:\\\"order_assigned\\\";s:5:\\\"title\\\";s:31:\\\"تم تعيين أوردر لك\\\";s:4:\\\"body\\\";s:70:\\\"تم تعيين الأوردر #ORD-WUBY31QHG1ET لك للمتابعة\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:22;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-30T07:34:53.000000Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780126494,\"delay\":null}', 0, NULL, 1780126494, 1780126494),
(36, 'default', '{\"uuid\":\"6e527e62-9d1f-44e8-95bf-94f20f13a07c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:23;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-SXQVAQMYTDA9\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128121,\"delay\":null}', 0, NULL, 1780128121, 1780128121),
(37, 'default', '{\"uuid\":\"58571da8-ed2f-46f5-abec-ddf17e23e8ca\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:23;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-SXQVAQMYTDA9\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128326,\"delay\":null}', 0, NULL, 1780128326, 1780128326),
(38, 'default', '{\"uuid\":\"b77fdefc-8990-4edb-8df0-f793c48baed9\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:14:\\\"return_restore\\\";s:9:\\\"qtyChange\\\";i:1;s:15:\\\"newAvailableQty\\\";i:2;s:14:\\\"newReservedQty\\\";i:0;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128344,\"delay\":null}', 0, NULL, 1780128344, 1780128344),
(39, 'default', '{\"uuid\":\"890f2271-bccd-49f7-b2cb-f9b63310697c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:23;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-SXQVAQMYTDA9\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128344,\"delay\":null}', 0, NULL, 1780128344, 1780128344),
(40, 'default', '{\"uuid\":\"b4502728-0b20-4503-b8a6-5548a7188064\",\"displayName\":\"App\\\\Events\\\\ExpenseCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:30:\\\"App\\\\Events\\\\ExpenseCreatedEvent\\\":5:{s:9:\\\"expenseId\\\";i:3;s:6:\\\"action\\\";s:7:\\\"created\\\";s:6:\\\"amount\\\";d:100;s:8:\\\"category\\\";s:21:\\\"خسارة مرتجع\\\";s:7:\\\"storeId\\\";i:46;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128344,\"delay\":null}', 0, NULL, 1780128344, 1780128344),
(41, 'default', '{\"uuid\":\"a87b8ee9-e6d6-4861-a8ca-e4d3f97f29b8\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:20;s:11:\\\"orderNumber\\\";s:7:\\\"-000001\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128662,\"delay\":null}', 0, NULL, 1780128662, 1780128662),
(42, 'default', '{\"uuid\":\"fb19fd85-573e-4523-8cbb-7177d8f2d0df\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:20;s:11:\\\"orderNumber\\\";s:7:\\\"-000001\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128673,\"delay\":null}', 0, NULL, 1780128673, 1780128673),
(43, 'default', '{\"uuid\":\"3623596e-d418-45ac-aded-da50431d53d1\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:5:\\\"reset\\\";s:7:\\\"orderId\\\";i:20;s:11:\\\"orderNumber\\\";s:7:\\\"-000001\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128679,\"delay\":null}', 0, NULL, 1780128679, 1780128679),
(44, 'default', '{\"uuid\":\"6275fdea-1ba9-4ecd-b2d5-e18ce5e5a665\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:20;s:11:\\\"orderNumber\\\";s:7:\\\"-000001\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780128684,\"delay\":null}', 0, NULL, 1780128684, 1780128684),
(45, 'default', '{\"uuid\":\"71b82305-c295-401e-84c1-badb31118158\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:47;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:14:\\\"return_restore\\\";s:9:\\\"qtyChange\\\";i:1;s:15:\\\"newAvailableQty\\\";i:30;s:14:\\\"newReservedQty\\\";i:1;s:3:\\\"sku\\\";s:10:\\\"gggggggggg\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780129390,\"delay\":null}', 0, NULL, 1780129390, 1780129390),
(46, 'default', '{\"uuid\":\"d82351a3-11b9-45ed-b700-8f1a8d970208\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:20;s:11:\\\"orderNumber\\\";s:7:\\\"-000001\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780129390,\"delay\":null}', 0, NULL, 1780129390, 1780129390),
(47, 'default', '{\"uuid\":\"9060ac3b-8520-4d0d-a597-125dd220c168\",\"displayName\":\"App\\\\Events\\\\ExpenseCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:30:\\\"App\\\\Events\\\\ExpenseCreatedEvent\\\":5:{s:9:\\\"expenseId\\\";i:4;s:6:\\\"action\\\";s:7:\\\"created\\\";s:6:\\\"amount\\\";d:100;s:8:\\\"category\\\";s:21:\\\"خسارة مرتجع\\\";s:7:\\\"storeId\\\";i:46;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780129390,\"delay\":null}', 0, NULL, 1780129390, 1780129390),
(48, 'default', '{\"uuid\":\"ac1206e9-30a4-4a19-a769-5c8a889995f3\",\"displayName\":\"App\\\\Events\\\\OrderReadyForShippingEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:37:\\\"App\\\\Events\\\\OrderReadyForShippingEvent\\\":4:{s:7:\\\"orderId\\\";i:5;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZTZCOLVMA3YB\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:14:\\\"الواسطي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780129717,\"delay\":null}', 0, NULL, 1780129717, 1780129717),
(49, 'default', '{\"uuid\":\"98780287-b18e-4441-a40b-9940b2a8fe60\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:6:\\\"intake\\\";s:9:\\\"qtyChange\\\";i:1;s:15:\\\"newAvailableQty\\\";i:3;s:14:\\\"newReservedQty\\\";i:0;s:3:\\\"sku\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780130155,\"delay\":null}', 0, NULL, 1780130155, 1780130155),
(50, 'default', '{\"uuid\":\"e5422d66-308e-4d78-82fc-c3aefea633f2\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:10:\\\"adjustment\\\";s:9:\\\"qtyChange\\\";i:-2;s:15:\\\"newAvailableQty\\\";i:1;s:14:\\\"newReservedQty\\\";i:0;s:3:\\\"sku\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780130480,\"delay\":null}', 0, NULL, 1780130480, 1780130480),
(51, 'default', '{\"uuid\":\"84246abf-560d-4b84-b7d4-87c9e8e7386a\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-ZSFVLEARGPFN ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:24;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-30T08:55:15.196346Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780131315,\"delay\":null}', 0, NULL, 1780131315, 1780131315),
(52, 'default', '{\"uuid\":\"1867e915-9852-4245-b476-5246330e48d2\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-ZSFVLEARGPFN ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:24;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-30T08:55:15.196346Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780131315,\"delay\":null}', 0, NULL, 1780131315, 1780131315),
(53, 'default', '{\"uuid\":\"5d42c012-52a7-41fb-9013-ac9c1b145066\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:24;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZSFVLEARGPFN\\\";s:12:\\\"customerName\\\";s:20:\\\"بببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";s:11:\\\"totalAmount\\\";d:400;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780131315,\"delay\":null}', 0, NULL, 1780131315, 1780131315),
(54, 'default', '{\"uuid\":\"f75a250e-7b56-4f67-9526-350bc421f981\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:24;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZSFVLEARGPFN\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"delivered\\\";s:12:\\\"customerName\\\";s:20:\\\"بببببببببب\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132008,\"delay\":null}', 0, NULL, 1780132008, 1780132008),
(55, 'default', '{\"uuid\":\"ed3fb70b-0be6-412e-acaf-87aa2fc898a8\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:11:\\\"reservation\\\";s:9:\\\"qtyChange\\\";i:-1;s:15:\\\"newAvailableQty\\\";i:50;s:14:\\\"newReservedQty\\\";i:1;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132035,\"delay\":null}', 0, NULL, 1780132035, 1780132035),
(56, 'default', '{\"uuid\":\"99fde75c-41e9-470a-9360-b9460d6244f0\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:47;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:11:\\\"reservation\\\";s:9:\\\"qtyChange\\\";i:-1;s:15:\\\"newAvailableQty\\\";i:29;s:14:\\\"newReservedQty\\\";i:2;s:3:\\\"sku\\\";s:10:\\\"gggggggggg\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132035,\"delay\":null}', 0, NULL, 1780132035, 1780132035),
(57, 'default', '{\"uuid\":\"9d8e5d7a-01d9-433b-b08f-bc7a82adf970\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:3;s:4:\\\"kind\\\";s:8:\\\"exchange\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:24;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZSFVLEARGPFN\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132035,\"delay\":null}', 0, NULL, 1780132035, 1780132035),
(58, 'default', '{\"uuid\":\"a214a21e-7d00-40f6-b7b9-7bd1a790fd2a\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:7:\\\"release\\\";s:9:\\\"qtyChange\\\";i:1;s:15:\\\"newAvailableQty\\\";i:51;s:14:\\\"newReservedQty\\\";i:0;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132186,\"delay\":null}', 0, NULL, 1780132186, 1780132186),
(59, 'default', '{\"uuid\":\"e999464c-c16c-4929-b2d4-3167bbd70c9a\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:47;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:7:\\\"release\\\";s:9:\\\"qtyChange\\\";i:1;s:15:\\\"newAvailableQty\\\";i:30;s:14:\\\"newReservedQty\\\";i:1;s:3:\\\"sku\\\";s:10:\\\"gggggggggg\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132186,\"delay\":null}', 0, NULL, 1780132186, 1780132186),
(60, 'default', '{\"uuid\":\"b1e5a2b7-f6de-4d28-be6f-3edae446e8e4\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:11:\\\"reservation\\\";s:9:\\\"qtyChange\\\";i:-1;s:15:\\\"newAvailableQty\\\";i:50;s:14:\\\"newReservedQty\\\";i:1;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132186,\"delay\":null}', 0, NULL, 1780132186, 1780132186),
(61, 'default', '{\"uuid\":\"0b454119-2fb2-459d-ab61-aab302417ae6\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:47;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:11:\\\"reservation\\\";s:9:\\\"qtyChange\\\";i:-1;s:15:\\\"newAvailableQty\\\";i:29;s:14:\\\"newReservedQty\\\";i:2;s:3:\\\"sku\\\";s:10:\\\"gggggggggg\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132186,\"delay\":null}', 0, NULL, 1780132186, 1780132186),
(62, 'default', '{\"uuid\":\"8f0b6e21-8c43-47f2-96a3-b460cd058c2e\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:3;s:4:\\\"kind\\\";s:8:\\\"exchange\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:24;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZSFVLEARGPFN\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132186,\"delay\":null}', 0, NULL, 1780132186, 1780132186),
(63, 'default', '{\"uuid\":\"1efc74b5-9619-4e05-9c44-b6ddcde282c2\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-XA4K1N0VC1SR ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:26;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-30T09:11:15.206238Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132275,\"delay\":null}', 0, NULL, 1780132275, 1780132275);
INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(64, 'default', '{\"uuid\":\"a45c8c84-afbd-4721-a194-dac3e10c6456\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:77:\\\"تم إضافة أوردر جديد #ORD-XA4K1N0VC1SR ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:26;}s:9:\\\"createdAt\\\";s:27:\\\"2026-05-30T09:11:15.206238Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132275,\"delay\":null}', 0, NULL, 1780132275, 1780132275),
(65, 'default', '{\"uuid\":\"f42c7a0c-d19e-4676-998b-aec41f2f07f7\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:26;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-XA4K1N0VC1SR\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:8:\\\"طنطا\\\";s:11:\\\"totalAmount\\\";d:600;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780132275,\"delay\":null}', 0, NULL, 1780132275, 1780132275),
(66, 'default', '{\"uuid\":\"58ba004d-3b24-4a5a-88be-94082cd1d157\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:11:\\\"reservation\\\";s:9:\\\"qtyChange\\\";i:-5;s:15:\\\"newAvailableQty\\\";i:45;s:14:\\\"newReservedQty\\\";i:6;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780134227,\"delay\":null}', 0, NULL, 1780134227, 1780134227),
(67, 'default', '{\"uuid\":\"7fa11e05-03b4-4267-94eb-836e34825974\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:8:\\\"exchange\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:26;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-XA4K1N0VC1SR\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780134227,\"delay\":null}', 0, NULL, 1780134227, 1780134227),
(68, 'default', '{\"uuid\":\"13052ed4-dc4b-4ca3-a1ac-a9f3acc52415\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:7:\\\"release\\\";s:9:\\\"qtyChange\\\";i:5;s:15:\\\"newAvailableQty\\\";i:50;s:14:\\\"newReservedQty\\\";i:1;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780134382,\"delay\":null}', 0, NULL, 1780134382, 1780134382),
(69, 'default', '{\"uuid\":\"61b9033d-8b5f-4f3a-abd3-c3f10cb08e4e\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:11:\\\"reservation\\\";s:9:\\\"qtyChange\\\";i:-5;s:15:\\\"newAvailableQty\\\";i:45;s:14:\\\"newReservedQty\\\";i:6;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780134382,\"delay\":null}', 0, NULL, 1780134382, 1780134382),
(70, 'default', '{\"uuid\":\"d967d421-2bfd-495c-8602-88ddf1165134\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:8:\\\"exchange\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:26;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-XA4K1N0VC1SR\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780134382,\"delay\":null}', 0, NULL, 1780134382, 1780134382),
(71, 'default', '{\"uuid\":\"dadbb1bc-da83-4552-9298-0f4602c43d8c\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:5;s:7:\\\"orderId\\\";i:26;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-XA4K1N0VC1SR\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:8:\\\"طنطا\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782841495,\"delay\":null}', 0, NULL, 1782841495, 1782841495),
(72, 'default', '{\"uuid\":\"dc3a6c63-0f7a-49c5-bc70-f248278fd0ff\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:48;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:8:\\\"outbound\\\";s:9:\\\"qtyChange\\\";i:-1;s:15:\\\"newAvailableQty\\\";i:45;s:14:\\\"newReservedQty\\\";i:5;s:3:\\\"sku\\\";s:6:\\\"shoe-1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782842065,\"delay\":null}', 0, NULL, 1782842065, 1782842065),
(73, 'default', '{\"uuid\":\"15d7c087-81df-45af-9ad3-067b825d214a\",\"displayName\":\"App\\\\Events\\\\StockUpdatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\StockUpdatedEvent\\\":7:{s:9:\\\"variantId\\\";i:47;s:11:\\\"warehouseId\\\";i:6;s:12:\\\"movementType\\\";s:8:\\\"outbound\\\";s:9:\\\"qtyChange\\\";i:-1;s:15:\\\"newAvailableQty\\\";i:29;s:14:\\\"newReservedQty\\\";i:1;s:3:\\\"sku\\\";s:10:\\\"gggggggggg\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782842065,\"delay\":null}', 0, NULL, 1782842065, 1782842065),
(74, 'default', '{\"uuid\":\"bf97486e-ef65-403b-9d70-b77b10d46e6e\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:6;s:7:\\\"orderId\\\";i:25;s:11:\\\"orderNumber\\\";s:10:\\\"ALM-000001\\\";s:12:\\\"customerName\\\";s:20:\\\"بببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782842065,\"delay\":null}', 0, NULL, 1782842065, 1782842065),
(75, 'default', '{\"uuid\":\"c70bf7d6-db11-48ff-9eb3-805a83a30f1d\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:7;s:7:\\\"orderId\\\";i:24;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZSFVLEARGPFN\\\";s:12:\\\"customerName\\\";s:20:\\\"بببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782842073,\"delay\":null}', 0, NULL, 1782842073, 1782842073),
(76, 'default', '{\"uuid\":\"98014de0-14a7-4d30-a8ee-1a51cd85d616\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:3;s:7:\\\"orderId\\\";i:23;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-SXQVAQMYTDA9\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782842077,\"delay\":null}', 0, NULL, 1782842077, 1782842077),
(77, 'default', '{\"uuid\":\"e7d61a99-ff09-4948-a869-f497ebfdc401\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:1;s:7:\\\"orderId\\\";i:5;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-ZTZCOLVMA3YB\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:14:\\\"الواسطي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782842081,\"delay\":null}', 0, NULL, 1782842081, 1782842081),
(78, 'default', '{\"uuid\":\"80dce095-9f3a-4acc-bb6c-b4c1ae2dc279\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T19:56:43.612814Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849403,\"delay\":null}', 0, NULL, 1782849403, 1782849403),
(79, 'default', '{\"uuid\":\"e4ee4e85-4662-4400-acbd-8cb5a536ba46\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T19:56:43.612814Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849403,\"delay\":null}', 0, NULL, 1782849403, 1782849403),
(80, 'default', '{\"uuid\":\"1c89f511-5d47-4d5a-bf73-e8ca8d6c7dd1\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:15:\\\"بني سويف\\\";s:11:\\\"totalAmount\\\";d:450;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849403,\"delay\":null}', 0, NULL, 1782849403, 1782849403),
(81, 'default', '{\"uuid\":\"6f6f168d-36a7-425d-8b04-9d3d884d68c8\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849470,\"delay\":null}', 0, NULL, 1782849470, 1782849470),
(82, 'default', '{\"uuid\":\"2d59a395-99a4-4b75-85c9-efeaa9649bef\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:1;s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:15:\\\"بني سويف\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849482,\"delay\":null}', 0, NULL, 1782849482, 1782849482),
(83, 'default', '{\"uuid\":\"bc318dd1-1581-4cf2-9af1-dcd014fa5007\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T20:00:40.166842Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849640,\"delay\":null}', 0, NULL, 1782849640, 1782849640),
(84, 'default', '{\"uuid\":\"e7c769f2-9783-42e2-8cde-c2a250806caf\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T20:00:40.166842Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849640,\"delay\":null}', 0, NULL, 1782849640, 1782849640),
(85, 'default', '{\"uuid\":\"2857e6fc-0ca8-45b5-9cd8-cfb5e8556203\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:16:\\\"المنصورة\\\";s:11:\\\"totalAmount\\\";d:450;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849640,\"delay\":null}', 0, NULL, 1782849640, 1782849640),
(86, 'default', '{\"uuid\":\"a7ff9184-47b8-47f6-ab21-86bb48a6963f\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849648,\"delay\":null}', 0, NULL, 1782849648, 1782849648),
(87, 'default', '{\"uuid\":\"5c6a724c-cf59-4a8e-aa2c-9bf56092472c\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T20:05:17.417398Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849917,\"delay\":null}', 0, NULL, 1782849917, 1782849917),
(88, 'default', '{\"uuid\":\"60fe7d49-8b07-43ed-b01d-2fcc2fd6eb99\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T20:05:17.417398Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849917,\"delay\":null}', 0, NULL, 1782849917, 1782849917),
(89, 'default', '{\"uuid\":\"05aca863-a8bb-43be-af22-00c6c3a84d18\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:20:\\\"الإسكندرية\\\";s:11:\\\"totalAmount\\\";d:450;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849917,\"delay\":null}', 0, NULL, 1782849917, 1782849917),
(90, 'default', '{\"uuid\":\"73af9153-3f13-4219-a2d9-92f0fedcb10d\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849950,\"delay\":null}', 0, NULL, 1782849950, 1782849950),
(91, 'default', '{\"uuid\":\"6b162a6d-c98c-49fc-abf9-d820128c1f02\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:1;s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:20:\\\"الإسكندرية\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782849971,\"delay\":null}', 0, NULL, 1782849971, 1782849971),
(92, 'default', '{\"uuid\":\"59c67196-0647-4f24-9c0b-e09864280b5c\",\"displayName\":\"App\\\\Events\\\\OrderReadyForShippingEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:37:\\\"App\\\\Events\\\\OrderReadyForShippingEvent\\\":4:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:20:\\\"الإسكندرية\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850021,\"delay\":null}', 0, NULL, 1782850021, 1782850021),
(93, 'default', '{\"uuid\":\"cfa62cad-44b0-44e9-be45-fbba4b533bdc\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-2 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:2;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T20:19:46.494273Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850786,\"delay\":null}', 0, NULL, 1782850786, 1782850786),
(94, 'default', '{\"uuid\":\"c1b7d4f7-be9d-49b5-b647-16bdf111dddf\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-2 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:2;}s:9:\\\"createdAt\\\";s:27:\\\"2026-06-30T20:19:46.494273Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850786,\"delay\":null}', 0, NULL, 1782850786, 1782850786),
(95, 'default', '{\"uuid\":\"d4928d22-94d8-4ebf-885e-a9a1b700abd7\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الأقصر\\\";s:11:\\\"totalAmount\\\";d:450;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850786,\"delay\":null}', 0, NULL, 1782850786, 1782850786),
(96, 'default', '{\"uuid\":\"742ffac6-2295-4333-a390-70f0e103be95\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850827,\"delay\":null}', 0, NULL, 1782850827, 1782850827),
(97, 'default', '{\"uuid\":\"8ca43eb9-aade-4a22-83ca-8a72c384efce\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:2;s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الأقصر\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850847,\"delay\":null}', 0, NULL, 1782850847, 1782850847),
(98, 'default', '{\"uuid\":\"d8946684-ad8c-4e4e-886d-618277ff40a2\",\"displayName\":\"App\\\\Events\\\\OrderReadyForShippingEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:37:\\\"App\\\\Events\\\\OrderReadyForShippingEvent\\\":4:{s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الأقصر\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782850874,\"delay\":null}', 0, NULL, 1782850874, 1782850874),
(99, 'default', '{\"uuid\":\"037663f4-5560-4447-b5c9-438c1edd852b\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782851087,\"delay\":null}', 0, NULL, 1782851087, 1782851087),
(100, 'default', '{\"uuid\":\"6ce0ddfa-61e8-47dc-83ac-2e62361c6fc6\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782851108,\"delay\":null}', 0, NULL, 1782851108, 1782851108),
(101, 'default', '{\"uuid\":\"1ffab8d1-5279-4848-a1be-98f09a01de1a\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:2;s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-2\\\";s:12:\\\"customerName\\\";s:22:\\\"ببببببببببب\\\";s:11:\\\"governorate\\\";s:12:\\\"الأقصر\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782851631,\"delay\":null}', 0, NULL, 1782851631, 1782851631);
INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(102, 'default', '{\"uuid\":\"52c35835-d60d-433e-bb54-8a8591e9980a\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:3;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782897859\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782897862,\"delay\":null}', 0, NULL, 1782897862, 1782897862),
(103, 'default', '{\"uuid\":\"a464989f-eaaa-44c9-9372-e49c6ca69cdb\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:3;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782897859\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782897863,\"delay\":null}', 0, NULL, 1782897863, 1782897863),
(104, 'default', '{\"uuid\":\"6e500064-fe7d-4f2c-b8fa-69c7381b3d2c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:4;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782897863\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782897863,\"delay\":null}', 0, NULL, 1782897863, 1782897863),
(105, 'default', '{\"uuid\":\"dde2aff1-563e-46d1-96cb-6d3ebe0697b9\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:3;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:5;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782897863\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782897863,\"delay\":null}', 0, NULL, 1782897863, 1782897863),
(106, 'default', '{\"uuid\":\"d50710f6-26cc-42d5-a30b-6c1842b65e28\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:6;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782899121\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899121,\"delay\":null}', 0, NULL, 1782899121, 1782899121),
(107, 'default', '{\"uuid\":\"12980de8-13bd-4506-b608-ea322cd28d66\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:6;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782899121\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899121,\"delay\":null}', 0, NULL, 1782899121, 1782899121),
(108, 'default', '{\"uuid\":\"410ffe10-57c8-4637-b2c5-97ba9cda2f4c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:5;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:7;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782899121\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899121,\"delay\":null}', 0, NULL, 1782899121, 1782899121),
(109, 'default', '{\"uuid\":\"46acfb23-0a65-407e-907e-005414e06179\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:6;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:8;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782899121\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899121,\"delay\":null}', 0, NULL, 1782899121, 1782899121),
(110, 'default', '{\"uuid\":\"335670f4-459e-4dbb-8191-4c73d5a0b007\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:7;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:9;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782899147\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899147,\"delay\":null}', 0, NULL, 1782899147, 1782899147),
(111, 'default', '{\"uuid\":\"44901bd8-66d0-47b1-b38c-e0e1ee1b4834\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:7;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:9;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782899147\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899148,\"delay\":null}', 0, NULL, 1782899148, 1782899148),
(112, 'default', '{\"uuid\":\"7558106c-76b8-4bb7-b1d9-a9ec79fd9e70\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:8;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:10;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782899148\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899148,\"delay\":null}', 0, NULL, 1782899148, 1782899148),
(113, 'default', '{\"uuid\":\"0f9f1eb7-e39a-44c7-a6ef-f0e0e74cd2b0\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:9;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:11;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782899148\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899148,\"delay\":null}', 0, NULL, 1782899148, 1782899148),
(114, 'default', '{\"uuid\":\"fcde6f16-6675-48f8-8299-5df47746a1cb\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-07-01T09:52:04.188792Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899524,\"delay\":null}', 0, NULL, 1782899524, 1782899524),
(115, 'default', '{\"uuid\":\"fc24dc2b-d8f4-4fb1-946d-e6273a7d5133\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-07-01T09:52:04.188792Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899524,\"delay\":null}', 0, NULL, 1782899524, 1782899524),
(116, 'default', '{\"uuid\":\"2647f45e-18b7-4715-a07a-e4257b88c309\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";s:11:\\\"totalAmount\\\";d:450;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899524,\"delay\":null}', 0, NULL, 1782899524, 1782899524),
(117, 'default', '{\"uuid\":\"9d6ac71d-30f0-4282-bfab-1e8aae96b926\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899534,\"delay\":null}', 0, NULL, 1782899534, 1782899534),
(118, 'default', '{\"uuid\":\"6a1ac061-7159-4ea1-bc92-b5d7dd648983\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:1;s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899552,\"delay\":null}', 0, NULL, 1782899552, 1782899552),
(119, 'default', '{\"uuid\":\"1d543c13-1295-4e14-9a4a-4a21531a6b71\",\"displayName\":\"App\\\\Events\\\\OrderReadyForShippingEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:37:\\\"App\\\\Events\\\\OrderReadyForShippingEvent\\\":4:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:12:\\\"الجيزة\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899587,\"delay\":null}', 0, NULL, 1782899587, 1782899587),
(120, 'default', '{\"uuid\":\"42802f59-7d51-4af8-98af-d9ad57b711d1\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782899939\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899940,\"delay\":null}', 0, NULL, 1782899940, 1782899940),
(121, 'default', '{\"uuid\":\"c79e6d1b-17c7-49b7-82de-001526e3287c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782899939\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899940,\"delay\":null}', 0, NULL, 1782899940, 1782899940),
(122, 'default', '{\"uuid\":\"b935a6de-bfb4-421b-9379-b032fa1ee151\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782899940\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899940,\"delay\":null}', 0, NULL, 1782899940, 1782899940),
(123, 'default', '{\"uuid\":\"6d2dfd2d-71c1-45a5-9d57-c4e422c00e63\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:3;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:3;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782899940\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899940,\"delay\":null}', 0, NULL, 1782899940, 1782899940),
(124, 'default', '{\"uuid\":\"4f73430e-76a0-478b-ab56-539d8f55f997\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:4;}s:9:\\\"createdAt\\\";s:27:\\\"2026-07-01T09:59:21.232057Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899961,\"delay\":null}', 0, NULL, 1782899961, 1782899961),
(125, 'default', '{\"uuid\":\"a111a233-7a8a-4c91-9868-05a0e444252b\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:4;}s:9:\\\"createdAt\\\";s:27:\\\"2026-07-01T09:59:21.232057Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899961,\"delay\":null}', 0, NULL, 1782899961, 1782899961),
(126, 'default', '{\"uuid\":\"9f21aa33-4210-4f43-8f3d-87ab3abe751a\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:4;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:10:\\\"سوهاج\\\";s:11:\\\"totalAmount\\\";d:900;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782899961,\"delay\":null}', 0, NULL, 1782899961, 1782899961),
(127, 'default', '{\"uuid\":\"4276448f-6a4b-4615-a948-6394c1dc3fa2\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:4;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900115,\"delay\":null}', 0, NULL, 1782900115, 1782900115),
(128, 'default', '{\"uuid\":\"8c36e49c-e879-426f-b84f-18e826087b3d\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:22;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-07-01T10:03:19.910766Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900199,\"delay\":null}', 0, NULL, 1782900199, 1782900199),
(129, 'default', '{\"uuid\":\"6ab5a95c-7258-4575-883a-833a98dde63c\",\"displayName\":\"App\\\\Events\\\\NewNotificationEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:31:\\\"App\\\\Events\\\\NewNotificationEvent\\\":7:{s:6:\\\"userId\\\";i:25;s:14:\\\"notificationId\\\";i:0;s:4:\\\"type\\\";s:9:\\\"new_order\\\";s:5:\\\"title\\\";s:19:\\\"أوردر جديد\\\";s:4:\\\"body\\\";s:66:\\\"تم إضافة أوردر جديد #MSG-1 ومحتاج توزيع\\\";s:4:\\\"data\\\";a:1:{s:8:\\\"order_id\\\";i:1;}s:9:\\\"createdAt\\\";s:27:\\\"2026-07-01T10:03:19.910766Z\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900199,\"delay\":null}', 0, NULL, 1782900199, 1782900199),
(130, 'default', '{\"uuid\":\"230f9670-e357-47ba-886f-9fc23d5280b2\",\"displayName\":\"App\\\\Events\\\\OrderCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:28:\\\"App\\\\Events\\\\OrderCreatedEvent\\\":6:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:22:\\\"الإسماعيلية\\\";s:11:\\\"totalAmount\\\";d:450;s:6:\\\"status\\\";s:3:\\\"new\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900199,\"delay\":null}', 0, NULL, 1782900199, 1782900199),
(131, 'default', '{\"uuid\":\"23516380-652f-4845-b300-25d9a88d558c\",\"displayName\":\"App\\\\Events\\\\OrderStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:34:\\\"App\\\\Events\\\\OrderStatusChangedEvent\\\":5:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"oldStatus\\\";s:3:\\\"new\\\";s:9:\\\"newStatus\\\";s:9:\\\"confirmed\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900215,\"delay\":null}', 0, NULL, 1782900215, 1782900215),
(132, 'default', '{\"uuid\":\"df92aa7d-b1a2-40e4-aff4-fae040380151\",\"displayName\":\"App\\\\Events\\\\WarehouseTaskCreatedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:36:\\\"App\\\\Events\\\\WarehouseTaskCreatedEvent\\\":5:{s:6:\\\"taskId\\\";i:1;s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:22:\\\"الإسماعيلية\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900266,\"delay\":null}', 0, NULL, 1782900266, 1782900266),
(133, 'default', '{\"uuid\":\"1462db38-7c07-41f5-b70a-85194ee44e40\",\"displayName\":\"App\\\\Events\\\\OrderReadyForShippingEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:37:\\\"App\\\\Events\\\\OrderReadyForShippingEvent\\\":4:{s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:12:\\\"customerName\\\";s:17:\\\"احمد فتحي\\\";s:11:\\\"governorate\\\";s:22:\\\"الإسماعيلية\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900298,\"delay\":null}', 0, NULL, 1782900298, 1782900298),
(134, 'default', '{\"uuid\":\"52baccfe-3201-4866-aa21-ab540ec56bc6\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782900314\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900314,\"delay\":null}', 0, NULL, 1782900314, 1782900314),
(135, 'default', '{\"uuid\":\"8fe949bb-54c0-4866-be67-e6a1bd1a7ace\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782900314\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900314,\"delay\":null}', 0, NULL, 1782900314, 1782900314),
(136, 'default', '{\"uuid\":\"2c043289-0817-4aee-ac50-96045f6bc3d9\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:3;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782900314\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900314,\"delay\":null}', 0, NULL, 1782900314, 1782900314),
(137, 'default', '{\"uuid\":\"c47c6513-5f78-4a0b-bdda-d7e72ee9521a\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:3;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:4;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782900314\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900314,\"delay\":null}', 0, NULL, 1782900314, 1782900314),
(138, 'default', '{\"uuid\":\"8f6e83c7-8c4b-4be9-9d45-41465a8187d9\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900522,\"delay\":null}', 0, NULL, 1782900522, 1782900522),
(139, 'default', '{\"uuid\":\"01a9cc83-759c-49e8-84d7-f74e2f84fb12\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:5:\\\"MSG-1\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900613,\"delay\":null}', 0, NULL, 1782900613, 1782900613);
INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(140, 'default', '{\"uuid\":\"7ec3918e-bb8d-48b7-9c41-cc862b86443c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:5;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:5;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782900994\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900994,\"delay\":null}', 0, NULL, 1782900994, 1782900994),
(141, 'default', '{\"uuid\":\"ea992d9c-0d43-4d49-afa1-ebbb1cfe1b7c\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:6;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:6;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782900994\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900994,\"delay\":null}', 0, NULL, 1782900994, 1782900994),
(142, 'default', '{\"uuid\":\"e7b3a267-69ac-4e10-bd03-45b024269052\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:7;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:7;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782900994\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782900994,\"delay\":null}', 0, NULL, 1782900994, 1782900994),
(143, 'default', '{\"uuid\":\"515813e8-9031-4238-b861-6f5194ca1419\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782901043\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901043,\"delay\":null}', 0, NULL, 1782901043, 1782901043),
(144, 'default', '{\"uuid\":\"23709616-14bd-445d-bd4e-32e8aa2219fc\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:1;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:1;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782901043\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901043,\"delay\":null}', 0, NULL, 1782901043, 1782901043),
(145, 'default', '{\"uuid\":\"1dd3af58-ebc4-4633-a2bb-a02e021188e3\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:2;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:2;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782901043\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901043,\"delay\":null}', 0, NULL, 1782901043, 1782901043),
(146, 'default', '{\"uuid\":\"4167f9f8-2035-42be-abad-66b4a8616688\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:3;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:3;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782901043\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901043,\"delay\":null}', 0, NULL, 1782901043, 1782901043),
(147, 'default', '{\"uuid\":\"c1853ab7-2761-46ce-982d-d5587f7691e6\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:4;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782901367\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901367,\"delay\":null}', 0, NULL, 1782901367, 1782901367),
(148, 'default', '{\"uuid\":\"df4090c2-4e79-43bd-bef6-1188402fd7e0\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:9:\\\"completed\\\";s:7:\\\"orderId\\\";i:4;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-A-1782901367\\\";s:9:\\\"newStatus\\\";s:9:\\\"completed\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901368,\"delay\":null}', 0, NULL, 1782901368, 1782901368),
(149, 'default', '{\"uuid\":\"d83d51a9-f8bd-48ff-87dc-d6de59a58f82\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:5;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:5;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-B-1782901368\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901368,\"delay\":null}', 0, NULL, 1782901368, 1782901368),
(150, 'default', '{\"uuid\":\"24b6192f-82d6-4dd3-8611-bc69a31baf62\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:6;s:4:\\\"kind\\\";s:6:\\\"return\\\";s:6:\\\"action\\\";s:7:\\\"created\\\";s:7:\\\"orderId\\\";i:6;s:11:\\\"orderNumber\\\";s:21:\\\"ORD-TEST-C-1782901368\\\";s:9:\\\"newStatus\\\";s:7:\\\"pending\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1782901368,\"delay\":null}', 0, NULL, 1782901368, 1782901368);

-- --------------------------------------------------------

--
-- بنية الجدول `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_04_07_155947_create_permission_tables', 1),
(5, '2026_04_07_155947_create_personal_access_tokens_table', 1),
(6, '2026_04_07_160351_create_stores_table', 1),
(7, '2026_04_07_163000_create_activity_logs_table', 1),
(8, '2026_04_07_163001_create_catalog_tables', 1),
(9, '2026_04_07_163002_create_procurement_tables', 1),
(10, '2026_04_07_163003_create_stock_tables', 1),
(11, '2026_04_07_174001_create_orders_tables', 1),
(12, '2026_04_08_000001_add_cost_price_and_order_fields', 1),
(13, '2026_04_08_000002_add_easy_orders_webhook_columns_to_stores_table', 1),
(14, '2026_04_08_100001_create_warehouse_tasks_table', 1),
(15, '2026_04_08_100002_add_low_stock_threshold_and_warehouse_improvements', 1),
(16, '2026_04_08_180001_create_returns_exchanges_tables', 1),
(17, '2026_04_08_180002_create_accounting_tables', 1),
(18, '2026_04_08_180003_create_internal_notifications_table', 1),
(19, '2026_04_08_200001_create_shipping_tables', 1),
(20, '2026_04_08_300001_add_bosta_fields_to_shipments', 1),
(21, '2026_04_09_100001_fix_procurement_tables', 1),
(22, '2026_04_10_000001_add_unique_index_and_notes_to_stock_tables', 1),
(23, '2026_04_12_000001_ensure_supplier_email_column', 1),
(24, '2026_04_12_000002_add_updated_by_to_colors_and_sizes', 1),
(25, '2026_04_12_000003_add_display_order_column_to_sizes', 1),
(26, '2026_04_12_000004_add_foreign_keys_to_orders', 1),
(27, '2026_04_12_000005_add_indexes_to_foreign_keys', 1),
(28, '2026_04_13_140000_create_expense_categories_table', 1),
(29, '2026_04_13_205427_add_is_printed_to_goods_receipts_table', 1),
(30, '2026_04_14_000001_create_hr_tables', 1),
(31, '2026_04_14_000002_create_stock_items_tables', 1),
(32, '2026_04_14_000003_create_crm_departments_whatsapp_tables', 1),
(33, '2026_04_18_000001_add_request_workflow_to_hr_tables', 2),
(34, '2026_04_18_000002_create_department_approvers_table', 3),
(35, '2026_04_20_000001_create_settings_table', 4),
(36, '2026_04_20_000002_add_store_id_to_warehouses_table', 4),
(37, '2026_04_20_225314_add_customer_phones_to_orders_table', 5),
(38, '2026_04_22_000000_add_available_and_reserved_quantity_to_stocks', 6),
(39, '2026_04_22_015635_add_store_foreign_key_to_users_table', 6),
(40, '2026_04_22_015727_add_multi_store_support_to_products', 6),
(41, '2026_04_22_015757_create_product_price_histories_table', 6),
(42, '2026_04_22_015826_create_inventory_records_and_reservations_tables', 6),
(43, '2026_04_22_015912_add_missing_columns_to_orders_tables', 6),
(44, '2026_04_22_020019_add_missing_columns_to_customers_and_followups', 7),
(45, '2026_04_22_020409_add_missing_shipping_columns_and_cod_collections', 7),
(46, '2026_04_22_020451_add_accounting_missing_tables', 7),
(47, '2026_04_22_020528_add_hr_missing_columns_and_tables', 7),
(48, '2026_04_22_020607_add_returns_missing_columns', 7),
(49, '2026_04_22_020716_add_activity_logs_indexes_and_notification_schedules', 7),
(50, '2026_04_22_032141_create_sessions_table', 8),
(52, '2026_04_22_184323_add_deleted_at_to_missing_tables', 9),
(53, '2026_04_22_184927_add_deleted_at_to_order_exchanges_and_returns', 10),
(54, '2026_05_09_120000_add_expense_scope_and_beneficiary_to_expenses', 11),
(55, '2026_05_09_140000_create_cash_accounts_and_ledger', 11),
(56, '2026_05_09_160000_add_bank_wallet_details_to_cash_accounts', 11),
(57, '2026_05_11_163500_create_expense_category_items_table', 11),
(58, '2026_04_27_214100_make_order_notes_created_by_nullable', 12),
(59, '2026_05_14_000001_add_bosta_fields_to_shipments', 13),
(60, '2026_05_14_000002_create_shipping_cost_diffs_table', 14),
(61, '2026_04_30_000000_cleanup_remove_suppliers_and_leaves_tables', 15),
(62, '2026_05_02_000001_create_customer_followups_tables', 15),
(63, '2026_05_03_001_add_missing_foreign_keys', 15),
(64, '2026_05_03_002_add_unique_constraints', 15),
(65, '2026_05_03_003_add_missing_indexes', 15),
(66, '2026_05_03_004_create_order_audit_logs_table', 15),
(67, '2026_05_03_005_add_performance_indexes', 15),
(68, '2026_05_09_000001_add_woocommerce_support_to_stores', 15),
(69, '2026_05_12_120000_add_primary_role_id_to_users_table', 16),
(70, '2026_05_15_000001_create_order_distributions_table', 17),
(72, '2026_05_20_000000_add_shipping_fee_to_returns_and_exchanges', 18),
(73, '2026_05_20_200000_create_order_message_logs_table', 19),
(74, '2026_05_20_100000_add_not_delivered_type_to_order_returns', 20),
(75, '2026_05_20_210000_create_bosta_webhook_events_table', 20),
(76, '2026_05_20_210001_create_shipment_batches_table', 20),
(77, '2026_05_20_210002_add_batch_id_to_shipments_table', 20),
(78, '2026_05_20_210003_create_shipping_imports_tables', 21),
(79, '2026_05_21_000001_seed_bosta_settings', 22),
(80, '2026_05_22_000001_add_shipping_cost_fields', 23),
(81, '2026_05_22_000002_create_customer_refunds_table', 23),
(82, '2026_05_25_120100_extend_shipping_tables_for_smart_importer', 24),
(83, '2026_05_25_191100_add_shipping_fee_bearer_and_returns_to_warehouse_tasks', 25),
(84, '2026_05_27_010000_add_safe_shipping_indexes', 26),
(85, '2026_05_27_020000_add_bosta_financial_reconciliation', 26),
(86, '2026_05_28_121500_make_store_id_nullable_in_customer_followups_table', 26),
(87, '2026_05_28_122942_add_slug_to_stores_table', 27),
(88, '2026_05_27_180000_add_bosta_financial_settlement_fields', 28),
(89, '2026_05_28_150000_add_provider_tracking_number_to_shipments', 28),
(90, '2026_05_28_181500_add_bosta_cashout_timeline_fields_to_shipments', 28),
(91, '2026_05_28_190000_add_auto_message_fields_to_whatsapp_templates', 28),
(92, '2026_05_28_190100_seed_default_auto_whatsapp_template', 28),
(93, '2026_05_28_191200_add_shipping_cost_to_auto_whatsapp_template_fields', 28),
(94, '2026_05_28_193000_remove_internal_shipment_costs', 28),
(95, '2026_05_28_194000_remove_assigned_governorate_from_users', 28),
(96, '2026_05_28_195000_remove_awb_from_whatsapp_auto_fields', 28),
(97, '2026_05_29_180000_make_waybill_number_nullable_in_shipments_table', 28),
(98, '2026_05_29_190000_add_warning_rows_to_shipping_imports', 29),
(99, '2026_05_31_000000_add_refund_support_to_exchanges', 29),
(100, '2026_05_31_100000_create_revenue_categories_tables', 29),
(101, '2026_05_31_120000_add_category_and_scope_to_revenues', 29),
(102, '2026_06_30_000001_modify_collections_table_for_multi_collections', 30),
(103, '2026_06_30_000002_add_delegate_id_to_orders_table', 31),
(104, '2026_07_01_121632_add_shipping_fields_to_returns_and_exchanges', 32);

-- --------------------------------------------------------

--
-- بنية الجدول `model_has_permissions`
--

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `model_has_roles`
--

CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `model_has_roles`
--

INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES
(381, 'App\\Models\\User', 1),
(381, 'App\\Models\\User', 22),
(381, 'App\\Models\\User', 23),
(381, 'App\\Models\\User', 24),
(381, 'App\\Models\\User', 25),
(381, 'App\\Models\\User', 74),
(383, 'App\\Models\\User', 3),
(383, 'App\\Models\\User', 14),
(383, 'App\\Models\\User', 75),
(384, 'App\\Models\\User', 4),
(384, 'App\\Models\\User', 5),
(384, 'App\\Models\\User', 15),
(384, 'App\\Models\\User', 16),
(384, 'App\\Models\\User', 76),
(384, 'App\\Models\\User', 77),
(385, 'App\\Models\\User', 8),
(385, 'App\\Models\\User', 19),
(385, 'App\\Models\\User', 20),
(385, 'App\\Models\\User', 26),
(385, 'App\\Models\\User', 80),
(387, 'App\\Models\\User', 6),
(387, 'App\\Models\\User', 17),
(387, 'App\\Models\\User', 78),
(389, 'App\\Models\\User', 10),
(389, 'App\\Models\\User', 21),
(389, 'App\\Models\\User', 82);

-- --------------------------------------------------------

--
-- بنية الجدول `notification_schedules`
--

CREATE TABLE `notification_schedules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(255) NOT NULL,
  `scheduled_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `status` enum('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `sent_at` timestamp NULL DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(255) NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(255) NOT NULL DEFAULT 'manual',
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `current_status` varchar(255) NOT NULL DEFAULT 'new',
  `current_owner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_phone` varchar(255) NOT NULL,
  `customer_phones` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customer_phones`)),
  `customer_address` varchar(255) DEFAULT NULL,
  `governorate` varchar(255) DEFAULT NULL,
  `region` varchar(255) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deposit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `shipment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delegate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `auto_return_at` timestamp NULL DEFAULT NULL,
  `preparation_deadline` timestamp NULL DEFAULT NULL,
  `preparation_alert_sent` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `store_id`, `source`, `customer_id`, `current_status`, `current_owner_id`, `assigned_at`, `customer_name`, `customer_phone`, `customer_phones`, `customer_address`, `governorate`, `region`, `total_amount`, `discount_amount`, `deposit_amount`, `shipping_cost`, `remaining_amount`, `shipping_company_id`, `shipment_id`, `delegate_id`, `created_by`, `updated_by`, `created_at`, `updated_at`, `auto_return_at`, `preparation_deadline`, `preparation_alert_sent`) VALUES
(1, 'ORD-TEST-A-1782901043', 48, 'manual', NULL, 'return_completed', NULL, NULL, 'Customer A', '01000000001', NULL, 'Cairo', NULL, NULL, 100.00, 0.00, 0.00, 40.00, 100.00, NULL, NULL, NULL, 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL, NULL, 0),
(2, 'ORD-TEST-B-1782901043', 48, 'manual', NULL, 'delivered', NULL, NULL, 'Customer B', '01000000002', NULL, 'Giza', NULL, NULL, 100.00, 0.00, 0.00, 40.00, 100.00, NULL, NULL, NULL, 14, NULL, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL, NULL, 0),
(3, 'ORD-TEST-C-1782901043', 48, 'manual', NULL, 'delivered', NULL, NULL, 'Customer C', '01000000003', NULL, 'Alexandria', NULL, NULL, 100.00, 0.00, 0.00, 40.00, 100.00, NULL, NULL, NULL, 14, NULL, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL, NULL, 0),
(4, 'ORD-TEST-A-1782901367', 48, 'manual', NULL, 'return_completed', NULL, NULL, 'Customer A', '01000000001', NULL, 'Cairo', NULL, NULL, 100.00, 0.00, 0.00, 40.00, 100.00, NULL, NULL, NULL, 14, 14, '2026-07-01 10:22:47', '2026-07-01 10:22:48', NULL, NULL, 0),
(5, 'ORD-TEST-B-1782901368', 48, 'manual', NULL, 'delivered', NULL, NULL, 'Customer B', '01000000002', NULL, 'Giza', NULL, NULL, 100.00, 0.00, 0.00, 40.00, 100.00, NULL, NULL, NULL, 14, NULL, '2026-07-01 10:22:48', '2026-07-01 10:22:48', NULL, NULL, 0),
(6, 'ORD-TEST-C-1782901368', 48, 'manual', NULL, 'delivered', NULL, NULL, 'Customer C', '01000000003', NULL, 'Alexandria', NULL, NULL, 100.00, 0.00, 0.00, 40.00, 100.00, NULL, NULL, NULL, 14, NULL, '2026-07-01 10:22:48', '2026-07-01 10:22:48', NULL, NULL, 0);

-- --------------------------------------------------------

--
-- بنية الجدول `order_audit_logs`
--

CREATE TABLE `order_audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(255) NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `order_distributions`
--

CREATE TABLE `order_distributions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `assigned_by` bigint(20) UNSIGNED NOT NULL,
  `total_orders` int(11) NOT NULL DEFAULT 0,
  `distribution_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`distribution_data`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `order_distribution_items`
--

CREATE TABLE `order_distribution_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `distribution_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `method` varchar(255) DEFAULT NULL,
  `value` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `order_distribution_items`
--

INSERT INTO `order_distribution_items` (`id`, `distribution_id`, `order_id`, `user_id`, `method`, `value`, `created_at`, `updated_at`) VALUES
(1, 1, 6, 15, 'fixed', 2.00, '2026-05-15 16:24:58', '2026-05-15 16:24:58');

-- --------------------------------------------------------

--
-- بنية الجدول `order_exchange_items`
--

CREATE TABLE `order_exchange_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `exchange_id` bigint(20) UNSIGNED NOT NULL,
  `direction` varchar(20) NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `qty` int(11) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `returned_to_stock` tinyint(1) NOT NULL DEFAULT 0,
  `condition` varchar(30) NOT NULL DEFAULT 'good',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `order_follow_ups`
--

CREATE TABLE `order_follow_ups` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `follow_up_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` enum('pre_confirmation','post_delivery') NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `assigned_to` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `variant_id`, `qty`, `unit_price`, `created_at`, `updated_at`) VALUES
(1, 1, 109, 1, 100.00, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(2, 2, 109, 1, 100.00, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(3, 3, 109, 1, 100.00, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(4, 4, 109, 1, 100.00, '2026-07-01 10:22:47', '2026-07-01 10:22:47'),
(5, 5, 109, 1, 100.00, '2026-07-01 10:22:48', '2026-07-01 10:22:48'),
(6, 6, 109, 1, 100.00, '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `order_message_logs`
--

CREATE TABLE `order_message_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `template_id` bigint(20) UNSIGNED DEFAULT NULL,
  `template_name` varchar(100) NOT NULL,
  `message_body` text NOT NULL,
  `phone` varchar(30) NOT NULL,
  `sent_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `order_notes`
--

CREATE TABLE `order_notes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `body` text NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `order_returns`
--

CREATE TABLE `order_returns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(30) NOT NULL DEFAULT 'full',
  `reason` varchar(500) DEFAULT NULL,
  `reason_category` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `return_waybill` varchar(255) DEFAULT NULL,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `delegate_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actual_shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee_bearer` varchar(30) NOT NULL DEFAULT 'customer',
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `loss_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `order_returns`
--

INSERT INTO `order_returns` (`id`, `order_id`, `type`, `reason`, `reason_category`, `notes`, `shipping_fee`, `return_waybill`, `shipping_company_id`, `delegate_id`, `actual_shipping_cost`, `shipping_fee_bearer`, `total_amount`, `loss_amount`, `status`, `approved_by`, `approved_at`, `processed_at`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'partial', 'مقاس غير مناسب', 'size', NULL, 10.00, 'WB-RET-A-1782901043', 2, 14, 0.00, 'customer', 90.00, 0.00, 'completed', NULL, NULL, '2026-07-01 10:17:23', 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL),
(2, 2, 'partial', 'المنتج تالف', 'damaged', NULL, 15.00, 'WB-RET-B-1782901043', 2, 14, 0.00, 'store', 100.00, 0.00, 'pickup_failed', NULL, NULL, NULL, 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL),
(3, 3, 'partial', 'غير رأيه', 'customer_changed_mind', NULL, 20.00, 'WB-RET-C-1782901043', 2, 14, 0.00, 'customer', 80.00, 0.00, 'pickup_failed', NULL, NULL, NULL, 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23', NULL),
(4, 4, 'partial', 'مقاس غير مناسب', 'size', NULL, 10.00, 'WB-RET-A-1782901367', 2, 14, 0.00, 'customer', 90.00, 0.00, 'completed', NULL, NULL, '2026-07-01 10:22:48', 14, 14, '2026-07-01 10:22:47', '2026-07-01 10:22:48', NULL),
(5, 5, 'partial', 'المنتج تالف', 'damaged', NULL, 15.00, 'WB-RET-B-1782901368', 2, 14, 0.00, 'store', 100.00, 0.00, 'pickup_failed', NULL, NULL, NULL, 14, 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48', NULL),
(6, 6, 'partial', 'غير رأيه', 'customer_changed_mind', NULL, 20.00, 'WB-RET-C-1782901368', 2, 14, 0.00, 'customer', 80.00, 0.00, 'pickup_failed', NULL, NULL, NULL, 14, 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(255) DEFAULT NULL,
  `to_status` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `order_status_logs`
--

INSERT INTO `order_status_logs` (`id`, `order_id`, `from_status`, `to_status`, `notes`, `changed_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'delivered', 'return_completed', NULL, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(2, 4, 'delivered', 'return_completed', NULL, 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `payroll_entries`
--

CREATE TABLE `payroll_entries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `payroll_period_id` bigint(20) UNSIGNED NOT NULL,
  `employee_id` bigint(20) UNSIGNED NOT NULL,
  `base_salary` decimal(10,2) NOT NULL,
  `working_days` int(11) NOT NULL DEFAULT 30,
  `daily_rate` decimal(10,2) NOT NULL,
  `absent_days` int(11) NOT NULL DEFAULT 0,
  `deduction_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bonuses` decimal(10,2) NOT NULL DEFAULT 0.00,
  `overtime_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `advance_deduction` decimal(10,2) NOT NULL DEFAULT 0.00,
  `other_deductions` decimal(10,2) NOT NULL DEFAULT 0.00,
  `other_deductions_note` varchar(255) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `paid_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `payroll_periods`
--

CREATE TABLE `payroll_periods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `status` enum('draft','finalized','paid') NOT NULL DEFAULT 'draft',
  `total_amount` decimal(12,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `finalized_by` bigint(20) UNSIGNED DEFAULT NULL,
  `finalized_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1369, 'users.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1370, 'users.create', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1371, 'users.edit', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1372, 'users.delete', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1373, 'roles.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1374, 'roles.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1375, 'stores.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1376, 'catalog.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1377, 'catalog.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1378, 'procurement.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1379, 'procurement.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1380, 'orders.view_all', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1381, 'orders.view_own', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1382, 'orders.create', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1383, 'orders.edit', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1384, 'orders.assign', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1385, 'orders.confirm', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1386, 'orders.follow_up', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1387, 'orders.cancel', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1388, 'orders.add_notes', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1389, 'inventory.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1390, 'inventory.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1391, 'warehouse.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1392, 'warehouse.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1393, 'shipping.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1394, 'shipping.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1395, 'returns.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1396, 'returns.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1397, 'accounting.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1398, 'accounting.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1399, 'finance.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1400, 'hr.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1401, 'hr.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1402, 'crm.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1403, 'crm.manage', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1404, 'reports.view', 'web', '2026-04-14 17:43:38', '2026-04-14 17:43:38'),
(1405, 'hr.approve', 'web', '2026-04-18 15:51:30', '2026-04-18 15:51:30'),
(1406, 'settings.manage', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1407, 'templates.manage', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1408, 'orders.edit_financials', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1409, 'orders.set_status', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1410, 'warehouse.reports', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1411, 'shipping.waybills', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1412, 'accounting.reconcile', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1413, 'finance.profitability', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1414, 'reports.financial', 'web', '2026-04-18 16:30:28', '2026-04-18 16:30:28'),
(1415, 'users.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1416, 'users.create', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1417, 'users.edit', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1418, 'users.delete', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1419, 'roles.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1420, 'roles.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1421, 'stores.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1422, 'settings.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1423, 'templates.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1424, 'catalog.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1425, 'catalog.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1426, 'orders.view_all', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1427, 'orders.view_own', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1428, 'orders.create', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1429, 'orders.edit', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1430, 'orders.edit_financials', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1431, 'orders.assign', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1432, 'orders.confirm', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1433, 'orders.set_status', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1434, 'orders.follow_up', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1435, 'orders.cancel', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1436, 'orders.add_notes', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1437, 'inventory.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1438, 'inventory.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1439, 'warehouse.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1440, 'warehouse.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1441, 'warehouse.reports', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1442, 'shipping.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1443, 'shipping.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1444, 'shipping.waybills', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1445, 'returns.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1446, 'returns.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1447, 'accounting.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1448, 'accounting.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1449, 'accounting.reconcile', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1450, 'finance.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1451, 'finance.profitability', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1452, 'hr.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1453, 'hr.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1454, 'crm.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1455, 'crm.manage', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1456, 'reports.view', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58'),
(1457, 'reports.financial', 'sanctum', '2026-05-07 19:56:58', '2026-05-07 19:56:58');

-- --------------------------------------------------------

--
-- بنية الجدول `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\User', 74, 'auth_token', '5b40c3d14a064e65c19560e7fcb3334d19e434036db1bec0aa913f82cd0e73bd', '[\"*\"]', '2026-04-14 17:55:12', '2026-04-15 01:45:31', '2026-04-14 17:45:31', '2026-04-14 17:55:12'),
(2, 'App\\Models\\User', 74, 'auth_token', '991bd6ee08005f426128b3a9d958e4b919565cb107eef3f35561cbe8c941f17d', '[\"*\"]', '2026-04-20 19:46:26', '2026-04-21 03:38:42', '2026-04-20 19:38:42', '2026-04-20 19:46:26'),
(3, 'App\\Models\\User', 76, 'auth_token', 'e717d028249740c1ecf1d36aed9af6d6f768ece42767dfe0d2ce348cf26c4642', '[\"*\"]', '2026-04-20 19:47:49', '2026-04-21 03:47:38', '2026-04-20 19:47:38', '2026-04-20 19:47:49'),
(4, 'App\\Models\\User', 73, 'auth_token', '17493e97d97e03e767554fe4954f9cac44615bb9f0039c15dae292093d35274a', '[\"*\"]', '2026-04-20 19:53:19', '2026-04-21 03:48:26', '2026-04-20 19:48:26', '2026-04-20 19:53:19'),
(5, 'App\\Models\\User', 74, 'auth_token', 'f7d50f402cf36a2898aa2a34955dafb806a5d23b2f0fd788b6bc14047945c842', '[\"*\"]', '2026-04-20 22:19:27', '2026-04-21 04:30:20', '2026-04-20 20:30:20', '2026-04-20 22:19:27'),
(6, 'App\\Models\\User', 73, 'auth_token', '3c463b7ed065b0207314b02a33d477863c5ce4515cb467160a03ecbe5f3aa732', '[\"*\"]', '2026-04-22 16:54:12', '2026-04-23 00:33:57', '2026-04-22 16:33:57', '2026-04-22 16:54:12'),
(7, 'App\\Models\\User', 74, 'auth_token', 'd3a5f3267032b1e8241af644f665eb1d361c34935762b2b70cdc08c72c67bd33', '[\"*\"]', '2026-04-22 16:59:28', '2026-04-23 00:55:00', '2026-04-22 16:55:00', '2026-04-22 16:59:28'),
(8, 'App\\Models\\User', 22, 'auth_token', '8fe43ebe9741889f66c237011ce0079e73e644629dfbdd5790b042f1e9850ed8', '[\"*\"]', '2026-04-22 17:22:03', '2026-04-23 01:15:08', '2026-04-22 17:15:08', '2026-04-22 17:22:03'),
(9, 'App\\Models\\User', 22, 'auth_token', '5b6decab4f8279f10bce55495a799836a8bcb5de2e64ca7d81990cc0b6f4aad2', '[\"*\"]', '2026-05-07 19:20:51', '2026-05-08 01:23:30', '2026-05-07 17:23:30', '2026-05-07 19:20:51'),
(10, 'App\\Models\\User', 22, 'auth_token', '474e6d55be1ffcde06ccac1c51d1080c15cfcabf3737ea6398f933f22f35efec', '[\"*\"]', '2026-05-07 22:32:46', '2026-05-08 02:56:25', '2026-05-07 18:56:25', '2026-05-07 22:32:46'),
(11, 'App\\Models\\User', 22, 'auth_token', 'f383bab589a874490f3e63007a39f8d12d0129d0d4fc8473607606f64f0b939d', '[\"*\"]', '2026-05-07 20:00:52', '2026-05-08 03:33:47', '2026-05-07 19:33:47', '2026-05-07 20:00:52'),
(12, 'App\\Models\\User', 22, 'auth_token', 'ac30fe5c173b3523e11ca24b41ae8c6387c110bca7afcddde53e1299f112cd68', '[\"*\"]', '2026-05-07 20:03:53', '2026-05-08 04:03:50', '2026-05-07 20:03:50', '2026-05-07 20:03:53'),
(13, 'App\\Models\\User', 21, 'auth_token', '6055d8cf9b1c2b9f82438ad3b780a6bfabae08464a9596750d9e4ccc5c4aa4f2', '[\"*\"]', '2026-05-07 22:18:47', '2026-05-08 04:04:56', '2026-05-07 20:04:56', '2026-05-07 22:18:47'),
(14, 'App\\Models\\User', 22, 'auth_token', '2f89318d3a6d30036c6bc820cbed92caabb571bc0023a9fa46c4d1787373e154', '[\"*\"]', '2026-05-08 19:46:04', '2026-05-09 02:24:12', '2026-05-08 18:24:12', '2026-05-08 19:46:04'),
(15, 'App\\Models\\User', 22, 'auth_token', 'f260e2a7c98ffadcfc4a1d182d3ab4f0830a1f370435dff5734c7834e276ce7f', '[\"*\"]', '2026-05-08 19:55:33', '2026-05-09 03:51:30', '2026-05-08 19:51:30', '2026-05-08 19:55:33'),
(16, 'App\\Models\\User', 21, 'auth_token', '0314ef6c1533672adfec74ed78b00024d96c82008411ee6953e14666cf1a21ee', '[\"*\"]', '2026-05-08 19:58:26', '2026-05-09 03:55:58', '2026-05-08 19:55:58', '2026-05-08 19:58:26'),
(17, 'App\\Models\\User', 22, 'auth_token', '100296589b0f33506d14fcf31ebc0d811ad87c21af3fa4bf9a71caba4adb6af3', '[\"*\"]', '2026-05-08 20:03:36', '2026-05-09 04:00:23', '2026-05-08 20:00:23', '2026-05-08 20:03:36'),
(18, 'App\\Models\\User', 22, 'auth_token', 'bad379d1c1de2c4deba62af7bf973ef58e82d6f8cc093bd13f25347020e61a3b', '[\"*\"]', '2026-05-12 19:55:46', '2026-05-12 23:26:53', '2026-05-12 15:26:53', '2026-05-12 19:55:46'),
(19, 'App\\Models\\User', 22, 'auth_token', '95ecf9d1f445c8946d30c4170756103be5b366f1ad0a6d506b7b4134a6a449a2', '[\"*\"]', '2026-05-13 23:06:29', '2026-05-14 06:11:07', '2026-05-13 22:11:07', '2026-05-13 23:06:29'),
(20, 'App\\Models\\User', 22, 'auth_token', '28c87c8ef08d6d4255254d280b64767b3e5686b2d8bf57039dfb801423148366', '[\"*\"]', '2026-05-14 19:26:49', '2026-05-15 01:34:22', '2026-05-14 17:34:23', '2026-05-14 19:26:49'),
(21, 'App\\Models\\User', 22, 'auth_token', 'fb6a17ccdcbfe96164e36d852e496a125f5155f37ceecc6557349d19f7790ac5', '[\"*\"]', '2026-05-15 15:32:49', '2026-05-15 20:44:43', '2026-05-15 12:44:43', '2026-05-15 15:32:49'),
(22, 'App\\Models\\User', 22, 'auth_token', 'b13809c4cd8c26fb08789ca37d148e141b480c7d8076165899b96fa0ae2b7e01', '[\"*\"]', '2026-05-15 18:59:29', '2026-05-15 23:33:29', '2026-05-15 15:33:29', '2026-05-15 18:59:29'),
(23, 'App\\Models\\User', 22, 'auth_token', 'c89cb8803cac0712ea8cd7bd86b66f7c7e5c2a6638e9593a880433a17a7379fb', '[\"*\"]', '2026-05-15 20:26:54', '2026-05-16 03:40:37', '2026-05-15 19:40:37', '2026-05-15 20:26:54'),
(24, 'App\\Models\\User', 22, 'auth_token', 'e2a819f9db7cf46fdd4f20fd5c05e782646c24ffc80c7bd68d8b1f482f17fb22', '[\"*\"]', '2026-05-16 21:08:15', '2026-05-17 04:34:15', '2026-05-16 20:34:15', '2026-05-16 21:08:15'),
(25, 'App\\Models\\User', 22, 'auth_token', '9eca3ce7b931b563c4e1c02d0c9e02a9bed524ce6df79b81e489261013314146', '[\"*\"]', '2026-05-16 20:36:49', '2026-05-17 04:36:05', '2026-05-16 20:36:05', '2026-05-16 20:36:49'),
(26, 'App\\Models\\User', 22, 'auth_token', 'ad672fff753df80e420e3b8cd7eb1ea9e833b4f36bffa07763bdc99ca1a3b079', '[\"*\"]', '2026-05-16 21:51:12', '2026-05-17 04:48:10', '2026-05-16 20:48:10', '2026-05-16 21:51:12'),
(27, 'App\\Models\\User', 22, 'auth_token', '76a07949cfdc8995f575d9da908278aad0ec3d6df55176cc6195f4de8862edf9', '[\"*\"]', '2026-05-19 22:22:09', '2026-05-20 05:12:51', '2026-05-19 21:12:51', '2026-05-19 22:22:09'),
(28, 'App\\Models\\User', 14, 'auth_token', 'c02eff6c69d059bcd28edab3f2b3416fb0ef44571ee771ab2473633afdbc13c4', '[\"*\"]', '2026-05-19 21:59:45', '2026-05-20 05:39:24', '2026-05-19 21:39:24', '2026-05-19 21:59:45'),
(29, 'App\\Models\\User', 15, 'auth_token', '0c78c0be53fe71fe6cacffc6cd8d7b308edd0cc76c3ee8c20dc99adaac9201ac', '[\"*\"]', '2026-05-19 22:09:21', '2026-05-20 05:43:17', '2026-05-19 21:43:17', '2026-05-19 22:09:21'),
(30, 'App\\Models\\User', 17, 'auth_token', 'bdc8fbccbcdd3ee707da0912e59ad4e8ec6f4821b9f2dc01bdf907dd6a7aee09', '[\"*\"]', '2026-05-19 22:09:09', '2026-05-20 06:03:11', '2026-05-19 22:03:11', '2026-05-19 22:09:09'),
(31, 'App\\Models\\User', 20, 'auth_token', '49f0a55faa51fd413727523a5cedb6e947ddbd3a2e26020110cadb36a7f0abef', '[\"*\"]', '2026-05-19 22:15:29', '2026-05-20 06:10:27', '2026-05-19 22:10:27', '2026-05-19 22:15:29'),
(32, 'App\\Models\\User', 21, 'auth_token', '61807e6f6362683600c048b74069ec65af12beb0f28ded3161d38d582fcb07f6', '[\"*\"]', '2026-05-19 22:28:20', '2026-05-20 06:16:27', '2026-05-19 22:16:27', '2026-05-19 22:28:20'),
(33, 'App\\Models\\User', 22, 'auth_token', '19f0e5a468f4e20caf4de90dd332eba22a036922aad3454e3bf980ed3d59d6fa', '[\"*\"]', '2026-05-20 14:52:43', '2026-05-20 16:05:59', '2026-05-20 08:05:59', '2026-05-20 14:52:43'),
(34, 'App\\Models\\User', 14, 'auth_token', '4ecf8b80bb50d6143619339c6e9910204a2cec4d0a0ff2c0d12a0d3b3a85955d', '[\"*\"]', '2026-05-20 08:59:35', '2026-05-20 16:49:15', '2026-05-20 08:49:15', '2026-05-20 08:59:35'),
(35, 'App\\Models\\User', 22, 'auth_token', '1bfdcf6daaa4c93ffc282d9754d9b4dbcbab72f832bddd8d7fa239f2100cf240', '[\"*\"]', '2026-05-20 17:37:02', '2026-05-20 23:46:57', '2026-05-20 15:46:57', '2026-05-20 17:37:02'),
(36, 'App\\Models\\User', 22, 'auth_token', '0ceb2d086ebab34f6bb7ff4f4db1b1e644e77704867f470267080d4eb5155dc8', '[\"*\"]', '2026-05-22 12:12:15', '2026-05-22 16:21:55', '2026-05-22 08:21:55', '2026-05-22 12:12:15'),
(37, 'App\\Models\\User', 14, 'auth_token', '5ddc658e38da865509db223c1d22bf7afcf65a9d1582deb9d450c04aa7c22d65', '[\"*\"]', '2026-05-22 10:46:31', '2026-05-22 16:31:00', '2026-05-22 08:31:00', '2026-05-22 10:46:31'),
(38, 'App\\Models\\User', 15, 'auth_token', '4434973bba0667449cafd5f9853ab31bff164749e8dc6173a41ee3f4b400be4b', '[\"*\"]', '2026-05-22 10:46:32', '2026-05-22 16:35:26', '2026-05-22 08:35:26', '2026-05-22 10:46:32'),
(39, 'App\\Models\\User', 17, 'auth_token', '361c6ba9738e6b221bde1ca58870133cef8bd0ecfacafffc8b13cef3b84a7494', '[\"*\"]', '2026-05-22 10:46:33', '2026-05-22 16:39:57', '2026-05-22 08:39:57', '2026-05-22 10:46:33'),
(40, 'App\\Models\\User', 22, 'auth_token', 'cbc796821fb51ee910936c105a19e9cafd3bbcb966369bc4bd7aa7a971c0af05', '[\"*\"]', '2026-05-22 12:05:07', '2026-05-22 18:47:44', '2026-05-22 10:47:47', '2026-05-22 12:05:07'),
(41, 'App\\Models\\User', 14, 'auth_token', '72ef7e848acd7bd98e2d003e7421e18fe626030c0bebfc5c0e9a76d03ee6339a', '[\"*\"]', '2026-05-22 12:05:52', '2026-05-22 20:05:30', '2026-05-22 12:05:30', '2026-05-22 12:05:52'),
(42, 'App\\Models\\User', 14, 'auth_token', 'f2c3b3d2e53e7194cf6965a2e205d060a3ca1da2c7a77a83f00bec6021ebffee', '[\"*\"]', '2026-05-22 12:06:38', '2026-05-22 20:06:01', '2026-05-22 12:06:02', '2026-05-22 12:06:38'),
(43, 'App\\Models\\User', 22, 'auth_token', 'cbdf534310ebf104fddbce0f01c70b6db7512c1e89710ce8149a8b611d1b3194', '[\"*\"]', '2026-05-25 16:47:23', '2026-05-26 00:45:34', '2026-05-25 16:45:34', '2026-05-25 16:47:23'),
(44, 'App\\Models\\User', 22, 'auth_token', '548df8c4592d961dd2204cb01e4ae596a0cd2541d32641cc6bf901b9950c30b3', '[\"*\"]', '2026-05-27 15:37:36', '2026-05-27 23:14:16', '2026-05-27 15:14:16', '2026-05-27 15:37:36'),
(45, 'App\\Models\\User', 22, 'auth_token', '08988275967ab0fe3a0ba1545d64c377737d128ae1184a0a31e45a3319ea4884', '[\"*\"]', '2026-05-28 12:25:46', '2026-05-28 15:42:55', '2026-05-28 07:42:56', '2026-05-28 12:25:46'),
(46, 'App\\Models\\User', 22, 'auth_token', 'd7a1e3f2392c657bc678becc64068ff343b273be0304e8aebc763658b2529f48', '[\"*\"]', '2026-05-29 22:04:34', '2026-05-30 04:00:05', '2026-05-29 20:00:05', '2026-05-29 22:04:34'),
(47, 'App\\Models\\User', 22, 'auth_token', '04869af5e6040fa932e4c30af7f32f6553fc4a7fa940c256f0aa3968f451ab40', '[\"*\"]', '2026-05-30 10:08:43', '2026-05-30 15:21:08', '2026-05-30 07:21:08', '2026-05-30 10:08:43'),
(48, 'App\\Models\\User', 22, 'auth_token', '493a98df1c91fed176fa5d5d489d469f95635e6b27d091a52414c9b798a0d4b9', '[\"*\"]', '2026-06-03 17:33:49', '2026-06-03 20:47:40', '2026-06-03 12:47:40', '2026-06-03 17:33:49'),
(49, 'App\\Models\\User', 22, 'auth_token', '8255227963a233e4f9f4a0ed9bcd267a9a8b76ae77c09fcb5ce51263bd99aef5', '[\"*\"]', '2026-06-30 18:11:20', '2026-07-01 01:16:12', '2026-06-30 17:16:12', '2026-06-30 18:11:20'),
(50, 'App\\Models\\User', 22, 'auth_token', '6410be1ae7ee2d65dc81b080eeaeef27e049d86987e13e2c09d212319a12a227', '[\"*\"]', '2026-06-30 20:38:23', '2026-07-01 01:19:02', '2026-06-30 17:19:02', '2026-06-30 20:38:23'),
(51, 'App\\Models\\User', 22, 'auth_token', '814167847480a2d9a2e9c177f5df6fd0d49b7e75be3df2c4893d252372c864ff', '[\"*\"]', '2026-07-01 10:22:57', '2026-07-01 17:27:45', '2026-07-01 09:27:45', '2026-07-01 10:22:57');

-- --------------------------------------------------------

--
-- بنية الجدول `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`images`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `sku` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `products`
--

INSERT INTO `products` (`id`, `store_id`, `name`, `description`, `cost_price`, `selling_price`, `images`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `sku`, `deleted_at`) VALUES
(47, NULL, 'قميص', NULL, 0.00, 0.00, NULL, 1, 74, NULL, '2026-04-20 20:46:09', '2026-04-20 20:46:09', 'skkkk', NULL),
(48, NULL, 'حذاء جلد', NULL, 0.00, 0.00, NULL, 1, 22, NULL, '2026-05-14 17:38:50', '2026-05-14 17:38:50', 'shoe', NULL),
(49, NULL, 'حذاء كلاسيك جلد', 'حذاء رجالي كلاسيك مصنوع من الجلد الطبيعي', 0.00, 0.00, NULL, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 'SHOE-CLS-001', NULL),
(50, NULL, 'حذاء سبورت', 'حذاء رياضي خفيف الوزن مناسب للاستخدام اليومي', 0.00, 0.00, NULL, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 'SHOE-SPT-001', NULL),
(51, NULL, 'حذاء كاجوال سويدي', 'حذاء كاجوال من الجلد السويدي مريح للاستخدام اليومي', 0.00, 0.00, NULL, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 'SHOE-CAS-001', NULL),
(52, NULL, 'بوت شتوي', 'بوت شتوي دافئ مناسب للطقس البارد', 0.00, 0.00, NULL, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 'SHOE-BOT-001', NULL),
(53, NULL, 'شبشب جلد', 'شبشب جلد طبيعي مريح للمنزل والخروج', 0.00, 0.00, NULL, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 'SHOE-SLP-001', NULL),
(54, NULL, 'منتج اختبار', NULL, 0.00, 0.00, NULL, 1, 14, NULL, '2026-07-01 09:24:19', '2026-07-01 09:24:19', 'TEST-PROD', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `product_price_histories`
--

CREATE TABLE `product_price_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `variant_id` bigint(20) UNSIGNED DEFAULT NULL,
  `old_price` decimal(10,2) DEFAULT NULL,
  `new_price` decimal(10,2) DEFAULT NULL,
  `old_cost` decimal(10,2) DEFAULT NULL,
  `new_cost` decimal(10,2) DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `product_variants`
--

CREATE TABLE `product_variants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `color_id` bigint(20) UNSIGNED DEFAULT NULL,
  `size_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sku` varchar(255) NOT NULL,
  `barcode` varchar(255) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `cost_price` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `product_variants`
--

INSERT INTO `product_variants` (`id`, `product_id`, `color_id`, `size_id`, `sku`, `barcode`, `qr_code`, `selling_price`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`, `cost_price`) VALUES
(47, 47, 1, 1, 'gggggggggg', NULL, NULL, 200.00, 1, 74, NULL, '2026-04-20 20:46:10', '2026-04-20 20:46:10', 0.00),
(48, 48, 1, 1, 'shoe-1', NULL, NULL, 200.00, 1, 22, NULL, '2026-05-14 17:38:51', '2026-05-14 17:38:51', 0.00),
(49, 49, 3, 5, 'SHOE-CLS-001-BLK-40', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(50, 49, 3, 6, 'SHOE-CLS-001-BLK-41', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(51, 49, 3, 7, 'SHOE-CLS-001-BLK-42', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(52, 49, 3, 1, 'SHOE-CLS-001-BLK-43', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(53, 49, 5, 5, 'SHOE-CLS-001-BRN-40', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(54, 49, 5, 6, 'SHOE-CLS-001-BRN-41', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(55, 49, 5, 7, 'SHOE-CLS-001-BRN-42', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(56, 49, 5, 1, 'SHOE-CLS-001-BRN-43', NULL, NULL, 450.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 200.00),
(57, 49, 10, 6, 'SHOE-CLS-001-CML-41', NULL, NULL, 480.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 210.00),
(58, 49, 10, 7, 'SHOE-CLS-001-CML-42', NULL, NULL, 480.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 210.00),
(59, 49, 10, 1, 'SHOE-CLS-001-CML-43', NULL, NULL, 480.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 210.00),
(60, 50, 3, 4, 'SHOE-SPT-001-BLK-39', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(61, 50, 3, 5, 'SHOE-SPT-001-BLK-40', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(62, 50, 3, 6, 'SHOE-SPT-001-BLK-41', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(63, 50, 3, 7, 'SHOE-SPT-001-BLK-42', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(64, 50, 3, 1, 'SHOE-SPT-001-BLK-43', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(65, 50, 3, 8, 'SHOE-SPT-001-BLK-44', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(66, 50, 4, 4, 'SHOE-SPT-001-WHT-39', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(67, 50, 4, 5, 'SHOE-SPT-001-WHT-40', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(68, 50, 4, 6, 'SHOE-SPT-001-WHT-41', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(69, 50, 4, 7, 'SHOE-SPT-001-WHT-42', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(70, 50, 4, 1, 'SHOE-SPT-001-WHT-43', NULL, NULL, 350.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 150.00),
(71, 50, 7, 5, 'SHOE-SPT-001-GRY-40', NULL, NULL, 360.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 155.00),
(72, 50, 7, 6, 'SHOE-SPT-001-GRY-41', NULL, NULL, 360.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 155.00),
(73, 50, 7, 7, 'SHOE-SPT-001-GRY-42', NULL, NULL, 360.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 155.00),
(74, 50, 7, 1, 'SHOE-SPT-001-GRY-43', NULL, NULL, 360.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 155.00),
(75, 50, 7, 8, 'SHOE-SPT-001-GRY-44', NULL, NULL, 360.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 155.00),
(76, 51, 8, 5, 'SHOE-CAS-001-BEG-40', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(77, 51, 8, 6, 'SHOE-CAS-001-BEG-41', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(78, 51, 8, 7, 'SHOE-CAS-001-BEG-42', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(79, 51, 8, 1, 'SHOE-CAS-001-BEG-43', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(80, 51, 5, 5, 'SHOE-CAS-001-BRN-40', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(81, 51, 5, 6, 'SHOE-CAS-001-BRN-41', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(82, 51, 5, 7, 'SHOE-CAS-001-BRN-42', NULL, NULL, 380.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 170.00),
(83, 51, 6, 6, 'SHOE-CAS-001-NVY-41', NULL, NULL, 390.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 175.00),
(84, 51, 6, 7, 'SHOE-CAS-001-NVY-42', NULL, NULL, 390.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 175.00),
(85, 51, 6, 1, 'SHOE-CAS-001-NVY-43', NULL, NULL, 390.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 175.00),
(86, 51, 6, 8, 'SHOE-CAS-001-NVY-44', NULL, NULL, 390.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 175.00),
(87, 52, 3, 5, 'SHOE-BOT-001-BLK-40', NULL, NULL, 550.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 250.00),
(88, 52, 3, 6, 'SHOE-BOT-001-BLK-41', NULL, NULL, 550.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 250.00),
(89, 52, 3, 7, 'SHOE-BOT-001-BLK-42', NULL, NULL, 550.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 250.00),
(90, 52, 3, 1, 'SHOE-BOT-001-BLK-43', NULL, NULL, 550.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 250.00),
(91, 52, 3, 8, 'SHOE-BOT-001-BLK-44', NULL, NULL, 550.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 250.00),
(92, 52, 5, 6, 'SHOE-BOT-001-BRN-41', NULL, NULL, 560.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 255.00),
(93, 52, 5, 7, 'SHOE-BOT-001-BRN-42', NULL, NULL, 560.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 255.00),
(94, 52, 5, 1, 'SHOE-BOT-001-BRN-43', NULL, NULL, 560.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 255.00),
(95, 53, 3, 5, 'SHOE-SLP-001-BLK-40', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(96, 53, 3, 6, 'SHOE-SLP-001-BLK-41', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(97, 53, 3, 7, 'SHOE-SLP-001-BLK-42', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(98, 53, 3, 1, 'SHOE-SLP-001-BLK-43', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(99, 53, 3, 8, 'SHOE-SLP-001-BLK-44', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(100, 53, 3, 9, 'SHOE-SLP-001-BLK-45', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(101, 53, 5, 5, 'SHOE-SLP-001-BRN-40', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(102, 53, 5, 6, 'SHOE-SLP-001-BRN-41', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(103, 53, 5, 7, 'SHOE-SLP-001-BRN-42', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(104, 53, 5, 1, 'SHOE-SLP-001-BRN-43', NULL, NULL, 180.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 70.00),
(105, 53, 10, 6, 'SHOE-SLP-001-CML-41', NULL, NULL, 190.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 75.00),
(106, 53, 10, 7, 'SHOE-SLP-001-CML-42', NULL, NULL, 190.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 75.00),
(107, 53, 10, 1, 'SHOE-SLP-001-CML-43', NULL, NULL, 190.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 75.00),
(108, 53, 10, 8, 'SHOE-SLP-001-CML-44', NULL, NULL, 190.00, 1, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18', 75.00),
(109, 54, NULL, NULL, 'TEST-VAR', NULL, NULL, 100.00, 1, NULL, NULL, '2026-07-01 09:24:19', '2026-07-01 09:24:19', 50.00);

-- --------------------------------------------------------

--
-- بنية الجدول `reservations`
--

CREATE TABLE `reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `status` enum('active','released','converted') NOT NULL DEFAULT 'active',
  `reserved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `released_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `return_items`
--

CREATE TABLE `return_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_return_id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `returned_to_stock` tinyint(1) NOT NULL DEFAULT 0,
  `condition` varchar(30) NOT NULL DEFAULT 'good',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `return_items`
--

INSERT INTO `return_items` (`id`, `order_return_id`, `variant_id`, `quantity`, `unit_price`, `refund_amount`, `returned_to_stock`, `condition`, `created_at`, `updated_at`) VALUES
(1, 1, 109, 1, 100.00, 100.00, 1, 'good', '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(2, 2, 109, 1, 100.00, 100.00, 0, 'damaged', '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(3, 3, 109, 1, 100.00, 100.00, 1, 'good', '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(4, 4, 109, 1, 100.00, 100.00, 1, 'good', '2026-07-01 10:22:47', '2026-07-01 10:22:47'),
(5, 5, 109, 1, 100.00, 100.00, 0, 'damaged', '2026-07-01 10:22:48', '2026-07-01 10:22:48'),
(6, 6, 109, 1, 100.00, 100.00, 1, 'good', '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `revenues`
--

CREATE TABLE `revenues` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(255) NOT NULL DEFAULT 'order',
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cash_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` text DEFAULT NULL,
  `revenue_date` date DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `revenue_scope` varchar(30) NOT NULL DEFAULT 'business',
  `collected_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `revenue_categories`
--

CREATE TABLE `revenue_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#64748b',
  `icon` varchar(50) NOT NULL DEFAULT 'circle',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `revenue_categories`
--

INSERT INTO `revenue_categories` (`id`, `name`, `color`, `icon`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'رسوم شحن محصلة', '#0f766e', 'truck', 0, 1, 14, '2026-07-01 09:24:23', '2026-07-01 09:24:23'),
(2, 'مبيعات التجزئة', '#16a34a', 'shopping-cart', 0, 1, NULL, '2026-07-01 10:09:31', '2026-07-01 10:09:31');

-- --------------------------------------------------------

--
-- بنية الجدول `revenue_category_items`
--

CREATE TABLE `revenue_category_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `revenue_category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `roles`
--

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(381, 'admin', 'web', '2026-04-14 17:43:39', '2026-04-14 17:43:39'),
(383, 'moderation', 'web', '2026-04-14 17:43:39', '2026-04-14 17:43:39'),
(384, 'confirmation', 'web', '2026-04-14 17:43:39', '2026-04-14 17:43:39'),
(385, 'shipping_team', 'web', '2026-04-14 17:43:39', '2026-04-14 17:43:39'),
(387, 'warehouse_manager', 'web', '2026-04-14 17:43:39', '2026-04-14 17:43:39'),
(389, 'accountant', 'web', '2026-04-14 17:43:39', '2026-04-14 17:43:39');

-- --------------------------------------------------------

--
-- بنية الجدول `role_has_permissions`
--

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `role_has_permissions`
--

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`) VALUES
(1369, 381),
(1370, 381),
(1371, 381),
(1372, 381),
(1373, 381),
(1374, 381),
(1375, 381),
(1376, 381),
(1377, 381),
(1380, 381),
(1380, 383),
(1380, 384),
(1380, 385),
(1381, 381),
(1382, 381),
(1382, 383),
(1383, 381),
(1383, 383),
(1383, 384),
(1384, 381),
(1385, 381),
(1385, 384),
(1386, 381),
(1386, 384),
(1387, 381),
(1388, 381),
(1388, 383),
(1388, 384),
(1389, 381),
(1389, 387),
(1390, 381),
(1390, 387),
(1391, 381),
(1391, 387),
(1392, 381),
(1392, 387),
(1393, 381),
(1393, 385),
(1394, 381),
(1394, 385),
(1395, 381),
(1395, 383),
(1395, 384),
(1395, 387),
(1395, 389),
(1396, 381),
(1396, 383),
(1396, 384),
(1396, 387),
(1397, 381),
(1397, 389),
(1398, 381),
(1398, 389),
(1399, 381),
(1399, 389),
(1402, 381),
(1403, 381),
(1404, 381),
(1406, 381),
(1407, 381),
(1408, 381),
(1408, 384),
(1409, 381),
(1409, 385),
(1410, 381),
(1410, 387),
(1411, 381),
(1411, 385),
(1412, 381),
(1412, 389),
(1413, 381),
(1413, 389),
(1414, 381),
(1414, 389);

-- --------------------------------------------------------

--
-- بنية الجدول `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('2JBAHTiHMA4hKKkMkoHVmIR5HL1ynIPbxQyTOVJV', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTldwUnlaSE5tNDBIMVZMNDloemtaM3VJT3g5UHZtQnZGUXVqVW05YSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1780126759),
('48PMq1i9x51184iABUKtyXGa71fqvTCsLL0OY30f', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoieTlYY0Z4cWlIYVdWbGhZSFhJYzJpWFZoZTRUbDl6RlZWSFlxWE04TCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1779894827),
('gM6sw6AcvHo5bTGVBQ5gxTC47sYjPDCmQ1rjjjIs', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiVDlucjF0bXpWVHZyNFQ0SUp1QTF1ZHVHMEJsSTRCZ01FdGxVY0tSTyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1778710258),
('qo7IlM5xaDtv0EchQi0EjVH3gHRVqDBMycJLN0UI', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoibkNNckd6WWhSY2N1eW12TFNZbHFZVmVSVEYwVHBkRm1qZHludmpNRSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1778877993),
('zESAXynHDHglxVvsU7evTTNEYbNcrSoGOM5DmOW4', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiYWVoNGpLaktRSGQybVdyd3hQcmVEV3czVUNycjkyYUpVcUJBQmVZciI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1778180156);

-- --------------------------------------------------------

--
-- بنية الجدول `settings`
--

CREATE TABLE `settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `label` varchar(255) DEFAULT NULL,
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `type`, `label`, `group`, `created_at`, `updated_at`) VALUES
(7, 'low_stock_threshold', '5', 'number', 'حد المخزون المنخفض الافتراضي', 'inventory', '2026-04-20 19:41:46', '2026-04-20 19:41:46'),
(9, 'bosta_api_key', '', 'string', 'مفتاح API بوسطة', 'bosta', '2026-05-21 10:38:30', '2026-05-21 10:38:30'),
(10, 'bosta_base_url', 'https://app.bosta.co/api/v2', 'string', 'رابط API بوسطة (Base URL)', 'bosta', '2026-05-21 10:38:30', '2026-05-21 10:38:30'),
(11, 'bosta_business_location_id', '', 'string', 'معرّف الموقع التجاري (businessLocationId)', 'bosta', '2026-05-21 10:38:30', '2026-05-21 10:38:30'),
(12, 'bosta_webhook_secret', '', 'string', 'كود سر الـ Webhook', 'bosta', '2026-05-21 10:38:30', '2026-05-21 10:38:30'),
(13, 'bosta_package_type', 'Small', 'string', 'نوع الطرد الافتراضي', 'bosta', '2026-05-21 10:38:30', '2026-05-21 10:38:30'),
(14, 'bosta_default_district_id', '', 'string', 'معرّف المنطقة الافتراضية (districtId)', 'bosta', '2026-05-21 10:38:30', '2026-05-21 10:38:30');

-- --------------------------------------------------------

--
-- بنية الجدول `settlements`
--

CREATE TABLE `settlements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `shipping_company_id` bigint(20) UNSIGNED NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `total_shipments` int(11) NOT NULL DEFAULT 0,
  `total_collected` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_remaining` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('open','partial','closed') NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `shipments`
--

CREATE TABLE `shipments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `waybill_number` varchar(255) DEFAULT NULL,
  `link_source` varchar(30) NOT NULL DEFAULT 'order',
  `bosta_id` varchar(100) DEFAULT NULL,
  `bosta_tracking_number` varchar(100) DEFAULT NULL,
  `bosta_state` smallint(5) UNSIGNED DEFAULT NULL,
  `bosta_type` varchar(40) DEFAULT NULL,
  `bosta_brand_name` varchar(255) DEFAULT NULL,
  `bosta_cod` decimal(12,2) DEFAULT NULL,
  `bosta_shipping_fees` decimal(12,2) DEFAULT NULL,
  `bosta_vat` decimal(12,2) DEFAULT NULL,
  `bosta_opening_package_fees` decimal(12,2) DEFAULT NULL,
  `bosta_total_fees` decimal(12,2) DEFAULT NULL,
  `bosta_net_value` decimal(12,2) DEFAULT NULL,
  `bosta_cashout_id` varchar(100) DEFAULT NULL,
  `bosta_payment_status` varchar(50) DEFAULT NULL,
  `bosta_completed_at` timestamp NULL DEFAULT NULL,
  `bosta_confirmed_at` timestamp NULL DEFAULT NULL,
  `bosta_paid_at` timestamp NULL DEFAULT NULL,
  `bosta_financial_status` varchar(50) DEFAULT NULL,
  `bosta_financial_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`bosta_financial_payload`)),
  `bosta_financial_reconciled_at` timestamp NULL DEFAULT NULL,
  `bosta_event_at` timestamp NULL DEFAULT NULL,
  `bosta_delivery_promise_date` date DEFAULT NULL,
  `bosta_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `bosta_exception_code` varchar(40) DEFAULT NULL,
  `bosta_exception_reason` varchar(255) DEFAULT NULL,
  `bosta_confirmed_delivery` tinyint(1) NOT NULL DEFAULT 0,
  `bosta_last_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`bosta_last_payload`)),
  `bosta_last_synced_at` timestamp NULL DEFAULT NULL,
  `external_waybill` varchar(100) DEFAULT NULL,
  `provider_name` varchar(50) DEFAULT NULL,
  `provider_tracking_number` varchar(100) DEFAULT NULL,
  `provider_status_code` varchar(50) DEFAULT NULL,
  `provider_status_label` varchar(200) DEFAULT NULL,
  `provider_event_at` timestamp NULL DEFAULT NULL,
  `provider_last_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`provider_last_payload`)),
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'manual',
  `status` varchar(255) NOT NULL DEFAULT 'created',
  `governorate` varchar(255) DEFAULT NULL,
  `financial_settlement_status` varchar(30) NOT NULL DEFAULT 'pending',
  `settled_cod_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settled_shipping_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settled_return_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settled_exchange_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settled_company_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settlement_adjustment_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settlement_difference_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settlement_last_import_id` bigint(20) UNSIGNED DEFAULT NULL,
  `settlement_last_row_id` bigint(20) UNSIGNED DEFAULT NULL,
  `settlement_last_reconciled_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `shipments`
--

INSERT INTO `shipments` (`id`, `waybill_number`, `link_source`, `bosta_id`, `bosta_tracking_number`, `bosta_state`, `bosta_type`, `bosta_brand_name`, `bosta_cod`, `bosta_shipping_fees`, `bosta_vat`, `bosta_opening_package_fees`, `bosta_total_fees`, `bosta_net_value`, `bosta_cashout_id`, `bosta_payment_status`, `bosta_completed_at`, `bosta_confirmed_at`, `bosta_paid_at`, `bosta_financial_status`, `bosta_financial_payload`, `bosta_financial_reconciled_at`, `bosta_event_at`, `bosta_delivery_promise_date`, `bosta_attempts`, `bosta_exception_code`, `bosta_exception_reason`, `bosta_confirmed_delivery`, `bosta_last_payload`, `bosta_last_synced_at`, `external_waybill`, `provider_name`, `provider_tracking_number`, `provider_status_code`, `provider_status_label`, `provider_event_at`, `provider_last_payload`, `order_id`, `shipping_company_id`, `batch_id`, `type`, `status`, `governorate`, `financial_settlement_status`, `settled_cod_amount`, `settled_shipping_fee`, `settled_return_amount`, `settled_exchange_amount`, `settled_company_due`, `settlement_adjustment_amount`, `settlement_difference_amount`, `settlement_last_import_id`, `settlement_last_row_id`, `settlement_last_reconciled_at`, `shipped_at`, `delivered_at`, `notes`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'WB-RET-A-1782901043', 'order', NULL, NULL, NULL, 'customer_return_pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 2, NULL, 'manual', 'delivered', NULL, 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, '2026-07-01 10:17:23', 'بوليصة استرجاع لطلب العميل #ORD-TEST-A-1782901043', 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(2, 'WB-RET-B-1782901043', 'order', NULL, NULL, NULL, 'customer_return_pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, 2, NULL, 'manual', 'failed', NULL, 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 'بوليصة استرجاع لطلب العميل #ORD-TEST-B-1782901043', 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(3, 'WB-RET-C-1782901043', 'order', NULL, NULL, NULL, 'customer_return_pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 3, 2, NULL, 'manual', 'failed', NULL, 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 'بوليصة استرجاع لطلب العميل #ORD-TEST-C-1782901043', 14, 14, '2026-07-01 10:17:23', '2026-07-01 10:17:23'),
(4, 'WB-RET-A-1782901367', 'order', NULL, NULL, NULL, 'customer_return_pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 4, 2, NULL, 'manual', 'delivered', NULL, 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, '2026-07-01 10:22:48', 'بوليصة استرجاع لطلب العميل #ORD-TEST-A-1782901367', 14, 14, '2026-07-01 10:22:47', '2026-07-01 10:22:48'),
(5, 'WB-RET-B-1782901368', 'order', NULL, NULL, NULL, 'customer_return_pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 5, 2, NULL, 'manual', 'failed', NULL, 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 'بوليصة استرجاع لطلب العميل #ORD-TEST-B-1782901368', 14, 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48'),
(6, 'WB-RET-C-1782901368', 'order', NULL, NULL, NULL, 'customer_return_pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6, 2, NULL, 'manual', 'failed', NULL, 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, NULL, NULL, 'بوليصة استرجاع لطلب العميل #ORD-TEST-C-1782901368', 14, 14, '2026-07-01 10:22:48', '2026-07-01 10:22:48');

-- --------------------------------------------------------

--
-- بنية الجدول `shipment_batches`
--

CREATE TABLE `shipment_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `batch_number` varchar(255) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `shipping_company_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'draft',
  `shipment_count` int(11) NOT NULL DEFAULT 0,
  `total_cod` decimal(12,2) NOT NULL DEFAULT 0.00,
  `settled_amount` decimal(12,2) DEFAULT NULL,
  `settlement_status` varchar(255) DEFAULT NULL,
  `settlement_notes` text DEFAULT NULL,
  `settled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `settled_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `shipping_companies`
--

CREATE TABLE `shipping_companies` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `api_endpoint` varchar(255) DEFAULT NULL,
  `api_key` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `shipping_companies`
--

INSERT INTO `shipping_companies` (`id`, `name`, `phone`, `api_endpoint`, `api_key`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'ارامكس', '01122881051', NULL, NULL, 1, 22, '2026-05-20 16:39:09', '2026-05-20 16:39:09'),
(2, 'شركة شحن اختبار', NULL, NULL, NULL, 1, 14, '2026-07-01 09:24:19', '2026-07-01 09:24:19');

-- --------------------------------------------------------

--
-- بنية الجدول `shipping_imports`
--

CREATE TABLE `shipping_imports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `shipping_company` varchar(255) DEFAULT NULL,
  `provider_key` varchar(50) DEFAULT NULL,
  `import_type` varchar(40) NOT NULL DEFAULT 'status_update',
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `column_mapping` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`column_mapping`)),
  `status_mapping` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`status_mapping`)),
  `tracking_column_type` varchar(255) NOT NULL DEFAULT 'bosta_tracking',
  `force_unsafe` tinyint(1) NOT NULL DEFAULT 0,
  `total_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `success_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `warning_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `skipped_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `failed_rows` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('pending','processing','completed','reverted','failed') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `reverted_at` timestamp NULL DEFAULT NULL,
  `reverted_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `shipping_import_logs`
--

CREATE TABLE `shipping_import_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `import_id` bigint(20) UNSIGNED NOT NULL,
  `row_number` int(10) UNSIGNED NOT NULL,
  `tracking_number` varchar(255) NOT NULL,
  `shipment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`new_data`)),
  `warnings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`warnings`)),
  `confidence` varchar(20) DEFAULT NULL,
  `result` enum('success','warning','skipped','failed') NOT NULL,
  `failure_reason` varchar(255) DEFAULT NULL,
  `reverted` tinyint(1) NOT NULL DEFAULT 0,
  `reverted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `sizes`
--

CREATE TABLE `sizes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `sizes`
--

INSERT INTO `sizes` (`id`, `name`, `sort_order`, `display_order`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, '43', 0, 0, 74, NULL, '2026-04-20 20:45:58', '2026-04-20 20:45:58'),
(2, 'ddddd', 0, 0, 22, NULL, '2026-05-27 15:17:12', '2026-05-27 15:17:12'),
(3, '38', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(4, '39', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(5, '40', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(6, '41', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(7, '42', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(8, '44', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(9, '45', 0, 0, 1, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18');

-- --------------------------------------------------------

--
-- بنية الجدول `stocks`
--

CREATE TABLE `stocks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `available_quantity` int(11) NOT NULL DEFAULT 0,
  `reserved_quantity` int(11) NOT NULL DEFAULT 0,
  `unit_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` int(10) UNSIGNED DEFAULT 5 COMMENT 'Alert when qty drops to or below this value',
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `stocks`
--

INSERT INTO `stocks` (`id`, `variant_id`, `warehouse_id`, `qty`, `available_quantity`, `reserved_quantity`, `unit_cost`, `low_stock_threshold`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(6, 48, 6, 0, 0, 0, 20.00, 5, 22, 22, '2026-05-16 21:01:10', '2026-06-30 17:54:25'),
(7, 47, 6, 0, 0, 0, 200.00, 5, 22, 22, '2026-05-20 13:59:25', '2026-06-30 17:54:25'),
(8, 47, 7, 0, 0, 0, 0.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(9, 48, 7, 0, 0, 0, 0.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(10, 49, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(11, 50, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(12, 51, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(13, 52, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(14, 53, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(15, 54, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(16, 55, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(17, 56, 7, 0, 0, 0, 200.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(18, 57, 7, 0, 0, 0, 210.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(19, 58, 7, 0, 0, 0, 210.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(20, 59, 7, 0, 0, 0, 210.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(21, 60, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(22, 61, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(23, 62, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(24, 63, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(25, 64, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(26, 65, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(27, 66, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(28, 67, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(29, 68, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(30, 69, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(31, 70, 7, 0, 0, 0, 150.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(32, 71, 7, 0, 0, 0, 155.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(33, 72, 7, 0, 0, 0, 155.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(34, 73, 7, 0, 0, 0, 155.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(35, 74, 7, 0, 0, 0, 155.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(36, 75, 7, 0, 0, 0, 155.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(37, 76, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(38, 77, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(39, 78, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(40, 79, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(41, 80, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(42, 81, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(43, 82, 7, 0, 0, 0, 170.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(44, 83, 7, 0, 0, 0, 175.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(45, 84, 7, 0, 0, 0, 175.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(46, 85, 7, 0, 0, 0, 175.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(47, 86, 7, 0, 0, 0, 175.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(48, 87, 7, 0, 0, 0, 250.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(49, 88, 7, 0, 0, 0, 250.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(50, 89, 7, 0, 0, 0, 250.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(51, 90, 7, 0, 0, 0, 250.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(52, 91, 7, 0, 0, 0, 250.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(53, 92, 7, 0, 0, 0, 255.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(54, 93, 7, 0, 0, 0, 255.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(55, 94, 7, 0, 0, 0, 255.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(56, 95, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(57, 96, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(58, 97, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(59, 98, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(60, 99, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(61, 100, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(62, 101, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(63, 102, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(64, 103, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(65, 104, 7, 0, 0, 0, 70.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(66, 105, 7, 0, 0, 0, 75.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(67, 106, 7, 0, 0, 0, 75.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(68, 107, 7, 0, 0, 0, 75.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(69, 108, 7, 0, 0, 0, 75.00, 5, 25, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(70, 109, NULL, 100, 0, 0, 0.00, 5, NULL, NULL, '2026-07-01 09:24:19', '2026-07-01 09:24:19');

-- --------------------------------------------------------

--
-- بنية الجدول `stock_balances`
--

CREATE TABLE `stock_balances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_variant_id` bigint(20) UNSIGNED NOT NULL,
  `available_quantity` int(11) NOT NULL DEFAULT 0,
  `reserved_quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `stock_items`
--

CREATE TABLE `stock_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `qr_code` varchar(100) NOT NULL,
  `variant_id` bigint(20) UNSIGNED NOT NULL,
  `warehouse_id` bigint(20) UNSIGNED DEFAULT NULL,
  `unit_cost` decimal(10,2) DEFAULT NULL,
  `status` enum('in_stock','reserved','shipped','returned','damaged') NOT NULL DEFAULT 'in_stock',
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_printed` tinyint(1) NOT NULL DEFAULT 0,
  `printed_at` timestamp NULL DEFAULT NULL,
  `print_count` int(11) NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `stock_item_movements`
--

CREATE TABLE `stock_item_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `stock_item_id` bigint(20) UNSIGNED NOT NULL,
  `action` enum('received','reserved','shipped','returned','damaged','unreserved','printed') NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `stock_id` bigint(20) UNSIGNED NOT NULL,
  `movement_type` varchar(255) NOT NULL,
  `qty_change` int(11) NOT NULL,
  `reference_type` varchar(255) DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `stores`
--

CREATE TABLE `stores` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `domain` varchar(255) DEFAULT NULL,
  `is_easy_orders_linked` tinyint(1) NOT NULL DEFAULT 0,
  `easy_orders_token` varchar(255) DEFAULT NULL,
  `easy_orders_store_id` varchar(255) DEFAULT NULL,
  `woocommerce_url` varchar(255) DEFAULT NULL,
  `woocommerce_consumer_key` varchar(255) DEFAULT NULL,
  `woocommerce_consumer_secret` varchar(255) DEFAULT NULL,
  `woocommerce_webhook_secret` varchar(255) DEFAULT NULL,
  `is_woocommerce_linked` tinyint(1) NOT NULL DEFAULT 0,
  `easy_orders_webhook_secret` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `stores`
--

INSERT INTO `stores` (`id`, `name`, `slug`, `domain`, `is_easy_orders_linked`, `easy_orders_token`, `easy_orders_store_id`, `woocommerce_url`, `woocommerce_consumer_key`, `woocommerce_consumer_secret`, `woocommerce_webhook_secret`, `is_woocommerce_linked`, `easy_orders_webhook_secret`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(46, 'الماجيك استور', 'almagyk-astor', NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 1, 74, 22, '2026-04-20 20:50:12', '2026-04-22 17:21:32'),
(47, 'متجر2', 'mtgr2', NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 1, 22, NULL, '2026-05-28 09:38:12', '2026-05-28 09:38:12'),
(48, 'متجر اختبار', 'test-store', NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 1, 14, NULL, '2026-07-01 09:24:19', '2026-07-01 09:24:19');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `assigned_store_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'If restricted to specific store',
  `primary_role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `is_active`, `assigned_store_id`, `primary_role_id`, `created_by`, `updated_by`, `remember_token`, `created_at`, `updated_at`) VALUES
(14, 'Sara - Moderation', 'moderation@magic.com', NULL, '$2y$12$axL7kOOXcURL3pGkqrEFQeXE6kKNNwGuRATFEJq/YEea4k7G7upxK', 1, NULL, 383, NULL, 22, NULL, '2026-04-22 17:05:10', '2026-06-03 12:46:16'),
(15, 'Mohamed - Confirmation', 'confirm1@magic.com', NULL, '$2y$12$t9fncYK10osNo9TpThn0reYwhvb5JkHZlcqo/wr58HAsgPRK0ahtC', 1, NULL, 384, NULL, NULL, NULL, '2026-04-22 17:05:10', '2026-06-03 12:46:16'),
(16, 'Nour - Confirmation', 'confirm2@magic.com', NULL, '$2y$12$4Gj93RVHd9ZW9ZCoLexZHuhOkPMtTC8sOjBGjmWKz097KnsessOHq', 1, NULL, 384, NULL, NULL, NULL, '2026-04-22 17:05:10', '2026-06-03 12:46:17'),
(17, 'Khaled - Warehouse Manager', 'warehouse.manager@magic.com', NULL, '$2y$12$0nZOywdC3QOh4qf8aU.I1.zZLJoAmK9/YKlLugg1d.FmjCygDH8qS', 1, NULL, 387, NULL, NULL, NULL, '2026-04-22 17:05:11', '2026-06-03 12:46:17'),
(20, 'Fady - Shipping Officer', 'shipping.officer@magic.com', NULL, '$2y$12$vhZhltEZUnZnfNUWAQ.CNO9ZP4R3h4RCC/giU712fvn9w86V3SV7q', 1, NULL, 385, NULL, NULL, NULL, '2026-04-22 17:05:11', '2026-06-03 12:46:17'),
(21, 'Hassan - Accountant', 'accountant@magic.com', NULL, '$2y$12$aLwAqLBNL.wlYXegcXsl7eGpQul4eWIPxSlaiZ1RpWG5VGLwWlAqi', 1, NULL, 389, NULL, NULL, NULL, '2026-04-22 17:05:12', '2026-06-03 12:46:17'),
(22, 'Super Admin', 'admin@magic.com', NULL, '$2y$12$Z6yYpqaG35eYdabauMM8geAGWmTt.gJIRLFR.1y2t6qsCtKZNaEt2', 1, NULL, 381, NULL, NULL, NULL, '2026-04-22 17:07:14', '2026-04-22 17:07:14'),
(25, 'Super Admin', 'admin@mutfasla.com', NULL, '$2y$12$pJQt6uFb11WojwCD6AkqM.dLVXvRpb7hWg4C2o.GtQCKFRx8k7qKi', 1, NULL, 381, NULL, NULL, NULL, '2026-05-20 08:55:55', '2026-05-20 08:55:55'),
(26, 'Reem - Shipping Team', 'shipping@magic.com', NULL, '$2y$12$pXss9BSIuR1dwouw31HQmOeQ8EZmsrlXBk5lgl3kBQJ9GNHNvmYEu', 1, NULL, 385, NULL, NULL, NULL, '2026-06-03 12:46:17', '2026-06-03 12:46:17');

-- --------------------------------------------------------

--
-- بنية الجدول `warehouses`
--

CREATE TABLE `warehouses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `warehouses`
--

INSERT INTO `warehouses` (`id`, `name`, `store_id`, `location`, `is_active`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(6, 'مستودع الرئيسي', NULL, 'المستودع', 1, 22, NULL, '2026-05-13 22:55:25', '2026-05-13 22:55:25'),
(7, 'المخزن الرئيسي', 46, 'القاهرة - المعادي', 1, 25, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18'),
(8, 'مخزن الإسكندرية', 46, 'الإسكندرية - سيدي جابر', 1, 25, NULL, '2026-06-03 12:46:18', '2026-06-03 12:46:18');

-- --------------------------------------------------------

--
-- بنية الجدول `warehouse_tasks`
--

CREATE TABLE `warehouse_tasks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `return_id` bigint(20) UNSIGNED DEFAULT NULL,
  `exchange_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `assigned_to` bigint(20) UNSIGNED DEFAULT NULL,
  `completed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `whatsapp_templates`
--

CREATE TABLE `whatsapp_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `body` text NOT NULL,
  `message_type` varchar(20) NOT NULL DEFAULT 'manual',
  `variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`variables`)),
  `auto_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`auto_fields`)),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `whatsapp_templates`
--

INSERT INTO `whatsapp_templates` (`id`, `category_id`, `name`, `body`, `message_type`, `variables`, `auto_fields`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'تاكيد الطلب', '{{customer_name}}  اهلا بك {{total_amount}}', 'manual', '[\"customer_name\",\"total_amount\"]', NULL, 0, 1, 22, '2026-05-07 19:01:22', '2026-05-07 19:01:22'),
(2, 3, 'تأكيد الطلب التلقائي', 'السلام عليكم\nتم تأكيد طلبك بنجاح:-\n{{order_details}}', 'auto', '[\"order_details\"]', '[\"customer_name\",\"order_number\",\"governorate\",\"customer_address\",\"store_name\",\"products_summary\",\"deposit_amount\",\"discount_amount\",\"shipping_cost\",\"total_amount\",\"remaining_amount\"]', 0, 1, NULL, '2026-05-29 20:47:30', '2026-05-29 20:47:31'),
(3, 4, 'تأكيد طلب جديد', 'مرحباً {customer_name}، 👋\n\nتم استلام طلبك بنجاح! ✅\n\nرقم الطلب: {order_number}\nالمبلغ الإجمالي: {order_total} جنيه\n\nسيتم التواصل معك قريباً لتأكيد التفاصيل.\n\nشكراً لثقتكم بنا! 🌟', 'manual', '[\"customer_name\",\"order_number\",\"order_total\"]', NULL, 1, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(4, 4, 'تأكيد الطلب مع المنتجات', 'مرحباً {customer_name}، 👋\n\nتم تأكيد طلبك رقم: {order_number}\n\nالمنتجات:\n{order_items}\n\nالمبلغ الإجمالي: {order_total} جنيه\n\nشكراً لاختيارك لنا! 💚', 'manual', '[\"customer_name\",\"order_number\",\"order_items\",\"order_total\"]', NULL, 2, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(5, 5, 'متابعة طلب قيد التحضير', 'مرحباً {customer_name}، 👋\n\nطلبك رقم {order_number} قيد التحضير حالياً 📦\n\nسيتم إشعارك فور جاهزيته للشحن.\n\nشكراً لصبرك! 🙏', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 1, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(6, 5, 'تذكير بطلب معلق', 'مرحباً {customer_name}، 👋\n\nلاحظنا أن طلبك رقم {order_number} لا يزال معلقاً.\n\nهل تحتاج إلى مساعدة لإتمام الطلب؟\n\nنحن هنا لخدمتك! 💙', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 2, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(7, 6, 'إشعار بالشحن', 'مرحباً {customer_name}، 👋\n\nتم شحن طلبك رقم {order_number}! 🚚\n\nسيصلك خلال 2-3 أيام عمل.\n\nنتمنى أن تستمتع بمنتجاتنا! 🎁', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 1, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(8, 6, 'تأكيد التسليم', 'مرحباً {customer_name}، 👋\n\nتم تسليم طلبك رقم {order_number} بنجاح! ✅\n\nنتمنى أن تكون راضياً عن منتجاتنا.\n\nنسعد بتقييمك وملاحظاتك! ⭐', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 2, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(9, 6, 'الطلب في الطريق', 'مرحباً {customer_name}، 👋\n\nطلبك رقم {order_number} في الطريق إليك! 🚚\n\nسيصل المندوب خلال ساعات قليلة.\n\nيرجى التأكد من توفرك لاستلام الطلب. 📞', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 3, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(10, 7, 'الاطمئنان على رضا العميل', 'مرحباً {customer_name}، 👋\n\nنود الاطمئنان على رضاك عن طلبك رقم {order_number}\n\nهل كل شيء على ما يرام؟ 😊\n\nنسعد بتلقي ملاحظاتك! 💬', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 1, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(11, 7, 'طلب تقييم', 'مرحباً {customer_name}، 👋\n\nنأمل أن تكون استمتعت بمنتجاتنا! 🎁\n\nهل يمكنك تقييم تجربتك معنا؟\n\nرأيك يهمنا كثيراً! ⭐⭐⭐⭐⭐', 'manual', '[\"customer_name\"]', NULL, 2, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(12, 7, 'حل مشكلة', 'مرحباً {customer_name}، 👋\n\nنعتذر عن أي إزعاج بخصوص طلبك رقم {order_number}\n\nنحن نعمل على حل المشكلة فوراً.\n\nشكراً لتفهمك! 🙏', 'manual', '[\"customer_name\",\"order_number\"]', NULL, 3, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(13, 8, 'عرض خاص', 'مرحباً {customer_name}، 👋\n\nعرض خاص لك! 🎉\n\nخصم {discount_percentage}% على جميع المنتجات\n\nالعرض ساري حتى {offer_end_date}\n\nلا تفوت الفرصة! 🛍️', 'manual', '[\"customer_name\",\"discount_percentage\",\"offer_end_date\"]', NULL, 1, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(14, 8, 'منتجات جديدة', 'مرحباً {customer_name}، 👋\n\nوصلت منتجات جديدة! 🆕\n\n{new_products}\n\nتسوق الآن واحصل على خصم 10% 🎁\n\nنسعد بزيارتك! 💚', 'manual', '[\"customer_name\",\"new_products\"]', NULL, 2, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(15, 8, 'استعادة العميل', 'مرحباً {customer_name}، 👋\n\nافتقدناك! 💙\n\nعرض خاص لك: خصم 15% على طلبك القادم\n\nاستخدم الكود: WELCOME15\n\nنسعد بعودتك! 🎉', 'manual', '[\"customer_name\"]', NULL, 3, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19');

-- --------------------------------------------------------

--
-- بنية الجدول `whatsapp_template_categories`
--

CREATE TABLE `whatsapp_template_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `whatsapp_template_categories`
--

INSERT INTO `whatsapp_template_categories` (`id`, `name`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'hhh', 0, 1, 74, '2026-04-20 21:32:12', '2026-04-20 21:32:12'),
(2, 'تاكيد الشحن', 0, 1, 22, '2026-05-07 19:01:02', '2026-05-07 19:01:02'),
(3, 'رسائل تلقائية', 0, 1, NULL, '2026-05-29 20:47:30', '2026-05-29 20:47:30'),
(4, 'تأكيد الطلبات', 1, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(5, 'متابعة الطلبات', 2, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(6, 'الشحن والتوصيل', 3, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(7, 'خدمة العملاء', 4, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19'),
(8, 'العروض والتسويق', 5, 1, NULL, '2026-06-03 12:46:19', '2026-06-03 12:46:19');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `activity_logs_created_by_foreign` (`created_by`),
  ADD KEY `idx_activity_logs_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_activity_logs_action` (`action`),
  ADD KEY `idx_activity_logs_created_by` (`created_by`);

--
-- Indexes for table `bosta_webhook_events`
--
ALTER TABLE `bosta_webhook_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bosta_webhook_events_shipment_id_foreign` (`shipment_id`);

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
-- Indexes for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `campaigns_product_id_index` (`product_id`),
  ADD KEY `campaigns_store_id_index` (`store_id`),
  ADD KEY `campaigns_platform_index` (`platform`);

--
-- Indexes for table `cash_accounts`
--
ALTER TABLE `cash_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cash_accounts_created_by_foreign` (`created_by`);

--
-- Indexes for table `cash_account_transactions`
--
ALTER TABLE `cash_account_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cash_account_transactions_cash_account_id_foreign` (`cash_account_id`),
  ADD KEY `cash_account_transactions_created_by_foreign` (`created_by`),
  ADD KEY `cash_account_transactions_reference_type_reference_id_index` (`reference_type`,`reference_id`);

--
-- Indexes for table `collections`
--
ALTER TABLE `collections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `collections_ref_unique` (`reference_type`,`reference_id`),
  ADD KEY `collections_financial_status_index` (`financial_status`),
  ADD KEY `idx_collections_source_reference` (`source`,`external_reference`),
  ADD KEY `collections_order_id_index` (`order_id`),
  ADD KEY `collections_shipment_id_foreign` (`shipment_id`);

--
-- Indexes for table `colors`
--
ALTER TABLE `colors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customers_created_by_foreign` (`created_by`),
  ADD KEY `customers_phone_index` (`phone_number`),
  ADD KEY `idx_customers_store_id` (`store_id`),
  ADD KEY `idx_customers_phone` (`phone_number`),
  ADD KEY `idx_customers_governorate` (`governorate`);

--
-- Indexes for table `customer_followups`
--
ALTER TABLE `customer_followups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_followups_followup_type_id_foreign` (`followup_type_id`),
  ADD KEY `customer_followups_created_by_foreign` (`created_by`),
  ADD KEY `customer_followups_store_id_status_scheduled_date_index` (`store_id`,`status`,`scheduled_date`),
  ADD KEY `customer_followups_customer_id_status_index` (`customer_id`,`status`),
  ADD KEY `customer_followups_order_id_index` (`order_id`),
  ADD KEY `customer_followups_scheduled_date_index` (`scheduled_date`);

--
-- Indexes for table `customer_refunds`
--
ALTER TABLE `customer_refunds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_refunds_order_id_foreign` (`order_id`),
  ADD KEY `customer_refunds_order_return_id_foreign` (`order_return_id`),
  ADD KEY `customer_refunds_paid_by_foreign` (`paid_by`),
  ADD KEY `customer_refunds_status_index` (`status`),
  ADD KEY `customer_refunds_exchange_id_foreign` (`exchange_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `departments_created_by_foreign` (`created_by`);

--
-- Indexes for table `department_approvers`
--
ALTER TABLE `department_approvers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_approvers_user_id_department_id_unique` (`user_id`,`department_id`),
  ADD KEY `department_approvers_department_id_foreign` (`department_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employees_created_by_foreign` (`created_by`),
  ADD KEY `employees_department_id_foreign` (`department_id`);

--
-- Indexes for table `employee_advances`
--
ALTER TABLE `employee_advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_advances_employee_id_foreign` (`employee_id`),
  ADD KEY `employee_advances_deducted_in_period_id_foreign` (`deducted_in_period_id`),
  ADD KEY `employee_advances_approved_by_foreign` (`approved_by`),
  ADD KEY `employee_advances_created_by_foreign` (`created_by`),
  ADD KEY `employee_advances_submitted_by_foreign` (`submitted_by`),
  ADD KEY `advances_emp_status_idx` (`employee_id`,`status`);

--
-- Indexes for table `exchanges`
--
ALTER TABLE `exchanges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_exchanges_order_id_index` (`order_id`),
  ADD KEY `order_exchanges_status_index` (`status`),
  ADD KEY `exchanges_new_variant_id_foreign` (`new_variant_id`),
  ADD KEY `exchanges_accountant_approved_by_foreign` (`accountant_approved_by`),
  ADD KEY `exchanges_refund_approved_by_foreign` (`refund_approved_by`),
  ADD KEY `exchanges_cash_account_id_foreign` (`cash_account_id`),
  ADD KEY `exchanges_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `exchanges_delegate_id_foreign` (`delegate_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expenses_category_index` (`category`),
  ADD KEY `expenses_store_id_index` (`store_id`),
  ADD KEY `expenses_expense_date_index` (`expense_date`),
  ADD KEY `expenses_category_id_index` (`category_id`),
  ADD KEY `expenses_recorded_by_foreign` (`recorded_by`),
  ADD KEY `idx_expenses_store_id` (`store_id`),
  ADD KEY `idx_expenses_category` (`category`),
  ADD KEY `idx_expenses_date` (`expense_date`),
  ADD KEY `expenses_beneficiary_user_id_foreign` (`beneficiary_user_id`),
  ADD KEY `expenses_cash_account_id_foreign` (`cash_account_id`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `expense_category_items`
--
ALTER TABLE `expense_category_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `expense_category_items_unique_name_per_category` (`expense_category_id`,`name`),
  ADD KEY `expense_category_items_expense_category_id_is_active_index` (`expense_category_id`,`is_active`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `followup_logs`
--
ALTER TABLE `followup_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `followup_logs_created_by_foreign` (`created_by`),
  ADD KEY `followup_logs_customer_followup_id_index` (`customer_followup_id`);

--
-- Indexes for table `followup_types`
--
ALTER TABLE `followup_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `followup_types_created_by_foreign` (`created_by`),
  ADD KEY `followup_types_store_id_is_active_index` (`store_id`,`is_active`);

--
-- Indexes for table `follow_up_messages`
--
ALTER TABLE `follow_up_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `follow_up_messages_follow_up_id_index` (`follow_up_id`);

--
-- Indexes for table `import_logs`
--
ALTER TABLE `import_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `import_logs_created_by_foreign` (`created_by`);

--
-- Indexes for table `internal_notifications`
--
ALTER TABLE `internal_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `internal_notifications_user_id_is_read_index` (`user_id`,`is_read`),
  ADD KEY `internal_notifications_type_index` (`type`),
  ADD KEY `internal_notifications_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  ADD KEY `notif_user_read_idx` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `inventory_records`
--
ALTER TABLE `inventory_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_records_recorded_by_foreign` (`recorded_by`),
  ADD KEY `idx_inventory_product_id` (`product_id`),
  ADD KEY `idx_inventory_variant_id` (`product_variant_id`),
  ADD KEY `idx_inventory_type` (`type`),
  ADD KEY `idx_inventory_reference` (`reference_type`,`reference_id`);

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
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  ADD KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  ADD KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `notification_schedules`
--
ALTER TABLE `notification_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notification_schedules_type_index` (`type`),
  ADD KEY `notification_schedules_scheduled_at_index` (`scheduled_at`),
  ADD KEY `notification_schedules_status_index` (`status`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_order_number_unique` (`order_number`),
  ADD UNIQUE KEY `orders_store_id_order_number_unique` (`store_id`,`order_number`),
  ADD KEY `orders_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `orders_shipment_id_foreign` (`shipment_id`),
  ADD KEY `orders_store_id_index` (`store_id`),
  ADD KEY `orders_current_owner_id_index` (`current_owner_id`),
  ADD KEY `orders_current_status_index` (`current_status`),
  ADD KEY `orders_customer_id_foreign` (`customer_id`),
  ADD KEY `idx_orders_store_id` (`store_id`),
  ADD KEY `idx_orders_order_number` (`order_number`),
  ADD KEY `idx_orders_status` (`current_status`),
  ADD KEY `idx_orders_customer_phone` (`customer_phone`),
  ADD KEY `idx_orders_current_owner` (`current_owner_id`),
  ADD KEY `orders_current_status_idx` (`current_status`),
  ADD KEY `orders_current_owner_id_idx` (`current_owner_id`),
  ADD KEY `orders_store_id_idx` (`store_id`),
  ADD KEY `orders_created_at_idx` (`created_at`),
  ADD KEY `orders_store_status_idx` (`store_id`,`current_status`),
  ADD KEY `orders_owner_status_idx` (`current_owner_id`,`current_status`),
  ADD KEY `orders_deadline_status_idx` (`preparation_deadline`,`current_status`),
  ADD KEY `orders_delegate_id_foreign` (`delegate_id`);

--
-- Indexes for table `order_audit_logs`
--
ALTER TABLE `order_audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_audit_logs_order_id_index` (`order_id`),
  ADD KEY `order_audit_logs_action_index` (`action`),
  ADD KEY `order_audit_logs_changed_by_index` (`changed_by`),
  ADD KEY `order_audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `order_distributions`
--
ALTER TABLE `order_distributions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_distributions_assigned_by_foreign` (`assigned_by`);

--
-- Indexes for table `order_distribution_items`
--
ALTER TABLE `order_distribution_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_distribution_items_distribution_id_foreign` (`distribution_id`),
  ADD KEY `order_distribution_items_order_id_foreign` (`order_id`),
  ADD KEY `order_distribution_items_user_id_foreign` (`user_id`);

--
-- Indexes for table `order_exchange_items`
--
ALTER TABLE `order_exchange_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_exchange_items_exchange_id_foreign` (`exchange_id`),
  ADD KEY `order_exchange_items_variant_id_foreign` (`variant_id`);

--
-- Indexes for table `order_follow_ups`
--
ALTER TABLE `order_follow_ups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_follow_ups_order_id_foreign` (`order_id`),
  ADD KEY `order_follow_ups_assigned_to_foreign` (`assigned_to`),
  ADD KEY `order_follow_ups_created_by_foreign` (`created_by`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_variant_id_index` (`variant_id`),
  ADD KEY `idx_order_items_order_id` (`order_id`),
  ADD KEY `idx_order_items_variant_id` (`variant_id`),
  ADD KEY `order_items_order_id_idx` (`order_id`),
  ADD KEY `order_items_variant_id_idx` (`variant_id`);

--
-- Indexes for table `order_message_logs`
--
ALTER TABLE `order_message_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_message_logs_template_id_foreign` (`template_id`),
  ADD KEY `order_message_logs_sent_by_foreign` (`sent_by`),
  ADD KEY `order_message_logs_order_id_created_at_index` (`order_id`,`created_at`);

--
-- Indexes for table `order_notes`
--
ALTER TABLE `order_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_notes_order_id_foreign` (`order_id`),
  ADD KEY `order_notes_created_by_foreign` (`created_by`);

--
-- Indexes for table `order_returns`
--
ALTER TABLE `order_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_returns_order_id_index` (`order_id`),
  ADD KEY `order_returns_status_index` (`status`),
  ADD KEY `order_returns_reason_category_index` (`reason_category`),
  ADD KEY `order_returns_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `order_returns_delegate_id_foreign` (`delegate_id`);

--
-- Indexes for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_status_logs_order_id_foreign` (`order_id`),
  ADD KEY `order_status_logs_changed_by_foreign` (`changed_by`),
  ADD KEY `status_log_order_idx` (`order_id`,`created_at`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payroll_entries`
--
ALTER TABLE `payroll_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payroll_entries_payroll_period_id_employee_id_unique` (`payroll_period_id`,`employee_id`),
  ADD KEY `payroll_entries_employee_id_foreign` (`employee_id`),
  ADD KEY `payroll_period_emp_idx` (`payroll_period_id`,`employee_id`);

--
-- Indexes for table `payroll_periods`
--
ALTER TABLE `payroll_periods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payroll_periods_month_year_unique` (`month`,`year`),
  ADD KEY `payroll_periods_finalized_by_foreign` (`finalized_by`),
  ADD KEY `payroll_periods_created_by_foreign` (`created_by`),
  ADD KEY `payroll_periods_store_id_foreign` (`store_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_store_id` (`store_id`),
  ADD KEY `idx_products_sku` (`sku`),
  ADD KEY `idx_products_is_active` (`is_active`);

--
-- Indexes for table `product_price_histories`
--
ALTER TABLE `product_price_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_price_histories_product_id_index` (`product_id`),
  ADD KEY `product_price_histories_variant_id_index` (`variant_id`),
  ADD KEY `product_price_histories_changed_by_index` (`changed_by`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_variants_sku_unique` (`sku`),
  ADD UNIQUE KEY `product_variants_product_id_color_id_size_id_unique` (`product_id`,`color_id`,`size_id`),
  ADD UNIQUE KEY `product_variants_barcode_unique` (`barcode`),
  ADD UNIQUE KEY `product_variants_qr_code_unique` (`qr_code`),
  ADD KEY `product_variants_color_id_foreign` (`color_id`),
  ADD KEY `product_variants_size_id_foreign` (`size_id`),
  ADD KEY `product_variants_barcode_index` (`barcode`),
  ADD KEY `product_variants_qr_code_index` (`qr_code`),
  ADD KEY `idx_variants_product_id` (`product_id`),
  ADD KEY `idx_variants_sku` (`sku`),
  ADD KEY `idx_variants_barcode` (`barcode`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reservations_variant_id` (`variant_id`),
  ADD KEY `idx_reservations_order_id` (`order_id`),
  ADD KEY `reservations_status_index` (`status`);

--
-- Indexes for table `return_items`
--
ALTER TABLE `return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_return_items_return_id_foreign` (`order_return_id`),
  ADD KEY `order_return_items_variant_id_foreign` (`variant_id`);

--
-- Indexes for table `revenues`
--
ALTER TABLE `revenues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `revenues_order_id_index` (`order_id`),
  ADD KEY `revenues_type_index` (`type`),
  ADD KEY `revenues_collected_at_index` (`collected_at`),
  ADD KEY `revenues_store_id_foreign` (`store_id`),
  ADD KEY `revenues_recorded_by_foreign` (`recorded_by`),
  ADD KEY `revenues_cash_account_id_foreign` (`cash_account_id`),
  ADD KEY `revenues_category_id_foreign` (`category_id`);

--
-- Indexes for table `revenue_categories`
--
ALTER TABLE `revenue_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `revenue_categories_created_by_foreign` (`created_by`);

--
-- Indexes for table `revenue_category_items`
--
ALTER TABLE `revenue_category_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `revenue_category_items_revenue_category_id_foreign` (`revenue_category_id`),
  ADD KEY `revenue_category_items_created_by_foreign` (`created_by`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `role_has_permissions_role_id_foreign` (`role_id`);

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
  ADD UNIQUE KEY `settings_key_unique` (`key`);

--
-- Indexes for table `settlements`
--
ALTER TABLE `settlements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `settlements_shipping_company_id_index` (`shipping_company_id`),
  ADD KEY `settlements_status_index` (`status`),
  ADD KEY `settlements_period_start_period_end_index` (`period_start`,`period_end`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `shipments_waybill_number_unique` (`waybill_number`),
  ADD KEY `shipments_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `shipments_order_id_index` (`order_id`),
  ADD KEY `shipments_status_index` (`status`),
  ADD KEY `idx_shipments_waybill` (`waybill_number`),
  ADD KEY `idx_shipments_order_id` (`order_id`),
  ADD KEY `idx_shipments_status` (`status`),
  ADD KEY `shipments_order_id_idx` (`order_id`),
  ADD KEY `shipments_status_idx` (`status`),
  ADD KEY `shipments_created_at_idx` (`created_at`),
  ADD KEY `shipments_batch_id_foreign` (`batch_id`),
  ADD KEY `idx_shipments_provider_event` (`provider_name`,`provider_event_at`),
  ADD KEY `idx_shipments_company_external_awb` (`shipping_company_id`,`external_waybill`),
  ADD KEY `idx_shipments_order_type_status` (`order_id`,`type`,`status`),
  ADD KEY `idx_shipments_bosta_tracking` (`bosta_tracking_number`),
  ADD KEY `shipments_settlement_last_import_id_foreign` (`settlement_last_import_id`),
  ADD KEY `idx_shipments_financial_settlement_status` (`financial_settlement_status`),
  ADD KEY `idx_shipments_bosta_cashout` (`bosta_cashout_id`);

--
-- Indexes for table `shipment_batches`
--
ALTER TABLE `shipment_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `shipment_batches_batch_number_unique` (`batch_number`),
  ADD KEY `shipment_batches_shipping_company_id_foreign` (`shipping_company_id`),
  ADD KEY `shipment_batches_settled_by_foreign` (`settled_by`),
  ADD KEY `shipment_batches_created_by_foreign` (`created_by`);

--
-- Indexes for table `shipping_companies`
--
ALTER TABLE `shipping_companies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipping_imports`
--
ALTER TABLE `shipping_imports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shipping_imports_batch_id_foreign` (`batch_id`),
  ADD KEY `shipping_imports_created_by_foreign` (`created_by`),
  ADD KEY `shipping_imports_reverted_by_foreign` (`reverted_by`);

--
-- Indexes for table `shipping_import_logs`
--
ALTER TABLE `shipping_import_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shipping_import_logs_import_id_foreign` (`import_id`),
  ADD KEY `shipping_import_logs_shipment_id_foreign` (`shipment_id`),
  ADD KEY `shipping_import_logs_order_id_foreign` (`order_id`);

--
-- Indexes for table `sizes`
--
ALTER TABLE `sizes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stocks`
--
ALTER TABLE `stocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stocks_variant_warehouse_unique` (`variant_id`,`warehouse_id`),
  ADD UNIQUE KEY `stocks_variant_id_warehouse_id_unique` (`variant_id`,`warehouse_id`),
  ADD KEY `stocks_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `stocks_warehouse_id_idx` (`warehouse_id`),
  ADD KEY `stocks_variant_id_idx` (`variant_id`),
  ADD KEY `stocks_wh_variant_idx` (`warehouse_id`,`variant_id`);

--
-- Indexes for table `stock_balances`
--
ALTER TABLE `stock_balances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stock_balances_product_variant_id_unique` (`product_variant_id`),
  ADD KEY `stock_balances_product_variant_id_index` (`product_variant_id`);

--
-- Indexes for table `stock_items`
--
ALTER TABLE `stock_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stock_items_qr_code_unique` (`qr_code`),
  ADD KEY `stock_items_warehouse_id_foreign` (`warehouse_id`),
  ADD KEY `stock_items_created_by_foreign` (`created_by`),
  ADD KEY `stock_items_qr_code_index` (`qr_code`),
  ADD KEY `stock_items_variant_id_index` (`variant_id`),
  ADD KEY `stock_items_status_index` (`status`),
  ADD KEY `stock_items_is_printed_index` (`is_printed`);

--
-- Indexes for table `stock_item_movements`
--
ALTER TABLE `stock_item_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_item_movements_stock_item_id_foreign` (`stock_item_id`),
  ADD KEY `stock_item_movements_created_by_foreign` (`created_by`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_movements_stock_id_foreign` (`stock_id`),
  ADD KEY `stock_movements_stock_id_idx` (`stock_id`),
  ADD KEY `stock_movements_created_at_idx` (`created_at`),
  ADD KEY `stock_mov_ref_type_idx` (`reference_type`,`reference_id`,`movement_type`);

--
-- Indexes for table `stores`
--
ALTER TABLE `stores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stores_slug_unique` (`slug`),
  ADD KEY `stores_created_by_foreign` (`created_by`),
  ADD KEY `stores_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `idx_users_assigned_store` (`assigned_store_id`),
  ADD KEY `users_primary_role_id_foreign` (`primary_role_id`);

--
-- Indexes for table `warehouses`
--
ALTER TABLE `warehouses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `warehouses_store_id_foreign` (`store_id`);

--
-- Indexes for table `warehouse_tasks`
--
ALTER TABLE `warehouse_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `warehouse_tasks_order_id_foreign` (`order_id`),
  ADD KEY `warehouse_tasks_assigned_to_foreign` (`assigned_to`),
  ADD KEY `warehouse_tasks_completed_by_foreign` (`completed_by`),
  ADD KEY `warehouse_tasks_return_id_foreign` (`return_id`),
  ADD KEY `warehouse_tasks_exchange_id_foreign` (`exchange_id`);

--
-- Indexes for table `whatsapp_templates`
--
ALTER TABLE `whatsapp_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `whatsapp_templates_category_id_foreign` (`category_id`),
  ADD KEY `whatsapp_templates_created_by_foreign` (`created_by`);

--
-- Indexes for table `whatsapp_template_categories`
--
ALTER TABLE `whatsapp_template_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `whatsapp_template_categories_created_by_foreign` (`created_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bosta_webhook_events`
--
ALTER TABLE `bosta_webhook_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `campaigns`
--
ALTER TABLE `campaigns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cash_accounts`
--
ALTER TABLE `cash_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cash_account_transactions`
--
ALTER TABLE `cash_account_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `collections`
--
ALTER TABLE `collections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `colors`
--
ALTER TABLE `colors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_followups`
--
ALTER TABLE `customer_followups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_refunds`
--
ALTER TABLE `customer_refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `department_approvers`
--
ALTER TABLE `department_approvers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_advances`
--
ALTER TABLE `employee_advances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exchanges`
--
ALTER TABLE `exchanges`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `expense_category_items`
--
ALTER TABLE `expense_category_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `followup_logs`
--
ALTER TABLE `followup_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `followup_types`
--
ALTER TABLE `followup_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `follow_up_messages`
--
ALTER TABLE `follow_up_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `import_logs`
--
ALTER TABLE `import_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `internal_notifications`
--
ALTER TABLE `internal_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `inventory_records`
--
ALTER TABLE `inventory_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=151;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `notification_schedules`
--
ALTER TABLE `notification_schedules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_audit_logs`
--
ALTER TABLE `order_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_distributions`
--
ALTER TABLE `order_distributions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_distribution_items`
--
ALTER TABLE `order_distribution_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_exchange_items`
--
ALTER TABLE `order_exchange_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_follow_ups`
--
ALTER TABLE `order_follow_ups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_message_logs`
--
ALTER TABLE `order_message_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_notes`
--
ALTER TABLE `order_notes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_returns`
--
ALTER TABLE `order_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payroll_entries`
--
ALTER TABLE `payroll_entries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_periods`
--
ALTER TABLE `payroll_periods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1458;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `product_price_histories`
--
ALTER TABLE `product_price_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=110;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `return_items`
--
ALTER TABLE `return_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `revenues`
--
ALTER TABLE `revenues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `revenue_categories`
--
ALTER TABLE `revenue_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `revenue_category_items`
--
ALTER TABLE `revenue_category_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=392;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `settlements`
--
ALTER TABLE `settlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `shipment_batches`
--
ALTER TABLE `shipment_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipping_companies`
--
ALTER TABLE `shipping_companies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `shipping_imports`
--
ALTER TABLE `shipping_imports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipping_import_logs`
--
ALTER TABLE `shipping_import_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sizes`
--
ALTER TABLE `sizes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `stocks`
--
ALTER TABLE `stocks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `stock_balances`
--
ALTER TABLE `stock_balances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_items`
--
ALTER TABLE `stock_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_item_movements`
--
ALTER TABLE `stock_item_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stores`
--
ALTER TABLE `stores`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `warehouse_tasks`
--
ALTER TABLE `warehouse_tasks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `whatsapp_templates`
--
ALTER TABLE `whatsapp_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `whatsapp_template_categories`
--
ALTER TABLE `whatsapp_template_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `bosta_webhook_events`
--
ALTER TABLE `bosta_webhook_events`
  ADD CONSTRAINT `bosta_webhook_events_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `cash_accounts`
--
ALTER TABLE `cash_accounts`
  ADD CONSTRAINT `cash_accounts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `cash_account_transactions`
--
ALTER TABLE `cash_account_transactions`
  ADD CONSTRAINT `cash_account_transactions_cash_account_id_foreign` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cash_account_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `collections`
--
ALTER TABLE `collections`
  ADD CONSTRAINT `collections_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `collections_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `customer_followups`
--
ALTER TABLE `customer_followups`
  ADD CONSTRAINT `customer_followups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_followups_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_followups_followup_type_id_foreign` FOREIGN KEY (`followup_type_id`) REFERENCES `followup_types` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_followups_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_followups_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `customer_refunds`
--
ALTER TABLE `customer_refunds`
  ADD CONSTRAINT `customer_refunds_exchange_id_foreign` FOREIGN KEY (`exchange_id`) REFERENCES `exchanges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_refunds_order_return_id_foreign` FOREIGN KEY (`order_return_id`) REFERENCES `order_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_refunds_paid_by_foreign` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `department_approvers`
--
ALTER TABLE `department_approvers`
  ADD CONSTRAINT `department_approvers_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `department_approvers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `employee_advances`
--
ALTER TABLE `employee_advances`
  ADD CONSTRAINT `employee_advances_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employee_advances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employee_advances_deducted_in_period_id_foreign` FOREIGN KEY (`deducted_in_period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employee_advances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_advances_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `exchanges`
--
ALTER TABLE `exchanges`
  ADD CONSTRAINT `exchanges_accountant_approved_by_foreign` FOREIGN KEY (`accountant_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `exchanges_cash_account_id_foreign` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `exchanges_delegate_id_foreign` FOREIGN KEY (`delegate_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `exchanges_new_variant_id_foreign` FOREIGN KEY (`new_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `exchanges_refund_approved_by_foreign` FOREIGN KEY (`refund_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `exchanges_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_exchanges_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_beneficiary_user_id_foreign` FOREIGN KEY (`beneficiary_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `expenses_cash_account_id_foreign` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `expenses_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `expense_category_items`
--
ALTER TABLE `expense_category_items`
  ADD CONSTRAINT `expense_category_items_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `followup_logs`
--
ALTER TABLE `followup_logs`
  ADD CONSTRAINT `followup_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `followup_logs_customer_followup_id_foreign` FOREIGN KEY (`customer_followup_id`) REFERENCES `customer_followups` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `followup_types`
--
ALTER TABLE `followup_types`
  ADD CONSTRAINT `followup_types_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `followup_types_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `follow_up_messages`
--
ALTER TABLE `follow_up_messages`
  ADD CONSTRAINT `follow_up_messages_follow_up_id_foreign` FOREIGN KEY (`follow_up_id`) REFERENCES `order_follow_ups` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `import_logs`
--
ALTER TABLE `import_logs`
  ADD CONSTRAINT `import_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `internal_notifications`
--
ALTER TABLE `internal_notifications`
  ADD CONSTRAINT `internal_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `inventory_records`
--
ALTER TABLE `inventory_records`
  ADD CONSTRAINT `inventory_records_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_records_product_variant_id_foreign` FOREIGN KEY (`product_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_records_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_current_owner_id_foreign` FOREIGN KEY (`current_owner_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_delegate_id_foreign` FOREIGN KEY (`delegate_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`);

--
-- قيود الجداول `order_audit_logs`
--
ALTER TABLE `order_audit_logs`
  ADD CONSTRAINT `order_audit_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_audit_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `order_distributions`
--
ALTER TABLE `order_distributions`
  ADD CONSTRAINT `order_distributions_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`);

--
-- قيود الجداول `order_distribution_items`
--
ALTER TABLE `order_distribution_items`
  ADD CONSTRAINT `order_distribution_items_distribution_id_foreign` FOREIGN KEY (`distribution_id`) REFERENCES `order_distributions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_distribution_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_distribution_items_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- قيود الجداول `order_exchange_items`
--
ALTER TABLE `order_exchange_items`
  ADD CONSTRAINT `order_exchange_items_exchange_id_foreign` FOREIGN KEY (`exchange_id`) REFERENCES `exchanges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_exchange_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`);

--
-- قيود الجداول `order_follow_ups`
--
ALTER TABLE `order_follow_ups`
  ADD CONSTRAINT `order_follow_ups_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `order_follow_ups_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `order_follow_ups_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`);

--
-- قيود الجداول `order_message_logs`
--
ALTER TABLE `order_message_logs`
  ADD CONSTRAINT `order_message_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_message_logs_sent_by_foreign` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_message_logs_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `whatsapp_templates` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `order_notes`
--
ALTER TABLE `order_notes`
  ADD CONSTRAINT `order_notes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `order_notes_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `order_returns`
--
ALTER TABLE `order_returns`
  ADD CONSTRAINT `order_returns_delegate_id_foreign` FOREIGN KEY (`delegate_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `order_returns_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_returns_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD CONSTRAINT `order_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `order_status_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `payroll_entries`
--
ALTER TABLE `payroll_entries`
  ADD CONSTRAINT `payroll_entries_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payroll_entries_payroll_period_id_foreign` FOREIGN KEY (`payroll_period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `payroll_periods`
--
ALTER TABLE `payroll_periods`
  ADD CONSTRAINT `payroll_periods_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payroll_periods_finalized_by_foreign` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payroll_periods_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `product_price_histories`
--
ALTER TABLE `product_price_histories`
  ADD CONSTRAINT `product_price_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_price_histories_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_price_histories_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `product_variants_color_id_foreign` FOREIGN KEY (`color_id`) REFERENCES `colors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_variants_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_variants_size_id_foreign` FOREIGN KEY (`size_id`) REFERENCES `sizes` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `return_items`
--
ALTER TABLE `return_items`
  ADD CONSTRAINT `order_return_items_return_id_foreign` FOREIGN KEY (`order_return_id`) REFERENCES `order_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_return_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`);

--
-- قيود الجداول `revenues`
--
ALTER TABLE `revenues`
  ADD CONSTRAINT `revenues_cash_account_id_foreign` FOREIGN KEY (`cash_account_id`) REFERENCES `cash_accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `revenues_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `revenue_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `revenues_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `revenues_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `revenue_categories`
--
ALTER TABLE `revenue_categories`
  ADD CONSTRAINT `revenue_categories_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `revenue_category_items`
--
ALTER TABLE `revenue_category_items`
  ADD CONSTRAINT `revenue_category_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `revenue_category_items_revenue_category_id_foreign` FOREIGN KEY (`revenue_category_id`) REFERENCES `revenue_categories` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `settlements`
--
ALTER TABLE `settlements`
  ADD CONSTRAINT `settlements_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `shipments_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `shipment_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shipments_settlement_last_import_id_foreign` FOREIGN KEY (`settlement_last_import_id`) REFERENCES `shipping_imports` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipments_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `shipment_batches`
--
ALTER TABLE `shipment_batches`
  ADD CONSTRAINT `shipment_batches_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `shipment_batches_settled_by_foreign` FOREIGN KEY (`settled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipment_batches_shipping_company_id_foreign` FOREIGN KEY (`shipping_company_id`) REFERENCES `shipping_companies` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `shipping_imports`
--
ALTER TABLE `shipping_imports`
  ADD CONSTRAINT `shipping_imports_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `shipment_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipping_imports_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `shipping_imports_reverted_by_foreign` FOREIGN KEY (`reverted_by`) REFERENCES `users` (`id`);

--
-- قيود الجداول `shipping_import_logs`
--
ALTER TABLE `shipping_import_logs`
  ADD CONSTRAINT `shipping_import_logs_import_id_foreign` FOREIGN KEY (`import_id`) REFERENCES `shipping_imports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shipping_import_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `shipping_import_logs_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `stocks`
--
ALTER TABLE `stocks`
  ADD CONSTRAINT `stocks_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`),
  ADD CONSTRAINT `stocks_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`);

--
-- قيود الجداول `stock_balances`
--
ALTER TABLE `stock_balances`
  ADD CONSTRAINT `stock_balances_product_variant_id_foreign` FOREIGN KEY (`product_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `stock_items`
--
ALTER TABLE `stock_items`
  ADD CONSTRAINT `stock_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_items_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `stock_item_movements`
--
ALTER TABLE `stock_item_movements`
  ADD CONSTRAINT `stock_item_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_item_movements_stock_item_id_foreign` FOREIGN KEY (`stock_item_id`) REFERENCES `stock_items` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_stock_id_foreign` FOREIGN KEY (`stock_id`) REFERENCES `stocks` (`id`);

--
-- قيود الجداول `stores`
--
ALTER TABLE `stores`
  ADD CONSTRAINT `stores_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stores_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_assigned_store_id_foreign` FOREIGN KEY (`assigned_store_id`) REFERENCES `stores` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_primary_role_id_foreign` FOREIGN KEY (`primary_role_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `warehouses`
--
ALTER TABLE `warehouses`
  ADD CONSTRAINT `warehouses_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `warehouse_tasks`
--
ALTER TABLE `warehouse_tasks`
  ADD CONSTRAINT `warehouse_tasks_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `warehouse_tasks_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `warehouse_tasks_exchange_id_foreign` FOREIGN KEY (`exchange_id`) REFERENCES `exchanges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `warehouse_tasks_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `warehouse_tasks_return_id_foreign` FOREIGN KEY (`return_id`) REFERENCES `order_returns` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `whatsapp_templates`
--
ALTER TABLE `whatsapp_templates`
  ADD CONSTRAINT `whatsapp_templates_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `whatsapp_template_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `whatsapp_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `whatsapp_template_categories`
--
ALTER TABLE `whatsapp_template_categories`
  ADD CONSTRAINT `whatsapp_template_categories_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
