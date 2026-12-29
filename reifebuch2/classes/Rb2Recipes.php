<?php
/**
 * ReifeBuch 2 — recipes: what the explorer lists, duplicating and deleting
 *
 * The form itself is Rb2RecipeForm.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Recipes
{
    public const TITLE_MAX = 200;
    public const STATUSES  = ['draft', 'published'];
    public const SORTS     = ['title', 'updated'];
    public const PER_PAGE  = 50;

    /** Tables holding rows of one recipe, emptied when it is deleted. */
    private const CHILD_TABLES = ['recipe_categories', 'recipe_tags', 'groups', 'ingredients', 'steps', 'images'];

    /**
     * Every recipe with id, title, status, and the categories it is in.
     * [ id => {id, title, status, cats: [category ids]} ], by title
     */
    public static function brief(Database $db): array
    {
        $list = [];
        foreach ($db->fetchAll('SELECT `id`, `title`, `status` FROM `' . rb2_table('recipes') . '` ORDER BY `title`, `id`') as $r) {
            $list[(int) $r['id']] = ['id' => (int) $r['id'], 'title' => $r['title'], 'status' => $r['status'], 'cats' => []];
        }
        foreach ($db->fetchAll('SELECT `recipe_id`, `category_id` FROM `' . rb2_table('recipe_categories') . '`') as $l) {
            if (isset($list[(int) $l['recipe_id']])) {
                $list[(int) $l['recipe_id']]['cats'][] = (int) $l['category_id'];
            }
        }
        return $list;
    }

    /**
     * Number of different recipes in each category and everything below it:
     * a recipe in two subcategories counts once for their parent.
     * [ category id => n ]
     */
    public static function counts(array $byId, array $brief): array
    {
        $parents = [];
        foreach ($byId as $id => $c) {
            $parents[$id] = (int) $c['parent_id'];
        }
        $sets = [];
        foreach ($brief as $rid => $r) {
            foreach ($r['cats'] as $cid) {
                // the category and its parents, at most once per recipe
                for ($c = $cid, $guard = 0; $c && isset($parents[$c]) && $guard < 50; $c = $parents[$c], $guard++) {
                    $sets[$c][$rid] = true;
                }
            }
        }
        $counts = [];
        foreach ($byId as $id => $c) {
            $counts[$id] = isset($sets[$id]) ? count($sets[$id]) : 0;
        }
        return $counts;
    }

    /** Recipes in no category (only after an import, the form asks for one). */
    public static function uncategorized(array $brief): array
    {
        return array_keys(array_filter($brief, fn (array $r): bool => $r['cats'] === []));
    }

    /**
     * One page of the list.
     *
     * $filter: cats (null = all, [] = in none, [ids] = in one of them),
     *          status ('' = any), sort ('title'|'updated'), page (from 1)
     *
     * @return array{rows: array, total: int, page: int, pages: int}
     */
    public static function listing(Database $db, array $filter): array
    {
        $r      = rb2_table('recipes');
        $rc     = rb2_table('recipe_categories');
        $where  = [];
        $params = [];

        $cats = $filter['cats'] ?? null;
        if ($cats === []) {
            $where[] = "NOT EXISTS (SELECT 1 FROM `$rc` x WHERE x.`recipe_id` = r.`id`)";
        } elseif (is_array($cats)) {
            $cats    = array_values(array_map('intval', $cats));
            $where[] = "EXISTS (SELECT 1 FROM `$rc` x WHERE x.`recipe_id` = r.`id` AND x.`category_id` IN ("
                     . implode(',', array_fill(0, count($cats), '?')) . '))';
            $params  = array_merge($params, $cats);
        }
        $status = (string) ($filter['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $where[]  = 'r.`status` = ?';
            $params[] = $status;
        }
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = (int) $db->fetchValue("SELECT COUNT(*) FROM `$r` r$sqlWhere", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($filter['page'] ?? 1)), $pages);

        $order = ($filter['sort'] ?? '') === 'updated' ? 'r.`updated_at` DESC, r.`id` DESC' : 'r.`title`, r.`id`';
        $rows  = $db->fetchAll(
            'SELECT r.`id`, r.`slug`, r.`title`, r.`status`, r.`program_id`, r.`updated_at`, r.`updated_by`,
                    p.`name` AS `program`, u.`display_name` AS `updated_name`,
                    (SELECT i.`path` FROM `' . rb2_table('images') . "` i WHERE i.`recipe_id` = r.`id` AND i.`role` IN ('main', 'gallery')
                        ORDER BY CASE WHEN i.`role` = 'main' THEN 0 ELSE 1 END, i.`position`, i.`id` LIMIT 1) AS `image`
               FROM `$r` r
               LEFT JOIN `" . rb2_table('programs') . '` p ON p.`id` = r.`program_id`
               LEFT JOIN `{TP}users` u ON u.`user_id` = r.`updated_by`'
            . $sqlWhere . " ORDER BY $order LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params
        );
        foreach ($rows as &$row) {
            $row['id']         = (int) $row['id'];
            $row['program_id'] = (int) $row['program_id'];
            $row['updated_at'] = (int) $row['updated_at'];
        }
        unset($row);

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** A recipe row, or null. */
    public static function get(Database $db, int $id): ?array
    {
        return $db->fetchRow('SELECT * FROM `' . rb2_table('recipes') . '` WHERE `id` = ?', [$id]);
    }

    /** [ {id, name, is_main}, … ] of a recipe, main category first. */
    public static function categoriesOf(Database $db, int $id): array
    {
        return $db->fetchAll(
            'SELECT c.`id`, c.`name`, rc.`is_main` FROM `' . rb2_table('recipe_categories') . '` rc
               JOIN `' . rb2_table('categories') . '` c ON c.`id` = rc.`category_id`
              WHERE rc.`recipe_id` = ? ORDER BY rc.`is_main` DESC, c.`name`',
            [$id]
        );
    }

    /** Names of the tags of a recipe. */
    public static function tagsOf(Database $db, int $id): array
    {
        return array_column($db->fetchAll(
            'SELECT t.`name` FROM `' . rb2_table('recipe_tags') . '` rt
               JOIN `' . rb2_table('tags') . '` t ON t.`id` = rt.`tag_id`
              WHERE rt.`recipe_id` = ? ORDER BY t.`name_lc`',
            [$id]
        ), 'name');
    }

    /**
     * Copies a recipe with its categories, tags, groups, ingredients, steps and
     * images (into the copy's own folder). The copy is a draft with its own
     * slug; it uses the same ripening program.
     *
     * @param string $titleFormat e.g. "%s (copy)"
     * @return int id of the copy
     */
    public static function duplicate(Database $db, int $id, int $userId, string $titleFormat): int
    {
        return $db->transaction(function (Database $db) use ($id, $userId, $titleFormat): int {
            $src = self::get($db, $id);
            if ($src === null) {
                throw new RuntimeException('recipe ' . $id . ' is missing');
            }
            $title = mb_substr(sprintf($titleFormat, $src['title']), 0, self::TITLE_MAX);
            $now   = time();
            $copy  = $src;
            unset($copy['id']);
            $copy = array_merge($copy, [
                'uuid'       => rb2_uuid(),
                'slug'       => Rb2Slug::unique($db, 'recipe', Rb2Slug::make($title, 'rezept')),
                'title'      => $title,
                'status'     => 'draft',
                'v1_id'      => null,
                'created_at' => $now, 'created_by' => $userId,
                'updated_at' => $now, 'updated_by' => $userId,
            ]);
            self::insert($db, 'recipes', $copy);
            $new = (int) $db->lastInsertId();

            foreach (['recipe_categories', 'recipe_tags'] as $t) {
                foreach ($db->fetchAll('SELECT * FROM `' . rb2_table($t) . '` WHERE `recipe_id` = ?', [$id]) as $row) {
                    self::insert($db, $t, ['recipe_id' => $new] + $row);
                }
            }
            $groups = [0 => 0];
            foreach ($db->fetchAll('SELECT * FROM `' . rb2_table('groups') . '` WHERE `recipe_id` = ? ORDER BY `id`', [$id]) as $row) {
                $old = (int) $row['id'];
                unset($row['id']);
                self::insert($db, 'groups', ['recipe_id' => $new] + $row);
                $groups[$old] = (int) $db->lastInsertId();
            }
            $steps = [];
            foreach (['ingredients', 'steps'] as $t) {
                foreach ($db->fetchAll('SELECT * FROM `' . rb2_table($t) . '` WHERE `recipe_id` = ? ORDER BY `id`', [$id]) as $row) {
                    $old = (int) $row['id'];
                    unset($row['id']);
                    $row['group_id'] = $groups[(int) $row['group_id']] ?? 0;
                    self::insert($db, $t, ['recipe_id' => $new] + $row);
                    if ($t === 'steps') {
                        $steps[$old] = (int) $db->lastInsertId();
                    }
                }
            }
            try {
                Rb2Images::copy($db, $id, $new, $steps);
            } catch (Throwable $e) {
                Rb2Images::removeFolder($new);    // no half copy; the transaction is undone
                throw $e;
            }
            return $new;
        });
    }

    /** Deletes a recipe and every row that belongs to it. */
    public static function delete(Database $db, int $id): void
    {
        $db->transaction(function (Database $db) use ($id): void {
            foreach (self::CHILD_TABLES as $t) {
                $db->query('DELETE FROM `' . rb2_table($t) . '` WHERE `recipe_id` = ?', [$id]);
            }
            $db->query('DELETE FROM `' . rb2_table('recipes') . '` WHERE `id` = ?', [$id]);
            Rb2Slug::forget($db, 'recipe', $id);
        });
    }

    private static function insert(Database $db, string $table, array $row): void
    {
        // insertRow() answers true, or the error message
        $done = $db->insertRow(rb2_table($table), $row);
        if ($done !== true) {
            throw new RuntimeException(is_string($done) ? $done : 'insert into ' . $table . ' failed');
        }
    }
}
