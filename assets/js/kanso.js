(function ($) {
    'use strict';

    const dataElement = document.getElementById('kanso-data');
    const config = dataElement ? JSON.parse(dataElement.textContent) : { csrf: '', links: [], projects: [] };
    const isMac = /Mac|iPhone|iPad/.test(navigator.platform);

    const Kanso = {
        toast(message, type) {
            const icons = { success: 'check', error: 'alert', info: 'bell' };
            const kind = type || 'success';
            const $toast = $('<div class="toast" role="status"></div>')
                .addClass('toast-' + kind)
                .append('<svg class="icon" width="15" height="15" aria-hidden="true"><use href="#i-' + (icons[kind] || 'bell') + '"/></svg>')
                .append($('<span></span>').text(message));

            $('#toasts').append($toast);
            Kanso.dismissLater($toast);
        },

        dismissLater($toast) {
            setTimeout(function () {
                $toast.addClass('is-leaving');
                setTimeout(function () { $toast.remove(); }, 220);
            }, 3600);
        },

        request(url, formData) {
            return fetch(url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'fetch',
                    'X-CSRF-Token': config.csrf
                }
            }).then(function (response) {
                return response.json().catch(function () {
                    return { ok: false, error: 'Unexpected response from the server.' };
                }).then(function (payload) {
                    if (!response.ok && payload.ok === undefined) {
                        payload.ok = false;
                    }

                    if (response.status === 401) {
                        window.location.href = '/?r=login';
                    }

                    return payload;
                });
            }).catch(function () {
                return { ok: false, error: 'Network error. Check your connection and try again.' };
            });
        },

        refresh() {
            const scrollers = {};
            $('.view-body, .page-scroll, .issue-main, .inbox-list, .board-column-body').each(function (index) {
                scrollers[index] = this.scrollTop;
            });

            return fetch(window.location.href, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
                .then(function (response) { return response.text(); })
                .then(function (html) {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextMain = doc.getElementById('main');
                    const nextNav = doc.querySelector('.sidebar-nav');

                    if (!nextMain) {
                        window.location.reload();
                        return;
                    }

                    const active = document.activeElement && document.activeElement.id;
                    document.getElementById('main').innerHTML = nextMain.innerHTML;

                    if (nextNav) {
                        $('.sidebar-nav').html(nextNav.innerHTML);
                    }

                    $('.view-body, .page-scroll, .issue-main, .inbox-list, .board-column-body').each(function (index) {
                        if (scrollers[index] !== undefined) {
                            this.scrollTop = scrollers[index];
                        }
                    });

                    if (active && document.getElementById(active)) {
                        document.getElementById(active).focus({ preventScroll: true });
                    }

                    Kanso.initPage();
                });
        },

        submitRemote(form, options) {
            const settings = $.extend({ refresh: true, quiet: false }, options);
            const $form = $(form);

            if ($form.data('busy')) {
                return Promise.resolve();
            }

            $form.data('busy', true);
            const formData = new FormData(form);

            if (settings.submitter && settings.submitter.name) {
                formData.append(settings.submitter.name, settings.submitter.value);
            }

            $form.closest('details').prop('open', false);

            return Kanso.request(form.action, formData).then(function (payload) {
                $form.data('busy', false);

                if (!payload.ok) {
                    Kanso.toast(payload.error || 'Something went wrong.', 'error');
                    return payload;
                }

                if (payload.redirect) {
                    window.location.href = payload.redirect;
                    return payload;
                }

                if (!settings.quiet && payload.message) {
                    Kanso.toast(payload.message, 'success');
                }

                if (settings.refresh) {
                    return Kanso.refresh().then(function () { return payload; });
                }

                return payload;
            });
        },

        initPage() {
            if (window.KansoUI) {
                window.KansoUI.enhance(document);
            }

            $('textarea[data-autogrow]').each(function () { Kanso.autogrow(this); });
            $('[data-autosave] textarea').each(function () { $(this).data('saved', this.value); });
        },

        autogrow(element) {
            element.style.height = 'auto';
            element.style.height = element.scrollHeight + 'px';
        },

        isTyping(event) {
            const target = event.target;

            return target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName);
        }
    };

    window.Kanso = Kanso;

    $('.toast').each(function () { Kanso.dismissLater($(this)); });

    document.addEventListener('toggle', function (event) {
        const details = event.target;

        if (!(details instanceof HTMLDetailsElement) || !details.classList.contains('menu') || !details.open) {
            return;
        }

        $('details.menu[open]').not(details).not($(details).parents('details.menu')).prop('open', false);

        if (details.dataset.lazyMenu && !details.querySelector('.menu-panel')) {
            const template = document.getElementById('menu-template-' + details.dataset.lazyMenu);

            if (template) {
                const form = template.content.firstElementChild.cloneNode(true);
                form.action = details.dataset.action;
                form.querySelectorAll('.menu-item').forEach(function (item) {
                    const selected = item.value === details.dataset.current;
                    item.classList.toggle('is-selected', selected);
                    item.setAttribute('aria-checked', selected ? 'true' : 'false');
                });
                details.appendChild(form);
            }
        }

        const panel = details.querySelector('.menu-panel');

        if (panel) {
            panel.style.left = '';
            panel.style.right = '';
            const rect = panel.getBoundingClientRect();

            if (rect.right > window.innerWidth - 8) {
                panel.style.left = 'auto';
                panel.style.right = '0';
            } else if (rect.left < 8) {
                panel.style.left = '0';
                panel.style.right = 'auto';
            }

            const first = panel.querySelector('input[type="search"], input[type="text"], .menu-item.is-selected, .menu-item');

            if (first && !('ontouchstart' in window)) {
                first.focus({ preventScroll: true });
            }
        }
    }, true);

    $(document).on('click', function (event) {
        if (!document.contains(event.target) || event.target.closest('.popover')) {
            return;
        }

        $('details.menu[open]').each(function () {
            if (!this.contains(event.target)) {
                this.open = false;
            }
        });
    });

    $(document).on('keydown', '.menu-panel', function (event) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
            return;
        }

        const items = $(this).find('.menu-item:visible').toArray();
        const index = items.indexOf(document.activeElement);
        const next = event.key === 'ArrowDown' ? index + 1 : index - 1;

        if (items.length) {
            event.preventDefault();
            items[(next + items.length) % items.length].focus();
        }
    });

    function menuEntries(input) {
        return $(input).closest('.menu-panel').children('.menu-item, .submenu, label.menu-item');
    }

    $(document).on('input', '[data-menu-filter]', function () {
        const term = this.value.trim().toLowerCase();

        menuEntries(this).each(function () {
            const text = $(this).find('.menu-item-label').first().text().toLowerCase();
            this.hidden = term !== '' && !text.includes(term);
        });
    });

    $(document).on('keydown', '[data-menu-filter]', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            const first = menuEntries(this).filter(':not([hidden])').first();

            if (first.is('.submenu')) {
                first.prop('open', true).find('.submenu-panel .menu-item').first().trigger('focus');
            } else {
                first.trigger('click');
            }
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            menuEntries(this).filter(':not([hidden])').first().find('summary').addBack('.menu-item').first().trigger('focus');
        } else if (/^[0-9]$/.test(event.key) && this.value === '') {
            const match = menuEntries(this).filter(function () {
                return $(this).find('kbd').text().trim() === event.key;
            }).first();

            if (match.length) {
                event.preventDefault();
                match.trigger('click');
            }
        }
    });

    document.addEventListener('toggle', function (event) {
        const details = event.target;

        if (details instanceof HTMLDetailsElement && details.classList.contains('submenu') && details.open) {
            $(details).siblings('.submenu[open]').prop('open', false);
        }
    }, true);

    $(document).on('mouseenter', '.submenu > summary', function () {
        if (window.matchMedia('(hover: hover)').matches) {
            this.parentElement.open = true;
        }
    });


    $(document).on('submit', 'form[data-remote]', function (event) {
        event.preventDefault();
        Kanso.submitRemote(this, { submitter: event.originalEvent && event.originalEvent.submitter });
    });

    $(document).on('change', 'form[data-auto-submit] select, form[data-auto-submit] input.ui-native, form[data-auto-submit] input[type="date"], form[data-auto-submit] input[type="radio"]', function () {
        const form = this.form;

        if (form.hasAttribute('data-remote')) {
            Kanso.submitRemote(form);
        } else {
            form.requestSubmit();
        }
    });

    $(document).on('input', 'textarea[data-autogrow]', function () {
        Kanso.autogrow(this);
    });

    $(document).on('keydown', '.issue-title-input', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            this.blur();
        }
    });

    $(document).on('blur', '[data-autosave] textarea', function () {
        const $field = $(this);

        if (this.value === $field.data('saved')) {
            return;
        }

        if ($field.hasClass('issue-title-input') && this.value.trim() === '') {
            this.value = $field.data('saved');
            Kanso.autogrow(this);
            return;
        }

        $field.data('saved', this.value);
        Kanso.submitRemote(this.form, { refresh: false, quiet: true }).then(function (payload) {
            if (payload && payload.ok) {
                Kanso.toast('Saved', 'success');
                if ($field.hasClass('issue-title-input')) {
                    $('.breadcrumb-title').text(payload.issue.title);
                }
            }
        });
    });

    $(document).on('keydown', 'textarea[data-submit-on-enter]', function (event) {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            $(this.form).trigger('submit');
        }
    });

    $(document).on('click', '[data-copy]', function () {
        const value = $(this).data('copy');

        if (navigator.clipboard) {
            navigator.clipboard.writeText(String(value)).then(function () {
                Kanso.toast('Copied ' + value, 'success');
            });
        }
    });


    const sidebar = document.getElementById('sidebar');
    const scrim = document.querySelector('.sidebar-scrim');

    function setSidebar(open) {
        if (!sidebar) {
            return;
        }

        sidebar.classList.toggle('is-open', open);

        if (scrim) {
            scrim.hidden = !open;
        }

        $('[data-sidebar-open]').attr('aria-expanded', open ? 'true' : 'false');
    }

    $(document).on('click', '[data-sidebar-open]', function () { setSidebar(true); });
    $(document).on('click', '[data-sidebar-close]', function () { setSidebar(false); });

    const NewIssue = {
        dialog: document.getElementById('new-issue-dialog'),

        open(trigger) {
            if (!this.dialog) {
                return false;
            }

            const form = this.dialog.querySelector('form');
            const $trigger = $(trigger || []);
            const status = $trigger.data('status');

            if (status) {
                form.elements.status_id.value = String(status);
            }

            form.querySelector('[data-form-error]').textContent = '';
            this.dialog.showModal();
            form.elements.title.focus();

            return true;
        },

        reset(form) {
            form.elements.title.value = '';
            form.elements.description.value = '';

            if (form.elements.due_date.value !== '') {
                form.elements.due_date.value = '';
                form.elements.due_date.dispatchEvent(new Event('change', { bubbles: true }));
            }
            form.querySelector('[data-form-error]').textContent = '';
        }
    };

    $(document).on('click', '[data-open-new-issue]', function (event) {
        if (NewIssue.open(this)) {
            event.preventDefault();
        }
    });

    $(document).on('click', '[data-close-dialog]', function () {
        this.closest('dialog').close();
    });

    $(document).on('click', 'dialog', function (event) {
        if (event.target === this) {
            this.close();
        }
    });

    $(document).on('change', '[data-new-issue-form] input[name="label_ids[]"]', function () {
        const names = $(this.form).find('input[name="label_ids[]"]:checked').map(function () {
            return $(this).data('label-name');
        }).get();

        $(this.form).find('[data-label-summary]').text(names.length ? names.join(', ') : 'Labels');
    });

    $(document).on('keydown', '[data-new-issue-form]', function (event) {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            $(this).trigger('submit');
        }
    });

    $(document).on('submit', '[data-new-issue-form]', function (event) {
        event.preventDefault();
        const form = this;
        const keepOpen = form.querySelector('[data-create-more]').checked;
        const $button = $(form).find('button[type="submit"]').prop('disabled', true);

        Kanso.request(form.action, new FormData(form)).then(function (payload) {
            $button.prop('disabled', false);

            if (!payload.ok) {
                form.querySelector('[data-form-error]').textContent = payload.error || 'Could not create the issue.';
                return;
            }

            Kanso.toast(payload.message, 'success');
            NewIssue.reset(form);

            if (keepOpen) {
                form.elements.title.focus();
            } else {
                NewIssue.dialog.close();
            }

            Kanso.refresh();
        });
    });

    const Palette = {
        dialog: document.getElementById('palette'),
        items: [],
        active: 0,
        searchTimer: null,
        lastQuery: '',

        baseItems() {
            const items = [];

            if (config.canCreate && NewIssue.dialog) {
                items.push({ section: 'Actions', label: 'Create new issue', icon: 'plus', keys: 'C', action: function () { NewIssue.open(); } });
            }

            config.links.forEach(function (link) {
                items.push({ section: 'Navigation', label: link.label, icon: link.icon, keys: link.keys, url: link.url });
            });

            config.projects.forEach(function (project) {
                items.push({ section: 'Projects', label: project.name, meta: project.identifier, icon: 'box', color: project.color, url: project.url });
            });

            return items;
        },

        open() {
            if (!this.dialog) {
                return;
            }

            const input = this.dialog.querySelector('.palette-input');
            input.value = '';
            this.lastQuery = '';
            this.render(this.baseItems());
            this.dialog.showModal();
            input.focus();
        },

        filter(query) {
            const term = query.trim().toLowerCase();
            const base = this.baseItems().filter(function (item) {
                return !term || item.label.toLowerCase().includes(term) || (item.meta || '').toLowerCase().includes(term);
            });

            this.render(base, term ? 'Searching…' : 'No results');
            clearTimeout(this.searchTimer);

            if (term.length < 1) {
                return;
            }

            const self = this;
            this.lastQuery = term;
            this.searchTimer = setTimeout(function () {
                fetch('/?r=search&q=' + encodeURIComponent(term), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (response) { return response.json(); })
                    .then(function (payload) {
                        if (self.lastQuery !== term) {
                            return;
                        }

                        const issues = (payload.issues || []).map(function (issue) {
                            return { section: 'Issues', label: issue.title, meta: issue.identifier, statusColor: issue.statusColor, statusIcon: issue.statusIcon, url: issue.url };
                        });

                        self.render(issues.concat(base), 'No results for “' + term + '”');
                    })
                    .catch(function () { });
            }, 140);
        },

        render(items, emptyText) {
            const $results = $(this.dialog).find('.palette-results').empty();
            this.items = items;
            this.active = 0;

            if (!items.length) {
                $results.append($('<div class="palette-empty"></div>').text(emptyText || 'No results'));
                return;
            }

            let section = null;

            items.forEach(function (item, index) {
                if (item.section !== section) {
                    section = item.section;
                    $results.append($('<div class="palette-section"></div>').text(section));
                }

                const $item = $('<div class="palette-item" role="option"></div>').attr('data-index', index);
                $item.append(Palette.iconFor(item));
                $item.append($('<span class="palette-item-label"></span>').text(item.label));

                if (item.meta) {
                    $item.append($('<span class="palette-item-meta"></span>').text(item.meta));
                }

                if (item.keys) {
                    const $keys = $('<span></span>');
                    item.keys.split(' ').forEach(function (key) { $keys.append($('<kbd></kbd>').text(key)); });
                    $item.append($keys);
                }

                $results.append($item);
            });

            this.highlight(0);
        },

        iconFor(item) {
            const name = item.statusIcon || item.icon || 'layers';
            const size = item.statusIcon ? 14 : 16;
            const svg = '<svg class="icon" width="' + size + '" height="' + size + '" aria-hidden="true"><use href="#i-' + name + '"/></svg>';

            if (item.statusIcon) {
                return '<span class="status-icon" style="--status-color:' + item.statusColor + '">' + svg + '</span>';
            }

            if (item.color) {
                return '<span class="project-icon" style="--project-color:' + item.color + '">' + svg + '</span>';
            }

            return svg;
        },

        highlight(index) {
            const $items = $(this.dialog).find('.palette-item');

            if (!$items.length) {
                return;
            }

            this.active = (index + $items.length) % $items.length;
            $items.removeClass('is-active').attr('aria-selected', 'false');
            const $current = $items.eq(this.active).addClass('is-active').attr('aria-selected', 'true');
            $current[0].scrollIntoView({ block: 'nearest' });
        },

        run(index) {
            const item = this.items[index];

            if (!item) {
                return;
            }

            this.dialog.close();

            if (item.action) {
                item.action();
            } else if (item.url) {
                window.location.href = item.url;
            }
        }
    };

    if (Palette.dialog) {
        $(Palette.dialog).on('input', '.palette-input', function () { Palette.filter(this.value); });
        $(Palette.dialog).on('keydown', '.palette-input', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                Palette.highlight(Palette.active + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                Palette.highlight(Palette.active - 1);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                Palette.run(Palette.active);
            }
        });
        $(Palette.dialog).on('mousemove', '.palette-item', function () { Palette.highlight(Number($(this).data('index'))); });
        $(Palette.dialog).on('click', '.palette-item', function () { Palette.run(Number($(this).data('index'))); });
    }

    $(document).on('click', '[data-open-palette]', function () { Palette.open(); });

    const shortcuts = {
        d: '/?r=dashboard',
        i: '/?r=inbox',
        y: '/?r=my-issues',
        m: '/?r=members',
        e: '/?r=issues',
        b: '/?r=issues&view=board',
        n: '/?r=insights',
        p: '/?r=projects',
        l: '/?r=labels',
        s: '/?r=settings',
        a: '/?r=admin'
    };
    let pendingG = false;
    let pendingTimer = null;

    $(document).on('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();

            if (Palette.dialog && Palette.dialog.open) {
                Palette.dialog.close();
            } else {
                Palette.open();
            }

            return;
        }

        if (event.key === 'Escape') {
            $('details.menu[open]').prop('open', false);
            setSidebar(false);
            return;
        }

        if (Kanso.isTyping(event) || event.ctrlKey || event.metaKey || event.altKey || document.querySelector('dialog[open]')) {
            return;
        }

        const key = event.key.toLowerCase();

        if (pendingG) {
            pendingG = false;
            clearTimeout(pendingTimer);

            if (shortcuts[key]) {
                event.preventDefault();
                window.location.href = shortcuts[key];
            }

            return;
        }

        if (key === 'g') {
            pendingG = true;
            pendingTimer = setTimeout(function () { pendingG = false; }, 900);
        } else if (key === 'c' && NewIssue.dialog) {
            event.preventDefault();
            NewIssue.open();
        } else if (key === '/') {
            const search = document.querySelector('[data-shortcut-search]');

            if (search) {
                event.preventDefault();
                search.focus();
            }
        } else if (key === 'f') {
            const filter = document.querySelector('.filter-menu');

            if (filter) {
                event.preventDefault();
                filter.open = true;
            }
        }
    });

    let tooltip = null;
    let tooltipTimer = null;

    $(document).on('mouseenter', '[data-tooltip]', function () {
        const target = this;
        clearTimeout(tooltipTimer);

        tooltipTimer = setTimeout(function () {
            if (target.closest('details[open]') === target.parentElement && target.tagName === 'SUMMARY') {
                return;
            }

            tooltip = $('<div class="tooltip" role="tooltip"></div>').text($(target).data('tooltip'));
            const keys = String($(target).data('keys') || '');

            if (keys) {
                const $keys = $('<span class="tooltip-keys"></span>');
                keys.split(' ').forEach(function (key) {
                    $keys.append($('<kbd></kbd>').text(key === 'Ctrl' && isMac ? '⌘' : key));
                });
                tooltip.append($keys);
            }

            $('body').append(tooltip);
            const rect = target.getBoundingClientRect();
            const width = tooltip.outerWidth();
            let left = rect.left + rect.width / 2 - width / 2;
            left = Math.max(8, Math.min(left, window.innerWidth - width - 8));
            const top = rect.bottom + 8 + tooltip.outerHeight() > window.innerHeight ? rect.top - tooltip.outerHeight() - 8 : rect.bottom + 8;
            tooltip.css({ left: left, top: top });
        }, 450);
    });

    $(document).on('mouseleave click', '[data-tooltip]', function () {
        clearTimeout(tooltipTimer);

        if (tooltip) {
            tooltip.remove();
            tooltip = null;
        }
    });

    let dragged = null;

    $(document).on('dragstart', '.board-card[draggable="true"]', function (event) {
        dragged = this;
        this.classList.add('is-dragging');
        event.originalEvent.dataTransfer.effectAllowed = 'move';
        event.originalEvent.dataTransfer.setData('text/plain', $(this).data('issue'));
    });

    $(document).on('dragend', '.board-card', function () {
        this.classList.remove('is-dragging');
        $('.is-drop-target').removeClass('is-drop-target');
        dragged = null;
    });

    $(document).on('dragover', '[data-dropzone]', function (event) {
        if (!dragged) {
            return;
        }

        event.preventDefault();
        event.originalEvent.dataTransfer.dropEffect = 'move';
        $('.is-drop-target').not(this).removeClass('is-drop-target');
        this.classList.add('is-drop-target');
    });

    $(document).on('dragleave', '[data-dropzone]', function (event) {
        if (!this.contains(event.originalEvent.relatedTarget)) {
            this.classList.remove('is-drop-target');
        }
    });

    $(document).on('drop', '[data-dropzone]', function (event) {
        event.preventDefault();
        this.classList.remove('is-drop-target');

        if (!dragged) {
            return;
        }

        const card = dragged;
        const statusId = $(this).closest('[data-status-id]').data('status-id');

        if (card.parentElement === this) {
            return;
        }

        this.prepend(card);
        const formData = new FormData();
        formData.append('_token', config.csrf);
        formData.append('status_id', statusId);

        Kanso.request($(card).data('update-url'), formData).then(function (payload) {
            if (!payload.ok) {
                Kanso.toast(payload.error || 'Could not move the issue.', 'error');
            } else {
                Kanso.toast(payload.message, 'success');
            }

            Kanso.refresh();
        });
    });

    const $identifierSource = $('[data-identifier-source]');
    const $identifierTarget = $('[data-identifier-target]');

    function suggestIdentifier(name) {
        const words = name.normalize('NFD').replace(/[^A-Za-z0-9 ]/g, '').toUpperCase().split(/\s+/).filter(Boolean);

        if (!words.length) {
            return '';
        }

        if (words.length === 1) {
            return words[0].slice(0, 3);
        }

        return words.map(function (word) { return word[0]; }).join('').slice(0, 5);
    }

    function updatePreview() {
        $('[data-identifier-preview]').text(($identifierTarget.val() || 'STU').toUpperCase() + '-1');
    }

    $identifierSource.on('input', function () {
        if (!$identifierTarget.is('[data-touched]')) {
            $identifierTarget.val(suggestIdentifier(this.value));
            updatePreview();
        }
    });

    $identifierTarget.on('input', function () {
        this.setAttribute('data-touched', '');
        this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        updatePreview();
    });

    Kanso.initPage();
})(jQuery);
