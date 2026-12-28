<?php
/**
 * ReifeBuch 2 — saves categories (admin tool, tab "Categories")
 *
 * POST, always with the form token:
 *   do=save    id (0 = new), name, slug, parent_id, description, visible, image
 *   do=delete  id
 *   do=order   parent_id, ids ("12,7,9", top to bottom) — sent by script, answers JSON
 *
 * A form gets a redirect back with a toast. Invalid input goes back into the
 * form through the session, so nothing typed is lost.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

require dirname(__DIR__, 3) . '/config.php';

// login and the right for admin tools; no page frame, the answer is a redirect or JSON
$admin = new Admin('admintools', 'admintools', false);

require_once dirname(__DIR__) . '/functions.inc.php';

$isScript = BackendAjax::isAjax();
$do       = (string) ($_POST['do'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$admin->hasToolPermission(RB2_DIR) || !$admin->isAdmin()) {
    if ($isScript) {
        BackendAjax::deny(BackendAjax::FORBIDDEN);
    }
    header('Location: ' . ADMIN_URL . '/admintools/index.php');
    exit;
}
if (!$admin->checkFTAN()) {
    if ($isScript) {
        BackendAjax::deny(BackendAjax::TOKEN_EXPIRED);
    }
    rb2_leave(L_('MESSAGE:GENERIC_SECURITY_ACCESS'), rb2_tool_url('categories'), 'error');
}

$maxDepth = max(1, (int) rb2_setting('max_depth'));
$byId     = Rb2Categories::all($database);
$id       = (int) ($_POST['id'] ?? 0);

if ($id !== 0 && !isset($byId[$id])) {
    $isScript
        ? rb2_json(['ok' => false, 'message' => L_('MOD_REIFEBUCH2:ERR_CAT_MISSING')], 404)
        : rb2_leave(L_('MOD_REIFEBUCH2:ERR_CAT_MISSING'), rb2_tool_url('categories'), 'error');
}

switch ($do) {

    case 'save':
        [$data, $errors] = Rb2Categories::validate($database, $byId, $_POST, $id, $maxDepth);
        $area  = Rb2Categories::imageArea();
        $paths = $area->paths($_POST['image'] ?? '');
        $image = $paths[0] ?? '';
        $back  = rb2_tool_url('categories') . ($id ? '&cat=' . $id : '&new=' . $data['parent_id']);

        if ($errors) {
            $_SESSION['rb2_category_form'] = ['id' => $id, 'data' => $data + ['image' => $image, 'slug_in' => (string) ($_POST['slug'] ?? '')], 'errors' => $errors];
            rb2_leave(L_('MOD_REIFEBUCH2:ERR_FORM'), $back, 'error');
        }
        try {
            $id = Rb2Categories::save($database, $byId, $data, $id, $image);
        } catch (Throwable $e) {
            $_SESSION['rb2_category_form'] = ['id' => (int) ($_POST['id'] ?? 0), 'data' => $data + ['image' => $image, 'slug_in' => (string) ($_POST['slug'] ?? '')], 'errors' => []];
            rb2_leave(L_('TEXT:ERROR') . ': ' . htmlspecialchars($e->getMessage()), $back, 'error');
        }
        $area->removeUnused(Rb2Categories::imagePaths($database));
        rb2_leave(sprintf(L_('MOD_REIFEBUCH2:CAT_SAVED'), htmlspecialchars($data['name'])), rb2_tool_url('categories') . '&cat=' . $id);

    case 'delete':
        $blocker = Rb2Categories::deleteBlocker($byId, $id);
        if ($id === 0 || $blocker !== null) {
            rb2_leave(L_('MOD_REIFEBUCH2:ERR_NOT_EMPTY'), rb2_tool_url('categories') . '&cat=' . $id, 'error');
        }
        $parent = $byId[$id]['parent_id'];
        Rb2Categories::delete($database, $id);
        Rb2Categories::imageArea()->removeUnused(Rb2Categories::imagePaths($database));
        rb2_leave(sprintf(L_('MOD_REIFEBUCH2:CAT_DELETED'), htmlspecialchars($byId[$id]['name'])), rb2_tool_url('categories') . ($parent ? '&cat=' . $parent : ''));

    case 'order':
        $parent = (int) ($_POST['parent_id'] ?? 0);
        $ids    = is_string($_POST['ids'] ?? null) ? array_map('intval', explode(',', $_POST['ids'])) : [];
        if (!Rb2Categories::reorder($database, $byId, $parent, $ids)) {
            rb2_json(['ok' => false, 'message' => L_('MOD_REIFEBUCH2:ERR_ORDER_OUTDATED')], 409);
        }
        rb2_json(['ok' => true, 'message' => L_('MOD_REIFEBUCH2:ORDER_SAVED')]);

    default:
        rb2_leave(L_('TEXT:ERROR'), rb2_tool_url('categories'), 'error');
}
