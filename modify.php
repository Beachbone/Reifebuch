<?php
/**
 * ReifeBuch WBCE Module - Modify Handler
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

if (!defined('WB_PATH')) die(header('Location: ../../index.php'));

// Verify admin object availability
if (!isset($admin) || !is_object($admin)) {
    die(header('Location: ../../index.php'));
}

// Get action parameter
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$recipe_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$admin_path = WB_PATH.'/modules/mod_reifebuch/admin/recipes/';

// Load appropriate file based on action
switch ($action) {
    case 'edit':
        require_once $admin_path . 'edit_recipe.php';
        break;
    case 'delete':
        require_once $admin_path . 'delete_recipe.php';
        break;
    case 'view_docs':
        require(WB_PATH.'/modules/mod_reifebuch/doc_viewer.php');
        break;
    case 'list':
    default:
        require_once $admin_path . 'list_recipe.php';
        break;
}
?>