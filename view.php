<?php
/**
 * ReifeBuch WBCE Module - View File
 * 
 * Main display file for the ReifeBuch module that handles:
 * - Recipe categories display (main and subcategories)
 * - Recipe listing with pagination and sorting
 * - Single recipe detail view with ingredients, steps and ripening programs
 * - API redirect for JSON-LD structured data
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
 * @author     [Author Name] <[author@email.com]>
 * @version    1.0.0
 * @license    GPL-2.0-or-later
 * @copyright  Copyright (C) 2025 [Author Name]. All rights reserved.
 * @link       https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or die(header('Location: ../../index.php'));

// API redirect for JSON-LD requests
$api_mode = isset($_GET['format']) && $_GET['format'] === 'json-ld';
$api_recipe_id = isset($_GET['recipe_id']) ? (int)$_GET['recipe_id'] : null;

// Load module settings
$ripening_api_active = false;
$default_sorting = 'newest';
$recipes_per_page = 10;

global $database;

$settings_query = $database->query("SELECT `name`, `value` FROM `".TABLE_PREFIX."mod_reifebuch_settings` WHERE `name` IN ('enable_ripening_feature', 'default_sorting', 'recipes_per_page')");
if ($settings_query && $settings_query->numRows() > 0) {
    while ($setting = $settings_query->fetchRow()) {
        if ($setting['name'] === 'enable_ripening_feature' && $setting['value'] === 'active') {
            $ripening_api_active = true;
        } elseif ($setting['name'] === 'default_sorting') {
            $default_sorting = $setting['value'];
        } elseif ($setting['name'] === 'recipes_per_page') {
            $recipes_per_page = (int)$setting['value'];
        }
    }
}

// Redirect to API endpoint if requested
if ($api_mode && $ripening_api_active && $api_recipe_id !== null) {
    $api_url = WB_URL . '/modules/mod_reifebuch/api.php?recipe_id=' . $api_recipe_id . '&format=json-ld';
    header('Location: ' . $api_url, true, 302);
    exit();
}

// Include CSS
if (file_exists(WB_PATH.'/modules/mod_reifebuch/css/reifebuch.css')) {
    echo '<link rel="stylesheet" href="'.WB_URL.'/modules/mod_reifebuch/css/reifebuch.css">';
}

$current_page_base_url = page_link($page_id);

// Get all child category IDs recursively
if (!function_exists('getCategoryChildrenIds')) {
function getCategoryChildrenIds($categoryId, $database) {
    $ids = [$categoryId];
    $queue = [$categoryId];

    while (!empty($queue)) {
        $currentId = array_shift($queue);
        $children_query = $database->query("SELECT id FROM `".TABLE_PREFIX."mod_reifebuch_categories` WHERE parent_id = " . intval($currentId));
        if ($children_query->numRows() > 0) {
            while ($child = $children_query->fetchRow()) {
                $ids[] = $child['id'];
                $queue[] = $child['id'];
            }
        }
    }
    return $ids;
}
}

// Initialize variables
$current_recipe_id = isset($_GET['recipe_id']) ? (int)$_GET['recipe_id'] : null;
$current_category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;

$categories_to_display = [];
$recipes_to_display = [];
$single_recipe = null;

$page_title = "ReifeBuch";
$back_link = null;
$display_recipes_list = false;

// Main logic: Single recipe view
if ($current_recipe_id !== null) {
    $sql = "
        SELECT
            r.*,
            i.name AS ingredient_name,
            ri.amount, ri.unit, ri.notes AS ingredient_notes,
            s.step_order, s.instruction,
            rp.id AS program_id, rp.name AS program_name, rp.description AS program_description,
            rs.step_order AS ripening_step_order, rs.duration_h, rs.target_temp, rs.target_humidity, rs.mode_id, rs.notes AS ripening_step_notes,
            rcat.category_id, cat.parent_id AS category_parent_id
        FROM
            `".TABLE_PREFIX."mod_reifebuch_recipes` r
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_recipe_ingredients` ri ON r.id = ri.recipe_id
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_ingredients` i ON ri.ingredient_id = i.id
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_steps` s ON r.id = s.recipe_id
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_ripening_programs` rp ON r.id = rp.recipe_id
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_ripening_steps` rs ON rp.id = rs.program_id
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_recipe_categories` rcat ON r.id = rcat.recipe_id
        LEFT JOIN
            `".TABLE_PREFIX."mod_reifebuch_categories` cat ON rcat.category_id = cat.id
        WHERE
            r.id = " . intval($current_recipe_id) . "
        ORDER BY
            ri.id, s.step_order, rs.step_order ASC
    ";

    $result = $database->query($sql);

    if ($result && $result->numRows() > 0) {
        $single_recipe = [];
        $recipe_ingredients = [];
        $recipe_steps = [];
        $ripening_program = null;

        $processed_ingredients = [];
        $processed_steps = [];
        $processed_ripening_steps = [];

        while ($row = $result->fetchRow(MYSQLI_ASSOC)) {
            // Set recipe base data once
            if (empty($single_recipe)) {
                $single_recipe = [
                    'id'          => $row['id'],
                    'title'       => $row['title'],
                    'description' => $row['description'],
                    'prep_time'   => $row['prep_time'],
                    'cook_time'   => $row['cook_time'],
                    'servings'    => $row['servings'],
                    'image'       => $row['image'],
                    'source_url'  => $row['source_url'],
                ];
                $page_title = htmlspecialchars($row['title']);

                if (!empty($row['category_id'])) {
                    $back_link = $current_page_base_url . '?category_id=' . $row['category_id'];
                } else {
                    $back_link = $current_page_base_url;
                }
            }

            // Collect ingredients (deduplicated)
            if (!empty($row['ingredient_name']) && !isset($processed_ingredients[$row['ingredient_name']])) {
                $recipe_ingredients[] = [
                    'amount' => $row['amount'],
                    'unit' => $row['unit'],
                    'notes' => $row['ingredient_notes'],
                    'ingredient_name' => $row['ingredient_name']
                ];
                $processed_ingredients[$row['ingredient_name']] = true;
            }

            // Collect steps (deduplicated)
            if (!empty($row['step_order']) && !isset($processed_steps[$row['step_order']])) {
                $recipe_steps[] = [
                    'step_order' => $row['step_order'],
                    'instruction' => $row['instruction']
                ];
                $processed_steps[$row['step_order']] = true;
            }

            // Collect ripening program and steps (deduplicated)
            $ripening_step_key = (string)($row['ripening_step_order'] ?? '');
            if (!empty($row['program_id']) && !isset($processed_ripening_steps[$ripening_step_key])) {
                if ($ripening_program === null) {
                    $ripening_program = [
                        'name' => $row['program_name'],
                        'description' => $row['program_description'],
                        'steps' => []
                    ];
                }
                if (!empty($row['ripening_step_order'])) {
                    $ripening_program['steps'][] = [
                        'step_order' => $row['ripening_step_order'],
                        'duration_h' => $row['duration_h'],
                        'target_temp' => $row['target_temp'],
                        'target_humidity' => $row['target_humidity'],
                        'mode_id' => $row['mode_id'],
                        'notes' => $row['ripening_step_notes']
                    ];
                    $processed_ripening_steps[$ripening_step_key] = true;
                }
            }
        }
        
        // Sort steps by order
        usort($recipe_steps, function($a, $b) {
            return $a['step_order'] <=> $b['step_order'];
        });

    } else {
        // Recipe not found, fallback to main categories
        $current_recipe_id = null;
        $page_title = "ReifeBuch Hauptkategorien";
        $categories_query = $database->query("
            SELECT id, name, image_path
            FROM `".TABLE_PREFIX."mod_reifebuch_categories`
            WHERE parent_id IS NULL
            ORDER BY sort_order
        ");
    }

} elseif ($current_category_id !== null) {
    // Category view: check if it has subcategories or show recipes
    $check_subcategories_query = $database->query("
        SELECT COUNT(*) AS total_subcategories
        FROM `".TABLE_PREFIX."mod_reifebuch_categories`
        WHERE parent_id = " . intval($current_category_id) . "
    ");
    $sub_count_result = $check_subcategories_query->fetchRow();
    
    if ($sub_count_result['total_subcategories'] == 0) {
        $display_recipes_list = true;
    }

    $category_info_query = $database->query("SELECT name, parent_id FROM `".TABLE_PREFIX."mod_reifebuch_categories` WHERE id = " . intval($current_category_id));
    if ($category_info_query->numRows() > 0) {
        $category_info = $category_info_query->fetchRow();
        
        if ($display_recipes_list) {
            // Show recipes in category
            $page_title = "Rezepte in " . htmlspecialchars($category_info['name']);

            if ($category_info['parent_id'] !== null) {
                $back_link = $current_page_base_url . '?category_id=' . $category_info['parent_id'];
            } else {
                $back_link = $current_page_base_url;
            }

            $category_ids_for_recipes = getCategoryChildrenIds($current_category_id, $database);
            $category_ids_string_for_recipes = implode(',', $category_ids_for_recipes);

            // Pagination variables
            $current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            if ($current_page < 1) $current_page = 1;

            $offset = ($current_page - 1) * $recipes_per_page;

            // Get total recipe count for pagination
            $total_recipes_query = $database->query("
                SELECT COUNT(DISTINCT r.id) AS total_count
                FROM `".TABLE_PREFIX."mod_reifebuch_recipes` r
                JOIN `".TABLE_PREFIX."mod_reifebuch_recipe_categories` rc ON r.id = rc.recipe_id
                WHERE rc.category_id IN ($category_ids_string_for_recipes)
            ");
            $total_recipes_result = $total_recipes_query->fetchRow();
            $total_recipes = $total_recipes_result['total_count'];
            $total_pages = ceil($total_recipes / $recipes_per_page);
            
            // Determine sorting
            $sort_by_frontend = isset($_GET['sort_by']) ? $_GET['sort_by'] : $default_sorting;

            $order_by = '';
            switch ($sort_by_frontend) {
                case 'oldest':
                    $order_by = 'r.created_at ASC';
                    break;
                case 'title_asc':
                    $order_by = 'r.title ASC';
                    break;
                case 'title_desc':
                    $order_by = 'r.title DESC';
                    break;
                case 'newest':
                default:
                    $order_by = 'r.created_at DESC';
                    break;
            }

            // Get recipes for this category
            $recipes_query = $database->query("
                SELECT r.id, r.title, r.description, r.image, r.created_at
                FROM `".TABLE_PREFIX."mod_reifebuch_recipes` r
                JOIN `".TABLE_PREFIX."mod_reifebuch_recipe_categories` rc ON r.id = rc.recipe_id
                WHERE rc.category_id IN ($category_ids_string_for_recipes)
                ORDER BY $order_by
                LIMIT $recipes_per_page OFFSET $offset
            ");
            
            if ($recipes_query->numRows() > 0) {
                while ($recipe = $recipes_query->fetchRow()) {
                    // Shorten description
                    $clean_description = strip_tags($recipe['description']);
                    $recipe['short_description'] = substr($clean_description, 0, 80);
                    if (strlen($clean_description) > 80) {
                        $recipe['short_description'] .= '...';
                    }
                    $recipes_to_display[] = $recipe;
                }
            }
        } else {
            // Show subcategories
            $page_title = htmlspecialchars($category_info['name']);
            if ($category_info['parent_id'] !== null) {
                $back_link = $current_page_base_url . '?category_id=' . $category_info['parent_id'];
            } else {
                $back_link = $current_page_base_url;
            }
            $categories_query = $database->query("
                SELECT id, name, image_path
                FROM `".TABLE_PREFIX."mod_reifebuch_categories`
                WHERE parent_id = " . intval($current_category_id) . "
                ORDER BY sort_order
            ");

            // Auch direkte Rezepte dieser Kategorie laden (nicht aus Unterkategorien)
            $direct_recipes_query = $database->query("
                SELECT r.id, r.title, r.description, r.image, r.created_at
                FROM `".TABLE_PREFIX."mod_reifebuch_recipes` r
                JOIN `".TABLE_PREFIX."mod_reifebuch_recipe_categories` rc ON r.id = rc.recipe_id
                WHERE rc.category_id = " . intval($current_category_id) . "
                ORDER BY r.title ASC
            ");
            if ($direct_recipes_query->numRows() > 0) {
                while ($recipe = $direct_recipes_query->fetchRow()) {
                    $clean_description = strip_tags($recipe['description']);
                    $recipe['short_description'] = substr($clean_description, 0, 80);
                    if (strlen($clean_description) > 80) $recipe['short_description'] .= '...';
                    $recipes_to_display[] = $recipe;
                }
            }
        }
    } else {
        // Invalid category_id, show main categories
        $current_category_id = null;
        $page_title = "ReifeBuch Hauptkategorien";
        $categories_query = $database->query("
            SELECT id, name, image_path
            FROM `".TABLE_PREFIX."mod_reifebuch_categories`
            WHERE parent_id IS NULL
            ORDER BY sort_order
        ");
    }
} else {
    // Default: Show main categories
    $categories_query = $database->query("
        SELECT id, name, image_path
        FROM `".TABLE_PREFIX."mod_reifebuch_categories`
        WHERE parent_id IS NULL
        ORDER BY sort_order
    ");
    $page_title = "ReifeBuch Hauptkategorien";
}

// Process category data
if (isset($categories_query) && $categories_query->numRows() > 0) {
    while ($cat = $categories_query->fetchRow()) {
        // Count direct subcategories
        $subcategories_count_query = $database->query("
            SELECT COUNT(*) AS total_subcategories
            FROM `".TABLE_PREFIX."mod_reifebuch_categories`
            WHERE parent_id = ".$cat['id']."
        ");
        $subcategories_count_result = $subcategories_count_query->fetchRow();
        $cat['subcategories_count'] = $subcategories_count_result['total_subcategories'];

        // Count total recipes (category + all subcategories)
        $category_ids_to_count = getCategoryChildrenIds($cat['id'], $database);
        $category_ids_string = implode(',', $category_ids_to_count);

        $recipe_count_query = $database->query("
            SELECT COUNT(DISTINCT recipe_id) AS total_recipes
            FROM `".TABLE_PREFIX."mod_reifebuch_recipe_categories`
            WHERE category_id IN ($category_ids_string)
        ");
        $recipe_count_result = $recipe_count_query->fetchRow();
        $cat['recipe_count'] = $recipe_count_result['total_recipes'];
        
        $categories_to_display[] = $cat;
    }
}

// HTML Output
echo '
<div class="reifebuch-container">
    <h1 id="contentstart">'.htmlspecialchars($page_title).'</h1>';

if ($back_link !== null) {
    echo '<div class="back-link-container"><a href="'.htmlspecialchars($back_link).'" class="back-button">&larr; Zurück</a></div>';
}

echo '<div class="reifebuch-content">';

if ($single_recipe !== null) {
    // Single recipe view
    echo '<div class="single-recipe-view">';
    
    $recipe_image_url = !empty($single_recipe['image']) ? $single_recipe['image'] : WB_URL.'/modules/mod_reifebuch/assets/default-recipe.jpg';

    echo '<div class="recipe-image-meta-description-wrapper">';
        echo '<img src="'.htmlspecialchars($recipe_image_url).'" alt="'.htmlspecialchars($single_recipe['title']).'" class="recipe-detail-image">';
        
        echo '<div class="recipe-details-right-column">'; 
            echo '<div class="recipe-meta">';
                echo '<p><strong>Zubereitungszeit:</strong> '.($single_recipe['prep_time'] > 0 ? htmlspecialchars($single_recipe['prep_time']).' Minuten' : 'N/A').'</p>';
                echo '<p><strong>Kochzeit:</strong> '.($single_recipe['cook_time'] > 0 ? htmlspecialchars($single_recipe['cook_time']).' Minuten' : 'N/A').'</p>';
            echo '</div>';

            echo '<h3>Beschreibung</h3>';
            echo '<div class="recipe-description">'.nl2br(htmlspecialchars($single_recipe['description'])).'</div>';
        echo '</div>';
    echo '</div>';
    
    // Servings control
    echo '<div class="servings-control">';
    echo '<span>Portionen:</span>';
    echo '<input type="number" id="servings-input" value="'.htmlspecialchars($single_recipe['servings']).'" min="1" step="1">';
    echo '</div>';

    // Ingredients
    if (!empty($recipe_ingredients)) {
        echo '<h3>Zutaten</h3>';
        echo '<ul class="recipe-ingredients-list">';
        foreach ($recipe_ingredients as $ing) {
            $amount_value = floatval($ing['amount']);
            if (is_int($amount_value) || $amount_value == floor($amount_value)) { 
                $initial_formatted_amount = number_format($amount_value, 0, ',', '.');
            } else {
                $initial_formatted_amount = rtrim(rtrim(number_format($amount_value, 2, ',', ''), '0'), ',');
                if (substr($initial_formatted_amount, -1) == ',') {
                    $initial_formatted_amount = rtrim($initial_formatted_amount, ',');
                }
            }

            echo '<li><span class="ingredient-amount" data-original-amount="'.htmlspecialchars($amount_value).'">'.htmlspecialchars($initial_formatted_amount).'</span> '.htmlspecialchars($ing['unit']).' '.htmlspecialchars($ing['ingredient_name']);
            if (!empty($ing['notes'])) {
                echo ' ('.htmlspecialchars($ing['notes']).')';
            }
            echo '</li>';
        }
        echo '</ul>';
    }

    // Preparation steps
    if (!empty($recipe_steps)) {
        echo '<h3>Zubereitung</h3>';
        echo '<ol class="recipe-steps-list">';
        foreach ($recipe_steps as $step) {
            echo '<li>'.nl2br(htmlspecialchars($step['instruction'])).'</li>';
        }
        echo '</ol>';
    }

    // Source link
    if (!empty($single_recipe['source_url']) && preg_match('#^https?://#i', $single_recipe['source_url'])) {
        echo '<div class="recipe-source">';
        echo '<strong>Quelle:</strong> ';
        echo '<a href="'.htmlspecialchars($single_recipe['source_url']).'" target="_blank" rel="noopener noreferrer">';
        echo htmlspecialchars($single_recipe['source_url']);
        echo '</a>';
        echo '</div>';
    }

    // Ripening program
    if (!empty($ripening_program) && !empty($ripening_program['steps'])) {
        echo '<h3>Reifeprogramm: '.htmlspecialchars($ripening_program['name']).'</h3>';
        
        if (!empty($ripening_program['description'])) {
            echo '<p class="reife-program-description">'.nl2br(htmlspecialchars($ripening_program['description'])).'</p>';
        }

        echo '<div class="ripening-program-section">';
        echo '<table class="ripening-steps-table">';
            echo '<thead>';
                echo '<tr>';
                    echo '<th>Schritt</th>';
                    echo '<th>Dauer (Std.)</th>';
                    echo '<th>Temp. (°C)</th>';
                    echo '<th>Feuchte (%)</th>';
                    echo '<th>Modus</th>';
                    echo '<th>Notizen</th>';
                echo '</tr>';
            echo '</thead>';
            echo '<tbody>';
                foreach ($ripening_program['steps'] as $step) {
                    echo '<tr>';
                        echo '<td data-label="Schritt">'.htmlspecialchars($step['step_order']).'</td>';
                        echo '<td data-label="Dauer (Std.)">'.htmlspecialchars($step['duration_h']).'</td>';
                        echo '<td data-label="Temp. (°C)">'.(is_null($step['target_temp']) ? '-' : htmlspecialchars(number_format($step['target_temp'], 2, ',', '.'))).'</td>';
                        echo '<td data-label="Feuchte (%)">'.(is_null($step['target_humidity']) ? '-' : htmlspecialchars(number_format($step['target_humidity'], 2, ',', '.'))).'</td>';
                        echo '<td data-label="Modus">'.(is_null($step['mode_id']) ? '-' : htmlspecialchars($step['mode_id'])).'</td>';
                        echo '<td data-label="Notizen">'.(empty($step['notes']) ? '-' : nl2br(htmlspecialchars($step['notes']))).'</td>';
                    echo '</tr>';
                }
            echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    echo '</div>';
    
    // JSON-LD structured data
    echo '<script type="application/ld+json">
    {
      "@context": "https://schema.org/",
      "@type": "Recipe",
      "name": "'.htmlspecialchars($single_recipe['title']).'",
      "description": "'.htmlspecialchars(strip_tags($single_recipe['description'])).'",
      "prepTime": "PT'.(int)$single_recipe['prep_time'].'M",
      "cookTime": "PT'.(int)$single_recipe['cook_time'].'M",
      "recipeYield": "'.(int)$single_recipe['servings'].'",
      "image": "'.htmlspecialchars($recipe_image_url).'",
      "recipeIngredient": [';
        $ingredients = [];
        foreach ($recipe_ingredients as $ing) {
            $ingredients[] = '"'.$ing['amount'].' '.$ing['unit'].' '.$ing['ingredient_name'].'"';
        }
        echo implode(', ', $ingredients);
      echo '],
      "recipeInstructions": [';
        $steps = [];
        foreach ($recipe_steps as $step) {
            $steps[] = '"'.htmlspecialchars(strip_tags($step['instruction'])).'"';
        }
        echo implode(', ', $steps);
      echo ']
    }
    </script>';

} elseif (!empty($categories_to_display)) {
    // Categories view
    echo '<div class="reifebuch-categories">';
    foreach ($categories_to_display as $cat) {
        $image_url = !empty($cat['image_path']) ? $cat['image_path'] : WB_URL.'/modules/mod_reifebuch/assets/default-category.jpg';

        echo '
        <div class="category-tile">
            <a href="'.htmlspecialchars($current_page_base_url.'?category_id='.$cat['id']).'" class="category-link">
                <div class="category-image"
                     style="background-image: url('.htmlspecialchars($image_url).')"> </div>
                <div class="category-info">
                    <h3 class="category-name">'.htmlspecialchars($cat['name']).'</h3>
                    <div class="category-details">';
                        echo '<span>'.$cat['subcategories_count'].' Unterkategorie'.($cat['subcategories_count'] !== 1 ? 'n' : '').'</span>';
                        echo '<span>'.$cat['recipe_count'].' Gesamt-Rezepte</span>';
                    echo '</div>
                </div>
            </a>
        </div>';
    }
    echo '</div>';

    // Direkte Rezepte dieser Kategorie (falls vorhanden) auch anzeigen
    if (!empty($recipes_to_display)) {
        echo '<h3 class="reifebuch-direct-recipes-title">Rezepte in dieser Kategorie</h3>';
        echo '<div class="reifebuch-recipes-list">';
        foreach ($recipes_to_display as $recipe) {
            $recipe_image_url = !empty($recipe['image']) ? $recipe['image'] : WB_URL.'/modules/mod_reifebuch/assets/default-recipe.jpg';
            echo '
            <div class="recipe-list-item">
                <div class="recipe-image" style="background-image: url(\''.htmlspecialchars($recipe_image_url, ENT_QUOTES, 'UTF-8').'\');"></div>
                <div class="recipe-info">
                    <h3>'.htmlspecialchars($recipe['title']).'</h3>
                    <p>'.htmlspecialchars($recipe['short_description']).'</p>
                    <a href="'.htmlspecialchars($current_page_base_url.'?recipe_id='.$recipe['id']).'" class="read-more-button">Mehr erfahren</a>
                </div>
            </div>';
        }
        echo '</div>';
    }

} elseif (!empty($recipes_to_display)) {
    // Recipe list view with sorting
    echo '<div class="recipe-sort-options">';
    echo '<form action="'.htmlspecialchars($current_page_base_url).'" method="get">';
    echo '<input type="hidden" name="category_id" value="'.htmlspecialchars($current_category_id).'">';
    echo '<input type="hidden" name="page" value="1">';
    echo '<label for="sort_by">Sortieren nach:</label>';
    echo '<select name="sort_by" id="sort_by" onchange="this.form.submit()">';
    echo '<option value="newest"'.($default_sorting === 'newest' ? ' selected' : '').'>Neueste zuerst</option>';
    echo '<option value="oldest"'.($default_sorting === 'oldest' ? ' selected' : '').'>Älteste zuerst</option>';
    echo '<option value="title_asc"'.($default_sorting === 'title_asc' ? ' selected' : '').'>Titel (A-Z)</option>';
    echo '<option value="title_desc"'.($default_sorting === 'title_desc' ? ' selected' : '').'>Titel (Z-A)</option>';
    echo '</select>';
    echo '</form>';
    echo '</div>';

    echo '<div class="reifebuch-recipes-list">';
    foreach ($recipes_to_display as $recipe) {
        $recipe_image_url = !empty($recipe['image']) ? $recipe['image'] : WB_URL.'/modules/mod_reifebuch/assets/default-recipe.jpg';

        echo '
        <div class="recipe-list-item">
            <div class="recipe-image" style="background-image: url(\''.htmlspecialchars($recipe_image_url, ENT_QUOTES, 'UTF-8').'\');"></div>
            <div class="recipe-info">
                <h3>'.htmlspecialchars($recipe['title']).'</h3>
                <p>'.htmlspecialchars($recipe['short_description']).'</p>
                <a href="'.htmlspecialchars($current_page_base_url.'?recipe_id='.$recipe['id']).'" class="read-more-button">Mehr erfahren</a>
            </div>
        </div>';
    }
    echo '</div>';
    
    // Pagination
    if ($total_pages > 1) {
        echo '<div class="pagination">';
        if ($current_page > 1) {
            echo '<a href="'.htmlspecialchars($current_page_base_url.'?category_id='.$current_category_id.'&page='.($current_page - 1)).'" class="pagination-button">&larr; Vorherige</a>';
        }

        for ($i = 1; $i <= $total_pages; $i++) {
            if ($i == $current_page) {
                echo '<span class="pagination-button active">'.$i.'</span>';
            } else {
                echo '<a href="'.htmlspecialchars($current_page_base_url.'?category_id='.$current_category_id.'&page='.$i).'" class="pagination-button">'.$i.'</a>';
            }
        }

        if ($current_page < $total_pages) {
            echo '<a href="'.htmlspecialchars($current_page_base_url.'?category_id='.$current_category_id.'&page='.($current_page + 1)).'" class="pagination-button">Nächste &rarr;</a>';
        }
        echo '</div>';
    }
} else {
    echo '<p class="no-content">Keine Kategorien oder Rezepte gefunden.</p>';
}

echo '</div></div>';

// Include JavaScript
if (file_exists(WB_PATH.'/modules/mod_reifebuch/js/reifebuch.js')) {
    echo '<script src="'.WB_URL.'/modules/mod_reifebuch/js/reifebuch.js"></script>';
}
?>