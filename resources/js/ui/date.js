import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/esm/l10n/id.js';
import 'flatpickr/dist/flatpickr.min.css';

export function enhanceDate(input) {
    if (input.dataset.ui) return;
    input.dataset.ui = '1';

    flatpickr(input, {
        locale: Indonesian,
        minDate: input.min || null,
        maxDate: input.max || null,
        dateFormat: 'Y-m-d', // format yang dikirim ke server, sama seperti input date
        altInput: true,
        altFormat: 'j F Y',
        disableMobile: true, // tanpa ini ponsel kembali ke date picker bawaan
        monthSelectorType: 'static',
    });
}
