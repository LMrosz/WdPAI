<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Controller\AppController;

/** Udostępnia testom chronione pomocniki AppController (CSRF, dane wejściowe, przekierowanie). */
final class ControllerProbe extends AppController
{
    public function token(): string
    {
        return $this->csrfToken();
    }

    public function checkCsrf(): void
    {
        $this->requireValidCsrf();
    }

    public function checkCsrfHeader(): void
    {
        $this->requireValidCsrfHeader();
    }

    public function field(string $key): string
    {
        return $this->postString($key);
    }

    public function id(string $id): int
    {
        return $this->idFromPath($id);
    }

    public function login(): void
    {
        $this->requireLogin();
    }

    public function goTo(string $path): never
    {
        $this->redirect($path);
    }

    /** @return array<string, mixed> */
    public function body(): array
    {
        return $this->jsonBody();
    }
}
