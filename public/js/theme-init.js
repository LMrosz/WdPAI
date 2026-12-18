/*
 * Motyw przed pierwszym renderem (bez błysku jasnego tła). Ładowany synchronicznie w <head>, przed arkuszem
 * stylów, przez partials/head.html.php i statyczną stronę errors/413.html. Jest osobnym plikiem, a nie
 * skryptem inline, bo nagłówek Content-Security-Policy dopuszcza tylko skrypty z tej samej domeny.
 *
 * Wybór użytkownika z localStorage ('light' | 'dark') ma pierwszeństwo, bez niego decyduje prefers-color-scheme.
 * Przycisk i późniejsze zmiany obsługuje js/theme.js.
 */
(function () {
    var root = document.documentElement;
    var theme = null;

    try {
        theme = localStorage.getItem('theme');
    } catch (error) {
        theme = null;
    }

    var hasSavedTheme = theme === 'light' || theme === 'dark';

    if (!hasSavedTheme) {
        theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    root.dataset.theme = theme;
    root.dataset.themeMode = hasSavedTheme ? theme : 'system';
    // klasa js przed pierwszym renderem: menu na telefonie od razu jest zwinięte, bez mignięcia rozwiniętego
    root.classList.add('js');
})();
