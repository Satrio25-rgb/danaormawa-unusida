export function enhanceFile(input) {
    if (input.dataset.ui) return;
    input.dataset.ui = '1';

    const wrapper = document.createElement('span');
    wrapper.className = 'ui-file';

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'ui-file-button';
    button.textContent = 'Pilih berkas';

    const name = document.createElement('span');
    name.className = 'ui-file-name';

    const sync = () => {
        name.textContent = input.files[0]?.name ?? 'Belum ada berkas dipilih';
    };

    input.before(wrapper);
    wrapper.append(input, button, name);
    input.classList.add('ui-native');
    input.tabIndex = -1;
    input.focus = (options) => button.focus(options);

    button.addEventListener('click', () => input.click());
    input.addEventListener('change', sync);
    input.form?.addEventListener('reset', () => setTimeout(sync));
    wrapper.addEventListener('dragover', (event) => event.preventDefault());
    wrapper.addEventListener('drop', (event) => {
        event.preventDefault();
        if (event.dataTransfer.files.length !== 1) return;
        input.files = event.dataTransfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    sync();
}
