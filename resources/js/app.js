// Menu mobile
const nav = document.querySelector('[data-nav]');
document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const open = nav.classList.toggle('hidden');
        button.setAttribute('aria-expanded', String(!open));
    });
});

// Dialog konfirmasi: <button data-dialog-open="id"> membuka <dialog id="id">
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();
        return;
    }
    if (event.target.closest('[data-dialog-close]')) {
        event.target.closest('dialog')?.close();
    }
});

// Form multi-item transaksi
const itemsForm = document.querySelector('[data-items-form]');
if (itemsForm) {
    const options = JSON.parse(itemsForm.dataset.options);
    const list = itemsForm.querySelector('[data-items-list]');
    const template = itemsForm.querySelector('template');
    const emptyNote = itemsForm.querySelector('[data-items-empty]');
    const isOut = itemsForm.dataset.type === 'out';
    let counter = 0;

    const refresh = () => {
        const rows = list.querySelectorAll('[data-item-row]');
        emptyNote.hidden = rows.length > 0;
        const chosen = new Set([...rows].map((row) => row.querySelector('select').value).filter(Boolean));
        rows.forEach((row) => {
            const select = row.querySelector('select');
            [...select.options].forEach((option) => {
                option.disabled = option.value !== '' && option.value !== select.value && chosen.has(option.value);
            });
        });
    };

    const syncRow = (row) => {
        const option = options.find((o) => String(o.id) === row.querySelector('select').value);
        const qty = row.querySelector('input[type=number]');
        const meta = row.querySelector('[data-item-meta]');
        qty.step = option?.decimal ? '0.001' : '1';
        meta.textContent = option ? `Stok ${formatQty(option.stock)} ${option.unit}${option.decimal ? '' : ' · jumlah bulat'}` : '';
        row.querySelector('[data-item-unit]').textContent = option?.unit ?? '';
        if (isOut && option) {
            qty.max = option.stock;
        }
    };

    const formatQty = (value) => Number(value).toLocaleString('id-ID', { maximumFractionDigits: 3 });

    const addRow = () => {
        const html = template.innerHTML.replaceAll('__INDEX__', counter++);
        list.insertAdjacentHTML('beforeend', html);
        const row = list.lastElementChild;
        const select = row.querySelector('select');
        options.forEach((o) => select.add(new Option(o.name, o.id)));
        select.addEventListener('change', () => { syncRow(row); refresh(); });
        row.querySelector('[data-remove-row]').addEventListener('click', () => { row.remove(); refresh(); });
        refresh();
        return row;
    };

    itemsForm.querySelector('[data-add-row]').addEventListener('click', () => addRow().querySelector('select').focus());

    // Memulihkan baris setelah galat validasi.
    const old = JSON.parse(itemsForm.dataset.old || '[]');
    (old.length ? old : [{}]).forEach((entry) => {
        const row = addRow();
        if (entry.item_id) {
            row.querySelector('select').value = entry.item_id;
            row.querySelector('input[type=number]').value = entry.quantity ?? '';
            syncRow(row);
        }
    });
    refresh();

    itemsForm.closest('form').addEventListener('submit', (event) => {
        const button = event.submitter;
        if (button) {
            button.disabled = true;
            button.dataset.label = button.textContent;
            button.textContent = 'Menyimpan...';
        }
    });
}

// Mencegah kirim ganda pada form biasa.
document.querySelectorAll('form[data-once]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.submitter) {
            event.submitter.disabled = true;
        }
    });
});

// Pemilih cabang langsung terkirim saat berubah.
document.querySelectorAll('select[data-autosubmit]').forEach((select) => {
    select.addEventListener('change', () => select.form.submit());
});

// Tutup menu profil saat klik di luar area menu atau tekan Escape.
const profileMenu = document.querySelector('[data-profile-menu]');
if (profileMenu) {
    document.addEventListener('click', (event) => {
        if (profileMenu.open && !profileMenu.contains(event.target)) {
            profileMenu.open = false;
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && profileMenu.open) {
            profileMenu.open = false;
        }
    });
}
