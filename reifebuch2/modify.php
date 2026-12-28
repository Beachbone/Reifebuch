<?php
/**
 * ReifeBuch 2 — page section in the backend (admin/pages/modify.php)
 *
 * Stage 1: the frame of the explorer, without recipes yet.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

$recipeCount = (int) $database->fetchValue('SELECT COUNT(*) FROM `' . rb2_table('recipes') . '`');

echo rb2_render('modify.twig', [
    'section_id'   => (int) $section_id,
    'recipe_count' => $recipeCount,
    'is_admin'     => $admin->isAdmin(),
    'tool_url'     => rb2_tool_url(),
]);
