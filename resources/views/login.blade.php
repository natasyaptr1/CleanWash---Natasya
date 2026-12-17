<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · CleanWash Laundry System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/cleanwash.css') }}?v={{ filemtime(public_path('css/cleanwash.css')) }}">
</head>
<body class="login-page">
<main class="login-shell">
    <form method="POST" action="{{ route('login') }}" class="login-card stack">
        @csrf
        <div class="login-brand">
            <svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="16" fill="#2563eb"/><path d="M16 6c-4 6-7 9-7 13a7 7 0 0014 0c0-4-3-7-7-13z" fill="white"/></svg>
            <h1>CleanWash</h1><p class="muted small">Sistem Informasi Laundry</p>
        </div>
        <div class="login-intro"><h2>Masuk ke akun</h2><p class="muted small">Silakan masuk untuk melanjutkan pekerjaan.</p></div>
        @if($errors->any())<div class="notif err" role="alert">{{ $errors->first() }}</div>@endif
        <label class="f"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="username"></label>
        <div class="f"><label for="password">Kata sandi</label><div class="password-wrap"><input id="password" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password"><button type="button" class="link" aria-pressed="false" onclick="const p=document.getElementById('password');const show=p.type==='password';p.type=show?'text':'password';this.textContent=show?'Sembunyikan':'Lihat';this.setAttribute('aria-pressed',show)">Lihat</button></div></div>
        <label class="cek"><input type="checkbox" name="ingat" value="1" @checked(old('ingat'))> Ingat saya</label>
        <button class="btn btn-primary btn-block">Masuk</button>
        <p class="center small muted">CleanWash &copy; {{ date('Y') }}</p>
    </form>
</main>
</body></html>
