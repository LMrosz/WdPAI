<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\SiteContent;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemorySiteTextRepository;

/** Teksty zmienione w panelu (tabela site_texts) nałożone na pliki config/content*.php. */
final class SiteContentOverridesTest extends TestCase
{
    private const CONFIG = __DIR__ . '/../../config';

    protected function tearDown(): void
    {
        SiteContent::useTexts(new InMemorySiteTextRepository());
    }

    public function testPolishChangeReplacesFileText(): void
    {
        $content = SiteContent::forLocale(self::CONFIG, 'pl', ['pl' => ['home.title' => 'Nowy tytuł']]);

        $this->assertSame('Nowy tytuł', $content->text('home.title'));
    }

    public function testListChangeReplacesTheWholeList(): void
    {
        $stats = [['label' => 'Hektary', 'value' => '20 ha']];
        $content = SiteContent::forLocale(self::CONFIG, 'pl', ['pl' => ['home.stats' => $stats]]);

        $this->assertSame($stats, $content->get('home.stats'));
    }

    public function testPolishChangeOfUntranslatedTextIsVisibleInEnglish(): void
    {
        // nazwy winnicy nie ma w content.en.php, więc zmiana z polskiego formularza obowiązuje w obu językach
        $content = SiteContent::forLocale(self::CONFIG, 'en', ['pl' => ['site.name' => 'Kaer Morhen']]);

        $this->assertSame('Kaer Morhen', $content->text('site.name'));
    }

    public function testEnglishFileWinsOverPolishChangeButEnglishChangeWinsOverFile(): void
    {
        $polishOnly = SiteContent::forLocale(self::CONFIG, 'en', ['pl' => ['home.cta' => 'Zarezerwuj']]);
        $english = SiteContent::forLocale(self::CONFIG, 'en', ['pl' => ['home.cta' => 'Zarezerwuj'], 'en' => ['home.cta' => 'Book now']]);

        $this->assertNotSame('Zarezerwuj', $polishOnly->text('home.cta'));
        $this->assertSame('Book now', $english->text('home.cta'));
    }

    public function testKeysOutsideTheWhitelistAreIgnored(): void
    {
        $content = SiteContent::forLocale(self::CONFIG, 'pl', ['pl' => ['validation.required' => 'Zmienione', 'site.locale' => 'xx']]);

        $this->assertSame('To pole jest wymagane.', $content->text('validation.required'));
        $this->assertSame('pl', $content->text('site.locale'));
    }

    public function testDefaultsSkipChangesOfTheEditedLanguageOnly(): void
    {
        SiteContent::useTexts(new InMemorySiteTextRepository([
            'pl' => ['site.name' => 'Kaer Morhen'],
            'en' => ['home.cta' => 'Book now'],
        ]));

        $defaults = SiteContent::defaults('en');

        $this->assertSame('Kaer Morhen', $defaults->text('site.name'));
        $this->assertNotSame('Book now', $defaults->text('home.cta'));
        $this->assertSame('Book now', SiteContent::localized('en')->text('home.cta'));
    }
}
