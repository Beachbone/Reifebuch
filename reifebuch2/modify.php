<?php
/**
 * ReifeBuch 2 — page section in the backend (admin/pages/modify.php)
 *
 * The explorer: tree of the categories on the left, the list or a recipe on
 * the right. The book is shared, every section shows all recipes.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';
require_once __DIR__ . '/admin/section_explorer.php';

I::loadPlugin('include/CharCounter');   // counter of the teaser (CSS from the theme)
I::insertJsFile(WB_URL . '/modules/' . RB2_DIR . '/js/explorer.js', 'body_late', [], 'rb2-explorer-js');

echo rb2_render('modify.twig', rb2_section_explorer($database, $admin, (int) $page_id, (int) $section_id));
