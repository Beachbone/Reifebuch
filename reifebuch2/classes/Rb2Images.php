<?php
/**
 * ReifeBuch 2 — images of a recipe: main image, gallery, one image per step
 *
 * Each recipe has its own folder media/reifebuch2/rezepte/<id>. The upload
 * fields are the core's MediaUploadArea; one text per image is required and
 * used as the alternative text.
 *
 * Form fields (plain names, the core wants them so with captions):
 *   img_main, img_main_text            main image (one)
 *   img_gallery[], img_gallery_text[]  gallery
 *   stepimg_<n>, stepimg_<n>_text      image of the step step[<n>]
 *   img_present                        the form had the images
 *
 * A new recipe gets images after it was saved once: the folder needs the id.
 *
 * @package   reifebuch2
 * @copyright 2026 Jürgen Auerbach
 * @license   GNU GPL v2 https://www.gnu.org/licenses/gpl-2.0.html
 */

defined('WB_PATH') or exit('Cannot access this file directly');

final class Rb2Images
{
    public const GALLERY_MAX = 30;
    public const ROLES       = ['main', 'gallery', 'step'];

    /** Folder of a recipe, below the media directory. */
    public static function folder(int $recipeId): string
    {
        return RB2_DIR . '/rezepte/' . $recipeId;
    }

    /** Upload field for a recipe; $max = 1 for main and step images. */
    public static function area(int $recipeId, int $sectionId, int $max): MediaUploadArea
    {
        $format = (string) rb2_setting('img_convert');
        return new MediaUploadArea([
            'module'     => RB2_DIR,
            'section_id' => $sectionId,
            'folder'     => self::folder($recipeId),
            'max_files'  => $max,
            'max_width'  => (int) rb2_setting('img_max_w'),
            'max_height' => (int) rb2_setting('img_max_h'),
            'format'     => in_array($format, ['webp', 'avif', 'jpg', 'png'], true) ? $format : '',
            'quality'    => (int) rb2_setting('img_quality'),
            'captions'   => true,
            'preview'    => true,
        ]);
    }

    /**
     * Saved images: ['main' => [item], 'gallery' => [items], 'step' => [step id => [item]]],
     * item = ['path' => …, 'text' => …] as MediaUploadArea::render() takes it.
     */
    public static function load(Database $db, int $recipeId): array
    {
        $out = ['main' => [], 'gallery' => [], 'step' => []];
        foreach ($db->fetchAll(
            'SELECT `role`, `step_id`, `path`, `alt` FROM `' . rb2_table('images') . '` WHERE `recipe_id` = ? ORDER BY `position`, `id`',
            [$recipeId]
        ) as $r) {
            $item = ['path' => (string) $r['path'], 'text' => (string) $r['alt']];
            if ($r['role'] === 'main' && $out['main'] === []) {
                $out['main'][] = $item;
            } elseif ($r['role'] === 'step' && (int) $r['step_id'] > 0 && !isset($out['step'][(int) $r['step_id']])) {
                $out['step'][(int) $r['step_id']] = [$item];
            } else {
                $out['gallery'][] = $item;
            }
        }
        return $out;
    }

    /**
     * Puts the posted images into a read form (Rb2RecipeForm::read()): only
     * images that are in the folder of this recipe are taken.
     */
    public static function read(array $form, array $post, int $sectionId): array
    {
        $id = (int) $form['id'];
        if ($id <= 0 || empty($form['img_present'])) {
            return $form;
        }
        $one = self::area($id, $sectionId, 1);
        $form['img_main']    = $one->items($post, 'img_main');
        $form['img_gallery'] = self::area($id, $sectionId, self::GALLERY_MAX)->items($post, 'img_gallery');
        foreach ($form['step'] as &$g) {
            foreach ($g['rows'] as &$r) {
                $r['img'] = isset($r['pk']) ? $one->items($post, 'stepimg_' . $r['pk']) : [];
            }
            unset($r);
        }
        unset($g);
        return $form;
    }

    /**
     * Every image needs its text.
     *
     * @return array errors "img.main", "img.gallery.<i>", "stepimg.<n>" => [key, file name]
     */
    public static function validate(array $form): array
    {
        $e = [];
        $check = function (array $items, string $field) use (&$e): void {
            foreach ($items as $i => $item) {
                if (trim((string) $item['text']) === '') {
                    $e[$field . ($field === 'img.gallery' ? '.' . $i : '')] = ['ERR_IMG_TEXT_REQUIRED', basename((string) $item['path'])];
                }
            }
        };
        $check($form['img_main'] ?? [], 'img.main');
        $check($form['img_gallery'] ?? [], 'img.gallery');
        foreach ($form['step'] ?? [] as $g) {
            foreach ($g['rows'] as $r) {
                $check($r['img'] ?? [], 'stepimg.' . $r['n']);
            }
        }
        return $e;
    }

