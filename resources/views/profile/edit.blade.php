<x-layout title="Profil Saya">
    <style>
        .profile-wrap {
            max-width: 780px;
            margin: 0 auto;
        }
        .profile-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.75rem 2rem;
            border: 1px solid rgba(45, 74, 62, 0.08);
            box-shadow: 0 4px 20px -2px rgba(35, 62, 49, 0.04);
            margin-bottom: 1.5rem;
        }
        .profile-card h2 {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1a2f25;
            margin-bottom: 4px;
        }
        .profile-card p.desc {
            font-size: 0.88rem;
            color: #5e7166;
            margin-bottom: 1.25rem;
        }
        .profile-field {
            margin-bottom: 1.1rem;
        }
        .profile-field label {
            display: block;
            font-size: 0.86rem;
            font-weight: 600;
            color: #21332a;
            margin-bottom: 6px;
        }
        .profile-field input {
            width: 100%;
            padding: 10px 13px;
            border: 1px solid rgba(45, 74, 62, 0.2);
            border-radius: 9px;
            font-family: inherit;
            font-size: 0.92rem;
            background: #fbfcfa;
            color: #1a2f25;
        }
        .profile-field input:focus {
            outline: none;
            border-color: #2d4a3e;
            background: #ffffff;
        }
        .profile-error {
            color: #b91c1c;
            font-size: 0.82rem;
            margin-top: 5px;
        }
        .profile-btn-primary {
            background: #2d4a3e;
            color: #ffffff;
            padding: 9px 20px;
            border: none;
            border-radius: 9px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .profile-btn-primary:hover {
            background: #21382f;
        }
        .profile-btn-danger {
            background: #b91c1c;
            color: #ffffff;
            padding: 9px 18px;
            border: none;
            border-radius: 9px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }
        .profile-btn-danger:hover {
            background: #991b1b;
        }
    </style>

    <div class="profile-wrap">
        <div class="page-header">
            <div class="header-title-area">
                <h1>Profil Saya</h1>
                <p>Kelola informasi akun, alamat email, dan kata sandi Anda.</p>
            </div>
        </div>

        <div class="profile-card">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="profile-card">
            @include('profile.partials.update-password-form')
        </div>

        <div class="profile-card">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-layout>
