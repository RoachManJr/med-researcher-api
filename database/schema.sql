-- ============================================================
-- Ancient Mediterranean Archaeological Researchers API
-- Schema (MySQL 8 / MariaDB 10.5+)
-- ============================================================

DROP DATABASE IF EXISTS med_researchers;
CREATE DATABASE med_researchers CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE med_researchers;

-- ------------------------------------------------------------
-- API users (for JWT authentication)
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Researchers (the only top-level collection)
-- Years are signed so BCE dates could be stored if ever needed.
-- ------------------------------------------------------------
CREATE TABLE researchers (
    researcher_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name     VARCHAR(100) NOT NULL,
    last_name      VARCHAR(100) NOT NULL,
    nationality    VARCHAR(100) NULL,
    birth_year     SMALLINT NULL,
    death_year     SMALLINT NULL,
    specialization VARCHAR(150) NULL,
    active_from    SMALLINT NULL,
    active_to      SMALLINT NULL,
    bio            TEXT NULL,
    photo_url      VARCHAR(500) NULL,
    website_url    VARCHAR(500) NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_researchers_last_name (last_name),
    INDEX idx_researchers_specialization (specialization),
    INDEX idx_researchers_nationality (nationality)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Shared resources
-- ------------------------------------------------------------
CREATE TABLE sites (
    site_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(150) NOT NULL,
    modern_country VARCHAR(100) NULL,
    region         VARCHAR(100) NULL,
    civilization   VARCHAR(100) NULL,
    period         VARCHAR(100) NULL,
    latitude       DECIMAL(9,6) NULL,
    longitude      DECIMAL(9,6) NULL,
    description    TEXT NULL,
    UNIQUE KEY uq_sites_name (name)
) ENGINE=InnoDB;

CREATE TABLE publications (
    publication_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(300) NOT NULL,
    year           SMALLINT NULL,
    type           ENUM('book','article','report','other') NOT NULL DEFAULT 'book',
    venue          VARCHAR(200) NULL COMMENT 'Publisher or journal',
    url            VARCHAR(500) NULL
) ENGINE=InnoDB;

CREATE TABLE institutions (
    institution_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(200) NOT NULL,
    type           ENUM('university','museum','institute','school','other') NOT NULL DEFAULT 'university',
    city           VARCHAR(100) NULL,
    country        VARCHAR(100) NULL,
    website_url    VARCHAR(500) NULL,
    UNIQUE KEY uq_institutions_name (name)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Join tables (many-to-many, with link details)
-- Deleting a researcher removes their links, never the shared rows.
-- ------------------------------------------------------------
CREATE TABLE researcher_site (
    researcher_id INT UNSIGNED NOT NULL,
    site_id       INT UNSIGNED NOT NULL,
    role          VARCHAR(100) NULL,
    start_year    SMALLINT NULL,
    end_year      SMALLINT NULL,
    PRIMARY KEY (researcher_id, site_id),
    FOREIGN KEY (researcher_id) REFERENCES researchers(researcher_id) ON DELETE CASCADE,
    FOREIGN KEY (site_id)       REFERENCES sites(site_id)             ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE researcher_publication (
    researcher_id  INT UNSIGNED NOT NULL,
    publication_id INT UNSIGNED NOT NULL,
    author_order   TINYINT UNSIGNED NULL COMMENT '1 = first author',
    PRIMARY KEY (researcher_id, publication_id),
    FOREIGN KEY (researcher_id)  REFERENCES researchers(researcher_id)   ON DELETE CASCADE,
    FOREIGN KEY (publication_id) REFERENCES publications(publication_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE researcher_institution (
    researcher_id  INT UNSIGNED NOT NULL,
    institution_id INT UNSIGNED NOT NULL,
    position       VARCHAR(150) NULL,
    start_year     SMALLINT NULL,
    end_year       SMALLINT NULL,
    PRIMARY KEY (researcher_id, institution_id),
    FOREIGN KEY (researcher_id)  REFERENCES researchers(researcher_id)   ON DELETE CASCADE,
    FOREIGN KEY (institution_id) REFERENCES institutions(institution_id) ON DELETE CASCADE
) ENGINE=InnoDB;
