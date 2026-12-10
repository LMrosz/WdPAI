<?php

declare(strict_types=1);

namespace Tests\Model;

use App\Model\Permission;
use App\Model\Role;
use PHPUnit\Framework\TestCase;

final class RoleTest extends TestCase
{
    public function testGuestHasNoPermissions(): void
    {
        foreach (Permission::cases() as $permission) {
            $this->assertFalse(Role::Guest->can($permission), $permission->value);
        }
    }

    public function testCellarMasterManagesButDoesNotDeleteWines(): void
    {
        $this->assertTrue(Role::CellarMaster->can(Permission::ManageWines));
        $this->assertFalse(Role::CellarMaster->can(Permission::DeleteWines));
        $this->assertFalse(Role::CellarMaster->can(Permission::ManageUsers));
    }

    public function testOnlyOwnerManagesAdministrators(): void
    {
        $this->assertTrue(Role::WineryOwner->can(Permission::ManageAdmins));
        $this->assertFalse(Role::Admin->can(Permission::ManageAdmins));
        $this->assertTrue(Role::Admin->can(Permission::ManageUsers));
    }

    public function testRoleIsRestoredFromStoredValue(): void
    {
        $this->assertSame(Role::Admin, Role::tryFrom('ADMIN'));
        $this->assertNull(Role::tryFrom('ROOT'));
    }
}
