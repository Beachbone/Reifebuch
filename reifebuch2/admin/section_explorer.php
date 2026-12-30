<?php
/**
 * ReifeBuch 2 — the explorer of the page section (backend): what modify.twig needs
 *
 * GET (all optional, the page stays admin/pages/modify.php?page_id=…):
 *   rb2_cat     category: 0 = all recipes, -1 = recipes in no category
 *   rb2_sub     1 = with subcategories (default), 0 = only this category
 *   rb2_status  '' | draft | published
 *   rb2_sort    title | updated
 *   rb2_p       page of the list
 *   rb2_recipe  an open recipe, rb2_view show | edit
 *   rb2_new     a new recipe in this category
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/tab_categories.php';   // rb2_category_nest()

/** The state of the list, from GET or from the POST of an action (only known values). */
function rb2_explorer_state(array $in): array
{
    $status = (string) ($in['rb2_status'] ?? '');
    $sort   = (string) ($in['rb2_sort'] ?? '');
    return [
        'cat'    => max(-1, (int) ($in['rb2_cat'] ?? 0)),
        'sub'    => ($in['rb2_sub'] ?? '1') === '0' ? 0 : 1,
        'status' => in_array($status, Rb2Recipes::STATUSES, true) ? $status : '',
        'sort'   => in_array($sort, Rb2Recipes::SORTS, true) ? $sort : 'title',
        'p'      => max(1, (int) ($in['rb2_p'] ?? 1)),
    ];
}

/** Address of the page section with this state (defaults are left out). */
function rb2_explorer_url(int $pageId, int $sectionId, array $state, array $extra = []): string
{
    $q = ['page_id' => $pageId];
    foreach (['cat' => 0, 'sub' => 1, 'status' => '', 'sort' => 'title', 'p' => 1] as $k => $default) {
        if (isset($state[$k]) && $state[$k] !== $default) {
            $q['rb2_' . $k] = $state[$k];
        }
    }
    foreach ($extra as $k => $v) {
        $q['rb2_' . $k] = $v;
    }
    return ADMIN_URL . '/pages/modify.php?' . http_build_query($q) . '#rb2_' . $sectionId;
}

