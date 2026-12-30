<?php
/**
 * ReifeBuch 2 — the recipe form: values for it, checking what was sent, saving
 *
 * Tabs: basics (here), ingredients (Rb2Ingredients), steps (Rb2Steps), program
 * & images (Rb2Images). Everything is saved together in one transaction; a
 * part that was not in the form ("…_present" missing) leaves its rows alone.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2RecipeForm
{
    public const TEASER_MAX       = 300;
    public const SOURCE_LABEL_MAX = 255;
    public const SOURCE_URL_MAX   = 500;
    public const UNIT_MAX         = 50;
    public const TAG_MAX          = 100;
    public const TAGS_MAX         = 30;
    public const QTY_MAX          = 999999999;

    /** units of the durations, in minutes */
    public const TIME_UNITS = ['min' => 1, 'h' => 60, 'd' => 1440];

    /** which tab a field is on (for the marks on the tabs) */
    public const TAB_OF = [
        'stamp' => 'basics', 'title' => 'basics', 'slug' => 'basics', 'teaser' => 'basics', 'status' => 'basics',
        'source_label' => 'basics', 'source_url' => 'basics', 'cats' => 'basics', 'tags' => 'basics',
        'work' => 'basics', 'wait' => 'basics', 'base_qty' => 'basics', 'base_unit' => 'basics',
        'program' => 'program',
    ];
    public const TABS = ['basics', 'ingredients', 'steps', 'program'];

    /** The tab of an error key: "title" → basics, "ing.4" → ingredients. */
    public static function tabOf(string $field): string
    {
        $prefix = strtok($field, '.');
        return match ($prefix) {
            'ing', 'ingg' => 'ingredients',
            'step', 'stepg', 'stepimg' => 'steps',
            'img', 'prog', 'pstep' => 'program',
            default       => self::TAB_OF[$field] ?? 'basics',
        };
    }

    /**
     * Values for the form: of a saved recipe, or for a new one in $category.
     * Same shape as what read() makes of a POST, so a form sent back with
     * errors shows exactly what was typed.
     */
    public static function values(Database $db, ?array $recipe, int $category = 0): array
    {
        if ($recipe === null) {
            return [
                'id' => 0, 'stamp' => 0, 'title' => '', 'slug' => '', 'teaser' => '', 'description' => '',
                'status' => 'draft', 'source_label' => '', 'source_url' => '',
                'cats' => $category > 0 ? [$category] : [], 'main_cat' => $category,
                'tags' => '', 'work_qty' => '', 'work_unit' => 'min', 'wait_qty' => '', 'wait_unit' => 'h',
                'base_qty' => '', 'base_unit' => '', 'scalable' => 1, 'notes_internal' => '',
                'ing' => [Rb2Ingredients::emptyGroup()], 'ing_paste' => '',
                'step' => [Rb2Steps::emptyGroup()], 'step_paste' => '',
                'program_id' => 0, 'img_main' => [], 'img_gallery' => [],
                'prog_mode' => 'use', 'prog_loaded' => 0, 'prog' => Rb2Programs::blank(), 'prog_shared_ok' => 0,
            ];
        }
        $id   = (int) $recipe['id'];
        $cats = Rb2Recipes::categoriesOf($db, $id);
        [$workQty, $workUnit] = self::splitMinutes($recipe['work_min']);
        [$waitQty, $waitUnit] = self::splitMinutes($recipe['wait_min']);
        $images = Rb2Images::load($db, $id);
        $steps  = Rb2Steps::load($db, $id);
        foreach ($steps as &$g) {
            foreach ($g['rows'] as &$r) {
                $r['img'] = $images['step'][$r['id']] ?? [];
            }
            unset($r);
        }
        unset($g);
        return [
            'id'           => $id,
            'stamp'        => (int) $recipe['updated_at'],
            'title'        => (string) $recipe['title'],
            'slug'         => (string) $recipe['slug'],
            'teaser'       => (string) $recipe['teaser'],
            'description'  => (string) $recipe['description'],
            'status'       => (string) $recipe['status'],
            'source_label' => (string) $recipe['source_label'],
            'source_url'   => (string) $recipe['source_url'],
            'cats'         => array_map(fn (array $c): int => (int) $c['id'], $cats),
            'main_cat'     => $cats ? (int) $cats[0]['id'] : 0,
            'tags'         => implode(', ', Rb2Recipes::tagsOf($db, $id)),
            'work_qty'     => $workQty, 'work_unit' => $workUnit,
            'wait_qty'     => $waitQty, 'wait_unit' => $waitUnit,
            'base_qty'     => $recipe['base_qty'] === null ? '' : self::formatNumber((float) $recipe['base_qty']),
            'base_unit'    => (string) $recipe['base_unit'],
            'scalable'     => (int) $recipe['scalable'],
            'notes_internal' => (string) $recipe['notes_internal'],
            'ing'          => Rb2Ingredients::load($db, $id),
            'ing_paste'    => '',
            'step'         => $steps,
            'step_paste'   => '',
            'program_id'   => (int) $recipe['program_id'],
            'prog_mode'    => 'use',
            'prog_loaded'  => (int) $recipe['program_id'],
            'prog'         => Rb2Programs::load($db, (int) $recipe['program_id']) ?? Rb2Programs::blank(),
            'prog_shared_ok' => 0,
            'img_main'     => $images['main'],
            'img_gallery'  => $images['gallery'],
        ];
    }

    /** The posted form, as strings and ids, without judging it. */
    public static function read(array $in): array
    {
        $str  = fn (string $k): string => trim(str_replace("\r\n", "\n", (string) ($in[$k] ?? '')));
        $unit = fn (string $k, string $default): string => isset(self::TIME_UNITS[$in[$k] ?? '']) ? $in[$k] : $default;
        $cats = array_values(array_unique(array_filter(array_map('intval', (array) ($in['cats'] ?? [])), fn (int $c): bool => $c > 0)));
        return [
            'id'           => (int) ($in['id'] ?? 0),
            'stamp'        => (int) ($in['stamp'] ?? 0),
            'title'        => $str('title'),
            'slug'         => $str('slug'),
            'teaser'       => $str('teaser'),
            'description'  => (string) ($in['description'] ?? ''),
            'status'       => in_array($in['status'] ?? '', Rb2Recipes::STATUSES, true) ? $in['status'] : 'draft',
            'source_label' => $str('source_label'),
            'source_url'   => $str('source_url'),
            'cats'         => $cats,
            'main_cat'     => (int) ($in['main_cat'] ?? 0),
            'tags'         => $str('tags'),
            'work_qty'     => $str('work_qty'), 'work_unit' => $unit('work_unit', 'min'),
            'wait_qty'     => $str('wait_qty'), 'wait_unit' => $unit('wait_unit', 'h'),
            'base_qty'     => $str('base_qty'),
            'base_unit'    => $str('base_unit'),
            'scalable'     => empty($in['scalable']) ? 0 : 1,
            'notes_internal' => (string) ($in['notes_internal'] ?? ''),
            // the ingredients only when the form had them (older forms leave them alone)
            'ing_present'  => !empty($in['ing_present']),
            'ing'          => Rb2Ingredients::read($in),
            'ing_paste'    => '',
            'step_present' => !empty($in['step_present']),
            'step'         => Rb2Steps::read($in),
            'step_paste'   => '',
            'program_present' => !empty($in['program_present']),
            'program_id'   => max(0, (int) ($in['program_id'] ?? 0)),
            'prog_mode'    => in_array($in['prog_mode'] ?? '', Rb2Programs::MODES_EDIT, true) ? $in['prog_mode'] : 'use',
            'prog_loaded'  => max(0, (int) ($in['prog_loaded'] ?? 0)),
            'prog'         => Rb2Programs::read($in),
            'prog_shared_ok' => empty($in['prog_shared_ok']) ? 0 : 1,
            // the images: Rb2Images::read() fills them in, it needs the upload fields
            'img_present'  => !empty($in['img_present']),
            'img_main'     => [],
            'img_gallery'  => [],
        ];
    }

    /**
     * Checks the read form.
     *
     * @return array{0: array, 1: array} [data for save(), errors as field => language key]
     */
    public static function validate(Database $db, array $f, ?array $current, array $byId, bool $isAdmin = false): array
    {
        $e  = [];
        $id = $current ? (int) $current['id'] : 0;

        if ($current && $f['stamp'] !== (int) $current['updated_at']) {
            $e['stamp'] = 'ERR_CHANGED';
        }
        if ($f['title'] === '') {
            $e['title'] = 'ERR_TITLE_REQUIRED';
        } elseif (mb_strlen($f['title']) > Rb2Recipes::TITLE_MAX) {
            $e['title'] = 'ERR_TITLE_TOO_LONG';
        }

        // slug: typed → cleaned and must be free; empty → from the title, made free
        if ($f['slug'] !== '') {
            $slug = Rb2Slug::make($f['slug'], 'rezept');
            if (Rb2Slug::taken($db, 'recipe', $slug, $id)) {
                $e['slug'] = 'ERR_RECIPE_SLUG_TAKEN';
            }
        } else {
            $slug = Rb2Slug::unique($db, 'recipe', Rb2Slug::make($f['title'], 'rezept'), $id);
        }

        if (mb_strlen($f['teaser']) > self::TEASER_MAX) {
            $e['teaser'] = 'ERR_TEASER_TOO_LONG';
        }
        if (mb_strlen($f['source_label']) > self::SOURCE_LABEL_MAX) {
            $e['source_label'] = 'ERR_SOURCE_LABEL_TOO_LONG';
        }
        if ($f['source_url'] !== '' && !self::isWebUrl($f['source_url'])) {
            $e['source_url'] = 'ERR_SOURCE_URL';
        }

        $cats = array_values(array_filter($f['cats'], fn (int $c): bool => isset($byId[$c])));
        if ($cats === []) {
            $e['cats'] = 'ERR_CATS_REQUIRED';
        }
        $main = in_array($f['main_cat'], $cats, true) ? $f['main_cat'] : ($cats[0] ?? 0);

        $tags = self::splitTags($f['tags']);
        foreach ($tags as $t) {
            if (mb_strlen($t) > self::TAG_MAX) {
                $e['tags'] = 'ERR_TAG_TOO_LONG';
            }
        }
        if (count($tags) > self::TAGS_MAX) {
            $e['tags'] = 'ERR_TOO_MANY_TAGS';
        }

        $work = self::minutes($f['work_qty'], $f['work_unit']);
        if ($work === false) {
            $e['work'] = 'ERR_TIME';
        }
        $wait = self::minutes($f['wait_qty'], $f['wait_unit']);
        if ($wait === false) {
            $e['wait'] = 'ERR_TIME';
        }
        $baseQty = $f['base_qty'] === '' ? null : self::number($f['base_qty']);
        if ($baseQty === false || ($baseQty !== null && ($baseQty <= 0 || $baseQty > self::QTY_MAX))) {
            $e['base_qty'] = 'ERR_BASE_QTY';
        }
        if (mb_strlen($f['base_unit']) > self::UNIT_MAX) {
            $e['base_unit'] = 'ERR_UNIT_TOO_LONG';
        }

        $data = [
            'title'          => $f['title'],
            'slug'           => $slug,
            'teaser'         => $f['teaser'],
            'description'    => $f['description'],
            'status'         => $f['status'],
            'source_label'   => $f['source_label'],
            'source_url'     => $f['source_url'],
            'work_min'       => $work === false ? null : $work,
            'wait_min'       => $wait === false ? null : $wait,
            'base_qty'       => $baseQty === false || $baseQty === null ? null : round($baseQty, 3),
            'base_unit'      => $f['base_unit'],
            'scalable'       => $f['scalable'],
            'notes_internal' => $f['notes_internal'],
            '_cats'          => $cats,
            '_main'          => $main,
            '_tags'          => $tags,
        ];
        if ($f['ing_present'] ?? false) {
            [$data['_ing'], $ingErrors] = Rb2Ingredients::validate($f['ing']);
            $e += $ingErrors;
        }
        if ($f['step_present'] ?? false) {
            [$data['_step'], $stepErrors] = Rb2Steps::validate($f['step']);
            $e += $stepErrors;
        }
        if ($f['program_present'] ?? false) {
            $program = (int) $f['program_id'];
            $mode    = $f['prog_mode'] ?? 'use';
            if ($mode !== 'new' && $program > 0 && !$db->fetchValue('SELECT 1 FROM `' . rb2_table('programs') . '` WHERE `id` = ?', [$program])) {
                $e['program'] = 'ERR_PROGRAM_MISSING';
            } elseif ($mode === 'edit' && ($program === 0 || $program !== (int) $f['prog_loaded'])) {
                // the form shows another program than the one chosen (without script)
                $e['program'] = 'ERR_PROGRAM_RELOAD';
            } elseif ($mode === 'edit') {
                $others = Rb2Programs::usedByOthers($db, $program, $id);
                if ($others > 0 && !$isAdmin) {
                    $e['prog.shared'] = ['ERR_PROGRAM_SHARED', $others];
                } elseif ($others > 0 && empty($f['prog_shared_ok'])) {
                    $e['prog.shared'] = ['ERR_PROGRAM_SHARED_CONFIRM', $others];
                }
            }
            $data['program_id'] = $program > 0 ? $program : null;
            if ($mode === 'edit' || $mode === 'new') {
                [$prog, $progErrors] = Rb2Programs::validate($f['prog']);
                $e += $progErrors;
                $data['_prog'] = ['id' => $mode === 'edit' ? $program : 0] + $prog;
            }
        }
        if ($id > 0 && ($f['img_present'] ?? false)) {
            $e += Rb2Images::validate($f);
            $data['_img'] = ['img_main' => $f['img_main'], 'img_gallery' => $f['img_gallery'], 'step' => $f['step']];
        }
        return [$data, $e];
    }

    /** Saves a checked form; returns the id of the recipe. */
    public static function save(Database $db, array $data, ?array $current, int $userId): int
    {
        return $db->transaction(function (Database $db) use ($data, $current, $userId): int {
            $cats = $data['_cats'];
            $main = $data['_main'];
            $tags = $data['_tags'];
            $ing  = $data['_ing'] ?? null;
            $step = $data['_step'] ?? null;
            $img  = $data['_img'] ?? null;
            $prog = $data['_prog'] ?? null;
            unset($data['_cats'], $data['_main'], $data['_tags'], $data['_ing'], $data['_step'], $data['_img'], $data['_prog']);
            if ($prog !== null) {
                $data['program_id'] = Rb2Programs::save($db, $prog['id'], $prog, $userId);
            }

            $now   = time();
            $table = rb2_table('recipes');
            $data['updated_at'] = $now;
            $data['updated_by'] = $userId;

            if ($current === null) {
                $data += ['uuid' => rb2_uuid(), 'created_at' => $now, 'created_by' => $userId];
                $done = $db->insertRow($table, $data);
                if ($done !== true) {
                    throw new RuntimeException(is_string($done) ? $done : 'insert failed');
                }
                $id = (int) $db->lastInsertId();
            } else {
                $id   = (int) $current['id'];
                $sets = implode(', ', array_map(fn (string $k): string => "`$k` = ?", array_keys($data)));
                $db->query("UPDATE `$table` SET $sets WHERE `id` = ?", array_merge(array_values($data), [$id]));
                if ($db->hasError()) {
                    throw new RuntimeException($db->getError());
                }
                Rb2Slug::remember($db, 'recipe', $id, (string) $current['slug'], $data['slug']);
            }

            $rc = rb2_table('recipe_categories');
            $db->query("DELETE FROM `$rc` WHERE `recipe_id` = ?", [$id]);
            foreach ($cats as $c) {
                $db->insertRow($rc, ['recipe_id' => $id, 'category_id' => $c, 'is_main' => $c === $main ? 1 : 0]);
            }

            $rt = rb2_table('recipe_tags');
            $db->query("DELETE FROM `$rt` WHERE `recipe_id` = ?", [$id]);
            foreach (self::tagIds($db, $tags) as $t) {
                $db->insertRow($rt, ['recipe_id' => $id, 'tag_id' => $t]);
            }
            if ($ing !== null) {
                Rb2Ingredients::save($db, $id, $ing);
            }
            $stepIds = $step !== null ? Rb2Steps::save($db, $id, $step) : null;
            if ($img !== null && $stepIds !== null) {
                Rb2Images::save($db, $id, $img, $stepIds);
            }
            return $id;
        });
    }

    /** Ids of the tags with these names; missing ones are created (case is ignored). */
    public static function tagIds(Database $db, array $names): array
    {
        $table = rb2_table('tags');
        $ids   = [];
        foreach ($names as $name) {
            $lc = mb_strtolower($name);
            $id = (int) $db->fetchValue("SELECT `id` FROM `$table` WHERE `name_lc` = ?", [$lc]);
            if ($id === 0) {
                $db->insertRow($table, [
                    'uuid' => rb2_uuid(), 'slug' => Rb2Slug::unique($db, 'tag', Rb2Slug::make($name, 'tag')),
                    'name' => $name, 'name_lc' => $lc,
                ]);
                $id = (int) $db->lastInsertId();
            }
            $ids[$id] = $id;
        }
        return array_values($ids);
    }

    /** All tag names, for the suggestions. */
    public static function tagNames(Database $db): array
    {
        return array_column($db->fetchAll('SELECT `name` FROM `' . rb2_table('tags') . '` ORDER BY `name_lc`'), 'name');
    }

    /** "Kuh, rohmilch ,  Kuh" → ['Kuh', 'rohmilch'] (first spelling wins) */
    public static function splitTags(string $s): array
    {
        $out = [];
        foreach (explode(',', $s) as $t) {
            $t = trim(preg_replace('/\s+/u', ' ', $t) ?? '');
            if ($t !== '' && !isset($out[mb_strtolower($t)])) {
                $out[mb_strtolower($t)] = $t;
            }
        }
        return array_values($out);
    }

    /** "1,5" / "1.5" / "2" → float; '' is not a number here; false if it is none. */
    public static function number(string $s): float|false
    {
        $s = str_replace([' ', ','], ['', '.'], $s);
        return preg_match('/^\d+(\.\d+)?$/', $s) ? (float) $s : false;
    }

    /** Quantity and unit → minutes; '' → null; false for nonsense. */
    public static function minutes(string $qty, string $unit): int|null|false
    {
        if ($qty === '') {
            return null;
        }
        $n = self::number($qty);
        if ($n === false) {
            return false;
        }
        $m = (int) round($n * (self::TIME_UNITS[$unit] ?? 1));
        return $m > 100 * 365 * 1440 ? false : $m;
    }

    /** Minutes → [quantity, unit] in the largest unit that fits evenly. */
    public static function splitMinutes(mixed $min): array
    {
        if ($min === null || $min === '') {
            return ['', 'min'];
        }
        $min = (int) $min;
        foreach (['d' => 1440, 'h' => 60] as $unit => $f) {
            if ($min > 0 && $min % $f === 0) {
                return [(string) intdiv($min, $f), $unit];
            }
        }
        return [(string) $min, 'min'];
    }

    /** 10.000 → "10", 2.500 → "2,5" (decimal comma as typed in German) */
    public static function formatNumber(float $n): string
    {
        $s = rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
        return LANGUAGE === 'DE' ? str_replace('.', ',', $s) : $s;
    }

    public static function isWebUrl(string $url): bool
    {
        if (mb_strlen($url) > self::SOURCE_URL_MAX || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    /** Ripening time of a program in hours (sum of its steps), 0 without one. */
    public static function programHours(Database $db, int $programId): int
    {
        return $programId > 0
            ? (int) $db->fetchValue('SELECT COALESCE(SUM(`duration_h`), 0) FROM `' . rb2_table('program_steps') . '` WHERE `program_id` = ?', [$programId])
            : 0;
    }
}
