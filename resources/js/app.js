// Pengganti kontrol bawaan browser. Kontrol asli tetap ada di form (name dan
// nilai yang dikirim tidak berubah); yang diganti hanya tampilan dan interaksinya.
import { enhanceSelect } from './ui/select';
import { enhanceDate } from './ui/date';
import { enhanceFile } from './ui/file';
import { enhanceTooltip } from './ui/tooltip';
import { initConfirm } from './ui/confirm';
import { initValidation } from './ui/validate';

const enhancers = [
    ['select', enhanceSelect],
    ['input[type="date"]', enhanceDate],
    ['input[type="file"]', enhanceFile],
    ['[title]', enhanceTooltip],
];

function enhance(root) {
    for (const [selector, apply] of enhancers) {
        const found = [...root.querySelectorAll(selector)];
        if (root.matches(selector)) found.push(root);
        found.filter((el) => !el.closest('.flatpickr-calendar')).forEach(apply);
    }
}

// Urutan penting: validasi harus berjalan sebelum dialog konfirmasi.
initValidation();
initConfirm();
enhance(document.body);

// Baris yang ditambahkan belakangan (mis. nota LPJ) ikut diproses.
new MutationObserver((mutations) => {
    for (const { addedNodes } of mutations) {
        addedNodes.forEach((node) => node instanceof Element && enhance(node));
    }
}).observe(document.body, { childList: true, subtree: true });

// Scroll mouse tidak boleh diam-diam mengubah nominal yang sedang difokus.
document.addEventListener('wheel', (event) => {
    const el = document.activeElement;
    if (el === event.target && el.type === 'number') el.blur();
}, { passive: true });
