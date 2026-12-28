<?php
/**
 * ReifeBuch 2 — a new section on a page
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

$database->insertRow(rb2_table('sections'), [
    'section_id'        => (int) $section_id,
    'page_id'           => (int) $page_id,
    'start_category_id' => 0,
]);
