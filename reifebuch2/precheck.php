<?php
/**
 * ReifeBuch 2 — requirements, checked before install and upgrade
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

$PRECHECK = [
    'WBCE_VERSION' => ['VERSION' => '1.7.0', 'OPERATOR' => '>='],
    'PHP_VERSION'  => ['VERSION' => '8.1.0', 'OPERATOR' => '>='],
    'PHP_EXTENSIONS' => ['pdo', 'json', 'mbstring'],
];
