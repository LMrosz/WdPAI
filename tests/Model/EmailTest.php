<?php

declare(strict_types=1);

namespace Tests\Model;

use App\Model\Email;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testAddressIsTrimmedAndLowercased(): void
    {
        $email = new Email('  Anna.Kowalska@Example.COM ');

        $this->assertSame('anna.kowalska@example.com', $email->value());
        $this->assertSame('anna.kowalska@example.com', (string) $email);
    }

    public function testEqualAddressesDifferingInCaseAreEqual(): void
    {
        $this->assertTrue((new Email('A@b.pl'))->equals(new Email('a@B.pl')));
        $this->assertFalse((new Email('a@b.pl'))->equals(new Email('c@b.pl')));
    }

    public function testInvalidAddressesAreRejected(): void
    {
        foreach (['', '   ', 'bez-malpy', 'a@', str_repeat('a', 250) . '@b.pl'] as $address) {
            try {
                new Email($address);
                $this->fail('Expected exception for "' . $address . '"');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
