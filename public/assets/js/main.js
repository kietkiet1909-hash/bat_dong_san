(() => {
    'use strict';
    const config = window.AnCu || { translations: {} };
    const locale = ({ vi: 'vi-VN', en: 'en-US', ja: 'ja-JP' })[document.documentElement.lang] || 'vi-VN';

    document.querySelectorAll('[data-language-switch]').forEach((select) => {
        select.addEventListener('change', () => {
            if (select.value) window.location.assign(select.value);
        });
    });

    const menuButton = document.querySelector('.menu-toggle');
    const navigation = document.getElementById('primary-nav');
    if (menuButton && navigation) {
        menuButton.addEventListener('click', () => {
            const expanded = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', String(!expanded));
            navigation.classList.toggle('is-open', !expanded);
        });
        navigation.addEventListener('click', (event) => {
            if (event.target instanceof HTMLAnchorElement) {
                navigation.classList.remove('is-open');
                menuButton.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.parentElement?.querySelector('input');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(input.type === 'text'));
        });
    });

    document.querySelectorAll('[data-confirm-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = config.translations?.['common.confirm_delete'] || 'Confirm delete?';
            if (!window.confirm(message)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const close = toast.querySelector('.alert-close');
        const dismiss = () => {
            toast.classList.add('toast-dismissed');
            window.setTimeout(() => toast.remove(), 220);
        };
        close?.addEventListener('click', dismiss);
        window.setTimeout(dismiss, 6500);
    });

    document.querySelectorAll('img').forEach((image) => {
        image.addEventListener('error', () => {
            image.hidden = true;
            image.closest('.property-image, .detail-image')?.classList.add('property-image-empty');
        }, { once: true });
    });

    document.querySelectorAll('[data-format-number]').forEach((element) => {
        const value = Number(element.dataset.formatNumber);
        if (Number.isFinite(value)) {
            element.textContent = new Intl.NumberFormat(locale, { maximumFractionDigits: 2 }).format(value);
        }
    });

    document.querySelectorAll('[data-format-price]').forEach((element) => {
        const value = Number(element.dataset.formatPrice);
        if (Number.isFinite(value)) {
            element.textContent = `${new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }).format(value / 1_000_000_000)} ${config.translations?.['common.billion'] || ''}`;
        }
    });

    document.querySelectorAll('[data-format-date]').forEach((element) => {
        const date = new Date(element.getAttribute('datetime') || '');
        if (!Number.isNaN(date.getTime())) {
            element.textContent = new Intl.DateTimeFormat(locale, { year: 'numeric', month: 'short', day: 'numeric' }).format(date);
        }
    });
})();
