<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the schema that existed only in local databases (users.username/pin and
 * the hunian_* tables) so a fresh database matches. Safe to run on databases
 * that already have it: every step checks first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 100)->nullable();
            }
            if (! Schema::hasColumn('users', 'pin')) {
                $table->integer('pin')->nullable();
            }
        });

        foreach ($this->hunianTables() as $sql) {
            DB::statement($sql);
        }
    }

    public function down(): void
    {
        // Intentionally empty: these tables hold live data and predate this migration.
    }

    /** @return list<string> */
    private function hunianTables(): array
    {
        return [
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_facilities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hunian_facilities_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_rooms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_number` varchar(20) NOT NULL COMMENT 'Nomor / kode kamar, unik',
  `floor` tinyint(3) unsigned NOT NULL DEFAULT 1 COMMENT 'Lantai, dipakai untuk mengelompokkan kotak kamar',
  `room_type` varchar(60) DEFAULT NULL COMMENT 'Mis. Standar, AC, Kamar mandi dalam',
  `monthly_price` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Harga sewa per bulan (Rp)',
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hunian_rooms_room_number_unique` (`room_number`),
  KEY `hunian_rooms_floor_status_index` (`floor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_room_facility` (
  `room_id` bigint(20) unsigned NOT NULL,
  `facility_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`room_id`,`facility_id`),
  KEY `hunian_room_facility_facility_id_index` (`facility_id`),
  CONSTRAINT `hunian_room_facility_facility_fk` FOREIGN KEY (`facility_id`) REFERENCES `hunian_facilities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hunian_room_facility_room_fk` FOREIGN KEY (`room_id`) REFERENCES `hunian_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_tenants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `full_name` varchar(120) NOT NULL,
  `nik` char(16) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `ktp_address` varchar(500) NOT NULL COMMENT 'Alamat sesuai KTP',
  `ktp_photo_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hunian_tenants_nik_unique` (`nik`),
  UNIQUE KEY `hunian_tenants_user_id_unique` (`user_id`),
  KEY `hunian_tenants_active_name_index` (`is_active`,`full_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_occupancies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned NOT NULL,
  `tenant_id` bigint(20) unsigned DEFAULT NULL COMMENT 'Penghuni (hunian_tenants); occupant_name/phone adalah salinan',
  `status` enum('reserved','active','ended') NOT NULL DEFAULT 'active',
  `occupant_name` varchar(120) NOT NULL,
  `occupant_phone` varchar(30) DEFAULT NULL,
  `check_in_date` date DEFAULT NULL COMMENT 'Tanggal masuk (atau rencana masuk bila reserved)',
  `paid_until` date DEFAULT NULL COMMENT 'Sewa terbayar sampai tanggal ini',
  `rent_price` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Harga sewa per bulan yang disepakati',
  `notes` varchar(500) DEFAULT NULL,
  `ended_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hunian_occupancies_room_status_index` (`room_id`,`status`),
  CONSTRAINT `hunian_occupancies_room_fk` FOREIGN KEY (`room_id`) REFERENCES `hunian_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `occupancy_id` bigint(20) unsigned DEFAULT NULL,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `occupant_name` varchar(120) NOT NULL,
  `period_type` enum('daily','weekly','monthly','yearly','custom') NOT NULL DEFAULT 'monthly',
  `period_qty` smallint(5) unsigned DEFAULT NULL COMMENT 'Jumlah hari/minggu/bulan/tahun; NULL untuk custom',
  `period_start` date NOT NULL,
  `period_end` date NOT NULL COMMENT 'Terbayar sampai tanggal ini',
  `amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `discount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `proof_path` varchar(255) DEFAULT NULL,
  `proof_deleted_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending','matched') NOT NULL DEFAULT 'pending',
  `matched_at` timestamp NULL DEFAULT NULL,
  `matched_by_name` varchar(120) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hunian_payments_status_matched_index` (`status`,`matched_at`),
  KEY `hunian_payments_occupancy_index` (`occupancy_id`),
  KEY `hunian_payments_room_index` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_maintenances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned NOT NULL,
  `reason` varchar(255) NOT NULL,
  `started_at` date NOT NULL,
  `finished_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hunian_maintenances_room_finished_index` (`room_id`,`finished_at`),
  CONSTRAINT `hunian_maintenances_room_fk` FOREIGN KEY (`room_id`) REFERENCES `hunian_rooms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `description` varchar(500) NOT NULL,
  `occupant_name` varchar(120) DEFAULT NULL,
  `amount` bigint(20) unsigned DEFAULT NULL COMMENT 'Nominal pembayaran (Rp) bila ada',
  `actor_id` bigint(20) unsigned DEFAULT NULL,
  `actor_name` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hunian_logs_room_created_index` (`room_id`,`created_at`),
  KEY `hunian_logs_action_created_index` (`action`,`created_at`),
  KEY `hunian_logs_created_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `category` varchar(40) NOT NULL,
  `status` enum('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  `manager_unread` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Ada pesan baru dari penghuni',
  `tenant_unread` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Ada balasan baru dari pengelola',
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hunian_tickets_tenant_status_index` (`tenant_id`,`status`),
  KEY `hunian_tickets_status_last_index` (`status`,`last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `hunian_ticket_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `sender` enum('tenant','manager') NOT NULL,
  `sender_name` varchar(120) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hunian_ticket_messages_ticket_index` (`ticket_id`,`id`),
  CONSTRAINT `hunian_ticket_messages_ticket_fk` FOREIGN KEY (`ticket_id`) REFERENCES `hunian_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ];
    }
};
