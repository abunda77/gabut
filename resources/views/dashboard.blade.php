@php
    $user = auth()->user();

    $firstName = explode(' ', trim($user->name))[0] ?: $user->name;

    $greeting = match (true) {
        now()->hour < 12 => 'Good morning',
        now()->hour < 18 => 'Good afternoon',
        default => 'Good evening',
    };

    $passkeys = $user->passkeys()->get();
    $passkeyCount = $passkeys->count();
    $lastPasskeyUsed = $passkeys->max('last_used_at');

    $checks = [
        'email' => $user->email_verified_at !== null,
        'two_factor' => $user->two_factor_confirmed_at !== null,
        'passkeys' => $passkeyCount > 0,
    ];

    $completed = count(array_filter($checks));
    $total = count($checks);
    $pending = $total - $completed;

    $octaneInstalled = class_exists(\Laravel\Octane\Octane::class);
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="dash">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 lg:gap-8">
            <header class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(16rem,19rem)] lg:items-end">
                <div class="grid gap-4">
                    <p class="dash-meta flex items-center gap-2">
                        <flux:icon.clock class="size-3.5" />
                        <span>{{ now()->format('l, j F Y') }}</span>
                    </p>

                    <h1 class="dash-title">
                        {{ $greeting }}, <span class="dash-title-name">{{ $firstName }}</span>
                    </h1>

                    <p class="dash-lede">
                        Your account, your security, and the stack this app runs on — in one quiet place.
                    </p>
                </div>

                <section class="dash-panel dash-readiness" aria-label="{{ __('Security readiness') }}">
                    <p class="dash-meta">{{ __('Security checks') }}</p>

                    <p class="dash-readiness-value">
                        {{ $completed }}
                        <span class="dash-readiness-of">{{ __('of') }} {{ $total }}</span>
                    </p>

                    <div class="dash-segments" role="img" aria-label="{{ $completed }} {{ __('of') }} {{ $total }} {{ __('security checks complete') }}">
                        @foreach ($checks as $check)
                            <span @class(['dash-segment', 'dash-segment--on' => $check])></span>
                        @endforeach
                    </div>

                    <p class="dash-readiness-note">
                        @if ($pending === 0)
                            {{ __('Everything is configured. Nothing is waiting on you.') }}
                        @else
                            {{ $pending }} {{ $pending === 1 ? __('check') : __('checks') }} {{ __('still worth a look.') }}
                        @endif
                    </p>
                </section>
            </header>

            <div class="grid gap-4 md:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]">
                <section class="dash-panel flex flex-col p-2" aria-labelledby="dash-security-title">
                    <h2 id="dash-security-title" class="dash-panel-title px-5 pt-4 pb-2">{{ __('Security') }}</h2>

                    <div class="flex flex-col">
                        <a href="{{ route('security.edit') }}" wire:navigate class="dash-row">
                            <span @class(['dash-chip', 'dash-chip--jade' => $checks['email'], 'dash-chip--amber' => ! $checks['email']])>
                                <flux:icon.envelope class="size-5" />
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="dash-row-title">{{ __('Email address') }}</span>
                                <span class="dash-row-desc">{{ $user->email }}</span>
                            </span>

                            <span @class(['dash-status', 'dash-status--jade' => $checks['email'], 'dash-status--amber' => ! $checks['email']])>
                                <flux:icon :icon="$checks['email'] ? 'check-circle' : 'exclamation-triangle'" class="size-4" />
                                {{ $checks['email'] ? __('Verified') : __('Unverified') }}
                            </span>

                            <flux:icon.chevron-right class="dash-row-arrow size-4" />
                        </a>

                        <a href="{{ route('security.edit') }}" wire:navigate class="dash-row">
                            <span @class(['dash-chip', 'dash-chip--iris' => $checks['two_factor'], 'dash-chip--amber' => ! $checks['two_factor']])>
                                <flux:icon.shield-check class="size-5" />
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="dash-row-title">{{ __('Two-factor authentication') }}</span>
                                <span class="dash-row-desc">{{ __('One-time codes from your authenticator app') }}</span>
                            </span>

                            <span @class(['dash-status', 'dash-status--jade' => $checks['two_factor'], 'dash-status--amber' => ! $checks['two_factor']])>
                                <flux:icon :icon="$checks['two_factor'] ? 'check-circle' : 'exclamation-triangle'" class="size-4" />
                                {{ $checks['two_factor'] ? __('Enabled') : __('Off') }}
                            </span>

                            <flux:icon.chevron-right class="dash-row-arrow size-4" />
                        </a>

                        <a href="{{ route('security.edit') }}" wire:navigate class="dash-row">
                            <span @class(['dash-chip', 'dash-chip--sky' => $checks['passkeys'], 'dash-chip--rose' => ! $checks['passkeys']])>
                                <flux:icon.finger-print class="size-5" />
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="dash-row-title">{{ __('Passkeys') }}</span>
                                <span class="dash-row-desc">
                                    @if ($passkeyCount > 0)
                                        {{ __('Last used') }}
                                        {{ $lastPasskeyUsed?->diffForHumans() ?? __('never') }}
                                    @else
                                        {{ __('Sign in with Face ID, Touch ID, or a security key') }}
                                    @endif
                                </span>
                            </span>

                            <span @class(['dash-status', 'dash-status--jade' => $passkeyCount > 0, 'dash-status--rose' => $passkeyCount === 0])>
                                <flux:icon :icon="$passkeyCount > 0 ? 'check-circle' : 'exclamation-triangle'" class="size-4" />
                                {{ $passkeyCount > 0 ? $passkeyCount.' '.__('registered') : __('None yet') }}
                            </span>

                            <flux:icon.chevron-right class="dash-row-arrow size-4" />
                        </a>
                    </div>
                </section>

                <section class="dash-panel flex flex-col p-6" aria-labelledby="dash-account-title">
                    <div class="flex items-center gap-4">
                        <span class="dash-avatar" aria-hidden="true">{{ $user->initials() }}</span>

                        <div class="grid min-w-0 gap-1">
                            <h2 id="dash-account-title" class="dash-panel-title truncate">{{ $user->name }}</h2>
                            <p class="truncate text-[0.8125rem] text-[var(--d-muted)]">{{ $user->email }}</p>
                        </div>
                    </div>

                    <p class="dash-meta mt-5">
                        {{ __('Member since') }} {{ $user->created_at?->format('F j, Y') }}
                    </p>

                    <div class="dash-divider my-5"></div>

                    <nav class="grid gap-2" aria-label="{{ __('Account settings') }}">
                        <a href="{{ route('profile.edit') }}" wire:navigate class="dash-link">
                            <span class="dash-chip dash-chip--amber dash-chip--sm">
                                <flux:icon.user-circle class="size-4" />
                            </span>
                            <span class="text-[0.875rem] font-medium">{{ __('Edit profile') }}</span>
                            <flux:icon.chevron-right class="dash-row-arrow size-4" />
                        </a>

                        <a href="{{ route('appearance.edit') }}" wire:navigate class="dash-link">
                            <span class="dash-chip dash-chip--rose dash-chip--sm">
                                <flux:icon.paint-brush class="size-4" />
                            </span>
                            <span class="text-[0.875rem] font-medium">{{ __('Appearance') }}</span>
                            <flux:icon.chevron-right class="dash-row-arrow size-4" />
                        </a>
                    </nav>
                </section>
            </div>

            <section class="dash-panel grid gap-6 p-6 md:grid-cols-[minmax(0,1fr)_repeat(4,minmax(0,1fr))] md:items-center" aria-labelledby="dash-runtime-title">
                <h2 id="dash-runtime-title" class="dash-panel-title">{{ __('Runtime') }}</h2>

                <div class="dash-fact">
                    <span class="dash-meta">{{ __('Framework') }}</span>
                    <span class="dash-fact-value">
                        <flux:icon.code-bracket class="dash-fact-icon dash-fact-icon--sky size-4" />
                        {{ __('Laravel') }} {{ app()->version() }}
                    </span>
                </div>

                <div class="dash-fact">
                    <span class="dash-meta">PHP</span>
                    <span class="dash-fact-value">
                        <flux:icon.cpu-chip class="dash-fact-icon dash-fact-icon--iris size-4" />
                        {{ PHP_VERSION }}
                    </span>
                </div>

                <div class="dash-fact">
                    <span class="dash-meta">{{ __('Octane') }}</span>
                    <span class="dash-fact-value">
                        <flux:icon.bolt class="dash-fact-icon dash-fact-icon--jade size-4" />
                        {{ $octaneInstalled ? config('octane.server') : __('Not installed') }}
                    </span>
                </div>

                <div class="dash-fact">
                    <span class="dash-meta">{{ __('Environment') }}</span>
                    <span class="dash-fact-value">
                        <flux:icon.globe-alt class="dash-fact-icon dash-fact-icon--amber size-4" />
                        {{ app()->environment() }}
                    </span>
                </div>
            </section>
        </div>
    </div>
</x-layouts::app>
