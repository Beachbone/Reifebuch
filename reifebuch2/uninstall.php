<?php
/**
 * ReifeBuch 2 — uninstall: tables and settings go, images in media/reifebuch2/ stay
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

require_once __DIR__ . '/functions.inc.php';

foreach (array_reverse(rb2_tables()) as $t) {
    $database->query('DROP TABLE IF EXISTS `' . rb2_table($t) . '`');
}

foreach (array_keys(rb2_setting_defaults()) as $key) {
    if (Settings::exists(RB2_DIR . '_' . $key)) {
        Settings::delete(RB2_DIR . '_' . $key);
    }
}

if (function_exists('log_info')) {
    log_info('ReifeBuch 2: images in ' . MEDIA_DIRECTORY . '/reifebuch2/ were kept');
}
