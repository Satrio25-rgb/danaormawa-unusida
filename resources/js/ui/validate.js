// Aturan validasi tetap atribut HTML yang sama (required, min, max, dst).
// Hanya balon pesan bawaan browser yang diganti teks di bawah kolom.
const number = (value) => Number(value).toLocaleString('id-ID');

function problem(el) {
    // flatpickr mengubah input asli menjadi hidden, yang dilewati browser.
    if (el.dataset.ui && el.classList.contains('flatpickr-input')) {
        return el.required && !el.value ? 'Tanggal wajib diisi.' : '';
    }
    if (!el.willValidate || el.validity.valid) return '';

    const v = el.validity;
    if (v.badInput) return 'Masukkan angka yang valid.';
    if (v.valueMissing) {
        if (el.type === 'file') return 'Berkas wajib dipilih.';
        return el.tagName === 'SELECT' ? 'Silakan pilih salah satu.' : 'Kolom ini wajib diisi.';
    }
    if (v.typeMismatch) return el.type === 'email' ? 'Format email tidak valid.' : 'Format isian tidak valid.';
    if (v.tooShort) return `Minimal ${el.minLength} karakter.`;
    if (v.tooLong) return `Maksimal ${el.maxLength} karakter.`;
    if (v.rangeUnderflow) return `Nilai minimal ${number(el.min)}.`;
    if (v.rangeOverflow) return `Nilai maksimal ${number(el.max)}.`;
    if (v.stepMismatch) return 'Angka harus bulat.';
    return el.validationMessage;
}

// Elemen yang terlihat untuk sebuah kontrol.
function anchorOf(el) {
    const visible = el.closest('.ui-select, .ui-file')
        ?? (el.classList.contains('flatpickr-input') ? el.nextElementSibling : el);
    // Pembungkus "relative" memuat ikon yang diposisikan absolut; taruh pesan di luarnya.
    return visible.parentElement.classList.contains('relative') ? visible.parentElement : visible;
}

function clear(scope) {
    scope.querySelectorAll('.ui-error').forEach((error) => error.remove());
    scope.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
}

function report(el, text) {
    const error = document.createElement('p');
    error.className = 'ui-error';
    error.setAttribute('role', 'alert');
    error.textContent = text;
    anchorOf(el).after(error);
    el.setAttribute('aria-invalid', 'true');
}

export function initValidation() {
    // Delegasi submit: matikan balon bawaan tepat sebelum pengiriman dipicu.
    const disableNative = (event) => {
        const form = event.target.closest?.('form:not([method="dialog"])');
        if (form) form.noValidate = true;
    };
    document.addEventListener('pointerdown', disableNative, true);
    document.addEventListener('keydown', disableNative, true);
    document.querySelectorAll('form').forEach((form) => { form.noValidate = true; });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form.method === 'dialog') return;
        clear(form);

        const invalid = [...form.elements]
            .map((el) => [el, el.disabled ? '' : problem(el)])
            .filter(([, text]) => text);
        if (!invalid.length) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        invalid.forEach(([el, text]) => report(el, text));

        const [first] = invalid[0];
        const target = first.classList.contains('flatpickr-input') ? first.nextElementSibling : first;
        target.focus();
    }, true);

    const forget = (event) => {
        const el = event.target;
        if (!el.getAttribute?.('aria-invalid')) return;
        const next = anchorOf(el).nextElementSibling;
        if (next?.classList.contains('ui-error')) next.remove();
        el.removeAttribute('aria-invalid');
    };
    document.addEventListener('input', forget, true);
    document.addEventListener('change', forget, true);

    // Modal yang ditutup tidak boleh menyimpan pesan lama saat dibuka lagi.
    new MutationObserver((mutations) => {
        for (const { target } of mutations) {
            if (target.classList.contains('hidden')) clear(target);
        }
    }).observe(document.body, { attributes: true, attributeFilter: ['class'], subtree: true });
}
