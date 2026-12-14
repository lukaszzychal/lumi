<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Notifications;

use Lumi\Client\Domain\SalonTime;

/** Push texts. Short, without the client's name: lock screens are seen by others. */
final readonly class PushMessage
{
    private const DAYS = [1 => 'poniedziałek', 'wtorek', 'środa', 'czwartek', 'piątek', 'sobota', 'niedziela'];
    private const MONTHS = [1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];

    public function __construct(public string $title, public string $body, public string $url, public string $tag)
    {
    }

    public static function reminder(int $bookingId, string $service, \DateTimeImmutable $start): self
    {
        $local = $start->setTimezone(SalonTime::zone());
        $when = self::DAYS[(int) $local->format('N')] . ', ' . $local->format('j') . ' ' . self::MONTHS[(int) $local->format('n')] . ', ' . $local->format('H:i');
        return new self('Przypomnienie o wizycie', "{$service}: {$when}. Studio Lumi, ul. Przykładowa 12.", '/', 'visit-' . $bookingId);
    }

    public static function test(): self
    {
        return new self('Powiadomienia działają', 'Tak będzie wyglądać przypomnienie o wizycie.', '/konto/powiadomienia', 'test');
    }

    /** @return array{title:string,body:string,url:string,tag:string} */
    public function toArray(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'tag' => $this->tag];
    }
}
