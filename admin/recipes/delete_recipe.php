<?php
// Sicherstellen, dass die Datei innerhalb von WBCE aufgerufen wird
defined('WB_PATH') or die(header('Location: ../../index.php'));

// Wird aus modify.php eingebunden: $admin, $database und $page_id sind vorhanden.
$page_id  = intval($page_id ?? ($_GET['page_id'] ?? 0));
$list_url = ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=list';

// Rezept-ID nur über einen einmaligen IDKEY aus der Rezeptliste (Schutz vor CSRF)
$recipe_id = intval($admin->checkIDKEY('id', 0, 'GET', false, 'reifebuch_recipe'));
if ($recipe_id <= 0) {
    $admin->print_error('Ungültige oder abgelaufene Rezept-ID!', $list_url, false);
    return;
}

$tp = TABLE_PREFIX;
$database->query("START TRANSACTION");

$statements = [
    "DELETE FROM `{$tp}mod_reifebuch_recipe_categories` WHERE recipe_id = $recipe_id",
    // Einträge der Stammdatentabelle 'mod_reifebuch_ingredients' bleiben bewusst erhalten
    "DELETE FROM `{$tp}mod_reifebuch_recipe_ingredients` WHERE recipe_id = $recipe_id",
    "DELETE FROM `{$tp}mod_reifebuch_steps` WHERE recipe_id = $recipe_id",
    "DELETE s FROM `{$tp}mod_reifebuch_ripening_steps` s
        JOIN `{$tp}mod_reifebuch_ripening_programs` p ON p.id = s.program_id
        WHERE p.recipe_id = $recipe_id",
    "DELETE FROM `{$tp}mod_reifebuch_ripening_programs` WHERE recipe_id = $recipe_id",
    "DELETE FROM `{$tp}mod_reifebuch_recipes` WHERE id = $recipe_id",
];

$error = '';
foreach ($statements as $sql) {
    $database->query($sql);
    if ($database->is_error()) {
        $error = $database->get_error();
        break;
    }
}

if ($error !== '') {
    $database->query("ROLLBACK");
    $admin->print_error('Fehler beim Löschen des Rezepts: ' . htmlspecialchars($error), $list_url, false);
    return;
}

$database->query("COMMIT");
$admin->print_success('Rezept erfolgreich gelöscht!', $list_url);
