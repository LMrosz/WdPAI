/*
 * Rezerwacja degustacji na /tastings przez Fetch API, bez przeładowania strony:
 *   - GET    /api/tasting-sessions   odświeża liczbę wolnych miejsc (przy wejściu na stronę, po każdej
 *                                    akcji i gdy użytkownik wraca do karty przeglądarki),
 *   - POST   /api/reservations       rezerwuje miejsca, ciało {"sessionId": 3, "seats": 2},
 *   - DELETE /api/reservations/{id}  anuluje własną rezerwację.
 *
 * Strona działa bez tego skryptu: terminy i wolne miejsca wypisuje serwer, a niezalogowany widzi
 * tylko je (i odsyłacz do logowania). Skrypt dopisuje formularz rezerwacji pod każdym terminem
 * wyłącznie zalogowanym (token CSRF jest na stronie tylko wtedy). Dane z serwera trafiają do DOM
 * przez textContent, a napisy pochodzą z config/content.php (sekcje reservations i tastings).
 * Serwer jest źródłem prawdy: limity miejsc sprawdza transakcja w bazie, a nie atrybuty pola.
 */
import { loadMessages, format } from './modules/messages.js';
import { createApiClient } from './modules/api-client.js';
import { element } from './modules/dom.js';

const messages = loadMessages();
const text = messages.reservations ?? {};
const seatsText = messages.tastings ?? {};

