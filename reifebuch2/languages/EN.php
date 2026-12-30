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

// page section: explorer (stage 3)
$MOD_REIFEBUCH2['TREE_SEARCH_RECIPES'] = 'Search categories or recipes';
$MOD_REIFEBUCH2['SHOW_RECIPES'] = 'Show recipes in the tree';
$MOD_REIFEBUCH2['TREE_NO_HIT'] = 'No category or recipe matches.';
$MOD_REIFEBUCH2['UNCATEGORIZED'] = 'Without category';
$MOD_REIFEBUCH2['NO_CATEGORIES_YET'] = 'No categories yet. They are created in the ReifeBuch administration.';
$MOD_REIFEBUCH2['EDIT_CATEGORIES'] = 'Edit categories';
$MOD_REIFEBUCH2['NEW_RECIPE'] = 'New recipe';
$MOD_REIFEBUCH2['NEW_RECIPE_HERE'] = 'New recipe here';
$MOD_REIFEBUCH2['STATUS_draft'] = 'Draft';
$MOD_REIFEBUCH2['STATUS_published'] = 'Published';
$MOD_REIFEBUCH2['ALL_STATUSES'] = 'All';
$MOD_REIFEBUCH2['SORT'] = 'Sort by';
$MOD_REIFEBUCH2['SORT_title'] = 'Title';
$MOD_REIFEBUCH2['SORT_updated'] = 'Last changed';
$MOD_REIFEBUCH2['WITH_SUB'] = 'Include subcategories';
$MOD_REIFEBUCH2['APPLY'] = 'Apply';
$MOD_REIFEBUCH2['LIST_COUNT'] = 'Recipes: %d';
$MOD_REIFEBUCH2['TITLE'] = 'Title';
$MOD_REIFEBUCH2['PROGRAM'] = 'Ripening program';
$MOD_REIFEBUCH2['CHANGED'] = 'Changed';
$MOD_REIFEBUCH2['ACTIONS'] = 'Actions';
$MOD_REIFEBUCH2['SHOW'] = 'View';
$MOD_REIFEBUCH2['EDIT'] = 'Edit';
$MOD_REIFEBUCH2['EDIT_X'] = 'Edit “%s”';
$MOD_REIFEBUCH2['VIEW'] = 'View on the website';
$MOD_REIFEBUCH2['VIEW_X'] = 'View “%s” on the website (new window)';
$MOD_REIFEBUCH2['DUPLICATE'] = 'Duplicate';
$MOD_REIFEBUCH2['DUPLICATE_X'] = 'Duplicate “%s”';
$MOD_REIFEBUCH2['DELETE'] = 'Delete';
$MOD_REIFEBUCH2['DELETE_X'] = 'Delete “%s”';
$MOD_REIFEBUCH2['CONFIRM_RECIPE_DELETE'] = 'Delete the recipe “%s” with its ingredients, steps and images? This cannot be undone.';
$MOD_REIFEBUCH2['PAGES'] = 'Pages of the list';
$MOD_REIFEBUCH2['NO_RECIPES_HERE'] = 'No recipes here yet.';
$MOD_REIFEBUCH2['NO_RECIPES_FILTER'] = 'No recipe matches the filter.';
$MOD_REIFEBUCH2['RECIPE_VIEW'] = 'View';
$MOD_REIFEBUCH2['CATEGORIES'] = 'Categories';
$MOD_REIFEBUCH2['MAIN_CATEGORY'] = 'main category';
$MOD_REIFEBUCH2['TAGS'] = 'Tags';
$MOD_REIFEBUCH2['TEASER'] = 'Teaser';
$MOD_REIFEBUCH2['BACK_TO_LIST'] = 'Back to the list';
$MOD_REIFEBUCH2['FOR_BASE'] = 'for %s';
$MOD_REIFEBUCH2['FORM_NEXT'] = 'The recipe form follows in the next step of stage 3.';
$MOD_REIFEBUCH2['VIEW_DRAFT_HINT'] = 'Draft: the recipe appears on the website once it is published.';
$MOD_REIFEBUCH2['COPY_OF'] = '%s (copy)';
$MOD_REIFEBUCH2['RECIPE_COPIED'] = 'Recipe “%s” duplicated. The copy is a draft.';
$MOD_REIFEBUCH2['RECIPE_DELETED'] = 'Recipe “%s” deleted.';
$MOD_REIFEBUCH2['ERR_RECIPE_MISSING'] = 'This recipe does not exist (any more).';

