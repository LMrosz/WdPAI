<?php

declare(strict_types=1);

namespace App\Model;

/** Rola użytkownika; wartość to kod z tabeli roles. */
enum Role: string
{
    case Guest = 'GUEST';
    case CellarMaster = 'CELLAR_MASTER';
    case Admin = 'ADMIN';

    /**
     * Uprawnienia roli. Gość ma tylko to, co mają wszyscy (przeglądanie win i degustacji, a po zalogowaniu
     * rezerwacje), piwniczy zarządza katalogiem win, a administrator (może być ich wielu) dodatkowo usuwa
     * wina, zarządza wszystkimi kontami, także innych administratorów (blokuje je, usuwa i nadaje role),
     * oraz edytuje teksty serwisu w panelu.
     * Własnego konta administrator nie zablokuje, nie usunie ani nie zdegraduje (UserAdminService),
     * więc w systemie zawsze zostaje co najmniej jeden administrator.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Guest => [],
            self::CellarMaster => [Permission::ManageWines],
            self::Admin => [Permission::ManageWines, Permission::DeleteWines, Permission::ManageUsers, Permission::ManageContent],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
