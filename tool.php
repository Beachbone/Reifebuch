<?php
/**
 * ReifeBuch WBCE Module - Admin Tool
 * Copyright (C) 2025 Jürgen Auerbach <J.Auerbach@b50.de>
 * Licensed under GPL v2 - see LICENSE file for details.
 */

defined('WB_PATH') or die(header('Location: ../../index.php'));

// OPF-Backend-Filter deaktivieren: er entfernt <input type="hidden"> und Token-Parameter
// aus der Modulausgabe und bricht CSRF-Schutz (FTAN). Kein Droplet/WBLink-Bedarf im Admin.
if (!defined('WB_OPF_BE_OFF')) {
    define('WB_OPF_BE_OFF', true);
}

$action = isset($_GET['action']) ? $_GET['action'] : 'categories_list';
$module_admin_base_path = WB_PATH.'/modules/mod_reifebuch/admin/';

?>
<div class="reifebuch-admin">
    <h2>ReifeBuch Modulverwaltung</h2>

    <ul class="admin-menu">
        <li><a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=categories_list" class="<?= ($action == 'categories_list' || $action == 'category_add' || $action == 'category_edit' || $action == 'category_delete' ? 'active' : '') ?>">Kategorien verwalten</a></li>
        <li><a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=settings" class="<?= ($action == 'settings' ? 'active' : '') ?>">Einstellungen</a></li>
        <li><a href="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=cleanup_database" class="<?= ($action == 'cleanup_database' ? 'active' : '') ?>">Datenbank aufräumen</a></li>
    </ul>

    <?php
    switch ($action) {
        case 'categories_list':
        case 'category_delete':
            require_once $module_admin_base_path . 'categories/list.php';
            break;
        case 'categories_add':
            require_once $module_admin_base_path . 'categories/add.php';
            break;
        case 'categories_edit':
            require_once $module_admin_base_path . 'categories/edit.php';
            break;
        case 'settings':
            require_once $module_admin_base_path . 'settings.php';
            break;
        case 'cleanup_database':
            require_once $module_admin_base_path . 'cleanup.php';
            break;
        default:
            echo '<p>Willkommen im ReifeBuch Backend!</p>';
            echo '<p>Wählen Sie eine Option aus dem oberen Menü.</p>';
            break;
    }
    ?>
</div>

<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">