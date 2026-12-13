{{-- Above the platform login form: what the panel is for, and the demo credentials on a demo installation. --}}
<div style="display: grid; gap: 12px">
    @include('filament.panel-purpose')
    @if (config('lumi.demo'))
        <div class="lumi-note">
            <strong>Demo, tylko odczyt.</strong><br>
            E-mail: <code>{{ \App\Features\Auth\DemoPersona::PLATFORM_EMAIL }}</code><br>
            Hasło: <code>{{ config('lumi.demo_password') }}</code><br>
            Konta salonów: <a href="/logowanie">logowanie do aplikacji</a>.
        </div>
    @endif
</div>
