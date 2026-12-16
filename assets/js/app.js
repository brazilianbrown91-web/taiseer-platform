/**
 * منصة تيسير - التفاعل في المتصفح
 * 1) قائمة الجوال  2) التحقق من النماذج قبل الإرسال  3) تأكيد العمليات الحساسة
 * ملاحظة: هذا التحقق لتحسين التجربة فقط، والتحقق الحقيقي يتم في PHP على الخادم.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1) زر القائمة في الجوال
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');
    if (toggle && menu) {
        toggle.addEventListener('click', () => menu.classList.toggle('open'));
    }

    // 2) التحقق من الحقول قبل إرسال النموذج
    const messages = {
        valueMissing: 'هذا الحقل مطلوب.',
        typeMismatch: 'الصيغة غير صحيحة.',
        tooShort: (el) => `يجب أن يكون ${el.minLength} أحرف على الأقل.`,
        patternMismatch: 'الصيغة غير صحيحة.',
        rangeUnderflow: (el) => `أقل قيمة مسموحة ${el.min}.`,
    };

    const showError = (field) => {
        const label = field.closest('label');
        let error = label ? label.querySelector('.field-error') : null;
        const v = field.validity;
        let text = '';
        for (const key of Object.keys(messages)) {
            if (v[key]) {
                text = typeof messages[key] === 'function' ? messages[key](field) : messages[key];
                break;
            }
        }
        field.classList.toggle('invalid', !!text);
        if (label) {
            if (!error && text) {
                error = document.createElement('span');
                error.className = 'field-error';
                label.appendChild(error);
            }
            if (error) error.textContent = text;
        }
        return !text;
    };

    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const fields = form.querySelectorAll('input, select, textarea');
        fields.forEach((f) => f.addEventListener('blur', () => showError(f)));

        form.addEventListener('submit', (event) => {
            let ok = true;
            fields.forEach((f) => { if (f.type !== 'hidden' && !showError(f)) ok = false; });

            const pass = form.querySelector('[name="password"]');
            const confirm = form.querySelector('[name="password_confirm"]');
            if (pass && confirm && pass.value !== confirm.value) {
                confirm.classList.add('invalid');
                ok = false;
                alertBox(form, 'كلمتا المرور غير متطابقتين.');
            }
            if (!ok) {
                event.preventDefault();
                const first = form.querySelector('.invalid');
                if (first) first.focus();
            }
        });
    });

    function alertBox(form, text) {
        let box = form.querySelector('.alert-client');
        if (!box) {
            box = document.createElement('div');
            box.className = 'alert alert-error alert-client';
            form.prepend(box);
        }
        box.textContent = text;
    }

    // 3) تأكيد قبل الإلغاء أو الرفض
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
});
