import './bootstrap';

// Tabel → kartu di HP: salin judul kolom ke tiap sel (gaya di app.css). Tanpa JS tabel tetap bisa digeser.
// role eksplisit karena display:block menghapus semantik tabel. Matriks lebar: pasang data-no-stack.
document.querySelectorAll('main table:not([data-no-stack])').forEach((table) => {
    const labels = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    if (! labels.length) return;
    table.setAttribute('role', 'table');
    table.querySelectorAll('thead, tbody').forEach((el) => el.setAttribute('role', 'rowgroup'));
    table.querySelectorAll('tr').forEach((row) => {
        row.setAttribute('role', 'row');
        [...row.cells].forEach((cell, i) => {
            if (cell.closest('thead')) return cell.setAttribute('role', 'columnheader');
            cell.setAttribute('role', cell.tagName === 'TH' ? 'rowheader' : 'cell');
            if (cell.colSpan === 1 && labels[i] && cell.textContent.trim()) cell.dataset.label = labels[i];
        });
    });
    table.classList.add('is-stacked');
});
