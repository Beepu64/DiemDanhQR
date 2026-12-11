const studentSidebar = document.getElementById('student-sidebar');
const studentSidebarOverlay = document.querySelector('.student-sidebar-overlay');
const sidebarOpenButton = document.querySelector('[data-sidebar-open]');
const sidebarCloseButton = document.querySelector('[data-sidebar-close]');

function setStudentSidebarOpen(isOpen) {
    document.body.classList.toggle('student-sidebar-open', isOpen);
    sidebarOpenButton?.setAttribute('aria-expanded', String(isOpen));
}

sidebarOpenButton?.addEventListener('click', () => setStudentSidebarOpen(true));
sidebarCloseButton?.addEventListener('click', () => setStudentSidebarOpen(false));
studentSidebarOverlay?.addEventListener('click', () => setStudentSidebarOpen(false));

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setStudentSidebarOpen(false);
});

studentSidebar?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setStudentSidebarOpen(false));
});
