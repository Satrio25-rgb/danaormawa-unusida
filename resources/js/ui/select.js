let openList = null;

function close() {
    if (!openList) return;
    openList.list.remove();
    openList.button.setAttribute('aria-expanded', 'false');
    openList = null;
}

function open(select, button) {
    close();

    const list = document.createElement('ul');
    list.className = 'ui-listbox';
    list.setAttribute('role', 'listbox');

    [...select.options].forEach((option) => {
        const item = document.createElement('li');
        item.textContent = option.text;
        item.tabIndex = -1;
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String(option.selected));
        if (option.disabled) item.setAttribute('aria-disabled', 'true');
        item.addEventListener('click', () => {
            if (option.disabled) return;
            const changed = select.value !== option.value;
            select.value = option.value;
            close();
            button.focus();
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
        list.append(item);
    });

    list.addEventListener('keydown', (event) => {
        const items = [...list.children];
        const index = items.indexOf(document.activeElement);
        const moves = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: items.length - 1 };

        if (event.key in moves) {
            items[Math.max(0, Math.min(items.length - 1, moves[event.key]))].focus();
        } else if (event.key === 'Enter' || event.key === ' ') {
            document.activeElement.click();
        } else if (event.key === 'Escape') {
            // Jangan sampai Escape ikut menutup modal di belakang dropdown.
            event.stopPropagation();
            close();
            button.focus();
        } else if (event.key === 'Tab') {
            close();
            button.focus();
            return;
        } else if (event.key.length === 1) {
            const key = event.key.toLowerCase();
            const ordered = [...items.slice(index + 1), ...items.slice(0, index + 1)];
            ordered.find((item) => item.textContent.trim().toLowerCase().startsWith(key))?.focus();
        }
        event.preventDefault();
    });

    document.body.append(list);

    const rect = button.getBoundingClientRect();
    const width = Math.max(rect.width, 200);
    const below = window.innerHeight - rect.bottom - 12;
    const above = rect.top - 12;
    const upward = below < Math.min(list.scrollHeight, 200) && above > below;

    list.style.width = `${width}px`;
    list.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - width - 8))}px`;
    list.style.maxHeight = `${Math.min(280, upward ? above : below)}px`;
    if (upward) list.style.bottom = `${window.innerHeight - rect.top + 4}px`;
    else list.style.top = `${rect.bottom + 4}px`;

    openList = { list, button };
    button.setAttribute('aria-expanded', 'true');
    (list.children[select.selectedIndex] ?? list.firstElementChild)?.focus();
}

document.addEventListener('pointerdown', (event) => {
    if (openList && !openList.list.contains(event.target) && !openList.button.contains(event.target)) close();
});
document.addEventListener('scroll', (event) => {
    if (openList && event.target !== openList.list) close();
}, true);
window.addEventListener('resize', close);

export function enhanceSelect(select) {
    if (select.dataset.ui || select.multiple) return;
    select.dataset.ui = '1';

    const wrapper = document.createElement('span');
    wrapper.className = select.classList.contains('w-full') ? 'ui-select ui-select-block' : 'ui-select';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = `${select.className} ui-select-button`;
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');

    const label = select.getAttribute('aria-label')
        ?? select.labels?.[0]?.textContent.trim()
        ?? select.parentElement.querySelector('label')?.textContent.trim();

    const text = document.createElement('span');
    button.append(text);

    const sync = () => {
        text.textContent = select.selectedOptions[0]?.text ?? '';
        if (label) button.setAttribute('aria-label', `${label}: ${text.textContent}`);
    };

    select.before(wrapper);
    wrapper.append(select, button);
    select.classList.add('ui-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    // Script halaman mengisi select.value langsung (modal edit, "pilih sumber").
    const native = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    Object.defineProperty(select, 'value', {
        get: () => native.get.call(select),
        set: (value) => {
            native.set.call(select, value);
            sync();
        },
    });
    select.focus = (options) => button.focus(options);
    select.addEventListener('change', sync);
    select.form?.addEventListener('reset', () => setTimeout(sync));
    select.labels?.forEach((el) => el.addEventListener('click', (event) => {
        event.preventDefault();
        button.focus();
    }));

    button.addEventListener('click', () => {
        if (openList?.button === button) close();
        else open(select, button);
    });
    button.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            open(select, button);
        }
    });

    sync();
}
