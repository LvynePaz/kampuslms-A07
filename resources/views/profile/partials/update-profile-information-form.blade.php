<section>
    <header>
        <h2>Informasi Profil</h2>
        <p class="desc">Perbarui nama lengkap dan alamat email akun Anda.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="profile-field">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name">
            @foreach ($errors->get('name') as $message)
                <div class="profile-error">{{ $message }}</div>
            @endforeach
        </div>

        <div class="profile-field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username">
            @foreach ($errors->get('email') as $message)
                <div class="profile-error">{{ $message }}</div>
            @endforeach

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div style="margin-top: 8px; font-size: 0.85rem; color: #374151;">
                    <span>Alamat email Anda belum terverifikasi.</span>
                    <button form="send-verification" style="background: none; border: none; color: #2d4a3e; text-decoration: underline; cursor: pointer; font-weight: 600;">
                        Kirim ulang email verifikasi
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <div style="margin-top: 6px; color: #047857; font-weight: 600;">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <button type="submit" class="profile-btn-primary">Simpan</button>

            @if (session('status') === 'profile-updated')
                <span style="font-size: 0.86rem; color: #047857; font-weight: 600;">Tersimpan.</span>
            @endif
        </div>
    </form>
</section>
