<?php
/**
 * ReifeBuch 2 — English (base language: every key must be here)
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

$module_description = 'Recipe book with categories, tags, ingredients, preparation and ripening programs (reifpi interface).';

// tabs of the admin tool
$MOD_REIFEBUCH2['TAB_OVERVIEW']   = 'Overview';
$MOD_REIFEBUCH2['TAB_CATEGORIES'] = 'Categories';
$MOD_REIFEBUCH2['TAB_PROGRAMS']   = 'Ripening programs';
$MOD_REIFEBUCH2['TAB_TAGS']       = 'Tags';
$MOD_REIFEBUCH2['TAB_IO']         = 'Export/Import';
$MOD_REIFEBUCH2['TAB_SETTINGS']   = 'Settings';
$MOD_REIFEBUCH2['TAB_V1']         = 'Import from v1';

// general
$MOD_REIFEBUCH2['RECIPES']        = 'Recipes';
$MOD_REIFEBUCH2['ADMIN_TOOL']     = 'ReifeBuch admin tool';
$MOD_REIFEBUCH2['ADMINS_ONLY']    = 'Only administrators may open the ReifeBuch admin tool.';
$MOD_REIFEBUCH2['COMING_IN']      = 'This part follows in stage %s.';

// page section (backend)
$MOD_REIFEBUCH2['ALL_RECIPES']    = 'All recipes';
$MOD_REIFEBUCH2['EMPTY_BOOK']     = 'The book has no recipes yet.';
$MOD_REIFEBUCH2['TREE']           = 'Categories';

// page section (frontend)
$MOD_REIFEBUCH2['FE_SETUP']       = 'The recipe book is being set up.';

// overview: check of the installation (stage 1)
$MOD_REIFEBUCH2['CHECK']          = 'Check of the installation';
$MOD_REIFEBUCH2['DB_DRIVER']      = 'Database';
$MOD_REIFEBUCH2['TABLE']          = 'Table';
$MOD_REIFEBUCH2['ROWS']           = 'Rows';
$MOD_REIFEBUCH2['STATUS']         = 'Status';
$MOD_REIFEBUCH2['PRESENT']        = 'present';
$MOD_REIFEBUCH2['MISSING']        = 'missing';
$MOD_REIFEBUCH2['ALL_TABLES_OK']  = 'All %s tables are present.';
$MOD_REIFEBUCH2['TABLES_MISSING'] = 'Tables are missing. Upgrading the module creates them.';
$MOD_REIFEBUCH2['SECTIONS']       = 'Sections with ReifeBuch';
$MOD_REIFEBUCH2['V1_FOUND']       = 'Tables of ReifeBuch 1 were found. The import follows in stage 7.';

// settings (read only in stage 1)
$MOD_REIFEBUCH2['SETTING']        = 'Setting';
$MOD_REIFEBUCH2['VALUE']          = 'Value';
$MOD_REIFEBUCH2['SETTINGS_READONLY'] = 'Stored values; they can be changed from stage 8 on.';

// tab "Categories" (stage 2)
$MOD_REIFEBUCH2['TOP_LEVEL'] = '(top level)';
$MOD_REIFEBUCH2['IMAGE'] = 'Image';
$MOD_REIFEBUCH2['NAME'] = 'Name';
$MOD_REIFEBUCH2['SLUG'] = 'Short name';
$MOD_REIFEBUCH2['SLUG_HINT'] = 'Part of the address in the frontend. Empty = made from the name. When it changes, the old address leads to the new one.';
$MOD_REIFEBUCH2['PARENT'] = 'Parent category';
$MOD_REIFEBUCH2['PARENT_HINT'] = 'At most %d levels. Greyed out: there the category with everything below it would be too deep.';
$MOD_REIFEBUCH2['DESCRIPTION'] = 'Description';
$MOD_REIFEBUCH2['DESCRIPTION_HINT'] = 'Plain text, optional, at most 2000 characters.';
$MOD_REIFEBUCH2['VISIBLE'] = 'Show in the frontend';
$MOD_REIFEBUCH2['HIDDEN'] = 'hidden';
$MOD_REIFEBUCH2['COUNT_HINT'] = 'Recipes in this category and below it';
$MOD_REIFEBUCH2['MOVE_LABEL'] = 'Move %s';
$MOD_REIFEBUCH2['MOVE_HINT'] = 'Drag, or arrow up/down';
$MOD_REIFEBUCH2['TREE_SEARCH'] = 'Search categories';
$MOD_REIFEBUCH2['NEW_TOP'] = 'New category';
$MOD_REIFEBUCH2['NEW_CHILD'] = 'New subcategory';
$MOD_REIFEBUCH2['NEW_CATEGORY'] = 'New category';
$MOD_REIFEBUCH2['TREE_NO_MATCH'] = 'No category matches.';
$MOD_REIFEBUCH2['SORT_HINT'] = 'The order within a level is changed with the grip; another level is chosen in the field “Parent category”.';
$MOD_REIFEBUCH2['NO_CATEGORIES'] = 'There are no categories yet.';
$MOD_REIFEBUCH2['PICK_CATEGORY'] = 'Choose a category in the tree, or create a new one.';
$MOD_REIFEBUCH2['FIRST_CATEGORY'] = 'Create the first category with “New category”.';
$MOD_REIFEBUCH2['MAX_DEPTH_IS'] = 'Categories can be nested up to %d levels deep (setting).';
$MOD_REIFEBUCH2['PATH'] = 'Path';
$MOD_REIFEBUCH2['CAT_META'] = '%d recipes directly in it, %d subcategories';
$MOD_REIFEBUCH2['CONFIRM_DELETE'] = 'Delete the category “%s”?';
$MOD_REIFEBUCH2['BLOCK_HAS_CHILDREN'] = 'Cannot be deleted: it has %d subcategories.';
$MOD_REIFEBUCH2['BLOCK_HAS_RECIPES'] = 'Cannot be deleted: it contains %d recipes.';
$MOD_REIFEBUCH2['ERR_NAME_REQUIRED'] = 'Please enter a name.';
$MOD_REIFEBUCH2['ERR_NAME_TOO_LONG'] = 'The name is longer than 200 characters.';
$MOD_REIFEBUCH2['ERR_SLUG_TAKEN'] = 'This short name is already used by another category.';
$MOD_REIFEBUCH2['ERR_PARENT_MISSING'] = 'The parent category does not exist (any more).';
$MOD_REIFEBUCH2['ERR_PARENT_SELF'] = 'A category cannot be placed in itself or below itself.';
$MOD_REIFEBUCH2['ERR_TOO_DEEP'] = 'There it would be deeper than the allowed number of levels.';
$MOD_REIFEBUCH2['ERR_DESC_TOO_LONG'] = 'The description is longer than 2000 characters.';
$MOD_REIFEBUCH2['ERR_FORM'] = 'Not saved. Please check:';
$MOD_REIFEBUCH2['ERR_CAT_MISSING'] = 'This category does not exist (any more).';
$MOD_REIFEBUCH2['ERR_NOT_EMPTY'] = 'Only empty categories can be deleted.';
$MOD_REIFEBUCH2['ERR_ORDER_OUTDATED'] = 'The order was not saved: the categories changed in the meantime. The page is reloaded.';
$MOD_REIFEBUCH2['ORDER_SAVED'] = 'Order saved.';
$MOD_REIFEBUCH2['CAT_SAVED'] = 'Category “%s” saved.';
$MOD_REIFEBUCH2['CAT_DELETED'] = 'Category “%s” deleted.';
$MOD_REIFEBUCH2['MOVED'] = '%s moved to position %d.';
