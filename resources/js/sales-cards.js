const tabletCards = window.matchMedia('(min-width: 768px) and (max-width: 1279px)');
const recordCards = window.matchMedia('(min-width: 768px)');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const layoutUpdates = [];

for (const container of document.querySelectorAll('[data-sales-cards], [data-record-cards]')) {
    const cards = [...container.querySelectorAll(':scope > .sales-card[data-sale-id], :scope > [data-record-card]')];
    if (!cards.length || !('ResizeObserver' in window)) continue;

    const layoutBreakpoint = container.dataset.cardLayoutMedia
        ? window.matchMedia(container.dataset.cardLayoutMedia)
        : container.hasAttribute('data-record-cards') ? recordCards : tabletCards;
    const originalHeight = container.style.height;
    const originalCardStyles = cards.map((card) => ({
        width: card.style.width,
        left: card.style.left,
        top: card.style.top,
    }));
    let layoutActive = false;
    let layoutFrame;
    let observedWidth = -1;

    const restoreFlow = () => {
        if (!layoutActive) return;
        delete container.dataset.independentLayout;
        container.style.height = originalHeight;
        cards.forEach((card, index) => Object.assign(card.style, originalCardStyles[index]));
        layoutActive = false;
    };

    const updateLayout = () => {
        layoutFrame = undefined;
        const width = container.clientWidth;

        if (!layoutBreakpoint.matches || !width) {
            restoreFlow();
            return;
        }

        const gap = Number.parseFloat(getComputedStyle(container).columnGap) || 0;
        const cardWidth = (width - gap) / 2;
        container.dataset.independentLayout = 'true';
        layoutActive = true;

        for (const card of cards) {
            const nextWidth = `${cardWidth}px`;
            if (card.style.width !== nextWidth) card.style.width = nextWidth;
        }

        const laneHeights = [0, 0];

        cards.forEach((card, index) => {
            const lane = index % 2;
            card.style.left = `${lane * (cardWidth + gap)}px`;
            card.style.top = `${laneHeights[lane]}px`;
            laneHeights[lane] += card.getBoundingClientRect().height + gap;
        });

        container.style.height = `${Math.max(...laneHeights.map((height) => Math.max(0, height - gap)))}px`;
    };

    const scheduleLayout = () => {
        if (layoutFrame === undefined) layoutFrame = requestAnimationFrame(updateLayout);
    };

    const observer = new ResizeObserver((entries) => {
        for (const entry of entries) {
            if (entry.target !== container) {
                scheduleLayout();
            } else if (Math.abs(entry.contentRect.width - observedWidth) > 0.1) {
                observedWidth = entry.contentRect.width;
                scheduleLayout();
            }
        }
    });

    observer.observe(container);
    cards.forEach((card) => observer.observe(card));
    layoutBreakpoint.addEventListener('change', scheduleLayout);
    window.addEventListener('resize', scheduleLayout);
    window.addEventListener('pageshow', scheduleLayout);
    document.fonts?.ready.then(scheduleLayout);
    document.fonts?.addEventListener('loadingdone', scheduleLayout);
    layoutUpdates.push(scheduleLayout);
    scheduleLayout();
}

const scheduleLayouts = () => layoutUpdates.forEach((scheduleLayout) => scheduleLayout());
const finishTransitions = new Set();

for (const details of document.querySelectorAll('details[data-sale-details]')) {
    const summary = details.querySelector(':scope > summary');
    if (!summary) continue;

    const originalHeight = details.style.height;
    const originalOverflow = details.style.overflow;
    let animation;
    let targetOpen = details.open;

    const finishTransition = () => {
        if (animation) {
            animation.onfinish = null;
            animation.cancel();
            animation = undefined;
        }

        details.open = targetOpen;
        details.style.height = originalHeight;
        details.style.overflow = originalOverflow;
        finishTransitions.delete(finishTransition);
        scheduleLayouts();
    };

    const toggleDetails = () => {
        const startHeight = details.getBoundingClientRect().height;
        targetOpen = animation ? !targetOpen : !details.open;

        if (animation) {
            animation.onfinish = null;
            animation.cancel();
            animation = undefined;
        }

        if (reducedMotion.matches || typeof details.animate !== 'function') {
            finishTransition();
            return;
        }

        details.style.height = originalHeight;
        details.style.overflow = originalOverflow;
        details.open = false;
        const closedHeight = details.getBoundingClientRect().height;
        details.open = true;
        const expandedHeight = details.getBoundingClientRect().height;

        details.style.height = `${startHeight}px`;
        details.style.overflow = 'hidden';
        animation = details.animate([
            { height: `${startHeight}px` },
            { height: `${targetOpen ? expandedHeight : closedHeight}px` },
        ], {
            duration: 220,
            easing: 'cubic-bezier(0.2, 0, 0, 1)',
            fill: 'forwards',
        });
        finishTransitions.add(finishTransition);
        animation.onfinish = finishTransition;
        scheduleLayouts();
    };

    summary.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0) return;
        event.preventDefault();
        toggleDetails();
    });

    details.addEventListener('toggle', () => {
        if (!animation) targetOpen = details.open;
        scheduleLayouts();
    });
}

const settleTransitions = () => [...finishTransitions].forEach((finishTransition) => finishTransition());
window.addEventListener('resize', settleTransitions);
reducedMotion.addEventListener('change', settleTransitions);
