import './sales-cards.js';

const sidebar = document.getElementById('main-nav');
const openNavigation = document.getElementById('open-nav');
const closeNavigation = document.getElementById('close-nav');
const navigationBackdrop = document.getElementById('ui-backdrop-nav');

if (sidebar && openNavigation && closeNavigation && navigationBackdrop) {
    const desktop = window.matchMedia('(min-width: 1024px)');
    let navigationOpen = false;

    const updateNavigation = () => {
        const visible = desktop.matches || navigationOpen;
        sidebar.dataset.open = String(navigationOpen);
        sidebar.classList.toggle('translate-x-full', !navigationOpen);
        sidebar.classList.toggle('translate-x-0', navigationOpen);
        sidebar.inert = !visible;
        sidebar.setAttribute('aria-hidden', String(!visible));
        openNavigation.setAttribute('aria-expanded', String(navigationOpen));
        navigationBackdrop.hidden = desktop.matches || !navigationOpen;
        navigationBackdrop.classList.toggle('opacity-0', !navigationOpen);
        navigationBackdrop.classList.toggle('opacity-100', navigationOpen);
        navigationBackdrop.classList.toggle('pointer-events-none', !navigationOpen);
        document.body.classList.toggle('overflow-hidden', !desktop.matches && navigationOpen);
    };

    const hideNavigation = () => {
        navigationOpen = false;
        updateNavigation();
        if (!desktop.matches) openNavigation.focus();
    };

    openNavigation.addEventListener('click', () => {
        navigationOpen = true;
        updateNavigation();
        closeNavigation.focus();
    });
    closeNavigation.addEventListener('click', hideNavigation);
    navigationBackdrop.addEventListener('click', hideNavigation);
    desktop.addEventListener('change', () => {
        navigationOpen = false;
        updateNavigation();
    });
    document.addEventListener('keydown', (event) => {
        if (!navigationOpen || desktop.matches) return;
        if (event.key === 'Escape') hideNavigation();
        if (event.key === 'Tab') {
            const controls = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
            const first = controls[0];
            const last = controls.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    updateNavigation();
}

(document.querySelector('[data-validation-summary]') ?? document.querySelector('[aria-invalid="true"]'))?.focus();

for (const input of document.querySelectorAll('[data-image-input]')) {
    const preview = document.getElementById(input.dataset.imageTarget);
    if (!preview) continue;
    const originalSource = preview.getAttribute('src');
    const originalHidden = preview.hidden;
    const acceptedTypes = input.accept.split(',').map((type) => type.trim());
    let previewUrl;

    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        const file = input.files[0];
        if (file && acceptedTypes.includes(file.type) && file.size <= 2 * 1024 * 1024) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
        } else {
            if (originalSource) preview.src = originalSource;
            else preview.removeAttribute('src');
            preview.hidden = originalHidden;
        }
    });
    window.addEventListener('pagehide', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
    });
}

const product = document.getElementById('product_id');
const quantity = document.getElementById('quantity');
const saleTotal = document.getElementById('sale-total');
const stockHint = document.getElementById('stock-hint');

if (product && quantity && saleTotal && stockHint) {
    const money = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
    const updateSale = () => {
        const option = product.selectedOptions[0];
        const total = Number(option?.dataset.price || 0) * Number(quantity.value || 0);
        saleTotal.textContent = money.format(Number.isFinite(total) ? total : 0);
        stockHint.textContent = option?.dataset.stock ? `${option.dataset.stock} available` : 'Select a product to check stock.';
        if (option?.dataset.stock) quantity.max = option.dataset.stock;
        else quantity.removeAttribute('max');
    };
    product.addEventListener('change', updateSale);
    quantity.addEventListener('input', updateSale);
    updateSale();
}
