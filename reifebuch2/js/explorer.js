/**
 * ReifeBuch 2 — explorer of the page section (backend)
 *
 * - search in the tree: categories and recipes; matches, their parents and
 *   the content of matching categories stay visible
 * - "show recipes in the tree": recipes as leaves, remembered in the browser
 * - question before a recipe is deleted
 * - the recipe form: tabs (first one with an error opens), filter and main
 *   category in the category list, tags as chips, total time as you type
 * - ingredients and steps: add/remove rows and groups, order by grip (drag
 *   or arrow keys, also into the next group), preview of "paste a list";
 *   steps are numbered across all groups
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
            // the ripening program tells its length (see the program block below)
            var ripeOut = form.querySelector('[data-rb2-ripe]');
            form.rb2SetRipe = function (hours, text) {
                ripe = (hours || 0) * 60;
                if (ripeOut) { ripeOut.textContent = ripe ? text : ripeOut.getAttribute('data-none'); }
                update();
            };
            form.rb2Duration = function (minutes) {
                if (minutes <= 0) { return '–'; }
                var parts = [];
                [['d', 1440], ['h', 60], ['m', 1]].forEach(function (p) {
                    var n = Math.floor(minutes / p[1]);
                    minutes = minutes % p[1];
                    if (n > 0) { parts.push(fmt(p[0], n)); }
                });
                return parts.join(' ');
            };
        }
    });

    // ══ ingredients and steps: lists of rows in groups ════════════════════
    document.querySelectorAll('[data-rb2-recipe-form] [data-rb2-list]').forEach(function (box) {
        var form = box.closest('form');
        var panel = box.closest('[data-panel]');
        var fields = (box.getAttribute('data-fields') || '').split(',');
        var numbered = box.hasAttribute('data-numbered');
        var live = form.closest('.rb2-content') ? form.closest('.rb2-content').querySelector('.rb2-live') : null;
        var next = parseInt(box.getAttribute('data-next'), 10) || 1000;
        var newKey = 0;
        var tplRow = panel.querySelector('template[data-tpl-row]');
        var tplGroup = panel.querySelector('template[data-tpl-group]');

        function say(text) {
            if (!live) { return; }
            live.textContent = '';
            window.setTimeout(function () { live.textContent = text; }, 50);
        }
        function msg(name) { return box.getAttribute('data-' + name) || ''; }
        function groups() { return Array.prototype.slice.call(box.querySelectorAll('.rb2-ing-group')); }
        function rowsOf(tbody) { return Array.prototype.filter.call(tbody.children, function (tr) { return tr.hasAttribute('data-n'); }); }
        function isEmpty(tr) {
            return Array.prototype.every.call(tr.querySelectorAll('input[type="text"], textarea'), function (i) { return i.value.trim() === ''; })
                && !Array.prototype.some.call(tr.querySelectorAll('.wmu-list input[type="hidden"]'), function (i) { return i.value !== ''; });
        }
        // steps: numbers across all groups, also in the names for screen readers
        function renumber() {
            if (!numbered) { return; }
            var tpl = box.getAttribute('data-step-label') || '%d';
            box.querySelectorAll('tr[data-n]').forEach(function (tr, i) {
                var num = tr.querySelector('[data-step-num]');
                if (num) { num.textContent = String(i + 1); }
                var t = tr.querySelector('[data-step-text]');
                if (t) { t.setAttribute('aria-label', tpl.replace('%d', i + 1)); }
            });
        }
        function show(root) {
            root.querySelectorAll('[data-js]').forEach(function (el) { el.hidden = false; });
        }
        // the error line of a row travels with it
        function errOf(tr) {
            var e = tr.nextElementSibling;
            return e && e.getAttribute('data-err-of') === tr.getAttribute('data-n') ? e : null;
        }
        function place(tr, tbody, before) {
            var e = errOf(tr);
            tbody.insertBefore(tr, before || null);
            if (e) { tbody.insertBefore(e, tr.nextSibling); }
            tr.querySelector('[data-group-of]').value = tbody.closest('.rb2-ing-group').getAttribute('data-key');
        }
        function labelGroups() {
            renumber();
            groups().forEach(function (g, i) {
                var lg = g.querySelector('legend');
                if (lg) { lg.textContent = msg('group-label').replace('%d', i + 1); }
            });
        }

        show(panel);
        form.querySelectorAll('.rb2-nojs').forEach(function (el) { el.hidden = true; });
        // with script one empty row at the end is enough
        var lastBody = groups().length ? groups()[groups().length - 1].querySelector('[data-rows]') : null;
        if (lastBody) {
            var rows = rowsOf(lastBody);
            for (var i = rows.length - 1; i > 0 && isEmpty(rows[i]) && isEmpty(rows[i - 1]); i--) {
                rows[i].remove();
            }
        }
        labelGroups();

        function newRow(tbody, values) {
            var html = tplRow.innerHTML.replace(/__N__/g, String(next++)).replace(/__KEY__/g, tbody.closest('.rb2-ing-group').getAttribute('data-key'));
            var holder = document.createElement('tbody');
            holder.innerHTML = html.trim();
            var tr = holder.querySelector('tr');
            show(tr);
            if (values) {
                fields.forEach(function (k) {
                    var el = tr.querySelector('[name$="[' + k + ']"]');
                    if (el) { el.value = values[k] || ''; }
                });
            }
            tbody.appendChild(tr);
            // the image field of a new step (core's upload field)
            if (window.WbceMediaUploader) { window.WbceMediaUploader.scan(tr); }
            renumber();
            return tr;
        }
        // for other blocks (ripening program): add a row with values, empty the list
        box.rb2NewRow = function (values) { return newRow(groups()[0].querySelector('[data-rows]'), values); };
        box.rb2Clear = function () {
            box.querySelectorAll('tr[data-n], tr[data-err-of]').forEach(function (tr) { tr.remove(); });
        };
        function newGroup(title) {
            var key = 'new' + Date.now().toString(36) + (newKey++);
            var holder = document.createElement('div');
            holder.innerHTML = tplGroup.innerHTML.replace(/__KEY__/g, key).trim();
            var g = holder.querySelector('.rb2-ing-group');
            show(g);
            g.querySelector('input[name$="[title]"]').value = title || '';
            box.appendChild(g);
            labelGroups();
            return g;
        }

        // ── buttons ──────────────────────────────────────────────────────────
        panel.addEventListener('click', function (ev) {
            var btn = ev.target.closest('button');
            if (!btn) { return; }
            if (btn.hasAttribute('data-add-row')) {
                newRow(btn.closest('.rb2-ing-group').querySelector('[data-rows]')).querySelector('input[type="text"], textarea').focus();
            } else if (btn.hasAttribute('data-remove-row')) {
                var tr = btn.closest('tr');
                var focus = tr.nextElementSibling || tr.previousElementSibling;
                var e = errOf(tr);
                if (e) { e.remove(); }
                var group = tr.closest('.rb2-ing-group');
                tr.remove();
                renumber();
                say(msg('msg-row-removed'));
                var target = focus && focus.hasAttribute('data-n') ? focus.querySelector('input[type="text"], textarea') : group.querySelector('[data-add-row]');
                (target || panel.querySelector('[data-add-group]')).focus();
            } else if (btn.hasAttribute('data-remove-group')) {
                var g = btn.closest('.rb2-ing-group');
                var filled = rowsOf(g.querySelector('[data-rows]')).some(function (r) { return !isEmpty(r); });
                if (filled && !window.confirm(msg('confirm-group'))) { return; }
                g.remove();
                if (!groups().length) { newRow(newGroup('').querySelector('[data-rows]')); }
                labelGroups();
                panel.querySelector('[data-add-group]').focus();
            } else if (btn.hasAttribute('data-add-group')) {
                var ng = newGroup('');
                newRow(ng.querySelector('[data-rows]'));
                ng.querySelector('input[name$="[title]"]').focus();
            } else if (btn.hasAttribute('data-paste-preview')) {
                preview();
            } else if (btn.hasAttribute('data-paste-take')) {
                take();
            }
        });

        // ── order by keyboard: grip + arrow up/down ─────────────────────────
        panel.addEventListener('keydown', function (ev) {
            var grip = ev.target.closest('.rb2-grip');
            if (!grip || (ev.key !== 'ArrowUp' && ev.key !== 'ArrowDown')) { return; }
            ev.preventDefault();
            var up = ev.key === 'ArrowUp';
            if (grip.hasAttribute('data-group-grip')) {
                var g = grip.closest('.rb2-ing-group');
                var all = groups();
                var i = all.indexOf(g);
                var j = up ? i - 1 : i + 1;
                if (j < 0 || j >= all.length) { return; }
                box.insertBefore(g, up ? all[j] : all[j].nextSibling);
                labelGroups();
                grip.focus();
                say(msg('msg-group-moved').replace('%d', j + 1));
                return;
            }
            var tr = grip.closest('tr');
            var tbody = tr.parentNode;
            var rows = rowsOf(tbody);
            var k = rows.indexOf(tr);
            if (up && k > 0) {
                place(tr, tbody, rows[k - 1]);
            } else if (!up && k < rows.length - 1) {
                var after = errOf(rows[k + 1]) || rows[k + 1];
                place(tr, tbody, after.nextSibling);
            } else {
                // at the edge: into the group before / after
                var all2 = groups();
                var gi = all2.indexOf(tbody.closest('.rb2-ing-group')) + (up ? -1 : 1);
                if (gi < 0 || gi >= all2.length) { return; }
                var other = all2[gi].querySelector('[data-rows]');
                place(tr, other, up ? null : other.firstChild);
            }
            grip.focus();
            renumber();
            var b = tr.parentNode;
            var pos = numbered
                ? Array.prototype.indexOf.call(box.querySelectorAll('tr[data-n]'), tr) + 1
                : rowsOf(b).indexOf(tr) + 1;
            var gnum = groups().indexOf(b.closest('.rb2-ing-group')) + 1;
            say(msg('msg-row-moved').replace('%d', pos).replace('%d', gnum));
        });

        // ── drag: rows (also into another group) and groups ─────────────────
        var dragged = null;
        panel.addEventListener('dragstart', function (ev) {
            var grip = ev.target.closest && ev.target.closest('.rb2-grip');
            if (!grip) { return; }
            dragged = grip.hasAttribute('data-group-grip') ? grip.closest('.rb2-ing-group') : grip.closest('tr');
            dragged.classList.add('is-dragging');
            ev.dataTransfer.effectAllowed = 'move';
            try { ev.dataTransfer.setData('text/plain', ''); } catch (e) { /* old browsers */ }
        });
        panel.addEventListener('dragover', function (ev) {
            if (!dragged) { return; }
            if (dragged.tagName === 'TR') {
                var tr = ev.target.closest('tr[data-n]');
                var tbody = ev.target.closest('[data-rows]');
                if (!tbody) { return; }
                ev.preventDefault();
                if (tr && tr !== dragged) {
                    var r = tr.getBoundingClientRect();
                    var below = ev.clientY > r.top + r.height / 2;
                    place(dragged, tbody, below ? (errOf(tr) || tr).nextSibling : tr);
                } else if (!tr && !rowsOf(tbody).length) {
                    place(dragged, tbody, null);
                }
            } else {
                var g = ev.target.closest('.rb2-ing-group');
                if (!g || g === dragged) { return; }
                ev.preventDefault();
                var rg = g.getBoundingClientRect();
                box.insertBefore(dragged, ev.clientY > rg.top + rg.height / 2 ? g.nextSibling : g);
            }
        });
        panel.addEventListener('dragend', function () {
            if (dragged) { dragged.classList.remove('is-dragging'); }
            dragged = null;
            labelGroups();
        });

        // ── paste a list: preview from the server, then take it ─────────────
        var pasteField = panel.querySelector('textarea[data-paste-field]');
        var out = panel.querySelector('[data-paste-out]');
        var items = [];
        function preview() {
            var body = new FormData();
            ['formtoken', 'page_id', 'section_id'].forEach(function (n) {
                var el = form.querySelector('input[name="' + n + '"]');
                if (el) { body.append(n, el.value); }
            });
            body.append('parse', box.getAttribute('data-parse') || '1');
            body.append(pasteField.name, pasteField.value);
            out.textContent = '';
            fetch(form.getAttribute('action'), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
                .then(function (res) { return res.ok ? res.json() : Promise.reject(res.status); })
                .then(function (data) {
                    items = (data && data.items) || [];
                    if (!items.length) { out.textContent = form.getAttribute('data-paste-none'); return; }
                    var table = document.createElement('table');
                    table.className = 'rb2-ing-table rb2-preview';
                    var head = table.createTHead().insertRow();
                    fields.forEach(function (k) {
                        var th = document.createElement('th');
                        th.textContent = form.getAttribute('data-label-' + k);
                        head.appendChild(th);
                    });
                    var tb = table.createTBody();
                    items.forEach(function (it) {
                        var row = tb.insertRow();
                        if (it.group !== undefined) {
                            var c = row.insertCell();
                            c.colSpan = fields.length;
                            c.className = 'rb2-preview-group';
                            c.textContent = form.getAttribute('data-paste-group') + ': ' + it.group;
                            return;
                        }
                        fields.forEach(function (k) { row.insertCell().textContent = it[k]; });
                    });
                    var takeBtn = document.createElement('button');
                    takeBtn.type = 'button';
                    takeBtn.className = 'button rb2-btn';
                    takeBtn.setAttribute('data-paste-take', '');
                    takeBtn.textContent = form.getAttribute('data-paste-take');
                    out.appendChild(table);
                    out.appendChild(takeBtn);
                })
                .catch(function () { out.textContent = form.getAttribute('data-paste-fail'); });
        }
        function take() {
            var all = groups();
            var tbody = all[all.length - 1].querySelector('[data-rows]');
            // an empty row at the end goes, the list takes its place
            rowsOf(tbody).filter(isEmpty).forEach(function (tr) { tr.remove(); });
            items.forEach(function (it) {
                if (it.group !== undefined) {
                    tbody = newGroup(it.group).querySelector('[data-rows]');
                    return;
                }
                newRow(tbody, it);
            });
            items = [];
            pasteField.value = '';
            out.textContent = '';
            pasteField.closest('details').open = false;
            box.querySelector('.rb2-ing-group:last-child input[type="text"]').focus();
        }
    });

    // ══ ripening program: choice, use / change / new, length ═════════════
    document.querySelectorAll('[data-rb2-recipe-form] select[data-rb2-program]').forEach(function (sel) {
        var form = sel.form;
        var data = {};
        var json = form.querySelector('script[data-rb2-programs]');
        try { JSON.parse(json ? json.textContent : '[]').forEach(function (p) { data[p.id] = p; }); } catch (e) { /* no data: the form works without */ }
        var box = form.querySelector('[data-rb2-prog-mode]');
        var editor = form.querySelector('[data-rb2-prog-editor]');
        if (!box || !editor) { return; }
        var list = editor.querySelector('[data-rb2-list="program"]');
        var fields = editor.querySelector('[data-prog-fields]');
        var locked = editor.querySelector('[data-prog-locked]');
        var loaded = editor.querySelector('input[name="prog_loaded"]');
        var nameIn = editor.querySelector('input[name="prog[name]"]');
        var descIn = editor.querySelector('textarea[name="prog[description]"]');
        var totalOut = editor.querySelector('[data-rb2-prog-total]');
        var radio = function (v) { return box.querySelector('input[name="prog_mode"][value="' + v + '"]'); };
        var shared = box.querySelector('[data-prog-shared]');
        var confirmBox = box.querySelector('[data-prog-confirm]');
        var isAdmin = box.hasAttribute('data-admin');
        var duration = form.rb2Duration || function (m) { return String(Math.round(m / 60)); };
        var setRipe = form.rb2SetRipe || function () {};

        function mode() {
            var r = box.querySelector('input[name="prog_mode"]:checked');
            return r ? r.value : 'use';
        }
        function hoursOfEditor() {
            var h = 0;
            editor.querySelectorAll('tr[data-n]').forEach(function (tr) {
                var q = tr.querySelector('[data-rb2-pstep-q]');
                var u = tr.querySelector('[data-rb2-pstep-u]');
                var n = parseFloat((q.value || '').replace(',', '.'));
                if (!isNaN(n) && n > 0) { h += Math.round(n * (u.value === 'd' ? 24 : 1)); }
            });
            return h;
        }
        // the length counts: of the chosen program, or of the steps being edited
        function apply() {
            var m = mode();
            fields.disabled = m === 'use';
            locked.hidden = m !== 'use';
            var p = data[sel.value];
            var h = m === 'use' ? (p ? p.hours : 0) : hoursOfEditor();
            var text = duration(h * 60);
            totalOut.textContent = text;
            setRipe(h, text);
        }
        // name and steps of a program into the editor
        function fill(p) {
            nameIn.value = p ? p.name : '';
            descIn.value = p ? (p.description || '') : '';
            list.rb2Clear();
            (p ? p.rows : []).forEach(function (r) { list.rb2NewRow(r); });
            list.rb2NewRow(null);
            loaded.value = p ? p.id : 0;
        }
        function sharedState() {
            var p = data[sel.value];
            var others = p ? p.others : 0;
            var edit = radio('edit');
            edit.disabled = !p || (others > 0 && !isAdmin);
            if (shared) {
                shared.hidden = others === 0;
                shared.textContent = (box.getAttribute(isAdmin ? 'data-shared-admin' : 'data-shared-user') || '').replace('%d', others);
            }
            if (confirmBox) {
                confirmBox.hidden = others === 0;
                confirmBox.querySelector('input').checked = false;
            }
        }

        sel.addEventListener('change', function () {
            fill(data[sel.value] || null);
            radio('use').checked = true;
            sharedState();
            apply();
        });
        box.addEventListener('change', function (ev) {
            if (ev.target.name !== 'prog_mode') { return; }
            // a new program from the shown one: its name gets "(copy)", once
            var p = data[loaded.value];
            if (ev.target.value === 'use') {
                fill(data[sel.value] || null);    // shown as saved, not as half edited
            } else if (ev.target.value === 'new' && p && nameIn.value === p.name) {
                nameIn.value = (box.getAttribute('data-copy-of') || '%s').replace('%s', p.name);
            } else if (ev.target.value === 'edit' && p && nameIn.value === (box.getAttribute('data-copy-of') || '%s').replace('%s', p.name)) {
                nameIn.value = p.name;
            }
            apply();
            if (ev.target.value !== 'use') { nameIn.focus(); }
        });
        editor.addEventListener('input', function (ev) { if (ev.target.matches('[data-rb2-pstep-q]')) { apply(); } });
        editor.addEventListener('change', function (ev) { if (ev.target.matches('[data-rb2-pstep-u]')) { apply(); } });
        editor.addEventListener('click', function (ev) {
            if (ev.target.closest('[data-remove-row]')) { window.setTimeout(apply, 0); }
        });
        apply();
    });
}());
