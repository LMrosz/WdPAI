<?php

declare(strict_types=1);

namespace Tests\Service;

use App\Model\Currency;
use App\Model\TastingReminder;
use App\Model\TastingSession;
use App\Service\MailConfig;
use App\Service\MailService;
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;
use Tests\Support\ContentFactory;

/** Wiadomość powstaje w języku adresata: przypomnienie bierze język konta gościa, a nie język procesu (CRON). */
final class MailServiceTest extends TestCase
{
    /** @var list<PHPMailer> wiadomości „wysłane” przez atrapę */
    private array $sent = [];

    private function service(string $processLocale): MailService
    {
        $fake = function (): PHPMailer {
            $mailer = new class (true) extends PHPMailer {
                public function send(): bool
                {
                    return true;
                }
            };
            $this->sent[] = $mailer;

            return $mailer;
        };

        return new MailService(
            new MailConfig('localhost', 1025, 'no-reply@corvo-bianco.example', 'Corvo Bianco', 'http://localhost:8080'),
            ContentFactory::for($processLocale),
            $fake,
        );
    }

    private function reminder(string $locale, string $tastingName): TastingReminder
    {
        return new TastingReminder(
            reservationId: 1,
            email: 'anna@example.com',
            userName: 'Anna',
            seats: 2,
            session: new TastingSession(
                id: 5,
                startsAt: new \DateTimeImmutable('2026-12-12 17:00:00', new \DateTimeZone('UTC')),
                seatsTotal: 12,
                seatsBooked: 2,
                tastingId: 1,
                tastingName: $tastingName,
            ),
            locale: $locale,
            totalAmount: '42.35',
            currency: new Currency('EUR', '€', '0.235294'),
        );
    }

    public function testReminderForEnglishAccountIsEnglishEvenWhenProcessIsPolish(): void
    {
        $this->service('pl')->sendTastingReminder($this->reminder('en', 'Classic tasting'));

        $mail = $this->sent[count($this->sent) - 1];

        $this->assertStringContainsString('Reminder', $mail->Subject);
        $this->assertStringContainsString('Classic tasting', $mail->Subject);
        $this->assertStringContainsString('December 12, 2026, 18:00', $mail->Subject);
        $this->assertStringContainsString('lang="en"', $mail->Body);
    }

    public function testReminderShowsBookingTotalInBookedCurrencyWrittenInMailLanguage(): void
    {
        $this->service('pl')->sendTastingReminder($this->reminder('en', 'Classic tasting'));
        $this->assertStringContainsString('€42.35', $this->sent[count($this->sent) - 1]->Body);

        $this->service('en')->sendTastingReminder($this->reminder('pl', 'Degustacja klasyczna'));
        $this->assertStringContainsString('42,35 €', $this->sent[count($this->sent) - 1]->Body);
    }

    public function testReminderForPolishAccountIsPolish(): void
    {
        $this->service('en')->sendTastingReminder($this->reminder('pl', 'Degustacja klasyczna'));

        $mail = $this->sent[count($this->sent) - 1];

        $this->assertStringContainsString('Przypomnienie', $mail->Subject);
        $this->assertStringContainsString('12 grudnia 2026, 18:00', $mail->Subject);
        $this->assertStringContainsString('lang="pl"', $mail->Body);
    }

    public function testUnknownAccountLanguageFallsBackToPolish(): void
    {
        $this->service('en')->sendTastingReminder($this->reminder('xx', 'Degustacja klasyczna'));

        $mail = $this->sent[count($this->sent) - 1];

        $this->assertStringContainsString('Przypomnienie', $mail->Subject);
    }
}
