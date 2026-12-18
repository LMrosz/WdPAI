<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Repository\RegistrationAttemptRepositoryInterface;
use App\Service\RegistrationThrottle;
use PHPUnit\Framework\TestCase;

final class RegistrationThrottleTest extends TestCase
{
    private const NOW = 1_800_000_000;

    public function testFirstAttemptsFromAnIpAreAllowed(): void
    {
        $times = array_map(static fn (int $i): int => self::NOW - 60 * $i, [4, 3, 2, 1]);
        $throttle = new RegistrationThrottle($this->repository($times));

        $this->assertSame(0, $throttle->retryAfter('10.0.0.1', self::NOW));
    }

    public function testFifthAttemptBlocksUntilOldestFallsOutOfWindow(): void
    {
        $times = array_map(static fn (int $i): int => self::NOW - 60 * $i, [10, 8, 6, 4, 2]);
        $throttle = new RegistrationThrottle($this->repository($times));

        // najstarsza próba sprzed 600 s wypada z godzinnego okna za 3000 s
        $this->assertSame(3000, $throttle->retryAfter('10.0.0.1', self::NOW));
    }

    public function testNoticeIsAllowedWhenNoneWasSent(): void
    {
        $throttle = new RegistrationThrottle($this->repository([], null));

        $this->assertTrue($throttle->mayNotify('anna@b.pl', self::NOW));
    }

    public function testSecondNoticeWithinAnHourIsSuppressed(): void
    {
        $throttle = new RegistrationThrottle($this->repository([], self::NOW - 600));

        $this->assertFalse($throttle->mayNotify('anna@b.pl', self::NOW));
    }

    public function testNoticeIsAllowedAgainAfterAnHour(): void
    {
        $throttle = new RegistrationThrottle($this->repository([], self::NOW - 3600));

        $this->assertTrue($throttle->mayNotify('anna@b.pl', self::NOW));
    }

    public function testEmailIsStoredAndComparedInLowerCase(): void
    {
        $repository = $this->repository([], null);
        $throttle = new RegistrationThrottle($repository);

        $throttle->mayNotify('Anna@B.PL', self::NOW);
        $throttle->record('Anna@B.PL', '10.0.0.1', true);

        $this->assertSame(['anna@b.pl', 'anna@b.pl'], $repository->emails);
        $this->assertSame([true], $repository->notices);
    }

    /** @param list<int> $ipTimes */
    private function repository(array $ipTimes, ?int $lastNotice = null): RegistrationAttemptRepositoryInterface
    {
        return new class ($ipTimes, $lastNotice) implements RegistrationAttemptRepositoryInterface {
            /** @var list<string> */
            public array $emails = [];

            /** @var list<bool> */
            public array $notices = [];

            /** @param list<int> $ipTimes */
            public function __construct(private array $ipTimes, private ?int $lastNotice)
            {
            }

            public function record(string $email, string $ipAddress, bool $noticeSent): void
            {
                $this->emails[] = $email;
                $this->notices[] = $noticeSent;
            }

            public function recentForIp(string $ipAddress, int $windowSeconds): array
            {
                return $this->ipTimes;
            }

            public function lastNoticeFor(string $email): ?int
            {
                $this->emails[] = $email;

                return $this->lastNotice;
            }
        };
    }
}
