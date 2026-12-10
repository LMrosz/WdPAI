<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\Formatter;
use PHPUnit\Framework\TestCase;
use Tests\Support\ContentFactory;

final class FormatterTest extends TestCase
{
    public function testPolishPriceUsesCommaAndZlotySign(): void
    {
        $pl = ContentFactory::for('pl');

        $this->assertSame('165 zł', Formatter::price('165.00', $pl));
        $this->assertSame('72,50 zł', Formatter::price('72.50', $pl));
        $this->assertSame('1 250 zł', Formatter::price('1250.00', $pl));
    }

    public function testEnglishPriceUsesPointAndPlnPrefix(): void
    {
        $en = ContentFactory::for('en');

        $this->assertSame('PLN 165', Formatter::price('165.00', $en));
        $this->assertSame('PLN 72.50', Formatter::price('72.50', $en));
        $this->assertSame('PLN 1,250', Formatter::price('1250.00', $en));
    }

    public function testNumberFollowsDecimalSeparatorOfLanguage(): void
    {
        $this->assertSame('13,5', Formatter::number(13.5, 1, ContentFactory::for('pl')));
        $this->assertSame('13.5', Formatter::number(13.5, 1, ContentFactory::for('en')));
    }

    public function testNumberForInputDropsInsignificantZeros(): void
    {
        $pl = ContentFactory::for('pl');
        $en = ContentFactory::for('en');

        $this->assertSame('165', Formatter::numberForInput(165.0, $pl));
        $this->assertSame('72,5', Formatter::numberForInput(72.5, $pl));
        $this->assertSame('72.5', Formatter::numberForInput(72.5, $en));
    }

    public function testPolishDurationHasCorrectPluralForms(): void
    {
        $pl = ContentFactory::for('pl');
        $expected = [
            45 => '45 min',
            60 => '1 godzina',
            90 => '1,5 godziny',
            120 => '2 godziny',
            180 => '3 godziny',
            300 => '5 godzin',
            720 => '12 godzin',
            780 => '13 godzin',
            1320 => '22 godziny',
        ];

        foreach ($expected as $minutes => $label) {
            $this->assertSame($label, Formatter::duration($minutes, $pl), (string) $minutes);
        }
    }

    public function testEnglishDurationUsesSingularOnlyForOneHour(): void
    {
        $en = ContentFactory::for('en');

        $this->assertSame('45 min', Formatter::duration(45, $en));
        $this->assertSame('1 hour', Formatter::duration(60, $en));
        $this->assertSame('1.5 hours', Formatter::duration(90, $en));
        $this->assertSame('3 hours', Formatter::duration(180, $en));
    }

    public function testDateTimeIsShownInWineryTimeZoneInBothLanguages(): void
    {
        // 13:00 UTC to 14:00 w Warszawie (czas zimowy)
        $moment = new \DateTimeImmutable('2026-12-05 13:00:00', new \DateTimeZone('UTC'));

        $this->assertSame('5 grudnia 2026, 14:00', Formatter::dateTime($moment, ContentFactory::for('pl')));
        $this->assertSame('December 5, 2026, 14:00', Formatter::dateTime($moment, ContentFactory::for('en')));
    }

    public function testDateTimeUsesSummerTime(): void
    {
        $moment = new \DateTimeImmutable('2026-07-04 12:30:00', new \DateTimeZone('UTC'));

        $this->assertSame('4 lipca 2026, 14:30', Formatter::dateTime($moment, ContentFactory::for('pl')));
    }
}
