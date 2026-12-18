<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\AccountBlockedException;
use App\Exception\EmailAlreadyUsedException;
use App\Model\Email;
use App\Model\Role;
use App\Model\User;
use App\Repository\UserRepositoryInterface;

/**
 * Rejestracja i weryfikacja haseł. Serwis nie zna sesji ani HTTP: dostaje teksty z formularza,
 * a zwraca obiekt User, więc da się go uruchomić także ze skryptu (bin/demo-auth.php).
 */
final class AuthService
{
    /**
     * Skrót "na zapas" (bcrypt losowego tekstu, koszt 10 jak skróty kont), żeby logowanie na nieistniejący
     * adres wykonywało dokładnie jedno password_verify, tak jak na istniejący. Musi być stałą: liczony
     * przez password_hash() przy każdym żądaniu (PHP-FPM nie pamięta zmiennych statycznych między
     * żądaniami) dokładał drugą operację bcrypt, a różnica ok. 40 ms zdradzała, że konta nie ma.
     */
    private const DUMMY_HASH = '$2y$10$iPxB9aTP/0KF/iMFQMsmEuwc02ZjXpAq.GSI/vrIgHfu6Qy7UzEeC';

    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    /**
     * Zakłada konto gościa (w języku, w którym jest teraz interfejs: w nim będą przypomnienia). Rola nie pochodzi z formularza: każdy nowy użytkownik jest GUEST,
     * a wyższe role nadaje się ręcznie w bazie.
     *
     * @throws \InvalidArgumentException gdy adres e-mail jest niepoprawny
     * @throws EmailAlreadyUsedException gdy adres jest już zajęty (także przy równoległej rejestracji)
     */
    public function register(string $email, string $password): User
    {
        return $this->users->create(
            new Email($email),
            password_hash($password, PASSWORD_DEFAULT),
            Role::Guest,
            locale: Locale::current(),
        );
    }

    /**
     * Zwraca użytkownika, gdy adres i hasło są poprawne, w przeciwnym razie null.
     * Nie ujawnia, czy konto istnieje: zły adres i złe hasło dają ten sam wynik.
     *
     * @throws AccountBlockedException gdy dane są poprawne, ale konto zablokował administrator;
     *         wyjątek pada dopiero po sprawdzeniu hasła, więc nie zdradza obcym, że takie konto istnieje
     */
    public function authenticate(string $email, string $password): ?User
    {
        try {
            $user = $this->users->findByEmail(new Email($email));
        } catch (\InvalidArgumentException) {
            $user = null;
        }

        if ($user === null) {
            password_verify($password, self::DUMMY_HASH);

            return null;
        }

        if (!$user->verifyPassword($password)) {
            return null;
        }

        if ($user->isBlocked) {
            throw new AccountBlockedException('Account is blocked');
        }

        return $user;
    }
}
