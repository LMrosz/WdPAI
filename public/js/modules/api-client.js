/*
 * Wspólny klient żądań do API JSON (Fetch API) dla panelu użytkowników i rezerwacji degustacji.
 * Jedno miejsce dokłada nagłówki (w tym token CSRF), limit czasu i zamienia każdą porażkę
 * (brak sieci, odpowiedź inna niż 2xx) na ApiError z gotowym tekstem do pokazania.
 */

const REQUEST_TIMEOUT_MS = 15000;

/** Błąd żądania do API: message to tekst do pokazania, status to kod HTTP (0 = brak połączenia). */
export class ApiError extends Error {
    constructor(message, status) {
        super(message);
        this.status = status;
    }
}

/**
 * @param {{csrfToken?: string|null, errorNetwork: string, errorUnknown: string}} options
 *        csrfToken: token dla żądań zmieniających dane (null dla gościa, który tylko czyta),
 *        errorNetwork i errorUnknown: teksty z katalogu tłumaczeń.
 * @returns {(method: string, url: string, body?: Object) => Promise<Object|null>}
 *          zwraca zdekodowany JSON albo null (odpowiedź 204 lub bez JSON-a)
 */
export function createApiClient({ csrfToken = null, errorNetwork, errorUnknown }) {
    return async function request(method, url, body = undefined) {
        const headers = { Accept: 'application/json' };
        const options = { method, headers, credentials: 'same-origin' };

        if (csrfToken !== null) {
            headers['X-CSRF-Token'] = csrfToken;
        }

        if (typeof AbortSignal.timeout === 'function') {
            options.signal = AbortSignal.timeout(REQUEST_TIMEOUT_MS);
        }

        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        let response;

        try {
            response = await fetch(url, options);
        } catch (error) {
            // brak sieci, przerwane połączenie albo przekroczony czas
            throw new ApiError(errorNetwork, 0);
        }

        if (response.status === 204) {
            return null;
        }

        let payload = null;

        try {
            payload = await response.json();
        } catch (error) {
            // odpowiedź nie jest JSON-em (np. awaria serwera www), zostaje komunikat ogólny
        }

        if (!response.ok) {
            throw new ApiError(payload?.error?.message ?? errorUnknown, response.status);
        }

        return payload;
    };
}
