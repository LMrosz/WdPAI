<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Exception\EmailAlreadyUsedException;
use App\Model\Email;
use App\Model\Role;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

/** Konta w pamięci zamiast w PostgreSQL: testy serwisów działają bez bazy i są od siebie niezależne. */
final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];

    public function add(string $email, Role $role, string $passwordHash = '', bool $blocked = false): User
    {
        $user = new User(count($this->users) + 1, new Email($email), $passwordHash, $role, new \DateTimeImmutable('2026-01-01'), null, $blocked);

        return $this->users[$user->id] = $user;
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(Email $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email->equals($email)) {
                return $user;
            }
        }

        return null;
    }

    public function create(Email $email, string $passwordHash, Role $role, ?string $displayName = null, string $locale = 'pl'): User
    {
        if ($this->findByEmail($email) !== null) {
            throw new EmailAlreadyUsedException('Email already used');
        }

        return $this->add($email->value(), $role, $passwordHash);
    }

    public function changeLocale(int $id, string $locale): bool
    {
        return isset($this->users[$id]);
    }

    public function findAll(): array
    {
        return array_values($this->users);
    }

    public function setBlocked(int $id, bool $blocked): bool
    {
        return $this->replace($id, isBlocked: $blocked);
    }

    public function changeRole(int $id, Role $role): bool
    {
        return $this->replace($id, role: $role);
    }

    public function delete(int $id): bool
    {
        $existed = isset($this->users[$id]);
        unset($this->users[$id]);

        return $existed;
    }

    private function replace(int $id, ?Role $role = null, ?bool $isBlocked = null): bool
    {
        $user = $this->users[$id] ?? null;

        if ($user === null) {
            return false;
        }

        $this->users[$id] = new User($user->id, $user->email, $user->passwordHash, $role ?? $user->role, $user->createdAt, $user->displayName, $isBlocked ?? $user->isBlocked);

        return true;
    }
}
