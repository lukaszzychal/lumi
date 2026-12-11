{{-- Demo credentials above the platform login form; shown only on a demo installation. --}}
<div style="padding: 12px 14px; border-radius: 8px; background: #f5f0ea; font-size: 14px; line-height: 1.5">
    <strong>Demo, tylko odczyt.</strong><br>
    E-mail: <code>{{ \App\Features\Auth\DemoPersona::PLATFORM_EMAIL }}</code><br>
    Hasło: <code>{{ config('lumi.demo_password') }}</code><br>
    Konta salonów: <a href="/logowanie" style="text-decoration: underline">logowanie do aplikacji</a>.
</div>
