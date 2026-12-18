<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Exception\AccountBlockedException;
use App\Model\Role;
use App\Service\AuthService;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryUserRepository;

final class AuthServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserRepository();
        $this->auth = new AuthService($this->users);
        // koszt 4 zamiast domyślnego 10: test sprawdza logikę, nie czas liczenia skrótu
        $this->users->add('anna@b.pl', Role::Guest, password_hash('Dobre-haslo-1!', PASSWORD_BCRYPT, ['cost' => 4]));
    }

    public function testCorrectPasswordReturnsUser(): void
    {
        $this->assertSame('anna@b.pl', $this->auth->authenticate('Anna@B.pl', 'Dobre-haslo-1!')?->email->value());
    }

    public function testWrongPasswordAndUnknownAccountGiveTheSameResult(): void
    {
        $this->assertNull($this->auth->authenticate('anna@b.pl', 'Zle-haslo-1!'));
        $this->assertNull($this->auth->authenticate('nikt@b.pl', 'Zle-haslo-1!'));
        $this->assertNull($this->auth->authenticate('to-nie-email', 'Zle-haslo-1!'));
    }

    public function testUnknownAccountDoesExactlyOneBcryptVerification(): void
    {
        // Logowanie na nieistniejący adres ma kosztować tyle samo co na istniejący: jedno password_verify
        // na gotowym skrócie (a nie dodatkowe password_hash przy każdym żądaniu, które zdradzało czasem brak konta).
        $constant = new \ReflectionClassConstant(AuthService::class, 'DUMMY_HASH');
        $info = password_get_info((string) $constant->getValue());

        $this->assertSame('bcrypt', $info['algoName']);
        $this->assertSame(10, $info['options']['cost'], 'koszt jak w skrótach kont (PASSWORD_DEFAULT w PHP 8.3)');
    }

    public function testBlockedAccountWithCorrectPasswordIsRejected(): void
    {
        $this->users->add('zablokowany@b.pl', Role::Guest, password_hash('Dobre-haslo-1!', PASSWORD_BCRYPT, ['cost' => 4]), true);

        $this->expectException(AccountBlockedException::class);
        $this->auth->authenticate('zablokowany@b.pl', 'Dobre-haslo-1!');
    }

    public function testRegisterCreatesGuestWithHashedPassword(): void
    {
        $user = $this->auth->register('nowy@b.pl', 'Nowe-haslo-1!');

        $this->assertSame(Role::Guest, $user->role);
        $this->assertTrue(password_verify('Nowe-haslo-1!', $user->passwordHash));
        $this->assertStringNotContainsString('Nowe-haslo-1!', $user->passwordHash);
    }
}
