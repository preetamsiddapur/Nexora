// Toggle password visibility (eye icon)
function togglePassword(inputId, el) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        el.textContent = 'Hide';
    } else {
        input.type = 'password';
        el.textContent = 'Show';
    }
}

// Modal open/close
function openModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.add('show');
}
function closeModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('show');
}

// Simple client-side table search filter
function filterTable(inputEl, tableId) {
    const filter = inputEl.value.toLowerCase();
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
    });
}

// Confirm before destructive actions
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this? This cannot be undone.');
}

// ── LOP Feature: CSV Export ──
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    const rows = table.querySelectorAll('tr');
    let csv = [];
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        let rowData = [];
        cols.forEach(col => {
            // Skip action columns
            if (col.querySelector('.icon-action, .btn-lop-toggle, form')) return;
            let text = col.innerText.replace(/"/g, '""').trim();
            rowData.push('"' + text + '"');
        });
        if (rowData.length > 0) csv.push(rowData.join(','));
    });
    const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = (filename || 'export') + '.csv';
    link.click();
    URL.revokeObjectURL(link.href);
}

// ── LOP Feature: PDF Export (Print) ──
function exportToPDF() {
    window.print();
}

// ── LOP Feature: Live LOP calculator on Apply Leave ──
function updateLopPreview() {
    const typeSelect = document.querySelector('select[name="leave_type_id"]');
    const fromInput = document.querySelector('input[name="from_date"]');
    const toInput = document.querySelector('input[name="to_date"]');
    const preview = document.getElementById('lopPreview');

    if (!typeSelect || !fromInput || !toInput || !preview) return;

    const from = new Date(fromInput.value);
    const to = new Date(toInput.value);
    if (isNaN(from) || isNaN(to) || to < from) {
        preview.style.display = 'none';
        return;
    }

    const days = Math.round((to - from) / 86400000) + 1;
    const selected = typeSelect.options[typeSelect.selectedIndex];
    if (!selected || !selected.dataset.remaining) {
        preview.style.display = 'none';
        return;
    }

    const remaining = parseInt(selected.dataset.remaining, 10);
    const totalBalance = parseInt(selected.dataset.total, 10);

    if (totalBalance > 0 && days > remaining) {
        const lopDays = days - Math.max(remaining, 0);
        preview.innerHTML = '<span class="lop-icon">&#9888;</span> ' +
            '<span>' + lopDays + ' day' + (lopDays > 1 ? 's' : '') +
            ' will be marked as <strong>Loss of Pay (LOP)</strong>. ' +
            'You only have ' + Math.max(remaining, 0) + ' paid day(s) remaining.</span>';
        preview.style.display = 'flex';
    } else {
        preview.style.display = 'none';
    }
}
