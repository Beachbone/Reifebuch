<?php
/**
 * ReifeBuch 2 — page section in the frontend
 *
 * Stage 1: placeholder; the frontend follows in stage 5.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

echo rb2_render('view.twig', [
    'section_id' => (int) $section_id,
]);
