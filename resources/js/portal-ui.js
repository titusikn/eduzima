import Swal from 'sweetalert2';
import DataTable from 'datatables.net-dt';

window.Swal = Swal;
window.DataTable = DataTable;

const tableInstances = new WeakMap();

function swalTheme() {
    const dark = document.documentElement.classList.contains('dark');

    return {
        background: dark ? '#0f172a' : '#ffffff',
        color: dark ? '#f1f5f9' : '#0f172a',
    };
}

export function portalConfirm(message) {
    const theme = swalTheme();

    return Swal.fire({
        title: 'Please confirm',
        text: message,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#059669',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, continue',
        cancelButtonText: 'Cancel',
        ...theme,
    });
}

export function portalToast(message, type = 'success') {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: type,
        title: message,
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        ...swalTheme(),
    });
}

function patchLivewireConfirm() {
    document.querySelectorAll('[wire\\:confirm]').forEach((el) => {
        if (el._portalConfirmPatched || typeof el.__livewire_confirm !== 'function') {
            return;
        }

        const message = el.getAttribute('wire:confirm') || 'Are you sure?';

        el.__livewire_confirm = (onConfirm, onCancel) => {
            portalConfirm(message).then((result) => {
                if (result.isConfirmed) {
                    onConfirm();
                } else {
                    onCancel();
                }
            });
        };

        el._portalConfirmPatched = true;
    });
}

function columnCount(table) {
    return table.querySelectorAll('thead th').length;
}

/** DataTables requires one <td> per column — colspan placeholder rows break it. */
function isDataTableCompatible(table) {
    const expected = columnCount(table);

    if (expected === 0) {
        return false;
    }

    const rows = table.querySelectorAll('tbody tr');

    if (rows.length === 0) {
        return true;
    }

    return Array.from(rows).every((row) => {
        const cells = row.querySelectorAll('td');

        if (cells.length === 1 && cells[0].colSpan > 1) {
            return false;
        }

        return cells.length === expected;
    });
}

function destroyDataTable(table) {
    const instance = tableInstances.get(table);

    if (instance) {
        instance.destroy();
        tableInstances.delete(table);
    }
}

export function initDataTables() {
    document.querySelectorAll('[data-portal-datatable]').forEach((table) => {
        destroyDataTable(table);

        if (! isDataTableCompatible(table)) {
            return;
        }

        const instance = new DataTable(table, {
            paging: table.dataset.portalDatatablePaging !== 'false',
            pageLength: parseInt(table.dataset.portalDatatablePageLength || '25', 10),
            searching: table.dataset.portalDatatableSearch !== 'false',
            ordering: true,
            info: true,
            order: [],
            language: {
                search: '',
                searchPlaceholder: 'Search…',
                emptyTable: table.dataset.portalDatatableEmpty || 'No data available',
            },
        });

        tableInstances.set(table, instance);
    });
}

function onLivewireUpdated() {
    patchLivewireConfirm();
    initDataTables();
}

export function initPortalUi() {
    patchLivewireConfirm();
    initDataTables();

    document.addEventListener('livewire:navigated', onLivewireUpdated);

    if (typeof Livewire !== 'undefined' && typeof Livewire.hook === 'function') {
        Livewire.hook('morph.updated', onLivewireUpdated);
    }

    window.addEventListener('portal-toast', (event) => {
        portalToast(event.detail?.message ?? 'Done', event.detail?.type ?? 'success');
    });
}