function initReservations(root) {
    const sessionsUrl = root.dataset.sessionsUrl;
    const reservationsUrl = root.dataset.reservationsUrl;
    const csrfToken = root.dataset.csrfToken ?? null;
    const status = root.querySelector('[data-reservations-status]');
    const errorBox = root.querySelector('[data-reservations-error]');
    const rows = new Map([...root.querySelectorAll('[data-session-id]')].map((row) => [Number(row.dataset.sessionId), row]));

    /** Ostatnio pobrane dane terminów; potrzebne do podpisów przycisków i komunikatów. */
    const known = new Map();

    const request = createApiClient({
        csrfToken,
        errorNetwork: text.error_network,
        errorUnknown: text.error_unknown,
    });

    function setStatus(message) {
        status.textContent = message;
        status.hidden = message === '';
    }

    function setError(message) {
        errorBox.textContent = message;
        errorBox.hidden = message === '';
    }

    const rowErrorId = (row) => `session-${row.dataset.sessionId}-error`;

    /**
     * Błąd jednego terminu pokazujemy w jego wierszu, przy polu liczby osób, a nie nad listą: tam patrzy
     * użytkownik, a lista bywa długa (na telefonie komunikat nad nią byłby daleko poza ekranem).
     */
    function showRowError(row, message, field = null) {
        let note = document.getElementById(rowErrorId(row));

        if (note === null) {
            note = element('p', 'field-error session-error');
            note.id = rowErrorId(row);
            note.setAttribute('role', 'alert');
        }

        note.textContent = message;
        row.append(note);

        if (field !== null) {
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', note.id);
        }
    }

    function clearRowError(row) {
        document.getElementById(rowErrorId(row))?.remove();

        for (const field of row.querySelectorAll('[aria-invalid]')) {
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        }
    }

    /** Wolne miejsca w tym samym zapisie co tekst z serwera (tastings.seats_free i seats_none). */
    function seatsLabel(session) {
        return session.seatsFree > 0
            ? format(seatsText.seats_free, { free: session.seatsFree, total: session.seatsTotal })
            : seatsText.seats_none;
    }

    /** Aktualizuje wiersz terminu: liczbę wolnych miejsc oraz formularz albo informację o rezerwacji. */
    function renderSession(session, keepFocus = false) {
        const row = rows.get(session.id);

        if (row === undefined) {
            return;
        }

        known.set(session.id, session);
        row.querySelector('[data-session-seats]').textContent = seatsLabel(session);
        row.dataset.maxSeats = String(session.maxSeats);

        if (csrfToken === null) {
            return;
        }

        // wyłączony (disabled) przycisk traci fokus, więc o jego zachowaniu decyduje wywołujący (keepFocus);
        // sprawdzamy też fokus w chwili renderowania, na wypadek odświeżenia w tle
        const hadFocus = keepFocus || row.contains(document.activeElement);

        row.querySelector('[data-session-booking]')?.remove();

        const booking = session.myReservation !== null ? buildMine(session) : session.seatsFree > 0 ? buildForm(session) : null;

        if (booking !== null) {
            row.append(booking);
        }

        // komunikat błędu (np. po 409 i odświeżeniu terminów) zostaje pod nowym formularzem
        const note = document.getElementById(rowErrorId(row));

        if (note !== null) {
            row.append(note);
        }

        if (hadFocus) {
            (booking?.querySelector('button, input') ?? row).focus?.();
        }
    }

    function buildForm(session) {
        const form = element('form', 'session-booking');
        const max = Math.min(session.maxSeats, session.seatsFree);
        const id = `seats-${session.id}`;
        const label = element('label', '', text.seats_label);
        const input = element('input');
        const button = element('button', 'button button--small', text.book);

        form.dataset.sessionBooking = '';
        form.noValidate = true;
        label.htmlFor = id;
        input.id = id;
        input.type = 'number';
        input.inputMode = 'numeric';
        input.min = '1';
        input.max = String(max);
        input.value = '1';
        button.type = 'submit';
        button.setAttribute('aria-label', format(text.book_label, { date: session.label }));

        form.append(label, input, button);
        input.addEventListener('input', () => clearRowError(rows.get(session.id)));
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            book(session, input, form);
        });

        return form;
    }

    function buildMine(session) {
        const box = element('div', 'session-booking session-booking--mine');
        const info = element('span', '', format(text.mine, { seats: session.myReservation.seats, total: session.myReservation.total }));
        const button = element('button', 'button button--small button-danger', text.cancel);

        box.dataset.sessionBooking = '';
        button.type = 'button';
        button.setAttribute('aria-label', format(text.cancel_label, { date: session.label }));
        button.addEventListener('click', () => askToCancel(session, box));
        box.append(info, button);

        return box;
    }

    /**
     * Anulowanie zwalnia miejsca, które od razu może zająć ktoś inny, więc przycisk zamienia się
     * na pytanie z potwierdzeniem w tym samym wierszu (tak jak usuwanie konta w panelu użytkowników).
     */
    function askToCancel(session, box) {
        const original = [...box.children];
        const question = element('p', 'session-question', format(text.cancel_question, { date: session.label }));
        const confirm = element('button', 'button button--small button-danger', text.cancel_confirm);
        const keep = element('button', 'button button--small', text.cancel_keep);

        question.id = `cancel-question-${session.id}`;
        confirm.type = 'button';
        keep.type = 'button';
        box.setAttribute('role', 'group');
        box.setAttribute('aria-labelledby', question.id);
        box.replaceChildren(question, confirm, keep);

        keep.addEventListener('click', () => {
            box.removeAttribute('role');
            box.removeAttribute('aria-labelledby');
            box.replaceChildren(...original);
            box.querySelector('button')?.focus();
        });

        confirm.addEventListener('click', () => cancel(session, box, original));
        keep.focus();
    }

    function setBusy(container, busy) {
        container.setAttribute('aria-busy', String(busy));

        for (const control of container.querySelectorAll('button, input')) {
            control.disabled = busy;
        }
    }

    async function book(session, input, form) {
        const row = rows.get(session.id);
        const seats = Number(input.value);
        const max = Number(input.max);

        setError('');
        setStatus('');
        clearRowError(row);

        if (!Number.isInteger(seats) || seats < 1 || seats > max) {
            showRowError(row, format(text.invalid_seats, { max }), input);
            input.focus();

            return;
        }

        const hadFocus = form.contains(document.activeElement);

        setBusy(form, true);

        try {
            const payload = await request('POST', reservationsUrl, { sessionId: session.id, seats });

            renderSession(payload.session, hadFocus);
            setStatus(format(text.done_booked, { date: payload.session.label, seats: payload.reservation.seats, total: payload.reservation.total }));
        } catch (error) {
            setBusy(form, false);
            showRowError(row, error.message);

            if (hadFocus) {
                form.querySelector('button')?.focus();
            }

            if (error.status === 409 || error.status === 404) {
                // dane na stronie są już nieaktualne (np. miejsca zajął ktoś inny), więc pobieramy je od nowa
                await refresh();
            }
        }
    }

    async function cancel(session, box, original) {
        const row = rows.get(session.id);
        const hadFocus = box.contains(document.activeElement);

        setError('');
        setStatus('');
        clearRowError(row);
        setBusy(box, true);

        try {
            const payload = await request('DELETE', `${reservationsUrl}/${session.myReservation.id}`);

            renderSession(payload.session, hadFocus);
            setStatus(format(text.done_cancelled, { date: payload.session.label }));
        } catch (error) {
            // rezerwacja nadal istnieje, więc zamiast pytania wraca informacja i przycisk "Anuluj"
            box.removeAttribute('role');
            box.removeAttribute('aria-labelledby');
            box.replaceChildren(...original);
            setBusy(box, false);
            showRowError(row, error.message);

            if (hadFocus) {
                box.querySelector('button')?.focus();
            }

            if (error.status === 404) {
                await refresh();
            }
        }
    }

    /** Pobiera aktualne terminy; błąd odświeżenia nie psuje strony, bo serwer wypisał już ich początkowy stan. */
    async function refresh() {
        try {
            const payload = await request('GET', sessionsUrl);

            for (const session of payload.sessions) {
                renderSession(session);
            }
        } catch (error) {
            setError(`${text.error_load} ${error.message}`);
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            refresh();
        }
    });

    refresh();
}

const root = document.querySelector('[data-reservations]');

if (root !== null) {
    initReservations(root);
}
