<?php
defined('WB_PATH') or die(header('Location: ../../index.php'));

// Rezept-ID aus URL oder POST
$recipe_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = ($recipe_id > 0);

// Formularverarbeitung
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$admin->checkFTAN()) {
        $admin->print_error('Ungültiges Sicherheitstoken!');
        exit;
    }
    // Grunddaten sichern
    $title = $admin->get_post_escaped('title');
    $description = $admin->get_post_escaped('description');
    $prep_time = intval($_POST['prep_time']);
    $cook_time = intval($_POST['cook_time']);
    $servings = intval($_POST['servings']);
    $image_path = $admin->get_post_escaped('image_path');
    $source_url_raw = trim($_POST['source_url'] ?? '');
    $source_url = (!empty($source_url_raw) && preg_match('#^https?://#i', $source_url_raw))
        ? $database->escapeString($source_url_raw)
        : '';

    // Rezept speichern/updaten
    if ($is_edit) {
        $database->query("
            UPDATE `".TABLE_PREFIX."mod_reifebuch_recipes`
            SET title = '$title', description = '$description',
                prep_time = $prep_time, cook_time = $cook_time, servings = $servings,
                image = ".($image_path ? "'$image_path'" : "NULL").",
                source_url = ".($source_url ? "'$source_url'" : "NULL")."
            WHERE id = $recipe_id
        ");
    } else {
        $database->query("
            INSERT INTO `".TABLE_PREFIX."mod_reifebuch_recipes`
            (title, description, prep_time, cook_time, servings, source_url)
            VALUES ('$title', '$description', $prep_time, $cook_time, $servings, ".($source_url ? "'$source_url'" : "NULL").")
        ");
        if ($database->is_error()) {
            $admin->print_error('Datenbankfehler beim Anlegen des Rezepts: ' . $database->get_error());
            return;
        }
        $recipe_id = $database->getLastInsertId(); // ID des neuen Rezepts für Kategorien, Zutaten, Schritte
    }

    // Kategorien speichern/aktualisieren
    $selected_category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_recipe_categories` WHERE recipe_id = $recipe_id");
    if ($selected_category_id > 0) {
        $database->query("INSERT INTO `".TABLE_PREFIX."mod_reifebuch_recipe_categories` (recipe_id, category_id) VALUES ($recipe_id, $selected_category_id)");
    }


    // --- Start: Zutaten speichern/aktualisieren ---
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_recipe_ingredients` WHERE recipe_id = $recipe_id");
    if (isset($_POST['ingredients']) && is_array($_POST['ingredients'])) {
        foreach ($_POST['ingredients'] as $ingredient_data) {
            // Sicherstellen, dass die Daten als Strings behandelt und dann escaped werden
            $amount_str = trim($ingredient_data['amount']); // Behalte als String für leere Prüfung
            $amount = floatval($amount_str);
            $unit = $database->escapeString(trim($ingredient_data['unit']));
            $ingredient_name = $database->escapeString(trim($ingredient_data['name']));
            $notes = $database->escapeString(trim($ingredient_data['notes']));

            // Überspringe, wenn der Zutatenname leer ist.
            // Die Menge kann 0 sein, wenn z.B. "eine Prise" oder "nach Geschmack" gemeint ist
            // oder wenn die Einheit nicht numerisch ist (z.B. "eine Zehe Knoblauch")
            if (empty($ingredient_name)) {
                continue;
            }

            // Prüfen, ob Zutat bereits in der allgemeinen Zutatenliste existiert
            $result = $database->query("SELECT id FROM `".TABLE_PREFIX."mod_reifebuch_ingredients` WHERE name = '$ingredient_name'");
            if ($result->numRows() > 0) {
                $ing_row = $result->fetchRow();
                $ingredient_id = $ing_row['id'];
            } else {
                // Zutat existiert nicht, neu anlegen (Standard-unit_type 'pieces')
                $database->query("INSERT INTO `".TABLE_PREFIX."mod_reifebuch_ingredients` (name, unit_type) VALUES ('$ingredient_name', 'pieces')");
                $ingredient_id = $database->getLastInsertId();
            }

            // Zutat zum Rezept hinzufügen
            $database->query("
                INSERT INTO `".TABLE_PREFIX."mod_reifebuch_recipe_ingredients`
                (recipe_id, ingredient_id, amount, unit, notes)
                VALUES ($recipe_id, $ingredient_id, $amount, '$unit', '$notes')
            ");
        }
    }
    // --- Ende: Zutaten speichern/aktualisieren ---

    // --- Start: Schritte speichern/aktualisieren ---
    $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_steps` WHERE recipe_id = $recipe_id");
    if (isset($_POST['steps']) && is_array($_POST['steps'])) {
        $step_order = 1;
        foreach ($_POST['steps'] as $instruction) {
            $instruction = $database->escapeString(trim($instruction));
            if (!empty($instruction)) { // Nur speichern, wenn die Anweisung nicht leer ist
                $database->query("
                    INSERT INTO `".TABLE_PREFIX."mod_reifebuch_steps`
                    (recipe_id, step_order, instruction)
                    VALUES ($recipe_id, $step_order, '$instruction')
                ");
                $step_order++;
            }
        }
    }
        //--- Start: Reifeprogramm speichern ---
        
    // Zuerst prüfen, ob das Reifeprogramm-Feature überhaupt aktiv ist
    $ripening_feature_enabled_on_post = false;
    $query_setting_post = $database->query("SELECT `value` FROM `".TABLE_PREFIX."mod_reifebuch_settings` WHERE `name` = 'enable_ripening_feature'");
    if ($query_setting_post->numRows() > 0) {
        $row_setting_post = $query_setting_post->fetchRow();
        if ($row_setting_post['value'] === 'active') {
            $ripening_feature_enabled_on_post = true;
        }
    }

    if ($ripening_feature_enabled_on_post) {
        $enable_ripening_program = isset($_POST['reifebuch_enable_ripening_program']) && $_POST['reifebuch_enable_ripening_program'] == '1';
        $ripening_program_id = isset($_POST['reifebuch_ripening_program_id']) ? intval($_POST['reifebuch_ripening_program_id']) : 0;
        $ripening_program_name = $admin->get_post_escaped('reifebuch_ripening_program_name');
        $ripening_program_description = $admin->get_post_escaped('reifebuch_ripening_program_description');

        if ($enable_ripening_program) {
            // Reifeprogramm speichern oder aktualisieren
            if ($ripening_program_id == 0) {
                // Neues Reifeprogramm einfügen
                $database->query("
                    INSERT INTO `".TABLE_PREFIX."mod_reifebuch_ripening_programs`
                    (`recipe_id`, `name`, `description`, `created_at`)
                    VALUES (" . intval($recipe_id) . ", '$ripening_program_name', '$ripening_program_description', NOW())
                ");
                if ($database->is_error()) {
                    $admin->print_error($database->get_error(), ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&section_id='.$section_id);
                    exit();
                }
                $ripening_program_id = $database->getLastInsertId(); // Die ID des neu erstellten Programms holen
            } else {
                // Bestehendes Reifeprogramm aktualisieren
                $database->query("
                    UPDATE `".TABLE_PREFIX."mod_reifebuch_ripening_programs`
                    SET `name` = '$ripening_program_name', `description` = '$ripening_program_description'
                    WHERE `id` = " . intval($ripening_program_id) . " AND `recipe_id` = " . intval($recipe_id) . "
                ");
                if ($database->is_error()) {
                    $admin->print_error($database->get_error(), ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&section_id='.$section_id);
                    exit();
                }
            }

            // Bestehende Reifungsschritte für dieses Programm löschen
            $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_ripening_steps` WHERE `program_id` = " . intval($ripening_program_id));
            if ($database->is_error()) {
                $admin->print_error($database->get_error(), ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&section_id='.$section_id);
                exit();
            }

             // NEU: Definition der erlaubten Modi VOR der Schleife
            $allowed_modes = [1, 2]; // Die aktuell erlaubten Modus-IDs

           // Neue Reifungsschritte einfügen
            if (isset($_POST['reifebuch_step_duration']) && is_array($_POST['reifebuch_step_duration'])) {
                foreach ($_POST['reifebuch_step_duration'] as $index => $duration_h) {
                    $step_order = $index + 1; // Schrittreihenfolge basierend auf Array-Index
                    $target_temp = isset($_POST['reifebuch_step_temp'][$index]) ? floatval($_POST['reifebuch_step_temp'][$index]) : 0.0;
                    $target_humidity = isset($_POST['reifebuch_step_humidity'][$index]) ? intval($_POST['reifebuch_step_humidity'][$index]) : 0;
                    
                    $raw_mode_id = isset($_POST['reifebuch_step_mode_id'][$index]) ? intval($_POST['reifebuch_step_mode_id'][$index]) : 0;
                    if (in_array($raw_mode_id, $allowed_modes)) {
                        $mode_id = $raw_mode_id;
                    } else {
                        // Hier setzen wir es auf den Standardwert 1 bei falscher Eingabe
                        $mode_id = 1; 
                    }

					$notes = isset($_POST['reifebuch_step_notes'][$index]) ? $database->escapeString($_POST['reifebuch_step_notes'][$index]) : '';
                    // Sicherstellen, dass Dauer numerisch ist
                    $duration_h = floatval($duration_h);

                    $database->query("
                        INSERT INTO `".TABLE_PREFIX."mod_reifebuch_ripening_steps`
                        (`program_id`, `step_order`, `duration_h`, `target_temp`, `target_humidity`, `mode_id`, `notes`)
                        VALUES (
                            " . intval($ripening_program_id) . ",
                            " . intval($step_order) . ",
                            " . floatval($duration_h) . ",
                            " . floatval($target_temp) . ",
                            " . floatval($target_humidity) . ",
                            " . intval($mode_id) . ",
                            '$notes'
                        )
                    ");
                    if ($database->is_error()) {
                        $admin->print_error($database->get_error(), ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&section_id='.$section_id);
                        exit();
                    }
                }
            }
        } else {
            // Checkbox wurde NICHT gesetzt, aber es existiert eventuell schon ein Programm
            // In diesem Fall, das Reifeprogramm und seine Schritte löschen
            if ($ripening_program_id > 0) {
                // Zuerst die Schritte löschen
                $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_ripening_steps` WHERE `program_id` = " . intval($ripening_program_id));
                if ($database->is_error()) {
                    $admin->print_error($database->get_error(), ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&section_id='.$section_id);
                    exit();
                }
                // Dann das Programm löschen
                $database->query("DELETE FROM `".TABLE_PREFIX."mod_reifebuch_ripening_programs` WHERE `id` = " . intval($ripening_program_id));
                if ($database->is_error()) {
                    $admin->print_error($database->get_error(), ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&section_id='.$section_id);
                    exit();
                }
            }
        }
    }

    // --- Ende: Reifeprogramm speichern ---

    // --- Ende: Schritte speichern/aktualisieren ---

    // Bestimme, wohin umgeleitet werden soll
    $redirect_url = ADMIN_URL.'/pages/modify.php?page_id=' . $_GET['page_id'] . '&module=mod_reifebuch&action=list'; // Standard: Zurück zur Liste

    // Wenn der "Speichern"-Button (save_only) geklickt wurde
    if (isset($_POST['save_only'])) {
        // Umleiten zurück zur aktuellen Bearbeitungsseite
        $redirect_url = ADMIN_URL.'/pages/modify.php?page_id='.$_GET['page_id'].'&module=mod_reifebuch&action=edit&id='.$recipe_id;
    }


    $admin->print_success(
        ($is_edit ? 'Rezept aktualisiert!' : 'Rezept erstellt!'),
        $redirect_url
    );
    return;
} // Ende des if ($_SERVER['REQUEST_METHOD'] == 'POST') Blocks


// Aktuelle Rezeptdaten laden (für Bearbeitung)
$recipe = [];
$assigned_categories = [];
$assigned_category_id = null;
$assigned_ingredients = [];
$assigned_steps = [];

if ($is_edit) {
    $result = $database->query("SELECT * FROM `".TABLE_PREFIX."mod_reifebuch_recipes` WHERE id = $recipe_id");
    if ($result->numRows() > 0) {
        $recipe = $result->fetchRow();
        $image_path = $recipe['image']      ?? '';
        $source_url = $recipe['source_url'] ?? '';
    } else {
        $admin->print_error('Rezept nicht gefunden!');
        exit;
    }

    // Zugewiesene Kategorien laden
    $cat_result = $database->query("SELECT category_id FROM `".TABLE_PREFIX."mod_reifebuch_recipe_categories` WHERE recipe_id = $recipe_id");
    while($row = $cat_result->fetchRow()) {
        $assigned_categories[] = $row['category_id'];
    }
    if (!empty($assigned_categories)) {
        $assigned_category_id = $assigned_categories[0];
    }

    // Zugewiesene Zutaten laden
    $ing_result = $database->query("
        SELECT ri.amount, ri.unit, ri.notes, i.name as ingredient_name, i.id as ingredient_id
        FROM `".TABLE_PREFIX."mod_reifebuch_recipe_ingredients` ri
        JOIN `".TABLE_PREFIX."mod_reifebuch_ingredients` i ON ri.ingredient_id = i.id
        WHERE ri.recipe_id = $recipe_id
        ORDER BY ri.id ASC
    ");
    while($row = $ing_result->fetchRow()) {
        $assigned_ingredients[] = $row;
    }

    // Zugewiesene Schritte laden
    $step_result = $database->query("
        SELECT instruction
        FROM `".TABLE_PREFIX."mod_reifebuch_steps`
        WHERE recipe_id = $recipe_id
        ORDER BY step_order ASC
    ");
    while($row = $step_result->fetchRow()) {
        $assigned_steps[] = $row['instruction'];
    }
}

// Alle Kategorien hierarchisch laden und organisieren für das Dropdown
$categories_flat = [];
$all_categories_result_for_tree = $database->query("SELECT id, name, parent_id FROM `".TABLE_PREFIX."mod_reifebuch_categories` ORDER BY sort_order ASC, name ASC");


while ($cat = $all_categories_result_for_tree->fetchRow()) {
    $categories_flat[$cat['id']] = $cat;
}

$categories_hierarchical = [];
foreach ($categories_flat as $cat_id => $cat_data) {
    if (empty($cat_data['parent_id'])) {
        $categories_hierarchical[$cat_id] = [
            'name' => $cat_data['name'],
            'subcategories' => []
        ];
    }
}

foreach ($categories_flat as $cat_id => $cat_data) {
    if (!empty($cat_data['parent_id']) && isset($categories_hierarchical[$cat_data['parent_id']])) {
        $categories_hierarchical[$cat_data['parent_id']]['subcategories'][] = $cat_data;
    }
}


// Alle bekannten Einheiten für die Datalist laden
$known_units = [];
$units_result = $database->query("SELECT unit_name FROM `".TABLE_PREFIX."mod_reifebuch_units` ORDER BY unit_name ASC");
if ($units_result) {
    while($row = $units_result->fetchRow()) {
        $known_units[] = $row['unit_name'];
    }
}
// NEU: Initialisierung der Reifungsprogramm-Variablen
$ripening_program = [
    'program_id' => 0,
    'name' => '',
    'description' => '',
    'steps' => [] // Array von Reifungsschritten
];
$ripening_feature_enabled = false;
$ripening_program_linked_to_recipe = false; // Flag, ob ein Reifeprogramm mit diesem Rezept verknüpft ist


// NEU: Prüfung, ob Reifeprogramm-Funktion aktiviert ist
$query_setting = $database->query("SELECT `value` FROM `".TABLE_PREFIX."mod_reifebuch_settings` WHERE `name` = 'enable_ripening_feature'");
if ($query_setting->numRows() > 0) {
    $row_setting = $query_setting->fetchRow();
    if ($row_setting['value'] === 'active') { // Überprüfe den Wert der Einstellung
        $ripening_feature_enabled = true;
    }
}

// NEU: Wenn das Reifeprogramm-Feature aktiv ist und wir ein bestehendes Rezept bearbeiten
if ($ripening_feature_enabled && $recipe_id > 0) {
    // 2. NEU: Laden bestehender Reifungsprogramm-Daten
    $query_program = $database->query("SELECT id, name, description FROM `".TABLE_PREFIX."mod_reifebuch_ripening_programs` WHERE `recipe_id` = " . intval($recipe_id));
    if ($query_program->numRows() > 0) {
        $ripening_program_data = $query_program->fetchRow();
        $ripening_program['program_id'] = $ripening_program_data['id'];
        $ripening_program['name'] = $ripening_program_data['name'];
        $ripening_program['description'] = $ripening_program_data['description'];
        $ripening_program_linked_to_recipe = true;

        // Schritte des Reifeprogramms laden
        $query_steps = $database->query("SELECT step_order, duration_h, target_temp, target_humidity, mode_id, notes FROM `".TABLE_PREFIX."mod_reifebuch_ripening_steps` WHERE `program_id` = '".$ripening_program['program_id']."' ORDER BY step_order ASC");
        if ($query_steps->numRows() > 0) {
            while ($step_row = $query_steps->fetchRow()) {
                // NEU: Formatierung der Werte vor der Übergabe an JavaScript
                $step_row['target_temp'] = number_format((float)$step_row['target_temp'], 1, '.', ''); // Eine Nachkommastelle
                $step_row['target_humidity'] = number_format((float)$step_row['target_humidity'], 0, '.', ''); // Keine Nachkommastelle

                $ripening_program['steps'][] = $step_row;
            }
        }
    }
}
?>
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/image_browser_modal.css">
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/edit_recipe_styles.css">

<!-- Image-Browser-Modal -->
<div id="imageBrowserModal">
    <div class="image-browser-modal-content">
        <span class="close-image-browser-modal" id="closeImageBrowserModal">&times;</span>
        <h2>Bilder auswählen</h2>
        <div id="imageBrowserContent"></div>
        <div class="image-browser-modal-footer">
            <button type="button" class="cancel-btn" id="cancelImageBrowser">Abbrechen</button>
        </div>
    </div>
</div>

<div class="sz-wrap">
    <form method="post" action="">
        <?php echo $admin->getFTAN(); ?>
        <input type="hidden" name="recipe_id" value="<?= $recipe_id ?>">

        <div class="sz-stack">

            <!-- Allgemeine Informationen -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-info-circle"></i>
                    <?= $is_edit ? 'Rezept bearbeiten' : 'Neues Rezept hinzufügen' ?>
                </div>
                <div class="sz-stack" style="margin-top:14px">
                    <div class="sz-field">
                        <label for="title">Titel</label>
                        <div class="sz-input-wrap">
                            <input type="text" id="title" name="title" value="<?= htmlspecialchars($recipe['title'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="sz-field">
                        <label for="description">Beschreibung</label>
                        <div class="sz-input-wrap">
                            <textarea id="description" name="description" rows="4"><?= htmlspecialchars($recipe['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="sz-field">
                        <label for="source_url">Quelle (URL) <span class="sz-hint" style="font-size:11px">(optional)</span></label>
                        <div class="sz-input-wrap">
                            <input type="url" id="source_url" name="source_url"
                                   value="<?= htmlspecialchars($source_url ?? '') ?>"
                                   placeholder="https://…">
                        </div>
                    </div>
                    <div class="rb-form-row">
                        <div class="sz-field">
                            <label for="prep_time">Vorbereitung (Min.)</label>
                            <div class="sz-input-wrap">
                                <input type="number" id="prep_time" name="prep_time" value="<?= $recipe['prep_time'] ?? 0 ?>">
                            </div>
                        </div>
                        <div class="sz-field">
                            <label for="cook_time">Koch-/Garzeit (Min.)</label>
                            <div class="sz-input-wrap">
                                <input type="number" id="cook_time" name="cook_time" value="<?= $recipe['cook_time'] ?? 0 ?>">
                            </div>
                        </div>
                        <div class="sz-field">
                            <label for="servings">Portionen</label>
                            <div class="sz-input-wrap">
                                <input type="number" id="servings" name="servings" value="<?= $recipe['servings'] ?? 4 ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rezeptbild -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-picture-o"></i> Rezeptbild
                </div>
                <div class="sz-field" style="margin-top:14px">
                    <label for="image_path">Bild <span class="sz-hint" style="font-size:11px">(optional)</span></label>
                    <div class="sz-img-row">
                        <div class="sz-input-wrap">
                            <input type="text" id="image_path" name="image_path" value="<?= htmlspecialchars($image_path ?? '') ?>" readonly placeholder="Kein Bild ausgewählt">
                        </div>
                        <button type="button" id="browse_image_btn" class="sz-img-btn">
                            <i class="fa fa-folder-open-o"></i> Durchsuchen
                        </button>
                        <button type="button" id="remove_image_btn" class="sz-img-btn sz-img-btn-remove">
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                    <div id="image_preview">
                        <?php if (!empty($image_path)): ?>
                            <img id="imagePreview" src="<?= htmlspecialchars($image_path) ?>">
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Kategorie -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-tag"></i> Kategorie
                </div>
                <div class="sz-field" style="margin-top:14px">
                    <label for="category_id">Kategorie auswählen</label>
                    <select name="category_id" id="category_id" required>
                        <option value="">Bitte eine Kategorie auswählen</option>
                        <?php foreach ($categories_hierarchical as $main_cat_id => $main_cat_data): ?>
                            <?php if (empty($main_cat_data['subcategories'])): ?>
                                <option value="<?= htmlspecialchars($main_cat_id) ?>"
                                        <?= ($assigned_category_id == $main_cat_id) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($main_cat_data['name']) ?>
                                </option>
                            <?php else: ?>
                            <optgroup label="<?= htmlspecialchars($main_cat_data['name']) ?>">
                                <?php foreach ($main_cat_data['subcategories'] as $sub_cat): ?>
                                    <option value="<?= htmlspecialchars($sub_cat['id']) ?>"
                                            <?= ($assigned_category_id == $sub_cat['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sub_cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Zutaten -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-list-ul"></i> Zutaten
                </div>
                <div id="ingredients-container" style="margin-top:14px">
                    <?php if (!empty($assigned_ingredients)): ?>
                        <?php foreach ($assigned_ingredients as $index => $ingredient): ?>
                            <div class="ingredient-item">
                                <div class="form-row">
                                    <div class="form-group" style="flex: 0 0 15%;">
                                        <label>Menge</label>
                                        <input type="number" step="0.01" name="ingredients[<?= $index ?>][amount]" value="<?= htmlspecialchars($ingredient['amount']) ?>">
                                    </div>
                                    <div class="form-group" style="flex: 0 0 15%;">
                                        <label>Einheit</label>
                                        <input type="text" list="unit-suggestions" name="ingredients[<?= $index ?>][unit]" value="<?= htmlspecialchars($ingredient['unit']) ?>" placeholder="g, ml, Stück …">
                                    </div>
                                    <div class="form-group" style="flex: 1;">
                                        <label>Zutat</label>
                                        <input type="text" name="ingredients[<?= $index ?>][name]" value="<?= htmlspecialchars($ingredient['ingredient_name']) ?>" required>
                                    </div>
                                    <div class="form-group" style="flex: 1;">
                                        <label>Notizen</label>
                                        <input type="text" name="ingredients[<?= $index ?>][notes]" value="<?= htmlspecialchars($ingredient['notes']) ?>">
                                    </div>
                                    <div class="form-group remove-button-group">
                                        <button type="button" class="remove-item-btn"><i class="fa fa-times"></i></button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" id="add-ingredient-btn" class="rb-add-btn">
                    <i class="fa fa-plus"></i> Zutat hinzufügen
                </button>
            </div>

            <datalist id="unit-suggestions">
                <?php foreach ($known_units as $unit): ?>
                    <option value="<?= htmlspecialchars($unit) ?>">
                <?php endforeach; ?>
            </datalist>
            <datalist id="reifebuch-mode-suggestions">
                <option value="1">Vollregelung</option>
                <option value="2">nur Temperatur</option>
            </datalist>

            <!-- Zubereitungsschritte -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-list-ol"></i> Zubereitungsschritte
                </div>
                <div id="steps-container" style="margin-top:14px">
                    <?php if (!empty($assigned_steps)): ?>
                        <?php foreach ($assigned_steps as $index => $step): ?>
                            <div class="step-item">
                                <div class="form-group">
                                    <label>Schritt <?= $index + 1 ?></label>
                                    <textarea name="steps[<?= $index ?>]" rows="3"><?= htmlspecialchars($step) ?></textarea>
                                </div>
                                <div class="form-group remove-button-group">
                                    <button type="button" class="remove-item-btn"><i class="fa fa-times"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" id="add-step-btn" class="rb-add-btn">
                    <i class="fa fa-plus"></i> Schritt hinzufügen
                </button>
            </div>

            <!-- Reifeprogramm -->
            <?php if ($ripening_feature_enabled): ?>
            <div class="sz-card-inner rb-ripening-card">
                <div class="reifebuch-ripening-section">
                    <h3 class="reifebuch-accordion-header">
                        <input type="checkbox" id="reifebuch-enableRipeningProgram" name="reifebuch_enable_ripening_program" value="1"
                               <?php if ($ripening_program_linked_to_recipe) echo 'checked="checked"'; ?>>
                        <label for="reifebuch-enableRipeningProgram">Reifeprogramm verknüpfen</label>
                        <span class="reifebuch-accordion-icon"></span>
                    </h3>
                    <div id="reifebuch-ripeningProgramDetails" class="reifebuch-accordion-content"
                         <?php if (!$ripening_program_linked_to_recipe) echo 'style="display:none"'; ?>>
                        <input type="hidden" id="reifebuch-ripeningProgramId" name="reifebuch_ripening_program_id" value="<?= $ripening_program['program_id'] ?>">
                        <div class="reifebuch-form-group">
                            <label for="reifebuch-ripeningProgramName">Name des Reifeprogramms</label>
                            <input type="text" id="reifebuch-ripeningProgramName" name="reifebuch_ripening_program_name" value="<?= htmlspecialchars($ripening_program['name']) ?>">
                        </div>
                        <div class="reifebuch-form-group">
                            <label for="reifebuch-ripeningProgramDescription">Beschreibung</label>
                            <textarea id="reifebuch-ripeningProgramDescription" name="reifebuch_ripening_program_description" rows="4"><?= htmlspecialchars($ripening_program['description']) ?></textarea>
                        </div>
                        <h4>Reifungsschritte</h4>
                        <div id="reifebuch-ripeningProgramStepsList"></div>
                        <button type="button" id="reifebuch-addRipeningStepBtn" class="rb-add-btn">
                            <i class="fa fa-plus"></i> Schritt hinzufügen
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Aktionen -->
            <div class="rb-form-actions">
                <button type="submit" name="save_only" class="sz-save-btn">
                    <i class="fa fa-floppy-o"></i> Speichern
                </button>
                <button type="submit" name="save_and_back" class="sz-save-btn rb-btn-secondary">
                    <i class="fa fa-check"></i> Speichern + zurück
                </button>
            </div>
            <a href="<?= ADMIN_URL.'/pages/modify.php?page_id='.intval($_GET['page_id']).'&module=mod_reifebuch' ?>" class="sz-back-link">
                <i class="fa fa-arrow-left"></i> Abbrechen
            </a>

        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Zutaten-Logik ---
    const ingredientsContainer = document.getElementById('ingredients-container');
    const addIngredientBtn = document.getElementById('add-ingredient-btn');

    function addIngredientField() {
        const index = ingredientsContainer.children.length;
        const div = document.createElement('div');
        div.classList.add('ingredient-item');
        div.innerHTML = `
            <div class="form-row">
                <div class="form-group" style="flex: 0 0 15%;">
                    <label>Menge</label>
                    <input type="number" step="0.01" name="ingredients[${index}][amount]" value="">
                </div>
                <div class="form-group" style="flex: 0 0 15%;">
                    <label>Einheit</label>
                    <input type="text" list="unit-suggestions" name="ingredients[${index}][unit]" value="" placeholder="g, ml, Stück …">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label>Zutat</label>
                    <input type="text" name="ingredients[${index}][name]" value="" required>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label>Notizen</label>
                    <input type="text" name="ingredients[${index}][notes]" value="">
                </div>
                <div class="form-group remove-button-group">
                    <button type="button" class="remove-item-btn"><i class="fa fa-times"></i></button>
                </div>
            </div>
        `;
        ingredientsContainer.appendChild(div);
    }

    if (ingredientsContainer.children.length === 0) {
        addIngredientField();
    }

    if (addIngredientBtn) {
        addIngredientBtn.addEventListener('click', addIngredientField);
    }

    ingredientsContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item-btn') || e.target.closest('.remove-item-btn')) {
            const itemToRemove = e.target.closest('.ingredient-item');
            if (ingredientsContainer.children.length > 1) {
                itemToRemove.remove();
                updateFieldNames(ingredientsContainer, 'ingredients', '.ingredient-item');
            } else if (ingredientsContainer.children.length === 1) {
                itemToRemove.querySelectorAll('input').forEach(input => input.value = '');
            }
        }
    });

    // --- Schritte-Logik ---
    const stepsContainer = document.getElementById('steps-container');
    const addStepBtn = document.getElementById('add-step-btn');

    function addStepField() {
        const index = stepsContainer.children.length;
        const div = document.createElement('div');
        div.classList.add('step-item');
        div.innerHTML = `
            <div class="form-group">
                <label>Schritt ${index + 1}</label>
                <textarea name="steps[${index}]" rows="3"></textarea>
            </div>
            <div class="form-group remove-button-group">
                <button type="button" class="remove-item-btn"><i class="fa fa-times"></i></button>
            </div>
        `;
        stepsContainer.appendChild(div);
    }

    if (stepsContainer.children.length === 0) {
        addStepField();
    }

    if (addStepBtn) {
        addStepBtn.addEventListener('click', addStepField);
    }

    stepsContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item-btn') || e.target.closest('.remove-item-btn')) {
            const itemToRemove = e.target.closest('.step-item');
            if (stepsContainer.children.length > 1) {
                itemToRemove.remove();
                updateFieldNames(stepsContainer, 'steps', '.step-item');
            } else if (stepsContainer.children.length === 1) {
                itemToRemove.querySelector('textarea').value = '';
            }
        }
    });

    function updateFieldNames(container, baseName, selector) {
        const items = container.querySelectorAll(selector);
        items.forEach((item, index) => {
            if (baseName === 'ingredients') {
                item.querySelector('input[name*="[amount]"]').name = `ingredients[${index}][amount]`;
                item.querySelector('input[name*="[unit]"]').name = `ingredients[${index}][unit]`;
                item.querySelector('input[name*="[name]"]').name = `ingredients[${index}][name]`;
                item.querySelector('input[name*="[notes]"]').name = `ingredients[${index}][notes]`;
            } else if (baseName === 'steps') {
                const label = item.querySelector('label');
                if (label) label.textContent = `Schritt ${index + 1}`;
                const textarea = item.querySelector('textarea');
                if (textarea) textarea.name = `steps[${index}]`;
            }
        });
    }
});
</script>

<script>
    const WB_URL_JS = '<?= WB_URL ?>';
    const reifebuch_initial_ripening_steps = <?php echo json_encode($ripening_program['steps']); ?>;
</script>
<script src="<?= WB_URL ?>/modules/mod_reifebuch/admin/js/imageBrowserHandler.js"></script>
<script src="<?= WB_URL ?>/modules/mod_reifebuch/admin/js/reifebuch_edit_ripening.js"></script>
