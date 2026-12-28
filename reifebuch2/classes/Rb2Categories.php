<?php
/**
 * ReifeBuch 2 — categories: a tree with a maximum depth
 *
 * Depth counts from 1 (top level). parent_id 0 = top level.
 * The order of siblings is `position`, changed only within one level.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Categories
{
    public const NAME_MAX = 200;
    public const DESC_MAX = 2000;

    /** All categories with the number of their own recipes, in tree order of the siblings. */
    public static function all(Database $db): array
    {
        $rows = $db->fetchAll(
            'SELECT c.`id`, c.`uuid`, c.`parent_id`, c.`slug`, c.`name`, c.`description`, c.`image`,
                    c.`visible`, c.`position`, c.`updated_at`,
                    (SELECT COUNT(*) FROM `' . rb2_table('recipe_categories') . '` rc WHERE rc.`category_id` = c.`id`) AS `recipes`
               FROM `' . rb2_table('categories') . '` c
              ORDER BY c.`parent_id`, c.`position`, c.`name`'
        );
        $byId = [];
        foreach ($rows as $r) {
            $r['id']        = (int) $r['id'];
            $r['parent_id'] = (int) $r['parent_id'];
            $r['visible']   = (int) $r['visible'];
            $r['position']  = (int) $r['position'];
            $r['recipes']   = (int) $r['recipes'];
            $byId[$r['id']] = $r;
        }
        return $byId;
    }

    /** parent_id → [child ids in order] */
    public static function childMap(array $byId): array
    {
        $map = [];
        foreach ($byId as $id => $r) {
            // a parent that does not exist (any more) counts as top level
            $p = isset($byId[$r['parent_id']]) ? $r['parent_id'] : 0;
            $map[$p][] = $id;
        }
        return $map;
    }

    /** Depth of a category: 1 = top level. */
    public static function depth(array $byId, int $id): int
    {
        $d = 0;
        $seen = [];
        while ($id !== 0 && isset($byId[$id]) && !isset($seen[$id])) {
            $seen[$id] = true;
            $d++;
            $id = $byId[$id]['parent_id'];
        }
        return $d;
    }

    /** Levels of the subtree below and including $id (a leaf = 1). */
    public static function height(array $map, int $id): int
    {
        $h = 0;
        foreach ($map[$id] ?? [] as $child) {
            $h = max($h, self::height($map, $child));
        }
        return $h + 1;
    }

    /** $id and all categories below it. */
    public static function subtree(array $map, int $id): array
    {
        $ids = [$id];
        foreach ($map[$id] ?? [] as $child) {
            array_push($ids, ...self::subtree($map, $child));
        }
        return $ids;
    }

    /** Ids from the top level down to $id. */
    public static function path(array $byId, int $id): array
    {
        $path = [];
        while ($id !== 0 && isset($byId[$id]) && !in_array($id, $path, true)) {
            array_unshift($path, $id);
            $id = $byId[$id]['parent_id'];
        }
        return $path;
    }

    /**
     * Flat list in tree order for the tree and the select box:
     * [ {id, name, depth, has_children, recipes, total, …}, … ]
     * total = recipes of the category and all below it (a recipe in two of
     * them counts twice; good enough for a hint in the tree).
     */
    public static function flat(array $byId): array
    {
        $map  = self::childMap($byId);
        $list = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$list, $map, $byId): int {
            $sum = 0;
            foreach ($map[$parent] ?? [] as $id) {
                $i = count($list);
                $list[] = $byId[$id] + ['depth' => $depth, 'has_children' => !empty($map[$id])];
                $total = $byId[$id]['recipes'] + $walk($id, $depth + 1);
                $list[$i]['total'] = $total;
                $sum += $total;
            }
            return $sum;
        };
        $walk(0, 1);
        return $list;
    }

    /**
     * Where a category may go: top level or a category that keeps the whole
     * subtree within the maximum depth, never itself or below itself.
     * Returns [ {id, label, depth, disabled}, … ] with id 0 = top level.
     */
    public static function parentChoices(array $byId, int $editId, int $maxDepth): array
    {
        $map     = self::childMap($byId);
        $height  = $editId && isset($byId[$editId]) ? self::height($map, $editId) : 1;
        $blocked = $editId && isset($byId[$editId]) ? array_flip(self::subtree($map, $editId)) : [];
        $choices = [['id' => 0, 'label' => '', 'depth' => 0, 'disabled' => $height > $maxDepth]];
        foreach (self::flat($byId) as $c) {
            $choices[] = [
                'id'       => $c['id'],
                'label'    => $c['name'],
                'depth'    => $c['depth'],
                'disabled' => isset($blocked[$c['id']]) || $c['depth'] + $height > $maxDepth,
            ];
        }
        return $choices;
    }

    /**
     * Checks the posted form. Returns [clean data, errors]; errors are
     * field => language key.
     */
    public static function validate(Database $db, array $byId, array $in, int $id, int $maxDepth): array
    {
        $errors = [];
        $name   = trim(preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
        if ($name === '') {
            $errors['name'] = 'ERR_NAME_REQUIRED';
        } elseif (mb_strlen($name) > self::NAME_MAX) {
            $errors['name'] = 'ERR_NAME_TOO_LONG';
        }

        $slugIn = trim((string) ($in['slug'] ?? ''));
        // a typed slug is cleaned the same way; empty = from the name
        $slug   = Rb2Slug::make($slugIn !== '' ? $slugIn : $name, 'kategorie');
        if (Rb2Slug::taken($db, 'category', $slug, $id)) {
            if ($slugIn !== '' && ($id === 0 || $slug !== ($byId[$id]['slug'] ?? ''))) {
                $errors['slug'] = 'ERR_SLUG_TAKEN';
            } else {
                $slug = Rb2Slug::unique($db, 'category', $slug, $id);
            }
        }

        $parent = (int) ($in['parent_id'] ?? 0);
        if ($parent !== 0 && !isset($byId[$parent])) {
            $errors['parent_id'] = 'ERR_PARENT_MISSING';
        } elseif ($id !== 0) {
            $map = self::childMap($byId);
            if (in_array($parent, self::subtree($map, $id), true)) {
                $errors['parent_id'] = 'ERR_PARENT_SELF';
            } elseif (self::depth($byId, $parent) + self::height($map, $id) > $maxDepth) {
                $errors['parent_id'] = 'ERR_TOO_DEEP';
            }
        } elseif (self::depth($byId, $parent) + 1 > $maxDepth) {
            $errors['parent_id'] = 'ERR_TOO_DEEP';
        }

        $desc = trim(str_replace("\r\n", "\n", (string) ($in['description'] ?? '')));
        if (mb_strlen($desc) > self::DESC_MAX) {
            $errors['description'] = 'ERR_DESC_TOO_LONG';
        }

        $data = [
            'name'        => $name,
            'slug'        => $slug,
            'parent_id'   => $parent,
            'description' => $desc,
            'visible'     => empty($in['visible']) ? 0 : 1,
        ];
        return [$data, $errors];
    }

    /** Inserts or updates; returns the id. Runs in a transaction. */
    public static function save(Database $db, array $byId, array $data, int $id, string $image): int
    {
        return $db->transaction(function (Database $db) use ($byId, $data, $id, $image): int {
            $table = rb2_table('categories');
            $row   = $data + ['image' => $image, 'updated_at' => time()];
            $old   = $id ? ($byId[$id] ?? null) : null;

            if ($old === null) {
                $row['uuid']       = rb2_uuid();
                $row['created_at'] = $row['updated_at'];
                $row['position']   = 1 + (int) $db->fetchValue(
                    "SELECT COALESCE(MAX(`position`), 0) FROM `$table` WHERE `parent_id` = ?", [$data['parent_id']]
                );
                $db->insertRow($table, $row);
                $id = (int) $db->lastInsertId();
            } else {
                if ($old['parent_id'] !== $data['parent_id']) {
                    // a new level: at its end
                    $row['position'] = 1 + (int) $db->fetchValue(
                        "SELECT COALESCE(MAX(`position`), 0) FROM `$table` WHERE `parent_id` = ?", [$data['parent_id']]
                    );
                }
                $sets = implode(', ', array_map(fn ($k) => "`$k` = ?", array_keys($row)));
                $db->query("UPDATE `$table` SET $sets WHERE `id` = ?", [...array_values($row), $id]);
                Rb2Slug::remember($db, 'category', $id, (string) $old['slug'], $data['slug']);
            }
            if ($db->hasError()) {
                throw new RuntimeException($db->getError());
            }
            return $id;
        });
    }

    /** Why a category cannot be deleted (language key and number), or null. */
    public static function deleteBlocker(array $byId, int $id): ?array
    {
        $children = count(self::childMap($byId)[$id] ?? []);
        if ($children > 0) {
            return ['HAS_CHILDREN', $children];
        }
        if (($byId[$id]['recipes'] ?? 0) > 0) {
            return ['HAS_RECIPES', $byId[$id]['recipes']];
        }
        return null;
    }

    public static function delete(Database $db, int $id): void
    {
        $db->transaction(function (Database $db) use ($id): void {
            $db->query('DELETE FROM `' . rb2_table('categories') . '` WHERE `id` = ?', [$id]);
            Rb2Slug::forget($db, 'category', $id);
        });
    }

    /**
     * New order of the children of $parent. $ids must be exactly these
     * children, else nothing is saved (somebody changed the level meanwhile).
     */
    public static function reorder(Database $db, array $byId, int $parent, array $ids): bool
    {
        $known = self::childMap($byId)[$parent] ?? [];
        $a = $known;
        $b = $ids;
        sort($a);
        sort($b);
        if (!$ids || $a !== $b) {
            return false;
        }
        $db->transaction(function (Database $db) use ($ids, $byId): void {
            foreach (array_values($ids) as $i => $id) {
                if ($byId[$id]['position'] !== $i + 1) {
                    $db->query('UPDATE `' . rb2_table('categories') . '` SET `position` = ? WHERE `id` = ?', [$i + 1, $id]);
                }
            }
        });
        return true;
    }

    /** All images of all categories, for MediaUploadArea::removeUnused(). */
    public static function imagePaths(Database $db): array
    {
        return array_values(array_filter(array_column(
            $db->fetchAll('SELECT `image` FROM `' . rb2_table('categories') . '`'), 'image'
        )));
    }

    /** Upload field of the category image; the folder belongs to this field alone. */
    public static function imageArea(): MediaUploadArea
    {
        $format = (string) rb2_setting('img_convert');
        return new MediaUploadArea([
            'module'     => RB2_DIR,
            'folder'     => RB2_DIR . '/kategorien',
            'max_files'  => 1,
            'max_width'  => (int) rb2_setting('img_max_w'),
            'max_height' => (int) rb2_setting('img_max_h'),
            'format'     => in_array($format, ['webp', 'avif', 'jpg', 'png'], true) ? $format : '',
            'quality'    => (int) rb2_setting('img_quality'),
            'preview'    => true,
        ]);
    }
}
