<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Controller\AppController;

/**
 * Kontroler do testów routera: zapisuje, która akcja została wywołana i z jakimi parametrami.
 * Router tworzy kontroler sam (new $controllerClass()), dlatego wynik trafia do pola statycznego.
 */
final class RoutingProbeController extends AppController
{
    /** @var list<array{action: string, parameters: array<string, mixed>}> */
    public static array $calls = [];

    public function index(): void
    {
        self::$calls[] = ['action' => 'index', 'parameters' => []];
    }

    public function create(): void
    {
        self::$calls[] = ['action' => 'create', 'parameters' => []];
    }

    public function show(string $id): void
    {
        self::$calls[] = ['action' => 'show', 'parameters' => ['id' => $id]];
    }

    /** Akcja jak w WineController::show: format id sprawdza kontroler (400), a nie router (404). */
    public function showNumeric(string $id): void
    {
        self::$calls[] = ['action' => 'showNumeric', 'parameters' => ['id' => $this->idFromPath($id)]];
    }

    public function nested(string $tastingId, string $sessionId): void
    {
        self::$calls[] = ['action' => 'nested', 'parameters' => ['tastingId' => $tastingId, 'sessionId' => $sessionId]];
    }
}
