(function () {
    'use strict';

    const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const WEEKDAYS = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];

    let openPopover = null;

    function svg(name, size) {
        return '<svg class="icon" width="' + size + '" height="' + size + '" aria-hidden="true"><use href="#i-' + name + '"/></svg>';
    }

    function element(tag, className, html) {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (html !== undefined) {
            node.innerHTML = html;
        }

        return node;
    }

    function escapeText(value) {
        const span = document.createElement('span');
        span.textContent = value;

        return span.innerHTML;
    }

    function hostFor(trigger) {
        return trigger.closest('dialog[open]') || document.body;
    }

    function place(panel, trigger) {
        const rect = trigger.getBoundingClientRect();
        const width = Math.max(rect.width, Number(panel.dataset.minWidth || 220));
        panel.style.minWidth = width + 'px';
        panel.style.left = '0px';
        panel.style.top = '0px';

        const panelRect = panel.getBoundingClientRect();
        let left = rect.left;
        let top = rect.bottom + 4;

        if (left + panelRect.width > window.innerWidth - 8) {
            left = Math.max(8, rect.right - panelRect.width);
        }

        if (top + panelRect.height > window.innerHeight - 8 && rect.top - panelRect.height - 4 > 8) {
            top = rect.top - panelRect.height - 4;
        }

        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
    }

    function closePopover(restoreFocus) {
        if (!openPopover) {
            return;
        }

        const { panel, trigger } = openPopover;
        panel.remove();
        trigger.setAttribute('aria-expanded', 'false');
        trigger.classList.remove('is-open');
        openPopover = null;

        if (restoreFocus) {
            trigger.focus({ preventScroll: true });
        }
    }

    function openPanel(panel, trigger, onKey) {
        closePopover(false);
        panel.classList.add('popover');
        hostFor(trigger).appendChild(panel);
        place(panel, trigger);
        trigger.setAttribute('aria-expanded', 'true');
        trigger.classList.add('is-open');
        openPopover = { panel, trigger, onKey };
    }

    function moveActive(panel, step) {
        const items = Array.from(panel.querySelectorAll('.menu-item:not([hidden])'));

        if (!items.length) {
            return;
        }

        const current = items.findIndex(function (item) { return item.classList.contains('is-active'); });
        const next = (current + step + items.length) % items.length;
        items.forEach(function (item) { item.classList.remove('is-active'); });
        items[next].classList.add('is-active');
        items[next].scrollIntoView({ block: 'nearest' });
    }

    function enhanceSelect(select) {
        if (select.dataset.enhanced || select.multiple || select.hasAttribute('data-native')) {
            return;
        }

        select.dataset.enhanced = '1';
        const trigger = element('button', 'ui-trigger ' + (select.dataset.trigger || 'ui-field'));
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const label = select.getAttribute('aria-label')
            || (select.id && document.querySelector('label[for="' + select.id + '"]') ? document.querySelector('label[for="' + select.id + '"]').textContent.trim() : '');

        if (label) {
            trigger.setAttribute('aria-label', label);
        }

        if (select.disabled) {
            trigger.disabled = true;
        }

        select.classList.add('ui-native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');
        select.insertAdjacentElement('afterend', trigger);

        const render = function () {
            const option = select.options[select.selectedIndex];
            const html = option && option.dataset.html ? '<span class="ui-trigger-icon">' + option.dataset.html + '</span>' : '';
            const text = option ? (option.dataset.label || option.textContent.trim()) : '';
            const muted = option && option.value === '' ? ' is-placeholder' : '';
            trigger.innerHTML = html + '<span class="ui-trigger-text' + muted + '">' + escapeText(text) + '</span>' + (select.dataset.trigger === 'property-button' ? '' : svg('chevron-down', 12));
        };

        render();
        select.addEventListener('change', render);

        trigger.addEventListener('click', function (event) {
            event.stopPropagation();

            if (openPopover && openPopover.trigger === trigger) {
                closePopover(true);
                return;
            }

            const panel = element('div', 'menu-panel ui-select-panel');
            panel.setAttribute('role', 'listbox');

            if (select.options.length > 6) {
                const search = element('div', 'menu-search', '<input type="text" placeholder="' + escapeText(select.dataset.search || 'Filter...') + '" autocomplete="off" aria-label="Filter options">');
                panel.appendChild(search);
            }

            Array.from(select.options).forEach(function (option, index) {
                const item = element('div', 'menu-item' + (index === select.selectedIndex ? ' is-selected is-active' : ''));
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', index === select.selectedIndex ? 'true' : 'false');
                item.dataset.index = String(index);
                item.innerHTML = (option.dataset.html ? '<span class="ui-option-icon">' + option.dataset.html + '</span>' : '')
                    + '<span class="menu-item-label">' + escapeText(option.dataset.label || option.textContent.trim()) + '</span>'
                    + svg('check', 14).replace('class="icon"', 'class="icon menu-check"');
                panel.appendChild(item);
            });

            const choose = function (index) {
                if (select.selectedIndex !== index) {
                    select.selectedIndex = index;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }

                closePopover(true);
            };

            panel.addEventListener('click', function (clickEvent) {
                const item = clickEvent.target.closest('.menu-item');

                if (item) {
                    choose(Number(item.dataset.index));
                }
            });

            panel.addEventListener('mousemove', function (moveEvent) {
                const item = moveEvent.target.closest('.menu-item');

                if (item && !item.classList.contains('is-active')) {
                    panel.querySelectorAll('.menu-item.is-active').forEach(function (active) { active.classList.remove('is-active'); });
                    item.classList.add('is-active');
                }
            });

            const searchInput = panel.querySelector('.menu-search input');

            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    const term = searchInput.value.trim().toLowerCase();
                    panel.querySelectorAll('.menu-item').forEach(function (item) {
                        item.hidden = term !== '' && !item.textContent.toLowerCase().includes(term);
                        item.classList.remove('is-active');
                    });
                    moveActive(panel, 1);
                });
            }

            openPanel(panel, trigger, function (keyEvent) {
                if (keyEvent.key === 'ArrowDown' || keyEvent.key === 'ArrowUp') {
                    keyEvent.preventDefault();
                    moveActive(panel, keyEvent.key === 'ArrowDown' ? 1 : -1);
                } else if (keyEvent.key === 'Enter') {
                    const active = panel.querySelector('.menu-item.is-active:not([hidden])');

                    if (active) {
                        keyEvent.preventDefault();
                        choose(Number(active.dataset.index));
                    }
                }
            });

            const selected = panel.querySelector('.menu-item.is-selected');

            if (selected) {
                selected.scrollIntoView({ block: 'nearest' });
            }

            (searchInput || panel).focus({ preventScroll: true });
        });

        trigger.addEventListener('keydown', function (event) {
            if ((event.key === 'ArrowDown' || event.key === ' ') && !(openPopover && openPopover.trigger === trigger)) {
                event.preventDefault();
                trigger.click();
            }
        });
    }

    function isoDate(date) {
        return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
    }

    function parseIso(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');

        return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : null;
    }

    function today() {
        const now = new Date();

        return new Date(now.getFullYear(), now.getMonth(), now.getDate());
    }

    function addDays(date, days) {
        return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
    }

    function friendly(date) {
        const diff = Math.round((date - today()) / 86400000);

        if (diff === 0) {
            return 'Today';
        }

        if (diff === 1) {
            return 'Tomorrow';
        }

        if (diff === -1) {
            return 'Yesterday';
        }

        return SHORT_MONTHS[date.getMonth()] + ' ' + date.getDate() + (date.getFullYear() !== today().getFullYear() ? ', ' + date.getFullYear() : '');
    }

    function enhanceDate(input) {
        if (input.dataset.enhanced || input.hasAttribute('data-native')) {
            return;
        }

        input.dataset.enhanced = '1';
        const trigger = element('button', 'ui-trigger ' + (input.dataset.trigger || 'ui-field'));
        trigger.type = 'button';
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-label', input.getAttribute('aria-label') || 'Choose a date');
        input.classList.add('ui-native');
        input.setAttribute('tabindex', '-1');
        input.setAttribute('aria-hidden', 'true');
        input.type = 'hidden';
        input.insertAdjacentElement('afterend', trigger);

        const placeholder = input.dataset.placeholder || input.getAttribute('placeholder') || 'Set date';

        const render = function () {
            const date = parseIso(input.value);
            trigger.innerHTML = svg('calendar', 13) + '<span class="ui-trigger-text' + (date ? '' : ' is-placeholder') + '">' + escapeText(date ? friendly(date) : placeholder) + '</span>';
        };

        const commit = function (value) {
            if (input.value !== value) {
                input.value = value;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }

            render();
            closePopover(true);
        };

        render();

        trigger.addEventListener('click', function (event) {
            event.stopPropagation();

            if (openPopover && openPopover.trigger === trigger) {
                closePopover(true);
                return;
            }

            const selected = parseIso(input.value);
            let cursor = selected ? new Date(selected.getFullYear(), selected.getMonth(), 1) : new Date(today().getFullYear(), today().getMonth(), 1);
            const panel = element('div', 'menu-panel ui-date-panel');
            panel.setAttribute('role', 'dialog');
            panel.setAttribute('aria-label', 'Choose a date');
            panel.dataset.minWidth = '264';

            const quick = [
                ['Today', today()],
                ['Tomorrow', addDays(today(), 1)],
                ['Next week', addDays(today(), 7)],
                ['In 2 weeks', addDays(today(), 14)],
            ];

            const draw = function () {
                const first = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
                const offset = (first.getDay() + 6) % 7;
                const daysInMonth = new Date(cursor.getFullYear(), cursor.getMonth() + 1, 0).getDate();
                let cells = '';

                for (let blank = 0; blank < offset; blank++) {
                    cells += '<span></span>';
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    const date = new Date(cursor.getFullYear(), cursor.getMonth(), day);
                    const classes = ['ui-day'];

                    if (selected && isoDate(date) === isoDate(selected)) {
                        classes.push('is-selected');
                    }

                    if (isoDate(date) === isoDate(today())) {
                        classes.push('is-today');
                    }

                    cells += '<button type="button" class="' + classes.join(' ') + '" data-date="' + isoDate(date) + '" aria-label="' + MONTHS[date.getMonth()] + ' ' + day + '">' + day + '</button>';
                }

                panel.innerHTML = '<div class="ui-date-quick">'
                    + quick.map(function (entry) {
                        return '<button type="button" class="menu-item" data-date="' + isoDate(entry[1]) + '"><span class="menu-item-label">' + entry[0] + '</span><span class="menu-meta">' + SHORT_MONTHS[entry[1].getMonth()] + ' ' + entry[1].getDate() + '</span></button>';
                    }).join('')
                    + '</div>'
                    + '<div class="ui-date-header"><button type="button" class="icon-button icon-button-sm" data-step="-1" aria-label="Previous month">' + svg('chevron-left', 14) + '</button>'
                    + '<span>' + MONTHS[cursor.getMonth()] + ' ' + cursor.getFullYear() + '</span>'
                    + '<button type="button" class="icon-button icon-button-sm" data-step="1" aria-label="Next month">' + svg('chevron-right', 14) + '</button></div>'
                    + '<div class="ui-date-grid">' + WEEKDAYS.map(function (name) { return '<span class="ui-weekday">' + name + '</span>'; }).join('') + cells + '</div>'
                    + (input.value ? '<div class="menu-footer"><button type="button" class="button button-ghost button-sm" data-clear>Clear date</button></div>' : '');
            };

            draw();

            panel.addEventListener('click', function (clickEvent) {
                clickEvent.stopPropagation();
                const step = clickEvent.target.closest('[data-step]');
                const pick = clickEvent.target.closest('[data-date]');

                if (step) {
                    cursor = new Date(cursor.getFullYear(), cursor.getMonth() + Number(step.dataset.step), 1);
                    draw();
                    place(panel, trigger);
                } else if (pick) {
                    commit(pick.dataset.date);
                } else if (clickEvent.target.closest('[data-clear]')) {
                    commit('');
                }
            });

            openPanel(panel, trigger, function () { });
            const focusTarget = panel.querySelector('.ui-day.is-selected') || panel.querySelector('.menu-item');

            if (focusTarget) {
                focusTarget.focus({ preventScroll: true });
            }
        });
    }

    function labelTableCells(table) {
        const headings = Array.from(table.querySelectorAll('thead th')).map(function (th) { return th.textContent.trim(); });

        table.querySelectorAll('tbody tr').forEach(function (row) {
            Array.from(row.children).forEach(function (cell, index) {
                if (!cell.dataset.label && headings[index]) {
                    cell.dataset.label = headings[index];
                }
            });
        });
    }

    function enhance(root) {
        (root || document).querySelectorAll('.data-table').forEach(labelTableCells);
        (root || document).querySelectorAll('select').forEach(enhanceSelect);
        (root || document).querySelectorAll('input[type="date"]').forEach(enhanceDate);
    }

    document.addEventListener('mousedown', function (event) {
        if (openPopover && !openPopover.panel.contains(event.target) && !openPopover.trigger.contains(event.target)) {
            closePopover(false);
        }
    }, true);

    document.addEventListener('keydown', function (event) {
        if (!openPopover) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            closePopover(true);
            return;
        }

        if (openPopover.panel.contains(document.activeElement) || document.activeElement === openPopover.trigger) {
            openPopover.onKey(event);
        }
    }, true);

    window.addEventListener('resize', function () { closePopover(false); });
    document.addEventListener('scroll', function (event) {
        if (openPopover && !openPopover.panel.contains(event.target)) {
            closePopover(false);
        }
    }, true);

    function confirmDialog(message, confirmLabel) {
        return new Promise(function (resolve) {
            const dialog = element('dialog', 'modal confirm-dialog');
            dialog.innerHTML = '<div class="confirm-dialog-body"><span class="confirm-dialog-icon">' + svg('alert', 18) + '</span><p></p></div>'
                + '<div class="modal-footer"><button type="button" class="button button-ghost" data-answer="no">Cancel</button>'
                + '<button type="button" class="button button-danger" data-answer="yes"></button></div>';
            dialog.querySelector('p').textContent = message;
            dialog.querySelector('[data-answer="yes"]').textContent = confirmLabel || 'Confirm';
            document.body.appendChild(dialog);
            dialog.showModal();
            dialog.querySelector('[data-answer="yes"]').focus();

            const finish = function (answer) {
                dialog.close();
                dialog.remove();
                resolve(answer);
            };

            dialog.addEventListener('click', function (event) {
                const button = event.target.closest('[data-answer]');

                if (button) {
                    finish(button.dataset.answer === 'yes');
                } else if (event.target === dialog) {
                    finish(false);
                }
            });

            dialog.addEventListener('cancel', function (event) {
                event.preventDefault();
                finish(false);
            });
        });
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-confirm]');

        if (!button || button.dataset.confirmed === '1') {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        confirmDialog(button.dataset.confirm, button.dataset.confirmLabel || button.getAttribute('aria-label') || button.textContent.trim() || 'Confirm').then(function (answer) {
            if (!answer) {
                return;
            }

            if (button.form) {
                button.dataset.confirmed = '1';
                button.form.requestSubmit(button.type === 'submit' ? button : undefined);
                delete button.dataset.confirmed;
            } else if (button.href) {
                window.location.href = button.href;
            }
        });
    }, true);

    window.KansoUI = { enhance: enhance, confirm: confirmDialog, close: closePopover };

    enhance(document);
})();
