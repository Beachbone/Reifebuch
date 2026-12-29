<?php
/**
 * ReifeBuch WBCE Module - Upgrade Script
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

if(!defined('WB_PATH')) die(header('Location: ../../index.php'));

$target_version = '1.1.3';

// Hinweis: WBCE aktualisiert die addons-Tabelle via load_module() BEVOR upgrade.php läuft.
// version_compare gegen die DB-Version ist daher unzuverlässig.
// Stattdessen: alle Schema-Änderungen per Spalten-Existenz-Check idempotent ausführen.

// 1.1.0: Quellen-URL für Rezepte
$col_check = $database->query("SHOW COLUMNS FROM `".TABLE_PREFIX."mod_reifebuch_recipes` LIKE 'source_url'");
if ($col_check->numRows() == 0) {
    $database->query("ALTER TABLE `".TABLE_PREFIX."mod_reifebuch_recipes` ADD `source_url` VARCHAR(500) NULL DEFAULT NULL AFTER `image`");
}

if (!$database->is_error()) {
    $database->query("UPDATE `".TABLE_PREFIX."addons` SET `version` = '$target_version' WHERE `directory` = 'mod_reifebuch'");
    $admin->print_success("Modul erfolgreich auf Version " . $target_version . " aktualisiert.");
} else {
    $admin->print_error("Fehler beim Datenbank-Upgrade auf Version " . $target_version . ": " . $database->get_error());
}
?>