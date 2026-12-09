-- =============================================================================
-- Migração consolidada Hostinger (MariaDB 10.11 / MySQL 8.0)
-- Cria todas as tabelas dos módulos customizados sem apagar dados existentes.
-- Importar no phpMyAdmin no banco `u837312464_marte`.
-- =============================================================================

SET NAMES utf8mb4;

-- 1. Tarefas: Quadros Kanban & Checklists
CREATE TABLE IF NOT EXISTS `task_board` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `color` varchar(24) NOT NULL DEFAULT 'blue',
  `icon` varchar(40) NOT NULL DEFAULT 'fa-columns',
  `creator_id` int NOT NULL,
  `position` int NOT NULL DEFAULT 0,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_task_board_position` (`position`, `id`),
  KEY `idx_task_board_creator` (`creator_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Garante coluna board_id na tabela task (ignora se já existir)
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'task' AND COLUMN_NAME = 'board_id'
);
SET @sql_board := IF(@col_exists = 0,
  'ALTER TABLE `task` ADD COLUMN `board_id` int NULL AFTER `id`, ADD KEY `idx_task_board_id` (`board_id`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_board; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `task_checklist` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `board_id` int DEFAULT NULL,
  `color` varchar(24) NOT NULL DEFAULT 'blue',
  `due_date` varchar(10) DEFAULT NULL,
  `creator_id` int NOT NULL,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_task_checklist_creator` (`creator_id`),
  KEY `idx_task_checklist_board` (`board_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `task_checklist_item` (
  `id` int NOT NULL AUTO_INCREMENT,
  `checklist_id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `position` int NOT NULL DEFAULT 0,
  `completed_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_task_checklist_item_list` (`checklist_id`, `position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `task_board` (`name`, `description`, `color`, `icon`, `creator_id`, `position`, `created_at`, `updated_at`)
SELECT 'Operação & Gestão', 'Rotinas administrativas, contratos, financeiro e metas da equipe.', 'blue', 'fa-columns', 1, 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
WHERE NOT EXISTS (SELECT 1 FROM `task_board`);

INSERT INTO `task_board` (`name`, `description`, `color`, `icon`, `creator_id`, `position`, `created_at`, `updated_at`)
SELECT 'Marketing & Lançamento', 'Campanhas, conteúdo, blog, webinar, eventos e redes sociais.', 'coral', 'fa-rocket', 1, 2, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
WHERE (SELECT COUNT(*) FROM `task_board`) < 2;

-- 2. Cursos (LMS): Compartilhamento com Espaços e Grupos
CREATE TABLE IF NOT EXISTS `lms_course_share` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `target_type` varchar(16) NOT NULL,
  `target_id` int NOT NULL,
  `shared_by` int NOT NULL,
  `created_at` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lms_course_share` (`course_id`, `target_type`, `target_id`),
  KEY `idx_lms_course_share_course` (`course_id`),
  KEY `idx_lms_course_share_target` (`target_type`, `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Chat: Salas de Videochamada (Nextcloud Talk / Google Meet) & Compartilhamentos
CREATE TABLE IF NOT EXISTS `chat_call_room` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `provider` varchar(16) NOT NULL DEFAULT 'meet',
  `title` varchar(160) NOT NULL,
  `url` varchar(500) NOT NULL,
  `scope` varchar(16) NOT NULL DEFAULT 'team',
  `created_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chat_call_room_user` (`user_id`),
  KEY `idx_chat_call_room_provider` (`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_share` (
  `id` int NOT NULL AUTO_INCREMENT,
  `owner_id` int NOT NULL,
  `shared_with_user_id` int NOT NULL DEFAULT 0,
  `target_type` varchar(32) NOT NULL,
  `target_id` varchar(64) NOT NULL DEFAULT '',
  `target_label` varchar(180) NOT NULL DEFAULT '',
  `permission` varchar(16) NOT NULL DEFAULT 'view',
  `created_at` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chat_share_target_recipient` (`target_type`, `target_id`, `shared_with_user_id`),
  KEY `idx_chat_share_recipient` (`shared_with_user_id`, `target_type`),
  KEY `idx_chat_share_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Nextcloud: Conexões WebDAV / OCS
CREATE TABLE IF NOT EXISTS `nextcloud_connection` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `scope` varchar(16) NOT NULL DEFAULT 'personal',
  `label` varchar(120) NOT NULL,
  `base_url` varchar(255) NOT NULL,
  `username` varchar(190) NOT NULL,
  `password_enc` text NOT NULL,
  `root_path` varchar(255) NOT NULL DEFAULT '/',
  `verify_ssl` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(16) NOT NULL DEFAULT 'active',
  `server_version` varchar(64) DEFAULT NULL,
  `quota_used` bigint DEFAULT NULL,
  `quota_total` bigint DEFAULT NULL,
  `last_checked_at` int DEFAULT NULL,
  `last_error` varchar(500) DEFAULT NULL,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nc_conn_user` (`user_id`),
  KEY `idx_nc_conn_scope` (`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Financeiro & API Tutu
CREATE TABLE IF NOT EXISTS `finance_transaction` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(16) NOT NULL DEFAULT 'income',
  `source` varchar(24) NOT NULL DEFAULT 'manual',
  `external_id` varchar(120) DEFAULT NULL,
  `title` varchar(190) NOT NULL,
  `category` varchar(64) NOT NULL DEFAULT 'Outros',
  `amount_cents` bigint NOT NULL DEFAULT 0,
  `status` varchar(16) NOT NULL DEFAULT 'paid',
  `due_date` date NOT NULL,
  `paid_at` int DEFAULT NULL,
  `is_recurring` tinyint(1) NOT NULL DEFAULT 0,
  `crm_customer_id` int DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_fin_tx_type_date` (`type`, `due_date`),
  KEY `idx_fin_tx_status` (`status`),
  KEY `idx_fin_tx_crm` (`crm_customer_id`),
  KEY `idx_fin_tx_source_ext` (`source`, `external_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `finance_setting` (
  `id` int NOT NULL AUTO_INCREMENT,
  `key_name` varchar(64) NOT NULL,
  `value_text` varchar(255) NOT NULL DEFAULT '0',
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key_name` (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `finance_setting` (`key_name`, `value_text`, `updated_at`)
VALUES ('initial_cash_cents', '15000000', UNIX_TIMESTAMP());

-- 6. Drive: Conexões Google Drive (OAuth2)
CREATE TABLE IF NOT EXISTS `drive_google_connection` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `scope` varchar(16) NOT NULL DEFAULT 'personal',
  `label` varchar(120) NOT NULL DEFAULT 'Google Drive',
  `google_email` varchar(190) DEFAULT NULL,
  `client_id` varchar(255) NOT NULL,
  `client_secret_enc` text NOT NULL,
  `access_token_enc` text DEFAULT NULL,
  `refresh_token_enc` text DEFAULT NULL,
  `token_expires_at` int DEFAULT NULL,
  `root_folder_id` varchar(128) NOT NULL DEFAULT 'root',
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `last_error` varchar(500) DEFAULT NULL,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_drive_google_user` (`user_id`),
  KEY `idx_drive_google_scope` (`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Unne: Conexão VPS (WhatsApp QR Code, CRM & Disparo em Massa)
CREATE TABLE IF NOT EXISTS `unne_connection` (
  `id` int NOT NULL AUTO_INCREMENT,
  `base_url` varchar(255) NOT NULL,
  `identifier` varchar(190) NOT NULL,
  `password_enc` text NOT NULL,
  `jwt_token_enc` text DEFAULT NULL,
  `workspace_id` int NOT NULL DEFAULT 1,
  `verify_ssl` tinyint(1) NOT NULL DEFAULT 1,
  `status` varchar(24) NOT NULL DEFAULT 'disconnected',
  `last_error` varchar(500) DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Ativa módulos novos
INSERT IGNORE INTO `module_enabled` (`module_id`) VALUES ('nextcloud'), ('finance'), ('unne');


-- 7. CRM: Compartilhamento da Base de Clientes
CREATE TABLE IF NOT EXISTS `crm_share` (
  `id` int NOT NULL AUTO_INCREMENT,
  `owner_id` int NOT NULL,
  `shared_with_user_id` int NOT NULL DEFAULT 0,
  `customer_id` int DEFAULT NULL,
  `permission` varchar(16) NOT NULL DEFAULT 'view',
  `created_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_crm_share_owner` (`owner_id`),
  KEY `idx_crm_share_recipient` (`shared_with_user_id`),
  KEY `idx_crm_share_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tutu Admin (somente administradores HumHub)
CREATE TABLE IF NOT EXISTS `tutu_admin_config` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_url` varchar(500) NOT NULL DEFAULT '',
  `api_url` varchar(500) NOT NULL DEFAULT '',
  `api_token_enc` text DEFAULT NULL,
  `embed_mode` varchar(16) NOT NULL DEFAULT 'iframe',
  `updated_by` int DEFAULT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `module_enabled` (`module_id`) VALUES ('tutu');

-- 7. CRM: Compartilhamento de base de clientes
CREATE TABLE IF NOT EXISTS `crm_share` (
  `id` int NOT NULL AUTO_INCREMENT,
  `owner_id` int NOT NULL,
  `shared_with_user_id` int NOT NULL DEFAULT 0,
  `customer_id` int DEFAULT NULL,
  `permission` varchar(16) NOT NULL DEFAULT 'view',
  `created_at` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_crm_share_owner` (`owner_id`),
  KEY `idx_crm_share_recipient` (`shared_with_user_id`),
  KEY `idx_crm_share_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tutu Admin (Exclusivo Administradores HumHub)
CREATE TABLE IF NOT EXISTS `tutu_admin_config` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_url` varchar(500) NOT NULL DEFAULT '',
  `api_url` varchar(500) NOT NULL DEFAULT '',
  `api_token_enc` text DEFAULT NULL,
  `embed_mode` varchar(16) NOT NULL DEFAULT 'iframe',
  `updated_by` int DEFAULT NULL,
  `updated_at` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `module_enabled` (`module_id`) VALUES ('tutu');

-- ============================================================
-- Módulo Bloco de Notas em Markdown (global /notas + Spaces)
-- ============================================================
CREATE TABLE IF NOT EXISTS `note_entry` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `space_id` INT NULL,
    `owner_id` INT NOT NULL,
    `updated_by` INT NULL,
    `title` VARCHAR(190) NOT NULL,
    `folder` VARCHAR(80) NOT NULL DEFAULT 'Geral',
    `tags` VARCHAR(255) NULL,
    `color` VARCHAR(20) NOT NULL DEFAULT 'blue',
    `content_md` MEDIUMTEXT NOT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` INT NOT NULL,
    `updated_at` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_note_entry_space` (`space_id`, `is_archived`),
    KEY `idx_note_entry_owner` (`owner_id`, `is_archived`),
    KEY `idx_note_entry_updated` (`is_pinned`, `updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `module_enabled` (`module_id`) VALUES ('notes');

CREATE TABLE IF NOT EXISTS `note_share` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `note_id` INT NOT NULL,
    `owner_id` INT NOT NULL,
    `shared_with_user_id` INT NULL,
    `shared_with_space_id` INT NULL,
    `permission` VARCHAR(16) NOT NULL DEFAULT 'view',
    `created_at` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_note_share_note` (`note_id`),
    KEY `idx_note_share_user` (`shared_with_user_id`),
    KEY `idx_note_share_space` (`shared_with_space_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- LMS: Links de Aulas ao Vivo (lms_lesson.live_url / live_scheduled_at)
-- ============================================================
ALTER TABLE `lms_lesson` ADD COLUMN IF NOT EXISTS `live_url` VARCHAR(500) NULL AFTER `video_poster`;
ALTER TABLE `lms_lesson` ADD COLUMN IF NOT EXISTS `live_scheduled_at` VARCHAR(40) NULL AFTER `live_url`;
