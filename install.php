<?php
/**
 * ReifeBuch WBCE Module - Installation Script
 * 
 * Creates all necessary database tables and initial data for the ReifeBuch module.
 * Handles recipe categories, ingredients, steps, and ripening programs.
 * 
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.
 * 
 * @package    ReifeBuch
 * @author     Jürgen Auerbach <J.Auerbach@b50.de>
 * @version    1.0.0
 * @license    GPL-2.0-or-later
 * @copyright  Copyright (C) 2025 Jürgen Auerbach. All rights reserved.
 * @link       https://www.gnu.org/licenses/gpl-2.0.html
 */

if(!defined('WB_PATH')) die(header('Location: ../../index.php'));

// Disable foreign key checks for robust installation
$database->query("SET FOREIGN_KEY_CHECKS = 0;");

// Drop existing tables if they exist
$tables = [
    'mod_reifebuch_recipe_ingredients',
    'mod_reifebuch_recipe_categories',
    'mod_reifebuch_steps',
    'mod_reifebuch_recipes',
    'mod_reifebuch_ingredients',
    'mod_reifebuch_categories',
    'mod_reifebuch_units',
    'mod_reifebuch_settings',
    'mod_reifebuch_ripening_steps',
    'mod_reifebuch_ripening_programs'
];

foreach ($tables as $table) {
    $database->query("DROP TABLE IF EXISTS `".TABLE_PREFIX."{$table}`");
}

// Create categories table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_categories` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `parent_id` INT NULL,
  `name` VARCHAR(255) NOT NULL,
  `image_path` VARCHAR(255) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`parent_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create recipes table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_recipes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `prep_time` INT NULL,
  `cook_time` INT NULL,
  `servings` INT NULL DEFAULT 1,
  `image` VARCHAR(255) NULL,
  `source_url` VARCHAR(500) NULL DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create ingredients table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_ingredients` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `unit_type` enum('mass','volume','pieces') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create units table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_units` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `unit_name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE (`unit_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create recipe-category junction table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_recipe_categories` (
  `recipe_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  PRIMARY KEY (`recipe_id`, `category_id`),
  FOREIGN KEY (`recipe_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_recipes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_categories`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create recipe-ingredient junction table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_recipe_ingredients` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `recipe_id` INT NOT NULL,
  `ingredient_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NULL,
  `unit` VARCHAR(50) NULL,
  `notes` TEXT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`recipe_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_recipes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`ingredient_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_ingredients`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create recipe steps table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_steps` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `recipe_id` INT NOT NULL,
  `step_order` INT NOT NULL,
  `instruction` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`recipe_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_recipes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE (`recipe_id`, `step_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create module settings table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_settings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL UNIQUE,
  `value` TEXT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create ripening programs table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_ripening_programs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNIQUE NULL COMMENT 'Link to recipe (optional, 1:1)',
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`recipe_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_recipes`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Create ripening steps table
$database->query("
CREATE TABLE IF NOT EXISTS `".TABLE_PREFIX."mod_reifebuch_ripening_steps` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `program_id` INT NOT NULL,
  `step_order` INT NOT NULL,
  `duration_h` INT NOT NULL COMMENT 'Duration in hours',
  `target_temp` DECIMAL(5,2) NULL,
  `target_humidity` DECIMAL(5,2) NULL,
  `mode_id` INT NULL COMMENT 'Ripening chamber mode ID',
  `notes` TEXT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`program_id`) REFERENCES `".TABLE_PREFIX."mod_reifebuch_ripening_programs`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  UNIQUE KEY `program_step_order_unique` (`program_id`, `step_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// Re-enable foreign key checks
$database->query("SET FOREIGN_KEY_CHECKS = 1;");

// Insert default units if table is empty
$check_units = $database->query("SELECT COUNT(*) FROM `".TABLE_PREFIX."mod_reifebuch_units`");
if ($check_units->fetchRow()[0] == 0) {
    $database->query("
        INSERT INTO `".TABLE_PREFIX."mod_reifebuch_units` (`id`, `unit_name`) VALUES
        (1, 'g'),
        (2, 'kg'),
        (3, 'ml'),
        (4, 'l'),
        (5, 'TL'),
        (6, 'EL'),
        (7, 'Prise'),
        (8, 'Stück');
    ");
}

// Set default ripening feature to inactive
$database->query("
    INSERT IGNORE INTO `".TABLE_PREFIX."mod_reifebuch_settings` (`name`, `value`) VALUES
    ('enable_ripening_feature', 'inactive');
");
?>