<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Domain\Auth\CodeCheck;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Wp\Accounts;
use Lumi\Client\Wp\Config;
use Lumi\Client\Wp\DemoData;
use Lumi\Client\Wp\LoginCodes;
use Lumi\Client\Wp\RateLimit;

/** Sign-in with an e-mail code, the demo accounts, sign-out and "who am I" (ADR 0003). */
final class AuthRoutes
{
    private const CODE_PER_EMAIL = 5;
    private const CODE_PER_IP = 20;
    private const VERIFY_PER_IP = 30;
    private const DEMO_LOGIN_PER_IP = 30;
    /** Longer input is not a code; the cap only keeps junk out of the hash. */
    private const MAX_CODE_INPUT = 20;
    private const DEMO_ADDRESS_HINT = 'W wersji demo działają tylko adresy testowe: ' . DemoData::CLIENT_EMAIL . ', ' . DemoData::OWNER_EMAIL
        . ' albo dowolny adres w domenie example.com. Demo nie wysyła prawdziwych maili, kod pokazuje na ekranie.';

    public function __construct(
        private readonly CurrentCustomer $customer,
        private readonly Accounts $accounts,
        private readonly LoginCodes $codes,
    ) {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/config', Access::Anyone, $this->config(...));
        $router->add('POST', '/auth/code', Access::Anyone, $this->requestCode(...));
        $router->add('POST', '/auth/verify', Access::Anyone, $this->verifyCode(...));
        $router->add('POST', '/auth/demo', Access::Anyone, $this->demoLogin(...));
        $router->add('POST', '/auth/logout', Access::Anyone, $this->logout(...));
        // 200 with account null when signed out: the app asks on every start, a 401 would be console noise.
        $router->add('GET', '/me', Access::Anyone, $this->me(...));
    }

    private function config(): \WP_REST_Response
    {
        return new \WP_REST_Response([
            'demo' => Config::demo(),
            'vapid_public_key' => Config::vapid()['public'] ?? null,
            'staff_panel_url' => Config::staffPanelUrl(), // salon staff work in the A2 panel, not in the app
        ]);
    }

    private function requestCode(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $email = EmailAddress::parse((string) ($r->get_json_params()['email'] ?? ''));
        if ($email === null) {
            return Errors::invalid('Podaj poprawny adres e-mail.', ['email' => 'Podaj poprawny adres e-mail.']);
        }
        if (Config::demo() && !$email->isReservedForExamples()) {
            // The demo shows the code on screen; for a real address that would open somebody's A2 bookings.
            return Errors::invalid(self::DEMO_ADDRESS_HINT, ['email' => self::DEMO_ADDRESS_HINT], 'lumi_client_demo_address');
        }
        if (!RateLimit::allow('code_ip', RateLimit::ip(), self::CODE_PER_IP) || !RateLimit::allow('code_mail', $email->value, self::CODE_PER_EMAIL)) {
            return Errors::rateLimited('Zbyt wiele próśb o kod. Spróbuj za godzinę.');
        }
        // Same answer for every valid address: nobody learns whether an address belongs to a client.
        $mail = $this->codes->issue($email);
        $body = ['message' => LoginCodes::sentNotice()];
        if (Config::demo()) {
            $body['demo_mail'] = $mail; // demo only: the visitor sees the e-mail their own request sent
        }
        return new \WP_REST_Response($body, 202);
    }

    private function verifyCode(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $params = $r->get_json_params();
        $email = EmailAddress::parse((string) ($params['email'] ?? ''));
        $code = (string) ($params['code'] ?? '');
        if ($email === null || mb_strlen($code) > self::MAX_CODE_INPUT) {
            return Errors::invalid('Podaj adres e-mail i kod z wiadomości.');
        }
        if (!RateLimit::allow('verify_ip', RateLimit::ip(), self::VERIFY_PER_IP)) {
            return Errors::rateLimited();
        }
        return match ($this->codes->verify($email, $code)) {
            CodeCheck::Valid => $this->signIn($this->accounts->findOrCreate($email)),
            CodeCheck::Expired => Errors::invalid('Kod wygasł. Poproś o nowy.', [], 'lumi_client_code_expired'),
            CodeCheck::TooManyAttempts => Errors::invalid('Za dużo błędnych prób. Poproś o nowy kod.', [], 'lumi_client_code_locked'),
            CodeCheck::Wrong => Errors::invalid('Kod się nie zgadza. Sprawdź wiadomość i wpisz go jeszcze raz.', [], 'lumi_client_code_wrong'),
        };
    }

    private function demoLogin(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        if (!Config::demo()) {
            return Errors::notFound('Nie ma takiej strony.');
        }
        if (!RateLimit::allow('demo_ip', RateLimit::ip(), self::DEMO_LOGIN_PER_IP)) {
            return Errors::rateLimited();
        }
        $address = match ((string) ($r->get_json_params()['role'] ?? '')) {
            'client' => DemoData::CLIENT_EMAIL,
            'owner' => DemoData::OWNER_EMAIL,
            default => null,
        };
        $email = $address === null ? null : EmailAddress::parse($address);
        $account = $email === null ? null : $this->accounts->findByEmail($email);
        return $account === null ? Errors::invalid('Konto demo nie jest gotowe.') : $this->signIn($account);
    }

    private function logout(): \WP_REST_Response
    {
        $this->customer->signOut();
        return new \WP_REST_Response(['ok' => true]);
    }

    private function me(): \WP_REST_Response
    {
        $account = $this->customer->account();
        return new \WP_REST_Response(['account' => $account === null ? null : CurrentCustomer::view($account)]);
    }

    /** @param array{id:int,email:string,is_owner:bool,notify_reminders:bool} $account */
    private function signIn(array $account): \WP_REST_Response
    {
        $this->customer->signIn($account);
        return new \WP_REST_Response(['account' => CurrentCustomer::view($account)]);
    }
}
