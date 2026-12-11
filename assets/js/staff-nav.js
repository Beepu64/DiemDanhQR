for (const prefix of ['staff', 'teacher']) {
    const sidebar = document.getElementById(`${prefix}-sidebar`);
    if (!sidebar) continue;

    const openButton = document.querySelector('[data-sidebar-open]');
    const closeButton = document.querySelector('[data-sidebar-close]');
    const overlay = document.querySelector(`.${prefix}-sidebar-overlay`);
    const setOpen = (isOpen) => {
        document.body.classList.toggle(`${prefix}-sidebar-open`, isOpen);
        openButton?.setAttribute('aria-expanded', String(isOpen));
    };

    openButton?.addEventListener('click', () => setOpen(true));
    closeButton?.addEventListener('click', () => setOpen(false));
    overlay?.addEventListener('click', () => setOpen(false));
    sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setOpen(false);
    });
}
