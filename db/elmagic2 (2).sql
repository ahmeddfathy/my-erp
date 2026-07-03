-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 30 مايو 2026 الساعة 12:18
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
-- بنية الجدول `bosta_settlement_rows`
--

CREATE TABLE `bosta_settlement_rows` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `import_id` bigint(20) UNSIGNED NOT NULL,
  `shipment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `row_number` int(10) UNSIGNED NOT NULL,
  `tracking_number` varchar(255) DEFAULT NULL,
  `order_number` varchar(255) DEFAULT NULL,
  `settlement_reference` varchar(255) DEFAULT NULL,
  `row_fingerprint` varchar(64) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'matched',
  `customer_collection_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expected_collection_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `collection_difference_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expected_shipping_fee_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee_difference_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `return_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `exchange_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `company_due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expected_company_due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `adjustment_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_difference_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `raw_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_data`)),
  `issues` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`issues`)),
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
('magyk-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1780125726),
('magyk-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1780125726;', 1780125726);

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
(1, 'فودافون كاش', 'e_wallet', 'فودافون كاش', '01095797517', NULL, NULL, NULL, 7300.00, 1, 0, NULL, 22, '2026-05-12 16:35:38', '2026-05-27 15:29:16');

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
(1, 1, 'in', 10000.00, 10000.00, 'opening_balance', 1, 'رصيد افتتاحي', 22, '2026-05-12 16:35:38', '2026-05-12 16:35:38'),
(2, 1, 'out', 4000.00, 6000.00, 'expense', 1, NULL, 22, '2026-05-14 19:22:19', '2026-05-14 19:22:19'),
(3, 1, 'in', 100.00, 6100.00, 'revenue', 1, NULL, 22, '2026-05-20 14:23:28', '2026-05-20 14:23:28'),
(4, 1, 'in', 2000.00, 8100.00, 'revenue', 2, NULL, 22, '2026-05-22 09:38:50', '2026-05-22 09:38:50'),
(5, 1, 'in', 200.00, 8300.00, 'revenue', 3, NULL, 22, '2026-05-22 11:53:27', '2026-05-22 11:53:27'),
(6, 1, 'in', 1000.00, 9300.00, 'revenue', 4, NULL, 22, '2026-05-27 15:27:40', '2026-05-27 15:27:40'),
(7, 1, 'out', 2000.00, 7300.00, 'expense', 2, NULL, 22, '2026-05-27 15:29:16', '2026-05-27 15:29:16');

-- --------------------------------------------------------

--
-- بنية الجدول `cod_collections`
--

CREATE TABLE `cod_collections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `shipment_id` bigint(20) UNSIGNED NOT NULL,
  `expected_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `collected_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `collection_status` enum('pending','collected','failed') NOT NULL DEFAULT 'pending',
  `collected_at` timestamp NULL DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `failure_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `collections`
--

CREATE TABLE `collections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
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

INSERT INTO `collections` (`id`, `order_id`, `financial_status`, `source`, `external_reference`, `collected_amount`, `gross_cod_amount`, `net_collected_amount`, `shipping_cost`, `shipping_cost_diff`, `provider_total_fees`, `provider_payload`, `reconciled_at`, `notes`, `approved_by`, `approved_at`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 6, 'collected', NULL, NULL, 100.00, NULL, NULL, 0.00, 0.00, NULL, NULL, NULL, NULL, 22, '2026-05-20 14:23:28', 22, NULL, '2026-05-20 14:23:28', '2026-05-20 14:23:28');

-- --------------------------------------------------------

--
-- بنية الجدول `collection_payments`
--

CREATE TABLE `collection_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `settlement_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(2, 'mmm', '#000000', 22, NULL, '2026-05-27 15:17:01', '2026-05-27 15:17:01');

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

--
-- إرجاع أو استيراد بيانات الجدول `customers`
--

