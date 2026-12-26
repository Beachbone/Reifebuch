<?php
/**
 * ReifeBuch WBCE Module - API Endpoint
 * 
 * Standalone API endpoint for JSON-LD structured data export of ripening programs.
 * Provides machine-readable data for recipes and their associated ripening processes.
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

// Initialize WBCE environment
$root_path = dirname(dirname(dirname(__FILE__)));
if (strpos($root_path, '\\') !== false) {
    $root_path = str_replace('\\', '/', $root_path);
}

if (!file_exists($root_path . '/config.php')) {
    die(json_encode(["error" => "WBCE CMS Konfiguration nicht gefunden."], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

require_once($root_path . '/config.php');
require_once(WB_PATH . '/framework/class.database.php');

$database = new database();

header('Content-Type: application/ld+json; charset=utf-8');

$api_mode = isset($_GET['format']) && $_GET['format'] === 'json-ld';
$api_recipe_id = isset($_GET['recipe_id']) ? (int)$_GET['recipe_id'] : null;

// Validate request parameters
if (!$api_mode || $api_recipe_id === null) {
    echo json_encode(["error" => "Ung\u00FCltige Anfrage. Erwarte ?recipe_id=<ID>&format=json-ld"], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

$ripening_program_data = null;

// Check if ripening API is enabled
$ripening_api_active = false;
$settings_query = $database->query("SELECT `value` FROM `".TABLE_PREFIX."mod_reifebuch_settings` WHERE `name` = 'enable_ripening_feature'");
if ($settings_query && $settings_query->numRows() > 0) {
    $setting = $settings_query->fetchRow();
    if ($setting['value'] === 'active') {
        $ripening_api_active = true;
    }
}

if (!$ripening_api_active) {
    echo json_encode(["error" => "Reifeprogramm API ist nicht aktiviert."], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

// Get ripening program for recipe
$program_query = $database->query("
    SELECT id, name, description, recipe_id
    FROM `".TABLE_PREFIX."mod_reifebuch_ripening_programs`
    WHERE recipe_id = " . intval($api_recipe_id) . "
    LIMIT 1
");

if ($program_query && $program_query->numRows() > 0) {
    $program = $program_query->fetchRow();
    $ripening_program_data = [
        "@context" => "https://schema.org/",
        "@type" => "Recipe",
        "name" => htmlspecialchars($program['name']),
        "description" => htmlspecialchars(strip_tags($program['description'])),
        "recipeCuisine" => "Reifungsprozess",
        "ripeningInstructions" => []
    ];

    // Get ripening steps
    $steps_query = $database->query("
        SELECT step_order, duration_h, target_temp, target_humidity, mode_id, notes
        FROM `".TABLE_PREFIX."mod_reifebuch_ripening_steps`
        WHERE program_id = " . intval($program['id']) . "
        ORDER BY step_order ASC
    ");

    if ($steps_query && $steps_query->numRows() > 0) {
        while ($step = $steps_query->fetchRow()) {
            $ripening_step = [
                "@type" => "HowToStep",
                "step_order" => (int)$step['step_order'],
                "duration_h" => (int)$step['duration_h'],
                "target_temp" => $step['target_temp'] !== null ? (float)$step['target_temp'] : null,
                "target_humidity" => $step['target_humidity'] !== null ? (float)$step['target_humidity'] : null,
                "mode_id" => $step['mode_id'] !== null ? (int)$step['mode_id'] : null,
                "notes" => !empty($step['notes']) ? htmlspecialchars(strip_tags($step['notes'])) : null
            ];
            
           $ripening_program_data['ripeningInstructions'][] = $ripening_step;
        }
    }
}

if ($ripening_program_data) {
    echo json_encode($ripening_program_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} else {
    echo json_encode(["error" => "Kein Reifeprogramm gefunden f\u00FCr dieses Rezept oder ung\u00FCltige Rezept ID."], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
exit();
?>