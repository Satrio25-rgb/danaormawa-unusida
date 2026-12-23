let tooltip = null;

function hide() {
    tooltip?.remove();
    tooltip = null;
}

function show(event) {
    const target = event.target.closest?.('[data-tooltip]');
    if (!target) return;
    hide();

    tooltip = document.createElement('div');
    tooltip.className = 'ui-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.textContent = target.dataset.tooltip;
    document.body.append(tooltip);

    const rect = target.getBoundingClientRect();
    const left = rect.left + (rect.width - tooltip.offsetWidth) / 2;
    const below = rect.bottom + 6;
    tooltip.style.left = `${Math.max(8, Math.min(left, window.innerWidth - tooltip.offsetWidth - 8))}px`;
    tooltip.style.top = `${below + tooltip.offsetHeight > window.innerHeight ? rect.top - tooltip.offsetHeight - 6 : below}px`;
}

document.addEventListener('mouseover', show);
document.addEventListener('focusin', show);
['mouseout', 'focusout', 'click', 'scroll'].forEach((type) => document.addEventListener(type, hide, true));

export function enhanceTooltip(el) {
    el.dataset.tooltip = el.title;
    if (!el.hasAttribute('aria-label')) el.setAttribute('aria-label', el.title);
    el.removeAttribute('title');
}
