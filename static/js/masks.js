document.addEventListener('DOMContentLoaded', function () {
    var phoneInput = document.querySelector('input[data-mask="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function () {
            var digits = this.value.replace(/\D/g, '');
            if (digits.length === 0) {
                this.value = '';
                return;
            }
            if (digits[0] === '7' || digits[0] === '8') {
                digits = '8' + digits.slice(1);
            } else {
                digits = '8' + digits;
            }
            digits = digits.slice(0, 11);

            var formatted = '8';
            if (digits.length > 1) {
                formatted += '(' + digits.slice(1, 4);
            }
            if (digits.length >= 4) {
                formatted += ')';
            }
            if (digits.length > 4) {
                formatted += digits.slice(4, 7);
            }
            if (digits.length > 7) {
                formatted += '-' + digits.slice(7, 9);
            }
            if (digits.length > 9) {
                formatted += '-' + digits.slice(9, 11);
            }
            this.value = formatted;
        });
    }

    var dateInput = document.querySelector('input[data-mask="date"]');
    if (dateInput) {
        dateInput.addEventListener('input', function () {
            var digits = this.value.replace(/\D/g, '').slice(0, 8);
            var out = digits.slice(0, 2);
            if (digits.length > 2) {
                out += '.' + digits.slice(2, 4);
            }
            if (digits.length > 4) {
                out += '.' + digits.slice(4, 8);
            }
            this.value = out;
        });
    }
});
