<?php

declare(strict_types=1);

namespace Lumi\Booking\Mail;

/**
 * An extra block of a visit e-mail supplied by another plugin (e.g. the shop's recommendations).
 * Plain text only: the e-mail escapes everything, and the link must be an http(s) address.
 */
final readonly class MailSection
{
    /**
     * @param list<array{string,string}> $items name, detail
     * @param array{string,string}|null $link label, address
     */
    public function __construct(
        public string $title,
        public string $intro,
        public array $items,
        public ?array $link,
    ) {
        if ($link !== null && preg_match('#^https?://#i', $link[1]) !== 1) {
            throw new \InvalidArgumentException('Section link must be an http(s) address.');
        }
    }
}