function rb2_section_explorer(Database $db, Admin $admin, int $pageId, int $sectionId): array
{
    $state  = rb2_explorer_state($_GET);
    $byId   = Rb2Categories::all($db);
    $brief  = Rb2Recipes::brief($db);
    $counts = Rb2Recipes::counts($byId, $brief);
    $none   = Rb2Recipes::uncategorized($brief);
    $map    = Rb2Categories::childMap($byId);

    if ($state['cat'] > 0 && !isset($byId[$state['cat']])) {
        $state['cat'] = 0;
    }
    if ($state['cat'] === -1 && $none === []) {
        $state['cat'] = 0;
    }

    // recipes as leaves of the tree: [category id => [ {id, title, status} ]]
    $leaves = [];
    foreach ($brief as $r) {
        foreach ($r['cats'] as $cid) {
            $leaves[$cid][] = ['id' => $r['id'], 'title' => $r['title'], 'status' => $r['status']];
        }
    }
    $flat = Rb2Categories::flat($byId);
    foreach ($flat as &$c) {
        $c['total']  = $counts[$c['id']] ?? 0;
        $c['leaves'] = $leaves[$c['id']] ?? [];
    }
    unset($c);

    $listState = $state;
    unset($listState['p']);
    $urlOf = fn (array $extra = [], ?array $st = null): string => rb2_explorer_url($pageId, $sectionId, $st ?? $listState, $extra);

    $vars = [
        'section_id'  => $sectionId,
        'page_id'     => $pageId,
        'state'       => $state,
        'tree'        => rb2_category_nest($flat),
        'total'       => count($brief),
        'uncat_count' => count($none),
        'uncat_list'  => array_map(fn (int $id): array => $brief[$id], $none),
        'url_all'     => $urlOf([], ['cat' => 0] + $listState),
        'url_uncat'   => $urlOf([], ['cat' => -1] + $listState),
        'save_url'    => WB_URL . '/modules/' . RB2_DIR . '/admin/recipes_save.php',
        'ftan'        => $admin->getFTAN(),
        'is_admin'    => $admin->isAdmin(),
        'tool_url'    => rb2_tool_url('categories'),
        'show_program'=> (int) rb2_setting('use_programs') === 1,
        'mode'        => 'list',
    ];
    // tree links keep the list state; "rb2_cat=" is appended by the template
    $vars['url_tree'] = ADMIN_URL . '/pages/modify.php?' . http_build_query(['page_id' => $pageId]
        + array_filter(['rb2_sub' => $listState['sub'] ? null : 0, 'rb2_status' => $listState['status'] ?: null,
                        'rb2_sort' => $listState['sort'] === 'title' ? null : $listState['sort']], fn ($v) => $v !== null));
    $vars['anchor'] = '#rb2_' . $sectionId;
    $pathOf = fn (int $id): array => array_map(fn (int $c): array => ['id' => $c, 'name' => $byId[$c]['name']], Rb2Categories::path($byId, $id));

    $pageLink = (string) $db->fetchValue('SELECT `link` FROM `{TP}pages` WHERE `page_id` = ?', [$pageId]);
    $viewBase = $pageLink !== '' ? $admin->page_link($pageLink) : '';

    $recipeId = (int) ($_GET['rb2_recipe'] ?? 0);
    $recipe   = $recipeId ? Rb2Recipes::get($db, $recipeId) : null;

    if ($recipe !== null) {
        // one recipe: show or edit; the tree marks its main category
        $cats = Rb2Recipes::categoriesOf($db, $recipeId);
        $main = $cats ? (int) $cats[0]['id'] : 0;
        if ($state['cat'] === 0 || ($state['cat'] > 0 && !in_array($state['cat'], array_map('intval', array_column($cats, 'id')), true))) {
            $state['cat'] = $main;
            $listState['cat'] = $main;
        }
        $vars['mode']   = ($_GET['rb2_view'] ?? '') === 'edit' ? 'edit' : 'show';
        $images = $vars['mode'] === 'show' ? Rb2Images::load($db, $recipeId) : ['main' => [], 'gallery' => [], 'step' => []];
        $vars['state']  = $state;
        $vars['recipe'] = [
            'id'       => $recipeId,
            'title'    => $recipe['title'],
            'slug'     => $recipe['slug'],
            'status'   => $recipe['status'],
            'teaser'   => $recipe['teaser'],
            'program'  => $recipe['program_id'] ? (string) $db->fetchValue('SELECT `name` FROM `' . rb2_table('programs') . '` WHERE `id` = ?', [(int) $recipe['program_id']]) : '',
            'prog'     => $recipe['program_id'] ? Rb2Programs::load($db, (int) $recipe['program_id']) : null,
            'cats'     => $cats,
            'tags'     => Rb2Recipes::tagsOf($db, $recipeId),
            'ing'      => array_values(array_filter(Rb2Ingredients::load($db, $recipeId), fn (array $g): bool => $g['rows'] !== [])),
            'steps'    => rb2_show_steps($db, $recipeId, $images),
            'main_img' => $images['main'] ? rb2_show_image($images['main'][0]) : null,
            'gallery'  => array_map('rb2_show_image', $images['gallery']),
            'base'     => $recipe['base_qty'] === null ? '' : trim(Rb2RecipeForm::formatNumber((float) $recipe['base_qty']) . ' ' . $recipe['base_unit']),
            'updated'  => rb2_explorer_date((int) $recipe['updated_at']),
            'updated_name' => (string) $db->fetchValue('SELECT `display_name` FROM `{TP}users` WHERE `user_id` = ?', [(int) $recipe['updated_by']]),
            'view_url' => $viewBase !== '' ? $viewBase . '?recipe=' . rawurlencode($recipe['slug']) : '',
        ];
        $vars['path']     = $main ? $pathOf($main) : [];
        $vars['url_show'] = $urlOf(['recipe' => $recipeId], $listState);
        $vars['url_edit'] = $urlOf(['recipe' => $recipeId, 'view' => 'edit'], $listState);
        $vars['url_back'] = $urlOf([], $listState);
        if ($vars['mode'] === 'edit') {
            $vars += rb2_recipe_form_vars($db, $admin, $sectionId, $recipe, 0, $byId);
            $vars['url_cancel'] = $vars['url_show'];
        }
        return $vars;
    }

    if (isset($_GET['rb2_new'])) {
        $newCat = (int) $_GET['rb2_new'];
        $vars['mode']     = 'new';
        $vars['state']    = ['cat' => isset($byId[$newCat]) ? $newCat : 0] + $state;
        $vars['path']     = isset($byId[$newCat]) ? $pathOf($newCat) : [];
        $vars['url_back'] = $urlOf([], ['cat' => $vars['state']['cat']] + $listState);
        $vars['url_cancel'] = $vars['url_back'];
        $vars += rb2_recipe_form_vars($db, $admin, $sectionId, null, $vars['state']['cat'], $byId);
        return $vars;
    }

    // the list
    if ($state['cat'] > 0) {
        $cats = $state['sub'] ? Rb2Categories::subtree($map, $state['cat']) : [$state['cat']];
        $vars['path'] = $pathOf($state['cat']);
        $vars['cat_name']  = $byId[$state['cat']]['name'];
        $vars['cat_has_children'] = !empty($map[$state['cat']]);
    } else {
        $cats = $state['cat'] === -1 ? [] : null;
        $vars['path'] = [];
    }
    $list = Rb2Recipes::listing($db, ['cats' => $cats,
        'status' => $state['status'], 'sort' => $state['sort'], 'page' => $state['p']]);

    foreach ($list['rows'] as &$row) {
        $row['url_show']   = $urlOf(['recipe' => $row['id']]);
        $row['url_edit']   = $urlOf(['recipe' => $row['id'], 'view' => 'edit']);
        $row['view_url']   = $viewBase !== '' ? $viewBase . '?recipe=' . rawurlencode($row['slug']) : '';
        $row['image_url']  = $row['image'] ? WB_URL . MEDIA_DIRECTORY . '/' . str_replace('%2F', '/', rawurlencode($row['image'])) : '';
        $row['updated']    = rb2_explorer_date($row['updated_at']);
    }
    unset($row);

    $pages = [];
    for ($p = 1; $p <= $list['pages']; $p++) {
        $pages[] = ['n' => $p, 'url' => rb2_explorer_url($pageId, $sectionId, ['p' => $p] + $listState), 'current' => $p === $list['page']];
    }

    $vars['state']['p'] = $list['page'];
    $vars['rows']       = $list['rows'];
    $vars['list_total'] = $list['total'];
    $vars['pages']      = $list['pages'] > 1 ? $pages : [];
    $vars['url_new']    = $urlOf(['new' => max(0, $state['cat'])]);
    $vars['filter_url'] = ADMIN_URL . '/pages/modify.php';
    return $vars;
}

