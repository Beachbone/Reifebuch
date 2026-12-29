<?php
/**
 * ReifeBuch WBCE Module - Image Browser API
 * 
 * Provides JSON API for browsing images in the WBCE media directory.
 * Handles directory navigation and image file listing with security checks.
 * 
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.
 * 
 * @package    ReifeBuch
 * @author     Jürgen Auerbach <J.Auerbach@b50.de>
 * @version    1.0.0
 * @license    GPL-2.0-or-later
 * @copyright  Copyright (C) 2025 Jürgen Auerbach. All rights reserved.
 * @link       https://www.gnu.org/licenses/gpl-2.0.html
 */

// Initialize WBCE environment if not already loaded
if (!defined('WB_PATH')) {
    require_once('../../../config.php');
    if (!defined('WB_PATH')) {
        header('HTTP/1.0 403 Forbidden');
        echo json_encode(['error' => 'WBCE-Umgebung nicht geladen. Zugriff verweigert.']);
        exit;
    }
}

// Only logged-in backend users who may edit pages or use admin tools
if (!class_exists('Admin')) {
    require_once(WB_PATH . '/framework/class.admin.php');
}
$admin = new admin('Start', 'start', false, false);
if (!$admin->is_authenticated()
    || !($admin->get_permission('pages_modify') || $admin->get_permission('admintools'))) {
    header('HTTP/1.0 403 Forbidden');
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Zugriff verweigert.']);
    exit;
}

// Set default media directory if not defined
if (!defined('MEDIA_DIRECTORY')) {
    define('MEDIA_DIRECTORY', '/media');
}

// Base paths and URLs
$base_media_path = WB_PATH . MEDIA_DIRECTORY . '/';
$base_media_url = WB_URL . MEDIA_DIRECTORY . '/';

// Get requested directory from GET parameter
$requested_dir = isset($_GET['dir']) ? $_GET['dir'] : '';

// Security: validate directory path with realpath()
$requested_dir = trim($requested_dir, '/');
$real_base = str_replace('\\', '/', realpath($base_media_path));

if (!empty($requested_dir)) {
    $candidate = $base_media_path . $requested_dir . '/';
    $real_candidate = realpath($candidate);
    if ($real_candidate === false) {
        header('HTTP/1.0 403 Forbidden');
        echo json_encode(['error' => 'Zugriff verweigert.']);
        exit;
    }
    $real_candidate = str_replace('\\', '/', $real_candidate);
    if (strncmp($real_candidate . '/', $real_base . '/', strlen($real_base) + 1) !== 0) {
        header('HTTP/1.0 403 Forbidden');
        echo json_encode(['error' => 'Zugriff verweigert.']);
        exit;
    }
    $current_path = $real_candidate . '/';
} else {
    $current_path = $real_base . '/';
}

$current_url = $base_media_url;
if (!empty($requested_dir)) {
    $current_url .= $requested_dir . '/';
}

// Build parent directory URL for navigation
$parent_url = '';
if (!empty($requested_dir)) {
    $parent_dir_array = explode('/', $requested_dir);
    array_pop($parent_dir_array);
    if (!empty($parent_dir_array)) {
        $parent_url = $base_media_url . implode('/', $parent_dir_array) . '/';
    } else {
        $parent_url = $base_media_url;
    }
}

$files = [];
$folders = [];

if (is_dir($current_path)) {
    $items = scandir($current_path);

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $item_full_path = $current_path . $item;
        $item_relative_url = str_replace(str_replace('\\', '/', WB_PATH), WB_URL, $item_full_path);

        if (is_dir($item_full_path)) {
            // Add folders (excluding hidden directories starting with .)
            if (substr($item, 0, 1) !== '.') {
                $folders[] = [
                    'name' => $item,
                    'path' => str_replace(str_replace('\\', '/', WB_URL . MEDIA_DIRECTORY) . '/', '', $item_relative_url),
                    'url' => $item_relative_url
                ];
            }
        } elseif (is_file($item_full_path)) {
            // Check if file is an image
            $mime_type = '';
            if (function_exists('mime_content_type')) {
                $mime_type = mime_content_type($item_full_path);
            } else {
                // Fallback: check file extension
                $extension = strtolower(pathinfo($item_full_path, PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $mime_type = 'image/';
                }
            }

            if (str_starts_with($mime_type, 'image/')) {
                $files[] = str_replace('\\', '/', $item_relative_url);
            }
        }
    }
} else {
    header('HTTP/1.0 404 Not Found');
    echo json_encode(['error' => 'Verzeichnis nicht gefunden: ' . $requested_dir]);
    exit;
}

// Prepare display path for JavaScript
$display_path_for_js = $requested_dir;
if (!empty($display_path_for_js)) {
    $display_path_for_js .= '/';
}

header('Content-Type: application/json');
echo json_encode([
    'current_dir_url' => $current_url,
    'parent_dir_url' => $parent_url,
    'folders' => $folders,
    'images' => $files,
    'display_path_relative_to_media_root' => $display_path_for_js
]);
exit;
?>