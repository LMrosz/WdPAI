<?php

declare(strict_types=1);

namespace Tests\Model;

use App\Model\Currency;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function testBaseCurrencyIsPolishZlotyWithRateOne(): void
    {
        $base = Currency::base();

        $this->assertSame('PLN', $base->code);
        $this->assertSame('zł', $base->symbol);
        $this->assertTrue($base->isBase());
        $this->assertSame('165.00', $base->fromPln('165.00'));
    }

    public function testAmountIsConvertedByRateAndRoundedToTwoPlaces(): void
    {
        $eur = new Currency('EUR', '€', '0.235294');

        $this->assertFalse($eur->isBase());
        $this->assertSame('38.82', $eur->fromPln('165.00'));
        $this->assertSame('21.18', $eur->fromPln('90.00'));
        $this->assertSame('0.00', $eur->fromPln('0'));
    }

    public function testRoundingIsStableForAmountsBetweenCents(): void
    {
        // 3 * 90 zł * 0,274725 = 74,17575 → 74,18
        $this->assertSame('74.18', (new Currency('USD', '$', '0.274725'))->fromPln('270.00'));
    }

    public function testPlnPerUnitIsInverseOfRate(): void
    {
        $this->assertSame(4.25, (new Currency('EUR', '€', '0.235294'))->plnPerUnit());
        $this->assertSame(3.64, (new Currency('USD', '$', '0.274725'))->plnPerUnit());
        $this->assertSame(1.0, Currency::base()->plnPerUnit());
    }
}
