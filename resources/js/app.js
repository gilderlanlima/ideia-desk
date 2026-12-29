import 'bootstrap';

// A politica de seguranca (CSP) nao permite script dentro do HTML
document.querySelectorAll('[data-autosubmit]').forEach((el) => {
    el.addEventListener('change', () => el.form.submit());
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

// Evita envio em dobro e mostra que esta processando
document.querySelectorAll('form[method="post" i]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const button = event.submitter;
        if (button) {
            button.disabled = true;
            button.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>');
        }
    });
});

// Fotos: reduz no proprio aparelho (envio rapido no celular), mostra antes de enviar e permite tirar
const MAX_PHOTOS = 6;

async function shrink(file) {
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

        return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch {
        return file; // o servidor valida e recusa o que nao for imagem
    }
}

document.querySelectorAll('input[data-photos]').forEach((input) => {
    const preview = document.querySelector(`[data-preview-for="${input.id}"]`);
    const submit = input.form.querySelector('button[type=submit]');
    let files = [];

    const render = () => {
        const list = new DataTransfer();
        files.forEach((file) => list.items.add(file));
        input.files = list.files;

        preview.replaceChildren(...files.map((file, index) => {
            const figure = document.createElement('figure');
            const image = document.createElement('img');
            const reader = new FileReader();
            reader.onload = () => { image.src = reader.result; };
            reader.readAsDataURL(file);
            image.alt = `Foto ${index + 1}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', `Tirar a foto ${index + 1}`);
            remove.addEventListener('click', () => { files.splice(index, 1); render(); });
            figure.append(image, remove);

            return figure;
        }));
    };

    input.addEventListener('change', async () => {
        const chosen = [...input.files];
        submit.disabled = true;
        const ready = await Promise.all(chosen.map(shrink));
        files = [...files, ...ready].slice(0, MAX_PHOTOS);
        render();
        submit.disabled = false;
    });
});

// Copiar codigo de acesso remoto
document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(button.dataset.copy);
        const icon = button.querySelector('i');
        icon.className = 'bi bi-check-lg';
        setTimeout(() => { icon.className = 'bi bi-clipboard'; }, 1500);
    });
});
