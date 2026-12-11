<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Wp\Accounts;
use Lumi\Client\Wp\Sessions;

/**
 * The signed-in customer of this request, read once from the session cookie.
 * Route handlers behind Access::Customer or Access::Owner can rely on it being there.
 *
 * @phpstan-type Account array{id:int,email:string,is_owner:bool,notify_reminders:bool}
 */
final class CurrentCustomer
{
    /** @var Account|null */
    private ?array $account = null;
    private bool $loaded = false;

    public function __construct(private readonly Sessions $sessions, private readonly Accounts $accounts)
    {
    }

    /** @return Account|null */
    public function account(): ?array
    {
        if (!$this->loaded) {
            $id = $this->sessions->current();
            $this->account = $id === null ? null : $this->accounts->find($id);
            $this->loaded = true;
        }
        return $this->account;
    }

    /** @return Account */
    public function require(): array
    {
        return $this->account() ?? throw new \LogicException('Route without a session check.');
    }

    public function id(): int
    {
        return $this->require()['id'];
    }

    public function email(): EmailAddress
    {
        return EmailAddress::parse($this->require()['email']) ?? throw new \LogicException('Stored address is invalid.');
    }

    /** @param Account $account */
    public function signIn(array $account): void
    {
        $this->sessions->end(); // rotate: the old session of this browser stops working
        $this->sessions->start($account['id']);
        $this->account = $account;
        $this->loaded = true;
    }

    public function signOut(): void
    {
        $this->sessions->end();
        $this->account = null;
        $this->loaded = true;
    }

    /** Reads the account again after it changed in this request. */
    public function refresh(): void
    {
        $this->loaded = false;
    }

    /**
     * What the app may know about an account.
     * @param Account $account
     * @return array{email:string,is_owner:bool}
     */
    public static function view(array $account): array
    {
        return ['email' => $account['email'], 'is_owner' => $account['is_owner']];
    }
}
