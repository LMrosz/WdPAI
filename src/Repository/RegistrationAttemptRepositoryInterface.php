<?php

declare(strict_types=1);

namespace App\Repository;

/** Próby rejestracji (tabela registration_attempts) do limitów w RegistrationThrottle. Nigdy nie zawiera haseł. */
interface RegistrationAttemptRepositoryInterface
{
    /** Zapisuje próbę: adres e-mail (małymi literami), adres IP i to, czy do właściciela adresu poszła wiadomość. */
    public function record(string $email, string $ipAddress, bool $noticeSent): void;

    /**
     * Czasy (rosnąco) prób z ostatnich $windowSeconds sekund z jednego adresu IP.
     *
     * @return list<int> znaczniki czasu UNIX
     */
    public function recentForIp(string $ipAddress, int $windowSeconds): array;

    /** Czas (UNIX) ostatniej wiadomości "próba rejestracji na Twój adres" wysłanej na ten e-mail albo null. */
    public function lastNoticeFor(string $email): ?int;
}
