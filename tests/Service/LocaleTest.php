<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\Locale;
use PHPUnit\Framework\TestCase;

final class LocaleTest extends TestCase
{
    protected function setUp(): void
    {
        unset($_COOKIE[Locale::COOKIE]);
        Locale::reset();
    }

    protected function tearDown(): void
    {
        unset($_COOKIE[Locale::COOKIE]);
        Locale::reset();
    }

    public function testDefaultLanguageIsPolishWithoutCookie(): void
    {
        $this->assertSame('pl', Locale::current());
    }

    public function testSupportedLanguageFromCookieIsUsed(): void
    {
        $_COOKIE[Locale::COOKIE] = 'en';

        $this->assertSame('en', Locale::current());
    }

    public function testUnsupportedOrMalformedCookieFallsBackToDefault(): void
    {
        foreach (['de', 'EN', '', '../en', ['en']] as $value) {
            $_COOKIE[Locale::COOKIE] = $value;
            Locale::reset();

            $this->assertSame('pl', Locale::current());
        }
    }

    public function testUseOverridesLanguageOnlyForSupportedCodes(): void
    {
        Locale::use('en');
        $this->assertSame('en', Locale::current());

        Locale::use('xx');
        $this->assertSame('pl', Locale::current());
    }

    public function testRememberRejectsUnsupportedLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Locale::remember('de');
    }

    public function testLocalReturnPathsAreAccepted(): void
    {
        $this->assertSame('/wines?type=red', Locale::safeReturnPath('/wines?type=red'));
        $this->assertSame('/', Locale::safeReturnPath('/'));
    }

    public function testExternalOrMalformedReturnPathsGoHome(): void
    {
        $bad = ['https://evil.example/', '//evil.example', '/\\evil.example', "/ok\r\nSet-Cookie: x=1", 'wines', '', null, ['/']];

        foreach ($bad as $path) {
            $this->assertSame('/', Locale::safeReturnPath($path), var_export($path, true));
        }
    }
}
