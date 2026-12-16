(() => {
    'use strict';

    document.querySelectorAll('[data-irpg-media]').forEach((field) => {
        if (!window.wp || !window.wp.media) {
            return;
        }

        const input = field.querySelector('input');
        const preview = field.querySelector('[data-irpg-preview]');
        const status = field.querySelector('[data-irpg-status]');
        const select = field.querySelector('[data-irpg-select]');
        const remove = field.querySelector('[data-irpg-remove]');
        const formats = new Set(['image/png', 'image/jpeg', 'image/webp']);
        let picker;

        select.hidden = false;
        remove.hidden = false;

        select.addEventListener('click', () => {
            if (!picker) {
                picker = window.wp.media({ title: select.textContent, library: { type: 'image' }, multiple: false });
                picker.on('select', () => {
                    const image = picker.state().get('selection').first().toJSON();
                    const thumbnail = image.sizes?.thumbnail?.url || image.url;
                    if (!formats.has(image.mime) || !thumbnail || new URL(thumbnail, window.location.href).origin !== window.location.origin) {
                        input.setCustomValidity(input.getAttribute('aria-describedby')
                            ? document.getElementById(input.getAttribute('aria-describedby')).textContent
                            : '');
                        input.reportValidity();
                        return;
                    }
                    input.setCustomValidity('');
                    input.value = String(image.id);
                    preview.src = thumbnail;
                    status.textContent = image.filename;
                });
            }
            picker.open();
        });

        remove.addEventListener('click', () => {
            input.setCustomValidity('');
            input.value = '0';
            preview.src = field.dataset.default;
            status.textContent = remove.textContent;
        });

        input.addEventListener('input', () => {
            input.setCustomValidity('');
            preview.src = field.dataset.default;
            status.textContent = '';
        });
    });
})();
