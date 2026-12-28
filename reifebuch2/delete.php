<?php
/**
 * ReifeBuch 2 — a section is deleted; the book itself stays
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

$database->deleteRow(rb2_table('sections'), 'section_id', (int) $section_id);
