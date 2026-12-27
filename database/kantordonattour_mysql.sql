-- KANTORDONATTOUR MariaDB / MySQL Schema & Seed Data
-- Import file ini ke database `donattou_kantor` melalui phpMyAdmin

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL PRIMARY KEY,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(255) NOT NULL PRIMARY KEY,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` TEXT NULL DEFAULT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  INDEX `sessions_user_id_index` (`user_id`),
  INDEX `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` VARCHAR(255) NOT NULL PRIMARY KEY,
  `value` MEDIUMTEXT NOT NULL,
  `expiration` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` VARCHAR(255) NOT NULL PRIMARY KEY,
  `owner` VARCHAR(255) NOT NULL,
  `expiration` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `queue` VARCHAR(255) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL,
  `reserved_at` INT UNSIGNED NULL DEFAULT NULL,
  `available_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  INDEX `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` VARCHAR(255) NOT NULL PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `total_jobs` INT NOT NULL,
  `pending_jobs` INT NOT NULL,
  `failed_jobs` INT NOT NULL,
  `failed_job_ids` LONGTEXT NOT NULL,
  `options` MEDIUMTEXT NULL DEFAULT NULL,
  `cancelled_at` INT NULL DEFAULT NULL,
  `created_at` INT NOT NULL,
  `finished_at` INT NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `uuid` VARCHAR(255) NOT NULL UNIQUE,
  `connection` TEXT NOT NULL,
  `queue` TEXT NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `external_id` VARCHAR(255) NULL DEFAULT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `dob` DATE NOT NULL,
  `role` VARCHAR(32) NOT NULL DEFAULT 'admin',
  `division_name` VARCHAR(255) NULL DEFAULT NULL,
  `photo_url` VARCHAR(255) NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `admins_name_index` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_outlets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(32) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `city` VARCHAR(255) NOT NULL,
  `address` TEXT NULL DEFAULT NULL,
  `daily_target` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `monthly_target` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_daily_sales` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `pos_outlet_id` BIGINT UNSIGNED NOT NULL,
  `sale_date` DATE NOT NULL,
  `gross_revenue` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `net_revenue` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `transaction_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `average_basket` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `cash_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `non_cash_total` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT NULL DEFAULT NULL,
  `source` VARCHAR(32) NOT NULL DEFAULT 'manual',
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY `pos_daily_sales_outlet_date_unique` (`pos_outlet_id`, `sale_date`),
  INDEX `pos_daily_sales_sale_date_index` (`sale_date`),
  CONSTRAINT `pos_daily_sales_outlet_fk` FOREIGN KEY (`pos_outlet_id`) REFERENCES `pos_outlets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pos_top_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `pos_outlet_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `period_month` VARCHAR(7) NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `category` VARCHAR(255) NULL DEFAULT NULL,
  `qty_sold` INT UNSIGNED NOT NULL DEFAULT 0,
  `revenue` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `pos_top_products_period_month_index` (`period_month`),
  CONSTRAINT `pos_top_products_outlet_fk` FOREIGN KEY (`pos_outlet_id`) REFERENCES `pos_outlets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_company_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `company_name` VARCHAR(255) NOT NULL,
  `tagline` VARCHAR(255) NULL DEFAULT NULL,
  `about` TEXT NULL DEFAULT NULL,
  `vision` TEXT NULL DEFAULT NULL,
  `mission` TEXT NULL DEFAULT NULL,
  `email` VARCHAR(255) NULL DEFAULT NULL,
  `phone` VARCHAR(255) NULL DEFAULT NULL,
  `whatsapp` VARCHAR(255) NULL DEFAULT NULL,
  `address` TEXT NULL DEFAULT NULL,
  `instagram` VARCHAR(255) NULL DEFAULT NULL,
  `tiktok` VARCHAR(255) NULL DEFAULT NULL,
  `website_url` VARCHAR(255) NULL DEFAULT NULL,
  `is_maintenance` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `category` VARCHAR(80) NOT NULL,
  `description` TEXT NULL DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `image_path` VARCHAR(255) NULL DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `cms_products_category_index` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_outlets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `city` VARCHAR(100) NOT NULL,
  `address` TEXT NOT NULL,
  `phone` VARCHAR(50) NULL DEFAULT NULL,
  `operating_hours` VARCHAR(120) NULL DEFAULT NULL,
  `maps_url` VARCHAR(255) NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_promos` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `code` VARCHAR(50) NULL DEFAULT NULL,
  `description` TEXT NULL DEFAULT NULL,
  `discount_label` VARCHAR(60) NULL DEFAULT NULL,
  `start_date` DATE NULL DEFAULT NULL,
  `end_date` DATE NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_announcements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `type` VARCHAR(32) NOT NULL DEFAULT 'info',
  `published_at` TIMESTAMP NULL DEFAULT NULL,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `office_folders` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `parent_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `name` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `division` VARCHAR(64) NOT NULL,
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  INDEX `office_folders_slug_index` (`slug`),
  INDEX `office_folders_division_index` (`division`),
  CONSTRAINT `office_folders_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `office_folders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `office_folders_admin_fk` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `office_files` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `folder_id` BIGINT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `storage_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(120) NULL DEFAULT NULL,
  `extension` VARCHAR(20) NULL DEFAULT NULL,
  `size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT `office_files_folder_fk` FOREIGN KEY (`folder_id`) REFERENCES `office_folders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `office_files_admin_fk` FOREIGN KEY (`uploaded_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `office_file_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `file_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `admin_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `admin_name` VARCHAR(255) NOT NULL,
  `action` VARCHAR(32) NOT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `office_file_logs_action_index` (`action`),
  CONSTRAINT `office_file_logs_file_fk` FOREIGN KEY (`file_id`) REFERENCES `office_files` (`id`) ON DELETE SET NULL,
  CONSTRAINT `office_file_logs_admin_fk` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Record migrations
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('0001_01_01_000000_create_users_table', 1),
('0001_01_01_000001_create_cache_table', 1),
('0001_01_01_000002_create_jobs_table', 1),
('2026_12_27_000001_create_admins_table', 1),
('2026_12_27_000002_create_pos_tables', 1),
('2026_12_27_000003_create_cms_tables', 1),
('2026_12_27_000004_create_office_files_tables', 1);

-- Default Admin
INSERT INTO `admins` (`name`, `dob`, `role`, `division_name`, `is_active`, `created_at`, `updated_at`) VALUES
('ence', '1995-01-01', 'admin', 'IT', 1, NOW(), NOW());

-- Default POS Outlets
INSERT INTO `pos_outlets` (`code`, `name`, `city`, `address`, `daily_target`, `monthly_target`, `is_active`, `created_at`, `updated_at`) VALUES
('DNT-BDG-01', 'Donattour Flagship Bandung', 'Bandung', 'Jl. Riau No. 45, Bandung', 12000000.00, 360000000.00, 1, NOW(), NOW()),
('DNT-JKT-01', 'Donattour Kemang Jakarta', 'Jakarta Selatan', 'Jl. Kemang Raya No. 18, Jakarta Selatan', 15000000.00, 450000000.00, 1, NOW(), NOW()),
('DNT-SBY-01', 'Donattour Gubeng Surabaya', 'Surabaya', 'Jl. Sumatera No. 72, Surabaya', 10000000.00, 300000000.00, 1, NOW(), NOW());

-- Default CMS Data
INSERT INTO `cms_company_profiles` (`company_name`, `tagline`, `about`, `vision`, `mission`, `email`, `phone`, `whatsapp`, `address`, `instagram`, `tiktok`, `website_url`, `is_maintenance`, `created_at`, `updated_at`) VALUES
('Donattour Indonesia', 'Artisan Donuts & Specialty Coffee Since 2020', 'Donattour adalah jaringan gerai donat artisan dan kopi spesialti yang menghadirkan cita rasa premium dengan bahan-bahan lokal pilihan.', 'Menjadi brand donat artisan nomor satu di Indonesia yang dicintai setiap keluarga.', 'Menghadirkan produk segar setiap hari dengan pelayanan hangat dan standar kualitas tertinggi.', 'halo@donattour.com', '022-4201234', '6281234567890', 'Jl. Riau No. 45, Kota Bandung, Jawa Barat', '@donattour.id', '@donattour.official', 'https://donattour.com', 0, NOW(), NOW());

INSERT INTO `cms_products` (`name`, `slug`, `category`, `description`, `price`, `is_featured`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
('Donat Kampung Klasik (Box 6)', 'donat-kampung-klasik-box-6', 'Signature Box', '6 pcs donat kentang lembut tabur gula halus klasik.', 55000.00, 1, 1, 1, NOW(), NOW()),
('Bomboloni Cokelat Belgia', 'bomboloni-cokelat-belgia', 'Bomboloni', 'Isian krim cokelat Belgia lumer di setiap gigitan.', 18000.00, 1, 1, 2, NOW(), NOW()),
('Donat Matcha Almond', 'donat-matcha-almond', 'Premium', 'Glaze matcha Uji Jepang dengan taburan almond panggang.', 15000.00, 1, 1, 3, NOW(), NOW()),
('Kopi Susu Gula Aren', 'kopi-susu-gula-aren', 'Beverage', 'Espresso arabika house blend berpadu susu segar dan gula aren.', 22000.00, 0, 1, 4, NOW(), NOW());

INSERT INTO `cms_outlets` (`name`, `slug`, `city`, `address`, `phone`, `operating_hours`, `is_active`, `created_at`, `updated_at`) VALUES
('Donattour Flagship Bandung', 'bandung-riau', 'Bandung', 'Jl. Riau No. 45, Bandung', '022-4201234', '07:00 - 22:00 WIB', 1, NOW(), NOW()),
('Donattour Kemang Jakarta', 'jakarta-kemang', 'Jakarta Selatan', 'Jl. Kemang Raya No. 18, Jakarta Selatan', '021-7198822', '08:00 - 22:00 WIB', 1, NOW(), NOW()),
('Donattour Gubeng Surabaya', 'surabaya-gubeng', 'Surabaya', 'Jl. Sumatera No. 72, Surabaya', '031-5034411', '08:00 - 21:30 WIB', 1, NOW(), NOW());

INSERT INTO `cms_promos` (`title`, `code`, `description`, `discount_label`, `is_active`, `created_at`, `updated_at`) VALUES
('Promo Weekend Box Hemat 20%', 'DONATWEEKEND', 'Nikmati diskon 20% setiap pembelian Paket Box 12 pcs di akhir pekan.', '20% OFF', 1, NOW(), NOW());

INSERT INTO `cms_announcements` (`title`, `content`, `type`, `published_at`, `is_active`, `created_at`, `updated_at`) VALUES
('Pembukaan Cabang Baru Donattour Surabaya', 'Kini Donattour hadir lebih dekat di Jl. Sumatera No. 72 Surabaya dengan promo spesial Grand Opening!', 'info', NOW(), 1, NOW(), NOW());

-- Default Office Folders
INSERT INTO `office_folders` (`name`, `slug`, `division`, `description`, `created_by`, `created_at`, `updated_at`) VALUES
('SOP Perusahaan', 'sop-perusahaan', 'SOP', 'Standar Operasional Prosedur seluruh divisi & outlet', 1, NOW(), NOW()),
('Laporan Keuangan', 'laporan-keuangan', 'Keuangan', 'Rekap omzet, neraca, pajak, dan audit bulanan', 1, NOW(), NOW()),
('Dokumen HRD & SDM', 'dokumen-hrd-sdm', 'HRD', 'Kontrak kerja, kebijakan cuti, dan evaluasi karyawan', 1, NOW(), NOW()),
('Legal & Perizinan', 'legal-perizinan', 'Legal', 'Akta perusahaan, NIB, BPOM, dan sertifikat halal', 1, NOW(), NOW()),
('Aset Desain & Brand', 'aset-desain-brand', 'Aset Desain', 'Logo resmi, template sosmed, dan materi promosi', 1, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
