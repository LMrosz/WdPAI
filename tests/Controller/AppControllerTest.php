<?php

declare(strict_types=1);

namespace Tests\Controller;

use App\Exception\BadRequestException;
use App\Exception\ForbiddenException;
use App\Exception\UnauthorizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\ControllerProbe;

/** Wspólne zabezpieczenia kontrolerów: token CSRF w formularzach i API, odczyt pól, id z adresu, przekierowania. */
final class AppControllerTest extends TestCase
{
    private ControllerProbe $controller;
    private array $session;
    private array $post;
    private array $server;

    protected function setUp(): void
    {
        $this->session = $_SESSION ?? [];
        $this->post = $_POST;
        $this->server = $_SERVER;
        $_SESSION = [];
        $_POST = [];
        $this->controller = new ControllerProbe();
    }

    protected function tearDown(): void
    {
        $_SESSION = $this->session;
        $_POST = $this->post;
        $_SERVER = $this->server;
    }

    public function testTokenIsRandomHexStoredInSessionAndStable(): void
    {
        $token = $this->controller->token();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, $_SESSION['csrf_token']);
        $this->assertSame($token, $this->controller->token());
    }

    public function testFormWithSessionTokenPasses(): void
    {
        $_POST['csrf_token'] = $this->controller->token();

        $this->controller->checkCsrf();

        $this->addToAssertionCount(1);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidFormTokens(): iterable
    {
        yield 'brak pola' => [null];
        yield 'pusty tekst' => [''];
        yield 'inny token' => [str_repeat('a', 64)];
        yield 'tablica zamiast tekstu' => [['x']];
    }

    #[DataProvider('invalidFormTokens')]
    public function testFormWithoutMatchingTokenIsForbidden(mixed $sent): void
    {
        $this->controller->token();

        if ($sent !== null) {
            $_POST['csrf_token'] = $sent;
        }

        $this->expectException(ForbiddenException::class);

        $this->controller->checkCsrf();
    }

    public function testTokenIsRejectedWhenSessionHasNone(): void
    {
        $_POST['csrf_token'] = '';

        try {
            $this->controller->checkCsrf();
            $this->fail('Expected ForbiddenException');
        } catch (ForbiddenException $exception) {
            $this->assertSame(403, $exception->statusCode());
        }
    }

    public function testApiRequestWithTokenInHeaderPasses(): void
    {
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $this->controller->token();

        $this->controller->checkCsrfHeader();

        $this->addToAssertionCount(1);
    }

    public function testApiRequestWithoutOrWithWrongHeaderIsForbidden(): void
    {
        $this->controller->token();
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);

        try {
            $this->controller->checkCsrfHeader();
            $this->fail('Expected ForbiddenException without header');
        } catch (ForbiddenException) {
        }

        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'nie-ten-token';
        $this->expectException(ForbiddenException::class);

        $this->controller->checkCsrfHeader();
    }

    public function testTokenFromFormFieldDoesNotCountForApi(): void
    {
        $_POST['csrf_token'] = $this->controller->token();
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);

        $this->expectException(ForbiddenException::class);

        $this->controller->checkCsrfHeader();
    }

    public function testPostFieldIsReadAsText(): void
    {
        $_POST['email'] = 'gosc@example.com';

        $this->assertSame('gosc@example.com', $this->controller->field('email'));
        $this->assertSame('', $this->controller->field('missing'));
    }

    public function testArrayInsteadOfTextIsTreatedAsEmpty(): void
    {
        $_POST['email'] = ['a@example.com'];

        $this->assertSame('', $this->controller->field('email'));
    }

    public function testTextOutsideUtf8IsBadRequest(): void
    {
        $_POST['name'] = "Gra\xBFyna"; // "Grażyna" w Windows-1250

        $this->expectException(BadRequestException::class);

        $this->controller->field('name');
    }

    public function testPositiveIntegerIdIsAccepted(): void
    {
        $this->assertSame(7, $this->controller->id('7'));
        $this->assertSame(1200, $this->controller->id('1200'));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidIds(): iterable
    {
        yield 'tekst' => ['abc'];
        yield 'zero' => ['0'];
        yield 'ujemne' => ['-1'];
        yield 'ułamek' => ['1.5'];
        yield 'spacja' => [' 1'];
        yield 'pusty' => [''];
        yield 'SQL' => ["1' OR '1'='1"];
    }

    #[DataProvider('invalidIds')]
    public function testIdInWrongFormatIsBadRequest(string $id): void
    {
        try {
            $this->controller->id($id);
            $this->fail('Expected BadRequestException for ' . var_export($id, true));
        } catch (BadRequestException $exception) {
            $this->assertSame(400, $exception->statusCode());
        }
    }

    public function testProtectedActionWithoutSessionIsUnauthorized(): void
    {
        try {
            $this->controller->login();
            $this->fail('Expected UnauthorizedException');
        } catch (UnauthorizedException $exception) {
            $this->assertSame(401, $exception->statusCode());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function externalRedirects(): iterable
    {
        yield 'pełny adres' => ['https://evil.example/'];
        yield 'adres bez schematu' => ['//evil.example/login'];
        yield 'ścieżka względna' => ['account'];
    }

    #[DataProvider('externalRedirects')]
    public function testRedirectOutsideTheApplicationIsRefused(string $target): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->controller->goTo($target);
    }

    public function testApiBodyWithoutJsonContentTypeIsBadRequest(): void
    {
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

        $this->expectException(BadRequestException::class);

        $this->controller->body();
    }
}
