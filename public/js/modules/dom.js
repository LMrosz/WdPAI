/*
 * Małe pomocnicze funkcje do budowania elementów strony. Treść zawsze trafia przez textContent,
 * nigdy przez innerHTML, więc dane z serwera nie wykonają się jako HTML.
 */

/** Element z klasą i tekstem. */
export function element(tag, className = '', content = '') {
    const node = document.createElement(tag);

    if (className !== '') {
        node.className = className;
    }

    node.textContent = content;

    return node;
}
