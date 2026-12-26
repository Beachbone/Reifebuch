<?php
defined('WB_PATH') or die(header('Location: ../../index.php'));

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

// 2. Alle Rezepte mit ihren Kategorien abrufen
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
        $category_ids = explode(',', (string)($recipe['category_ids'] ?? ''));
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
        $category_number = $current_number_prefix . $counter . '.';

        echo '<div class="accordion-item">';
        echo '<button class="accordion-header" id="header-cat-'.$category['id'].'" aria-expanded="false" aria-controls="content-cat-'.$category['id'].'" data-level="'.$level.'">';
        echo '<span class="accordion-title">'.htmlspecialchars($category['name']).'</span>';
        echo '<span class="accordion-icon"></span>';
        echo '</button>';

        echo '<div class="accordion-content" id="content-cat-'.$category['id'].'" role="region" aria-labelledby="header-cat-'.$category['id'].'">';

        $has_children = isset($category['children']) && !empty($category['children']);

        if (isset($recipes_by_category[$category['id']]) && !empty($recipes_by_category[$category['id']])) {
            echo '<table class="sz-table rb-recipe-table">';
            foreach ($recipes_by_category[$category['id']] as $recipe) {
                $edit_url = ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=edit&id='.$recipe['id'];
                $del_url  = ADMIN_URL.'/pages/modify.php?page_id='.$page_id.'&module=mod_reifebuch&action=delete&id='.$GLOBALS['admin']->getIDKEY((int)$recipe['id'], 'reifebuch_recipe');
                echo '<tr>';
                echo '<td>';
                echo '<a href="'.$edit_url.'" class="rb-recipe-title">'.htmlspecialchars($recipe['title']).'</a>';
                if (!empty($recipe['description'])) {
                    echo '<div class="rb-recipe-desc">'.htmlspecialchars(truncateDescription($recipe['description'])).'</div>';
                }
                echo '</td>';
                echo '<td class="rb-recipe-actions">';
                echo '<a href="'.$edit_url.'" class="sz-action-btn sz-action-edit" title="Bearbeiten"><i class="fa fa-pencil"></i></a>';
                echo '<a href="'.$del_url.'" class="sz-action-btn sz-action-delete" title="Löschen" onclick="return confirm(\'Rezept &quot;'.addslashes(htmlspecialchars($recipe['title'])).'&quot; wirklich löschen?\')"><i class="fa fa-trash-o"></i></a>';
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } elseif (!$has_children) {
            echo '<p class="rb-no-recipes">Noch keine Rezepte in dieser Kategorie.</p>';
        }

        if ($has_children) {
            displayCategoriesAndRecipes($category['children'], $recipes_by_category, $database, $page_id, $level + 1, $category_number);
        }

        echo '</div>'; // accordion-content
        echo '</div>'; // accordion-item
        $counter++;
    }
}

global $admin;
$page_id_safe = intval($_GET['page_id']);
$base_url = ADMIN_URL.'/pages/modify.php?page_id='.$page_id_safe.'&module=mod_reifebuch';
?>
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">

<div class="sz-wrap">
    <div class="sz-stack">

        <div class="sz-card-inner">
            <div class="sz-list-topbar">
                <div class="sz-section-title">
                    <i class="fa fa-book"></i> Alle Rezepte
                </div>
                <a href="<?= $base_url ?>&action=edit" class="sz-btn-primary">
                    <i class="fa fa-plus"></i> Neues Rezept
                </a>
            </div>

            <?php if ($admin->is_authenticated() && $admin->get_permission('admintools') == true): ?>
            <div class="rb-meta-links">
                <a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch" class="sz-back-link">
                    <i class="fa fa-cog"></i> Kategorieverwaltung
                </a>
                <a href="<?= $base_url ?>&action=view_docs" class="sz-back-link">
                    <i class="fa fa-file-text-o"></i> Dokumentation
                </a>
            </div>
            <?php endif; ?>

            <?php if (!empty($category_tree)): ?>
            <div class="reifebuch-accordion">
                <?php displayCategoriesAndRecipes($category_tree, $recipes_by_category, $database, $page_id_safe, 0, ''); ?>
            </div>
            <?php else: ?>
            <div class="sz-empty">
                <div class="sz-empty-icon"><i class="fa fa-folder-open-o"></i></div>
                <div class="sz-empty-title">Keine Kategorien vorhanden</div>
                <div class="sz-empty-sub">Bitte zuerst Kategorien in der Kategorieverwaltung anlegen.</div>
            </div>
            <?php endif; ?>

        </div>

        <a href="<?= $base_url ?>&action=edit" class="sz-save-btn" style="display:block;text-align:center;text-decoration:none;line-height:52px">
            <i class="fa fa-plus"></i> Neues Rezept hinzufügen
        </a>

    </div>
</div>
<script src="<?= WB_URL ?>/modules/mod_reifebuch/admin/js/list_recipe.js"></script>
