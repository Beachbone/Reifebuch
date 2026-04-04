<?php
/**
 * ReifeBuch WBCE Module - Database Cleanup
 *
 * Repairs and reorganizes category sort orders to ensure consecutive numbering
 * within each parent group. Uses POST + FTAN for the confirmation step.
 *
 * @package    ReifeBuch
 * @author     Jürgen Auerbach <J.Auerbach@b50.de>
 * @version    1.0.3
 * @license    GPL-2.0-or-later
 */
defined('WB_PATH') or die(header('Location: ../../../../index.php'));

$list_url = ADMIN_URL . '/admintools/tool.php?tool=mod_reifebuch&action=categories_list';

// Process cleanup when form was confirmed (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb_cleanup_confirm'])) {
    if (!$admin->checkFTAN()) {
        $admin->print_error('Ungültiges Sicherheitstoken!', $list_url, false);
        return;
    }

    // Get all unique parent IDs
    $parent_ids_query = $database->query(
        "SELECT DISTINCT parent_id FROM `" . TABLE_PREFIX . "mod_reifebuch_categories` ORDER BY parent_id ASC"
    );
    $parent_ids = [];
    while ($row = $parent_ids_query->fetchRow()) {
        $parent_ids[] = $row['parent_id'];
    }

    $total_updated = 0;

    foreach ($parent_ids as $current_parent_id) {
        $where_clause = ($current_parent_id === NULL)
            ? "parent_id IS NULL"
            : "parent_id = " . intval($current_parent_id);

        $q = $database->query(
            "SELECT id, sort_order FROM `" . TABLE_PREFIX . "mod_reifebuch_categories`
             WHERE $where_clause ORDER BY sort_order ASC, id ASC"
        );

        $new_order = 0;
        $updates   = [];

        while ($category = $q->fetchRow()) {
            if ($category['sort_order'] != $new_order) {
                $updates[] = "WHEN " . $category['id'] . " THEN " . $new_order;
                $total_updated++;
            }
            $new_order++;
        }

        if (!empty($updates)) {
            $id_list = implode(',', array_map(function ($val) {
                preg_match('/WHEN (\d+) THEN \d+/', $val, $m);
                return $m[1];
            }, $updates));

            $database->query(
                "UPDATE `" . TABLE_PREFIX . "mod_reifebuch_categories`
                 SET sort_order = CASE id " . implode(' ', $updates) . " END
                 WHERE id IN (" . $id_list . ")"
            );
        }
    }

    $admin->print_success(
        "Datenbank erfolgreich aufgeräumt. $total_updated Kategorien neu sortiert.",
        $list_url
    );
    return;
}

// Show confirmation form (GET)
?>
<link rel="stylesheet" href="<?= WB_URL ?>/modules/mod_reifebuch/admin/css/admin_page_styles.css">

<div class="sz-wrap">
    <div class="sz-stack">

        <div class="sz-status is-warn">
            <div class="sz-status-icon"><i class="fa fa-exclamation-triangle"></i></div>
            <div>
                <div class="sz-status-title">Sortierreihenfolge neu nummerieren</div>
                <div class="sz-status-sub">
                    Die <code>sort_order</code> aller Kategorien wird innerhalb jeder übergeordneten Gruppe
                    neu nummeriert (fortlaufend ab 0). Eine manuelle Sortierung mit Lücken wird dabei zurückgesetzt.
                </div>
            </div>
        </div>

        <div class="sz-card-inner">
            <form method="post" action="<?= ADMIN_URL ?>/admintools/tool.php?tool=mod_reifebuch&action=cleanup_database">
                <?php echo $admin->getFTAN(); ?>
                <input type="hidden" name="rb_cleanup_confirm" value="1">
                <button type="submit" class="sz-save-btn">
                    <i class="fa fa-check"></i> Ja, aufräumen
                </button>
            </form>
            <a href="<?= $list_url ?>" class="sz-back-link">
                <i class="fa fa-arrow-left"></i> Abbrechen
            </a>
        </div>

    </div>
</div>
