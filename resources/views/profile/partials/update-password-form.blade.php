<section>
    <header>
        <h2>Perbarui Kata Sandi</h2>
        <p class="desc">Pastikan akun Anda menggunakan kata sandi yang kuat dan tidak mudah ditebak.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="profile-field">
            <label for="update_password_current_password">Kata Sandi Saat Ini</label>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password">
            @foreach ($errors->updatePassword->get('current_password') as $message)
                <div class="profile-error">{{ $message }}</div>
            @endforeach
        </div>

        <div class="profile-field">
            <label for="update_password_password">Kata Sandi Baru</label>
            <input id="update_password_password" name="password" type="password" autocomplete="new-password">
            @foreach ($errors->updatePassword->get('password') as $message)
                <div class="profile-error">{{ $message }}</div>
            @endforeach
        </div>

        <div class="profile-field">
            <label for="update_password_password_confirmation">Konfirmasi Kata Sandi Baru</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
            @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                <div class="profile-error">{{ $message }}</div>
            @endforeach
        </div>

        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <button type="submit" class="profile-btn-primary">Simpan</button>

            @if (session('status') === 'password-updated')
                <span style="font-size: 0.86rem; color: #047857; font-weight: 600;">Kata sandi diperbarui.</span>
            @endif
        </div>
    </form>
</section>
