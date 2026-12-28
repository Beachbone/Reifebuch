/**
 * ReifeBuch 2 — explorer of the page section (backend)
 *
 * - search in the tree: categories and recipes; matches, their parents and
 *   the content of matching categories stay visible
 * - "show recipes in the tree": recipes as leaves, remembered in the browser
 * - question before a recipe is deleted
 *
 * Everything works without this file too, then without the question.
 *
 * @package   reifebuch2
 * @license   GNU GPL v2
 */
(function () {
    'use strict';

    var KEY = 'rb2.explorer.leaves';

    document.querySelectorAll('[data-rb2-explorer]').forEach(function (box) {
        var tree = box.querySelector('.rb2-tree');
        var live = box.querySelector('.rb2-live');
        var toggle = box.querySelector('[data-rb2-leaves]');
        var search = box.querySelector('.rb2-tree-search');
        var none = box.querySelector('.rb2-tree-empty');

        // ── recipes as leaves ────────────────────────────────────────────────
        var stored = null;
        try { stored = window.localStorage.getItem(KEY); } catch (e) { /* private mode */ }
        // an open recipe is shown in the tree, whatever was stored
        var open = tree.querySelector('.rb2-leaf .is-current') !== null;
        function setLeaves(on) {
            tree.classList.toggle('rb2-show-leaves', on);
            if (toggle) { toggle.checked = on; }
        }
        setLeaves(open || stored === '1');
        if (toggle) {
            toggle.addEventListener('change', function () {
                setLeaves(toggle.checked);
                try { window.localStorage.setItem(KEY, toggle.checked ? '1' : '0'); } catch (e) { /* ignore */ }
            });
        }

        // ── search ───────────────────────────────────────────────────────────
        if (search) {
            search.addEventListener('input', function () {
                var q = search.value.trim().toLocaleLowerCase();
                var items = tree.querySelectorAll('.rb2-tree-list li');
                tree.classList.toggle('rb2-searching', q !== '');
                items.forEach(function (li) { li.hidden = q !== ''; });
                if (q === '') {
                    if (none) { none.hidden = true; }
                    return;
                }
                var hits = 0;
                items.forEach(function (li) {
                    var name = li.querySelector(':scope > .rb2-node .rb2-name');
                    if (!name || name.textContent.toLocaleLowerCase().indexOf(q) === -1) {
                        return;
                    }
                    hits++;
                    for (var p = li; p && p !== tree; p = p.parentElement) {
                        if (p.tagName === 'LI') { p.hidden = false; }
                    }
                    // a matching category shows what is in it
                    if (!li.hasAttribute('data-leaf')) {
                        li.querySelectorAll('li').forEach(function (c) { c.hidden = false; });
                    }
                });
                if (none) { none.hidden = hits > 0; }
                if (live) {
                    live.textContent = hits > 0 ? '' : (none ? none.textContent : '');
                }
            });
        }

        // ── question before deleting ─────────────────────────────────────────
        box.addEventListener('click', function (ev) {
            var btn = ev.target.closest('button[data-confirm]');
            if (btn && !window.confirm(btn.getAttribute('data-confirm'))) {
                ev.preventDefault();
            }
        });
    });
}());
