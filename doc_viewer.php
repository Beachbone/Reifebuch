<?php
/**
 * ReifeBuch WBCE Module - Documentation Viewer
 * 
 * Displays module documentation in markdown format using Parsedown library.
 * Provides navigation between different documentation files.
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

// Initialize WBCE environment if not already done
if(!defined('WB_PATH')) {
    $root_path = dirname(dirname(dirname(__FILE__)));
    if (strpos($root_path, '\\') !== false) {
        $root_path = str_replace('\\', '/', $root_path);
    }
    if (!file_exists($root_path . '/config.php')) {
        die("WBCE CMS Konfiguration nicht gefunden.");
    }
    require_once($root_path . '/config.php');
    require_once(WB_PATH . '/framework/class.admin.php');
    require_once(WB_PATH . '/framework/class.database.php');
}

// Load Parsedown library
$parsedown_library_path = WB_PATH . '/modules/mod_reifebuch/assets/parsedown.php'; 

if (!file_exists($parsedown_library_path)) {
    $admin->print_error('Die Parsedown-Bibliothek wurde nicht unter ' . htmlspecialchars($parsedown_library_path) . ' gefunden. Bitte stelle sicher, dass sie dort platziert ist.', ADMIN_URL.'/admintools/tool.php?tool=mod_reifebuch');
    exit();
}

if (!class_exists('Parsedown')) {
    require_once($parsedown_library_path);
}

$docs_path = WB_PATH . '/modules/mod_reifebuch/docs/';

// Available documentation files
$available_docs = [
    'WBCE_Reifebuch_Reifeprogramm_API.md' 	=> 'API Dokumentation',
    'WBCE_Reifebuch_Handbuch.md'   			=> 'Benutzerhandbuch',
    'WBCE_Reifebuch_Dokumentation.md'		=> 'Techn. Doku'
];

// Determine which document to display
$display_doc_file = '';
if (isset($_GET['doc']) && array_key_exists($_GET['doc'], $available_docs)) {
    $display_doc_file = $_GET['doc'];
} else {
    $display_doc_file = key($available_docs);
}

$markdown_content = '';
$doc_title = $available_docs[$display_doc_file];

// Load markdown content
$full_doc_path = $docs_path . $display_doc_file;
if (file_exists($full_doc_path)) {
    $markdown_content = file_get_contents($full_doc_path);
} else {
    $markdown_content = "### Fehler: Dokumentation nicht gefunden\n\nDie Datei **" . htmlspecialchars($display_doc_file) . "** konnte nicht geladen werden.";
}

// Convert markdown to HTML
$Parsedown = new Parsedown();
$html_content = $Parsedown->text($markdown_content);

?>
<style>
    .docs-nav {
        margin-bottom: 20px;
        background-color: #f8f8f8;
        padding: 10px 15px;
        border-bottom: 1px solid #ddd;
        border-radius: 5px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .docs-nav a {
        padding: 8px 15px;
        text-decoration: none;
        color: #333;
        background-color: #eee;
        border: 1px solid #ddd;
        border-radius: 4px;
        transition: background-color 0.2s ease;
    }
    .docs-nav a:hover {
        background-color: #e0e0e0;
    }
    .docs-nav a.active {
        background-color: #007bff;
        color: white;
        border-color: #007bff;
    }
    .doc-content {
        background-color: #fff;
        padding: 20px;
        border: 1px solid #ddd;
        border-radius: 5px;
        line-height: 1.6;
        font-size: 1rem;
    }
    .doc-content h1, .doc-content h2, .doc-content h3, .doc-content h4 {
        color: #2c3e50;
        border-bottom: 1px solid #eee;
        padding-bottom: 0.3em;
        margin-top: 1.5em;
        margin-bottom: 0.8em;
    }
    .doc-content h1 { font-size: 2em; }
    .doc-content h2 { font-size: 1.6em; }
    .doc-content h3 { font-size: 1.3em; }
    .doc-content pre {
        background-color: #f4f4f4;
        border: 1px solid #ddd;
        padding: 10px;
        border-radius: 4px;
        overflow-x: auto;
    }
    .doc-content code {
        font-family: monospace;
        background-color: #f4f4f4;
        padding: 2px 4px;
        border-radius: 3px;
    }
</style>

<h2>Modul Reifebuch: Dokumentation</h2>

<div class="docs-nav">
    <a href="<?= ADMIN_URL ?>/pages/modify.php?page_id=<?= $_GET['page_id']; ?>&module=mod_reifebuch">
        Zur Rezeptübersicht
    </a>
    <?php foreach ($available_docs as $file => $name): ?>
        <a href="<?= ADMIN_URL ?>/pages/modify.php?page_id=<?= $_GET['page_id']; ?>&module=mod_reifebuch&action=view_docs&doc=<?= htmlspecialchars($file); ?>" class="<?= ($file === $display_doc_file) ? 'active' : ''; ?>">
            <?= htmlspecialchars($name); ?>
        </a>
    <?php endforeach; ?>
</div>
<div class="doc-content">
    <?= $html_content; ?>
</div>