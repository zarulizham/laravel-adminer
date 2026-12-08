<?php

/**
 * Built-in plugin for the sidebar table list.
 *
 * - Adds a "Filter tables" box above the list. Filtering runs in the browser by
 *   table name. The text is kept per database in sessionStorage, so it survives
 *   page loads. Esc clears it, Enter opens the first match.
 * - Clicking a table name opens "Select data". The icon in front of the name
 *   opens "Show structure". Adminer's default is the other way round.
 * - The sidebar action links (SQL command, Import, ...) are shown as icons
 *   only. Their text is copied to aria-label and data-tip, and the theme CSS
 *   shows data-tip as a tooltip on hover/focus.
 *
 * Adminer still prints everything itself: these methods return null, so
 * AdminerPlugin falls through to the core head() and tablesPrint().
 */
class AdminerSidebarTables
{
    public function head()
    {
        echo Adminer\script(<<<'JS'
document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('#menu .links a'), function (link) {
        var label = link.textContent.trim();
        if (label !== '') {
            link.setAttribute('aria-label', label);
            link.setAttribute('data-tip', label);
        }
    });

    // DB / Schema pickers: Adminer prints the labels as loose text ("DB" span
    // plus ": ", and a bare "Schema: "). Wrap each label in one span so the
    // theme can lay the rows out as a label/control grid.
    var dbs = document.getElementById('dbs');
    if (dbs) {
        var controls = dbs.querySelectorAll('select, input:not([type="hidden"]):not([type="submit"])');
        Array.prototype.forEach.call(controls, function (control) {
            var text = '';
            var title = '';
            var node = control.previousSibling;
            while (node && (node.nodeType === 3 || (node.nodeType === 1 && node.tagName === 'SPAN'))) {
                var previous = node.previousSibling;
                text = node.textContent + text;
                title = title || (node.nodeType === 1 ? node.title : '');
                node.parentNode.removeChild(node);
                node = previous;
            }
            var label = document.createElement('span');
            label.className = 'dbs-label';
            label.textContent = text.trim();
            if (title) {
                label.title = title;
            }
            dbs.insertBefore(label, control);
        });
        dbs.classList.add('dbs-grid');
    }

    // Narrow screens: the theme turns #menu into a drawer opened by a
    // hamburger. Not on the login page, where #menu is only the brand row.
    var menu = document.getElementById('menu');
    if (menu && !document.querySelector('input[name="auth[password]"]')) {
        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.id = 'menu-toggle';
        toggle.setAttribute('aria-controls', 'menu');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Menu');
        var backdrop = document.createElement('div');
        backdrop.id = 'menu-backdrop';
        document.body.appendChild(backdrop);
        document.body.appendChild(toggle);
        document.body.classList.add('has-drawer');
        menu.setAttribute('tabindex', '-1');

        var setOpen = function (open) {
            document.body.classList.toggle('menu-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                menu.focus();
            }
        };
        var close = function () {
            setOpen(false);
            toggle.focus();
        };
        toggle.addEventListener('click', function () {
            setOpen(!document.body.classList.contains('menu-open'));
        });
        backdrop.addEventListener('click', close);
        // Capture phase: Adminer's body onkeydown (bodyKeydown) stops propagation
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
                close();
            }
        }, true);
        if (window.matchMedia) {
            var wide = window.matchMedia('(min-width: 881px)');
            var onWide = function () {
                if (wide.matches) {
                    setOpen(false);
                }
            };
            if (wide.addEventListener) {
                wide.addEventListener('change', onWide);
            } else if (wide.addListener) {
                wide.addListener(onWide);
            }
        }
    }
});
JS
        );

        return null;
    }

    public function tablesPrint($tables)
    {
        if (!$tables) {
            return null;
        }

        echo '<div id="tables-filter"><input type="search" id="tables-filter-input"'
            . ' placeholder="Filter tables" aria-label="Filter tables"'
            . ' autocomplete="off" spellcheck="false"></div>' . "\n";

        echo Adminer\script(<<<'JS'
document.addEventListener('DOMContentLoaded', function () {
    var list = document.getElementById('tables');
    var input = document.getElementById('tables-filter-input');
    if (!list) {
        return;
    }

    // Name opens "Select data", icon opens "Show structure".
    Array.prototype.forEach.call(list.children, function (li) {
        var select = li.querySelector('a.select');
        var name = li.querySelector('a.structure, a.view');
        if (!select || !name) {
            return;
        }
        var href = select.getAttribute('href');
        var title = select.title;
        var selectActive = select.classList.contains('active');
        var nameActive = name.classList.contains('active');
        select.setAttribute('href', name.getAttribute('href'));
        select.title = name.title;
        name.setAttribute('href', href);
        name.title = title;
        select.classList.toggle('active', nameActive);
        name.classList.toggle('active', selectActive);
    });
    list.classList.add('name-opens-data');

    if (!input) {
        return;
    }
    var params = new URLSearchParams(location.search);
    var key = 'adminer-tables-filter:' + (params.get('db') || '') + ':' + (params.get('ns') || '');

    function rows() {
        return Array.prototype.slice.call(list.children);
    }

    function apply() {
        var query = input.value.trim().toLowerCase();
        var shown = 0;
        rows().forEach(function (li) {
            var name = li.querySelector('a.structure, a.view');
            var text = (name ? name.textContent : li.textContent).toLowerCase();
            var match = query === '' || text.indexOf(query) !== -1;
            li.hidden = !match;
            if (match) {
                shown++;
            }
        });
        list.classList.toggle('is-empty', shown === 0);
        try {
            sessionStorage.setItem(key, input.value);
        } catch (e) {}
    }

    try {
        input.value = sessionStorage.getItem(key) || '';
    } catch (e) {}
    if (input.value !== '') {
        apply();
    }

    input.addEventListener('input', apply);
    input.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            input.value = '';
            apply();
        } else if (event.key === 'Enter') {
            var first = list.querySelector('li:not([hidden]) a.structure, li:not([hidden]) a.view');
            if (first) {
                location.href = first.href;
            }
        }
    });
});
JS
        );

        return null;
    }
}
