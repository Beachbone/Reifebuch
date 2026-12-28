<?php
/**
 * ReifeBuch 2 — admin tool (admin/admintools/tool.php?tool=reifebuch2)
 *
 * The core has already checked the tool permission; ReifeBuch also wants
 * the user to be an administrator.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

I::insertCssFile(WB_URL . '/modules/' . RB2_DIR . '/backend.css', 'head_late', [], 'rb2-backend-css');

if (!$admin->isAdmin()) {
    echo '<div class="alert alert-danger">' . htmlspecialchars(L_('MOD_REIFEBUCH2:ADMINS_ONLY')) . '</div>';
    return;
}

// tabs: key => [language key, Font Awesome 4.7 icon, stage]
$tabs = [
    'overview'   => ['TAB_OVERVIEW',   'fa-home',             8],
    'categories' => ['TAB_CATEGORIES', 'fa-folder-open',      2],
    'programs'   => ['TAB_PROGRAMS',   'fa-thermometer-half', 4],
    'tags'       => ['TAB_TAGS',       'fa-tags',             8],
    'io'         => ['TAB_IO',         'fa-exchange',         6],
    'settings'   => ['TAB_SETTINGS',   'fa-cog',              8],
];
$v1Present = rb2_v1_present($database);
if ($v1Present) {
    $tabs['v1'] = ['TAB_V1', 'fa-database', 7];
}

$tab = (string) ($_GET['tab'] ?? 'overview');
if (!isset($tabs[$tab])) {
    $tab = 'overview';
}

$vars = [
    'tab'        => $tab,
    'tabs'       => [],
    'stage'      => $tabs[$tab][2],
    'v1_present' => $v1Present,
];
foreach ($tabs as $key => [$label, $icon]) {
    $vars['tabs'][] = [
        'key'   => $key,
        'label' => L_('MOD_REIFEBUCH2:' . $label),
        'icon'  => $icon,
        'url'   => rb2_tool_url($key === 'overview' ? '' : $key),
    ];
}

if ($tab === 'overview') {
    // stage 1: check of the installation, replaced by the real overview in stage 8
    $tables = [];
    foreach (rb2_tables() as $t) {
        $exists   = $database->tableExists(rb2_table($t));
        $tables[] = [
            'name'   => 'mod_reifebuch2_' . $t,
            'exists' => $exists,
            'rows'   => $exists ? (int) $database->fetchValue('SELECT COUNT(*) FROM `' . rb2_table($t) . '`') : 0,
        ];
    }
    $vars['tables']      = $tables;
    $vars['all_present'] = !in_array(false, array_column($tables, 'exists'), true);
    $vars['db_driver']   = $database->getDriver();
    $vars['sections']    = $database->fetchAll(
        'SELECT s.`section_id`, s.`page_id`, p.`page_title`, p.`link`
           FROM `' . rb2_table('sections') . '` s
           LEFT JOIN `{TP}pages` p ON p.`page_id` = s.`page_id`
          ORDER BY p.`page_title`, s.`section_id`'
    );
    foreach ($vars['sections'] as &$s) {
        $s['edit_url'] = ADMIN_URL . '/pages/modify.php?page_id=' . (int) $s['page_id'] . '#' . SEC_ANCHOR . (int) $s['section_id'];
    }
    unset($s);
}

if ($tab === 'categories') {
    require_once __DIR__ . '/admin/tab_categories.php';
    $vars += rb2_tool_categories($database, $admin);
    I::insertJsFile(WB_URL . '/modules/' . RB2_DIR . '/js/categories.js', 'body_late', [], 'rb2-categories-js');
}

if ($tab === 'settings') {
    $rows = [];
    foreach (array_keys(rb2_setting_defaults()) as $key) {
        $value  = rb2_setting($key);
        $rows[] = [
            'name'  => RB2_DIR . '_' . $key,
            'value' => is_array($value) ? implode(', ', $value) : (string) $value,
        ];
    }
    $vars['settings'] = $rows;
}

echo rb2_render('tool.twig', $vars);
