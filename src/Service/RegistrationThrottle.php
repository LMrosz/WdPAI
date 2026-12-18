<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\RegistrationAttemptRepositoryInterface;

/**
 * Limity rejestracji (ochrona przed zakładaniem kont seriami i przed zasypywaniem czyjejś skrzynki).
 *
 *   * Z jednego adresu IP: najwyżej MAX_ATTEMPTS_PER_IP prób w oknie WINDOW_SECONDS, potem 429 z Retry-After.
 *     Liczą się tylko próby, które przeszły walidację formularza (to one liczą skrót hasła i wysyłają e-mail).
 *   * Na adres, który ma już konto: wiadomość o próbie rejestracji najwyżej raz na NOTICE_INTERVAL_SECONDS.
 *     Odpowiedź strony jest przy tym taka sama, więc formularz nadal nie zdradza, czy konto istnieje.
 *
 * Adres IP pochodzi z REMOTE_ADDR (tak jak w LoginThrottle), a nie z nagłówków, które klient może podrobić.
 */
final class RegistrationThrottle
{
    public const WINDOW_SECONDS = 3600;
    public const MAX_ATTEMPTS_PER_IP = 5;
    public const NOTICE_INTERVAL_SECONDS = 3600;

    public function __construct(private readonly RegistrationAttemptRepositoryInterface $attempts)
    {
    }

    /** Ile sekund trzeba poczekać z kolejną rejestracją z tego IP; 0 oznacza, że wolno. */
    public function retryAfter(string $ipAddress, ?int $now = null): int
    {
        $now ??= time();
        $times = $this->attempts->recentForIp($ipAddress, self::WINDOW_SECONDS);
        $excess = count($times) - self::MAX_ATTEMPTS_PER_IP;

        if ($excess < 0) {
            return 0;
        }

        // czekamy, aż najstarsza próba ponad limit wypadnie z okna
        return max(1, $times[$excess] + self::WINDOW_SECONDS - $now);
    }

    /** Czy wolno wysłać właścicielowi adresu wiadomość o kolejnej próbie rejestracji. */
    public function mayNotify(string $email, ?int $now = null): bool
    {
        $now ??= time();
        $last = $this->attempts->lastNoticeFor(strtolower($email));

        return $last === null || $now - $last >= self::NOTICE_INTERVAL_SECONDS;
    }

    /** Zapisuje próbę rejestracji (bez hasła); $noticeSent = do właściciela adresu poszła wiadomość. */
    public function record(string $email, string $ipAddress, bool $noticeSent = false): void
    {
        $this->attempts->record(strtolower($email), $ipAddress, $noticeSent);
    }
}