// recipe form (stage 3b)
$MOD_REIFEBUCH2['RECIPE_PARTS'] = 'Parts of the recipe';
$MOD_REIFEBUCH2['TAB_BASICS'] = 'Basics';
$MOD_REIFEBUCH2['TAB_INGREDIENTS'] = 'Ingredients';
$MOD_REIFEBUCH2['TAB_STEPS'] = 'Method';
$MOD_REIFEBUCH2['TAB_PROGRAM'] = 'Ripening program & images';
$MOD_REIFEBUCH2['TAB_HAS_ERRORS'] = '(has errors)';
$MOD_REIFEBUCH2['CATS_HINT'] = 'At least one. “Main” picks the category for the breadcrumb.';
$MOD_REIFEBUCH2['CAT_SEARCH'] = 'Filter categories';
$MOD_REIFEBUCH2['MAIN_SHORT'] = 'Main';
$MOD_REIFEBUCH2['MAIN_FOR'] = 'Main category: %s';
$MOD_REIFEBUCH2['TAGS_HINT'] = 'Separate with comma or Enter. New tags are created when saving.';
$MOD_REIFEBUCH2['TAG_REMOVE'] = 'Remove tag “%s”';
$MOD_REIFEBUCH2['TEASER_HINT'] = 'Plain text for lists, tiles and the meta description. Empty = taken from the description.';
$MOD_REIFEBUCH2['TIMES'] = 'Times';
$MOD_REIFEBUCH2['WORK_TIME'] = 'Working time';
$MOD_REIFEBUCH2['WAIT_TIME'] = 'Waiting time';
$MOD_REIFEBUCH2['RIPE_TIME'] = 'Ripening time';
$MOD_REIFEBUCH2['TOTAL_TIME'] = 'Total time';
$MOD_REIFEBUCH2['TIMES_HINT'] = 'The ripening time comes from the ripening program; the total time is calculated.';
$MOD_REIFEBUCH2['NO_PROGRAM'] = 'no ripening program';
$MOD_REIFEBUCH2['UNIT_OF'] = 'Unit of the %s';
$MOD_REIFEBUCH2['UNIT_min'] = 'min';
$MOD_REIFEBUCH2['UNIT_h'] = 'h';
$MOD_REIFEBUCH2['UNIT_d'] = 'days';
$MOD_REIFEBUCH2['DUR_D'] = '%d d';
$MOD_REIFEBUCH2['DUR_H'] = '%d h';
$MOD_REIFEBUCH2['DUR_M'] = '%d min';
$MOD_REIFEBUCH2['BASE_QTY'] = 'Base quantity';
$MOD_REIFEBUCH2['BASE_QTY_HINT'] = 'For example 10 l milk. All quantities refer to it; visitors can scale it when “Quantities scalable” is on.';
$MOD_REIFEBUCH2['QTY'] = 'Quantity';
$MOD_REIFEBUCH2['UNIT'] = 'Unit';
$MOD_REIFEBUCH2['SCALABLE'] = 'Quantities scalable';
$MOD_REIFEBUCH2['SOURCE'] = 'Source';
$MOD_REIFEBUCH2['SOURCE_LABEL'] = 'Label';
$MOD_REIFEBUCH2['SOURCE_URL'] = 'Address (http or https)';
$MOD_REIFEBUCH2['NOTES'] = 'Internal notes';
$MOD_REIFEBUCH2['NOTES_HINT'] = 'Never shown on the website.';
$MOD_REIFEBUCH2['SAVE'] = 'Save';
$MOD_REIFEBUCH2['CANCEL'] = 'Cancel';
$MOD_REIFEBUCH2['RECIPE_SAVED'] = 'Recipe “%s” saved.';
$MOD_REIFEBUCH2['ERR_CHANGED'] = 'Meanwhile %s changed this recipe. Saving again overwrites those changes.';
$MOD_REIFEBUCH2['ERR_TITLE_REQUIRED'] = 'Please enter a title.';
$MOD_REIFEBUCH2['ERR_TITLE_TOO_LONG'] = 'The title is longer than 200 characters.';
$MOD_REIFEBUCH2['ERR_RECIPE_SLUG_TAKEN'] = 'Another recipe uses this short name.';
$MOD_REIFEBUCH2['ERR_TEASER_TOO_LONG'] = 'The teaser is longer than 300 characters.';
$MOD_REIFEBUCH2['ERR_SOURCE_LABEL_TOO_LONG'] = 'The label of the source is longer than 255 characters.';
$MOD_REIFEBUCH2['ERR_SOURCE_URL'] = 'The address of the source must start with http:// or https://.';
$MOD_REIFEBUCH2['ERR_CATS_REQUIRED'] = 'Please choose at least one category.';
$MOD_REIFEBUCH2['ERR_TAG_TOO_LONG'] = 'A tag is longer than 100 characters.';
$MOD_REIFEBUCH2['ERR_TOO_MANY_TAGS'] = 'At most 30 tags per recipe.';
$MOD_REIFEBUCH2['ERR_TIME'] = 'Please enter a number, for example 30 or 1.5.';
$MOD_REIFEBUCH2['ERR_BASE_QTY'] = 'The base quantity must be a number above 0, for example 10 or 2.5.';
$MOD_REIFEBUCH2['ERR_UNIT_TOO_LONG'] = 'The unit is longer than 50 characters.';

