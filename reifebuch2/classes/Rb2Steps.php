<?php
/**
 * ReifeBuch 2 — steps of a recipe: the form part, and "paste a list"
 *
 * In the form the groups and steps come in the order of the page:
 *   step_groups[<key>][title]
 *   step[<n>][g|id|text|dq|du|temp]   id = saved step (kept, so its image stays),
 *                                     dq/du = duration and its unit
 *   step_paste                        text, appended as steps when read
 *
 * Steps keep their ids when saved (images point to them); groups are
 * written new each time.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Steps
{
    public const TEXT_MAX   = 5000;
    public const TITLE_MAX  = 200;
    public const ROWS_MAX   = 200;
    public const BLANK_ROWS = 3;
    public const TEMP_MIN   = -100;
    public const TEMP_MAX   = 1000;
    /** a pasted line ending with ":" is a group only when it is this short */
    private const GROUP_LINE_MAX = 80;

    public static function emptyGroup(string $key = 'new1', string $title = ''): array
    {
        return ['key' => $key, 'title' => $title, 'rows' => []];
    }

    /** [ {key, title, rows: [ {n, id, text, dq, du, temp}, … ]} ] from the saved steps */
    public static function load(Database $db, int $recipeId): array
    {
        $groups = [];
        foreach ($db->fetchAll(
            'SELECT `id`, `title` FROM `' . rb2_table('groups') . "` WHERE `recipe_id` = ? AND `kind` = 'steps' ORDER BY `position`, `id`",
            [$recipeId]
        ) as $g) {
            $groups['g' . $g['id']] = ['key' => 'g' . $g['id'], 'title' => (string) $g['title'], 'rows' => []];
        }
        $n = 0;
        foreach ($db->fetchAll('SELECT * FROM `' . rb2_table('steps') . '` WHERE `recipe_id` = ? ORDER BY `position`, `id`', [$recipeId]) as $r) {
            $key = 'g' . (int) $r['group_id'];
            if (!isset($groups[$key])) {
                $groups[$key] = ['key' => $key, 'title' => '', 'rows' => []];
            }
            [$dq, $du] = Rb2RecipeForm::splitMinutes($r['duration_min']);
            $groups[$key]['rows'][] = [
                'n'    => $n++,
                'id'   => (int) $r['id'],
                'text' => (string) $r['text'],
                'dq'   => $dq,
                'du'   => $du,
                'temp' => $r['temp'] === null ? '' : Rb2RecipeForm::formatNumber((float) $r['temp']),
            ];
        }
        return array_values($groups) ?: [self::emptyGroup()];
    }

    /** The groups and steps of a POST in its order, the pasted list appended. */
    public static function read(array $in): array
    {
        $groups = [];
        foreach ((array) ($in['step_groups'] ?? []) as $key => $g) {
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
        foreach ((array) ($in['step'] ?? []) as $pk => $r) {
            if (!is_array($r)) {
                continue;
            }
            $row = [
                'n'    => $n,
                'pk'   => (string) $pk,             // the key in the POST: its image is stepimg_<pk>
                'id'   => max(0, (int) ($r['id'] ?? 0)),
                'text' => trim(str_replace("\r\n", "\n", (string) ($r['text'] ?? ''))),
                'dq'   => trim((string) ($r['dq'] ?? '')),
                'du'   => isset(Rb2RecipeForm::TIME_UNITS[$r['du'] ?? '']) ? $r['du'] : 'min',
                'temp' => trim((string) ($r['temp'] ?? '')),
            ];
            $hasImage = is_string($in['stepimg_' . $pk] ?? null) && $in['stepimg_' . $pk] !== '';
            if ($row['text'] === '' && $row['dq'] === '' && $row['temp'] === '' && !$hasImage) {
                continue;
            }
            $g = self::key((string) ($r['g'] ?? ''));
            $groups[isset($groups[$g]) ? $g : $last]['rows'][] = $row;
            $n++;
        }

        $paste = (string) ($in['step_paste'] ?? '');
        if (trim($paste) !== '') {
            $i = 0;
            foreach (self::parse($paste) as $item) {
                if (isset($item['group'])) {
                    $last = 'paste' . (++$i);
                    $groups[$last] = self::emptyGroup($last, $item['group']);
                    continue;
                }
                $groups[$last]['rows'][] = ['n' => $n++, 'pk' => '', 'id' => 0, 'text' => $item['text'], 'dq' => '', 'du' => 'min', 'temp' => ''];
            }
        }
        return array_values($groups);
    }

    /**
     * @return array{0: array, 1: array} [groups with minutes/temp as values, errors
     *         "step.<n>" => [key, number of the step], "stepg.<key>" => [key, number of the group]]
     */
    public static function validate(array $groups): array
    {
        $errors = [];
        $pos    = 0;
        foreach ($groups as $gi => &$g) {
            if (mb_strlen($g['title']) > self::TITLE_MAX) {
                $errors['stepg.' . $g['key']] = ['ERR_STEP_GROUP_TOO_LONG', $gi + 1];
            }
            foreach ($g['rows'] as &$r) {
                $pos++;
                $min  = Rb2RecipeForm::minutes($r['dq'], $r['du']);
                $temp = $r['temp'] === '' ? null : self::temperature($r['temp']);
                $err  = null;
                if ($r['text'] === '') {
                    $err = 'ERR_STEP_TEXT_REQUIRED';
                } elseif (mb_strlen($r['text']) > self::TEXT_MAX) {
                    $err = 'ERR_STEP_TOO_LONG';
                } elseif ($min === false) {
                    $err = 'ERR_STEP_TIME';
                } elseif ($temp === false) {
                    $err = 'ERR_STEP_TEMP';
                }
                if ($err !== null) {
                    $errors['step.' . $r['n']] = [$err, $pos];
                }
                $r['minutes'] = $min === false ? null : $min;
                $r['temp_value'] = $temp === false ? null : $temp;
            }
            unset($r);
        }
        unset($g);
        if ($pos > self::ROWS_MAX) {
            $errors['step.max'] = ['ERR_TOO_MANY_STEPS', self::ROWS_MAX];
        }
        return [$groups, $errors];
    }

    /** "32" "32,5" "-2" → float within the limits; false otherwise */
    public static function temperature(string $s): float|false
    {
        $s = str_replace([' ', ',', '°C', '°'], ['', '.', '', ''], $s);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            return false;
        }
        $t = round((float) $s, 1);
        return $t < self::TEMP_MIN || $t > self::TEMP_MAX ? false : $t;
    }

    /**
     * Writes the steps of a recipe (inside the transaction of the form):
     * known ids are updated, new steps inserted, missing ones deleted.
     * Images of a deleted step stay, as gallery images (unless the form
     * writes the images too, Rb2Images::save()).
     *
     * @return array [step n => step id]
     */
    public static function save(Database $db, int $recipeId, array $groups): array
    {
        $gt = rb2_table('groups');
        $st = rb2_table('steps');
        $existing = array_flip(array_map('intval', array_column(
            $db->fetchAll("SELECT `id` FROM `$st` WHERE `recipe_id` = ?", [$recipeId]), 'id'
        )));
        $db->query("DELETE FROM `$gt` WHERE `recipe_id` = ? AND `kind` = 'steps'", [$recipeId]);

        $kept = [];
        $ids  = [];
        $gpos = 0;
        $pos  = 0;
        foreach ($groups as $g) {
            if ($g['rows'] === []) {
                continue;
            }
            self::insert($db, $gt, ['recipe_id' => $recipeId, 'kind' => 'steps', 'title' => $g['title'], 'position' => ++$gpos]);
            $gid = (int) $db->lastInsertId();
            foreach ($g['rows'] as $r) {
                $row = [
                    'group_id' => $gid, 'position' => ++$pos, 'text' => $r['text'],
                    'duration_min' => $r['minutes'], 'temp' => $r['temp_value'],
                ];
                $id = (int) $r['id'];
                if ($id > 0 && isset($existing[$id]) && !isset($kept[$id])) {
                    $sets = implode(', ', array_map(fn (string $k): string => "`$k` = ?", array_keys($row)));
                    $db->query("UPDATE `$st` SET $sets WHERE `id` = ? AND `recipe_id` = ?", array_merge(array_values($row), [$id, $recipeId]));
                    if ($db->hasError()) {
                        throw new RuntimeException($db->getError());
                    }
                } else {
                    self::insert($db, $st, ['recipe_id' => $recipeId] + $row);
                    $id = (int) $db->lastInsertId();
                }
                $kept[$id] = true;
                $ids[$r['n']] = $id;
            }
        }

        $gone = array_values(array_diff(array_keys($existing), array_keys($kept)));
        if ($gone !== []) {
            $in = implode(',', array_fill(0, count($gone), '?'));
            $db->query("DELETE FROM `$st` WHERE `recipe_id` = ? AND `id` IN ($in)", array_merge([$recipeId], $gone));
            $db->query('UPDATE `' . rb2_table('images') . "` SET `step_id` = NULL, `role` = 'gallery' WHERE `recipe_id` = ? AND `step_id` IN ($in)", array_merge([$recipeId], $gone));
        }
        return $ids;
    }

    /**
     * A pasted method: each paragraph is a step, or each line when there are
     * no empty lines. Numbering in front ("1.", "2)", "Schritt 3:") is removed;
     * a short line ending with ":" starts a group.
     *
     * @return array [ {group} | {text} ]
     */
    public static function parse(string $text): array
    {
        $text   = trim(str_replace("\r\n", "\n", $text));
        $blocks = preg_match('/\n\s*\n/u', $text) ? preg_split('/\n\s*\n/u', $text) : preg_split('/\n/u', $text);
        $out    = [];
        foreach ($blocks as $block) {
            $block = trim(preg_replace('/[ \t]+/u', ' ', $block) ?? '');
            $block = trim(preg_replace('/^(?:(?:schritt|step)\s*\d+\s*[:.)]?|\d+\s*[.)]|[-*•·–])\s*/iu', '', $block) ?? '');
            if ($block === '') {
                continue;
            }
            if (str_ends_with($block, ':') && !str_contains($block, "\n") && mb_strlen($block) <= self::GROUP_LINE_MAX) {
                $out[] = ['group' => rtrim(mb_substr($block, 0, -1))];
                continue;
            }
            $out[] = ['text' => mb_substr($block, 0, self::TEXT_MAX)];
        }
        return $out;
    }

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
