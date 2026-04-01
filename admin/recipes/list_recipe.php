<?php
defined('WB_PATH') or die(header('Location: ../../index.php'));

echo '<h2>Alle Rezepte nach Kategorien</h2>';

// Funktion zum Aufbau der Kategorie-Struktur
function buildCategoryTree($categories, $parentId = NULL) {
    $branch = [];
    foreach ($categories as $category) {
        if ($category['parent_id'] == $parentId) {
            $children = buildCategoryTree($categories, $category['id']);
            if ($children) {
                $category['children'] = $children;
            }
            $branch[] = $category;
        }
    }
    return $branch;
}

// 1. Alle Kategorien abrufen
$categories_result = $database->query("SELECT id, name, parent_id FROM `".TABLE_PREFIX."mod_reifebuch_categories` ORDER BY sort_order ASC, name ASC");
$all_categories = [];
if ($categories_result->numRows() > 0) {
    while ($row = $categories_result->fetchRow()) {
        $all_categories[] = $row;
    }
}

// Kategorie-Baum aufbauen
$category_tree = buildCategoryTree($all_categories);

// 2. Alle Rezepte mit ihren Kategorien abrufen (jetzt auch mit 'description')
$recipes_result = $database->query("
    SELECT
        r.id,
        r.title,
        r.description,
        GROUP_CONCAT(rc.category_id) AS category_ids
    FROM
        `".TABLE_PREFIX."mod_reifebuch_recipes` r
    LEFT JOIN
        `".TABLE_PREFIX."mod_reifebuch_recipe_categories` rc ON r.id = rc.recipe_id
    GROUP BY
        r.id
    ORDER BY
        r.title ASC
");

$recipes_by_category = [];
if ($recipes_result->numRows() > 0) {
    while ($recipe = $recipes_result->fetchRow()) {
        $category_ids = explode(',', $recipe['category_ids']);
        foreach ($category_ids as $cat_id) {
            if (!empty($cat_id)) {
                $recipes_by_category[$cat_id][] = $recipe;
            }
        }
    }
}

// Hilfsfunktion zum Kürzen der Beschreibung
function truncateDescription($text, $limit = 80) {
    if (mb_strlen($text) > $limit) {
        return mb_substr($text, 0, $limit - 3) . '...';
    }
    return $text;
}

// Funktion zur rekursiven Ausgabe der Kategorien und Rezepte
function displayCategoriesAndRecipes($category_tree_nodes, $recipes_by_category, $database, $page_id, $level = 0, $current_number_prefix = '') {
    $counter = 1;
    foreach ($category_tree_nodes as $category) {
        $category_number = $current_number_prefix . $counter . '.'; // Erstellt z.B. "1." oder "1.1."
        
        // Akkordeon-Header
        echo '<div class="accordion-item">';
        echo '<button class="accordion-header" id="header-cat-'.$category['id'].'" aria-expanded="false" aria-controls="content-cat-'.$category['id'].'" data-level="'.$level.'">';
        echo '<span class="accordion-title">'.$category_number.' '.htmlspecialchars($category['name']).'</span>';
        echo '<span class="accordion-icon"></span>';
        echo '</button>';

        // Akkordeon-Inhalt
        echo '<div class="accordion-content" id="content-cat-'.$category['id'].'" role="region" aria-labelledby="header-cat-'.$category['id'].'">';
        echo '<ul>';

        // Überprüfen, ob die aktuelle Kategorie Unterkategorien hat
        $has_children = isset($category['children']) && !empty($category['children']);

        // Rezepte für diese Kategorie anzeigen
        if (isset($recipes_by_category[$category['id']]) && !empty($recipes_by_category[$category['id']])) {
            foreach ($recipes_by_category[$category['id']] as $recipe) {
                echo '<li>';
                echo '<div class="recipe-item-container">'; // Neuer Container für Flexbox-Layout
                
                // Rezepttitel und Links in einem Flex-Container
                echo '<div class="recipe-main-info">';
                echo '<a href="'.ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=edit&id='.$recipe['id'].'" class="recipe-title-link">';
                echo '<span class="recipe-title">'.htmlspecialchars($recipe['title']).'</span>'; // Titel
                echo '</a>';
                
                // Links zum Bearbeiten und Löschen
                echo '<span class="recipe-actions">';
                echo '<a href="'.ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=edit&id='.$recipe['id'].'" class="edit-recipe-link" title="Rezept bearbeiten">';
                echo '<span class="dashicons dashicons-edit"></span> Bearbeiten'; // Oder nur Text, wenn keine Dashicons verfügbar
                echo '</a>';
                echo '<a href="'.ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=delete&id='.$recipe['id'].'" class="delete-recipe-link" title="Rezept löschen" onclick="return confirm(\'Sind Sie sicher, dass Sie das Rezept &quot;'.addslashes(htmlspecialchars($recipe['title'])).'&quot; löschen möchten?\');">';
                echo '<span class="dashicons dashicons-trash"></span> Löschen'; // Oder nur Text
                echo '</a>';
                echo '</span>'; // Ende recipe-actions
                echo '</div>'; // Ende recipe-main-info

                // Beschreibung unter dem Titel (falls vorhanden)
                if (!empty($recipe['description'])) {
                    echo '<div class="recipe-description">'.htmlspecialchars(truncateDescription($recipe['description'])).'</div>';
                }

                echo '</div>'; // Ende recipe-item-container
                echo '</li>';
            }
        } elseif (!$has_children) {
            echo '<li><small>Es sind noch keine Rezepte in dieser Kategorie vorhanden.</small></li>';
        }

        // Unterkategorien rekursiv anzeigen
        if ($has_children) {
            displayCategoriesAndRecipes($category['children'], $recipes_by_category, $database, $page_id, $level + 1, $category_number);
        }
        echo '</ul>';
        echo '</div>'; // Ende accordion-content
        echo '</div>'; // Ende accordion-item
        $counter++; // Zähler für die aktuelle Ebene erhöhen
    }
}

// Verlinkung auf den Adminbereich
global $admin;
if ($admin->is_authenticated() && $admin->get_permission('admintools') == true) {
    echo '<div class="admin-tools-link-container" >';
	echo '<a href="'.ADMIN_URL.'/admintools/tool.php?tool=mod_reifebuch" class="admin-tools-button">Zum Modul-Admin-Bereich/Kategorieverwaltung</a>';
    echo '</div>';
    
    }

//Anzeige der Dokumentation
echo '<div class="view-docs-button-container">';
echo '<div><a href="'.ADMIN_URL.'/pages/modify.php?page_id='.intval($_GET['page_id']).'&module=mod_reifebuch&action=view_docs" class="view-docs-button">Dokumentation</a></div>';
echo '</div>';


// Button "Neues Rezept hinzufügen" VOR dem Akkordeon
echo '<div class="add-recipe-button-container">';
echo '<a href="'.ADMIN_URL.'/pages/modify.php?page_id='.intval($_GET['page_id']).'&module=mod_reifebuch&action=edit" class="add-recipe-button">Neues Rezept hinzufügen</a>';
echo '</div>';


// Beginn des Akkordeon-Containers
echo '<div class="reifebuch-accordion">';

if (!empty($category_tree)) {
    displayCategoriesAndRecipes($category_tree, $recipes_by_category, $database, intval($_GET['page_id']), 0, ''); // Initialer Aufruf mit leerem Präfix
} else {
    echo '<p>Es sind noch keine Kategorien vorhanden.</p>';
}

echo '</div>'; // Ende reifebuch-accordion

// Button "Neues Rezept hinzufügen" NACH dem Akkordeon
echo '<div class="add-recipe-button-container">';
echo '<a href="'.ADMIN_URL.'/pages/modify.php?page_id='.intval($_GET['page_id']).'&module=mod_reifebuch&action=edit" class="add-recipe-button">Neues Rezept hinzufügen</a>';
echo '</div>';
?>
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/list_recipe_styles.css">
<script src="<?= WB_URL ?>/modules/mod_reifebuch/admin/js/list_recipe.js"></script>
