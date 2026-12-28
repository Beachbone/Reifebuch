-- ReifeBuch 2 — tables
-- Written for MySQL/MariaDB; Database::importSql() rewrites it for SQLite.
-- Only CREATE TABLE IF NOT EXISTS: install and upgrade both run this file.
-- Times are Unix timestamps (INT). Relations are kept by the module itself.

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_recipes` (
    `id`             INT          NOT NULL AUTO_INCREMENT,
    `uuid`           CHAR(36)     NOT NULL,
    `slug`           VARCHAR(200) NOT NULL,
    `title`          VARCHAR(200) NOT NULL,
    `teaser`         VARCHAR(300) NOT NULL DEFAULT '',
    `description`    TEXT         NULL,
    `status`         VARCHAR(20)  NOT NULL DEFAULT 'draft',
    `source_label`   VARCHAR(255) NOT NULL DEFAULT '',
    `source_url`     VARCHAR(500) NOT NULL DEFAULT '',
    `work_min`       INT          NULL,
    `wait_min`       INT          NULL,
    `base_qty`       DECIMAL(12,3) NULL,
    `base_unit`      VARCHAR(50)  NOT NULL DEFAULT '',
    `scalable`       TINYINT(1)   NOT NULL DEFAULT 1,
    `notes_internal` TEXT         NULL,
    `program_id`     INT          NULL,
    `v1_id`          INT          NULL,
    `created_at`     INT          NOT NULL DEFAULT 0,
    `created_by`     INT          NOT NULL DEFAULT 0,
    `updated_at`     INT          NOT NULL DEFAULT 0,
    `updated_by`     INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uuid` (`uuid`),
    UNIQUE KEY `slug` (`slug`),
    KEY `program_id` (`program_id`),
    KEY `v1_id` (`v1_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_categories` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `uuid`        CHAR(36)     NOT NULL,
    `parent_id`   INT          NOT NULL DEFAULT 0,
    `slug`        VARCHAR(200) NOT NULL,
    `name`        VARCHAR(200) NOT NULL,
    `description` TEXT         NULL,
    `image`       VARCHAR(500) NOT NULL DEFAULT '',
    `visible`     TINYINT(1)   NOT NULL DEFAULT 1,
    `position`    INT          NOT NULL DEFAULT 0,
    `v1_id`       INT          NULL,
    `created_at`  INT          NOT NULL DEFAULT 0,
    `updated_at`  INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uuid` (`uuid`),
    UNIQUE KEY `slug` (`slug`),
    KEY `parent_id` (`parent_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_recipe_categories` (
    `recipe_id`   INT        NOT NULL,
    `category_id` INT        NOT NULL,
    `is_main`     TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`recipe_id`, `category_id`),
    KEY `category_id` (`category_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_tags` (
    `id`      INT          NOT NULL AUTO_INCREMENT,
    `uuid`    CHAR(36)     NOT NULL,
    `slug`    VARCHAR(100) NOT NULL,
    `name`    VARCHAR(100) NOT NULL,
    `name_lc` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uuid` (`uuid`),
    UNIQUE KEY `slug` (`slug`),
    UNIQUE KEY `name_lc` (`name_lc`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_recipe_tags` (
    `recipe_id` INT NOT NULL,
    `tag_id`    INT NOT NULL,
    PRIMARY KEY (`recipe_id`, `tag_id`),
    KEY `tag_id` (`tag_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_groups` (
    `id`        INT          NOT NULL AUTO_INCREMENT,
    `recipe_id` INT          NOT NULL,
    `kind`      VARCHAR(20)  NOT NULL,
    `title`     VARCHAR(200) NOT NULL DEFAULT '',
    `position`  INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `recipe_id` (`recipe_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_ingredients` (
    `id`        INT           NOT NULL AUTO_INCREMENT,
    `recipe_id` INT           NOT NULL,
    `group_id`  INT           NOT NULL DEFAULT 0,
    `position`  INT           NOT NULL DEFAULT 0,
    `qty`       DECIMAL(12,3) NULL,
    `unit`      VARCHAR(50)   NOT NULL DEFAULT '',
    `name`      VARCHAR(255)  NOT NULL,
    `hint`      VARCHAR(255)  NOT NULL DEFAULT '',
    `no_scale`  TINYINT(1)    NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `recipe_id` (`recipe_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_steps` (
    `id`           INT          NOT NULL AUTO_INCREMENT,
    `recipe_id`    INT          NOT NULL,
    `group_id`     INT          NOT NULL DEFAULT 0,
    `position`     INT          NOT NULL DEFAULT 0,
    `text`         TEXT         NOT NULL,
    `duration_min` INT          NULL,
    `temp`         DECIMAL(5,1) NULL,
    PRIMARY KEY (`id`),
    KEY `recipe_id` (`recipe_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_programs` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `uuid`        CHAR(36)     NOT NULL,
    `name`        VARCHAR(200) NOT NULL,
    `description` TEXT         NULL,
    `v1_id`       INT          NULL,
    `created_at`  INT          NOT NULL DEFAULT 0,
    `created_by`  INT          NOT NULL DEFAULT 0,
    `updated_at`  INT          NOT NULL DEFAULT 0,
    `updated_by`  INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uuid` (`uuid`),
    KEY `v1_id` (`v1_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_program_steps` (
    `id`              INT          NOT NULL AUTO_INCREMENT,
    `program_id`      INT          NOT NULL,
    `position`        INT          NOT NULL DEFAULT 0,
    `duration_h`      INT          NOT NULL,
    `temp`            DECIMAL(4,1) NOT NULL,
    `humidity`        DECIMAL(4,1) NULL,
    `mode`            TINYINT      NOT NULL DEFAULT 1,
    `weight_loss_pct` DECIMAL(4,1) NULL,
    `notes`           TEXT         NULL,
    PRIMARY KEY (`id`),
    KEY `program_id` (`program_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_images` (
    `id`        INT          NOT NULL AUTO_INCREMENT,
    `recipe_id` INT          NOT NULL,
    `role`      VARCHAR(10)  NOT NULL DEFAULT 'gallery',
    `step_id`   INT          NULL,
    `path`      VARCHAR(500) NOT NULL,
    `caption`   VARCHAR(255) NOT NULL DEFAULT '',
    `alt`       VARCHAR(255) NOT NULL DEFAULT '',
    `position`  INT          NOT NULL DEFAULT 0,
    `hash`      CHAR(64)     NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    KEY `recipe_id` (`recipe_id`),
    KEY `hash` (`hash`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_slugs` (
    `id`         INT          NOT NULL AUTO_INCREMENT,
    `kind`       VARCHAR(20)  NOT NULL,
    `entity_id`  INT          NOT NULL,
    `slug`       VARCHAR(200) NOT NULL,
    `created_at` INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `kind_slug` (`kind`, `slug`),
    KEY `entity` (`kind`, `entity_id`)
) {TABLE_ENGINE};

CREATE TABLE IF NOT EXISTS `{TP}mod_reifebuch2_sections` (
    `section_id`        INT NOT NULL,
    `page_id`           INT NOT NULL DEFAULT 0,
    `start_category_id` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`section_id`),
    KEY `page_id` (`page_id`)
) {TABLE_ENGINE};