// tab ingredients (stage 3b)
$MOD_REIFEBUCH2['ING_INTRO'] = 'Quantity and unit refer to the base quantity (tab Basics). Empty rows are ignored when saving, groups without rows are dropped.';
$MOD_REIFEBUCH2['ING_NOJS'] = 'After each save there are 5 empty rows again. More groups come from “Paste a list” (a line ending with a colon).';
$MOD_REIFEBUCH2['INGREDIENT'] = 'Ingredient';
$MOD_REIFEBUCH2['ING_HINT'] = 'Note';
$MOD_REIFEBUCH2['NO_SCALE'] = 'fixed';
$MOD_REIFEBUCH2['NO_SCALE_HINT'] = 'Does not scale: the quantity stays the same when scaling (e.g. 1 pinch of salt).';
$MOD_REIFEBUCH2['ORDER'] = 'Order';
$MOD_REIFEBUCH2['ROW_MOVE'] = 'Move row';
$MOD_REIFEBUCH2['ROW_ADD'] = 'Add row';
$MOD_REIFEBUCH2['ROW_REMOVE'] = 'Remove row';
$MOD_REIFEBUCH2['ROW_REMOVED'] = 'Row removed.';
$MOD_REIFEBUCH2['ROW_MOVED'] = 'Row moved to position %d in group %d.';
$MOD_REIFEBUCH2['GROUP'] = 'Group';
$MOD_REIFEBUCH2['GROUP_N'] = 'Group %d';
$MOD_REIFEBUCH2['GROUP_TITLE'] = 'Heading';
$MOD_REIFEBUCH2['GROUP_TITLE_PH'] = 'optional, e.g. For the dough';
$MOD_REIFEBUCH2['GROUP_ADD'] = 'Add group';
$MOD_REIFEBUCH2['GROUP_REMOVE'] = 'Remove group';
$MOD_REIFEBUCH2['GROUP_MOVE'] = 'Move group';
$MOD_REIFEBUCH2['GROUP_MOVE_HINT'] = 'Drag or arrow up/down';
$MOD_REIFEBUCH2['GROUP_MOVED'] = 'Group moved to position %d.';
$MOD_REIFEBUCH2['CONFIRM_GROUP_REMOVE'] = 'Remove the group with all its rows? It is gone for good only when you save.';
$MOD_REIFEBUCH2['PASTE'] = 'Paste a list';
$MOD_REIFEBUCH2['PASTE_LABEL'] = 'List of ingredients, one per line';
$MOD_REIFEBUCH2['PASTE_HINT'] = 'For example “500 g flour (type 550)” or “½ tsp salt, fine”. A line ending with a colon (“For the dough:”) starts a group. Ranges like “1-2” stay text. Without preview the list is appended when saving.';
$MOD_REIFEBUCH2['PASTE_PREVIEW'] = 'Preview';
$MOD_REIFEBUCH2['PASTE_TAKE'] = 'Append to the list';
$MOD_REIFEBUCH2['PASTE_NONE'] = 'There is no ingredient in this text.';
$MOD_REIFEBUCH2['PASTE_FAIL'] = 'The preview failed. Just save: the list is appended then.';
$MOD_REIFEBUCH2['ERR_GROUP_TITLE_TOO_LONG'] = 'Ingredients, group %d: the heading is longer than 200 characters.';
$MOD_REIFEBUCH2['ERR_ING_NAME_REQUIRED'] = 'Ingredient %d: please enter the ingredient (or empty the row).';
$MOD_REIFEBUCH2['ERR_ING_TOO_LONG'] = 'Ingredient %d: ingredient or note is longer than 255 characters.';
$MOD_REIFEBUCH2['ERR_ING_UNIT_TOO_LONG'] = 'Ingredient %d: the unit is longer than 50 characters.';
$MOD_REIFEBUCH2['ERR_ING_QTY'] = 'Ingredient %d: the quantity must be a number above 0, e.g. 2, 1.5, 1/2 or ½.';
$MOD_REIFEBUCH2['ERR_TOO_MANY_INGREDIENTS'] = 'At most %d ingredients per recipe.';

