<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Service\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidRegistrationDataPassesAllRules(): void
    {
        $validator = Validator::withRules(
            ['email' => 'anna@example.com', 'password' => 'Haslo123!', 'password_confirmation' => 'Haslo123!'],
            [
                'email' => ['required', 'email', 'max_length:254'],
                'password' => ['required', 'min_length:8', 'letter_and_digit', 'special_character'],
                'password_confirmation' => ['required', 'matches:password'],
            ],
        );

        $this->assertFalse($validator->fails());
        $this->assertSame([], $validator->errors());
    }

    public function testEmptyRequiredFieldReportsRequiredRule(): void
    {
        $validator = Validator::withRules(['email' => ''], ['email' => ['required', 'email']]);

        $this->assertTrue($validator->fails());
        $this->assertSame('required', $validator->errors()['email']['rule']);
    }

    public function testOnlyFirstErrorOfFieldIsKept(): void
    {
        $validator = Validator::withRules(['password' => 'abc'], ['password' => ['min_length:8', 'letter_and_digit']]);

        $this->assertSame('min_length', $validator->errors()['password']['rule']);
        $this->assertSame(8, $validator->errors()['password']['params']['min']);
    }

    public function testInvalidEmailIsRejected(): void
    {
        foreach (['bez-malpy', 'a@', '@b.pl', 'a b@c.pl'] as $address) {
            $validator = Validator::withRules(['email' => $address], ['email' => ['email']]);

            $this->assertSame('email', $validator->errors()['email']['rule'] ?? null, $address);
        }
    }

    public function testPasswordNeedsLetterDigitAndSpecialCharacter(): void
    {
        $this->assertSame(
            'letter_and_digit',
            Validator::withRules(['p' => 'tylkolitery!'], ['p' => ['letter_and_digit']])->errors()['p']['rule'],
        );
        $this->assertSame(
            'special_character',
            Validator::withRules(['p' => 'Haslo1234'], ['p' => ['special_character']])->errors()['p']['rule'],
        );
    }

    public function testMatchesComparesWithOtherField(): void
    {
        $same = Validator::withRules(['a' => 'x1', 'b' => 'x1'], ['b' => ['matches:a']]);
        $different = Validator::withRules(['a' => 'x1', 'b' => 'x2'], ['b' => ['matches:a']]);

        $this->assertFalse($same->fails());
        $this->assertSame('matches', $different->errors()['b']['rule']);
    }

    public function testDecimalAcceptsCommaAndPointWithinRange(): void
    {
        foreach (['13,5', '13.5', '0', '25'] as $value) {
            $this->assertFalse(
                Validator::withRules(['abv' => $value], ['abv' => ['decimal_between:0,25,1']])->fails(),
                $value,
            );
        }
    }

    public function testDecimalRejectsOutOfRangeAndTooManyDecimals(): void
    {
        foreach (['25,1', '-1', '13,55', 'abc', '1,2,3'] as $value) {
            $this->assertTrue(
                Validator::withRules(['abv' => $value], ['abv' => ['decimal_between:0,25,1']])->fails(),
                $value,
            );
        }
    }

    public function testIntegerBetweenChecksRange(): void
    {
        $this->assertFalse(Validator::withRules(['v' => '2018'], ['v' => ['integer_between:1900,2100']])->fails());
        $this->assertTrue(Validator::withRules(['v' => '1899'], ['v' => ['integer_between:1900,2100']])->fails());
        $this->assertTrue(Validator::withRules(['v' => '20.5'], ['v' => ['integer_between:1900,2100']])->fails());
    }

    public function testInListAllowsOnlyListedValues(): void
    {
        $this->assertFalse(Validator::withRules(['c' => 'red'], ['c' => ['in_list:red,white']])->fails());
        $this->assertTrue(Validator::withRules(['c' => 'green'], ['c' => ['in_list:red,white']])->fails());
    }

    public function testMaxBytesCountsBytesNotCharacters(): void
    {
        // "ż" zajmuje 2 bajty: 3 znaki to 6 bajtów
        $this->assertTrue(Validator::withRules(['t' => 'żżż'], ['t' => ['max_bytes:5']])->fails());
        $this->assertFalse(Validator::withRules(['t' => 'żż'], ['t' => ['max_bytes:5']])->fails());
    }

    public function testOptionalRulesSkipEmptyField(): void
    {
        $this->assertFalse(Validator::withRules(['abv' => ''], ['abv' => ['decimal_between:0,25,1', 'email']])->fails());
    }

    public function testUnknownRuleIsProgrammerError(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Validator::withRules(['x' => 'y'], ['x' => ['no_such_rule']]);
    }
}
