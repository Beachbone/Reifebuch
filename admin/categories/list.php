<?php
/**
 * ReifeBuch WBCE Module - Category List
 *
 * Displays all categories as a table in Sesterze admin style.
 * Handles category deletion via POST with FTAN (CSRF protection).
 *
 * @package    ReifeBuch
 * @author     Jürgen Auerbach <J.Auerbach@b50.de>
 * @version    1.0.4
 * @license    GPL-2.0-or-later
 */
defined('WB_PATH') or die(header('Location: ../../../../index.php'));

$base_url = ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=';

// ── Handle category delete (POST) ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb_delete_id'])) {
    if (!$admin->checkFTAN()) {
        $admin->print_error('Ungültiges Sicherheitstoken!', $base_url . 'categories_list', false);
        return;
    }
    $del_id = intval($_POST['rb_delete_id']);
    if ($del_id < 1) {
        $admin->print_error('Ungültige Kategorie-ID.', $base_url . 'categories_list', false);
        return;
    }
    $sub_row = $database->query(
        "SELECT COUNT(*) AS cnt FROM `" . TABLE_PREFIX . "mod_reifebuch_categories` WHERE parent_id = $del_id"
    )->fetchRow();
    if ((int)$sub_row['cnt'] > 0) {
        $admin->print_error('Die Kategorie enthält noch Unterkategorien und kann nicht gelöscht werden.', $base_url . 'categories_list', false);
        return;
    }
    $rec_row = $database->query(
        "SELECT COUNT(*) AS cnt FROM `" . TABLE_PREFIX . "mod_reifebuch_recipe_categories` WHERE category_id = $del_id"
    )->fetchRow();
    if ((int)$rec_row['cnt'] > 0) {
        $admin->print_error('Die Kategorie enthält noch Rezepte und kann nicht gelöscht werden.', $base_url . 'categories_list', false);
        return;
    }
    $database->query("DELETE FROM `" . TABLE_PREFIX . "mod_reifebuch_categories` WHERE id = $del_id");
    $admin->print_success('Kategorie gelöscht.', $base_url . 'categories_list');
    return;
}

// ── Load categories as flat list (ordered by tree) ───────────────────────────
function rb_list_flat($database, $parent_id = null, $level = 0) {
    $rows  = [];
    $where = ($parent_id === null) ? "parent_id IS NULL" : "parent_id = " . intval($parent_id);
    $q     = $database->query(
        "SELECT id, name FROM `" . TABLE_PREFIX . "mod_reifebuch_categories`
         WHERE $where ORDER BY sort_order ASC, name ASC"
    );
    while ($row = $q->fetchRow()) {
        $rec = $database->query(
            "SELECT COUNT(*) AS cnt FROM `" . TABLE_PREFIX . "mod_reifebuch_recipe_categories`
             WHERE category_id = " . $row['id']
        )->fetchRow();
        $row['level']     = $level;
        $row['rec_count'] = (int)$rec['cnt'];
        $rows[]           = $row;
        foreach (rb_list_flat($database, $row['id'], $level + 1) as $child) {
            $rows[] = $child;
        }
    }
    return $rows;
}

$categories = rb_list_flat($database);
?>

<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">

<div class="sz-wrap">
    <div class="sz-stack">
        <div class="sz-card-inner">

            <div class="sz-list-topbar">
                <div class="sz-section-title" style="margin-bottom:0">
                    <i class="fa fa-tags"></i> Kategorien
                </div>
                <a href="<?= $base_url ?>categories_add" class="sz-btn-primary">
                    <i class="fa fa-plus"></i> Neue Kategorie
                </a>
            </div>

            <?php if (empty($categories)): ?>

                <div class="sz-empty">
                    <div class="sz-empty-icon"><i class="fa fa-tags"></i></div>
                    <p class="sz-empty-title">Noch keine Kategorien</p>
                    <p class="sz-empty-sub">Lege die erste Kategorie an, um Rezepte zu strukturieren.</p>
                    <a href="<?= $base_url ?>categories_add" class="sz-btn-primary">
                        <i class="fa fa-plus"></i> Erste Kategorie anlegen
                    </a>
                </div>

            <?php else: ?>

                <table class="sz-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th class="sz-col-level">Ebene</th>
                            <th class="sz-col-count">Rezepte</th>
                            <th class="sz-col-actions">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td class="sz-cat-name-cell">
                                    <?php for ($i = 0; $i < $cat['level']; $i++): ?>
                                        <span class="sz-indent"></span>
                                    <?php endfor; ?>
                                    <?php if ($cat['level'] > 0): ?>
                                        <i class="fa fa-level-down sz-sub-icon"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </td>
                                <td class="sz-col-level">
                                    <?php if ($cat['level'] === 0): ?>
                                        <span class="sz-badge sz-badge-main">Hauptkat.</span>
                                    <?php else: ?>
                                        <span class="sz-badge sz-badge-sub">Unterkat.</span>
                                    <?php endif; ?>
                                </td>
                                <td class="sz-col-count">
                                    <?php if ($cat['rec_count'] > 0): ?>
                                        <span class="sz-count"><?= $cat['rec_count'] ?></span>
                                    <?php else: ?>
                                        <span class="sz-count-zero">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="sz-col-actions">
                                    <a href="<?= $base_url ?>categories_edit&id=<?= $cat['id'] ?>"
                                       class="sz-action-btn sz-action-edit">
                                        <i class="fa fa-pencil"></i> Bearbeiten
                                    </a>
                                    <button type="button" class="sz-action-btn sz-action-delete rb-delete-btn"
                                            data-id="<?= $cat['id'] ?>"
                                            data-name="<?= htmlspecialchars($cat['name'], ENT_QUOTES) ?>">
                                        <i class="fa fa-trash"></i> Löschen
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Shared delete form (submitted via JS) -->
<form id="rb_delete_form" method="post" action="<?= $base_url ?>categories_list">
    <?php echo $admin->getFTAN(); ?>
    <input type="hidden" name="rb_delete_id" id="rb_delete_id" value="">
</form>

<script>
document.querySelectorAll('.rb-delete-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (confirm('Kategorie "' + this.getAttribute('data-name') + '" wirklich löschen?')) {
            document.getElementById('rb_delete_id').value = this.getAttribute('data-id');
            document.getElementById('rb_delete_form').submit();
        }
    });
});
</script>
