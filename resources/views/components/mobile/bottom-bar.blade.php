<nav class="m-bottom-bar" aria-label="Navigasi utama">
    <a
        href="{{ route('dashboard') }}"
        class="m-bottom-bar__item @if (request()->routeIs('dashboard')) is-active @endif"
        data-bottom-item="home"
        @if (request()->routeIs('dashboard')) aria-current="page" @endif
    >
        <x-mobile.icon name="home" />
        <span>Home</span>
    </a>

    @can('rekening.manage')
        <a
            href="{{ route('rekening.index') }}"
            class="m-bottom-bar__item @if (request()->routeIs('rekening.*')) is-active @endif"
            data-bottom-item="rekening"
            @if (request()->routeIs('rekening.*')) aria-current="page" @endif
        >
            <x-mobile.icon name="card" />
            <span>Rekening</span>
        </a>
    @endcan

    <a
        href="{{ route('profile.edit') }}"
        class="m-bottom-bar__item @if (request()->routeIs('profile.edit')) is-active @endif"
        data-bottom-item="profil"
        @if (request()->routeIs('profile.edit')) aria-current="page" @endif
    >
        <x-mobile.icon name="user" />
        <span>Profil</span>
    </a>
</nav>
