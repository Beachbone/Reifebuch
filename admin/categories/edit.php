<?php
/**
 * ReifeBuch WBCE Module - Edit Category
 * 
 * Handles category editing with advanced sort order management, parent-child
 * relationship validation, and image management. Prevents circular references.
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

defined('WB_PATH') or die(header('Location: ../../../../index.php'));

// Validate category ID
$category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($category_id < 1) die('Ungültige Kategorie-ID');

// Load category data before POST processing to have old values
$category_data_before_post = $database->query("SELECT parent_id, sort_order FROM `".TABLE_PREFIX."mod_reifebuch_categories` WHERE id = $category_id")->fetchRow();
if (!$category_data_before_post) {
    $admin->print_error('Kategorie nicht gefunden!');
    exit;
}
$old_parent_id_db = $category_data_before_post['parent_id'];
$old_sort_order = $category_data_before_post['sort_order'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$admin->checkFTAN()) {
        $admin->print_error('Ungültiges Sicherheitstoken!');
        exit;
    }
    $name = $admin->get_post_escaped('name');
    $new_parent_id_from_form = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : 0;
    $new_sort_order = intval($_POST['sort_order']);
    $image_path = $admin->get_post_escaped('image_path');

    $new_target_parent_id_db = ($new_parent_id_from_form === 0) ? NULL : $new_parent_id_from_form;

    // Prevent circular references
    if ($new_target_parent_id_db !== NULL && $new_target_parent_id_db == $category_id) {
        $admin->print_error('Eine Kategorie kann nicht sich selbst übergeordnet sein!');
        exit;
    }

    if (empty($name)) {
        $admin->print_error('Der Kategoriename darf nicht leer sein!');
        exit;
    }

    // Gap checking and correction for new sort_order
    $new_group_condition_for_max = ($new_target_parent_id_db === NULL) ? "parent_id IS NULL" : "parent_id = " . $new_target_parent_id_db;
    
    $max_order_in_new_group_query = $database->query("
        SELECT MAX(sort_order) AS max_order FROM `".TABLE_PREFIX."mod_reifebuch_categories`
        WHERE $new_group_condition_for_max
        AND id != $category_id 
    ");
    $max_order_result = $max_order_in_new_group_query->fetchRow();
    $max_existing_order_in_new_group = ($max_order_result['max_order'] !== null) ? $max_order_result['max_order'] : 0;

    // Ensure new sort_order is at least 1
    if ($new_sort_order < 1) {
        $new_sort_order = 1;
    }
    // Correct sort_order if it would create a gap or is too high
    if ($new_sort_order > ($max_existing_order_in_new_group + 1)) {
        $new_sort_order = $max_existing_order_in_new_group + 1;
    }

    // Check if parent_id or sort_order changed
    $parent_changed = ($new_target_parent_id_db != $old_parent_id_db);
    $sort_order_changed_value = ($new_sort_order != $old_sort_order);

    // Check if new sort_order is already occupied in new group
    $is_new_sort_order_occupied = false;
    $check_collision_query = $database->query("
        SELECT COUNT(*) AS count
        FROM `".TABLE_PREFIX."mod_reifebuch_categories`
        WHERE $new_group_condition_for_max AND sort_order = $new_sort_order AND id != $category_id
    ");
    $collision_result = $check_collision_query->fetchRow();
    if ($collision_result['count'] > 0) {
        $is_new_sort_order_occupied = true;
    }

    // Determine if shifting in new group is needed
    $should_shift_in_new_group = $parent_changed || ($sort_order_changed_value && $is_new_sort_order_occupied);

    if ($should_shift_in_new_group) {
        // Shift categories in new group: increase sort_order by 1 for all >= new_sort_order
        $database->query("
            UPDATE `".TABLE_PREFIX."mod_reifebuch_categories`
            SET sort_order = sort_order + 1
            WHERE $new_group_condition_for_max
            AND sort_order >= $new_sort_order
            AND id != $category_id
        ");
    }

    // Shift in old group if parent changed
    if ($parent_changed) {
        $old_group_condition = ($old_parent_id_db === NULL) ? "parent_id IS NULL" : "parent_id = " . $old_parent_id_db;
        $database->query("
            UPDATE `".TABLE_PREFIX."mod_reifebuch_categories`
            SET sort_order = sort_order - 1
            WHERE $old_group_condition
            AND sort_order > $old_sort_order
            AND id != $category_id
        ");
    }

    // Final update of category
    $database->query("
        UPDATE `".TABLE_PREFIX."mod_reifebuch_categories`
        SET name = '$name',
            parent_id = ".($new_target_parent_id_db !== NULL ? intval($new_target_parent_id_db) : 'NULL').",
            sort_order = $new_sort_order,
            image_path = ".($image_path ? "'$image_path'" : "NULL")."
        WHERE id = $category_id
    ");

    $admin->print_success('Kategorie aktualisiert!', ADMIN_URL.'/admintools/tool.php?tool=mod_reifebuch&action=categories_list');
    exit;
}

// Load category data for form display
$category = $database->query("SELECT id, name, parent_id, sort_order, image_path FROM `".TABLE_PREFIX."mod_reifebuch_categories` WHERE id = $category_id")->fetchRow();
if (!$category) {
    $admin->print_error('Kategorie nicht gefunden!');
    exit;
}

// Initialize form variables
$name = htmlspecialchars($category['name']);
$parent_id = $category['parent_id'];
$sort_order = $category['sort_order'];
$image_path = htmlspecialchars($category['image_path'] ?? '');

// Load all categories for hierarchy
$all_categories_for_hierarchy = [];
$result_hierarchy = $database->query("SELECT id, name, parent_id FROM `".TABLE_PREFIX."mod_reifebuch_categories`");
while($row = $result_hierarchy->fetchRow()){
    $all_categories_for_hierarchy[] = $row;
}

// Function to find all children of a category recursively
function getChildrenIds($categoryId, $categories) {
    $children = [];
    foreach ($categories as $cat) {
        if ($cat['parent_id'] == $categoryId) {
            $children[] = $cat['id'];
            $children = array_merge($children, getChildrenIds($cat['id'], $categories));
        }
    }
    return $children;
}

$excluded_ids = [$category_id];
$excluded_ids = array_merge($excluded_ids, getChildrenIds($category_id, $all_categories_for_hierarchy)); 

// Load parent categories for dropdown (only main categories to allow only one sub-level)
$potential_parents = [];
$result_parents = $database->query("
    SELECT id, name FROM `".TABLE_PREFIX."mod_reifebuch_categories`
    WHERE parent_id IS NULL
    ORDER BY name ASC
");
while($row = $result_parents->fetchRow()){
    $potential_parents[] = $row;
}

?>

<div class="reifebuch-admin-form">
    <h2>Kategorie bearbeiten: <?= $name ?></h2>
    <form method="post" action="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_edit&id=<?= $category_id ?>">
        <?php echo $admin->getFTAN(); ?>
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
            <input type="text" id="name" name="name" value="<?= $name ?>" required>
            <p class="hint">Der Name der Kategorie.</p>
        </div>

        <div class="form-group">
            <label for="parent_id">Übergeordnete Kategorie:</label>
            <select id="parent_id" name="parent_id">
                <option value="0" <?= ($parent_id === NULL) ? 'selected' : '' ?>>Keine (Hauptkategorie)</option>
                <?php
                foreach ($potential_parents as $parent) {
                    if (!in_array($parent['id'], $excluded_ids)) {
                        $selected = ($parent['id'] == $parent_id) ? 'selected' : '';
                        echo '<option value="'.$parent['id'].'" '.$selected.'>'.htmlspecialchars($parent['name']).'</option>';
                    }
                }
                ?>
            </select>
            <p class="hint">Wähle eine übergeordnete Kategorie, falls dies eine Unterkategorie ist.</p>
        </div>

        <div class="form-group">
            <label for="sort_order">Sortierreihenfolge:</label>
            <input type="number" id="sort_order" name="sort_order" value="<?= $sort_order ?>">
            <p class="hint">Bestimmt die Reihenfolge, in der Kategorien angezeigt werden (kleinere Zahl = weiter oben).</p>
        </div>

        <div class="form-group">
            <label for="image_path">Kategoriebild:</label>
            <div class="image-path-input-group">
                <input type="text" id="image_path" name="image_path" value="<?= htmlspecialchars($image_path); ?>" readonly>
                <button type="button" id="browse_image_btn" class="button">Bilder durchsuchen</button>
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