/*
 * Pola rozwijane języka i waluty w nagłówku (partials/switcher.html.php). Same otwierają się i zamykają
 * dzięki <details>, także bez JavaScriptu; ten moduł dokłada zachowanie znane z list rozwijanych:
 * otwarcie jednej listy zamyka drugą, Escape zamyka listę i oddaje fokus przyciskowi,
 * a kliknięcie poza listą ją zwija.
 */
export function initSwitcherMenus() {
    const switchers = [...document.querySelectorAll('[data-switcher]')];

    if (switchers.length === 0) {
        return;
    }

    for (const switcher of switchers) {
        switcher.addEventListener('toggle', () => {
            if (switcher.open) {
                switchers.filter((other) => other !== switcher).forEach((other) => { other.open = false; });
            }
        });
    }

    // faza przechwytywania i stopPropagation: Escape zamyka tylko listę, a nie całe menu na telefonie (mobile-menu.js)
    document.addEventListener('keydown', (event) => {
        const open = switchers.find((switcher) => switcher.open);

        if (event.key === 'Escape' && open !== undefined) {
            event.stopPropagation();
            open.open = false;
            open.querySelector('summary').focus();
        }
    }, true);

    document.addEventListener('click', (event) => {
        switchers
            .filter((switcher) => switcher.open && !switcher.contains(event.target))
            .forEach((switcher) => { switcher.open = false; });
    });
}
