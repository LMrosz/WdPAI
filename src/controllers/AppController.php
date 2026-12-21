<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\BadRequestException;
use App\Exception\ForbiddenException;
use App\Exception\UnauthorizedException;
use App\Model\Permission;
use App\Model\Role;
use App\Model\User;
use App\Repository\PostgresUserRepository;
use App\Repository\UserRepositoryInterface;
use App\Service\CurrencyContext;
use App\Service\Formatter;
use App\Service\Locale;
use App\Service\Session;
use App\Service\SiteContent;
use App\Service\Validator;

abstract class AppController
{
    private ?UserRepositoryInterface $userRepository = null;

    /**
     * Renderuje widok. Przy $withLayout widok zawiera tylko <main>, a resztę strony
     * (head, nagłówek, stopkę, skrypty) dokłada views/layout.html.php.
     */
    protected function render(string $template, array $variables = [], bool $withLayout = false): void
    {
        $viewsPath = dirname(__DIR__, 2) . '/public/views/';
        $templatePath = $viewsPath . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $content = $this->content();

        $variables += $this->sharedViewVariables($content);

        extract($variables, EXTR_SKIP);

        if (!$withLayout) {
            require $templatePath;

            return;
        }

        ob_start();
        require $templatePath;
        $main = (string) ob_get_clean();

        $flash = $this->takeFlash($content);

        require $viewsPath . 'layout.html.php';
    }

    /**
     * Zmienne dostępne w każdym widoku.
     *
     * @return array<string, mixed>
     */
    private function sharedViewVariables(SiteContent $content): array
    {
        // $content, $t (tekst z escapowaniem), $e (escapowanie), $csrf (token do formularzy POST)
        // i $authUser (dane z sesji albo null) są dostępne w każdym widoku
        return [
            'content' => $content,
            't' => static fn (string $key, array $replace = []): string => self::escape($content->text($key, $replace)),
            'e' => static fn (mixed $value): string => self::escape($value),
            'csrf' => fn (): string => $this->csrfToken(),
            'authUser' => Session::user(),
            'locale' => Locale::current(),
            // waluta cen i waluty do wyboru w nagłówku (przy awarii bazy tylko złoty)
            'currency' => CurrencyContext::current(),
            'currencies' => CurrencyContext::available(),
            'currencyNote' => $this->currencyNote($content),
            // adres bieżącej strony: po zmianie języka wracamy właśnie na niego
            'currentPath' => Locale::safeReturnPath($_SERVER['REQUEST_URI'] ?? '/'),
            'canManageUsers' => $this->can(Permission::ManageUsers),
            'canManageContent' => $this->can(Permission::ManageContent),
        ];
    }

    /** Komunikat zapisany przez flash() przed przekierowaniem pokazuje się raz, na kolejnej stronie. */
    private function takeFlash(SiteContent $content): ?string
    {
        $flashKey = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return is_string($flashKey) ? $content->text($flashKey) : null;
    }

    /** Objaśnienie przeliczenia cen pod listami (puste dla złotego, w którym ceny są zapisane w bazie). */
    private function currencyNote(SiteContent $content): string
    {
        $currency = CurrencyContext::current();

        if ($currency->isBase()) {
            return '';
        }

        return $content->text('currency.note', [
            'code' => $currency->code,
            'rate' => Formatter::number($currency->plnPerUnit(), 2, $content),
        ]);
    }

    /** Teksty i dane marki winnicy w języku bieżącego żądania (config/content.php + config/content.<język>.php). */
    protected function content(): SiteContent
    {
        return SiteContent::current();
    }

    /** Tekst z treści (bez escapowania) — np. do tytułu strony przekazywanego do widoku. */
    protected function text(string $key, array $replace = []): string
    {
        return $this->content()->text($key, $replace);
    }

