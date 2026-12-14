import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input.datepicker-id').forEach((el) => {
        const minDate = el.getAttribute('min') || null;
        const maxDate = el.getAttribute('max') || null;
        flatpickr(el, {
            locale: Indonesian,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: false,
            minDate: minDate,
            maxDate: maxDate,
            altInputClass: el.className,
        });
    });
});
