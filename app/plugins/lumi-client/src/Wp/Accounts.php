<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\EmailAddress;

/** Customer accounts. An account is created on the first successful code; its e-mail links it to A2 bookings. */
final class Accounts
{
    /** @return array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool}|null */
    public function find(int $id): ?array
    {
        global $wpdb;
        $table = Schema::table('accounts');
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
        return $row ? self::view($row) : null;
    }

    /** @return array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool}|null */
    public function findByEmail(EmailAddress $email): ?array
    {
        global $wpdb;
        $table = Schema::table('accounts');
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE email = %s", $email->value), ARRAY_A);
        return $row ? self::view($row) : null;
    }

    /** @return array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool} */
    public function findOrCreate(EmailAddress $email): array
    {
        global $wpdb;
        // INSERT IGNORE: two parallel first logins create one account.
        $wpdb->query($wpdb->prepare(
            'INSERT IGNORE INTO ' . Schema::table('accounts') . ' (email, created_utc) VALUES (%s, %s)',
            $email->value,
            Clock::db(Clock::now()),
        ));
        $account = $this->findByEmail($email);
        if ($account === null) {
            throw new \RuntimeException('Account could not be created.');
        }
        return $account;
    }

    public function setOwner(EmailAddress $email, bool $owner): void
    {
        $account = $this->findOrCreate($email);
        global $wpdb;
        $wpdb->update(Schema::table('accounts'), ['is_owner' => $owner ? 1 : 0], ['id' => $account['id']], ['%d'], ['%d']);
    }

    public function setPreferences(int $id, bool $reminders, bool $points): void
    {
        global $wpdb;
        $wpdb->update(Schema::table('accounts'), ['notify_reminders' => $reminders ? 1 : 0, 'notify_points' => $points ? 1 : 0], ['id' => $id], ['%d', '%d'], ['%d']);
    }

    /** Removes the account and everything stored with it in this plugin's tables. */
    public function delete(int $id): void
    {
        global $wpdb;
        $account = $this->find($id);
        foreach (['sessions', 'points', 'push'] as $name) {
            $wpdb->delete(Schema::table($name), ['account_id' => $id], ['%d']);
        }
        if ($account) {
            $wpdb->delete(Schema::table('codes'), ['email' => $account['email']], ['%s']);
        }
        $wpdb->delete(Schema::table('accounts'), ['id' => $id], ['%d']);
    }

    /**
     * @param array<string,mixed> $row
     * @return array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool}
     */
    private static function view(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'is_owner' => (bool) (int) $row['is_owner'],
            'notify_reminders' => (bool) (int) $row['notify_reminders'],
            'notify_points' => (bool) (int) $row['notify_points'],
        ];
    }
}
