<?php
/**
 * ReifeBuch 2 — shared functions for backend, frontend and the install scripts
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

if (!defined('RB2_DIR')) {

    /** Module directory, also the prefix of the settings (reifebuch2_…). */
    define('RB2_DIR', 'reifebuch2');

    /** Table prefix with the core placeholder; the Database class resolves {TP}. */
    define('RB2_TP', '{TP}mod_reifebuch2_');

    /** Tables of v1; the tab "Import from v1" shows while they exist. */
    define('RB2_V1_PROBE_TABLE', '{TP}mod_reifebuch_recipes');

    Lang::loadLanguage(__DIR__);

    require_once __DIR__ . '/classes/Rb2Slug.php';
    require_once __DIR__ . '/classes/Rb2Categories.php';
    require_once __DIR__ . '/classes/Rb2Recipes.php';
    require_once __DIR__ . '/classes/Rb2RecipeForm.php';
    require_once __DIR__ . '/classes/Rb2Ingredients.php';
    require_once __DIR__ . '/classes/Rb2Steps.php';
    require_once __DIR__ . '/classes/Rb2Images.php';
    require_once __DIR__ . '/classes/Rb2Programs.php';

    /** Full table name with placeholder, e.g. rb2_table('recipes'). */
    function rb2_table(string $name): string
    {
        return RB2_TP . $name;
    }

    /** All tables of the module, in the order they are created. */
    function rb2_tables(): array
    {
        return [
            'recipes', 'categories', 'recipe_categories', 'tags', 'recipe_tags',
            'groups', 'ingredients', 'steps', 'programs', 'program_steps',
            'images', 'slugs', 'sections',
        ];
    }

    /**
     * Settings with their defaults. Stored with the core class Settings,
     * name "reifebuch2_<key>".
     */
    function rb2_setting_defaults(): array
    {
        $units = (defined('LANGUAGE') && LANGUAGE === 'DE')
            ? ['g', 'kg', 'ml', 'l', 'Stück', 'Prise', 'TL', 'EL', '%']
            : ['g', 'kg', 'ml', 'l', 'piece', 'pinch', 'tsp', 'tbsp', '%'];

        return [
            // general
            'max_depth'     => 3,
            'editor'        => '',          // '' = default editor of the core
            'use_programs'  => 1,
            // recipes
            'teaser_length' => 160,
            'decimals'      => 1,
            'units'         => $units,
            // images
            'img_max_w'     => 2000,
            'img_max_h'     => 2000,
            'img_convert'   => 'none',      // none | webp | avif | jpg
            'img_quality'   => 82,
            // frontend
            'per_page'      => 12,
            'sort'          => 'title',     // title | updated
            'schema_org'    => 1,
            'show_program'  => 1,
        ];
    }

    /** One setting, or its default. */
    function rb2_setting(string $key): mixed
    {
        $defaults = rb2_setting_defaults();
        return Settings::get(RB2_DIR . '_' . $key, $defaults[$key] ?? null);
    }

    /** Writes the defaults that are missing; existing values stay. */
    function rb2_install_settings(): void
    {
        foreach (rb2_setting_defaults() as $key => $value) {
            Settings::set(RB2_DIR . '_' . $key, $value, false);
        }
    }

    /**
     * Creates the tables that are missing. Throws on the first error, so the
     * AddonService reports the install as failed instead of half done.
     */
    function rb2_install_schema(Database $db): void
    {
        foreach ($db->importSql(__DIR__ . '/install/struct.sql') as $r) {
            if (!$r['ok']) {
                $msg = 'ReifeBuch 2: ' . $r['msg'];
                if (function_exists('log_err')) {
                    log_err($msg);
                }
                throw new RuntimeException($msg);
            }
        }
        foreach (rb2_tables() as $t) {
            if (!$db->tableExists(rb2_table($t))) {
                throw new RuntimeException('ReifeBuch 2: table mod_reifebuch2_' . $t . ' is missing');
            }
        }
    }

    /** Are the tables of ReifeBuch v1 (mod_reifebuch) there? */
    function rb2_v1_present(Database $db): bool
    {
        return $db->tableExists(RB2_V1_PROBE_TABLE);
    }

    /** Random UUID (version 4) for export and import. */
    function rb2_uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    /** Address of the admin tool, optionally of one of its tabs. */
    function rb2_tool_url(string $tab = ''): string
    {
        return ADMIN_URL . '/admintools/tool.php?tool=' . RB2_DIR . ($tab !== '' ? '&tab=' . rawurlencode($tab) : '');
    }

    /**
     * Renders a template of twig/. The core's Twig does NOT escape by itself:
     * every value from the database or a user goes through |e in the template.
     */
    function rb2_render(string $template, array $vars = []): string
    {
        static $twig = null;
        $twig ??= getTwig(__DIR__ . '/twig/');
        return $twig->render($template, $vars);
    }

    /** Toast for the next page, then on to $url (save scripts). */
    function rb2_leave(string $message, string $url, string $type = 'success'): never
    {
        (new Alerts())->sessionToast($message, $type);
        header('Location: ' . $url);
        exit;
    }

    /** JSON answer for script requests. */
    function rb2_json(array $body, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        exit;
    }
}
