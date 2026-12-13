{{-- Above the platform login form: what the panel is for, and on a demo installation who uses which address. --}}
<div style="display: grid; gap: 12px">
    @include('filament.panel-purpose')
    @if (config('lumi.demo'))
        <div class="lumi-note">
            <strong>Demo, tylko odczyt.</strong><br>
            E-mail: <code>{{ \App\Features\Auth\DemoPersona::PLATFORM_EMAIL }}</code><br>
            Hasło: <code>{{ config('lumi.demo_password') }}</code>
        </div>
        <details class="lumi-note">
            <summary><strong>Kto czego używa</strong></summary>
            <ul style="margin: 8px 0 0; padding-left: 18px">
                @foreach (\App\Features\Auth\WhoUsesWhat::entries() as $entry)
                    <li style="margin-bottom: 6px">
                        <strong>{{ $entry['who'] }}</strong>, <a href="{{ $entry['url'] }}">{{ $entry['url'] }}</a>, <code>{{ $entry['email'] }}</code><br>
                        {{ $entry['does'] }}
                    </li>
                @endforeach
            </ul>
            Hasło do wszystkich kont demo: <code>{{ config('lumi.demo_password') }}</code>.
        </details>
    @endif
</div>
