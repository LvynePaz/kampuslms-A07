<section>
    <header>
        <h2>Hapus Akun</h2>
        <p class="desc">Setelah akun dihapus, seluruh data dan berkas terkait akun ini akan dihapus permanen.</p>
    </header>

    <details {{ $errors->userDeletion->isNotEmpty() ? 'open' : '' }}>
        <summary class="profile-btn-danger" style="display: inline-block; list-style: none;">Hapus Akun</summary>

        <form method="post" action="{{ route('profile.destroy') }}" style="margin-top: 1rem; padding: 1.15rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px;">
            @csrf
            @method('delete')

            <p style="font-size: 0.9rem; font-weight: 600; color: #991b1b; margin-bottom: 6px;">
                Apakah Anda yakin ingin menghapus akun secara permanen?
            </p>
            <p style="font-size: 0.84rem; color: #7f1d1d; margin-bottom: 12px;">
                Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun ini.
            </p>

            <div class="profile-field">
                <label for="delete_account_password">Kata Sandi</label>
                <input id="delete_account_password" name="password" type="password" placeholder="Masukkan kata sandi Anda">
                @foreach ($errors->userDeletion->get('password') as $message)
                    <div class="profile-error">{{ $message }}</div>
                @endforeach
            </div>

            <button type="submit" class="profile-btn-danger">Konfirmasi Hapus Akun</button>
        </form>
    </details>
</section>
