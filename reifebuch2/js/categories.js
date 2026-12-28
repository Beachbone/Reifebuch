/**
 * ReifeBuch 2 — tab "Categories" of the admin tool
 *
 * - search in the tree: matches and their parents stay visible
 * - order of siblings: drag the grip, or arrow up/down on it; saved at once
 * - question before a category is deleted
 *
 * @package   reifebuch2
 * @license   GNU GPL v2
 */
(function () {
    'use strict';

    var box = document.getElementById('rb2-categories');
    if (!box) {
        return;
    }
    var live = box.querySelector('.rb2-live');

    function say(text) {
        if (live) {
            live.textContent = '';
            window.setTimeout(function () { live.textContent = text; }, 50);
        }
    }

    function toast(text, type) {
        if (typeof window.showToast === 'function') {
            // showToast() puts the text into HTML: only plain text from here
            var d = document.createElement('div');
            d.textContent = text;
            window.showToast(d.innerHTML, type || 'success');
        }
        say(text);
    }

    // ── search ───────────────────────────────────────────────────────────────
    var search = box.querySelector('.rb2-tree-search');
    var none = box.querySelector('.rb2-tree-empty');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLocaleLowerCase();
            var items = box.querySelectorAll('.rb2-tree li');
            var hits = 0;
            items.forEach(function (li) { li.hidden = q !== ''; });
            if (q === '') {
                if (none) { none.hidden = true; }
                return;
            }
            items.forEach(function (li) {
                var name = li.querySelector(':scope > .rb2-node .rb2-name');
                if (name && name.textContent.toLocaleLowerCase().indexOf(q) !== -1) {
                    hits++;
                    // the match, its parents and its children
                    for (var p = li; p && p !== box; p = p.parentElement) {
                        if (p.tagName === 'LI') { p.hidden = false; }
                    }
                    li.querySelectorAll('li').forEach(function (c) { c.hidden = false; });
                }
            });
            if (none) { none.hidden = hits > 0; }
        });
    }

    // ── order ────────────────────────────────────────────────────────────────
    var tokenInput = box.querySelector('.rb2-order-token input');
    var saveUrl = box.getAttribute('data-save-url');

    function siblingsOf(li) {
        return Array.prototype.filter.call(li.parentElement.children, function (el) {
            return el.tagName === 'LI';
        });
    }

    function save(ul) {
        var ids = Array.prototype.filter.call(ul.children, function (el) { return el.tagName === 'LI'; })
            .map(function (li) { return li.getAttribute('data-id'); });
        var body = new FormData();
        body.append(tokenInput.name, tokenInput.value);
        body.append('do', 'order');
        body.append('parent_id', ul.getAttribute('data-parent'));
        body.append('ids', ids.join(','));
        return fetch(saveUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
        }).then(function (r) {
            return r.json().catch(function () { return { ok: false }; }).then(function (j) {
                if (!r.ok || !j.ok) {
                    throw new Error(j.message || box.getAttribute('data-msg-error'));
                }
                toast(j.message || box.getAttribute('data-msg-saved'));
            });
        }).catch(function (e) {
            toast(e.message || box.getAttribute('data-msg-error'), 'error');
            // the server has a different order: show it
            window.setTimeout(function () { window.location.reload(); }, 1500);
        });
    }

    var timer = null;
    function saveSoon(ul) {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () { save(ul); }, 600);
    }

    function nameOf(li) {
        var n = li.querySelector(':scope > .rb2-node .rb2-name');
        return n ? n.textContent : '';
    }

    // keyboard: arrow up/down on the grip moves the row among its siblings
    box.addEventListener('keydown', function (ev) {
        var grip = ev.target.closest && ev.target.closest('.rb2-grip');
        if (!grip || (ev.key !== 'ArrowUp' && ev.key !== 'ArrowDown')) {
            return;
        }
        ev.preventDefault();
        var li = grip.closest('li');
        var list = siblingsOf(li);
        var i = list.indexOf(li);
        var j = ev.key === 'ArrowUp' ? i - 1 : i + 1;
        if (j < 0 || j >= list.length) {
            return;
        }
        if (ev.key === 'ArrowUp') {
            li.parentElement.insertBefore(li, list[j]);
        } else {
            li.parentElement.insertBefore(li, list[j].nextSibling);
        }
        grip.focus();
        say(box.getAttribute('data-msg-moved').replace('%s', nameOf(li)).replace('%d', String(j + 1)));
        saveSoon(li.parentElement);
    });

    // mouse and touch screens with a mouse: drag the grip within one level
    var dragged = null;
    box.addEventListener('dragstart', function (ev) {
        var grip = ev.target.closest && ev.target.closest('.rb2-grip');
        if (!grip) {
            return;
        }
        dragged = grip.closest('li');
        dragged.classList.add('is-dragging');
        ev.dataTransfer.effectAllowed = 'move';
        ev.dataTransfer.setData('text/plain', dragged.getAttribute('data-id'));
        ev.dataTransfer.setDragImage(dragged.querySelector('.rb2-node'), 10, 10);
    });
    box.addEventListener('dragover', function (ev) {
        if (!dragged) {
            return;
        }
        var over = ev.target.closest && ev.target.closest('li');
        // only between siblings: the same list
        if (!over || over === dragged || over.parentElement !== dragged.parentElement) {
            return;
        }
        ev.preventDefault();
        var rect = over.querySelector('.rb2-node').getBoundingClientRect();
        var after = ev.clientY > rect.top + rect.height / 2;
        over.parentElement.insertBefore(dragged, after ? over.nextSibling : over);
    });
    box.addEventListener('drop', function (ev) {
        if (dragged) {
            ev.preventDefault();
        }
    });
    box.addEventListener('dragend', function () {
        if (!dragged) {
            return;
        }
        var ul = dragged.parentElement;
        dragged.classList.remove('is-dragging');
        dragged = null;
        save(ul);
    });

    // ── delete ───────────────────────────────────────────────────────────────
    box.querySelectorAll('form.rb2-delete').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (!window.confirm(f.getAttribute('data-confirm'))) {
                ev.preventDefault();
            }
        });
    });

    // ── errors after saving: to the list of them ─────────────────────────────
    var errors = document.getElementById('rb2-cat-errors');
    if (errors) {
        errors.focus();
    }
})();
