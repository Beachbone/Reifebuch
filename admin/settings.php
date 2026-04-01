<?php
/**
 * ReifeBuch WBCE Module - Settings Management
 * 
 * Handles module configuration including recipes per page, default sorting,
 * and ripening program feature activation. Provides web interface for settings.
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

defined('WB_PATH') or die(header('Location: ../../../index.php'));

$admin_url = WB_URL.'/'.ADMIN_PATH;

$default_settings = [
    'recipes_per_page' => '12',
    'default_sorting' => 'newest',
    'enable_ripening_feature' => 'inactive'
];

// Load settings from database
$settings = [];
$result = $database->query("SELECT name, value FROM `".TABLE_PREFIX."mod_reifebuch_settings`");
if ($result && $result->numRows() > 0) {
    while ($row = $result->fetchRow()) {
        $settings[$row['name']] = $row['value'];
    }
}

// Merge with defaults (database values override defaults)
$settings = array_merge($default_settings, $settings);

$enable_ripening_feature_checked = ($settings['enable_ripening_feature'] === 'active');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$admin->checkFTAN()) {
        $admin->print_error('Ungültiges Sicherheitstoken!');
        exit;
    }
    // Helper function to save settings to database
    function saveSettingToDb($name, $value) {
        global $database, $admin;
        $database->query("REPLACE INTO `".TABLE_PREFIX."mod_reifebuch_settings` (`name`, `value`) VALUES ('$name', '".$admin->add_slashes($value)."')");
    }

    // Process form data
    $recipes_per_page = intval($_POST['recipes_per_page']);
    $default_sorting = $admin->get_post_escaped('default_sorting');
    $enable_ripening_feature = isset($_POST['reifebuch_enable_ripening_feature']) ? 'active' : 'inactive';

    // Save settings to database
    saveSettingToDb('recipes_per_page', $recipes_per_page);
    saveSettingToDb('default_sorting', $default_sorting);
    saveSettingToDb('enable_ripening_feature', $enable_ripening_feature);

    $admin->print_success('Einstellungen wurden erfolgreich gespeichert.', ADMIN_URL.'/admintools/tool.php?tool=mod_reifebuch');
    exit();
}

?>
<div class="reifebuch-settings">
    <h2>Reifebuch: Einstellungen</h2>

    <form method="post" action="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=settings">
        <?php echo $admin->getFTAN(); ?>

        <div class="settings-grid">
            
            <div class="settings-tile">
                <div class="tile-header">
                    <i class="fa fa-book"></i> <h3>Allgemeine Einstellungen</h3>
                </div>
                <div class="tile-body">
                    
                    <div class="form-group">
                        <label for="recipes_per_page">Rezepte pro Seite:</label>
                        <input type="number" id="recipes_per_page" name="recipes_per_page" class="form-control"
                               value="<?= isset($settings['recipes_per_page']) ? intval($settings['recipes_per_page']) : 12 ?>"
                               min="1" required>
                    </div>

                    <div class="form-group">
                        <label for="default_sorting">Standard-Sortierung:</label>
                        <select id="default_sorting" name="default_sorting" class="form-control">
                            <option value="newest" <?php if ($settings['default_sorting'] === 'newest') echo 'selected'; ?>>Neueste zuerst</option>
                            <option value="oldest" <?php if ($settings['default_sorting'] === 'oldest') echo 'selected'; ?>>Älteste zuerst</option>
                            <option value="title_asc" <?php if ($settings['default_sorting'] === 'title_asc') echo 'selected'; ?>>Titel aufsteigend</option>
                            <option value="title_desc" <?php if ($settings['default_sorting'] === 'title_desc') echo 'selected'; ?>>Titel absteigend</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="settings-tile">
                <div class="tile-header">
                    <i class="fa fa-thermometer-half"></i> <h3>Reifeprogramme</h3>
                </div>
                <div class="tile-body">
                    <div class="form-group">
                        <input type="checkbox" id="reifebuch-enableRipeningFeature" name="reifebuch_enable_ripening_feature" value="active"
                               <?php if ($enable_ripening_feature_checked) echo 'checked="checked"'; ?>>
                        <label for="reifebuch-enableRipeningFeature">Reifeprogramm-Funktion aktivieren</label>
                        <p class="description">Aktiviert den zusätzlichen Eingabebereich für Reifeprogramme bei der Rezepterstellung und -bearbeitung.</p>
                    </div>
                </div>
            </div>
        
        </div>

        <div class="form-actions">
            <button type="submit" class="save-btn">
                <i class="fa fa-save"></i> Einstellungen speichern
            </button>
            <a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch" class="cancel-btn">
                <i class="fa fa-times"></i> Abbrechen
            </a>
        </div>
    </form>
</div>
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/settings.css">
