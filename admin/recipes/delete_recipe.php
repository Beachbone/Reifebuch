<?php
// Sicherstellen, dass die Datei innerhalb von WBCE aufgerufen wird
defined('WB_PATH') or die(header('Location: ../../index.php'));

// WBCE Admin-Header einbinden
require_once(WB_PATH.'/framework/class.admin.php');
$admin = new admin('Pages', 'pages_modify', false, false); // 'pages_modify' ist eine übliche Permission

// Prüfen, ob eine Rezept-ID übergeben wurde
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $admin->print_error('Ungültige Rezept-ID!', ADMIN_URL.'/pages/modify.php?page_id='.$_GET['page_id'].'&module=mod_reifebuch&action=list');

    exit();
}

$recipe_id = intval($_GET['id']);
$page_id = intval($_GET['page_id']); // Die aktuelle Seiten-ID für die Weiterleitung

// Transaktion starten, um Datenkonsistenz zu gewährleisten
$database->query("START TRANSACTION");

try {
    // 1. Zugehörige Einträge aus der Tabelle 'recipe_categories' löschen
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_recipe_categories` WHERE recipe_id = " . intval($recipe_id)");

    // 2. Zugehörige Einträge aus der Tabelle 'recipe_ingredients' löschen
    // HINWEIS: Einträge aus 'mod_reifebuch_ingredients' (der Stammdatentabelle für Zutaten) werden NICHT gelöscht!
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_recipe_ingredients` WHERE recipe_id = " . intval($recipe_id)");

    // 3. Zugehörige Einträge aus der Tabelle 'steps' löschen
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_steps` WHERE recipe_id = " . intval($recipe_id)");

    // 4. Das Rezept selbst aus der Tabelle 'recipes' löschen
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_recipes` WHERE id = " . intval($recipe_id));

    // Wenn alles erfolgreich war, Transaktion bestätigen
    $database->query("COMMIT");

    // Erfolgsmeldung und Weiterleitung zur Rezeptliste
    $admin->print_success(
        'Rezept erfolgreich gelöscht!',
        ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=list'
    );

} catch (Exception $e) {
    // Bei Fehlern Transaktion zurückrollen
    $database->query("ROLLBACK");
    $admin->print_error(
        'Fehler beim Löschen des Rezepts: ' . $e->getMessage(),
        ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=list'
    );
}


?>
