// Carregado no <head>, antes de desenhar a tela, para nao piscar claro no escuro.
// E um arquivo (e nao script no HTML) por causa da politica de seguranca (CSP).
(() => {
    const KEY = 'tema';
    const system = window.matchMedia('(prefers-color-scheme: dark)');
    const saved = () => {
        try { return localStorage.getItem(KEY); } catch { return null; }
    };

    const apply = () => {
        const theme = saved() || (system.matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', theme === 'dark' ? '#0b1410' : '#0f2f1d');
    };

    apply();
    system.addEventListener('change', apply);
    window.addEventListener('storage', apply);

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-theme-toggle]')) return;
        const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem(KEY, next); } catch { /* sem armazenamento: vale so nesta tela */ }
        document.documentElement.setAttribute('data-bs-theme', next);
    });
})();
