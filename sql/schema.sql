-- =============================================================
-- ShamirVault — Schema
-- Execute este arquivo completo no phpMyAdmin ou via terminal
-- =============================================================

-- -------------------------------------------------------
-- DB1: principal — tabela messages + shares (share 1)
-- -------------------------------------------------------
CREATE DATABASE IF NOT EXISTS vault_db1
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vault_db1;

CREATE TABLE IF NOT EXISTS messages (
    id         CHAR(12)     NOT NULL COMMENT 'ID público aleatório (ex: A3F7K2)',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME     NULL     COMMENT 'NULL = nunca expira',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shares (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    message_id  CHAR(12)        NOT NULL,
    share_index TINYINT UNSIGNED NOT NULL COMMENT '1-based',
    share_value TEXT            NOT NULL COMMENT 'share em base64',
    PRIMARY KEY (id),
    UNIQUE KEY uq_msg_share (message_id, share_index),
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- DB2: share 2
-- -------------------------------------------------------
CREATE DATABASE IF NOT EXISTS vault_db2
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vault_db2;

CREATE TABLE IF NOT EXISTS shares (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    message_id  CHAR(12)        NOT NULL,
    share_index TINYINT UNSIGNED NOT NULL,
    share_value TEXT            NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_msg_share (message_id, share_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- DB3: share 3
-- -------------------------------------------------------
CREATE DATABASE IF NOT EXISTS vault_db3
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vault_db3;

CREATE TABLE IF NOT EXISTS shares (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    message_id  CHAR(12)        NOT NULL,
    share_index TINYINT UNSIGNED NOT NULL,
    share_value TEXT            NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_msg_share (message_id, share_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- DB4: share 4
-- -------------------------------------------------------
CREATE DATABASE IF NOT EXISTS vault_db4
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vault_db4;

CREATE TABLE IF NOT EXISTS shares (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    message_id  CHAR(12)        NOT NULL,
    share_index TINYINT UNSIGNED NOT NULL,
    share_value TEXT            NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_msg_share (message_id, share_index)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
