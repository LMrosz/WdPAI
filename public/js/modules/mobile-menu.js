/*
 * Zwijane menu w nagłówku na telefonie. Nawigacja z przełącznikami języka, waluty i motywu zajmowała
 * na ekranie 375 px ponad 1/3 wysokości, więc poniżej breakpointu desktopowego (64rem, ten sam co w CSS)
 * chowamy ją za przyciskiem "Menu". Na desktopie menu jest zawsze widoczne, a przycisk ukryty.
 *
 * Bez JavaScriptu przycisk jest niewidoczny, a menu rozwinięte (klasa js na <html> ustawiana w <head>
 * decyduje, czy CSS w ogóle zwija menu). Stan przycisku opisuje aria-expanded; Escape zamyka menu.
 */
const desktopQuery = window.matchMedia('(min-width: 64rem)');

export function initMobileMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = toggle === null ? null : document.getElementById(toggle.getAttribute('aria-controls'));

    if (toggle === null || menu === null) {
        return;
    }

    const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

    function setOpen(open) {
        toggle.setAttribute('aria-expanded', String(open));
        menu.classList.toggle('is-open', open);
    }

    toggle.addEventListener('click', () => setOpen(!isOpen()));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen() && !desktopQuery.matches) {
            setOpen(false);
            toggle.focus();
        }
    });

    // po przejściu na szerokość desktopową menu i tak jest widoczne; po powrocie zaczyna jako zwinięte
    desktopQuery.addEventListener('change', () => setOpen(false));
}
