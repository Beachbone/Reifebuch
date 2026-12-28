<?php
/**
 * ReifeBuch 2 — upgrade: missing tables and settings are added, data stays
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

rb2_install_schema($database);
rb2_install_settings();

// Column changes of later versions go here, guarded with fieldExists():
// if (!$database->fieldExists(rb2_table('recipes'), 'new_col')) {
//     $database->addField(rb2_table('recipes'), 'new_col', "INT NOT NULL DEFAULT 0");
// }

if (function_exists('log_ok')) {
    log_ok('ReifeBuch 2: tables and settings up to date');
}
