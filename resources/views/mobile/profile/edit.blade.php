<x-layouts::mobile title="Profil">
    <main class="m-screen m-screen--app">
        <p class="m-chrome" aria-hidden="true">root@gabut:~$ whoami --edit</p>

        <header class="m-hero">
            <p class="m-meta">Akun</p>
            <h1 class="m-heading">Profil</h1>
        </header>

        @if (session('status'))
            <p class="m-status" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('mobile.profile.update') }}" class="m-form">
            @csrf
            @method('PUT')

            <fieldset class="m-fieldset">
                <legend class="m-meta">Identitas</legend>

                <div class="m-field">
                    <label class="m-label" for="name">Nama</label>
                    <input
                        class="m-input"
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        autocomplete="name"
                    >
                    @error('name')
                        <p class="m-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="m-field">
                    <label class="m-label" for="email">Email</label>
                    <input
                        class="m-input"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        autocomplete="email"
                        inputmode="email"
                    >
                    @error('email')
                        <p class="m-error">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <button type="submit" class="m-btn m-btn--primary">
                <span class="m-prompt">$</span> simpan
            </button>
        </form>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <section class="m-card">
                <p class="m-lede">Email kamu belum terverifikasi.</p>
                <form method="POST" action="{{ route('mobile.profile.verification') }}" class="m-inline-form">
                    @csrf
                    <button type="submit" class="m-btn">kirim ulang email verifikasi</button>
                </form>
            </section>
        @endif

        <x-mobile.bottom-bar />
    </main>
</x-layouts::mobile>