    private static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Wartość pola z POST jako tekst; brak pola albo tablica (np. email[]=x) daje pusty tekst.
     * Tekst, który nie jest poprawnym UTF-8 (np. wysłany w kodowaniu Windows-1250), to błąd klienta (400):
     * bez tego sprawdzenia trafiłby do PostgreSQL i skończył się błędem bazy (500).
     */
    protected function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        if (!is_string($value)) {
            return '';
        }

        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new BadRequestException('Field "' . $key . '" is not valid UTF-8');
        }

        return $value;
    }

    /**
     * Zamienia błędy walidatora na komunikaty z config/content.php (validation.<reguła>).
     *
     * @return array<string, string> nazwa pola => komunikat
     */
    protected function validationMessages(Validator $validator): array
    {
        $messages = [];

        foreach ($validator->errors() as $field => $error) {
            $messages[$field] = $this->text('validation.' . $error['rule'], $error['params']);
        }

        return $messages;
    }

    /** Id z adresu (/wines/{id}) jako liczba; coś innego niż dodatnia liczba całkowita to błąd klienta (400). */
    protected function idFromPath(string $id): int
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            throw new BadRequestException('Id must be a positive integer, got "' . $id . '"');
        }

        return (int) $id;
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /**
     * Przekierowanie po udanym żądaniu POST (303 See Other → przeglądarka wykona GET).
     * Kończy skrypt, żeby kod za przekierowaniem nigdy się nie wykonał. Ścieżka musi być adresem
     * wewnątrz aplikacji (zaczynać się od jednego "/"), więc nie da się przekierować na obcą stronę.
     */
    protected function redirect(string $path): never
    {
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            throw new \InvalidArgumentException('Redirect target must be a local path.');
        }

        header('Location: ' . $path, true, 303);
        exit;
    }

    /** Zapamiętuje komunikat (klucz z config/content.php, "flash.*"), który pokaże się po przekierowaniu. */
    protected function flash(string $contentKey): void
    {
        $_SESSION['flash'] = $contentKey;
    }

    protected function isLoggedIn(): bool
    {
        return Session::user() !== null;
    }

    /** Rola z sesji — tylko do decydowania, co pokazać w widoku; o dostępie rozstrzyga requirePermission(). */
    protected function sessionRole(): ?Role
    {
        $user = Session::user();

        return $user === null ? null : Role::tryFrom((string) $user['role']);
    }

    /** Czy zalogowany użytkownik ma uprawnienie według roli z sesji (np. czy pokazać przycisk "Dodaj"). */
    protected function can(Permission $permission): bool
    {
        return $this->sessionRole()?->can($permission) ?? false;
    }

    /** Akcje dla zalogowanych zaczynają się od tego wywołania; bez sesji rzuca UnauthorizedException (401). */
    protected function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            throw new UnauthorizedException('Login required');
        }
    }

    /**
     * Zalogowany użytkownik odczytany z bazy (świeża rola i istnienie konta, a nie sama sesja).
     * Gdy konto zostało usunięte, sesja jest niszczona, a wynik to 401.
     */
    protected function requireUser(): User
    {
        $this->requireLogin();

        $user = $this->users()->findById((int) Session::user()['id']);

        if ($user === null) {
            Session::destroy();

            throw new UnauthorizedException('Account no longer exists');
        }

        // blokada działa od razu: zablokowany użytkownik traci sesję przy następnym żądaniu
        if ($user->isBlocked) {
            Session::destroy();

            throw new UnauthorizedException('Account is blocked');
        }

        return $user;
    }

    /** Jak requireUser(), a dodatkowo rola musi mieć uprawnienie; w przeciwnym razie 403. */
    protected function requirePermission(Permission $permission): User
    {
        $user = $this->requireUser();

        if (!$user->role->can($permission)) {
            throw new ForbiddenException('Role ' . $user->role->value . ' lacks ' . $permission->value);
        }

        return $user;
    }

    /**
     * Przy wymuszonym HTTPS (FORCE_HTTPS=1) odmawia obsługi żądania przez zwykłe HTTP (403).
     * Zwykle nginx przekierowuje HTTP na HTTPS, zanim żądanie dotrze do PHP; to druga linia obrony,
     * gdyby aplikacja została udostępniona inaczej. Dane logowania nie mogą wędrować jawnym tekstem.
     */
    protected function requireSecureConnection(): void
    {
        if (Session::httpsRequired() && !Session::isHttps()) {
            throw new ForbiddenException('HTTPS is required');
        }
    }

    /** Token CSRF sesji (tworzony przy pierwszym użyciu); trafia do ukrytego pola każdego formularza POST. */
    protected function csrfToken(): string
    {
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    protected function isCsrfTokenValid(string $token): bool
    {
        $expected = $_SESSION['csrf_token'] ?? null;

        return is_string($expected) && $token !== '' && hash_equals($expected, $token);
    }

    /** Pierwsze wywołanie w każdej akcji POST: żądanie bez poprawnego tokenu kończy się błędem 403. */
    protected function requireValidCsrf(): void
    {
        if (!$this->isCsrfTokenValid($this->postString('csrf_token'))) {
            throw new ForbiddenException('Invalid CSRF token');
        }
    }

    /**
     * Zabezpieczenie CSRF dla żądań z Fetch API (PATCH, DELETE, POST z JSON): token sesji musi
     * przyjść w nagłówku X-CSRF-Token. Przeglądarka dołącza go z JavaScriptu, a strona z innej
     * domeny nie zna tokenu i nie może dodać własnego nagłówka bez zgody serwera (CORS).
     */
    protected function requireValidCsrfHeader(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!is_string($token) || !$this->isCsrfTokenValid($token)) {
            throw new ForbiddenException('Invalid CSRF token');
        }
    }

    /**
     * Odpowiedź JSON z kodem HTTP. Odpowiedzi API zawierają dane konkretnego użytkownika, więc
     * przeglądarka i pośrednicy nie mogą ich zapamiętywać (Cache-Control: no-store).
     * Znaczniki HTML w tekstach są zapisane jako \u003C, więc JSON wstawiony w stronę nie otworzy tagu.
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR,
        );
    }

    /** 204 No Content: akcja się udała i nie ma nic do odesłania (np. po DELETE). */
    protected function noContent(): void
    {
        http_response_code(204);
        header('Cache-Control: no-store');
    }

    /**
     * Treść żądania JSON jako tablica asocjacyjna. Zły Content-Type, nieprawidłowy JSON albo
     * wartość inna niż obiekt to błąd klienta (400); typy pól sprawdza dopiero akcja.
     *
     * @return array<string, mixed>
     */
    protected function jsonBody(): array
    {
        $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

        if (!str_starts_with($type, 'application/json')) {
            throw new BadRequestException('Content-Type must be application/json');
        }

        $body = json_decode((string) file_get_contents('php://input'), true);

        if (!is_array($body) || array_is_list($body) && $body !== []) {
            throw new BadRequestException('Request body must be a JSON object');
        }

        return $body;
    }

    protected function users(): UserRepositoryInterface
    {
        return $this->userRepository ??= PostgresUserRepository::instance();
    }
}