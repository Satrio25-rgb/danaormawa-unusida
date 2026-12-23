// Pakai: <form data-confirm="Tutup periode {periode}?">. {nama} diisi dari
// kontrol form bernama sama; angka diformat gaya Indonesia.
function message(form) {
    return form.dataset.confirm.replace(/\{(\w+)\}/g, (match, name) => {
        const control = form.elements.namedItem(name);
        if (!control) return match;
        return control.type === 'number' ? Number(control.value).toLocaleString('id-ID') : control.value;
    });
}

function ask(text) {
    const dialog = document.createElement('dialog');
    dialog.className = 'ui-dialog';
    dialog.innerHTML = `
        <form method="dialog">
            <h2>Konfirmasi</h2>
            <p></p>
            <div>
                <button value="batal" class="ui-dialog-cancel" autofocus>Batal</button>
                <button value="ok" class="ui-dialog-ok">Ya, lanjutkan</button>
            </div>
        </form>`;
    dialog.querySelector('p').textContent = text;
    document.body.append(dialog);

    return new Promise((resolve) => {
        dialog.addEventListener('close', () => {
            dialog.remove();
            resolve(dialog.returnValue === 'ok');
        });
        dialog.showModal();
    });
}

export function initConfirm() {
    const confirmed = new WeakSet();

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.dataset.confirm || confirmed.delete(form)) return;

        const { submitter } = event;
        event.preventDefault();
        if (!(await ask(message(form)))) return;

        confirmed.add(form);
        form.requestSubmit(submitter);
    }, true);
}
