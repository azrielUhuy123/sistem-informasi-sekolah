import { Dropdown, Modal } from 'bootstrap';

function storageKey(tableId) {
    return `sinergi-mj:table-columns:${tableId}`;
}

function getColumnKeys(toggle) {
    return [...new Set(
        [...toggle.querySelectorAll('[data-dt-column]')]
            .map((checkbox) => checkbox.dataset.dtColumn)
            .filter(Boolean)
    )];
}

function applyColumnState(tableId, state) {
    const table = document.getElementById(tableId);
    if (!table) return;

    table.querySelectorAll('col[data-dt-column]').forEach((columnElement) => {
        const column = columnElement.dataset.dtColumn;
        columnElement.style.display = state[column] === false ? 'none' : '';
    });

    table.querySelectorAll('[data-dt-column]').forEach((element) => {
        const column = element.dataset.dtColumn;
        element.style.display = state[column] === false ? 'none' : '';
    });

    document.querySelectorAll('[data-dt-column-toggle]').forEach((toggle) => {
        if (toggle.dataset.dtTableId !== tableId) return;
        toggle.querySelectorAll('[data-dt-column]').forEach((checkbox) => {
            checkbox.checked = state[checkbox.dataset.dtColumn] !== false;
        });
    });

    const headerCells = table.tHead?.rows[0]?.cells;
    if (headerCells && headerCells.length > 0) {
        const visibleCount = [...headerCells].filter((cell) => {
            const col = cell.dataset.dtColumn;
            return !col || state[col] !== false;
        }).length;

        table.querySelectorAll('tbody tr.dt-empty-row td').forEach((td) => {
            td.colSpan = Math.max(1, visibleCount);
        });
    }
}

function writeColumnState(tableId, state) {
    try {
        localStorage.setItem(storageKey(tableId), JSON.stringify(state));
    } catch {
        console.warn(`Table column preferences could not be saved for "${tableId}".`);
    }
}

function readColumnState(tableId, columnKeys) {
    let stored;
    try {
        stored = JSON.parse(localStorage.getItem(storageKey(tableId)) || '{}');
    } catch {
        console.warn(`Table column preferences could not be read for "${tableId}".`);
        return {};
    }

    if (!stored || typeof stored !== 'object' || Array.isArray(stored)) {
        console.warn(`Invalid table column preferences were ignored for "${tableId}".`);
        return {};
    }

    const state = {};
    columnKeys.forEach((key) => {
        if (typeof stored[key] === 'boolean') state[key] = stored[key];
    });

    const allHidden = columnKeys.length > 0 && columnKeys.every((key) => state[key] === false);
    if (allHidden) {
        writeColumnState(tableId, {});
        return {};
    }

    if (Object.keys(stored).length !== Object.keys(state).length) {
        writeColumnState(tableId, state);
    }

    return state;
}

function initColumnToggle(toggle) {
    const tableId = toggle.dataset.dtTableId;
    const dropdownToggle = toggle.querySelector('[data-bs-toggle="dropdown"]');
    if (!tableId || !dropdownToggle) return;

    const columnKeys = getColumnKeys(toggle);
    const state = readColumnState(tableId, columnKeys);
    applyColumnState(tableId, state);

    const checkboxes = [...toggle.querySelectorAll('[data-dt-column]')];
    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            const checkedCount = checkboxes.filter((item) => item.checked).length;
            if (checkedCount === 0) {
                checkbox.checked = true;
            }
        });
    });

    toggle.querySelector('[data-dt-columns-apply]')?.addEventListener('click', () => {
        const nextState = {};

        columnKeys.forEach((key) => {
            const checkbox = checkboxes.find((item) => item.dataset.dtColumn === key);
            nextState[key] = checkbox ? checkbox.checked : true;
        });

        if (columnKeys.length > 0 && columnKeys.every((key) => nextState[key] === false)) {
            const fallbackCheckbox = checkboxes.find((item) => !item.disabled) || checkboxes[0];
            if (fallbackCheckbox) {
                fallbackCheckbox.checked = true;
                nextState[fallbackCheckbox.dataset.dtColumn] = true;
            }
        }

        writeColumnState(tableId, nextState);
        applyColumnState(tableId, nextState);
        Dropdown.getOrCreateInstance(dropdownToggle).hide();
    });

    toggle.querySelector('[data-dt-columns-reset]')?.addEventListener('click', () => {
        try {
            localStorage.removeItem(storageKey(tableId));
        } catch {
            console.warn(`Table column preferences could not be reset for "${tableId}".`);
        }
        const resetState = {};
        toggle.querySelectorAll('[data-dt-column]').forEach((checkbox) => {
            checkbox.checked = true;
        });
        applyColumnState(tableId, resetState);
        Dropdown.getOrCreateInstance(dropdownToggle).hide();
    });
}