/**
 * What the recipe form needs: values (from the session after errors, else
 * saved ones), errors per field and per tab, choices for categories, tags, units.
 */
function rb2_recipe_form_vars(Database $db, Admin $admin, int $sectionId, ?array $recipe, int $category, array $byId): array
{
    $id     = $recipe ? (int) $recipe['id'] : 0;
    $values = Rb2RecipeForm::values($db, $recipe, $category);
    $errors = [];

    // a form sent back with errors: only for this section and this recipe, shown once
    $back = $_SESSION['rb2_recipe_form'] ?? null;
    if (is_array($back) && ($back['section'] ?? 0) === $sectionId && ($back['id'] ?? -1) === $id) {
        $values = $back['values'];
        $errors = $back['errors'];
        if ($recipe !== null) {
            // saving again after "changed meanwhile" overwrites, knowingly
            $values['stamp'] = (int) $recipe['updated_at'];
        }
    }
    unset($_SESSION['rb2_recipe_form']);

    // texts per field, and the list for the summary with the field to jump to
    $fid = 'rb2f-' . $sectionId . '-';
    $targets = ['title' => 'title', 'slug' => 'slug', 'teaser' => 'teaser', 'source_label' => 'source_label',
                'source_url' => 'source_url', 'cats' => 'cat-search', 'tags' => 'tags', 'work' => 'work_qty',
                'wait' => 'wait_qty', 'base_qty' => 'base_qty', 'base_unit' => 'base_unit'];
    $text = [];
    $list = [];
    $tabErrors = [];
    foreach ($errors as $field => $key) {
        $field = (string) $field;
        if ($field === 'stamp' && $recipe !== null) {
            $msg = sprintf(L_('MOD_REIFEBUCH2:ERR_CHANGED'), (string) $db->fetchValue('SELECT `display_name` FROM `{TP}users` WHERE `user_id` = ?', [(int) $recipe['updated_by']]));
        } elseif (is_array($key)) {
            $msg = sprintf(L_('MOD_REIFEBUCH2:' . $key[0]), $key[1]);
        } else {
            $msg = L_('MOD_REIFEBUCH2:' . $key);
        }
        $text[$field] = $msg;
        $tab = Rb2RecipeForm::tabOf($field);
        $tabErrors[$tab] = true;
        $target = $targets[$field] ?? '';
        if (preg_match('/^ing\.(\d+)$/', $field, $m)) {
            $target = 'ing-' . $m[1] . '-name';
        } elseif (str_starts_with($field, 'ingg.')) {
            $target = 'ingg-' . substr($field, 5) . '-title';
        } elseif (preg_match('/^step\.(\d+)$/', $field, $m)) {
            $target = 'step-' . $m[1] . '-text';
        } elseif (str_starts_with($field, 'stepg.')) {
            $target = 'stepg-' . substr($field, 6) . '-title';
        } elseif (preg_match('/^stepimg\.(\d+)$/', $field, $m)) {
            $target = 'step-' . $m[1] . '-img';
        } elseif (str_starts_with($field, 'img.')) {
            $target = str_starts_with($field, 'img.main') ? 'img-main' : 'img-gallery';
        } elseif ($field === 'program') {
            $target = 'program';
        } elseif (preg_match('/^pstep\.(\d+)$/', $field, $m)) {
            $target = 'pstep-' . $m[1] . '-dq';
        } elseif (str_starts_with($field, 'pstep.')) {
            $target = 'prog-steps';
        } elseif ($field === 'prog.shared') {
            $target = 'prog-mode-edit';
        } elseif (str_starts_with($field, 'prog.')) {
            $target = 'prog-' . substr($field, 5);
        }
        $list[] = ['text' => $msg, 'target' => $target !== '' ? $fid . $target : '', 'tab' => $tab];
    }
    $firstTab = 'basics';
    foreach (Rb2RecipeForm::TABS as $t) {
        if (isset($tabErrors[$t])) {
            $firstTab = $t;
            break;
        }
    }

    // categories as a flat tree with the path as label for the search
    $choices = [];
    foreach (Rb2Categories::flat($byId) as $c) {
        $choices[] = [
            'id'    => $c['id'],
            'name'  => $c['name'],
            'depth' => $c['depth'],
            'path'  => implode(' › ', array_map(fn (int $p): string => $byId[$p]['name'], Rb2Categories::path($byId, $c['id']))),
        ];
    }

    $units = rb2_setting('units');
    $units = is_array($units) ? $units : array_filter(array_map('trim', explode(',', (string) $units)));

    $values['step'] = rb2_number_steps($values['step']);
    $stepCount = array_sum(array_map(fn (array $g): int => count($g['rows']), $values['step']));
    $stepNext  = 1 + max([-1, ...array_merge(...array_map(fn (array $g): array => array_column($g['rows'], 'n'), $values['step']))]);

    // images: only for a saved recipe, its folder needs the id
    $img = ['main' => '', 'gallery' => '', 'step_blank' => [], 'step_tpl' => ''];
    if ($id > 0) {
        $one = Rb2Images::area($id, $sectionId, 1);
        $img['main']    = $one->render('img_main', $values['img_main'] ?? [], L_('MOD_REIFEBUCH2:IMG_MAIN'));
        $img['gallery'] = Rb2Images::area($id, $sectionId, Rb2Images::GALLERY_MAX)
            ->render('img_gallery', $values['img_gallery'] ?? [], L_('MOD_REIFEBUCH2:IMG_GALLERY'));
        $label = L_('MOD_REIFEBUCH2:STEP_IMAGE');
        foreach ($values['step'] as &$g) {
            foreach ($g['rows'] as &$r) {
                $r['img_html'] = $one->render('stepimg_' . $r['n'], $r['img'] ?? [], $label);
            }
            unset($r);
        }
        unset($g);
        for ($i = 0; $i < Rb2Steps::BLANK_ROWS; $i++) {
            $img['step_blank'][$stepNext + $i] = $one->render('stepimg_' . ($stepNext + $i), [], $label);
        }
        $img['step_tpl'] = $one->render('stepimg___N__', [], $label);
    }

    // ripening programs to choose from, with their length for the total time
    $usePrograms = (bool) rb2_setting('use_programs');
    $programs = [];
    $progOthers = 0;
    if ($usePrograms) {
        foreach (Rb2Programs::choices($db, $id) as $p) {
            $p['text'] = $p['hours'] > 0 ? rb2_duration_text($p['hours'] * 60) : '–';
            $p['rows'] = array_map(fn (array $r): array => array_diff_key($r, ['n' => 0, 'hours' => 0]), $p['rows']);
            $programs[] = $p;
            if ($p['id'] === (int) ($values['prog_loaded'] ?? 0)) {
                $progOthers = $p['others'];
            }
        }
    }
    $progRows = $values['prog']['rows'] ?? [];
    $progNext = 1 + max([-1, ...array_column($progRows, 'n')]);
    $program   = (int) ($values['program_id'] ?? 0);
    $ripeHours = Rb2RecipeForm::programHours($db, $program);

    $editor = WysiwygEditor::render(
        'rb2_description_' . $sectionId,
        (string) $values['description'],
        WysiwygEditor::choiceOptions((string) rb2_setting('editor')) + ['name' => 'description', 'height' => '320', 'section_id' => $sectionId]
    );

    return [
        'form'         => $values,
        'form_errors'  => $text,
        'error_list'   => $list,
        'blank_rows'   => Rb2Ingredients::BLANK_ROWS,
        'step_blank'   => Rb2Steps::BLANK_ROWS,
        'step_count'   => $stepCount,
        'step_next'    => $stepNext,
        'img'          => $img,
        'use_programs' => $usePrograms,
        'programs'     => $programs,
        'programs_json' => json_encode($programs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
        'prog_others'  => $progOthers,
        'prog_next'    => $progNext,
        'prog_blank'   => Rb2Programs::BLANK_ROWS,
        'prog_modes'   => Rb2Programs::MODES,
        'is_admin'     => $admin->isAdmin(),
        'ing_next'     => 1 + max([-1, ...array_merge(...array_map(fn (array $g): array => array_column($g['rows'], 'n'), $values['ing']))]),
        'tab_errors'   => $tabErrors,
        'first_tab'    => $firstTab,
        'cat_choices'  => $choices,
        'tag_names'    => Rb2RecipeForm::tagNames($db),
        'units'        => array_values($units),
        'time_units'   => array_keys(Rb2RecipeForm::TIME_UNITS),
        'ripe_hours'   => $ripeHours,
        'ripe_text'    => $ripeHours ? rb2_duration_text($ripeHours * 60) : '',
        'total_text'   => rb2_duration_text(
            (int) Rb2RecipeForm::minutes((string) $values['work_qty'], (string) $values['work_unit'])
            + (int) Rb2RecipeForm::minutes((string) $values['wait_qty'], (string) $values['wait_unit'])
            + $ripeHours * 60
        ),
        'tab_of'       => Rb2RecipeForm::TAB_OF,
        'editor'       => $editor,
        'form_url'     => WB_URL . '/modules/' . RB2_DIR . '/admin/recipes_save.php',
        'teaser_max'   => Rb2RecipeForm::TEASER_MAX,
        'is_new'       => $recipe === null,
    ];
}

/** Steps for the view: numbered, empty groups left out, each with its image. */
function rb2_show_steps(Database $db, int $recipeId, array $images): array
{
    $groups = array_values(array_filter(Rb2Steps::load($db, $recipeId), fn (array $g): bool => $g['rows'] !== []));
    foreach ($groups as &$g) {
        foreach ($g['rows'] as &$r) {
            $r['img'] = isset($images['step'][$r['id']]) ? rb2_show_image($images['step'][$r['id']][0]) : null;
        }
        unset($r);
    }
    unset($g);
    return rb2_number_steps($groups);
}

/** {url, alt} of a saved image. */
function rb2_show_image(array $item): array
{
    return ['url' => Rb2Images::url($item['path']), 'alt' => $item['text']];
}

/** Steps get "pos", their number across all groups. */
function rb2_number_steps(array $groups): array
{
    $pos = 0;
    foreach ($groups as &$g) {
        foreach ($g['rows'] as &$r) {
            $r['pos'] = ++$pos;
        }
        unset($r);
    }
    unset($g);
    return $groups;
}

/** 1590 minutes → "1 Tg. 2 Std. 30 Min."; '–' for 0. */
function rb2_duration_text(int $minutes): string
{
    if ($minutes <= 0) {
        return '–';
    }
    $parts = [];
    foreach (['DUR_D' => 1440, 'DUR_H' => 60, 'DUR_M' => 1] as $key => $f) {
        $n = intdiv($minutes, $f);
        $minutes %= $f;
        if ($n > 0) {
            $parts[] = sprintf(L_('MOD_REIFEBUCH2:' . $key), $n);
        }
    }
    return implode(' ', $parts);
}

/** Date and time in the format of the user, '' for 0. */
function rb2_explorer_date(int $ts): string
{
    if ($ts <= 0) {
        return '';
    }
    $offset = defined('TIMEZONE') ? (int) TIMEZONE : 0;
    return gmdate((defined('DATE_FORMAT') ? DATE_FORMAT : 'd.m.Y') . ' ' . (defined('TIME_FORMAT') ? TIME_FORMAT : 'H:i'), $ts + $offset);
}
