<?php
/**
 * ReifeBuch 2 — data for the tab "Categories" of the admin tool
 *
 * GET cat=<id>   form of a category
 *     new=<id>   form for a new category below <id> (0 = top level)
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

function rb2_tool_categories(Database $db, Admin $admin): array
{
    $maxDepth = max(1, (int) rb2_setting('max_depth'));
    $byId     = Rb2Categories::all($db);
    $flat     = Rb2Categories::flat($byId);
    $map      = Rb2Categories::childMap($byId);

    // what came back from a failed save
    $posted = $_SESSION['rb2_category_form'] ?? null;
    unset($_SESSION['rb2_category_form']);

    $sel       = (int) ($_GET['cat'] ?? 0);
    $newParent = isset($_GET['new']) ? (int) $_GET['new'] : null;
    if ($sel !== 0 && !isset($byId[$sel])) {
        $sel = 0;
    }
    if ($newParent !== null && $newParent !== 0 && !isset($byId[$newParent])) {
        $newParent = 0;
    }

    $mode = $sel ? 'edit' : ($newParent !== null ? 'new' : 'none');
    $vars = [
        'cat_mode'      => $mode,
        'cat_tree'      => rb2_category_nest($flat),
        'cat_selected'  => $sel,
        'cat_max_depth' => $maxDepth,
        'cat_save_url'  => WB_URL . '/modules/' . RB2_DIR . '/admin/categories_save.php',
        'cat_base_url'  => rb2_tool_url('categories'),
        'cat_ftan'      => $admin->getFTAN(),
        'cat_total'     => count($byId),
    ];

    if ($mode === 'none') {
        return $vars;
    }

    // the "new" button below the open category, if a level is left
    $id     = $mode === 'edit' ? $sel : 0;
    $parent = $mode === 'edit' ? $byId[$sel]['parent_id'] : $newParent;
    if ($mode === 'new' && Rb2Categories::depth($byId, $parent) + 1 > $maxDepth) {
        $vars['cat_too_deep'] = true;
    }

    $values = $mode === 'edit'
        ? $byId[$sel] + ['slug_in' => $byId[$sel]['slug']]
        : ['name' => '', 'slug' => '', 'slug_in' => '', 'parent_id' => $parent, 'description' => '', 'visible' => 1, 'image' => ''];
    $errors = [];
    if (is_array($posted) && (int) $posted['id'] === $id) {
        $values = array_merge($values, $posted['data']);
        $errors = $posted['errors'];
    }

    $choices = Rb2Categories::parentChoices($byId, $id, $maxDepth);
    foreach ($choices as &$c) {
        $c['label'] = $c['id'] === 0
            ? L_('MOD_REIFEBUCH2:TOP_LEVEL')
            : str_repeat('– ', $c['depth'] - 1) . $c['label'];
    }
    unset($c);

    $area = Rb2Categories::imageArea();

    $blocker = $mode === 'edit' ? Rb2Categories::deleteBlocker($byId, $sel) : null;

    $vars += [
        'cat_id'        => $id,
        'cat_values'    => $values,
        'cat_errors'    => array_map(fn ($k) => L_('MOD_REIFEBUCH2:' . $k), $errors),
        'cat_choices'   => $choices,
        'cat_path'      => array_map(fn ($pid) => ['id' => $pid, 'name' => $byId[$pid]['name']], Rb2Categories::path($byId, $mode === 'edit' ? $sel : $parent)),
        'cat_image'     => $area->render('image', $values['image'] !== '' ? [$values['image']] : [], L_('MOD_REIFEBUCH2:IMAGE')),
        'cat_can_child' => $mode === 'edit' && Rb2Categories::depth($byId, $sel) < $maxDepth,
        'cat_children'  => $mode === 'edit' ? count($map[$sel] ?? []) : 0,
        'cat_blocker'   => $blocker === null ? '' : sprintf(L_('MOD_REIFEBUCH2:BLOCK_' . $blocker[0]), $blocker[1]),
    ];
    return $vars;
}

/** Flat list in tree order (with depth) → nested list with `children`. */
function rb2_category_nest(array $flat): array
{
    $root  = [];
    $stack = [&$root];
    foreach ($flat as $c) {
        $c['children'] = [];
        $level = $c['depth'];
        // go up to the list of this depth
        while (count($stack) > $level) {
            array_pop($stack);
        }
        $list = &$stack[count($stack) - 1];
        $list[] = $c;
        $stack[] = &$list[count($list) - 1]['children'];
        unset($list);
    }
    return $root;
}