function getFilterValuesMap(form) {
    const map = new Map();
    if (!form) return map;

    form.querySelectorAll('[data-dt-filter-values]').forEach((container) => {
        const name = container.dataset.dtFilterValues;
        if (!name) return;
        const values = [...container.querySelectorAll('input[type="hidden"]')].map((input) => input.value);
        map.set(name, values);
    });

    return map;
}

function syncFilterOptions(dropdown) {
    const form = dropdown.closest('form');
    const valuesMap = getFilterValuesMap(form);
    const defaultName = [...valuesMap.keys()][0];

    dropdown.querySelectorAll('[data-dt-filter-option]').forEach((checkbox) => {
        const filterName = checkbox.dataset.dtFilterName || defaultName;
        const selectedValues = valuesMap.get(filterName) || [];
        checkbox.checked = selectedValues.includes(checkbox.value);
    });
}

function applyLocalSearch(input) {
    const keyword = input.value.trim().toLowerCase();
    const card = input.closest('.dt-card');
    const targetTableId = input.dataset.dtTableId;
    const table = (targetTableId && document.getElementById(targetTableId)) || card?.querySelector('table');
    if (!table) return;

    const tbody = table.tBodies[0];
    if (!tbody) return;

    [...tbody.querySelectorAll('tr')].forEach((row) => {
        if (row.classList.contains('dt-empty-row')) return;
        const matches = keyword === '' || row.textContent.toLowerCase().includes(keyword);
        row.style.display = matches ? '' : 'none';
    });

    if (!card) return;

    let chips = card.querySelector(':scope > .dt-filter-chips[data-dt-local-chips]');
    if (!chips) {
        chips = document.createElement('div');
        chips.className = 'dt-filter-chips';
        chips.setAttribute('role', 'group');
        chips.setAttribute('aria-label', 'Filter aktif');
        chips.dataset.dtLocalChips = '';
        const toolbarSlot = card.querySelector('.dt-card-toolbar');
        toolbarSlot?.insertAdjacentElement('afterend', chips);
    }

    chips.replaceChildren();
    if (keyword !== '') {
        const chip = document.createElement('span');
        chip.className = 'dt-filter-chip';
        const chipLabel = document.createElement('span');
        chipLabel.textContent = `Search: ${input.value.trim()}`;
        chip.appendChild(chipLabel);

        const remove = document.createElement('a');
        remove.href = '#';
        remove.setAttribute('aria-label', 'Hapus Search');
        remove.innerHTML = '<i class="bi bi-x" aria-hidden="true"></i>';
        remove.addEventListener('click', (removeEvent) => {
            removeEvent.preventDefault();
            input.value = '';
            applyLocalSearch(input);
        });
        chip.appendChild(remove);
        chips.appendChild(chip);

        const clearAll = document.createElement('a');
        clearAll.href = '#';
        clearAll.className = 'dt-filter-chips__clear';
        clearAll.textContent = 'Hapus semua';
        clearAll.addEventListener('click', (clearEvent) => {
            clearEvent.preventDefault();
            input.value = '';
            applyLocalSearch(input);
        });
        chips.appendChild(clearAll);
    }
}

function initLocalSearch(input) {
    input.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        applyLocalSearch(input);
    });
}