// tab method (stage 3b)
$MOD_REIFEBUCH2['STEP'] = 'Step';
$MOD_REIFEBUCH2['STEP_N'] = 'Step %d';
$MOD_REIFEBUCH2['STEP_INTRO'] = 'Plain text per step. Duration and temperature are optional and appear on the website as badges. Steps are numbered across all groups.';
$MOD_REIFEBUCH2['STEP_NOJS'] = 'After each save there are 3 empty steps again. More groups come from “Paste a list” (a short line ending with a colon).';
$MOD_REIFEBUCH2['STEP_ADD'] = 'Add step';
$MOD_REIFEBUCH2['STEP_REMOVE'] = 'Remove step';
$MOD_REIFEBUCH2['STEP_REMOVED'] = 'Step removed.';
$MOD_REIFEBUCH2['STEP_MOVE'] = 'Move step';
$MOD_REIFEBUCH2['STEP_MOVED'] = 'Now step %d.';
$MOD_REIFEBUCH2['STEP_GROUP_PH'] = 'optional, e.g. Setting the curd';
$MOD_REIFEBUCH2['CONFIRM_STEP_GROUP_REMOVE'] = 'Remove the group with all its steps? It is gone for good only when you save.';
$MOD_REIFEBUCH2['DURATION'] = 'Duration';
$MOD_REIFEBUCH2['TEMPERATURE'] = 'Temperature';
$MOD_REIFEBUCH2['STEP_PASTE_LABEL'] = 'Method as text';
$MOD_REIFEBUCH2['STEP_PASTE_HINT'] = 'Each paragraph becomes a step; without empty lines each line. Numbering like “1.” or “Step 2:” is removed. A short line ending with a colon starts a group. Without preview the steps are appended when saving.';
$MOD_REIFEBUCH2['ERR_STEP_GROUP_TOO_LONG'] = 'Method, group %d: the heading is longer than 200 characters.';
$MOD_REIFEBUCH2['ERR_STEP_TEXT_REQUIRED'] = 'Step %d: please enter the text (or empty duration, temperature and image).';
$MOD_REIFEBUCH2['ERR_STEP_TOO_LONG'] = 'Step %d: the text is longer than 5000 characters.';
$MOD_REIFEBUCH2['ERR_STEP_TIME'] = 'Step %d: the duration must be a number, e.g. 30 or 1.5.';
$MOD_REIFEBUCH2['ERR_STEP_TEMP'] = 'Step %d: the temperature must be a number between -100 and 1000, e.g. 32 or 32.5.';
$MOD_REIFEBUCH2['ERR_TOO_MANY_STEPS'] = 'At most %d steps per recipe.';

// program & images
$MOD_REIFEBUCH2['IMAGES'] = 'Images';
$MOD_REIFEBUCH2['IMG_MAIN'] = 'Main image';
$MOD_REIFEBUCH2['IMG_GALLERY'] = 'Gallery';
$MOD_REIFEBUCH2['STEP_IMAGE'] = 'Image of the step';
$MOD_REIFEBUCH2['IMG_INTRO'] = 'Each image needs a short description. It is the alternative text for people who cannot see the image. Without a main image the recipe shows the first gallery image.';
$MOD_REIFEBUCH2['IMG_AFTER_SAVE'] = 'Images can be added once the recipe has been saved.';
$MOD_REIFEBUCH2['PROGRAM_HINT'] = 'The length of the program counts towards the total time.';
$MOD_REIFEBUCH2['ERR_PROGRAM_MISSING'] = 'The chosen ripening program no longer exists. Please choose another one.';
$MOD_REIFEBUCH2['ERR_IMG_TEXT_REQUIRED'] = 'Image “%s”: please enter a description.';