INSERT INTO `customers` (`id`, `store_id`, `name`, `phone_number`, `secondary_phone`, `email`, `address`, `city`, `governorate`, `follow_up_status`, `last_order_date`, `total_purchases`, `orders_count`, `region`, `total_orders`, `total_spent`, `total_returned`, `is_blacklisted`, `blacklist_reason`, `last_order_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 46, 'ببببببببببب', '01122881051', NULL, NULL, 'الواسطي', NULL, 'الواسطي', NULL, NULL, 0.00, 0, NULL, 6, 1800.00, 0, 0, NULL, NULL, NULL, NULL, '2026-05-12 17:32:04', '2026-05-30 09:11:15'),
(2, 46, 'احمد علي', '01095797517', NULL, NULL, 'الواسطي', NULL, 'بني سويف', NULL, NULL, 0.00, 0, NULL, 1, 200.00, 0, 1, 'ثثثثث', NULL, NULL, NULL, '2026-05-15 16:12:52', '2026-05-28 09:44:03');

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

--
-- إرجاع أو استيراد بيانات الجدول `customer_followups`
--

INSERT INTO `customer_followups` (`id`, `store_id`, `customer_id`, `order_id`, `followup_type_id`, `scheduled_date`, `completed_date`, `status`, `notes`, `next_followup_date`, `created_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(5, 46, 2, 20, 1, '2026-05-20 17:02:38', '2026-05-20 17:02:38', 'completed', 'العميل لم يرد بعد - قيد الانتظار', NULL, 22, '2026-05-20 17:02:21', '2026-05-20 17:02:38', NULL),
(6, 46, 2, 21, 1, '2026-05-29 09:18:00', NULL, 'scheduled', 'ffffffff', '2026-05-30 09:18:00', 22, '2026-05-28 09:18:19', '2026-05-28 09:18:19', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `customer_refunds`
--

CREATE TABLE `customer_refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `order_return_id` bigint(20) UNSIGNED NOT NULL,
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

INSERT INTO `customer_refunds` (`id`, `order_id`, `order_return_id`, `amount`, `status`, `paid_by`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 23, 1, 200.00, 'paid', 22, '2026-05-30 08:05:53', '2026-05-30 08:05:44', '2026-05-30 08:05:53'),
(2, 20, 2, 200.00, 'pending', NULL, NULL, '2026-05-30 08:23:10', '2026-05-30 08:23:10');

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
  `actual_shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `loss_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_fee_bearer` varchar(30) NOT NULL DEFAULT 'customer',
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `price_difference` decimal(12,2) NOT NULL DEFAULT 0.00,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `exchanges`
--

INSERT INTO `exchanges` (`id`, `order_id`, `new_order_id`, `new_variant_id`, `quantity`, `reason`, `reason_category`, `notes`, `shipping_fee`, `actual_shipping_cost`, `loss_amount`, `shipping_fee_bearer`, `status`, `price_difference`, `approved_by`, `approved_at`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 6, NULL, NULL, 1, 'مقاس', 'size', NULL, 0.00, 0.00, 0.00, 'customer', 'rejected', 0.00, 22, '2026-05-20 14:17:34', 22, 22, '2026-05-20 09:37:32', '2026-05-20 14:17:34'),
(2, 6, 20, NULL, 1, 'لون', 'color', NULL, 0.00, 0.00, 0.00, 'customer', 'completed', 0.00, 22, '2026-05-20 14:19:05', 22, 22, '2026-05-20 14:18:36', '2026-05-20 14:22:27'),
(3, 24, 25, NULL, 1, 'منتج خطأ', 'wrong_product', NULL, 0.00, 200.00, 0.00, 'customer', 'approved', 200.00, 22, '2026-05-30 09:09:46', 22, 22, '2026-05-30 09:07:15', '2026-05-30 09:09:46'),
(4, 26, 27, NULL, 1, 'جودة', 'quality', NULL, 0.00, 100.00, 0.00, 'customer', 'approved', 800.00, 22, '2026-05-30 09:46:22', 22, 22, '2026-05-30 09:43:46', '2026-05-30 09:46:22');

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
(1, 'ايجار', 9, 'ايجار', 4000.00, 'ييييي', NULL, NULL, NULL, NULL, NULL, 'business', NULL, 1, '2026-05-14', 22, NULL, '2026-05-14 19:22:19', '2026-05-14 19:22:19', NULL),
(2, 'ايجار', 9, 'ايجار', 2000.00, 'بببببببببب', NULL, NULL, NULL, NULL, NULL, 'business', NULL, 1, '2026-05-27', 22, NULL, '2026-05-27 15:29:16', '2026-05-27 15:29:16', NULL),
(3, 'خسارة مرتجع', NULL, 'استرجاع #1', 100.00, 'خسارة ناتجة عن استرجاع الطلب #ORD-SXQVAQMYTDA9', NULL, NULL, 46, 'order_return', 1, 'business', NULL, NULL, '2026-05-30', 22, NULL, '2026-05-30 08:05:44', '2026-05-30 08:05:44', NULL),
(4, 'خسارة مرتجع', NULL, 'استرجاع #2', 100.00, 'خسارة ناتجة عن استرجاع الطلب #-000001', NULL, NULL, 46, 'order_return', 2, 'business', NULL, NULL, '2026-05-30', 22, NULL, '2026-05-30 08:23:10', '2026-05-30 08:23:10', NULL);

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
(4, 'شحن وتوصيل', '#10b981', 'truck', 4, 1, NULL, '2026-04-14 15:40:07', '2026-04-14 15:40:07', NULL),
(5, 'مواد خام', '#8b5cf6', 'package', 5, 1, NULL, '2026-04-14 15:40:07', '2026-04-14 15:40:07', NULL),
(7, 'كهرباء ومياه', '#14b8a6', 'zap', 7, 1, NULL, '2026-04-14 15:40:07', '2026-04-14 15:40:07', NULL),
(9, 'ايجار', '#dc2626', 'circle', 0, 1, 22, '2026-05-12 16:01:20', '2026-05-12 16:01:20', NULL),
(10, 'يييييييي', '#0284c7', 'circle', 0, 1, 22, '2026-05-12 16:04:03', '2026-05-12 16:04:03', NULL),
(11, 'فففففففف', '#0284c7', 'circle', 0, 1, 22, '2026-05-12 16:10:49', '2026-05-12 16:10:49', NULL);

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

--
-- إرجاع أو استيراد بيانات الجدول `followup_logs`
--

INSERT INTO `followup_logs` (`id`, `customer_followup_id`, `action_type`, `contact_details`, `message_content`, `response`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 5, 'note', '{\"action\":\"scheduled\"}', 'Followup scheduled for 2026-05-22 00:00', NULL, 'successful', 22, '2026-05-20 17:02:21', '2026-05-20 17:02:21'),
(2, 6, 'note', '{\"action\":\"scheduled\"}', 'Followup scheduled for 2026-05-29 12:18', NULL, 'successful', 22, '2026-05-28 09:18:19', '2026-05-28 09:18:19');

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
(1, NULL, 'انتظار رد العميل', 'متابعة تلقائية عندما لا يرد العميل ويوضع الطلب في قيد الانتظار', 'مرحباً {customer_name}، نود تذكيرك بطلبك رقم {order_number}. يرجى الرد لتأكيد الطلب.', 1, NULL, '2026-05-20 17:00:02', '2026-05-20 17:00:02');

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
(23, 25, 'new_order', 'أوردر جديد', 'تم إضافة أوردر جديد #ORD-XA4K1N0VC1SR ومحتاج توزيع', '{\"order_id\":26}', 0, NULL, 'order', 26, '2026-05-30 09:11:15', '2026-05-30 09:11:15');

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
(70, 'default', '{\"uuid\":\"d967d421-2bfd-495c-8602-88ddf1165134\",\"displayName\":\"App\\\\Events\\\\ReturnStatusChangedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:35:\\\"App\\\\Events\\\\ReturnStatusChangedEvent\\\":6:{s:8:\\\"entityId\\\";i:4;s:4:\\\"kind\\\";s:8:\\\"exchange\\\";s:6:\\\"action\\\";s:8:\\\"approved\\\";s:7:\\\"orderId\\\";i:26;s:11:\\\"orderNumber\\\";s:16:\\\"ORD-XA4K1N0VC1SR\\\";s:9:\\\"newStatus\\\";s:8:\\\"approved\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1780134382,\"delay\":null}', 0, NULL, 1780134382, 1780134382);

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
(97, '2026_05_29_180000_make_waybill_number_nullable_in_shipments_table', 28);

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

INSERT INTO `orders` (`id`, `order_number`, `store_id`, `source`, `customer_id`, `current_status`, `current_owner_id`, `assigned_at`, `customer_name`, `customer_phone`, `customer_phones`, `customer_address`, `governorate`, `region`, `total_amount`, `discount_amount`, `deposit_amount`, `shipping_cost`, `remaining_amount`, `shipping_company_id`, `shipment_id`, `created_by`, `updated_by`, `created_at`, `updated_at`, `auto_return_at`, `preparation_deadline`, `preparation_alert_sent`) VALUES
(5, 'ORD-ZTZCOLVMA3YB', 46, 'manual', 1, 'ready_for_shipping', 15, NULL, 'ببببببببببب', '01122881051', NULL, 'الواسطي', 'الواسطي', NULL, 200.00, 0.00, 0.00, 0.00, 200.00, 1, NULL, 22, 22, '2026-05-12 17:32:04', '2026-05-30 09:31:28', NULL, '2026-05-13 20:59:59', 0),
(6, 'ORD-7VRJDNE4AWRO', 46, 'manual', 2, 'collected_accounting', 15, '2026-05-15 16:24:58', 'احمد علي', '01095797517', NULL, 'الواسطي', 'بني سويف', NULL, 200.00, 100.00, 0.00, 0.00, 100.00, NULL, NULL, 22, 22, '2026-05-15 16:12:52', '2026-05-20 14:23:28', NULL, '2026-05-16 20:59:59', 0),
(20, '-000001', 46, 'manual', NULL, 'return_completed', 15, NULL, 'احمد علي', '01095797517', NULL, 'الواسطي', 'بني سويف', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 22, 22, '2026-05-20 14:19:05', '2026-05-30 08:23:10', NULL, NULL, 0),
(21, 'ORD-I4ITXSQAGTV7', 46, 'manual', 1, 'shipped', NULL, NULL, 'احمد فتحي', '01122881051', NULL, 'واسطي 2', 'بورسعيد', NULL, 200.00, 0.00, 0.00, 0.00, 200.00, 1, 4, 14, 22, '2026-05-22 08:58:11', '2026-05-30 08:16:17', NULL, '2026-05-22 20:59:59', 0),
(22, 'ORD-WUBY31QHG1ET', 46, 'manual', 1, 'new', 15, NULL, 'ببببببببببب', '01122881051', '[{\"number\":\"01122881051\",\"type\":\"primary\",\"is_whatsapp\":true},{\"number\":\"01095797517\",\"type\":\"secondary\",\"is_whatsapp\":false}]', 'الواسطي', 'الجيزة', NULL, 200.00, 0.00, 0.00, 0.00, 200.00, NULL, NULL, 22, 22, '2026-05-28 10:04:40', '2026-05-30 07:34:53', NULL, '2026-05-28 20:59:59', 0),
(23, 'ORD-SXQVAQMYTDA9', 46, 'manual', 1, 'ready_for_shipping', NULL, NULL, 'ببببببببببب', '01122881051', '[{\"number\":\"01122881051\",\"type\":\"primary\",\"is_whatsapp\":true}]', 'الواسطي', 'الجيزة', NULL, 600.00, 50.00, 75.00, 0.00, 475.00, 1, NULL, 22, 22, '2026-05-28 12:21:50', '2026-05-30 09:31:22', NULL, '2026-05-29 20:59:59', 0),
(24, 'ORD-ZSFVLEARGPFN', 46, 'manual', 1, 'exchange_approved', NULL, NULL, 'بببببببببب', '01122881051', '[{\"number\":\"01122881051\",\"type\":\"primary\",\"is_whatsapp\":true}]', 'الواسطي', 'الجيزة', NULL, 400.00, 0.00, 0.00, 0.00, 400.00, NULL, NULL, 22, 22, '2026-05-30 08:55:15', '2026-05-30 09:09:46', NULL, '2026-05-30 20:59:59', 0),
(25, 'ALM-000001', 46, 'manual', NULL, 'confirmed', NULL, NULL, 'بببببببببب', '01122881051', NULL, 'الواسطي', 'الجيزة', NULL, 200.00, 0.00, 0.00, 100.00, 300.00, NULL, NULL, 22, 22, '2026-05-30 09:09:46', '2026-05-30 09:26:29', NULL, NULL, 0),
(26, 'ORD-XA4K1N0VC1SR', 46, 'manual', 1, 'exchange_approved', NULL, NULL, 'ببببببببببب', '01122881051', '[{\"number\":\"01122881051\",\"type\":\"primary\",\"is_whatsapp\":true}]', 'الواسطي', 'طنطا', NULL, 600.00, 50.00, 0.00, 100.00, 650.00, NULL, NULL, 22, 22, '2026-05-30 09:11:15', '2026-05-30 09:46:22', NULL, '2026-05-30 20:59:59', 0),
(27, 'ALM-000002', 46, 'manual', NULL, 'shipment_created', NULL, NULL, 'ببببببببببب', '01122881051', NULL, 'الواسطي', 'طنطا', NULL, 800.00, 0.00, 0.00, 0.00, 800.00, 1, 5, 22, 22, '2026-05-30 09:46:22', '2026-05-30 09:48:19', NULL, NULL, 0);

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

--
-- إرجاع أو استيراد بيانات الجدول `order_distributions`
--

INSERT INTO `order_distributions` (`id`, `assigned_by`, `total_orders`, `distribution_data`, `created_at`, `updated_at`) VALUES
(1, 22, 1, '[{\"user_id\":15,\"type\":\"fixed\",\"value\":2}]', '2026-05-15 16:24:58', '2026-05-15 16:24:58');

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

--
-- إرجاع أو استيراد بيانات الجدول `order_exchange_items`
--

INSERT INTO `order_exchange_items` (`id`, `exchange_id`, `direction`, `variant_id`, `qty`, `unit_price`, `returned_to_stock`, `condition`, `created_at`, `updated_at`) VALUES
(1, 1, 'returned', 48, 1, 200.00, 1, 'good', '2026-05-20 09:37:32', '2026-05-20 09:37:32'),
(2, 1, 'replacement', 48, 1, 200.00, 0, 'good', '2026-05-20 09:37:32', '2026-05-20 09:37:32'),
(3, 2, 'returned', 48, 1, 200.00, 1, 'good', '2026-05-20 14:18:36', '2026-05-20 14:18:36'),
(4, 2, 'replacement', 47, 1, 200.00, 0, 'good', '2026-05-20 14:18:36', '2026-05-20 14:18:36'),
(5, 3, 'returned', 48, 1, 200.00, 1, 'good', '2026-05-30 09:07:15', '2026-05-30 09:07:15'),
(6, 3, 'replacement', 48, 1, 200.00, 0, 'good', '2026-05-30 09:07:15', '2026-05-30 09:07:15'),
(7, 3, 'replacement', 47, 1, 200.00, 0, 'good', '2026-05-30 09:07:15', '2026-05-30 09:07:15'),
(8, 4, 'returned', 48, 1, 200.00, 1, 'good', '2026-05-30 09:43:46', '2026-05-30 09:43:46'),
(9, 4, 'replacement', 48, 5, 200.00, 0, 'good', '2026-05-30 09:43:46', '2026-05-30 09:43:46');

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

--
-- إرجاع أو استيراد بيانات الجدول `order_follow_ups`
--

INSERT INTO `order_follow_ups` (`id`, `order_id`, `follow_up_at`, `type`, `status`, `notes`, `assigned_to`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 6, '2026-05-20 21:55:00', 'pre_confirmation', 'pending', NULL, 15, 15, '2026-05-19 21:55:25', '2026-05-19 21:55:25'),
(2, 20, '2026-05-20 21:00:00', 'pre_confirmation', 'pending', NULL, 15, 22, '2026-05-20 17:00:33', '2026-05-20 17:00:33');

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
(1, 5, 47, 1, 200.00, '2026-05-12 17:32:04', '2026-05-12 17:32:04'),
(2, 6, 48, 1, 200.00, '2026-05-15 16:12:52', '2026-05-15 16:12:52'),
(16, 20, 47, 1, 200.00, '2026-05-20 14:19:05', '2026-05-20 14:19:05'),
(17, 21, 48, 1, 200.00, '2026-05-22 08:58:14', '2026-05-22 08:58:14'),
(18, 22, 48, 1, 200.00, '2026-05-28 10:04:40', '2026-05-28 10:04:40'),
(19, 23, 48, 2, 200.00, '2026-05-28 12:21:50', '2026-05-30 08:03:42'),
(20, 23, 47, 1, 200.00, '2026-05-30 08:03:48', '2026-05-30 08:03:48'),
(21, 24, 48, 1, 200.00, '2026-05-30 08:55:15', '2026-05-30 08:55:15'),
(22, 24, 47, 1, 200.00, '2026-05-30 08:55:15', '2026-05-30 08:55:15'),
(23, 25, 48, 1, 200.00, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(24, 25, 47, 1, 200.00, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(26, 26, 48, 3, 200.00, '2026-05-30 09:22:42', '2026-05-30 09:22:42'),
(27, 27, 48, 5, 200.00, '2026-05-30 09:46:22', '2026-05-30 09:46:22');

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

--
-- إرجاع أو استيراد بيانات الجدول `order_message_logs`
--

INSERT INTO `order_message_logs` (`id`, `order_id`, `template_id`, `template_name`, `message_body`, `phone`, `sent_by`, `created_at`, `updated_at`) VALUES
(2, 21, 1, 'تاكيد الطلب', 'احمد فتحي  اهلا بك 200', '201122881051', 22, '2026-05-28 09:57:34', '2026-05-28 09:57:34'),
(3, 20, 2, 'تأكيد الطلب التلقائي', 'السلام عليكم\nتم تأكيد طلبك بنجاح:-\nالاسم: احمد علي\nرقم الطلب: -000001\nالمحافظة: بني سويف\nالعنوان: الواسطي\nاسم المتجر: الماجيك استور\nالمنتجات: قميص (gggggggggg) × 1', '201095797517', 22, '2026-05-30 07:40:29', '2026-05-30 07:40:29');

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

--
-- إرجاع أو استيراد بيانات الجدول `order_notes`
--

INSERT INTO `order_notes` (`id`, `order_id`, `body`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 6, 'العميل مردش', 15, '2026-05-19 21:55:25', '2026-05-19 21:55:25');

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

INSERT INTO `order_returns` (`id`, `order_id`, `type`, `reason`, `reason_category`, `notes`, `shipping_fee`, `actual_shipping_cost`, `shipping_fee_bearer`, `total_amount`, `loss_amount`, `status`, `approved_by`, `approved_at`, `processed_at`, `created_by`, `updated_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 23, 'full', 'جودة', 'quality', NULL, 0.00, 100.00, 'customer', 200.00, 100.00, 'completed', 22, '2026-05-30 08:05:26', '2026-05-30 08:05:44', 22, 22, '2026-05-30 08:02:01', '2026-05-30 08:05:44', NULL),
(2, 20, 'full', 'مقاس', 'size', NULL, 0.00, 100.00, 'customer', 200.00, 100.00, 'completed', 22, '2026-05-30 08:11:24', '2026-05-30 08:23:10', 22, 22, '2026-05-30 08:11:02', '2026-05-30 08:23:10', NULL);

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
(1, 6, 'new', 'processing', NULL, 22, '2026-05-15 19:42:32', '2026-05-15 19:42:32'),
(2, 6, 'processing', 'confirmed', NULL, 22, '2026-05-15 19:49:44', '2026-05-15 19:49:44'),
(3, 6, 'confirmed', 'ready_for_shipping', NULL, 22, '2026-05-15 19:50:01', '2026-05-15 19:50:01'),
(4, 6, 'ready_for_shipping', 'confirmed', NULL, 22, '2026-05-15 19:58:15', '2026-05-15 19:58:15'),
(5, 6, 'confirmed', 'ready_for_shipping', NULL, 22, '2026-05-15 20:00:44', '2026-05-15 20:00:44'),
(6, 6, 'ready_for_shipping', 'new', NULL, 22, '2026-05-15 20:03:33', '2026-05-15 20:03:33'),
(7, 6, 'new', 'confirmed', NULL, 14, '2026-05-19 21:40:06', '2026-05-19 21:40:06'),
(8, 6, 'confirmed', 'on_hold', NULL, 15, '2026-05-19 21:50:08', '2026-05-19 21:50:08'),
(9, 6, 'on_hold', 'exchange', NULL, 14, '2026-05-20 08:49:38', '2026-05-20 08:49:38'),
(10, 6, 'exchange', 'new', NULL, 14, '2026-05-20 08:51:27', '2026-05-20 08:51:27'),
(11, 6, 'new', 'delivered', NULL, 22, '2026-05-20 09:25:52', '2026-05-20 09:25:52'),
(12, 6, 'delivered', 'exchanged', NULL, 22, '2026-05-20 09:37:32', '2026-05-20 09:37:32'),
(13, 6, 'exchanged', 'new', NULL, 22, '2026-05-20 09:38:16', '2026-05-20 09:38:16'),
(27, 6, 'new', 'delivered', NULL, 22, '2026-05-20 14:17:34', '2026-05-20 14:17:34'),
(28, 6, 'delivered', 'exchanged', NULL, 22, '2026-05-20 14:18:36', '2026-05-20 14:18:36'),
(29, 6, 'exchanged', 'exchange_approved', NULL, 22, '2026-05-20 14:19:05', '2026-05-20 14:19:05'),
(30, 6, 'exchange_approved', 'exchange_completed', NULL, 22, '2026-05-20 14:22:27', '2026-05-20 14:22:27'),
(31, 6, 'exchange_completed', 'collected_accounting', NULL, 22, '2026-05-20 14:23:28', '2026-05-20 14:23:28'),
(32, 5, 'new', 'ready_for_shipping', NULL, 22, '2026-05-20 15:47:45', '2026-05-20 15:47:45'),
(33, 20, 'confirmed', 'on_hold', NULL, 22, '2026-05-20 16:52:16', '2026-05-20 16:52:16'),
(34, 20, 'on_hold', 'preparing', NULL, 22, '2026-05-20 17:00:17', '2026-05-20 17:00:17'),
(35, 20, 'preparing', 'postponed_by_customer', NULL, 22, '2026-05-20 17:00:33', '2026-05-20 17:00:33'),
(36, 20, 'postponed_by_customer', 'on_hold', NULL, 22, '2026-05-20 17:00:48', '2026-05-20 17:00:48'),
(37, 5, 'shipment_created', 'ready_for_shipping', NULL, 22, '2026-05-29 20:32:16', '2026-05-29 20:32:16'),
(38, 5, 'ready_for_shipping', 'shipment_created', NULL, 22, '2026-05-29 21:02:09', '2026-05-29 21:02:09'),
(39, 21, 'new', 'confirmed', NULL, 22, '2026-05-29 21:51:55', '2026-05-29 21:51:55'),
(40, 21, 'confirmed', 'ready_for_shipping', NULL, 22, '2026-05-29 21:51:55', '2026-05-29 21:51:55'),
(41, 23, 'new', 'confirmed', NULL, 22, '2026-05-29 21:53:10', '2026-05-29 21:53:10'),
(42, 23, 'confirmed', 'ready_for_shipping', NULL, 22, '2026-05-29 21:53:10', '2026-05-29 21:53:10'),
(43, 23, 'ready_for_shipping', 'shipment_created', NULL, 22, '2026-05-29 21:54:43', '2026-05-29 21:54:43'),
(44, 21, 'ready_for_shipping', 'shipment_created', NULL, 22, '2026-05-29 21:54:44', '2026-05-29 21:54:44'),
(45, 23, 'shipment_created', 'returned', NULL, 22, '2026-05-30 08:02:01', '2026-05-30 08:02:01'),
(46, 23, 'returned', 'return_approved', NULL, 22, '2026-05-30 08:05:26', '2026-05-30 08:05:26'),
(47, 23, 'return_approved', 'return_completed', NULL, 22, '2026-05-30 08:05:44', '2026-05-30 08:05:44'),
(48, 20, 'on_hold', 'returned', NULL, 22, '2026-05-30 08:11:02', '2026-05-30 08:11:02'),
(49, 20, 'returned', 'return_approved', NULL, 22, '2026-05-30 08:11:13', '2026-05-30 08:11:13'),
(50, 20, 'return_approved', 'returned', NULL, 22, '2026-05-30 08:11:19', '2026-05-30 08:11:19'),
(51, 20, 'returned', 'return_approved', NULL, 22, '2026-05-30 08:11:24', '2026-05-30 08:11:24'),
(52, 21, 'shipment_created', 'shipped', NULL, 22, '2026-05-30 08:16:17', '2026-05-30 08:16:17'),
(53, 20, 'return_approved', 'return_completed', NULL, 22, '2026-05-30 08:23:10', '2026-05-30 08:23:10'),
(54, 5, 'shipment_created', 'preparing', NULL, 22, '2026-05-30 08:27:46', '2026-05-30 08:27:46'),
(55, 5, 'preparing', 'ready_for_shipping', NULL, 22, '2026-05-30 08:28:37', '2026-05-30 08:28:37'),
(56, 24, 'new', 'delivered', NULL, 22, '2026-05-30 09:06:48', '2026-05-30 09:06:48'),
(57, 24, 'delivered', 'exchanged', NULL, 22, '2026-05-30 09:07:15', '2026-05-30 09:07:15'),
(58, 24, 'exchanged', 'exchange_approved', NULL, 22, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(59, 23, 'return_completed', 'ready_for_shipping', NULL, 22, '2026-05-30 09:31:22', '2026-05-30 09:31:22'),
(60, 26, 'new', 'exchanged', NULL, 22, '2026-05-30 09:43:46', '2026-05-30 09:43:46'),
(61, 26, 'exchanged', 'exchange_approved', NULL, 22, '2026-05-30 09:46:22', '2026-05-30 09:46:22'),
(62, 27, 'confirmed', 'shipment_created', NULL, 22, '2026-05-30 09:48:19', '2026-05-30 09:48:19');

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
(47, 'App\\Models\\User', 22, 'auth_token', '04869af5e6040fa932e4c30af7f32f6553fc4a7fa940c256f0aa3968f451ab40', '[\"*\"]', '2026-05-30 10:08:43', '2026-05-30 15:21:08', '2026-05-30 07:21:08', '2026-05-30 10:08:43');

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
(48, NULL, 'حذاء جلد', NULL, 0.00, 0.00, NULL, 1, 22, NULL, '2026-05-14 17:38:50', '2026-05-14 17:38:50', 'shoe', NULL);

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
(48, 48, 1, 1, 'shoe-1', NULL, NULL, 200.00, 1, 22, NULL, '2026-05-14 17:38:51', '2026-05-14 17:38:51', 0.00);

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
(1, 1, 48, 1, 200.00, 200.00, 1, 'good', '2026-05-30 08:02:01', '2026-05-30 08:02:01'),
(2, 2, 47, 1, 200.00, 200.00, 1, 'good', '2026-05-30 08:11:02', '2026-05-30 08:11:02');

-- --------------------------------------------------------

--
-- بنية الجدول `revenues`
--

CREATE TABLE `revenues` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `store_id` bigint(20) UNSIGNED DEFAULT NULL,
  `source` varchar(255) NOT NULL DEFAULT 'order',
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cash_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` text DEFAULT NULL,
  `revenue_date` date DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `collected_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- إرجاع أو استيراد بيانات الجدول `revenues`
--

INSERT INTO `revenues` (`id`, `store_id`, `source`, `order_id`, `cash_account_id`, `type`, `amount`, `description`, `revenue_date`, `recorded_by`, `payment_method`, `notes`, `collected_at`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, NULL, 'order', 6, 1, 'collection', 100.00, NULL, NULL, NULL, NULL, NULL, '2026-05-20 14:23:28', 22, NULL, '2026-05-20 14:23:28', '2026-05-20 14:23:28'),
(2, NULL, 'order', NULL, 1, 'order_payment', 2000.00, NULL, NULL, NULL, NULL, 'عربون', '2026-05-22 09:38:50', 22, NULL, '2026-05-22 09:38:50', '2026-05-22 09:38:50'),
(3, NULL, 'order', NULL, 1, 'فلوس', 200.00, NULL, NULL, NULL, NULL, 'ةةةةةة', '2026-05-22 11:53:27', 22, NULL, '2026-05-22 11:53:27', '2026-05-22 11:53:27'),
(4, NULL, 'order', NULL, 1, 'محمدين', 1000.00, NULL, NULL, NULL, NULL, 'بببب', '2026-05-27 15:27:40', 22, NULL, '2026-05-27 15:27:40', '2026-05-27 15:27:40');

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
(1, 'WB2605200002', 'order', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, 'WB2605200002', NULL, NULL, NULL, NULL, NULL, NULL, 5, 1, 1, 'manual', 'failed', 'الواسطي', 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, '2026-05-20 16:39:36', NULL, 'Bulk cancelled by operator', 22, 22, '2026-05-20 16:39:36', '2026-05-29 21:01:37'),
(4, 'WB2605300003', 'order', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 21, 1, NULL, 'manual', 'in_transit', 'بورسعيد', 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, '2026-05-29 21:54:44', NULL, 'تم التسليم لشركة الشحن بواسطة المخزن', 22, 22, '2026-05-29 21:54:44', '2026-05-30 08:16:17'),
(5, NULL, 'order', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 27, 1, NULL, 'manual', 'created', 'طنطا', 'pending', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, NULL, '2026-05-30 09:48:19', NULL, NULL, 22, NULL, '2026-05-30 09:48:19', '2026-05-30 09:48:19');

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

--
-- إرجاع أو استيراد بيانات الجدول `shipment_batches`
--

INSERT INTO `shipment_batches` (`id`, `batch_number`, `name`, `shipping_company_id`, `status`, `shipment_count`, `total_cod`, `settled_amount`, `settlement_status`, `settlement_notes`, `settled_by`, `settled_at`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'BATCH-260520-001', 'شحنه 25 مايو', 1, 'draft', 1, 200.00, NULL, NULL, NULL, NULL, NULL, NULL, 22, '2026-05-20 16:39:36', '2026-05-20 16:39:36');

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
(1, 'ارامكس', '01122881051', NULL, NULL, 1, 22, '2026-05-20 16:39:09', '2026-05-20 16:39:09');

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
(2, 'ddddd', 0, 0, 22, NULL, '2026-05-27 15:17:12', '2026-05-27 15:17:12');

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
(6, 48, 6, 45, 45, 6, 20.00, 5, 22, 22, '2026-05-16 21:01:10', '2026-05-30 09:46:22'),
(7, 47, 6, 29, 29, 2, 200.00, 5, 22, 22, '2026-05-20 13:59:25', '2026-05-30 09:09:46');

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

--
-- إرجاع أو استيراد بيانات الجدول `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `stock_id`, `movement_type`, `qty_change`, `reference_type`, `reference_id`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 6, 'intake', 50, NULL, NULL, NULL, 22, '2026-05-16 21:01:10', '2026-05-16 21:01:10'),
(2, 7, 'intake', 30, NULL, NULL, NULL, 22, '2026-05-20 13:59:25', '2026-05-20 13:59:25'),
(3, 7, 'reservation', -1, 'exchange', 2, NULL, 22, '2026-05-20 14:18:36', '2026-05-20 14:18:36'),
(4, 7, 'release', 1, 'exchange', 2, NULL, 22, '2026-05-20 14:19:05', '2026-05-20 14:19:05'),
(5, 7, 'reservation', -1, 'order', 20, NULL, 22, '2026-05-20 14:19:05', '2026-05-20 14:19:05'),
(6, 6, 'exchange_restore', 1, 'order', 6, NULL, 22, '2026-05-20 14:22:27', '2026-05-20 14:22:27'),
(7, 6, 'return_restore', 1, 'order', 23, NULL, 22, '2026-05-30 08:05:44', '2026-05-30 08:05:44'),
(8, 7, 'return_restore', 1, 'order', 20, NULL, 22, '2026-05-30 08:23:10', '2026-05-30 08:23:10'),
(9, 6, 'intake', 1, NULL, NULL, 'مرتجع شحن (العميل لم يستجب)', 22, '2026-05-30 08:35:54', '2026-05-30 08:35:54'),
(10, 6, 'adjustment', -2, NULL, NULL, NULL, 22, '2026-05-30 08:41:20', '2026-05-30 08:41:20'),
(11, 6, 'reservation', -1, 'exchange', 3, NULL, 22, '2026-05-30 09:07:15', '2026-05-30 09:07:15'),
(12, 7, 'reservation', -1, 'exchange', 3, NULL, 22, '2026-05-30 09:07:15', '2026-05-30 09:07:15'),
(13, 6, 'release', 1, 'exchange', 3, NULL, 22, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(14, 7, 'release', 1, 'exchange', 3, NULL, 22, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(15, 6, 'reservation', -1, 'order', 25, NULL, 22, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(16, 7, 'reservation', -1, 'order', 25, NULL, 22, '2026-05-30 09:09:46', '2026-05-30 09:09:46'),
(17, 6, 'reservation', -5, 'exchange', 4, NULL, 22, '2026-05-30 09:43:46', '2026-05-30 09:43:46'),
(18, 6, 'release', 5, 'exchange', 4, NULL, 22, '2026-05-30 09:46:22', '2026-05-30 09:46:22'),
(19, 6, 'reservation', -5, 'order', 27, NULL, 22, '2026-05-30 09:46:22', '2026-05-30 09:46:22');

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
(47, 'متجر2', 'mtgr2', NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, 1, 22, NULL, '2026-05-28 09:38:12', '2026-05-28 09:38:12');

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
(14, 'Sara - Moderationn', 'moderation@magic.com', NULL, '$2y$12$OFT3qHnIPWS31YvUKg2vLOeoZlj4ZUkFz6NrNpRBv8ALWVRWNK06.', 1, NULL, NULL, NULL, 22, NULL, '2026-04-22 17:05:10', '2026-05-27 15:15:14'),
(15, 'Mohamed - Confirmation', 'confirm1@magic.com', NULL, '$2y$12$JwgBBQYKIotY0bryZid8Xu8GJVUtjRCstWVteOYwyVZ2ZxrLBprOy', 1, NULL, 384, NULL, NULL, NULL, '2026-04-22 17:05:10', '2026-04-22 17:05:10'),
(16, 'Nour - Confirmation', 'confirm2@magic.com', NULL, '$2y$12$d.yVfMFIVsZFGIOZdox/Yem1bHFP1Kfsl31kJODthC1DimO4a0OZG', 1, NULL, 384, NULL, NULL, NULL, '2026-04-22 17:05:10', '2026-04-22 17:05:10'),
(17, 'Khaled - Warehouse Manager', 'warehouse.manager@magic.com', NULL, '$2y$12$lgDBZkoY1dSCsslwVCIgFuloh5fMXXgrh4pV4t1bfb8pr7m7g6qcC', 1, NULL, 387, NULL, NULL, NULL, '2026-04-22 17:05:11', '2026-04-22 17:05:11'),
(20, 'Fady - Shipping Officer', 'shipping.officer@magic.com', NULL, '$2y$12$pDtvas4Q0RaZuXNghsMZMeAT9L6fRN2LxbzgKiB53/bBhzeMFfo7W', 1, NULL, NULL, NULL, NULL, NULL, '2026-04-22 17:05:11', '2026-04-22 17:05:11'),
(21, 'Hassan - Accountant', 'accountant@magic.com', NULL, '$2y$12$GxVwpaZowNXq8o1J6ySjBeu5v6pYrNcINYqjiuIfT1WC4bszsDMWq', 1, NULL, 389, NULL, NULL, NULL, '2026-04-22 17:05:12', '2026-04-22 17:05:12'),
(22, 'Super Admin', 'admin@magic.com', NULL, '$2y$12$Z6yYpqaG35eYdabauMM8geAGWmTt.gJIRLFR.1y2t6qsCtKZNaEt2', 1, NULL, 381, NULL, NULL, NULL, '2026-04-22 17:07:14', '2026-04-22 17:07:14'),
(25, 'Super Admin', 'admin@mutfasla.com', NULL, '$2y$12$pJQt6uFb11WojwCD6AkqM.dLVXvRpb7hWg4C2o.GtQCKFRx8k7qKi', 1, NULL, 381, NULL, NULL, NULL, '2026-05-20 08:55:55', '2026-05-20 08:55:55');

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
(6, 'مستودع الرئيسي', NULL, 'المستودع', 1, 22, NULL, '2026-05-13 22:55:25', '2026-05-13 22:55:25');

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

--
-- إرجاع أو استيراد بيانات الجدول `warehouse_tasks`
--

INSERT INTO `warehouse_tasks` (`id`, `order_id`, `return_id`, `exchange_id`, `status`, `assigned_to`, `completed_by`, `notes`, `completed_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 5, NULL, NULL, 'completed', 22, 22, NULL, '2026-05-30 08:28:37', 22, '2026-05-20 16:39:36', '2026-05-30 08:28:37'),
(2, 21, NULL, NULL, 'completed', NULL, 22, 'تم الإنشاء والإكمال تلقائياً عبر النظام الذكي لتخطي المستودعات', '2026-05-29 21:51:55', 22, '2026-05-29 21:51:55', '2026-05-29 21:51:55'),
(3, 23, NULL, NULL, 'completed', NULL, 22, 'تم الإنشاء والإكمال تلقائياً عبر النظام الذكي لتخطي المستودعات', '2026-05-29 21:53:10', 22, '2026-05-29 21:53:10', '2026-05-29 21:53:10'),
(4, 23, 1, NULL, 'completed', NULL, 22, 'تم تأكيد الاستلام من صفحة المرتجعات', '2026-05-30 08:05:44', 22, '2026-05-30 08:05:26', '2026-05-30 08:05:44');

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
(2, 3, 'تأكيد الطلب التلقائي', 'السلام عليكم\nتم تأكيد طلبك بنجاح:-\n{{order_details}}', 'auto', '[\"order_details\"]', '[\"customer_name\",\"order_number\",\"governorate\",\"customer_address\",\"store_name\",\"products_summary\",\"deposit_amount\",\"discount_amount\",\"shipping_cost\",\"total_amount\",\"remaining_amount\"]', 0, 1, NULL, '2026-05-29 20:47:30', '2026-05-29 20:47:31');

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
(3, 'رسائل تلقائية', 0, 1, NULL, '2026-05-29 20:47:30', '2026-05-29 20:47:30');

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
-- Indexes for table `bosta_settlement_rows`
--
ALTER TABLE `bosta_settlement_rows`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_bosta_settlement_row_fingerprint` (`row_fingerprint`),
  ADD KEY `bosta_settlement_rows_import_id_foreign` (`import_id`),
  ADD KEY `bosta_settlement_rows_order_id_foreign` (`order_id`),
  ADD KEY `idx_bosta_settlement_shipment_status` (`shipment_id`,`status`),
  ADD KEY `idx_bosta_settlement_status` (`status`);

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
-- Indexes for table `cod_collections`
--
ALTER TABLE `cod_collections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cod_collections_shipment_id_index` (`shipment_id`),
  ADD KEY `cod_collections_collection_status_index` (`collection_status`);

--
-- Indexes for table `collections`
--
ALTER TABLE `collections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `collections_order_id_unique` (`order_id`),
  ADD KEY `collections_financial_status_index` (`financial_status`),
  ADD KEY `idx_collections_source_reference` (`source`,`external_reference`);

--
-- Indexes for table `collection_payments`
--
ALTER TABLE `collection_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `collection_payments_recorded_by_foreign` (`recorded_by`),
  ADD KEY `collection_payments_settlement_id_index` (`settlement_id`);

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
  ADD KEY `customer_refunds_status_index` (`status`);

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
  ADD KEY `exchanges_new_variant_id_foreign` (`new_variant_id`);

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
  ADD KEY `orders_deadline_status_idx` (`preparation_deadline`,`current_status`);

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
  ADD KEY `order_returns_reason_category_index` (`reason_category`);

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
  ADD KEY `revenues_cash_account_id_foreign` (`cash_account_id`);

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
-- AUTO_INCREMENT for table `bosta_settlement_rows`
--
ALTER TABLE `bosta_settlement_rows`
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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cash_account_transactions`
--
ALTER TABLE `cash_account_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `cod_collections`
--
ALTER TABLE `cod_collections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `collections`
--
ALTER TABLE `collections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `collection_payments`
--
ALTER TABLE `collection_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `colors`
--
ALTER TABLE `colors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `customer_followups`
--
ALTER TABLE `customer_followups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `customer_refunds`
--
ALTER TABLE `customer_refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `followup_types`
--
ALTER TABLE `followup_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `inventory_records`
--
ALTER TABLE `inventory_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=98;

--
-- AUTO_INCREMENT for table `notification_schedules`
--
ALTER TABLE `notification_schedules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `order_audit_logs`
--
ALTER TABLE `order_audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_distributions`
--
ALTER TABLE `order_distributions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_distribution_items`
--
ALTER TABLE `order_distribution_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_exchange_items`
--
ALTER TABLE `order_exchange_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `order_follow_ups`
--
ALTER TABLE `order_follow_ups`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `order_message_logs`
--
ALTER TABLE `order_message_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_notes`
--
ALTER TABLE `order_notes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_returns`
--
ALTER TABLE `order_returns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `product_price_histories`
--
ALTER TABLE `product_price_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `return_items`
--
ALTER TABLE `return_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `revenues`
--
ALTER TABLE `revenues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `shipment_batches`
--
ALTER TABLE `shipment_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `shipping_companies`
--
ALTER TABLE `shipping_companies`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `stocks`
--
ALTER TABLE `stocks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `stores`
--
ALTER TABLE `stores`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `warehouses`
--
ALTER TABLE `warehouses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `warehouse_tasks`
--
ALTER TABLE `warehouse_tasks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `whatsapp_templates`
--
ALTER TABLE `whatsapp_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `whatsapp_template_categories`
--
ALTER TABLE `whatsapp_template_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- قيود الجداول `bosta_settlement_rows`
--
ALTER TABLE `bosta_settlement_rows`
  ADD CONSTRAINT `bosta_settlement_rows_import_id_foreign` FOREIGN KEY (`import_id`) REFERENCES `shipping_imports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bosta_settlement_rows_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bosta_settlement_rows_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE SET NULL;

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
-- قيود الجداول `cod_collections`
--
ALTER TABLE `cod_collections`
  ADD CONSTRAINT `cod_collections_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `collections`
--
ALTER TABLE `collections`
  ADD CONSTRAINT `collections_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `collection_payments`
--
ALTER TABLE `collection_payments`
  ADD CONSTRAINT `collection_payments_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `collection_payments_settlement_id_foreign` FOREIGN KEY (`settlement_id`) REFERENCES `settlements` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `exchanges_new_variant_id_foreign` FOREIGN KEY (`new_variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL,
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
  ADD CONSTRAINT `order_returns_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `revenues_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `revenues_store_id_foreign` FOREIGN KEY (`store_id`) REFERENCES `stores` (`id`) ON DELETE CASCADE;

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