function initFilterDropdown(dropdown) {
    const toggle = dropdown.querySelector('[data-bs-toggle="dropdown"]');
    const form = dropdown.closest('form');
    const valuesContainers = form ? [...form.querySelectorAll('[data-dt-filter-values]')] : [];
    if (!toggle || !form || valuesContainers.length === 0) return;

    dropdown.addEventListener('show.bs.dropdown', () => syncFilterOptions(dropdown));
    dropdown.addEventListener('hidden.bs.dropdown', () => syncFilterOptions(dropdown));

    dropdown.querySelector('[data-dt-filter-reset]')?.addEventListener('click', () => {
        dropdown.querySelectorAll('[data-dt-filter-option]').forEach((checkbox) => {
            checkbox.checked = false;
        });
    });

    dropdown.querySelector('[data-dt-filter-apply]')?.addEventListener('click', () => {
        const groupedSelected = new Map();

        dropdown.querySelectorAll('[data-dt-filter-option]').forEach((checkbox) => {
            const filterName = checkbox.dataset.dtFilterName || valuesContainers[0]?.dataset.dtFilterValues;
            if (filterName && !groupedSelected.has(filterName)) {
                groupedSelected.set(filterName, []);
            }
        });

        dropdown.querySelectorAll('[data-dt-filter-option]:checked').forEach((checkbox) => {
            const filterName = checkbox.dataset.dtFilterName || valuesContainers[0]?.dataset.dtFilterValues;
            if (!filterName) return;
            groupedSelected.get(filterName).push(checkbox.value);
        });

        valuesContainers.forEach((container) => {
            const filterName = container.dataset.dtFilterValues;
            if (!filterName || !groupedSelected.has(filterName)) return;

            container.querySelectorAll('input').forEach((input) => input.remove());
            groupedSelected.get(filterName).forEach((value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `${filterName}[]`;
                input.value = value;
                container.appendChild(input);
            });
        });

        const searchInput = form.querySelector('[data-dt-global-search]');
        const appliedSearch = form.querySelector('[data-dt-applied-search]');
        if (searchInput && appliedSearch) {
            searchInput.disabled = true;
            if (appliedSearch.value !== '') appliedSearch.name = searchInput.name;
        }

        Dropdown.getOrCreateInstance(toggle).hide();
        form.requestSubmit();
    });
}

function initConfirmationModal() {
    const modalElement = document.querySelector('[data-dt-confirm-modal]');
    if (!modalElement) return;

    const modal = Modal.getOrCreateInstance(modalElement);
    const title = modalElement.querySelector('[data-dt-confirm-title]');
    const message = modalElement.querySelector('[data-dt-confirm-message]');
    const confirmButton = modalElement.querySelector('[data-dt-confirm-submit]');
    let pendingForm = null;

    document.querySelectorAll('form[data-dt-confirm], form[data-dt-bulk-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.dtConfirmed === 'true') {
                delete form.dataset.dtConfirmed;
                return;
            }

            const action = form.querySelector('[data-dt-bulk-action]')?.value;
            const isBulkDeactivation = form.matches('[data-dt-bulk-form]') && action === 'nonaktifkan';
            const confirmationMessage = form.dataset.dtConfirmMessage
                || (isBulkDeactivation
                    ? 'Siswa yang dipilih akan dinonaktifkan. Tindakan ini dapat dibatalkan dengan mengaktifkan kembali siswa.'
                    : '');

            if (!confirmationMessage) return;

            event.preventDefault();
            pendingForm = form;
            if (title) {
                title.textContent = form.dataset.dtConfirmTitle
                    || (isBulkDeactivation ? 'Nonaktifkan siswa terpilih?' : 'Konfirmasi tindakan');
            }
            if (message) message.textContent = confirmationMessage;
            modal.show();
        });
    });

    confirmButton?.addEventListener('click', () => {
        if (!pendingForm) return;

        const form = pendingForm;
        pendingForm = null;
        modal.hide();
        form.dataset.dtConfirmed = 'true';
        form.requestSubmit();
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        pendingForm = null;
    });
}

