<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

/** Próby rejestracji w PostgreSQL. Cały SQL tej tabeli jest tutaj, zawsze z parametrami. */
final class PostgresRegistrationAttemptRepository implements RegistrationAttemptRepositoryInterface
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function record(string $email, string $ipAddress, bool $noticeSent): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO registration_attempts (email, ip_address, notice_sent) VALUES (:email, :ip, :notice)'
        );
        $statement->bindValue('email', $email);
        $statement->bindValue('ip', $ipAddress);
        $statement->bindValue('notice', $noticeSent, PDO::PARAM_BOOL);
        $statement->execute();
    }

    public function recentForIp(string $ipAddress, int $windowSeconds): array
    {
        $statement = $this->database->prepare(
            'SELECT EXTRACT(EPOCH FROM attempted_at)::bigint
             FROM registration_attempts
             WHERE ip_address = :ip
               AND attempted_at > CURRENT_TIMESTAMP - make_interval(secs => :window)
             ORDER BY attempted_at'
        );
        $statement->bindValue('ip', $ipAddress);
        $statement->bindValue('window', $windowSeconds, PDO::PARAM_INT);
        $statement->execute();

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function lastNoticeFor(string $email): ?int
    {
        $statement = $this->database->prepare(
            'SELECT EXTRACT(EPOCH FROM MAX(attempted_at))::bigint
             FROM registration_attempts
             WHERE email = :email AND notice_sent'
        );
        $statement->execute(['email' => $email]);
        $value = $statement->fetchColumn();

        return $value === null || $value === false ? null : (int) $value;
    }
}
