<?php

declare(strict_types=1);

namespace App\Http;

/**
 * The "remove" action of a list row, as the page shows it. One DELETE endpoint per resource decides on the
 * server whether the record is deleted or (because history points at it) archived, closed or anonymised;
 * the label and note tell the person which of the two will happen before she clicks.
 * A demo-protected record keeps the button, disabled, with the reason next to it.
 */
final readonly class Removal
{
    private function __construct(
        public string $url,
        public string $label,
        public string $confirm,
        public ?string $note,
        public ?string $blocked,
    ) {}

    public static function delete(string $url, string $what): self
    {
        return new self($url, 'Usuń', "Usunąć {$what}? Tego nie da się cofnąć.", null, null);
    }

    /** History points at the record, so the same endpoint keeps it in another state instead of deleting it. */
    public static function instead(string $url, string $label, string $confirm, string $note): self
    {
        return new self($url, $label, $confirm, $note, null);
    }

    public function blockedBy(?string $reason): self
    {
        return new self($this->url, $this->label, $this->confirm, $this->note, $reason);
    }

    /** @return array{url: string, label: string, confirm: string, note: string|null, blocked: string|null} */
    public function toArray(): array
    {
        return ['url' => $this->url, 'label' => $this->label, 'confirm' => $this->confirm, 'note' => $this->note, 'blocked' => $this->blocked];
    }
}
