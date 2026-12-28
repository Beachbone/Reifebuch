<?php
/**
 * ReifeBuch 2 — short names (slugs) for addresses in the frontend
 *
 * A slug is unique per kind (recipe, category). When it changes, the old one
 * stays in mod_reifebuch2_slugs, so old addresses can be sent on to the new one.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Slug
{
    public const MAX_LENGTH = 190;

    /** table of the current slugs per kind */
    private const TABLES = [
        'recipe'   => 'recipes',
        'category' => 'categories',
        'tag'      => 'tags',
    ];

    /**
     * Text → slug: transliterated like page file names of the core (ä → ae),
     * lower case, only a–z, 0–9 and single hyphens.
     */
    public static function make(string $text, string $fallback = 'eintrag'): string
    {
        require_once WB_PATH . '/framework/functions-utf8.php';
        $s = entities_to_7bit(trim($text));
        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        $s = trim((string) $s, '-');
        if (strlen($s) > self::MAX_LENGTH) {
            $s = rtrim(substr($s, 0, self::MAX_LENGTH), '-');
        }
        return $s !== '' ? $s : $fallback;
    }

    /**
     * $slug, or $slug-2, -3 … if it is taken by another entry of this kind,
     * now or as an old slug.
     */
    public static function unique(Database $db, string $kind, string $slug, int $ownId = 0): string
    {
        $base = $slug;
        for ($n = 2; self::taken($db, $kind, $slug, $ownId); $n++) {
            $suffix = '-' . $n;
            $slug   = substr($base, 0, self::MAX_LENGTH - strlen($suffix)) . $suffix;
        }
        return $slug;
    }

    /** Is $slug used by another entry of this kind, now or before? */
    public static function taken(Database $db, string $kind, string $slug, int $ownId = 0): bool
    {
        $table = rb2_table(self::TABLES[$kind]);
        if ((int) $db->fetchValue("SELECT COUNT(*) FROM `$table` WHERE `slug` = ? AND `id` <> ?", [$slug, $ownId]) > 0) {
            return true;
        }
        return (int) $db->fetchValue(
            'SELECT COUNT(*) FROM `' . rb2_table('slugs') . '` WHERE `kind` = ? AND `slug` = ? AND `entity_id` <> ?',
            [$kind, $slug, $ownId]
        ) > 0;
    }

    /**
     * After a change from $old to $new: keep $old for the redirect, and drop
     * $new from the old ones of this entry (it is current again).
     */
    public static function remember(Database $db, string $kind, int $id, string $old, string $new): void
    {
        if ($old === '' || $old === $new) {
            return;
        }
        $slugs = rb2_table('slugs');
        $db->query("DELETE FROM `$slugs` WHERE `kind` = ? AND `entity_id` = ? AND `slug` = ?", [$kind, $id, $new]);
        $exists = (int) $db->fetchValue("SELECT COUNT(*) FROM `$slugs` WHERE `kind` = ? AND `slug` = ?", [$kind, $old]);
        if ($exists === 0) {
            $db->insertRow($slugs, ['kind' => $kind, 'entity_id' => $id, 'slug' => $old, 'created_at' => time()]);
        }
    }

    /** Removes the old slugs of a deleted entry. */
    public static function forget(Database $db, string $kind, int $id): void
    {
        $db->query('DELETE FROM `' . rb2_table('slugs') . '` WHERE `kind` = ? AND `entity_id` = ?', [$kind, $id]);
    }
}
