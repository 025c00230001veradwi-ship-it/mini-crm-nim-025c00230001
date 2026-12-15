/**
 * Sidebar responsif (drawer) pada layout CRM.
 * - Di layar < lg sidebar berupa drawer; di layar >= lg sidebar permanen (diatur CSS).
 * - Tombol menu memperbarui aria-expanded; Esc, klik backdrop, klik tautan menu, dan
 *   pelebaran layar ke ukuran desktop menutup drawer; scroll halaman dikunci saat drawer terbuka.
 */
const sidebar = document.getElementById('crmSidebar');
const backdrop = document.getElementById('crmBackdrop');
const button = document.getElementById('crmMenuBtn');

if (sidebar && backdrop && button) {
    const desktop = window.matchMedia('(min-width: 992px)');

    const setOpen = (open) => {
        sidebar.classList.toggle('open', open);
        backdrop.classList.toggle('show', open);
        document.body.classList.toggle('crm-lock', open);
        button.setAttribute('aria-expanded', String(open));
        button.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    };

    button.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
    backdrop.addEventListener('click', () => {
        setOpen(false);
        button.focus();
    });
    sidebar.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) {
            setOpen(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            setOpen(false);
            button.focus();
        }
    });
    desktop.addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
}
