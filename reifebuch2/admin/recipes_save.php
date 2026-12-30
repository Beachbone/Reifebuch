<?php
/**
 * ReifeBuch 2 — actions from the explorer of the page section
 *
 * POST with the form token, page_id and section_id, and one of:
 *   save=1                  the recipe form (id = 0 for a new recipe)
 *   parse=1|steps           split ing_paste or step_paste, answer JSON (preview of "paste a list")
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

// "paste a list": the preview asks how the server splits the text (JSON)
if (isset($_POST['parse'])) {
    rb2_json(['ok' => true, 'items' => $_POST['parse'] === 'steps'
        ? Rb2Steps::parse((string) ($_POST['step_paste'] ?? ''))
        : Rb2Ingredients::parse((string) ($_POST['ing_paste'] ?? ''), (array) rb2_setting('units'))]);
}

if (isset($_POST['save'])) {
    rb2_save_recipe_form($database, $admin, $page_id, $section_id, $state);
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
    try {
        Rb2Images::removeFolder($id);
    } catch (Throwable $e) {
        // the recipe is gone; its folder stays until someone deletes it in the media library
        if (function_exists('log_err')) {
            log_err('ReifeBuch 2: images of recipe ' . $id . ': ' . $e->getMessage());
        }
    }
    rb2_leave(sprintf(L_('MOD_REIFEBUCH2:RECIPE_DELETED'), htmlspecialchars($recipe['title'])), $back);
} catch (Throwable $e) {
    rb2_leave(L_('TEXT:ERROR') . ': ' . htmlspecialchars($e->getMessage()), $back, 'error');
}

/**
 * The recipe form: check, then save and stay in the form; with errors back
 * into the form, with everything typed (through the session).
 */
function rb2_save_recipe_form(Database $db, Admin $admin, int $pageId, int $sectionId, array $state): never
{
    $form    = Rb2RecipeForm::read($_POST);
    $current = null;
    if ($form['id'] > 0) {
        $current = Rb2Recipes::get($db, $form['id']);
        if ($current === null) {
            rb2_leave(L_('MOD_REIFEBUCH2:ERR_RECIPE_MISSING'), rb2_explorer_url($pageId, $sectionId, $state), 'error');
        }
        $form = Rb2Images::read($form, $_POST, $sectionId);
    }
    $formUrl = $current
        ? rb2_explorer_url($pageId, $sectionId, $state, ['recipe' => $form['id'], 'view' => 'edit'])
        : rb2_explorer_url($pageId, $sectionId, $state, ['new' => max(0, $state['cat'])]);

    [$data, $errors] = Rb2RecipeForm::validate($db, $form, $current, Rb2Categories::all($db), $admin->isAdmin());
    if ($errors) {
        $_SESSION['rb2_recipe_form'] = ['section' => $sectionId, 'id' => $form['id'], 'values' => $form, 'errors' => $errors];
        rb2_leave(L_('MOD_REIFEBUCH2:ERR_FORM'), $formUrl, 'error');
    }
    try {
        $id = Rb2RecipeForm::save($db, $data, $current, (int) $admin->get_user_id());
    } catch (Throwable $e) {
        $_SESSION['rb2_recipe_form'] = ['section' => $sectionId, 'id' => $form['id'], 'values' => $form, 'errors' => []];
        rb2_leave(L_('TEXT:ERROR') . ': ' . htmlspecialchars($e->getMessage()), $formUrl, 'error');
    }
    if ($current !== null) {
        try {
            Rb2Images::tidy($db, $id, $sectionId);
        } catch (Throwable $e) {
            // unused files stay until the next save
        }
    }
    rb2_leave(
        sprintf(L_('MOD_REIFEBUCH2:RECIPE_SAVED'), htmlspecialchars($data['title'])),
        rb2_explorer_url($pageId, $sectionId, $state, ['recipe' => $id, 'view' => 'edit'])
    );
}
