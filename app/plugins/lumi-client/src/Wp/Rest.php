<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\CodeCheck;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Loyalty\EntryType;
use Lumi\Client\Domain\Loyalty\NotEnoughPoints;
use Lumi\Client\Domain\Loyalty\PointsLedger;
use Lumi\Client\Domain\Loyalty\RewardCatalogue;
use Lumi\Client\Domain\Notifications\PushMessage;

/**
 * REST API of the customer app (namespace lumi-client/v1). Every customer route needs a session; owner routes need
 * the owner flag. State changes need the `X-Lumi-Client: 1` header (a cross-site form cannot send it). Unexpected
 * errors become a 500 without details; the log gets the message.
 */
final class Rest
{
    public const NS = 'lumi-client/v1';
    private const CODE_PER_EMAIL = 5;
    private const CODE_PER_IP = 20;
    private const VERIFY_PER_IP = 30;
    private const TEST_PUSH_PER_ACCOUNT = 5;
    private const DEMO_LOGIN_PER_IP = 30;
    private const DEMO_ADDRESS_HINT = 'W wersji demo zaloguj się adresem w domenie example.com (np. ola@example.com) albo przyciskiem demo.';
    private const BOOKINGS_PER_ACCOUNT = 10; // same as the A2 limit per address

    public function __construct(
        private readonly Accounts $accounts = new Accounts(),
        private readonly Sessions $sessions = new Sessions(),
        private readonly Visits $visits = new Visits(),
        private readonly Points $points = new Points(),
        private readonly Booking $booking = new Booking(),
    ) {
    }

    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            $c = new self();
            $public = '__return_true';
            $customer = [$c, 'requireCustomer'];
            $owner = [$c, 'requireOwner'];
            $c->route('/config', 'GET', 'config', $public);
            $c->route('/auth/code', 'POST', 'requestCode', $public);
            $c->route('/auth/verify', 'POST', 'verifyCode', $public);
            $c->route('/auth/demo', 'POST', 'demoLogin', $public);
            $c->route('/auth/logout', 'POST', 'logout', $public);
            $c->route('/me', 'GET', 'me', $public); // 200 with account null when signed out: no console error on every app start
            $c->route('/visits', 'GET', 'visitList', $customer);
            $c->route('/visits/(?P<id>\d+)/cancel', 'POST', 'cancelVisit', $customer);
            $c->route('/booking/services', 'GET', 'bookingServices', $customer);
            $c->route('/booking/services/(?P<id>\d+)/staff', 'GET', 'bookingStaff', $customer);
            $c->route('/booking/week', 'GET', 'bookingWeek', $customer);
            $c->route('/booking', 'POST', 'book', $customer);
            $c->route('/points', 'GET', 'pointsView', $customer);
            $c->route('/points/redeem', 'POST', 'redeem', $customer);
            $c->route('/notifications', 'GET', 'notifications', $customer);
            $c->route('/notifications', 'PUT', 'savePreferences', $customer);
            $c->route('/notifications/subscription', 'POST', 'subscribe', $customer);
            $c->route('/notifications/subscription', 'DELETE', 'unsubscribe', $customer);
            $c->route('/notifications/test', 'POST', 'testPush', $customer);
            $c->route('/account/export', 'GET', 'export', $customer);
            $c->route('/account', 'DELETE', 'deleteAccount', $customer);
            $c->route('/owner/stats', 'GET', 'ownerStats', $owner);
        });
    }

    private function route(string $path, string $method, string $handler, callable|string $permission): void
    {
        register_rest_route(self::NS, $path, [
            'methods' => $method,
            'permission_callback' => function (\WP_REST_Request $r) use ($permission, $method): bool|\WP_Error {
                if ($method !== 'GET' && $r->get_header('X-Lumi-Client') !== '1') {
                    return new \WP_Error('lumi_client_header', 'Odśwież aplikację i spróbuj ponownie.', ['status' => 403]);
                }
                return $permission === '__return_true' ? true : $permission($r);
            },
            'callback' => function (\WP_REST_Request $r) use ($handler): \WP_REST_Response|\WP_Error {
                try {
                    $response = $this->{$handler}($r);
                } catch (\Throwable $e) {
                    error_log('lumi-client: ' . $handler . ': ' . $e->getMessage());
                    $response = new \WP_Error('lumi_client_error', 'Coś poszło nie tak. Spróbuj za chwilę.', ['status' => 500]);
                }
                if ($response instanceof \WP_REST_Response) {
                    $response->header('Cache-Control', 'no-store, max-age=0');
                }
                return $response;
            },
        ]);
    }

    public function requireCustomer(): bool|\WP_Error
    {
        return $this->account() ? true : new \WP_Error('lumi_client_login', 'Zaloguj się ponownie.', ['status' => 401]);
    }

    public function requireOwner(): bool|\WP_Error
    {
        $account = $this->account();
        if (!$account) {
            return new \WP_Error('lumi_client_login', 'Zaloguj się ponownie.', ['status' => 401]);
        }
        return $account['is_owner'] ? true : new \WP_Error('lumi_client_forbidden', 'Ten ekran jest tylko dla właścicielki salonu.', ['status' => 403]);
    }

    /** @var array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool}|null|false */
    private array|null|false $account = false;

    /** @return array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool}|null */
    private function account(): ?array
    {
        if ($this->account === false) {
            $id = $this->sessions->current();
            $this->account = $id === null ? null : $this->accounts->find($id);
        }
        return $this->account;
    }

    /** @return array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool} */
    private function current(): array
    {
        $account = $this->account();
        if ($account === null) {
            throw new \LogicException('Route without a session check.');
        }
        return $account;
    }

    private function email(): EmailAddress
    {
        $email = EmailAddress::parse($this->current()['email']);
        if ($email === null) {
            throw new \LogicException('Stored address is invalid.');
        }
        return $email;
    }

    public function config(): \WP_REST_Response
    {
        $vapid = Config::vapid();
        return new \WP_REST_Response([
            'demo' => Config::demo(),
            'vapid_public_key' => $vapid['public'] ?? null,
        ]);
    }

    public function requestCode(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $email = EmailAddress::parse((string) ($r->get_json_params()['email'] ?? ''));
        if ($email === null) {
            return new \WP_Error('lumi_client_invalid', 'Podaj poprawny adres e-mail.', ['status' => 422, 'errors' => ['email' => 'Podaj poprawny adres e-mail.']]);
        }
        if (Config::demo() && !$email->isReservedForExamples()) {
            // The demo shows the code on screen; for a real address that would open somebody's A2 bookings.
            return new \WP_Error('lumi_client_demo_address', self::DEMO_ADDRESS_HINT, ['status' => 422, 'errors' => ['email' => self::DEMO_ADDRESS_HINT]]);
        }
        if (!RateLimit::allow('code_ip', RateLimit::ip(), self::CODE_PER_IP) || !RateLimit::allow('code_mail', $email->value, self::CODE_PER_EMAIL)) {
            return new \WP_Error('lumi_client_rate', 'Zbyt wiele próśb o kod. Spróbuj za godzinę.', ['status' => 429]);
        }
        // Same answer for every valid address: nobody learns whether an address belongs to a client.
        $mail = (new LoginCodes())->issue($email);
        $body = ['message' => 'Jeśli adres jest poprawny, wysłaliśmy na niego 6-cyfrowy kod. Kod działa 10 minut.'];
        if (Config::demo()) {
            $body['demo_mail'] = $mail; // demo only: the visitor sees the e-mail their own request sent
        }
        return new \WP_REST_Response($body, 202);
    }

    public function verifyCode(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $params = $r->get_json_params();
        $email = EmailAddress::parse((string) ($params['email'] ?? ''));
        $code = (string) ($params['code'] ?? '');
        if ($email === null || mb_strlen($code) > 20) {
            return new \WP_Error('lumi_client_invalid', 'Podaj adres e-mail i kod z wiadomości.', ['status' => 422]);
        }
        if (!RateLimit::allow('verify_ip', RateLimit::ip(), self::VERIFY_PER_IP)) {
            return new \WP_Error('lumi_client_rate', 'Zbyt wiele prób. Spróbuj za godzinę.', ['status' => 429]);
        }
        $result = (new LoginCodes())->verify($email, $code);
        return match ($result) {
            CodeCheck::Valid => $this->signIn($email),
            CodeCheck::Expired => new \WP_Error('lumi_client_code_expired', 'Kod wygasł. Poproś o nowy.', ['status' => 400]),
            CodeCheck::TooManyAttempts => new \WP_Error('lumi_client_code_locked', 'Za dużo błędnych prób. Poproś o nowy kod.', ['status' => 400]),
            CodeCheck::Wrong => new \WP_Error('lumi_client_code_wrong', 'Kod się nie zgadza. Sprawdź wiadomość i wpisz go jeszcze raz.', ['status' => 400]),
        };
    }

    public function demoLogin(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        if (!Config::demo()) {
            return new \WP_Error('lumi_client_not_found', 'Nie ma takiej strony.', ['status' => 404]);
        }
        if (!RateLimit::allow('demo_ip', RateLimit::ip(), self::DEMO_LOGIN_PER_IP)) {
            return new \WP_Error('lumi_client_rate', 'Zbyt wiele prób. Spróbuj za godzinę.', ['status' => 429]);
        }
        $role = (string) ($r->get_json_params()['role'] ?? '');
        $address = match ($role) {
            'client' => DemoData::CLIENT_EMAIL,
            'owner' => DemoData::OWNER_EMAIL,
            default => null,
        };
        $email = $address ? EmailAddress::parse($address) : null;
        if ($email === null || $this->accounts->findByEmail($email) === null) {
            return new \WP_Error('lumi_client_invalid', 'Konto demo nie jest gotowe.', ['status' => 422]);
        }
        return $this->signIn($email);
    }

    private function signIn(EmailAddress $email): \WP_REST_Response
    {
        $account = $this->accounts->findOrCreate($email);
        $this->sessions->start($account['id']);
        $this->account = $account;
        return new \WP_REST_Response(['account' => self::accountView($account)]);
    }

    public function logout(): \WP_REST_Response
    {
        $this->sessions->end();
        return new \WP_REST_Response(['ok' => true]);
    }

    public function me(): \WP_REST_Response
    {
        $account = $this->account();
        return new \WP_REST_Response(['account' => $account ? self::accountView($account) : null]);
    }

    public function visitList(): \WP_REST_Response
    {
        $now = Clock::now();
        $this->points->sync($this->current()['id'], $this->email(), $now);
        return new \WP_REST_Response(['visits' => $this->visits->viewsFor($this->email(), $now)]);
    }

    public function cancelVisit(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $row = $this->visits->ownedRow($this->email(), (int) $r['id']);
        if ($row === null) {
            // Same answer for "not yours" and "does not exist".
            return new \WP_Error('lumi_client_not_found', 'Nie znaleziono wizyty.', ['status' => 404]);
        }
        $result = $this->visits->cancel($row);
        if ($result instanceof \WP_Error) {
            return $result;
        }
        $fresh = $this->visits->ownedRow($this->email(), (int) $row['id']) ?? $row;
        return new \WP_REST_Response(['visit' => $this->visits->view($fresh, Clock::now())]);
    }

    public function bookingServices(): \WP_REST_Response
    {
        return new \WP_REST_Response([
            'services' => $this->booking->services(),
            'profile' => Booking::profile($this->email(), $this->visits->rowsFor($this->email())),
        ]);
    }

    public function bookingStaff(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $staff = $this->booking->staff((int) $r['id']);
        return $staff === null
            ? new \WP_Error('lumi_client_not_found', 'Nie ma takiej usługi.', ['status' => 404])
            : new \WP_REST_Response(['staff' => $staff]);
    }

    public function bookingWeek(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $service = filter_var($r['service'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $staff = $r['staff'] === 'any' ? null : filter_var($r['staff'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $week = filter_var($r['week'] ?? 0, FILTER_VALIDATE_INT);
        if ($service === false || $staff === false || $week === false) {
            return new \WP_Error('lumi_client_invalid', 'Wybierz usługę, osobę i tydzień.', ['status' => 400]);
        }
        $days = $this->booking->week($service, $staff, $week);
        return $days === null
            ? new \WP_Error('lumi_client_not_found', 'Nie ma takiej usługi, osoby albo tygodnia.', ['status' => 404])
            : new \WP_REST_Response(['week' => $week, 'last_week' => \Lumi\Client\Domain\Booking\BookingWeek::MAX_WEEKS - 1, 'days' => $days]);
    }

    public function book(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        if (!RateLimit::allow('booking', (string) $this->current()['id'], self::BOOKINGS_PER_ACCOUNT)) {
            return new \WP_Error('lumi_client_rate_limited', 'Zbyt wiele prób. Spróbuj za godzinę.', ['status' => 429]);
        }
        $result = $this->booking->book($this->email(), (array) $r->get_json_params());
        if ($result['row'] === null) {
            $body = $result['body'];
            $status = $result['status'] >= 400 ? $result['status'] : 500;
            return new \WP_Error((string) ($body['code'] ?? 'lumi_client_error'), (string) ($body['message'] ?? 'Nie udało się umówić wizyty.'), ['status' => $status, 'errors' => $body['errors'] ?? []]);
        }
        return new \WP_REST_Response(['visit' => $this->visits->view($result['row'], Clock::now())], 201);
    }

    public function pointsView(): \WP_REST_Response
    {
        $now = Clock::now();
        $id = $this->current()['id'];
        $this->points->sync($id, $this->email(), $now);
        return new \WP_REST_Response($this->pointsBody($id, $now));
    }

    /** @return array<string,mixed> */
    private function pointsBody(int $id, \DateTimeImmutable $now): array
    {
        $rows = $this->points->rows($id);
        $ledger = $this->points->ledger($id);
        $balance = $ledger->balance($now);
        $next = $ledger->nextExpiry($now);
        $goal = RewardCatalogue::nextGoal($balance);
        return [
            'balance' => $balance,
            'next_expiry' => $next ? ['points' => $next['points'], 'at' => Clock::iso($next['at'])] : null,
            'next_goal' => $goal ? ['name' => $goal->name, 'cost' => $goal->cost, 'missing' => $goal->cost - $balance] : null,
            'rewards' => array_map(static fn ($rw): array => ['id' => $rw->id, 'name' => $rw->name, 'cost' => $rw->cost, 'note' => $rw->note, 'available' => $rw->cost <= $balance], RewardCatalogue::all()),
            'entries' => array_map(static fn (array $row): array => [
                'type' => (string) $row['type'],
                'points' => (int) $row['points'],
                'at' => Clock::iso(Clock::fromDb((string) $row['at_utc'])),
                'label' => (string) $row['label'],
                'expired' => $row['type'] === EntryType::Earn->value && PointsLedger::expiresAt(Clock::fromDb((string) $row['at_utc'])) <= $now,
                'code' => $row['type'] === EntryType::Redeem->value ? (string) $row['reward_code'] : null,
            ], $rows),
        ];
    }

    public function redeem(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $reward = RewardCatalogue::find((string) ($r->get_json_params()['reward'] ?? ''));
        if ($reward === null) {
            return new \WP_Error('lumi_client_invalid', 'Nie ma takiej nagrody.', ['status' => 422]);
        }
        $now = Clock::now();
        $id = $this->current()['id'];
        $this->points->sync($id, $this->email(), $now);
        try {
            $result = $this->points->redeem($id, $reward, $now);
        } catch (NotEnoughPoints $e) {
            return new \WP_Error('lumi_client_points', "Masz {$e->balance} pkt, ta nagroda kosztuje {$e->cost} pkt.", ['status' => 409]);
        }
        return new \WP_REST_Response(['code' => $result['code'], 'reward' => $reward->name] + $this->pointsBody($id, $now), 201);
    }

    public function notifications(): \WP_REST_Response
    {
        $me = $this->current();
        return new \WP_REST_Response(['reminders' => $me['notify_reminders'], 'points' => $me['notify_points'], 'devices' => (new Push())->count($me['id']), 'push_ready' => Config::vapid() !== null]);
    }

    public function savePreferences(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $p = $r->get_json_params();
        if (!is_bool($p['reminders'] ?? null) || !is_bool($p['points'] ?? null)) {
            return new \WP_Error('lumi_client_invalid', 'Nieprawidłowe ustawienia.', ['status' => 422]);
        }
        $this->accounts->setPreferences($this->current()['id'], $p['reminders'], $p['points']);
        $this->account = false;
        return $this->notifications();
    }

    public function subscribe(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $p = $r->get_json_params();
        $endpoint = (string) ($p['endpoint'] ?? '');
        $keys = is_array($p['keys'] ?? null) ? $p['keys'] : [];
        $p256dh = (string) ($keys['p256dh'] ?? '');
        $auth = (string) ($keys['auth'] ?? '');
        // Push services are HTTPS; the keys are base64url of fixed sizes (65-byte P-256 point, 16-byte secret).
        if (!self::pushEndpoint($endpoint) || preg_match('/^[A-Za-z0-9_-]{86,88}={0,2}$/', $p256dh) !== 1 || preg_match('/^[A-Za-z0-9_-]{22,24}={0,2}$/', $auth) !== 1) {
            return new \WP_Error('lumi_client_invalid', 'Przeglądarka przesłała niepełne dane powiadomień.', ['status' => 422]);
        }
        (new Push())->subscribe($this->current()['id'], $endpoint, $p256dh, $auth);
        return $this->notifications();
    }

    public function unsubscribe(\WP_REST_Request $r): \WP_REST_Response
    {
        (new Push())->unsubscribe($this->current()['id'], (string) ($r->get_json_params()['endpoint'] ?? ''));
        return $this->notifications();
    }

    public function testPush(): \WP_REST_Response|\WP_Error
    {
        $id = $this->current()['id'];
        if (!RateLimit::allow('test_push', (string) $id, self::TEST_PUSH_PER_ACCOUNT)) {
            return new \WP_Error('lumi_client_rate', 'Wysłano już kilka powiadomień testowych. Spróbuj za godzinę.', ['status' => 429]);
        }
        $sent = (new Push())->send($id, PushMessage::test());
        return new \WP_REST_Response(['sent' => $sent]);
    }

    public function export(): \WP_REST_Response
    {
        $me = $this->current();
        $now = Clock::now();
        $response = new \WP_REST_Response([
            'exported_at' => Clock::iso($now),
            'account' => self::accountView($me),
            'visits' => $this->visits->viewsFor($this->email(), $now),
            'points' => $this->pointsBody($me['id'], $now),
            'push_devices' => (new Push())->count($me['id']),
        ]);
        $response->header('Content-Disposition', 'attachment; filename="studio-lumi-moje-dane.json"');
        return $response;
    }

    /** Deletes the account and anonymises the customer's past bookings (the salon keeps the counts, not the person). */
    public function deleteAccount(): \WP_REST_Response|\WP_Error
    {
        $me = $this->current();
        $now = Clock::now();
        foreach ($this->visits->viewsFor($this->email(), $now) as $visit) {
            if (in_array($visit['state'], ['upcoming', 'in_progress'], true)) {
                return new \WP_Error('lumi_client_upcoming', 'Masz zaplanowaną wizytę. Odwołaj ją albo zadzwoń do salonu, potem usuń konto.', ['status' => 409]);
            }
        }
        if ($me['is_owner']) {
            return new \WP_Error('lumi_client_owner', 'Konta właścicielki nie można usunąć z aplikacji.', ['status' => 409]);
        }
        Anonymiser::bookings($this->email(), $me['id']);
        $this->accounts->delete($me['id']);
        $this->sessions->end();
        return new \WP_REST_Response(['deleted' => true]);
    }

    public function ownerStats(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $weeks = (int) ($r->get_param('weeks') ?? 8);
        if (!in_array($weeks, [4, 8, 12], true)) {
            return new \WP_Error('lumi_client_invalid', 'Zakres: 4, 8 albo 12 tygodni.', ['status' => 422]);
        }
        return new \WP_REST_Response((new Stats())->compute($weeks, Clock::now()));
    }

    /**
     * @param array{id:int,email:string,is_owner:bool,notify_reminders:bool,notify_points:bool} $a
     * @return array<string,mixed>
     */
    private static function accountView(array $a): array
    {
        return ['email' => $a['email'], 'is_owner' => $a['is_owner']];
    }

    private static function pushEndpoint(string $url): bool
    {
        $parts = wp_parse_url($url);
        return strlen($url) <= 1000 && is_array($parts) && ($parts['scheme'] ?? '') === 'https' && !empty($parts['host']);
    }
}
