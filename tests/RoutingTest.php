<?php

declare(strict_types=1);

namespace Tests;

use App\Exception\BadRequestException;
use App\Exception\NotFoundException;
use App\Routing;
use PHPUnit\Framework\TestCase;
use Tests\Support\RoutingProbeController;

final class RoutingTest extends TestCase
{
    private Routing $routing;

    protected function setUp(): void
    {
        RoutingProbeController::$calls = [];

        $this->routing = new Routing();
        $this->routing->get('/', RoutingProbeController::class, 'index');
        $this->routing->get('/wines/new', RoutingProbeController::class, 'create');
        $this->routing->get('/wines/{id}', RoutingProbeController::class, 'show');
        $this->routing->post('/wines', RoutingProbeController::class, 'create');
        $this->routing->get('/numbers/{id}', RoutingProbeController::class, 'showNumeric');
        $this->routing->get('/tastings/{tastingId}/sessions/{sessionId}', RoutingProbeController::class, 'nested');
        $this->routing->delete('/api/items/{id}', RoutingProbeController::class, 'show');
        $this->routing->get('/a.b', RoutingProbeController::class, 'index');
    }

    /** @return list<array{action: string, parameters: array<string, mixed>}> */
    private function dispatch(string $method, string $uri): array
    {
        $this->routing->dispatch($method, $uri);

        return RoutingProbeController::$calls;
    }

    public function testStaticRouteCallsItsAction(): void
    {
        $this->assertSame([['action' => 'index', 'parameters' => []]], $this->dispatch('GET', '/'));
    }

    public function testPathParameterReachesTheActionAsText(): void
    {
        $this->assertSame([['action' => 'show', 'parameters' => ['id' => '42']]], $this->dispatch('GET', '/wines/42'));
    }

    public function testSeveralParametersAreMatchedByName(): void
    {
        $calls = $this->dispatch('GET', '/tastings/3/sessions/17');

        $this->assertSame(['tastingId' => '3', 'sessionId' => '17'], $calls[0]['parameters']);
    }

    public function testQueryStringIsIgnoredWhenMatching(): void
    {
        $this->assertSame('index', $this->dispatch('GET', '/?type=red')[0]['action']);
        $this->assertSame('42', $this->dispatch('GET', '/wines/42?return=%2F')[1]['parameters']['id']);
    }

    public function testFixedSegmentRegisteredFirstWinsOverParameter(): void
    {
        $this->assertSame('create', $this->dispatch('GET', '/wines/new')[0]['action']);
    }

    public function testSameAddressWithAnotherMethodUsesItsOwnRoute(): void
    {
        $this->assertSame('create', $this->dispatch('POST', '/wines')[0]['action']);
        $this->assertSame('show', $this->dispatch('DELETE', '/api/items/5')[1]['action']);
    }

    public function testMethodWithoutRouteIsNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        $this->dispatch('PUT', '/wines/1');
    }

    public function testUnknownPathIsNotFoundWith404(): void
    {
        try {
            $this->dispatch('GET', '/does-not-exist');
            $this->fail('Expected NotFoundException');
        } catch (NotFoundException $exception) {
            $this->assertSame(404, $exception->statusCode());
            $this->assertSame([], RoutingProbeController::$calls);
        }
    }

    public function testParameterDoesNotSpanSlashes(): void
    {
        $this->expectException(NotFoundException::class);

        $this->dispatch('GET', '/wines/1/extra');
    }

    public function testPathMustMatchWholeNotPrefix(): void
    {
        $this->expectException(NotFoundException::class);

        $this->dispatch('GET', '/wines');
    }

    public function testDotInPathIsLiteralNotRegexWildcard(): void
    {
        $this->assertSame('index', $this->dispatch('GET', '/a.b')[0]['action']);

        $this->expectException(NotFoundException::class);
        $this->dispatch('GET', '/axb');
    }

    public function testWrongIdFormatIsBadRequestNotNotFound(): void
    {
        try {
            $this->dispatch('GET', '/numbers/abc');
            $this->fail('Expected BadRequestException');
        } catch (BadRequestException $exception) {
            $this->assertSame(400, $exception->statusCode());
        }
    }

    public function testValidIdFormatReachesActionAsInteger(): void
    {
        $this->assertSame(['id' => 999], $this->dispatch('GET', '/numbers/999')[0]['parameters']);
    }

    public function testControllerOutsideTheApplicationIsRejected(): void
    {
        $routing = new Routing();
        $routing->get('/evil', \ArrayObject::class, 'count');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid controller');

        $routing->dispatch('GET', '/evil');
    }
}
