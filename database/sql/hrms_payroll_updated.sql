-- Target: MariaDB 10.4.32; generated from the cleaned Laravel migration definitions.
-- Not yet imported or engine-validated; test only in an empty hrms_payroll_updated database.
-- Character set and collation match Laravel's configured MySQL/MariaDB connection.

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_public_id_unique` (`public_id`),
  KEY `users_company_id_index` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign`
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign`
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `company_scope` varchar(50) GENERATED ALWAYS AS (coalesce(`company_id`,'__unassigned_company__')) STORED,
  `name` varchar(255) NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_public_id_unique` (`public_id`),
  KEY `departments_company_id_index` (`company_id`),
  KEY `departments_parent_id_foreign` (`parent_id`),
  UNIQUE KEY `departments_company_scope_name_unique` (`company_scope`,`name`),
  CONSTRAINT `departments_parent_id_foreign` FOREIGN KEY (`parent_id`)
    REFERENCES `departments` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `positions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `positions_public_id_unique` (`public_id`),
  KEY `positions_company_id_index` (`company_id`),
  KEY `positions_department_id_foreign` (`department_id`),
  UNIQUE KEY `positions_department_id_name_unique` (`department_id`,`name`),
  UNIQUE KEY `positions_department_id_id_unique` (`department_id`,`id`),
  CONSTRAINT `positions_department_id_foreign` FOREIGN KEY (`department_id`)
    REFERENCES `departments` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `company_scope` varchar(50) GENERATED ALWAYS AS (coalesce(`company_id`,'__unassigned_company__')) STORED,
  `employee_no` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `birthdate` date NOT NULL,
  `contact` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `employment_type` varchar(255) NOT NULL,
  `hire_date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `termination_date` date DEFAULT NULL,
  `created_by` bigint unsigned NOT NULL,
  `activated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `supervisor_id` bigint unsigned DEFAULT NULL,
  `tin` text DEFAULT NULL,
  `sss` text DEFAULT NULL,
  `philhealth` text DEFAULT NULL,
  `pagibig` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_public_id_unique` (`public_id`),
  KEY `employees_company_id_index` (`company_id`),
  UNIQUE KEY `employees_user_id_unique` (`user_id`),
  KEY `employees_department_id_foreign` (`department_id`),
  KEY `employees_department_id_position_id_index` (`department_id`,`position_id`),
  KEY `employees_created_by_foreign` (`created_by`),
  KEY `employees_activated_by_foreign` (`activated_by`),
  KEY `employees_supervisor_id_foreign` (`supervisor_id`),
  UNIQUE KEY `employees_company_scope_employee_no_unique` (`company_scope`,`employee_no`),
  KEY `employees_company_id_status_index` (`company_id`,`status`),
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employees_department_id_position_id_foreign`
    FOREIGN KEY (`department_id`,`position_id`) REFERENCES `positions` (`department_id`,`id`) ON DELETE RESTRICT,
  CONSTRAINT `employees_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employees_activated_by_foreign` FOREIGN KEY (`activated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employees_supervisor_id_foreign` FOREIGN KEY (`supervisor_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_log_heads` (
  `id` tinyint unsigned NOT NULL,
  `last_hash` char(64) NOT NULL,
  `last_log_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- This sentinel row is inserted by the audit-log migration itself.
INSERT INTO `audit_log_heads` (`id`,`last_hash`,`last_log_id`)
VALUES (1, REPEAT('0',64), NULL);

CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `occurred_at` datetime NOT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `actor_role` varchar(255) DEFAULT NULL,
  `user_agent` varchar(512) DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `subject_type` varchar(120) NOT NULL,
  `subject_id` char(26) NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_hash` char(64) DEFAULT NULL,
  `previous_hash` char(64) NOT NULL,
  `row_hash` char(64) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `audit_logs_row_hash_unique` (`row_hash`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_actor_id_occurred_at_index` (`actor_id`,`occurred_at`),
  KEY `audit_logs_company_id_index` (`company_id`),
  KEY `audit_logs_actor_id_foreign` (`actor_id`),
  CONSTRAINT `audit_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `type` varchar(80) NOT NULL,
  `private_path` varchar(1024) NOT NULL,
  `mime` varchar(150) NOT NULL,
  `size` bigint unsigned NOT NULL,
  `uploaded_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_documents_public_id_unique` (`public_id`),
  KEY `employee_documents_company_id_index` (`company_id`),
  KEY `employee_documents_employee_id_foreign` (`employee_id`),
  KEY `employee_documents_uploaded_by_foreign` (`uploaded_by`),
  KEY `employee_documents_employee_id_type_index` (`employee_id`,`type`),
  CONSTRAINT `employee_documents_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employee_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `salary_structures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `basic_rate` bigint unsigned NOT NULL,
  `pay_basis` varchar(20) NOT NULL,
  `allowances` json DEFAULT NULL,
  `effective_from` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `salary_structures_public_id_unique` (`public_id`),
  KEY `salary_structures_company_id_index` (`company_id`),
  KEY `salary_structures_employee_id_foreign` (`employee_id`),
  KEY `salary_structures_created_by_foreign` (`created_by`),
  KEY `salary_structures_approved_by_foreign` (`approved_by`),
  UNIQUE KEY `salary_structures_employee_id_effective_from_unique` (`employee_id`,`effective_from`),
  KEY `salary_structures_employee_id_status_effective_from_index` (`employee_id`,`status`,`effective_from`),
  CONSTRAINT `salary_structures_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `salary_structures_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `salary_structures_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bank_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `bank_name` varchar(150) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `account_no` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `usable_from` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bank_accounts_public_id_unique` (`public_id`),
  KEY `bank_accounts_company_id_index` (`company_id`),
  KEY `bank_accounts_employee_id_foreign` (`employee_id`),
  KEY `bank_accounts_created_by_foreign` (`created_by`),
  KEY `bank_accounts_approved_by_foreign` (`approved_by`),
  KEY `bank_accounts_employee_id_status_index` (`employee_id`,`status`),
  CONSTRAINT `bank_accounts_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `bank_accounts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `bank_accounts_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `crosses_midnight` tinyint(1) NOT NULL DEFAULT 0,
  `grace_minutes` smallint unsigned NOT NULL DEFAULT 0,
  `break_minutes` smallint unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shifts_public_id_unique` (`public_id`),
  KEY `shifts_company_id_index` (`company_id`),
  UNIQUE KEY `shifts_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `employee_shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_shifts_public_id_unique` (`public_id`),
  KEY `employee_shifts_company_id_index` (`company_id`),
  KEY `employee_shifts_employee_id_foreign` (`employee_id`),
  KEY `employee_shifts_shift_id_foreign` (`shift_id`),
  UNIQUE KEY `employee_shifts_employee_id_shift_id_effective_from_unique` (`employee_id`,`shift_id`,`effective_from`),
  KEY `employee_shifts_employee_id_effective_from_effective_to_index` (`employee_id`,`effective_from`,`effective_to`),
  CONSTRAINT `employee_shifts_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `employee_shifts_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `qr_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `issued_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `revoked_by` bigint unsigned DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qr_tokens_public_id_unique` (`public_id`),
  KEY `qr_tokens_company_id_index` (`company_id`),
  KEY `qr_tokens_employee_id_foreign` (`employee_id`),
  UNIQUE KEY `qr_tokens_token_hash_unique` (`token_hash`),
  KEY `qr_tokens_revoked_by_foreign` (`revoked_by`),
  KEY `qr_tokens_employee_id_status_index` (`employee_id`,`status`),
  CONSTRAINT `qr_tokens_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `qr_tokens_revoked_by_foreign` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `scanner_stations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `secret` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'inactive',
  `last_seen_at` datetime DEFAULT NULL,
  `allowed_ip` varchar(45) DEFAULT NULL,
  `requires_photo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scanner_stations_public_id_unique` (`public_id`),
  KEY `scanner_stations_company_id_index` (`company_id`),
  UNIQUE KEY `scanner_stations_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `scan_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `station_id` bigint unsigned NOT NULL,
  `token_hash` char(64) DEFAULT NULL,
  `result` varchar(24) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `nonce` varchar(128) NOT NULL,
  `kiosk_time` datetime DEFAULT NULL,
  `server_time` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scan_attempts_public_id_unique` (`public_id`),
  KEY `scan_attempts_company_id_index` (`company_id`),
  KEY `scan_attempts_station_id_foreign` (`station_id`),
  UNIQUE KEY `scan_attempts_station_id_nonce_unique` (`station_id`,`nonce`),
  KEY `scan_attempts_station_id_server_time_index` (`station_id`,`server_time`),
  KEY `scan_attempts_result_server_time_index` (`result`,`server_time`),
  CONSTRAINT `scan_attempts_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `scanner_stations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `time_in_log_id` bigint unsigned DEFAULT NULL,
  `time_out_log_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'OPEN',
  `work_date` date NOT NULL,
  `open_employee_id` bigint unsigned GENERATED ALWAYS AS (case when `status` = 'OPEN' then `employee_id` else NULL end) STORED,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_sessions_public_id_unique` (`public_id`),
  KEY `attendance_sessions_company_id_index` (`company_id`),
  KEY `attendance_sessions_employee_id_foreign` (`employee_id`),
  KEY `attendance_sessions_shift_id_foreign` (`shift_id`),
  UNIQUE KEY `attendance_sessions_time_in_log_id_unique` (`time_in_log_id`),
  UNIQUE KEY `attendance_sessions_time_out_log_id_unique` (`time_out_log_id`),
  UNIQUE KEY `attendance_sessions_open_employee_id_unique` (`open_employee_id`),
  KEY `attendance_sessions_employee_id_work_date_index` (`employee_id`,`work_date`),
  KEY `attendance_sessions_status_work_date_index` (`status`,`work_date`),
  CONSTRAINT `attendance_sessions_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `attendance_sessions_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `shifts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `session_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `type` varchar(8) NOT NULL,
  `server_time` datetime NOT NULL,
  `kiosk_time` datetime DEFAULT NULL,
  `station_id` bigint unsigned DEFAULT NULL,
  `photo_path` varchar(1024) DEFAULT NULL,
  `source` varchar(30) NOT NULL DEFAULT 'scanner',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_logs_public_id_unique` (`public_id`),
  KEY `attendance_logs_company_id_index` (`company_id`),
  KEY `attendance_logs_session_id_foreign` (`session_id`),
  KEY `attendance_logs_employee_id_foreign` (`employee_id`),
  KEY `attendance_logs_station_id_foreign` (`station_id`),
  KEY `attendance_logs_employee_id_server_time_index` (`employee_id`,`server_time`),
  KEY `attendance_logs_session_id_type_index` (`session_id`,`type`),
  KEY `attendance_logs_station_id_server_time_index` (`station_id`,`server_time`),
  CONSTRAINT `attendance_logs_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `attendance_logs_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `attendance_logs_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `scanner_stations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `attendance_sessions`
  ADD CONSTRAINT `attendance_sessions_time_in_log_id_foreign` FOREIGN KEY (`time_in_log_id`) REFERENCES `attendance_logs` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `attendance_sessions_time_out_log_id_foreign` FOREIGN KEY (`time_out_log_id`) REFERENCES `attendance_logs` (`id`) ON DELETE RESTRICT;

CREATE TABLE `requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `filed_by` bigint unsigned NOT NULL,
  `date_from` date NOT NULL,
  `date_to` date DEFAULT NULL,
  `hours` decimal(6,2) DEFAULT NULL,
  `reason_code` varchar(80) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `attachment_id` bigint unsigned DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `current_step` smallint unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `requests_public_id_unique` (`public_id`),
  KEY `requests_company_id_index` (`company_id`),
  KEY `requests_employee_id_foreign` (`employee_id`),
  KEY `requests_filed_by_foreign` (`filed_by`),
  KEY `requests_attachment_id_foreign` (`attachment_id`),
  KEY `requests_employee_id_status_index` (`employee_id`,`status`),
  KEY `requests_status_date_from_date_to_index` (`status`,`date_from`,`date_to`),
  CONSTRAINT `requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `requests_filed_by_foreign` FOREIGN KEY (`filed_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `requests_attachment_id_foreign` FOREIGN KEY (`attachment_id`) REFERENCES `employee_documents` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leave_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `code` varchar(40) NOT NULL,
  `allows_negative` tinyint(1) NOT NULL DEFAULT 0,
  `accrual_rule` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_types_public_id_unique` (`public_id`),
  KEY `leave_types_company_id_index` (`company_id`),
  UNIQUE KEY `leave_types_name_unique` (`name`),
  UNIQUE KEY `leave_types_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `leave_ledger` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `leave_type_id` bigint unsigned NOT NULL,
  `request_id` bigint unsigned DEFAULT NULL,
  `entry_type` varchar(20) NOT NULL,
  `amount` decimal(8,2) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_ledger_public_id_unique` (`public_id`),
  KEY `leave_ledger_company_id_index` (`company_id`),
  KEY `leave_ledger_employee_id_foreign` (`employee_id`),
  KEY `leave_ledger_leave_type_id_foreign` (`leave_type_id`),
  KEY `leave_ledger_request_id_foreign` (`request_id`),
  KEY `leave_ledger_created_by_foreign` (`created_by`),
  KEY `leave_ledger_employee_id_leave_type_id_created_at_index` (`employee_id`,`leave_type_id`,`created_at`),
  CONSTRAINT `leave_ledger_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `leave_ledger_leave_type_id_foreign` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `leave_ledger_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `leave_ledger_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `holidays` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `date` date NOT NULL,
  `name` varchar(160) NOT NULL,
  `type` varchar(32) NOT NULL,
  `year` smallint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `holidays_public_id_unique` (`public_id`),
  KEY `holidays_company_id_index` (`company_id`),
  UNIQUE KEY `holidays_date_unique` (`date`),
  KEY `holidays_year_type_index` (`year`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `statutory_tables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `kind` varchar(24) NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `statutory_tables_public_id_unique` (`public_id`),
  KEY `statutory_tables_company_id_index` (`company_id`),
  KEY `statutory_tables_created_by_foreign` (`created_by`),
  KEY `statutory_tables_approved_by_foreign` (`approved_by`),
  UNIQUE KEY `statutory_tables_kind_effective_from_unique` (`kind`,`effective_from`),
  KEY `statutory_tables_kind_status_effective_from_index` (`kind`,`status`,`effective_from`),
  CONSTRAINT `statutory_tables_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `statutory_tables_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `statutory_rows` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `statutory_table_id` bigint unsigned NOT NULL,
  `sort_order` int unsigned NOT NULL,
  `range_min` bigint unsigned DEFAULT NULL,
  `range_max` bigint unsigned DEFAULT NULL,
  `employee_fixed` bigint DEFAULT NULL,
  `employer_fixed` bigint DEFAULT NULL,
  `employee_rate` decimal(6,4) DEFAULT NULL,
  `employer_rate` decimal(6,4) DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `statutory_rows_public_id_unique` (`public_id`),
  KEY `statutory_rows_company_id_index` (`company_id`),
  KEY `statutory_rows_statutory_table_id_foreign` (`statutory_table_id`),
  UNIQUE KEY `statutory_rows_statutory_table_id_sort_order_unique` (`statutory_table_id`,`sort_order`),
  KEY `statutory_rows_statutory_table_id_range_min_range_max_index` (`statutory_table_id`,`range_min`,`range_max`),
  CONSTRAINT `statutory_rows_statutory_table_id_foreign` FOREIGN KEY (`statutory_table_id`) REFERENCES `statutory_tables` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pay_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `code` varchar(80) NOT NULL,
  `multiplier` decimal(6,4) DEFAULT NULL,
  `day_divisor` decimal(8,4) DEFAULT NULL,
  `hours_per_day` decimal(6,2) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `created_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pay_rules_public_id_unique` (`public_id`),
  KEY `pay_rules_company_id_index` (`company_id`),
  KEY `pay_rules_created_by_foreign` (`created_by`),
  KEY `pay_rules_approved_by_foreign` (`approved_by`),
  UNIQUE KEY `pay_rules_code_effective_from_unique` (`code`,`effective_from`),
  KEY `pay_rules_code_status_effective_from_index` (`code`,`status`,`effective_from`),
  CONSTRAINT `pay_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `pay_rules_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payroll_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `date_from` date NOT NULL,
  `date_to` date NOT NULL,
  `pay_date` date DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'open',
  `attendance_locked_at` datetime DEFAULT NULL,
  `attendance_locked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_periods_public_id_unique` (`public_id`),
  KEY `payroll_periods_company_id_index` (`company_id`),
  KEY `payroll_periods_attendance_locked_by_foreign` (`attendance_locked_by`),
  UNIQUE KEY `payroll_periods_type_date_from_unique` (`type`,`date_from`),
  KEY `payroll_periods_status_date_from_date_to_index` (`status`,`date_from`,`date_to`),
  CONSTRAINT `payroll_periods_attendance_locked_by_foreign` FOREIGN KEY (`attendance_locked_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payroll_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `period_id` bigint unsigned NOT NULL,
  `run_type` varchar(24) NOT NULL DEFAULT 'regular',
  `status` varchar(24) NOT NULL DEFAULT 'draft',
  `prepared_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `locked_by` bigint unsigned DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `sent_by` bigint unsigned DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `total_gross` bigint NOT NULL DEFAULT 0,
  `total_deductions` bigint NOT NULL DEFAULT 0,
  `total_net` bigint NOT NULL DEFAULT 0,
  `exception_ack_by` bigint unsigned DEFAULT NULL,
  `exception_ack_at` datetime DEFAULT NULL,
  `input_hash` char(64) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_runs_public_id_unique` (`public_id`),
  KEY `payroll_runs_company_id_index` (`company_id`),
  KEY `payroll_runs_period_id_foreign` (`period_id`),
  KEY `payroll_runs_prepared_by_foreign` (`prepared_by`),
  KEY `payroll_runs_approved_by_foreign` (`approved_by`),
  KEY `payroll_runs_locked_by_foreign` (`locked_by`),
  KEY `payroll_runs_sent_by_foreign` (`sent_by`),
  KEY `payroll_runs_exception_ack_by_foreign` (`exception_ack_by`),
  KEY `payroll_runs_period_id_status_index` (`period_id`,`status`),
  CONSTRAINT `payroll_runs_period_id_foreign` FOREIGN KEY (`period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payroll_runs_prepared_by_foreign` FOREIGN KEY (`prepared_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payroll_runs_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payroll_runs_locked_by_foreign` FOREIGN KEY (`locked_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payroll_runs_sent_by_foreign` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payroll_runs_exception_ack_by_foreign` FOREIGN KEY (`exception_ack_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payroll_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `run_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `gross` bigint NOT NULL DEFAULT 0,
  `deductions` bigint NOT NULL DEFAULT 0,
  `net` bigint NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_items_public_id_unique` (`public_id`),
  KEY `payroll_items_company_id_index` (`company_id`),
  KEY `payroll_items_run_id_foreign` (`run_id`),
  KEY `payroll_items_employee_id_foreign` (`employee_id`),
  UNIQUE KEY `payroll_items_run_id_employee_id_unique` (`run_id`,`employee_id`),
  KEY `payroll_items_employee_id_run_id_index` (`employee_id`,`run_id`),
  CONSTRAINT `payroll_items_run_id_foreign` FOREIGN KEY (`run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payroll_items_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payroll_item_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `item_id` bigint unsigned NOT NULL,
  `code` varchar(80) NOT NULL,
  `kind` varchar(24) NOT NULL,
  `label` varchar(160) NOT NULL,
  `amount` bigint NOT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_item_lines_public_id_unique` (`public_id`),
  KEY `payroll_item_lines_company_id_index` (`company_id`),
  KEY `payroll_item_lines_item_id_foreign` (`item_id`),
  KEY `payroll_item_lines_item_id_code_index` (`item_id`,`code`),
  CONSTRAINT `payroll_item_lines_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `payroll_items` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payslips` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `payroll_item_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `snapshot` json NOT NULL,
  `content_hash` char(64) NOT NULL,
  `issued_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payslips_public_id_unique` (`public_id`),
  KEY `payslips_company_id_index` (`company_id`),
  UNIQUE KEY `payslips_payroll_item_id_unique` (`payroll_item_id`),
  KEY `payslips_employee_id_foreign` (`employee_id`),
  KEY `payslips_employee_id_issued_at_index` (`employee_id`,`issued_at`),
  CONSTRAINT `payslips_payroll_item_id_foreign` FOREIGN KEY (`payroll_item_id`) REFERENCES `payroll_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payslips_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `original_payslip_id` bigint unsigned DEFAULT NULL,
  `amount` bigint NOT NULL,
  `reason` text NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `apply_in_run_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned NOT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `adjustments_public_id_unique` (`public_id`),
  KEY `adjustments_company_id_index` (`company_id`),
  KEY `adjustments_employee_id_foreign` (`employee_id`),
  KEY `adjustments_original_payslip_id_foreign` (`original_payslip_id`),
  KEY `adjustments_apply_in_run_id_foreign` (`apply_in_run_id`),
  KEY `adjustments_created_by_foreign` (`created_by`),
  KEY `adjustments_approved_by_foreign` (`approved_by`),
  KEY `adjustments_employee_id_status_index` (`employee_id`,`status`),
  CONSTRAINT `adjustments_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `adjustments_original_payslip_id_foreign` FOREIGN KEY (`original_payslip_id`) REFERENCES `payslips` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `adjustments_apply_in_run_id_foreign` FOREIGN KEY (`apply_in_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `adjustments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `adjustments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `approvals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `approval_kind` enum('request_step','maker_checker') NOT NULL,
  `request_id` bigint unsigned DEFAULT NULL,
  `step` smallint unsigned DEFAULT NULL,
  `subject_type` varchar(120) DEFAULT NULL,
  `subject_id` char(26) DEFAULT NULL,
  `requested_by` bigint unsigned DEFAULT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `decision` varchar(24) NOT NULL DEFAULT 'pending',
  `decided_at` datetime DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `approvals_public_id_unique` (`public_id`),
  KEY `approvals_company_id_index` (`company_id`),
  KEY `approvals_request_id_foreign` (`request_id`),
  KEY `approvals_actor_id_foreign` (`actor_id`),
  KEY `approvals_requested_by_foreign` (`requested_by`),
  KEY `approvals_request_id_step_index` (`request_id`,`step`),
  KEY `approvals_actor_id_decision_index` (`actor_id`,`decision`),
  KEY `approvals_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `approvals_decision_created_at_index` (`decision`,`created_at`),
  CONSTRAINT `approvals_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `approvals_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `approvals_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `exception_flags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `run_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned DEFAULT NULL,
  `code` varchar(80) NOT NULL,
  `severity` varchar(20) NOT NULL,
  `detail` json DEFAULT NULL,
  `acknowledged_by` bigint unsigned DEFAULT NULL,
  `acknowledged_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exception_flags_public_id_unique` (`public_id`),
  KEY `exception_flags_company_id_index` (`company_id`),
  KEY `exception_flags_run_id_foreign` (`run_id`),
  KEY `exception_flags_employee_id_foreign` (`employee_id`),
  KEY `exception_flags_acknowledged_by_foreign` (`acknowledged_by`),
  KEY `exception_flags_run_id_severity_index` (`run_id`,`severity`),
  KEY `exception_flags_employee_id_code_index` (`employee_id`,`code`),
  CONSTRAINT `exception_flags_run_id_foreign` FOREIGN KEY (`run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `exception_flags_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `exception_flags_acknowledged_by_foreign` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `payslip_id` bigint unsigned NOT NULL,
  `channel` varchar(40) NOT NULL,
  `status` varchar(24) NOT NULL,
  `attempts` smallint unsigned NOT NULL DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_logs_public_id_unique` (`public_id`),
  KEY `email_logs_company_id_index` (`company_id`),
  KEY `email_logs_payslip_id_foreign` (`payslip_id`),
  UNIQUE KEY `email_logs_payslip_id_channel_unique` (`payslip_id`,`channel`),
  CONSTRAINT `email_logs_payslip_id_foreign` FOREIGN KEY (`payslip_id`) REFERENCES `payslips` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_corrections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(26) NOT NULL,
  `company_id` char(26) DEFAULT NULL,
  `session_id` bigint unsigned DEFAULT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `work_date` date NOT NULL,
  `field` varchar(80) NOT NULL,
  `original_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `reason_code` varchar(80) NOT NULL,
  `reason` text NOT NULL,
  `request_id` bigint unsigned DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `applied_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendance_corrections_public_id_unique` (`public_id`),
  KEY `attendance_corrections_company_id_index` (`company_id`),
  KEY `attendance_corrections_session_id_foreign` (`session_id`),
  KEY `attendance_corrections_employee_id_foreign` (`employee_id`),
  KEY `attendance_corrections_request_id_foreign` (`request_id`),
  KEY `attendance_corrections_employee_id_work_date_status_index` (`employee_id`,`work_date`,`status`),
  KEY `attendance_corrections_session_id_status_index` (`session_id`,`status`),
  CONSTRAINT `attendance_corrections_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `attendance_corrections_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `attendance_corrections_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Laravel migrations represented by the schema above; logical batches keep rollbacks scoped.
INSERT INTO `migrations` (`migration`,`batch`) VALUES
  ('0001_01_01_000000_create_users_table',1),
  ('0001_01_01_000001_create_cache_table',1),
  ('0001_01_01_000002_create_jobs_table',1),
  ('2026_12_02_205429_add_two_factor_columns_to_users_table',2),
  ('2026_12_02_205429_create_permission_tables',2),
  ('2026_12_02_205430_add_paytrust_identity_fields_to_users_table',2),
  ('2026_12_03_000001_add_must_change_password_to_users_table',3),
  ('2026_12_03_100000_create_departments_table',3),
  ('2026_12_03_100001_create_positions_table',3),
  ('2026_12_03_100002_create_employees_table',3),
  ('2026_12_03_100003_create_audit_log_tables',3),
  ('2026_12_04_100000_create_hrms_business_tables',4),
  ('2026_12_05_100000_remove_redundant_hrms_and_unused_storage_tables',5),
  ('2026_12_05_100001_consolidate_approval_records_and_payroll_components',6);

CREATE TRIGGER `audit_logs_no_update` BEFORE UPDATE ON `audit_logs`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only';
CREATE TRIGGER `audit_logs_no_delete` BEFORE DELETE ON `audit_logs`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only';
CREATE TRIGGER `scan_attempts_no_update` BEFORE UPDATE ON `scan_attempts`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'scan_attempts is append-only';
CREATE TRIGGER `scan_attempts_no_delete` BEFORE DELETE ON `scan_attempts`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'scan_attempts is append-only';
CREATE TRIGGER `attendance_logs_no_update` BEFORE UPDATE ON `attendance_logs`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'attendance_logs is append-only';
CREATE TRIGGER `attendance_logs_no_delete` BEFORE DELETE ON `attendance_logs`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'attendance_logs is append-only';
CREATE TRIGGER `leave_ledger_no_update` BEFORE UPDATE ON `leave_ledger`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'leave_ledger is append-only';
CREATE TRIGGER `leave_ledger_no_delete` BEFORE DELETE ON `leave_ledger`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'leave_ledger is append-only';
CREATE TRIGGER `payslips_no_update` BEFORE UPDATE ON `payslips`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'payslips is append-only';
CREATE TRIGGER `payslips_no_delete` BEFORE DELETE ON `payslips`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'payslips is append-only';