function initBulkScope(scope) {
    const selectAll = scope.querySelector('[data-dt-select-all]');
    const rowCheckboxes = [...scope.querySelectorAll('[data-dt-row-select]')];
    const countElements = [...scope.querySelectorAll('[data-dt-selected-count]')];
    const submitButton = scope.querySelector('[data-dt-bulk-submit]');
    const actionSelect = scope.querySelector('[data-dt-bulk-action]');
    const actionDropdownToggle = scope.querySelector('[data-dt-bulk-action-toggle]');
    const chipsContainer = scope.querySelector('[data-dt-selection-chips]');
    const selectionPanel = scope.querySelector('[data-dt-selection-panel]');
    const reviewButton = scope.querySelector('[data-dt-selection-review-trigger]');
    const clearButton = scope.querySelector('[data-dt-selection-clear]');
    const maxChips = Math.max(1, Number.parseInt(chipsContainer?.dataset.dtChipsMax || '5', 10) || 5);
    const form = scope.matches('form')
        ? scope
        : (scope.querySelector('form[data-dt-bulk-form]') || scope.closest('form'));
    const persistent = scope.dataset.dtBulkPersist === 'true';
    const key = scope.dataset.dtBulkStorageKey;
    const selected = new Map();
    let lastSelectedIndex = null;

    const clearStoredSelection = () => {
        if (!persistent || !key) return;
        try {
            sessionStorage.removeItem(key);
        } catch (error) {
            console.warn(`Student selection could not be cleared for "${key}".`, error);
        }
    };

    const readStoredSelection = () => {
        if (!persistent) return;
        if (!key) {
            console.warn('Persistent table selection is enabled without a storage key.');
            return;
        }

        try {
            const raw = sessionStorage.getItem(key);
            if (!raw) return;
            const stored = JSON.parse(raw);
            if (!stored || typeof stored !== 'object' || Array.isArray(stored)) {
                console.warn(`Invalid student selection was ignored for "${key}".`);
                clearStoredSelection();
                return;
            }

            Object.values(stored).forEach((record) => {
                if (!record || record.id === undefined || record.id === null) return;
                const id = String(record.id);
                selected.set(id, {
                    id,
                    nis: String(record.nis || ''),
                    nama: String(record.nama || ''),
                    rombel: String(record.rombel || ''),
                    angkatan: String(record.angkatan || ''),
                    status: String(record.status || ''),
                });
            });
        } catch (error) {
            console.warn(`Student selection could not be read for "${key}".`, error);
            clearStoredSelection();
        }
    };

    const persistSelection = () => {
        if (!persistent || !key) return;
        try {
            sessionStorage.setItem(key, JSON.stringify(Object.fromEntries(selected)));
        } catch (error) {
            console.warn(`Student selection could not be saved for "${key}".`, error);
        }
    };

    const readRowRecord = (checkbox) => ({
        id: String(checkbox.value),
        nis: checkbox.dataset.dtNis || '',
        nama: checkbox.dataset.dtNama || checkbox.dataset.dtLabel || '',
        rombel: checkbox.dataset.dtRombel || '',
        angkatan: checkbox.dataset.dtAngkatan || '',
        status: checkbox.dataset.dtStatus || '',
    });

    if (persistent) {
        const navigation = performance.getEntriesByType?.('navigation')?.[0];
        if (navigation?.type === 'reload' || scope.dataset.dtBulkClearOnSuccess === 'true') {
            clearStoredSelection();
        } else {
            readStoredSelection();
        }
    } else {
        rowCheckboxes.forEach((checkbox) => {
            if (checkbox.checked) selected.set(String(checkbox.value), readRowRecord(checkbox));
        });
    }

    rowCheckboxes.forEach((checkbox) => {
        checkbox.checked = selected.has(String(checkbox.value));
    });

    const renderReviewTable = () => {
        const modal = document.querySelector('[data-dt-selection-review]');
        const rowsContainer = modal?.querySelector('[data-dt-review-rows]');
        if (!modal || !rowsContainer) return;

        const search = (modal.querySelector('[data-dt-review-search]')?.value || '').trim().toLowerCase();
        const records = [...selected.values()].filter((record) => (
            `${record.nama} ${record.nis}`.toLowerCase().includes(search)
        ));
        const count = modal.querySelector('[data-dt-review-count]');
        if (count) count.textContent = `${selected.size} siswa`;

        const fragment = document.createDocumentFragment();
        if (records.length === 0) {
            const emptyRow = document.createElement('tr');
            const emptyCell = document.createElement('td');
            emptyCell.colSpan = 6;
            emptyCell.className = 'text-center text-muted py-4';
            emptyCell.textContent = selected.size === 0
                ? 'Belum ada siswa yang dipilih.'
                : 'Tidak ada siswa terpilih yang cocok dengan pencarian.';
            emptyRow.appendChild(emptyCell);
            fragment.appendChild(emptyRow);
        } else {
            records.forEach((record) => {
                const row = document.createElement('tr');
                const selectorCell = document.createElement('td');
                selectorCell.className = 'text-center';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.className = 'form-check-input';
                checkbox.checked = true;
                checkbox.value = record.id;
                checkbox.setAttribute('aria-label', `Hapus ${record.nama} dari pilihan`);
                selectorCell.appendChild(checkbox);
                row.appendChild(selectorCell);

                [record.nis, record.nama, record.rombel, record.angkatan].forEach((value) => {
                    const cell = document.createElement('td');
                    cell.textContent = value || '-';
                    row.appendChild(cell);
                });

                const statusCell = document.createElement('td');
                const statusBadge = document.createElement('span');
                const active = record.status.toLowerCase() === 'aktif';
                statusBadge.className = `badge ${active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'}`;
                statusBadge.textContent = record.status || '-';
                statusCell.appendChild(statusBadge);
                row.appendChild(statusCell);

                checkbox.addEventListener('change', () => {
                    if (checkbox.checked) return;

                    const currentIndex = records.findIndex((item) => item.id === record.id);
                    selected.delete(record.id);
                    persistSelection();
                    syncBulkState();

                    const nextCheckbox = rowsContainer.querySelectorAll('input[type="checkbox"]')[
                        Math.min(currentIndex, rowsContainer.querySelectorAll('input[type="checkbox"]').length - 1)
                    ];
                    (nextCheckbox || modal.querySelector('[data-dt-review-search]'))?.focus();
                });

                fragment.appendChild(row);
            });
        }

        rowsContainer.replaceChildren(fragment);
    };

    const renderSelectionChips = () => {
        if (!chipsContainer) return;

        chipsContainer.replaceChildren();
        const fragment = document.createDocumentFragment();
        [...selected.values()].slice(0, maxChips).forEach((record, index) => {
            const chip = document.createElement('span');
            chip.className = 'dt-selection-chip';
            chip.dataset.dtSelectionId = record.id;
            chip.title = record.nama || record.nis || record.id;

            const label = document.createElement('span');
            label.textContent = record.nama || record.nis || `Siswa ${record.id}`;
            chip.appendChild(label);

            chip.addEventListener('mouseenter', () => {
                const checkbox = rowCheckboxes.find((item) => String(item.value) === record.id);
                checkbox?.closest('tr')?.classList.add('dt-row--peek');
            });
            chip.addEventListener('mouseleave', () => {
                const checkbox = rowCheckboxes.find((item) => String(item.value) === record.id);
                checkbox?.closest('tr')?.classList.remove('dt-row--peek');
            });

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = '×';
            removeButton.setAttribute('aria-label', `Batalkan pilihan ${record.nama || record.nis || record.id}`);
            removeButton.title = `Batalkan pilihan ${record.nama || record.nis || record.id}`;
            removeButton.addEventListener('click', () => {
                const buttons = [...chipsContainer.querySelectorAll('.dt-selection-chip > button')];
                const nextIndex = Math.min(index, buttons.length - 2);
                selected.delete(record.id);
                const checkbox = rowCheckboxes.find((item) => String(item.value) === record.id);
                if (checkbox) checkbox.checked = false;
                persistSelection();
                syncBulkState();

                const nextButton = chipsContainer.querySelectorAll('.dt-selection-chip > button')[nextIndex];
                (nextButton || reviewButton || clearButton)?.focus();
            });
            chip.appendChild(removeButton);
            fragment.appendChild(chip);
        });
        chipsContainer.appendChild(fragment);

        if (reviewButton) {
            const hiddenCount = Math.max(0, selected.size - maxChips);
            reviewButton.textContent = hiddenCount > 0
                ? `Lihat semua (+${hiddenCount})`
                : 'Lihat semua';
        }
    };

    const syncBulkState = () => {
        rowCheckboxes.forEach((checkbox) => {
            const id = String(checkbox.value);
            checkbox.checked = selected.has(id);
            const row = checkbox.closest('tr');
            if (row) {
                row.classList.toggle('is-selected', checkbox.checked);
                row.setAttribute('aria-selected', checkbox.checked ? 'true' : 'false');
            }
        });

        const selectedCount = selected.size;
        const pageSelectedCount = rowCheckboxes.filter((checkbox) => selected.has(String(checkbox.value))).length;
        countElements.forEach((element) => {
            element.textContent = String(selectedCount);
        });

        if (selectionPanel) selectionPanel.hidden = selectedCount === 0;
        if (submitButton) {
            submitButton.disabled = selectedCount === 0 || !actionSelect?.value;
        }
        if (selectAll) {
            selectAll.checked = rowCheckboxes.length > 0 && pageSelectedCount === rowCheckboxes.length;
            selectAll.indeterminate = pageSelectedCount > 0 && pageSelectedCount < rowCheckboxes.length;
        }

        renderSelectionChips();
        renderReviewTable();
    };

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            rowCheckboxes.forEach((checkbox) => {
                const id = String(checkbox.value);
                if (selectAll.checked) {
                    selected.set(id, readRowRecord(checkbox));
                } else {
                    selected.delete(id);
                }
            });
            persistSelection();
            syncBulkState();
        });
    }

    rowCheckboxes.forEach((checkbox, index) => {
        checkbox.addEventListener('click', (event) => {
            if (event.shiftKey && lastSelectedIndex !== null) {
                event.preventDefault();
                const checked = !checkbox.checked;
                const start = Math.min(lastSelectedIndex, index);
                const end = Math.max(lastSelectedIndex, index);
                for (let current = start; current <= end; current += 1) {
                    const target = rowCheckboxes[current];
                    target.checked = checked;
                    if (checked) {
                        selected.set(String(target.value), readRowRecord(target));
                    } else {
                        selected.delete(String(target.value));
                    }
                }
                lastSelectedIndex = index;
                persistSelection();
                syncBulkState();
            } else {
                lastSelectedIndex = index;
            }
        });

        checkbox.addEventListener('change', () => {
            const id = String(checkbox.value);
            if (checkbox.checked) {
                selected.set(id, readRowRecord(checkbox));
            } else {
                selected.delete(id);
            }
            persistSelection();
            syncBulkState();
        });
    });

    scope.querySelectorAll('[data-dt-bulk-action-option]').forEach((option) => {
        option.addEventListener('click', () => {
            if (!actionSelect) return;
            actionSelect.value = option.dataset.dtBulkActionOption || '';
            if (actionDropdownToggle) {
                actionDropdownToggle.textContent = option.textContent.trim();
                Dropdown.getOrCreateInstance(actionDropdownToggle).hide();
            }
            actionSelect.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    actionSelect?.addEventListener('change', syncBulkState);

    clearButton?.addEventListener('click', () => {
        selected.clear();
        rowCheckboxes.forEach((checkbox) => {
            checkbox.checked = false;
            checkbox.closest('tr')?.classList.remove('dt-row--peek');
        });
        clearStoredSelection();
        syncBulkState();
    });

    document.querySelector('[data-dt-review-search]')?.addEventListener('input', renderReviewTable);

    if (form) {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            if (selected.size === 0 || (actionSelect && !actionSelect.value)) {
                event.preventDefault();
                return;
            }

            form.querySelectorAll('[data-dt-bulk-injected]').forEach((input) => input.remove());
            selected.forEach((record) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = record.id;
                input.dataset.dtBulkInjected = '';
                form.appendChild(input);
            });

            clearStoredSelection();
            selected.clear();
            rowCheckboxes.forEach((checkbox) => {
                checkbox.checked = false;
            });
            syncBulkState();
        });
    }

    syncBulkState();
}

document.addEventListener('DOMContentLoaded', () => {
    initConfirmationModal();
    document.querySelectorAll('[data-dt-column-toggle]').forEach(initColumnToggle);
    document.querySelectorAll('[data-dt-filter-dropdown]').forEach(initFilterDropdown);
    document.querySelectorAll('[data-dt-bulk-scope]').forEach(initBulkScope);

    document.querySelectorAll('[data-dt-global-search]').forEach((input) => {
        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter') return;

            event.preventDefault();
            input.form?.requestSubmit();
        });
    });

    document.querySelectorAll('[data-dt-local-search]').forEach(initLocalSearch);
});
