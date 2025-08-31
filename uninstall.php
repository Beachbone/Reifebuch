<?php
/**
 * ReifeBuch WBCE Module - Uninstallation Script
 * 
 * Removes all module data including database tables, uploaded files,
 * and system entries. Performs complete cleanup of the module.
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

if (!defined('WB_PATH')) die(header('Location: ../../index.php'));

// Drop all module tables in correct order (respecting foreign keys)
$tables = [
    'mod_reifebuch_ripening_steps',
    'mod_reifebuch_ripening_programs',
    'mod_reifebuch_recipe_ingredients',
    'mod_reifebuch_recipe_categories',
    'mod_reifebuch_steps',
    'mod_reifebuch_recipes',
    'mod_reifebuch_ingredients',
    'mod_reifebuch_categories',
    'mod_reifebuch_units',
    'mod_reifebuch_settings'
];

foreach ($tables as $table) {
    $database->query("DROP TABLE IF EXISTS `".TABLE_PREFIX.$table."`");
}

// Remove uploaded files (images, etc.)
$upload_dir = WB_PATH.'/media/reifebuch/';
if (file_exists($upload_dir)) {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($upload_dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    
    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getRealPath());
        } else {
            unlink($file->getRealPath());
        }
    }
    rmdir($upload_dir);
}

// Remove module entries from system tables
$database->query("DELETE FROM `".TABLE_PREFIX."addons` WHERE directory = 'mod_reifebuch'");
$database->query("DELETE FROM `".TABLE_PREFIX."settings` WHERE name LIKE 'reifebuch_%'");

// Clean cache
$cache_dir = WB_PATH.'/temp/cache/mod_reifebuch/';
if (file_exists($cache_dir)) {
    array_map('unlink', glob($cache_dir.'*'));
    rmdir($cache_dir);
}

$admin->print_success('ReifeBuch wurde vollständig deinstalliert und alle Daten gelöscht.');
?>