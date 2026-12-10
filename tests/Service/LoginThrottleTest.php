<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Repository\FailedLoginRepositoryInterface;
use App\Service\LoginThrottle;
use PHPUnit\Framework\TestCase;

final class LoginThrottleTest extends TestCase
{
    private const NOW = 1_800_000_000;

    public function testNoFailuresMeansLoginAllowed(): void
    {
        $throttle = new LoginThrottle($this->repository([], []));

        $this->assertSame(0, $throttle->retryAfter('a@b.pl', '10.0.0.1', self::NOW));
    }

    public function testFourFailuresStillAllowLogin(): void
    {
        $times = array_map(static fn (int $i): int => self::NOW - 60 * $i, [4, 3, 2, 1]);
        $throttle = new LoginThrottle($this->repository($times, $times));

        $this->assertSame(0, $throttle->retryAfter('a@b.pl', '10.0.0.1', self::NOW));
    }

    public function testFifthFailureBlocksUntilOldestFallsOutOfWindow(): void
    {
        $times = array_map(static fn (int $i): int => self::NOW - 60 * $i, [5, 4, 3, 2, 1]);
        $throttle = new LoginThrottle($this->repository($times, $times));

        // najstarszy błąd sprzed 300 s wypada z 900-sekundowego okna za 600 s
        $this->assertSame(600, $throttle->retryAfter('a@b.pl', '10.0.0.1', self::NOW));
    }

    public function testIpLimitBlocksManyAccountsFromOneAddress(): void
    {
        $ipTimes = array_map(static fn (int $i): int => self::NOW - 10 * $i, range(20, 1));
        $throttle = new LoginThrottle($this->repository([], $ipTimes));

        $this->assertGreaterThan(0, $throttle->retryAfter('inny@b.pl', '10.0.0.1', self::NOW));
    }

    public function testEmailIsComparedCaseInsensitively(): void
    {
        $repository = $this->repository([], []);
        $throttle = new LoginThrottle($repository);

        $throttle->retryAfter('Anna@B.PL', '10.0.0.1', self::NOW);

        $this->assertSame('anna@b.pl', $repository->lastEmail);
    }

    /**
     * @param list<int> $account
     * @param list<int> $ip
     */
    private function repository(array $account, array $ip): FailedLoginRepositoryInterface
    {
        return new class ($account, $ip) implements FailedLoginRepositoryInterface {
            public ?string $lastEmail = null;

            /** @param list<int> $account @param list<int> $ip */
            public function __construct(private array $account, private array $ip)
            {
            }

            public function record(string $email, string $ipAddress, string $reason, ?string $userAgent): void
            {
            }

            public function recentForAccount(string $email, string $ipAddress, int $windowSeconds): array
            {
                $this->lastEmail = $email;

                return $this->account;
            }

            public function recentForIp(string $ipAddress, int $windowSeconds): array
            {
                return $this->ip;
            }
        };
    }
}
