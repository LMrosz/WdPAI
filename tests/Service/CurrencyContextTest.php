<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Model\Currency;
use App\Repository\CurrencyRepositoryInterface;
use App\Service\CurrencyContext;
use PHPUnit\Framework\TestCase;

/** Waluta bieżącego żądania: ciasteczko z kodem ze słownika, w innym razie złoty (bez odczytu z bazy). */
final class CurrencyContextTest extends TestCase
{
    protected function setUp(): void
    {
        unset($_COOKIE[CurrencyContext::COOKIE]);
        CurrencyContext::reset($this->repository());
    }

    protected function tearDown(): void
    {
        unset($_COOKIE[CurrencyContext::COOKIE]);
        CurrencyContext::reset();
    }

    private function repository(bool $failing = false): CurrencyRepositoryInterface
    {
        return new class ($failing) implements CurrencyRepositoryInterface {
            public function __construct(private readonly bool $failing)
            {
            }

            public function findAll(): array
            {
                if ($this->failing) {
                    throw new \RuntimeException('database down');
                }

                return [Currency::base(), new Currency('EUR', '€', '0.235294'), new Currency('USD', '$', '0.274725')];
            }

            public function findByCode(string $code): ?Currency
            {
                foreach ($this->findAll() as $currency) {
                    if ($currency->code === $code) {
                        return $currency;
                    }
                }

                return null;
            }
        };
    }

    public function testDefaultCurrencyIsZlotyWithoutCookie(): void
    {
        $this->assertSame('PLN', CurrencyContext::current()->code);
    }

    public function testCurrencyFromCookieIsUsed(): void
    {
        $_COOKIE[CurrencyContext::COOKIE] = 'EUR';

        $this->assertSame('EUR', CurrencyContext::current()->code);
        $this->assertSame('0.235294', CurrencyContext::current()->ratePerPln);
    }

    public function testUnknownOrMalformedCookieFallsBackToZloty(): void
    {
        foreach (['XYZ', 'eur', '', 'EUR; DROP TABLE'] as $value) {
            $_COOKIE[CurrencyContext::COOKIE] = $value;
            CurrencyContext::reset($this->repository());

            $this->assertSame('PLN', CurrencyContext::current()->code, $value);
        }
    }

    public function testFindIgnoresCaseAndRejectsUnknownCodes(): void
    {
        $this->assertSame('USD', CurrencyContext::find('usd')?->code);
        $this->assertNull(CurrencyContext::find('xyz'));
    }

    public function testAvailableCurrenciesComeInDictionaryOrder(): void
    {
        $codes = array_map(static fn (Currency $currency): string => $currency->code, CurrencyContext::available());

        $this->assertSame(['PLN', 'EUR', 'USD'], $codes);
    }

    public function testDatabaseFailureLeavesOnlyZloty(): void
    {
        $_COOKIE[CurrencyContext::COOKIE] = 'EUR';
        CurrencyContext::reset($this->repository(failing: true));

        $this->assertCount(1, CurrencyContext::available());
        $this->assertSame('PLN', CurrencyContext::current()->code);
    }
}