    /**
     * Writes the image rows of a recipe (inside the transaction of the form).
     *
     * @param array $steps [step n => step id] of the saved steps
     */
    public static function save(Database $db, int $recipeId, array $form, array $steps): void
    {
        $table = rb2_table('images');
        $db->query("DELETE FROM `$table` WHERE `recipe_id` = ?", [$recipeId]);
        $pos  = 0;
        $rows = [];
        foreach ($form['img_main'] ?? [] as $item) {
            $rows[] = ['role' => 'main', 'step_id' => null] + $item;
        }
        foreach ($form['img_gallery'] ?? [] as $item) {
            $rows[] = ['role' => 'gallery', 'step_id' => null] + $item;
        }
        foreach ($form['step'] ?? [] as $g) {
            foreach ($g['rows'] as $r) {
                foreach ($r['img'] ?? [] as $item) {
                    if (isset($steps[$r['n']])) {
                        $rows[] = ['role' => 'step', 'step_id' => $steps[$r['n']]] + $item;
                    }
                }
            }
        }
        $seen = [];
        foreach ($rows as $row) {
            if (isset($seen[$row['path']])) {
                continue;                        // one image, one place
            }
            $seen[$row['path']] = true;
            self::insert($db, [
                'recipe_id' => $recipeId, 'role' => $row['role'], 'step_id' => $row['step_id'],
                'path' => $row['path'], 'alt' => mb_substr(trim((string) $row['text']), 0, 255),
                'position' => ++$pos, 'hash' => self::hash($row['path']),
            ]);
        }
    }

    /** Deletes files of the recipe folder that no row uses (older than a day). */
    public static function tidy(Database $db, int $recipeId, int $sectionId): void
    {
        $paths = array_column($db->fetchAll('SELECT `path` FROM `' . rb2_table('images') . '` WHERE `recipe_id` = ?', [$recipeId]), 'path');
        self::area($recipeId, $sectionId, self::GALLERY_MAX)->removeUnused($paths);
    }

    /**
     * Copies the images of a recipe into the folder of its copy, with their
     * originals (inside the transaction of Rb2Recipes::duplicate()).
     *
     * @param array $steps [old step id => new step id]
     */
    public static function copy(Database $db, int $from, int $to, array $steps): void
    {
        $rows = $db->fetchAll('SELECT * FROM `' . rb2_table('images') . '` WHERE `recipe_id` = ? ORDER BY `id`', [$from]);
        if ($rows === []) {
            return;
        }
        $library = self::library();
        $target  = self::folder($to);
        if ($library === null || MediaLibrary::moduleFolder($target, RB2_DIR) === null) {
            throw new RuntimeException('media folder ' . $target);
        }
        foreach ($rows as $row) {
            $path = (string) $row['path'];
            if ($library->file($path) === null) {
                continue;                        // file gone: the copy goes without it
            }
            $new = $library->copy($path, $target);
            $original = MediaLibrary::originalPath($path);
            if ($library->file($original) !== null) {
                $library->copy($original, $target);
            }
            unset($row['id']);
            $row['recipe_id'] = $to;
            $row['path']      = $new;
            $row['step_id']   = $row['step_id'] === null ? null : ($steps[(int) $row['step_id']] ?? null);
            if ($row['role'] === 'step' && $row['step_id'] === null) {
                $row['role'] = 'gallery';
            }
            self::insert($db, $row);
        }
    }

    /**
     * Removes the folder of a deleted recipe: into the trash of the media
     * library when it is switched on, else for good.
     */
    public static function removeFolder(int $recipeId): void
    {
        $library = self::library();
        $folder  = self::folder($recipeId);
        if ($library === null || $library->folder($folder) === null) {
            return;
        }
        if (MediaTrash::enabled()) {
            (new MediaTrash($library))->put($folder);
        } else {
            $library->delete($folder);
        }
    }

    /** Address of an image for <img src>. */
    public static function url(string $path): string
    {
        return MediaLibrary::url($path) . MediaUploadArea::version($path);
    }

    /** The module's part of the media library: media/reifebuch2/rezepte. */
    private static function library(): ?MediaLibrary
    {
        return MediaLibrary::forModule(RB2_DIR . '/rezepte', RB2_DIR);
    }

    private static function hash(string $path): string
    {
        $file = WB_PATH . MEDIA_DIRECTORY . '/' . $path;
        return is_file($file) ? (string) hash_file('sha256', $file) : '';
    }

    private static function insert(Database $db, array $row): void
    {
        $done = $db->insertRow(rb2_table('images'), $row);
        if ($done !== true) {
            throw new RuntimeException(is_string($done) ? $done : 'insert into images failed');
        }
    }
}
