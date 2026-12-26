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
        $admin->print_error('Ungültiges Sicherheitstoken!', ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=settings', false);
        return;
    }
    // Helper function to save settings to database
    function saveSettingToDb($name, $value) {
        global $database, $admin;
        $database->query("REPLACE INTO `".TABLE_PREFIX."mod_reifebuch_settings` (`name`, `value`) VALUES ('"
            . $database->escapeString($name) . "', '" . $database->escapeString((string)$value) . "')");
    }

    // Process form data
    $recipes_per_page = max(1, intval($_POST['recipes_per_page'] ?? 12));
    $default_sorting = (string)($_POST['default_sorting'] ?? 'newest');
    if (!in_array($default_sorting, ['newest', 'oldest', 'title_asc', 'title_desc'], true)) {
        $default_sorting = 'newest';
    }
    $enable_ripening_feature = isset($_POST['reifebuch_enable_ripening_feature']) ? 'active' : 'inactive';

    // Save settings to database
    saveSettingToDb('recipes_per_page', $recipes_per_page);
    saveSettingToDb('default_sorting', $default_sorting);
    saveSettingToDb('enable_ripening_feature', $enable_ripening_feature);

    $admin->print_success('Einstellungen wurden erfolgreich gespeichert.', ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch');
    return;
}

?>
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">

<div class="sz-wrap">
    <form method="post" action="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=settings">
        <?php echo $admin->getFTAN(); ?>

        <div class="sz-stack">

            <!-- Allgemeine Einstellungen -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-book"></i> Allgemeine Einstellungen
                </div>
                <div class="sz-stack">
                    <div class="sz-field">
                        <label for="recipes_per_page">Rezepte pro Seite</label>
                        <div class="sz-input-wrap">
                            <input type="number" id="recipes_per_page" name="recipes_per_page"
                                   value="<?= intval($settings['recipes_per_page']) ?>" min="1" required>
                        </div>
                    </div>
                    <div class="sz-field">
                        <label for="default_sorting">Standard-Sortierung</label>
                        <select id="default_sorting" name="default_sorting">
                            <option value="newest"     <?= $settings['default_sorting'] === 'newest'     ? 'selected' : '' ?>>Neueste zuerst</option>
                            <option value="oldest"     <?= $settings['default_sorting'] === 'oldest'     ? 'selected' : '' ?>>Älteste zuerst</option>
                            <option value="title_asc"  <?= $settings['default_sorting'] === 'title_asc'  ? 'selected' : '' ?>>Titel aufsteigend</option>
                            <option value="title_desc" <?= $settings['default_sorting'] === 'title_desc' ? 'selected' : '' ?>>Titel absteigend</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Reifeprogramme (Toggle) -->
            <div class="sz-card-inner">
                <div class="sz-section-title">
                    <i class="fa fa-thermometer-half"></i> Reifeprogramme
                </div>
                <div class="sz-toggle-row">
                    <div class="sz-toggle-label">
                        <div class="sz-toggle-title">Reifeprogramm-Funktion aktivieren</div>
                        <div class="sz-toggle-hint">Aktiviert den Eingabebereich für Reifeprogramme bei der Rezepterstellung und -bearbeitung.</div>
                    </div>
                    <label class="sz-switch">
                        <input type="checkbox" name="reifebuch_enable_ripening_feature" value="active"
                               <?= $enable_ripening_feature_checked ? 'checked' : '' ?>>
                        <span class="sz-switch-track"></span>
                        <span class="sz-switch-handle"></span>
                    </label>
                </div>
            </div>

            <button type="submit" class="sz-save-btn">
                <i class="fa fa-floppy-o"></i> Einstellungen speichern
            </button>

        </div>
    </form>
</div>
