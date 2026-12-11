<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\PreferenceCookie;
use PHPUnit\Framework\TestCase;

final class PreferenceCookieTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_COOKIE['lang']);
    }

    public function testMissingCookieReadsAsNull(): void
    {
        unset($_COOKIE['lang']);

        $this->assertNull(PreferenceCookie::read('lang'));
    }

    public function testTextCookieIsReturnedAsIs(): void
    {
        $_COOKIE['lang'] = 'en';

        $this->assertSame('en', PreferenceCookie::read('lang'));
    }

    public function testNonTextCookieValueReadsAsNull(): void
    {
        $_COOKIE['lang'] = ['en'];

        $this->assertNull(PreferenceCookie::read('lang'));
    }
}
