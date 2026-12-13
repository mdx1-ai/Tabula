(() => {
    'use strict';

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

    // System-first theme with an explicit light/dark override.
    const themeButtons = $$('[data-theme-toggle]');
    const themeIcons = {
        system: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
        light: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>',
        dark: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/></svg>'
    };
    const themeLabels = { system: '跟随系统', light: '浅色模式', dark: '深色模式' };
    let themeMode = 'system';
    try {
        const saved = localStorage.getItem('tabula-theme');
        if (saved === 'light' || saved === 'dark') themeMode = saved;
    } catch (_) {}

    function paintThemeButtons() {
        themeButtons.forEach(button => {
            const label = $('span', button);
            const icon = $('svg', button);
            if (label) label.textContent = themeLabels[themeMode];
            if (icon) icon.outerHTML = themeIcons[themeMode];
            button.dataset.themeMode = themeMode;
            button.setAttribute('aria-label', `当前：${themeLabels[themeMode]}，点击切换外观`);
        });
    }
    paintThemeButtons();
    themeButtons.forEach(button => button.addEventListener('click', () => {
        themeMode = themeMode === 'system' ? 'light' : (themeMode === 'light' ? 'dark' : 'system');
        if (themeMode === 'system') {
            document.documentElement.removeAttribute('data-theme');
        } else {
            document.documentElement.dataset.theme = themeMode;
        }
        try {
            if (themeMode === 'system') localStorage.removeItem('tabula-theme');
            else localStorage.setItem('tabula-theme', themeMode);
        } catch (_) {}
        paintThemeButtons();
    }));

    // Off-canvas navigation on small screens.
    const openSidebar = () => document.body.classList.add('sidebar-open');
    const closeSidebar = () => document.body.classList.remove('sidebar-open');
    $$('[data-sidebar-open]').forEach(button => button.addEventListener('click', openSidebar));
    $$('[data-sidebar-close]').forEach(button => button.addEventListener('click', closeSidebar));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeSidebar();
    });

    // Native dialogs and password visibility.
    $$('[data-dialog-open]').forEach(button => button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.dialogOpen);
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
    }));
    $$('[data-dialog-close]').forEach(button => button.addEventListener('click', () => {
        const dialog = button.closest('dialog');
        if (dialog) dialog.close('cancel');
    }));
    $$('dialog').forEach(dialog => dialog.addEventListener('click', event => {
        if (event.target === dialog) {
            const rect = dialog.getBoundingClientRect();
            const inside = event.clientX >= rect.left && event.clientX <= rect.right && event.clientY >= rect.top && event.clientY <= rect.bottom;
            if (!inside) dialog.close('cancel');
        }
    }));
    $$('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
        const input = $('[data-password]', button.closest('.password-wrap'));
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
        button.setAttribute('aria-label', input.type === 'password' ? '显示密码' : '隐藏密码');
    }));

    // A single, consistent confirmation step for all destructive forms.
    const confirmDialog = $('#confirm-dialog');
    let pendingForm = null;
    let pendingSubmitter = null;
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm]') || form.dataset.confirmed === 'yes') return;
        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter;
        const message = $('#confirm-message');
        if (message) message.textContent = form.dataset.confirm || '此操作无法撤销，请确认。';
        if (confirmDialog instanceof HTMLDialogElement) confirmDialog.showModal();
        else if (window.confirm(form.dataset.confirm)) {
            const confirmation = $('input[name="confirmation"]', form);
            if (confirmation) confirmation.value = 'yes';
            form.dataset.confirmed = 'yes';
            form.requestSubmit(event.submitter);
        }
    });
    if (confirmDialog) {
        confirmDialog.addEventListener('close', () => {
            if (confirmDialog.returnValue !== 'confirm' || !pendingForm) {
                pendingForm = null;
                pendingSubmitter = null;
                return;
            }
            const form = pendingForm;
            const submitter = pendingSubmitter;
            const confirmation = $('input[name="confirmation"]', form);
            if (confirmation) confirmation.value = 'yes';
            form.dataset.confirmed = 'yes';
            pendingForm = null;
            pendingSubmitter = null;
            form.requestSubmit(submitter);
            delete form.dataset.confirmed;
        });
    }

    $$('[data-dismiss]').forEach(button => button.addEventListener('click', () => button.closest('.toast')?.remove()));
    $$('.toast:not(.toast-error)').forEach(toast => window.setTimeout(() => toast.remove(), 6500));
    $$('[data-auto-submit]').forEach(input => input.addEventListener('change', () => input.form?.requestSubmit()));
    $$('[data-toggle-target]').forEach(button => button.addEventListener('click', () => {
        const target = document.getElementById(button.dataset.toggleTarget);
        if (target) target.hidden = !target.hidden;
    }));

    // Browse-page row selection.
    const selectAll = $('[data-select-all]');
    const rowSelects = $$('[data-row-select]');
    const selectionCount = $('[data-selection-count]');
    const bulkDelete = $('[data-bulk-delete]');
    function updateSelection() {
        const selected = rowSelects.filter(input => input.checked).length;
        if (selectionCount) selectionCount.textContent = selected ? `已选择 ${selected} 条记录` : '未选择记录';
        if (bulkDelete) bulkDelete.disabled = selected === 0;
        if (selectAll) {
            selectAll.checked = rowSelects.length > 0 && selected === rowSelects.length;
            selectAll.indeterminate = selected > 0 && selected < rowSelects.length;
        }
    }
    selectAll?.addEventListener('change', () => {
        rowSelects.forEach(input => { input.checked = selectAll.checked; });
        updateSelection();
    });
    rowSelects.forEach(input => input.addEventListener('change', updateSelection));
    updateSelection();

    // Dynamic CREATE TABLE field builder.
    const builder = $('[data-field-builder]');
    const fieldTemplate = $('#field-row-template');
    let nextFieldIndex = builder ? $$('[data-field-row]', builder).length : 0;
    function updateFieldCount() {
        const count = builder ? $$('[data-field-row]', builder).length : 0;
        $$('[data-field-count]').forEach(element => { element.textContent = String(count); });
    }
    $$('[data-add-field]').forEach(button => button.addEventListener('click', () => {
        if (!builder || !fieldTemplate) return;
        const html = fieldTemplate.innerHTML.replaceAll('__INDEX__', String(nextFieldIndex++));
        builder.insertAdjacentHTML('beforeend', html);
        updateFieldCount();
        const rows = $$('[data-field-row]', builder);
        rows.at(-1)?.querySelector('input[name*="[name]"]')?.focus();
    }));
    builder?.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-field]');
        if (!button) return;
        const rows = $$('[data-field-row]', builder);
        if (rows.length <= 1) {
            window.alert('数据表至少需要一个字段。');
            return;
        }
        button.closest('[data-field-row]')?.remove();
        updateFieldCount();
    });

    function syncDefaultControl(select) {
        const row = select.closest('.field-builder-row, .form-grid');
        const input = row?.querySelector('input[name$="[default]"]');
        if (!input) return;
        const needsValue = select.value === 'value' || select.value === 'expression';
        input.disabled = !needsValue;
        input.placeholder = select.value === 'expression' ? 'CURRENT_TIMESTAMP' : '默认值';
    }
    $$('[data-default-kind]').forEach(select => {
        syncDefaultControl(select);
        select.addEventListener('change', () => syncDefaultControl(select));
    });
    $$('[data-field-type]').forEach(select => select.addEventListener('change', () => {
        const container = select.closest('.field-builder-row, .form-grid');
        const length = container?.querySelector('input[name$="[length]"]');
        if (!length) return;
        length.placeholder = ['ENUM', 'SET'].includes(select.value) ? 'active,disabled' : (select.value === 'DECIMAL' ? '10,2' : '255');
    }));
    const positionSelect = $('[data-position-select]');
    positionSelect?.addEventListener('change', () => {
        const after = $('[data-after-field]');
        if (after) after.hidden = positionSelect.value !== 'AFTER';
    });

    // Explicit value / NULL / DEFAULT semantics for record editing.
    $$('[data-value-mode]').forEach(select => {
        const sync = () => {
            const group = select.closest('.record-input-group');
            const input = $('[data-value-input]', group);
            if (input) input.disabled = !['value', 'hex'].includes(select.value);
        };
        select.addEventListener('change', sync);
        sync();
    });

    // File selection labels and drag/drop affordance.
    $$('[data-file-input]').forEach(input => {
        const zone = input.closest('.upload-zone');
        const name = $('[data-file-name]', zone);
        input.addEventListener('change', () => {
            if (name && input.files?.[0]) name.textContent = `${input.files[0].name} · ${(input.files[0].size / 1024).toFixed(1)} KB`;
        });
        if (!zone) return;
        ['dragenter', 'dragover'].forEach(type => zone.addEventListener(type, event => {
            event.preventDefault();
            zone.classList.add('dragging');
        }));
        ['dragleave', 'drop'].forEach(type => zone.addEventListener(type, event => {
            event.preventDefault();
            zone.classList.remove('dragging');
        }));
        zone.addEventListener('drop', event => {
            if (event.dataTransfer?.files?.length) {
                input.files = event.dataTransfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });

    // SQL editor: line numbers, stats, snippets, tab key and Ctrl/Cmd+Enter.
    const sqlEditor = $('[data-sql-editor]');
    const lineNumbers = $('[data-line-numbers]');
    const sqlStats = $('[data-sql-stats]');
    function syncSqlEditor() {
        if (!sqlEditor) return;
        const lines = sqlEditor.value.split('\n').length;
        if (lineNumbers) lineNumbers.textContent = Array.from({ length: lines }, (_, i) => i + 1).join('\n');
        if (sqlStats) sqlStats.textContent = `${sqlEditor.value.length.toLocaleString()} 字符 · ${lines} 行`;
    }
    sqlEditor?.addEventListener('input', syncSqlEditor);
    sqlEditor?.addEventListener('scroll', () => {
        if (lineNumbers) lineNumbers.scrollTop = sqlEditor.scrollTop;
    });
    sqlEditor?.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            event.preventDefault();
            sqlEditor.form?.requestSubmit();
            return;
        }
        if (event.key === 'Tab') {
            event.preventDefault();
            const start = sqlEditor.selectionStart;
            const end = sqlEditor.selectionEnd;
            sqlEditor.setRangeText('    ', start, end, 'end');
            syncSqlEditor();
        }
    });
    syncSqlEditor();
    $$('[data-sql-snippet]').forEach(button => button.addEventListener('click', () => {
        if (!sqlEditor) return;
        sqlEditor.value = button.dataset.sqlSnippet;
        syncSqlEditor();
        sqlEditor.focus();
        sqlEditor.setSelectionRange(sqlEditor.value.length, sqlEditor.value.length);
    }));
    $('[data-format-sql]')?.addEventListener('click', () => {
        if (!sqlEditor) return;
        const keywords = ['SELECT', 'FROM', 'WHERE', 'GROUP BY', 'HAVING', 'ORDER BY', 'LIMIT', 'LEFT JOIN', 'RIGHT JOIN', 'INNER JOIN', 'JOIN', 'SET', 'VALUES'];
        let formatted = sqlEditor.value.trim();
        keywords.forEach(keyword => {
            formatted = formatted.replace(new RegExp(`\\s+${keyword.replace(' ', '\\s+')}\\s+`, 'gi'), `\n${keyword} `);
        });
        sqlEditor.value = formatted.replace(/^\n/, '').replace(/,\s*/g, ',\n  ');
        syncSqlEditor();
    });

    async function copyText(text, button) {
        try {
            if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(text);
            else {
                const area = document.createElement('textarea');
                area.value = text;
                area.className = 'clipboard-helper';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            }
            const original = button.innerHTML;
            button.textContent = '已复制';
            window.setTimeout(() => { button.innerHTML = original; }, 1400);
        } catch (_) {
            window.alert('浏览器未允许剪贴板访问，请手动选择结果复制。');
        }
    }
    $$('[data-copy-result]').forEach(button => button.addEventListener('click', () => {
        const table = $('table', button.closest('.result-panel'));
        if (!table) return;
        const text = $$('tr', table).map(row => $$('th,td', row).map(cell => cell.innerText.trim()).join('\t')).join('\n');
        copyText(text, button);
    }));

    // Export form dependencies.
    const exportFormat = $('[data-export-format]');
    function syncExportOptions() {
        if (!exportFormat) return;
        const scope = $('input[name="scope"]:checked')?.value;
        const csvOption = $('option[value="csv"]', exportFormat);
        if (csvOption) csvOption.disabled = scope !== 'table';
        if (scope !== 'table' && exportFormat.value === 'csv') exportFormat.value = 'sql';
        const sqlOptions = $('[data-sql-options]');
        const csvOptions = $('[data-csv-options]');
        if (sqlOptions) sqlOptions.hidden = exportFormat.value !== 'sql';
        if (csvOptions) csvOptions.hidden = exportFormat.value !== 'csv';
    }
    exportFormat?.addEventListener('change', syncExportOptions);
    $$('input[name="scope"]').forEach(input => input.addEventListener('change', syncExportOptions));
    syncExportOptions();
})();
