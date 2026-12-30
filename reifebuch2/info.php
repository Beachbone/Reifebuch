<?php
/**
 * ReifeBuch 2 — module information
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

$module_directory   = 'reifebuch2';
$module_name        = 'ReifeBuch 2';
$module_function    = 'page, tool';
$module_version     = '2.0.0-dev.10';
$module_platform    = '1.7.0';
$module_author      = 'Jürgen Auerbach';
$module_license     = 'GNU General Public License v2';
$module_description = 'Recipe book with categories, tags, ingredients, preparation and ripening programs (reifpi interface).';

/**
 * CHANGE LOG
 *
 * v2.0.0-dev.10 - 2026/12/30
 *         * program editor: back to "use it as it is" shows the program as
 *           saved again, not the half edited steps
 *
 * v2.0.0-dev.9 - 2026/12/30
 *         * stage 4a: ripening programs in the recipe — use a program as it
 *           is, change it, or save name and steps as a new program; saved
 *           together with the recipe. Steps with duration (hours or days,
 *           stored in hours), temperature, humidity, mode, target weight
 *           loss and notes, checked against the limits of reifpi. A program
 *           that other recipes use too: editors save a new one, administrators
 *           may change it for all after confirming. The view shows the program
 *
 * v2.0.0-dev.8 - 2026/12/29
 *         * stage 3b, part 4: tab "program & images" — choice of the
 *           ripening program (counts towards the total time); main image,
 *           gallery and one image per step with the core's upload field,
 *           each with a required description (alternative text), shrunk
 *           and converted as the settings say, in media/reifebuch2/rezepte/<id>;
 *           duplicating copies the images, deleting removes the folder
 *           (into the trash of the media library when it is on)
 *
 * v2.0.0-dev.7 - 2026/12/28
 *         * stage 3b, part 3: tab "method" — groups like the ingredients,
 *           steps numbered across all groups, plain text with optional
 *           duration and temperature; "paste a list" (paragraphs or lines,
 *           numbering removed); steps keep their ids when saved, so images
 *           can point to them; the view shows the steps
 *
 * v2.0.0-dev.6 - 2026/12/28
 *         * ingredients on narrow screens: rows stack (quantity, unit, fixed
 *           on top; ingredient and note full width), groups no longer stick
 *           out of the page (fieldset min-width)
 *
 * v2.0.0-dev.5 - 2026/12/28
 *         * stage 3b, part 2: tab "ingredients" — groups with heading, rows
 *           with quantity (1,5 · 1/2 · ½), unit, ingredient, note and
 *           "fixed"; order by grip (drag or arrow keys, also into another
 *           group); "paste a list" with preview, split by the server;
 *           without script 5 empty rows after each save
 *
 * v2.0.0-dev.4 - 2026/12/28
 *         * stage 3b, part 1: recipe form with tabs; tab "basics" — title,
 *           short name with history, status, categories with main category,
 *           tags (new ones created), teaser with counter, description in the
 *           chosen editor, times (total calculated), base quantity, source,
 *           internal notes; errors marked on the tabs; warning when someone
 *           else saved the recipe meanwhile
 *
 * v2.0.0-dev.3 - 2026/12/28
 *         * stage 3a: explorer in the page section — tree with all recipes,
 *           the categories (counts without doubles) and recipes in no
 *           category, search, recipes as leaves; list with status filter,
 *           sort, subcategories switch and pages; duplicate and delete;
 *           a recipe opens read only, the form follows in stage 3b
 *
 * v2.0.0-dev.2 - 2026/12/28
 *         * stage 2: categories in the admin tool — tree with search and
 *           counts, form (name, short name with redirect history, parent,
 *           image, description, visibility), order within a level by drag
 *           or arrow keys, delete only when empty
 *         * index.php in the sub folders sent visitors one level too short
 *
 * v2.0.0-dev.1 - 2026/12/28
 *         * stage 1: skeleton — tables, settings, empty page section and
 *           admin tool with its tabs
 */
