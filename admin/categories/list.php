<?php
/**
 * ReifeBuch WBCE Module - Add Category
 * 
 * Handles creation of new categories with parent-child relationships,
 * automatic sort ordering, and image management. Provides form interface.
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

if (!defined('WB_PATH')) die(header('Location: ../../../../index.php'));

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $admin->get_post_escaped('name');
    $parent_id_from_form = intval($_POST['parent_id'] ?? 0);
    $target_parent_id = ($parent_id_from_form === 0) ? NULL : $parent_id_from_form;
    $image_path = $admin->get_post_escaped('image_path');

    if (empty($name)) {
        $admin->print_error('Der Kategoriename darf nicht leer sein!');
        exit;
    }

    // Determine highest existing sort order in target category and increment by 1
    $sort_order_query_condition = ($target_parent_id === NULL) ? "parent_id IS NULL" : "parent_id = " . $target_parent_id;
    $max_sort_order_query = $database->query("SELECT MAX(sort_order) AS max_order FROM `".TABLE_PREFIX."mod_reifebuch_categories` WHERE $sort_order_query_condition");
    $max_sort_order_result = $max_sort_order_query->fetchRow();
    $new_sort_order = ($max_sort_order_result['max_order'] ?? 0) + 1;

    // Database insert
    $insert_query = "INSERT INTO `".TABLE_PREFIX."mod_reifebuch_categories` SET "
                  . "name = '$name', "
                  . "parent_id = ".($target_parent_id ? "'$target_parent_id'" : "NULL").", "
                  . "sort_order = $new_sort_order, "
                  . "image_path = ".($image_path ? "'$image_path'" : "NULL")."";
    
    if ($database->query($insert_query)) {
        $admin->print_success('Kategorie erfolgreich hinzugefügt!', ADMIN_URL.'/admintools/tool.php?tool=mod_reifebuch&action=categories_list');
    } else {
        $admin->print_error('Fehler beim Hinzufügen der Kategorie: ' . $database->is_error());
    }
    exit;
}

// Default values for form
$name = '';
$parent_id = 0;
$image_path = '';

// Get available parent categories as tree structure for dropdown
function getCategoriesAsTreeForSelect($database, $prefix, $parent_id = NULL, $level = 0, $exclude_id = 0) {
    $categories = array();
    $where_clause = ($parent_id === NULL) ? "parent_id IS NULL" : "parent_id = " . intval($parent_id);
    
    $query = $database->query("SELECT id, name FROM `".$prefix."mod_reifebuch_categories` WHERE $where_clause AND id != ".intval($exclude_id)." ORDER BY sort_order ASC");
    if ($query->numRows() > 0) {
        while ($cat = $query->fetchRow()) {
            $cat['level'] = $level;
            $categories[] = $cat;
            $categories = array_merge($categories, getCategoriesAsTreeForSelect($database, $prefix, $cat['id'], $level + 1, $exclude_id));
        }
    }
    return $categories;
}
$available_parents = getCategoriesAsTreeForSelect($database, TABLE_PREFIX, NULL, 0, 0);
?>

<div class="category-form">
    <h2>Neue Kategorie hinzufügen</h2>
    <form action="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_add" method="post">
    <div id="imageBrowserModal">
        <div class="image-browser-modal-content">
            <span class="close-image-browser-modal" id="closeImageBrowserModal">&times;</span>
            <h2>Bilder auswählen</h2>
            <div id="imageBrowserContent">
            </div>
            <div class="image-browser-modal-footer">
                <button type="button" class="cancel-btn" id="cancelImageBrowser">Abbrechen</button>
            </div>
        </div>
    </div>
        <div class="form-group">
            <label for="name">Kategoriename:</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name); ?>" required>
            <p class="hint">Gib den Namen der Kategorie ein.</p>
        </div>

        <div class="form-group">
            <label for="parent_id">Übergeordnete Kategorie:</label>
            <select id="parent_id" name="parent_id">
                <option value="0">-- Keine übergeordnete Kategorie --</option>
                <?php
                foreach ($available_parents as $cat) {
                    $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $cat['level']);
                    $selected = ($cat['id'] == $parent_id) ? 'selected' : '';
                    echo '<option value="' . $cat['id'] . '" ' . $selected . '>' . $indent . htmlspecialchars($cat['name']) . '</option>';
                }
                ?>
            </select>
            <p class="hint">Wähle eine übergeordnete Kategorie, falls dies eine Unterkategorie ist.</p>
        </div>

        <div class="form-group">
            <label for="image_path">Kategoriebild:</label>
            <div class="image-path-input-group">
                <input type="text" id="image_path" name="image_path" value="<?= htmlspecialchars($image_path); ?>" readonly>
                <button type="button" id="browse_image_btn" class="button">Durchsuchen</button>
                <button type="button" id="remove_image_btn" class="button alt-button">Bild entfernen</button>
            </div>
            <div id="image_preview">
                <?php if (!empty($image_path)): ?>
                    <img id="imagePreview" src="<?= htmlspecialchars($image_path); ?>">
                <?php endif; ?>
            </div>
            <p class="hint">Optional: Ein Bild für diese Kategorie. Klicke auf "Durchsuchen", um ein Bild auszuwählen.</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="save-btn">Speichern</button>
            <a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_list" class="cancel-btn">Abbrechen</a>
        </div>
    </form>
</div>

<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/image_browser_modal.css">

<script>
    const WB_URL_JS = '<?= WB_URL ?>';
</script>
<script src="<?= WB_URL ?>/modules/mod_reifebuch/admin/js/imageBrowserHandler.js"></script>