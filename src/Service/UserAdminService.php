<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiException;
use App\Model\Permission;
use App\Model\Role;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

/**
 * Reguły zarządzania kontami z panelu administratora. Serwis nie zna HTTP poza kodami błędów:
 * dostaje osobę wykonującą akcję i id konta, a przy złamaniu reguły rzuca ApiException.
 *
 * Reguły (jedno miejsce, z którego korzysta i lista kont, i każda akcja):
 *  - kontami zarządza tylko rola z uprawnieniem ManageUsers, czyli administrator (403),
 *  - nie można blokować, usuwać ani zmieniać roli własnego konta (422); dzięki temu w systemie
 *    zawsze zostaje co najmniej jeden administrator, bo nikt nie odbierze uprawnień samemu sobie,
 *  - nadać można tylko role z ASSIGNABLE_ROLES (422).
 */
final class UserAdminService
{
    /** Role, które administrator może nadać innym kontom. */
    public const ASSIGNABLE_ROLES = [Role::Guest, Role::CellarMaster, Role::Admin];

    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    /** @return list<User> */
    public function list(): array
    {
        return $this->users->findAll();
    }

    /**
     * Co wolno osobie $actor zrobić z kontem $target; lista kont przekazuje to przeglądarce,
     * żeby nie pokazywała przycisków, które i tak skończyłyby się błędem. Serwer sprawdza reguły
     * przy każdej akcji osobno, więc ukryty przycisk nie jest zabezpieczeniem.
     *
     * @return array{canBlock: bool, canDelete: bool, canChangeRole: bool}
     */
    public function capabilities(User $actor, User $target): array
    {
        $canManage = $this->denial($actor, $target) === null;

        return [
            'canBlock' => $canManage,
            'canDelete' => $canManage,
            'canChangeRole' => $canManage,
        ];
    }

    /** @throws ApiException 404, 422 albo 403 według reguł z opisu klasy */
    public function delete(User $actor, int $id): void
    {
        $target = $this->target($id);
        $this->assertCanManage($actor, $target);

        $this->users->delete($target->id);
    }

    /** @throws ApiException */
    public function setBlocked(User $actor, int $id, bool $blocked): User
    {
        $target = $this->target($id);
        $this->assertCanManage($actor, $target);

        $this->users->setBlocked($target->id, $blocked);

        return $this->target($id);
    }

    /** @throws ApiException */
    public function changeRole(User $actor, int $id, Role $role): User
    {
        $target = $this->target($id);
        $this->assertCanManage($actor, $target);

        if (!in_array($role, self::ASSIGNABLE_ROLES, true)) {
            throw new ApiException(422, 'role_not_assignable');
        }

        $this->users->changeRole($target->id, $role);

        return $this->target($id);
    }

    private function target(int $id): User
    {
        return $this->users->findById($id) ?? throw new ApiException(404, 'user_not_found');
    }

    private function assertCanManage(User $actor, User $target): void
    {
        $denial = $this->denial($actor, $target);

        if ($denial !== null) {
            throw $denial;
        }
    }

    /** Blokowanie, usuwanie i zmiana roli: null, gdy wolno, a w przeciwnym razie błąd, który to wyjaśnia. */
    private function denial(User $actor, User $target): ?ApiException
    {
        if (!$actor->role->can(Permission::ManageUsers)) {
            return new ApiException(403, 'forbidden');
        }

        return $actor->id === $target->id ? new ApiException(422, 'self_action') : null;
    }
}
