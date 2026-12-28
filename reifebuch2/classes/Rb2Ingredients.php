<?php
/**
 * ReifeBuch 2 — ingredients of a recipe: the form part, and "paste a list"
 *
 * In the form the groups and rows come in the order of the page:
 *   ing_groups[<key>][title]   key: g<id> for a saved group, anything else for a new one
 *   ing[<n>][g|qty|unit|name|hint|fix]   g = key of the group the row is in
 *   ing_paste                  text, appended as rows (and groups) when read
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Ingredients
{
    public const NAME_MAX  = 255;
    public const HINT_MAX  = 255;
    public const UNIT_MAX  = 50;
    public const TITLE_MAX = 200;
    public const ROWS_MAX  = 300;
    /** empty rows the form offers at the end (more with script) */
    public const BLANK_ROWS = 5;

    private const FRACTIONS = ['½' => .5, '⅓' => 1 / 3, '⅔' => 2 / 3, '¼' => .25, '¾' => .75, '⅕' => .2, '⅛' => .125, '⅜' => .375, '⅝' => .625, '⅞' => .875];

    /** units known to "paste a list" besides those of the settings */
    private const KNOWN_UNITS = ['g', 'kg', 'mg', 'ml', 'cl', 'dl', 'l', 'tl', 'el', 'msp', 'prise', 'prisen', 'stück', 'stk', 'pck', 'päckchen', 'becher', 'tasse', 'tassen', 'bund', 'zehe', 'zehen', 'scheibe', 'scheiben', 'tropfen', 'dose', 'dosen', 'piece', 'pieces', 'pinch', 'tsp', 'tbsp', 'cup', 'cups', 'oz', 'lb', '%'];

    /**
     * Groups with rows as the form shows them, from the saved rows.
     * [ {key, title, rows: [ {n, qty, unit, name, hint, fix} ]} ]
     */
    public static function load(Database $db, int $recipeId): array
    {
        $groups = [];
        foreach ($db->fetchAll(
            'SELECT `id`, `title` FROM `' . rb2_table('groups') . "` WHERE `recipe_id` = ? AND `kind` = 'ingredients' ORDER BY `position`, `id`",
            [$recipeId]
        ) as $g) {
            $groups['g' . $g['id']] = ['key' => 'g' . $g['id'], 'title' => (string) $g['title'], 'rows' => []];
        }
        $n = 0;
        foreach ($db->fetchAll(
            'SELECT * FROM `' . rb2_table('ingredients') . '` WHERE `recipe_id` = ? ORDER BY `position`, `id`',
            [$recipeId]
        ) as $r) {
            $key = 'g' . (int) $r['group_id'];
            if (!isset($groups[$key])) {
                // a row without its group (import, damaged data) gets one
                $groups[$key] = ['key' => $key, 'title' => '', 'rows' => []];
            }
            $groups[$key]['rows'][] = [
                'n'    => $n++,
                'qty'  => $r['qty'] === null ? '' : Rb2RecipeForm::formatNumber((float) $r['qty']),
                'unit' => (string) $r['unit'],
                'name' => (string) $r['name'],
                'hint' => (string) $r['hint'],
                'fix'  => (int) $r['no_scale'],
            ];
        }
        return array_values($groups) ?: [self::emptyGroup()];
    }

    public static function emptyGroup(string $key = 'new1', string $title = ''): array
    {
        return ['key' => $key, 'title' => $title, 'rows' => []];
    }

    /** The groups and rows of a POST, in its order, the pasted list appended. */
    public static function read(array $in): array
    {
        $groups = [];
        foreach ((array) ($in['ing_groups'] ?? []) as $key => $g) {
            $key = self::key((string) $key);
            if ($key !== '' && !isset($groups[$key])) {
                $groups[$key] = ['key' => $key, 'title' => trim((string) ($g['title'] ?? '')), 'rows' => []];
            }
        }
        if ($groups === []) {
            $groups['new1'] = self::emptyGroup();
        }
        $last = array_key_last($groups);
        $n    = 0;
        foreach ((array) ($in['ing'] ?? []) as $r) {
            if (!is_array($r)) {
                continue;
            }
            $row = [
                'n'    => $n,
                'qty'  => trim((string) ($r['qty'] ?? '')),
                'unit' => trim((string) ($r['unit'] ?? '')),
                'name' => trim((string) ($r['name'] ?? '')),
                'hint' => trim((string) ($r['hint'] ?? '')),
                'fix'  => empty($r['fix']) ? 0 : 1,
            ];
            if ($row['qty'] === '' && $row['unit'] === '' && $row['name'] === '' && $row['hint'] === '') {
                continue;   // an empty row is no row
            }
            $g = self::key((string) ($r['g'] ?? ''));
            $groups[isset($groups[$g]) ? $g : $last]['rows'][] = $row;
            $n++;
        }

        // the pasted list: rows to the last group, "Teig:" starts a new one
        $paste = (string) ($in['ing_paste'] ?? '');
        if (trim($paste) !== '') {
            $i = 0;
            foreach (self::parse($paste, (array) rb2_setting('units')) as $item) {
                if (isset($item['group'])) {
                    $last = 'paste' . (++$i);
                    $groups[$last] = self::emptyGroup($last, $item['group']);
                    continue;
                }
                $groups[$last]['rows'][] = ['n' => $n++, 'fix' => 0] + $item;
            }
        }
        return array_values($groups);
    }

    /**
     * Checks the groups; errors as "ing.<n>" => [language key, position] and
     * "ingg.<key>" => [language key, number of the group].
     *
     * @return array{0: array, 1: array} [groups with qty as float|null, errors]
     */
    public static function validate(array $groups): array
    {
        $errors = [];
        $pos    = 0;
        $count  = 0;
        foreach ($groups as $gi => &$g) {
            if (mb_strlen($g['title']) > self::TITLE_MAX) {
                $errors['ingg.' . $g['key']] = ['ERR_GROUP_TITLE_TOO_LONG', $gi + 1];
            }
            foreach ($g['rows'] as &$r) {
                $pos++;
                $count++;
                $qty = $r['qty'] === '' ? null : self::quantity($r['qty']);
                $err = null;
                if ($r['name'] === '') {
                    $err = 'ERR_ING_NAME_REQUIRED';
                } elseif (mb_strlen($r['name']) > self::NAME_MAX || mb_strlen($r['hint']) > self::HINT_MAX) {
                    $err = 'ERR_ING_TOO_LONG';
                } elseif (mb_strlen($r['unit']) > self::UNIT_MAX) {
                    $err = 'ERR_ING_UNIT_TOO_LONG';
                } elseif ($qty === false || ($qty !== null && ($qty <= 0 || $qty > Rb2RecipeForm::QTY_MAX))) {
                    $err = 'ERR_ING_QTY';
                }
                if ($err !== null) {
                    $errors['ing.' . $r['n']] = [$err, $pos];
                }
                $r['qty_value'] = $qty === false ? null : $qty;
            }
            unset($r);
        }
        unset($g);
        if ($count > self::ROWS_MAX) {
            $errors['ing.max'] = ['ERR_TOO_MANY_INGREDIENTS', self::ROWS_MAX];
        }
        return [$groups, $errors];
    }

    /** Replaces the ingredients of a recipe (inside the transaction of the form). */
    public static function save(Database $db, int $recipeId, array $groups): void
    {
        $gt = rb2_table('groups');
        $it = rb2_table('ingredients');
        $db->query("DELETE FROM `$it` WHERE `recipe_id` = ?", [$recipeId]);
        $db->query("DELETE FROM `$gt` WHERE `recipe_id` = ? AND `kind` = 'ingredients'", [$recipeId]);

        $gpos = 0;
        $pos  = 0;
        foreach ($groups as $g) {
            if ($g['rows'] === []) {
                continue;   // a group without rows is dropped
            }
            self::insert($db, $gt, ['recipe_id' => $recipeId, 'kind' => 'ingredients', 'title' => $g['title'], 'position' => ++$gpos]);
            $gid = (int) $db->lastInsertId();
            foreach ($g['rows'] as $r) {
                self::insert($db, $it, [
                    'recipe_id' => $recipeId, 'group_id' => $gid, 'position' => ++$pos,
                    'qty' => $r['qty_value'] === null ? null : round($r['qty_value'], 3),
                    'unit' => $r['unit'], 'name' => $r['name'], 'hint' => $r['hint'], 'no_scale' => $r['fix'],
                ]);
            }
        }
    }

    /**
     * "1,5" "1.5" "1/2" "1 1/2" "½" "1½" → float; false if it is none.
     */
    public static function quantity(string $s): float|false
    {
        $s = trim(str_replace(',', '.', $s));
        foreach (self::FRACTIONS as $glyph => $value) {
            if (str_ends_with($s, $glyph)) {
                $whole = trim(substr($s, 0, -strlen($glyph)));
                if ($whole === '') {
                    return $value;
                }
                return preg_match('/^\d+$/', $whole) ? (int) $whole + $value : false;
            }
        }
        if (preg_match('/^(?:(\d+)\s+)?(\d+)\s*\/\s*(\d+)$/', $s, $m)) {
            return (int) $m[3] === 0 ? false : (int) $m[1] + (int) $m[2] / (int) $m[3];
        }
        return preg_match('/^\d+(\.\d+)?$/', $s) ? (float) $s : false;
    }

    /**
     * Splits a pasted list. Each line becomes a row; a line that ends with ":"
     * starts a group. "500 g Mehl (Type 550)" → qty 500, unit g, name Mehl,
     * hint Type 550; a hint may also follow a comma.
     *
     * @param array $units units of the settings, as known units besides the built-in ones
     * @return array [ {group} | {qty, unit, name, hint} ] (qty as text, as typed in the form)
     */
    public static function parse(string $text, array $units = []): array
    {
        $known = array_flip(array_map(fn ($u): string => mb_strtolower(rtrim((string) $u, '.')), array_merge(self::KNOWN_UNITS, $units)));
        $glyphs = implode('', array_keys(self::FRACTIONS));
        $out = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            // bullets and list markers
            $line = trim(preg_replace('/^\s*(?:[-*•·–]+|\d+[.)])\s+/u', '', $line) ?? '');
            $line = preg_replace('/\s+/u', ' ', $line) ?? '';
            if ($line === '') {
                continue;
            }
            if (str_ends_with($line, ':')) {
                $out[] = ['group' => mb_substr(rtrim(mb_substr($line, 0, -1)), 0, self::TITLE_MAX)];
                continue;
            }
            $qty = '';
            $rest = $line;
            // a quantity at the start: 1 1/2, 1/2, 1,5, 1½, ½ — glued units like "500g" too
            if (preg_match('~^((?:\d+\s+)?\d+\s*/\s*\d+|\d+(?:[.,]\d+)?[' . $glyphs . ']?|[' . $glyphs . '])(?=\s|$|[^\d.,/\s])\s*(.*)$~u', $rest, $m)
                && self::quantity($m[1]) !== false
                && !preg_match('/^(?:[-–]|bis\b|to\b)/u', $m[2])) {   // no ranges: "1-2 Eier" stays a name
                $qty  = $m[1];
                $rest = $m[2];
            }
            $unit = '';
            if ($qty !== '' && preg_match('/^(\S+)\s*(.*)$/u', $rest, $m) && isset($known[mb_strtolower(rtrim($m[1], '.'))])) {
                $unit = $m[1];
                $rest = $m[2];
            }
            $hint = '';
            if (preg_match('/^(.*?)\s*\((.+)\)$/u', $rest, $m) && $m[1] !== '') {
                [$rest, $hint] = [$m[1], $m[2]];
            } elseif (preg_match('/^([^,]+),\s*(.+)$/u', $rest, $m)) {
                [$rest, $hint] = [$m[1], $m[2]];
            }
            if ($rest === '') {
                // only a quantity and a unit: keep the line as the name
                [$qty, $unit, $rest] = ['', '', $line];
            }
            $out[] = [
                'qty'  => $qty,
                'unit' => mb_substr($unit, 0, self::UNIT_MAX),
                'name' => mb_substr(trim($rest), 0, self::NAME_MAX),
                'hint' => mb_substr(trim($hint), 0, self::HINT_MAX),
            ];
        }
        return $out;
    }

    /** a group key from the form: letters and digits only */
    private static function key(string $key): string
    {
        return substr(preg_replace('/[^a-z0-9]/i', '', $key) ?? '', 0, 20);
    }

    private static function insert(Database $db, string $table, array $row): void
    {
        $done = $db->insertRow($table, $row);
        if ($done !== true) {
            throw new RuntimeException(is_string($done) ? $done : 'insert into ' . $table . ' failed');
        }
    }
}
