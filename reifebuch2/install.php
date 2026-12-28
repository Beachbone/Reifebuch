<?php
/**
 * ReifeBuch 2 — install: tables and default settings
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

rb2_install_schema($database);
rb2_install_settings();

if (function_exists('log_ok')) {
    log_ok('ReifeBuch 2: ' . count(rb2_tables()) . ' tables, settings');
}
