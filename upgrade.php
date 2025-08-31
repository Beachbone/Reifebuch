<?php
/**
 * ReifeBuch WBCE Module - Upgrade Script
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

if(!defined('WB_PATH')) die(header('Location: ../../index.php'));

$target_version = '1.0.0';

// Get current version from addons table
$query_version = $database->query("SELECT `version` FROM `".TABLE_PREFIX."addons` WHERE `directory` = 'mod_reifebuch'");
$current_version = '';
if ($query_version->numRows() > 0) {
    $row = $query_version->fetchRow();
    $current_version = $row['version'];
}

// Execute upgrade routines if current version is lower than target
if (version_compare($current_version, $target_version, '<')) {

    // Future upgrade routines can be added here
    // Example:
    // if(version_compare($current_version, '1.1.0', '<')) {
    //     $database->query("ALTER TABLE `".TABLE_PREFIX."mod_reifebuch_recipes` ADD `new_column` VARCHAR(255) NULL;");
    // }
    
    // Update version in database if all upgrades successful
    if(!$database->is_error()) {
        $database->query("UPDATE `".TABLE_PREFIX."addons` SET `version` = '$target_version' WHERE `directory` = 'mod_reifebuch'");
        $admin->print_success("Modul erfolgreich auf Version " . $target_version . " aktualisiert.");
    } else {
        $admin->print_error("Fehler beim Datenbank-Upgrade auf Version " . $target_version . ": " . $database->get_error());
    }

} else {
    $admin->print_success("Das Modul ist bereits auf dem neuesten Stand (Version " . $current_version . ").");
}
?>