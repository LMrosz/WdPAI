<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Exception\ApiException;
use App\Model\Role;
use App\Service\UserAdminService;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryUserRepository;

final class UserAdminServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private UserAdminService $service;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->service = new UserAdminService($this->users);
    }

    public function testAdministratorManagesAnotherAdministrator(): void
    {
        $actor = $this->users->add('admin@b.pl', Role::Admin);
        $other = $this->users->add('admin2@b.pl', Role::Admin);

        $this->assertTrue($this->service->setBlocked($actor, $other->id, true)->isBlocked);
        $this->assertSame(Role::Guest, $this->service->changeRole($actor, $other->id, Role::Guest)->role);
    }

    public function testAdministratorGrantsTheAdministratorRole(): void
    {
        $actor = $this->users->add('admin@b.pl', Role::Admin);
        $guest = $this->users->add('gosc@b.pl', Role::Guest);

        $this->assertSame(Role::Admin, $this->service->changeRole($actor, $guest->id, Role::Admin)->role);
    }

    public function testAdministratorCannotDemoteThemself(): void
    {
        $actor = $this->users->add('admin@b.pl', Role::Admin);

        $this->expectApiError(422, 'self_action', fn () => $this->service->changeRole($actor, $actor->id, Role::Guest));
        $this->assertSame(Role::Admin, $this->users->findById($actor->id)?->role);
    }

    public function testAdministratorCannotBlockOrDeleteThemself(): void
    {
        $actor = $this->users->add('admin@b.pl', Role::Admin);

        $this->expectApiError(422, 'self_action', fn () => $this->service->setBlocked($actor, $actor->id, true));
        $this->expectApiError(422, 'self_action', fn () => $this->service->delete($actor, $actor->id));
    }

    public function testCellarMasterCannotManageAccounts(): void
    {
        $actor = $this->users->add('piwniczy@b.pl', Role::CellarMaster);
        $guest = $this->users->add('gosc@b.pl', Role::Guest);

        $this->expectApiError(403, 'forbidden', fn () => $this->service->delete($actor, $guest->id));
        $this->assertNotNull($this->users->findById($guest->id));
    }

    public function testMissingAccountIsNotFound(): void
    {
        $actor = $this->users->add('admin@b.pl', Role::Admin);

        $this->expectApiError(404, 'user_not_found', fn () => $this->service->delete($actor, 999));
    }

    public function testCapabilitiesHideActionsOnOwnAccount(): void
    {
        $actor = $this->users->add('admin@b.pl', Role::Admin);
        $guest = $this->users->add('gosc@b.pl', Role::Guest);

        $this->assertSame(['canBlock' => false, 'canDelete' => false, 'canChangeRole' => false], $this->service->capabilities($actor, $actor));
        $this->assertSame(['canBlock' => true, 'canDelete' => true, 'canChangeRole' => true], $this->service->capabilities($actor, $guest));
    }

    private function expectApiError(int $status, string $reason, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected ApiException ' . $reason);
        } catch (ApiException $exception) {
            $this->assertSame($status, $exception->statusCode());
            $this->assertSame($reason, $exception->reason());
        }
    }
}
