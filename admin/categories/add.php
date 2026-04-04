<?php
defined('WB_PATH') or die(header('Location: ../../../../index.php'));

// Formularverarbeitung
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$admin->checkFTAN()) {
        $admin->print_error('Ungültiges Sicherheitstoken!', ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=categories_list', false);
        return;
    }
    $name = $admin->get_post_escaped('name');
    // Die parent_id wird aus dem Formular gelesen, 0 bedeutet keine übergeordnete Kategorie
    $parent_id_from_form = intval($_POST['parent_id'] ?? 0);
    // Für die Datenbank: NULL, wenn 0 ausgewählt wurde, sonst die ID
    $target_parent_id = ($parent_id_from_form === 0) ? NULL : $parent_id_from_form;
    
    $image_path = $admin->get_post_escaped('image_path'); // Bildpfad aus dem Formular

    if (empty($name)) {
        $admin->print_error('Der Kategoriename darf nicht leer sein!', ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=categories_add', false);
        return;
    }

    // Höchste bestehende Sortierreihenfolge in der ZIEL-Kategorie ermitteln und um 1 erhöhen
    $sort_order_query_condition = ($target_parent_id === NULL) ? "parent_id IS NULL" : "parent_id = " . $target_parent_id;
    $max_sort_order_query = $database->query("SELECT MAX(sort_order) AS max_order FROM `".TABLE_PREFIX."mod_reifebuch_categories` WHERE $sort_order_query_condition");
    $max_sort_order_result = $max_sort_order_query->fetchRow();
    $new_sort_order = ($max_sort_order_result['max_order'] ?? 0) + 1;

    // Datenbank-Insert
    $insert_query = "INSERT INTO `".TABLE_PREFIX."mod_reifebuch_categories` SET "
                  . "name = '$name', "
                  . "parent_id = ".($target_parent_id ? intval($target_parent_id) : "NULL").", "
                  . "sort_order = $new_sort_order, "
                  . "image_path = ".($image_path ? "'$image_path'" : "NULL").""; // Bildpfad hier einfügen
    
    if ($database->query($insert_query)) {
        $admin->print_success('Kategorie erfolgreich hinzugefügt!', ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=categories_list');
    } else {
        $admin->print_error('Fehler beim Hinzufügen der Kategorie: ' . $database->is_error(), ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=categories_add', false);
    }
    return;
}

// Standardwerte für das Formular, falls es nicht per POST aufgerufen wurde
$name = '';
$parent_id = 0; // Standardmäßig keine übergeordnete Kategorie ausgewählt
$image_path = ''; // Standardmäßig leerer Bildpfad

// Verfügbare übergeordnete Kategorien abrufen (außer sich selbst)
// Kategorien als Baumstruktur für die Dropdown-Liste abrufen
function getCategoriesAsTreeForSelect($database, $prefix, $parent_id = NULL, $level = 0, $exclude_id = 0) {
    $categories = array();
    $where_clause = ($parent_id === NULL) ? "parent_id IS NULL" : "parent_id = " . intval($parent_id);
    
    $query = $database->query("SELECT id, name FROM `".$prefix."mod_reifebuch_categories` WHERE $where_clause AND id != ".intval($exclude_id)." ORDER BY sort_order ASC");
    if ($query->numRows() > 0) {
        while ($cat = $query->fetchRow()) {
            $cat['level'] = $level;
            $categories[] = $cat;
            // Rekursiver Aufruf für Unterkategorien
            $categories = array_merge($categories, getCategoriesAsTreeForSelect($database, $prefix, $cat['id'], $level + 1, $exclude_id));
        }
    }
    return $categories;
}
$available_parents = getCategoriesAsTreeForSelect($database, TABLE_PREFIX, NULL, 0, 0); // exclude_id ist 0, da es keine aktuelle Kategorie gibt
?>

<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/image_browser_modal.css">

<div class="sz-wrap">
    <div class="sz-stack">
        <div class="sz-card-inner">

            <div class="sz-section-title">
                <i class="fa fa-tag"></i> Neue Kategorie
            </div>

            <!-- Image-Browser-Modal (Overlay, unabhängig vom Layout) -->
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

            <form action="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_add" method="post">
                <?php echo $admin->getFTAN(); ?>

                <div class="sz-stack" style="margin-top:14px">

                    <div class="sz-field">
                        <label for="name">Kategoriename</label>
                        <div class="sz-input-wrap">
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name); ?>" required placeholder="z.B. Käse, Rohwurst, …">
                        </div>
                    </div>

                    <div class="sz-field">
                        <label for="parent_id">Übergeordnete Kategorie</label>
                        <select id="parent_id" name="parent_id">
                            <option value="0">Keine (Hauptkategorie)</option>
                            <?php
                            foreach ($available_parents as $cat) {
                                $indent   = str_repeat('&nbsp;&nbsp;&nbsp;', $cat['level']);
                                $selected = ($cat['id'] == $parent_id) ? 'selected' : '';
                                echo '<option value="' . $cat['id'] . '" ' . $selected . '>' . $indent . htmlspecialchars($cat['name']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="sz-field">
                        <label for="image_path">Kategoriebild <span class="sz-hint" style="font-size:11px">(optional)</span></label>
                        <div class="sz-img-row">
                            <div class="sz-input-wrap">
                                <input type="text" id="image_path" name="image_path" value="<?= htmlspecialchars($image_path); ?>" readonly placeholder="Kein Bild ausgewählt">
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
                                <img id="imagePreview" src="<?= htmlspecialchars($image_path); ?>">
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <button type="submit" class="sz-save-btn">
                    <i class="fa fa-floppy-o"></i> Speichern
                </button>
            </form>

            <a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_list" class="sz-back-link">
                <i class="fa fa-arrow-left"></i> Zurück zur Übersicht
            </a>

        </div>
    </div>
</div>

<script>
    const WB_URL_JS = '<?= WB_URL ?>';
</script>
<script src="<?= WB_URL ?>/modules/mod_reifebuch/admin/js/imageBrowserHandler.js"></script>
