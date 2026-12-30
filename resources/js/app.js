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

// Sino: confere avisos novos e, se permitido, mostra a notificacao do aparelho
const bell = document.querySelector('[data-bell]');
if (bell) {
    const badge = bell.querySelector('[data-bell-count]');
    let known = Number(badge.textContent) || 0;
    bell.addEventListener('click', () => {
        if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
    });
    setInterval(async () => {
        const response = await fetch(bell.dataset.bell, { headers: { Accept: 'application/json' } }).catch(() => null);
        if (!response?.ok) return;
        const { unread, latest } = await response.json();
        badge.textContent = unread;
        badge.classList.toggle('d-none', unread === 0);
        if (unread > known && latest && 'Notification' in window && Notification.permission === 'granted') {
            const registration = await navigator.serviceWorker?.getRegistration();
            const options = { body: latest.message, tag: latest.number, icon: '/pwa/192.png' };
            registration ? registration.showNotification(`${latest.number} · ${latest.title}`, options)
                : new Notification(`${latest.number} · ${latest.title}`, options);
        }
        known = unread;
    }, 30000);
}

// Quadro de tarefas: arrastar e soltar
const token = document.querySelector('meta[name="board-token"]')?.content;
if (token) {
    let dragged = null;
    document.querySelectorAll('.board-card').forEach((card) => {
        card.addEventListener('dragstart', () => { dragged = card; card.classList.add('dragging'); });
        card.addEventListener('dragend', () => card.classList.remove('dragging'));
    });
    document.querySelectorAll('.board-column').forEach((column) => {
        const list = column.querySelector('.board-list');
        column.addEventListener('dragover', (event) => {
            event.preventDefault();
            column.classList.add('over');
            const after = [...list.querySelectorAll('.board-card:not(.dragging)')]
                .find((c) => event.clientY < c.getBoundingClientRect().top + c.offsetHeight / 2);
            if (dragged) list.insertBefore(dragged, after || null);
        });
        column.addEventListener('dragleave', (event) => { if (!column.contains(event.relatedTarget)) column.classList.remove('over'); });
        column.addEventListener('drop', async (event) => {
            event.preventDefault();
            column.classList.remove('over');
            if (!dragged) return;
            const response = await fetch(dragged.dataset.move, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ status: column.dataset.column, order: [...list.querySelectorAll('.board-card')].map((c) => Number(c.dataset.id)) }),
            }).catch(() => null);
            if (!response?.ok) { window.location.reload(); return; }
            document.querySelectorAll('.board-column').forEach((c) => { c.querySelector('[data-count]').textContent = c.querySelectorAll('.board-card').length; });
        });
    });
}

// Instalavel como aplicativo (PWA)
if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(() => {});

// Lista do projeto: abre no fim do histórico, Ctrl+Enter registra e arrastar muda a ordem
document.querySelectorAll('[data-scroll-end]').forEach((box) => { box.scrollTop = box.scrollHeight; });
document.querySelectorAll('[data-submit-ctrl-enter]').forEach((field) => {
    field.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) field.form.requestSubmit();
    });
});
document.querySelectorAll('[data-sortable]').forEach((list) => {
    const listToken = document.querySelector('meta[name="list-token"]')?.content;
    let dragged = null;
    let before = '';
    const order = () => [...list.querySelectorAll('[draggable]')].map((row) => Number(row.dataset.id));
    list.addEventListener('dragstart', (event) => {
        dragged = event.target.closest('[draggable="true"].plist-row');
        if (!dragged) return;
        before = order().join();
        event.dataTransfer.effectAllowed = 'move';
        dragged.classList.add('dragging');
    });
    list.addEventListener('dragover', (event) => {
        if (!dragged) return;
        event.preventDefault();
        const after = [...list.querySelectorAll('.plist-row:not(.dragging)')]
            .find((row) => event.clientY < row.getBoundingClientRect().top + row.offsetHeight / 2);
        list.insertBefore(dragged, after || null);
    });
    list.addEventListener('drop', (event) => event.preventDefault());
    list.addEventListener('dragend', async () => {
        if (!dragged) return;
        dragged.classList.remove('dragging');
        dragged = null;
        if (order().join() === before) return;
        const response = await fetch(list.dataset.sortable, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': listToken },
            body: JSON.stringify({ order: order() }),
        }).catch(() => null);
        if (!response?.ok) window.location.reload();
    });
});
