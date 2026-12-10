<x-guest-layout>
    <h1 class="au-title">Buat akun</h1>
    <p class="au-sub">Daftar sekali, lalu pesan lapangan kapan saja.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <label class="au-label" for="name" style="margin-top: 0;">Nama lengkap</label>
        <input id="name" class="au-input" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        @error('name')
            <p class="au-err">{{ $message }}</p>
        @enderror

        <label class="au-label" for="email">Email</label>
        <input id="email" class="au-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" oninput="this.value = this.value.toLowerCase()">
        @error('email')
            <p class="au-err">{{ $message }}</p>
        @enderror

        <label class="au-label" for="password">Password (minimal 8 karakter)</label>
        <input id="password" class="au-input" type="password" name="password" required autocomplete="new-password">
        @error('password')
            <p class="au-err">{{ $message }}</p>
        @enderror

        <label class="au-label" for="password_confirmation">Ulangi password</label>
        <input id="password_confirmation" class="au-input" type="password" name="password_confirmation" required autocomplete="new-password">
        @error('password_confirmation')
            <p class="au-err">{{ $message }}</p>
        @enderror

        <button type="submit" class="au-btn">Daftar</button>
    </form>

    <p class="au-foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</x-guest-layout>