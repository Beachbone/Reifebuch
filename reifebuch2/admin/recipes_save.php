<?php
/**
 * ReifeBuch 2 — actions from the explorer of the page section
 *
 * POST with the form token, page_id and section_id, and one of:
 *   duplicate=<recipe id>   copy as a draft, then open the copy
 *   delete=<recipe id>      delete with everything that belongs to it
 * plus the state of the list (rb2_cat, rb2_sub, rb2_status, rb2_sort, rb2_p)
 * to go back to the same place.
 *
 * modules/admin.php checks the login, the right to modify pages, the rights
 * on this page, and that the section belongs to it.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

require dirname(__DIR__, 3) . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . ADMIN_URL . '/pages/index.php');
    exit;
}

$admin_header = false;
require WB_PATH . '/modules/admin.php';   // $admin, $page_id, $section_id

require_once dirname(__DIR__) . '/functions.inc.php';
require_once __DIR__ . '/section_explorer.php';

$page_id    = (int) $page_id;
$section_id = (int) $section_id;
$state      = rb2_explorer_state($_POST);
$back       = rb2_explorer_url($page_id, $section_id, $state);

// the section must be one of ours (admin.php checked that it is on this page)
$module = (string) $database->fetchValue('SELECT `module` FROM `{TP}sections` WHERE `section_id` = ?', [$section_id]);
if ($module !== RB2_DIR) {
    rb2_leave(L_('MESSAGE:PAGES_INSUFFICIENT_PERMISSIONS'), ADMIN_URL . '/pages/modify.php?page_id=' . $page_id, 'error');
}
if (!$admin->checkFTAN()) {
    rb2_leave(L_('MESSAGE:GENERIC_SECURITY_ACCESS'), $back, 'error');
}

$do = isset($_POST['duplicate']) ? 'duplicate' : (isset($_POST['delete']) ? 'delete' : '');
$id = (int) ($_POST[$do] ?? 0);
$recipe = $id > 0 ? Rb2Recipes::get($database, $id) : null;

if ($do === '' || $recipe === null) {
    rb2_leave(L_('MOD_REIFEBUCH2:ERR_RECIPE_MISSING'), $back, 'error');
}

try {
    if ($do === 'duplicate') {
        $copy = Rb2Recipes::duplicate($database, $id, (int) $admin->get_user_id(), L_('MOD_REIFEBUCH2:COPY_OF'));
        rb2_leave(
            sprintf(L_('MOD_REIFEBUCH2:RECIPE_COPIED'), htmlspecialchars($recipe['title'])),
            rb2_explorer_url($page_id, $section_id, $state, ['recipe' => $copy])
        );
    }
    Rb2Recipes::delete($database, $id);
    rb2_leave(sprintf(L_('MOD_REIFEBUCH2:RECIPE_DELETED'), htmlspecialchars($recipe['title'])), $back);
} catch (Throwable $e) {
    rb2_leave(L_('TEXT:ERROR') . ': ' . htmlspecialchars($e->getMessage()), $back, 'error');
}
