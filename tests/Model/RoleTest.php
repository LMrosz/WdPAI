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

    public function testAdministratorHasEveryPermission(): void
    {
        foreach (Permission::cases() as $permission) {
            $this->assertTrue(Role::Admin->can($permission), $permission->value);
        }
    }

    public function testRoleIsRestoredFromStoredValue(): void
    {
        $this->assertSame(Role::Admin, Role::tryFrom('ADMIN'));
        $this->assertNull(Role::tryFrom('ROOT'));
        // dawna rola właściciela została połączona z administratorem (database/12-merge-owner-into-admin.sql)
        $this->assertNull(Role::tryFrom('WINERY_OWNER'));
    }
}