// ripening programs in the recipe
$MOD_REIFEBUCH2['PROGRAM_NONE_YET'] = 'There are no ripening programs yet. Create one below (“Save as a new program”).';
$MOD_REIFEBUCH2['PROG_MODE'] = 'What should happen to the program?';
$MOD_REIFEBUCH2['PROG_MODE_USE'] = 'Use it as it is';
$MOD_REIFEBUCH2['PROG_MODE_EDIT'] = 'Change this program';
$MOD_REIFEBUCH2['PROG_MODE_NEW'] = 'Save as a new program (name and steps below)';
$MOD_REIFEBUCH2['PROG_SHARED_USER'] = '%d other recipes use this program. Only administrators may change it. You can save it as a new program.';
$MOD_REIFEBUCH2['PROG_SHARED_ADMIN'] = '%d other recipes use this program. A change applies to all of them.';
$MOD_REIFEBUCH2['PROG_SHARED_OK'] = 'Yes, change it for all recipes using this program.';
$MOD_REIFEBUCH2['PROG_LOCKED'] = 'To change it, choose “Change this program” or “Save as a new program” above.';
$MOD_REIFEBUCH2['PROG_NAME'] = 'Name of the program';
$MOD_REIFEBUCH2['PROG_DESCRIPTION'] = 'Description of the program';
$MOD_REIFEBUCH2['PROG_TOTAL'] = 'Length of the program';
$MOD_REIFEBUCH2['PSTEPS'] = 'Ripening steps';
$MOD_REIFEBUCH2['PSTEP_INTRO'] = 'Per step: duration (whole hours, 1 to 9999), temperature −2 to 40 °C, humidity 0 to 100 % (optional with “temperature only”), target weight loss optional. At most 20 steps.';
$MOD_REIFEBUCH2['PSTEP_N'] = 'Ripening step %d: duration';
$MOD_REIFEBUCH2['PSTEP_ADD'] = 'Add ripening step';
$MOD_REIFEBUCH2['PSTEP_MOVE'] = 'Move ripening step';
$MOD_REIFEBUCH2['PSTEP_REMOVE'] = 'Remove ripening step';
$MOD_REIFEBUCH2['PSTEP_MOVED'] = 'Now ripening step %d.';
$MOD_REIFEBUCH2['PSTEP_REMOVED'] = 'Ripening step removed.';
$MOD_REIFEBUCH2['HUMIDITY'] = 'Humidity';
$MOD_REIFEBUCH2['MODE'] = 'Mode';
$MOD_REIFEBUCH2['MODE_FULL'] = 'Full control';
$MOD_REIFEBUCH2['MODE_TEMP'] = 'Temperature only';
$MOD_REIFEBUCH2['WEIGHT_LOSS'] = 'Target weight loss';
$MOD_REIFEBUCH2['ERR_PROGRAM_RELOAD'] = 'The form shows another program than the one chosen. Please choose “use it as it is”, save, then change it.';
$MOD_REIFEBUCH2['ERR_PROGRAM_SHARED'] = '%d other recipes use this program. Please save it as a new program.';
$MOD_REIFEBUCH2['ERR_PROGRAM_SHARED_CONFIRM'] = 'The change affects %d other recipes. Please tick the box to change it for all of them.';
$MOD_REIFEBUCH2['ERR_PROGRAM_NAME_REQUIRED'] = 'Please enter a name for the program.';
$MOD_REIFEBUCH2['ERR_PROGRAM_NAME_TOO_LONG'] = 'The name of the program is longer than 200 characters.';
$MOD_REIFEBUCH2['ERR_PROGRAM_DESC_TOO_LONG'] = 'The description of the program is longer than 2000 characters.';
$MOD_REIFEBUCH2['ERR_PROGRAM_NO_STEPS'] = 'The program needs at least one ripening step.';
$MOD_REIFEBUCH2['ERR_PROGRAM_TOO_MANY_STEPS'] = 'At most %d ripening steps per program.';
$MOD_REIFEBUCH2['ERR_PSTEP_DURATION_REQUIRED'] = 'Ripening step %d: please enter the duration.';
$MOD_REIFEBUCH2['ERR_PSTEP_DURATION'] = 'Ripening step %d: the duration must be whole hours from 1 to 9999, e.g. 48 h or 2 days.';
$MOD_REIFEBUCH2['ERR_PSTEP_TEMP_REQUIRED'] = 'Ripening step %d: please enter the temperature.';
$MOD_REIFEBUCH2['ERR_PSTEP_TEMP'] = 'Ripening step %d: the temperature must be between −2 and 40 °C.';
$MOD_REIFEBUCH2['ERR_PSTEP_HUM'] = 'Ripening step %d: the humidity must be between 0 and 100 %%.';
$MOD_REIFEBUCH2['ERR_PSTEP_HUM_REQUIRED'] = 'Ripening step %d: please enter the humidity (or choose “temperature only”).';
$MOD_REIFEBUCH2['ERR_PSTEP_LOSS'] = 'Ripening step %d: the weight loss must be between 0 and 100 %%.';
$MOD_REIFEBUCH2['ERR_PSTEP_NOTES_TOO_LONG'] = 'Ripening step %d: the notes are longer than 1000 characters.';
$MOD_REIFEBUCH2['PSTEP_NOTES'] = 'Notes';
