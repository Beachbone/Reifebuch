<?php
/**
 * ReifeBuch 2 — ripening programs: reading, checking and saving them
 *
 * A program is used by any number of recipes. It is edited in the recipe
 * form (tab "program & images") and saved with the recipe:
 *   program_id     the program the recipe uses (0 = none)
 *   prog_mode      use  = take it as it is
 *                  edit = change this program (only used by this recipe, or
 *                         an administrator who confirms prog_shared_ok)
 *                  new  = save name and steps below as a new program
 *   prog_loaded    the program whose name and steps the form shows
 *   prog[name|description]
 *   pstep[<n>][dq|du|temp|hum|mode|loss|notes]
 *
 * The limits are those of reifpi.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Programs
{
    public const NAME_MAX   = 200;
    public const DESC_MAX   = 2000;
    public const NOTES_MAX  = 1000;
    public const STEPS_MAX  = 20;
    public const BLANK_ROWS = 2;
    public const HOURS_MIN  = 1;
    public const HOURS_MAX  = 9999;
    public const TEMP_MIN   = -2;
    public const TEMP_MAX   = 40;
    public const MODES      = [1 => 'MODE_FULL', 2 => 'MODE_TEMP'];
    public const MODES_EDIT = ['use', 'edit', 'new'];
    /** units of a step's duration, in hours */
    public const UNITS = ['h' => 1, 'd' => 24];

    public static function blank(): array
    {
        return ['name' => '', 'description' => '', 'rows' => []];
    }

    /** {name, description, rows: [ {n, dq, du, temp, hum, mode, loss, notes} ]}, or null. */
    public static function load(Database $db, int $id): ?array
    {
        $p = $id > 0 ? $db->fetchRow('SELECT `name`, `description` FROM `' . rb2_table('programs') . '` WHERE `id` = ?', [$id]) : null;
        if (!$p) {
            return null;
        }
        $rows = [];
        foreach ($db->fetchAll('SELECT * FROM `' . rb2_table('program_steps') . '` WHERE `program_id` = ? ORDER BY `position`, `id`', [$id]) as $i => $s) {
            $h = (int) $s['duration_h'];
            $rows[] = [
                'n'     => $i,
                'dq'    => (string) ($h % 24 === 0 ? intdiv($h, 24) : $h),
                'du'    => $h % 24 === 0 ? 'd' : 'h',
                'temp'  => Rb2RecipeForm::formatNumber((float) $s['temp']),
                'hum'   => $s['humidity'] === null ? '' : Rb2RecipeForm::formatNumber((float) $s['humidity']),
                'mode'  => (int) $s['mode'] === 2 ? 2 : 1,
                'loss'  => $s['weight_loss_pct'] === null ? '' : Rb2RecipeForm::formatNumber((float) $s['weight_loss_pct']),
                'notes' => (string) $s['notes'],
                'hours' => $h,
            ];
        }
        return ['name' => (string) $p['name'], 'description' => (string) $p['description'], 'rows' => $rows];
    }

    /**
     * All programs for the choice: [ {id, name, hours, others, …load()} ],
     * others = number of recipes other than $recipeId that use it.
     */
    public static function choices(Database $db, int $recipeId): array
    {
        $used = [];
        foreach ($db->fetchAll(
            'SELECT `program_id`, COUNT(*) AS n FROM `' . rb2_table('recipes') . '` WHERE `program_id` IS NOT NULL AND `id` <> ? GROUP BY `program_id`',
            [$recipeId]
        ) as $u) {
            $used[(int) $u['program_id']] = (int) $u['n'];
        }
        $out = [];
        foreach ($db->fetchAll('SELECT `id` FROM `' . rb2_table('programs') . '` ORDER BY `name`, `id`') as $p) {
            $id   = (int) $p['id'];
            $prog = self::load($db, $id);
            $out[] = ['id' => $id, 'hours' => array_sum(array_column($prog['rows'], 'hours')), 'others' => $used[$id] ?? 0] + $prog;
        }
        return $out;
    }

    /** Recipes other than $recipeId that use the program. */
    public static function usedByOthers(Database $db, int $programId, int $recipeId): int
    {
        return (int) $db->fetchValue(
            'SELECT COUNT(*) FROM `' . rb2_table('recipes') . '` WHERE `program_id` = ? AND `id` <> ?',
            [$programId, $recipeId]
        );
    }

    /** The posted program, without judging it; empty rows are left out. */
    public static function read(array $in): array
    {
        $p    = is_array($in['prog'] ?? null) ? $in['prog'] : [];
        $str  = fn ($v): string => trim(str_replace("\r\n", "\n", is_string($v) ? $v : ''));
        $rows = [];
        $n    = 0;
        foreach ((array) ($in['pstep'] ?? []) as $r) {
            if (!is_array($r)) {
                continue;
            }
            $row = [
                'n'     => $n,
                'dq'    => $str($r['dq'] ?? ''),
                'du'    => isset(self::UNITS[$r['du'] ?? '']) ? $r['du'] : 'h',
                'temp'  => $str($r['temp'] ?? ''),
                'hum'   => $str($r['hum'] ?? ''),
                'mode'  => (int) ($r['mode'] ?? 1) === 2 ? 2 : 1,
                'loss'  => $str($r['loss'] ?? ''),
                'notes' => $str($r['notes'] ?? ''),
            ];
            if ($row['dq'] === '' && $row['temp'] === '' && $row['hum'] === '' && $row['loss'] === '' && $row['notes'] === '') {
                continue;
            }
            $rows[] = $row;
            $n++;
        }
        return ['name' => $str($p['name'] ?? ''), 'description' => $str($p['description'] ?? ''), 'rows' => $rows];
    }

    /**
     * @return array{0: array, 1: array} [ {name, description, steps: [ {duration_h, temp,
     *         humidity, mode, weight_loss_pct, notes} ]}, errors "prog.name", "pstep.<n>" => [key, number], … ]
     */
    public static function validate(array $p): array
    {
        $e = [];
        if ($p['name'] === '') {
            $e['prog.name'] = 'ERR_PROGRAM_NAME_REQUIRED';
        } elseif (mb_strlen($p['name']) > self::NAME_MAX) {
            $e['prog.name'] = 'ERR_PROGRAM_NAME_TOO_LONG';
        }
        if (mb_strlen($p['description']) > self::DESC_MAX) {
            $e['prog.description'] = 'ERR_PROGRAM_DESC_TOO_LONG';
        }
        if ($p['rows'] === []) {
            $e['pstep.none'] = 'ERR_PROGRAM_NO_STEPS';
        } elseif (count($p['rows']) > self::STEPS_MAX) {
            $e['pstep.max'] = ['ERR_PROGRAM_TOO_MANY_STEPS', self::STEPS_MAX];
        }
        $steps = [];
        foreach ($p['rows'] as $i => $r) {
            $hours = self::hours($r['dq'], $r['du']);
            $temp  = $r['temp'] === '' ? null : self::decimal($r['temp'], self::TEMP_MIN, self::TEMP_MAX);
            $hum   = $r['hum'] === '' ? null : self::decimal($r['hum'], 0, 100);
            $loss  = $r['loss'] === '' ? null : self::decimal($r['loss'], 0, 100);
            $err   = match (true) {
                $r['dq'] === ''                     => 'ERR_PSTEP_DURATION_REQUIRED',
                $hours === false                    => 'ERR_PSTEP_DURATION',
                $r['temp'] === ''                   => 'ERR_PSTEP_TEMP_REQUIRED',
                $temp === false                     => 'ERR_PSTEP_TEMP',
                $hum === false                      => 'ERR_PSTEP_HUM',
                $hum === null && $r['mode'] === 1   => 'ERR_PSTEP_HUM_REQUIRED',
                $loss === false                     => 'ERR_PSTEP_LOSS',
                mb_strlen($r['notes']) > self::NOTES_MAX => 'ERR_PSTEP_NOTES_TOO_LONG',
                default                             => null,
            };
            if ($err !== null) {
                $e['pstep.' . $r['n']] = [$err, $i + 1];
            }
            $steps[] = [
                'duration_h' => $hours === false ? 0 : (int) $hours, 'temp' => $temp === false ? null : $temp,
                'humidity' => $hum === false ? null : $hum, 'mode' => $r['mode'],
                'weight_loss_pct' => $loss === false ? null : $loss, 'notes' => $r['notes'],
            ];
        }
        return [['name' => $p['name'], 'description' => $p['description'], 'steps' => $steps], $e];
    }

    /** "2" + "d" → 48; false unless whole hours from 1 to 9999. */
    public static function hours(string $qty, string $unit): int|false
    {
        $n = Rb2RecipeForm::number($qty);
        if ($n === false) {
            return false;
        }
        $h = $n * (self::UNITS[$unit] ?? 1);
        if (abs($h - round($h)) > 0.0001) {
            return false;
        }
        $h = (int) round($h);
        return $h < self::HOURS_MIN || $h > self::HOURS_MAX ? false : $h;
    }

    /** "12,5" → 12.5 within the limits (one decimal); false otherwise. */
    public static function decimal(string $s, float $min, float $max): float|false
    {
        $s = str_replace([' ', ',', '°C', '°', '%'], ['', '.', '', '', ''], $s);
        if (!preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            return false;
        }
        $v = round((float) $s, 1);
        return $v < $min || $v > $max ? false : $v;
    }

    /**
     * Writes a checked program (inside the transaction of the form): a new
     * one for $id = 0, else the program $id with its steps replaced.
     *
     * @return int id of the program
     */
    public static function save(Database $db, int $id, array $data, int $userId): int
    {
        $table = rb2_table('programs');
        $now   = time();
        $row   = ['name' => $data['name'], 'description' => $data['description'], 'updated_at' => $now, 'updated_by' => $userId];
        if ($id > 0) {
            $db->query("UPDATE `$table` SET `name` = ?, `description` = ?, `updated_at` = ?, `updated_by` = ? WHERE `id` = ?", [...array_values($row), $id]);
            if ($db->hasError()) {
                throw new RuntimeException($db->getError());
            }
        } else {
            self::insert($db, $table, $row + ['uuid' => rb2_uuid(), 'created_at' => $now, 'created_by' => $userId]);
            $id = (int) $db->lastInsertId();
        }
        $st = rb2_table('program_steps');
        $db->query("DELETE FROM `$st` WHERE `program_id` = ?", [$id]);
        foreach ($data['steps'] as $i => $s) {
            self::insert($db, $st, ['program_id' => $id, 'position' => $i + 1] + $s);
        }
        return $id;
    }

    private static function insert(Database $db, string $table, array $row): void
    {
        $done = $db->insertRow($table, $row);
        if ($done !== true) {
            throw new RuntimeException(is_string($done) ? $done : 'insert into ' . $table . ' failed');
        }
    }
}
