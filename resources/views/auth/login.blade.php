<x-guest-layout>
    <h1 class="au-title">Masuk</h1>
    <p class="au-sub">Lanjutkan untuk memesan atau mengelola lapangan.</p>

    @if (session('status'))
        <div class="au-ok">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <label class="au-label" for="email" style="margin-top: 0;">Email</label>
        <input id="email" class="au-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" oninput="this.value = this.value.toLowerCase()">
        @error('email')
            <p class="au-err">{{ $message === __('auth.failed') ? 'Email atau password salah.' : $message }}</p>
        @enderror

        <label class="au-label" for="password">Password</label>
        <input id="password" class="au-input" type="password" name="password" required autocomplete="current-password">
        @error('password')
            <p class="au-err">{{ $message }}</p>
        @enderror

        <label class="au-check" for="remember_me">
            <input id="remember_me" type="checkbox" name="remember">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit" class="au-btn">Masuk</button>
    </form>

    @if (Route::has('register'))
        <p class="au-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    @endif
</x-guest-layout>