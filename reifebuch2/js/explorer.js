/**
 * ReifeBuch 2 — explorer of the page section (backend)
 *
 * - search in the tree: categories and recipes; matches, their parents and
 *   the content of matching categories stay visible
 * - "show recipes in the tree": recipes as leaves, remembered in the browser
 * - question before a recipe is deleted
 * - the recipe form: tabs (first one with an error opens), filter and main
 *   category in the category list, tags as chips, total time as you type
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

    // ══ recipe form ═══════════════════════════════════════════════════════
    document.querySelectorAll('[data-rb2-recipe-form]').forEach(function (form) {

        // ── tabs ─────────────────────────────────────────────────────────────
        var list = form.querySelector('[role="tablist"]');
        var tabs = list ? Array.prototype.slice.call(list.querySelectorAll('[role="tab"]')) : [];
        function openTab(name, focus) {
            tabs.forEach(function (t) {
                var on = t.getAttribute('data-tab') === name;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.tabIndex = on ? 0 : -1;
                var panel = document.getElementById(t.getAttribute('aria-controls'));
                if (panel) { panel.hidden = !on; }
                if (on && focus) { t.focus(); }
            });
        }
        if (tabs.length) {
            list.hidden = false;
            form.classList.add('rb2-tabbed');
            openTab(form.getAttribute('data-first-tab') || 'basics', false);
            list.addEventListener('click', function (ev) {
                var t = ev.target.closest('[role="tab"]');
                if (t) { openTab(t.getAttribute('data-tab'), false); }
            });
            list.addEventListener('keydown', function (ev) {
                var i = tabs.indexOf(document.activeElement);
                if (i < 0) { return; }
                var n = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[ev.key];
                if (n === undefined) { return; }
                ev.preventDefault();
                openTab(tabs[(n + tabs.length) % tabs.length].getAttribute('data-tab'), true);
            });
        }

        // the error summary: focus it, its links open the tab of the field
        var errors = form.querySelector('.rb2-errors');
        if (errors) {
            errors.addEventListener('click', function (ev) {
                var a = ev.target.closest('a[data-tab]');
                if (!a) { return; }
                ev.preventDefault();
                openTab(a.getAttribute('data-tab'), false);
                var target = document.getElementById(a.getAttribute('href').slice(1));
                if (target) { target.focus(); }
            });
            errors.focus();
        }

        // ── categories: filter, main category ───────────────────────────────
        var catSearch = form.querySelector('.rb2-cat-search');
        var cats = Array.prototype.slice.call(form.querySelectorAll('.rb2-cat-list li'));
        if (catSearch) {
            catSearch.addEventListener('input', function () {
                var q = catSearch.value.trim().toLocaleLowerCase();
                cats.forEach(function (li) {
                    li.hidden = q !== '' && li.getAttribute('data-path').indexOf(q) === -1;
                });
            });
            // Enter in the filter must not send the form
            catSearch.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter') { ev.preventDefault(); }
            });
        }
        function syncMain() {
            var checked = [], mainOn = null;
            cats.forEach(function (li) {
                var box = li.querySelector('input[type="checkbox"]');
                var radio = li.querySelector('input[type="radio"]');
                radio.disabled = !box.checked;
                if (!box.checked) { radio.checked = false; }
                if (box.checked) { checked.push(radio); }
                if (radio.checked) { mainOn = radio; }
            });
            if (!mainOn && checked.length) { checked[0].checked = true; }
        }
        form.addEventListener('change', function (ev) {
            if (ev.target.matches('.rb2-cat-list input[type="checkbox"]')) { syncMain(); }
        });

        // ── tags as chips ────────────────────────────────────────────────────
        var tagField = form.querySelector('[data-rb2-tags]');
        if (tagField) {
            var names = [];
            try { names = JSON.parse(tagField.getAttribute('data-suggest') || '[]'); } catch (e) { /* none */ }
            var removeText = form.getAttribute('data-tag-remove') || '%s';
            var box = document.createElement('div');
            box.className = 'rb2-chips';
            var chips = document.createElement('ul');
            chips.className = 'rb2-chip-list';
            var input = document.createElement('input');
            input.type = 'text';
            input.id = tagField.id;
            input.autocomplete = 'off';
            input.setAttribute('list', tagField.id + '-list');
            ['aria-describedby', 'aria-invalid'].forEach(function (a) {
                if (tagField.hasAttribute(a)) { input.setAttribute(a, tagField.getAttribute(a)); }
            });
            var dl = document.createElement('datalist');
            dl.id = tagField.id + '-list';
            names.forEach(function (n) { var o = document.createElement('option'); o.value = n; dl.appendChild(o); });
            tagField.id = '';
            tagField.type = 'hidden';
            tagField.parentNode.insertBefore(box, tagField);
            box.appendChild(chips);
            box.appendChild(input);
            box.appendChild(dl);

            var current = [];
            function sync() { tagField.value = current.join(', '); }
            function draw() {
                chips.textContent = '';
                current.forEach(function (name, i) {
                    var li = document.createElement('li');
                    li.className = 'rb2-chip';
                    var label = document.createElement('span');
                    label.textContent = name;
                    var x = document.createElement('button');
                    x.type = 'button';
                    x.className = 'rb2-chip-x';
                    x.setAttribute('aria-label', removeText.replace('%s', name));
                    x.innerHTML = '<i class="fa fa-times" aria-hidden="true"></i>';
                    x.addEventListener('click', function () {
                        current.splice(i, 1);
                        draw(); sync(); input.focus();
                    });
                    li.appendChild(label);
                    li.appendChild(x);
                    chips.appendChild(li);
                });
            }
            function add(text) {
                text.split(',').forEach(function (t) {
                    t = t.replace(/\s+/g, ' ').trim();
                    if (t === '') { return; }
                    var lc = t.toLocaleLowerCase();
                    if (current.some(function (c) { return c.toLocaleLowerCase() === lc; })) { return; }
                    // the spelling of an existing tag wins
                    var known = names.filter(function (n) { return n.toLocaleLowerCase() === lc; })[0];
                    current.push(known || t);
                });
                draw(); sync();
            }
            add(tagField.value);
            input.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter' || ev.key === ',') {
                    ev.preventDefault();
                    add(input.value);
                    input.value = '';
                } else if (ev.key === 'Backspace' && input.value === '' && current.length) {
                    current.pop();
                    draw(); sync();
                }
            });
            // picked from the suggestions, or left with text in it
            input.addEventListener('change', function () { add(input.value); input.value = ''; });
            form.addEventListener('submit', function () { add(input.value); input.value = ''; });
        }

        // ── total time ───────────────────────────────────────────────────────
        var total = form.querySelector('[data-rb2-total]');
        if (total) {
            var factor = { min: 1, h: 60, d: 1440 };
            var ripe = (parseInt(form.getAttribute('data-ripe-hours'), 10) || 0) * 60;
            var fmt = function (key, n) { return (form.getAttribute('data-dur-' + key) || '%d').replace('%d', n); };
            var minutesOf = function (t) {
                var q = form.querySelector('[data-rb2-time="' + t + '"]');
                var u = form.querySelector('[data-rb2-time-unit="' + t + '"]');
                var n = parseFloat((q.value || '').replace(',', '.'));
                return isNaN(n) || n < 0 ? 0 : Math.round(n * (factor[u.value] || 1));
            };
            var update = function () {
                var m = minutesOf('work') + minutesOf('wait') + ripe;
                if (m <= 0) { total.textContent = '–'; return; }
                var parts = [];
                [['d', 1440], ['h', 60], ['m', 1]].forEach(function (p) {
                    var n = Math.floor(m / p[1]);
                    m = m % p[1];
                    if (n > 0) { parts.push(fmt(p[0], n)); }
                });
                total.textContent = parts.join(' ');
            };
            form.addEventListener('input', function (ev) { if (ev.target.matches('[data-rb2-time]')) { update(); } });
            form.addEventListener('change', function (ev) { if (ev.target.matches('[data-rb2-time-unit]')) { update(); } });
        }
    });
}());
