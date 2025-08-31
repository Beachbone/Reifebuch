<?php
/**
 * ReifeBuch WBCE Module - Database Cleanup
 * 
 * Repairs and reorganizes category sort orders to ensure consecutive numbering
 * within each parent group. Provides confirmation dialog before cleanup.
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

global $admin, $database;

// Check user permissions
if (!$admin->is_authenticated() || !$admin->get_permission('admintools', 'tool')) {
    $admin->print_error($admin->lang('INSUFFICIENT_PERMISSIONS'));
    exit();
}

// Process cleanup if confirmed
if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    // Get all unique parent IDs
    $parent_ids_query = $database->query("SELECT DISTINCT parent_id FROM `".TABLE_PREFIX."mod_reifebuch_categories` ORDER BY parent_id ASC");
    
    $parent_ids = [];
    while ($row = $parent_ids_query->fetchRow()) {
        $parent_ids[] = $row['parent_id'];
    }

    $total_updated_categories = 0;

    foreach ($parent_ids as $current_parent_id) {
        // Build WHERE clause for current parent group
        $where_clause = ($current_parent_id === NULL) ? "parent_id IS NULL" : "parent_id = " . intval($current_parent_id);

        // Get categories in current group, sorted by current sort_order and ID
        $categories_in_group_query = $database->query("
            SELECT id, sort_order
            FROM `".TABLE_PREFIX."mod_reifebuch_categories`
            WHERE $where_clause
            ORDER BY sort_order ASC, id ASC
        ");

        $new_sort_order = 0;
        $updates = [];

        while ($category = $categories_in_group_query->fetchRow()) {
            // Only update if sort_order actually needs to change
            if ($category['sort_order'] != $new_sort_order) {
                $updates[] = "WHEN " . $category['id'] . " THEN " . $new_sort_order;
                $total_updated_categories++;
            }
            $new_sort_order++;
        }

        // Execute batch update for this parent group if changes exist
        if (!empty($updates)) {
            $id_list = implode(',', array_map(function($val) {
                preg_match('/WHEN (\d+) THEN \d+/', $val, $matches);
                return $matches[1];
            }, $updates));
            
            $update_sql = "
                UPDATE `".TABLE_PREFIX."mod_reifebuch_categories`
                SET sort_order = CASE id
                    " . implode(" ", $updates) . "
                END
                WHERE id IN (" . $id_list . ")
            ";
            $database->query($update_sql);
        }
    }

    $admin->print_success("Datenbank erfolgreich aufgeräumt. $total_updated_categories Kategorien neu sortiert.", ADMIN_URL.'/admintools/tool.php?tool=mod_reifebuch&action=categories_list');
    exit();

} else {
    // Show confirmation form
    ?>
    <div class="reifebuch-admin-form">
        <h2>Datenbank aufräumen</h2>
        <p>Dies wird die Sortierreihenfolge (<code>sort_order</code>) aller Kategorien neu nummerieren, sodass sie innerhalb jeder übergeordneten Gruppe bei 0 beginnen und fortlaufend sind.</p>
        <p style="font-weight: bold; color: red;">Achtung: Dies kann die aktuelle manuelle Sortierung zurücksetzen, falls diese nicht lückenlos war.</p>
        <p>Möchten Sie fortfahren?</p>
        <div class="form-actions">
            <a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=cleanup_database&confirm=yes" class="save-btn">Ja, aufräumen</a>
            <a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_list" class="cancel-btn">Abbrechen</a>
        </div>
    </div>
    <link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">
    <?php
}
?>