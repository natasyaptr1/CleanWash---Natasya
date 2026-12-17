@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Akun Pengguna' : 'Tambah Akun Pengguna')
@section('content')
@php
    $deskripsi = [
        'SUPERADMIN' => 'Akses penuh ke seluruh sistem, termasuk mengatur hak akses akun pengguna.',
        'FO'         => 'Kasir: mencatat transaksi baru, pembayaran uang muka & pelunasan, serta penyerahan cucian.',
        'PRODUKSI'   => 'Tim Produksi: memperbarui tahap pengerjaan cucian (dicuci, dikeringkan, disetrika, selesai).',
        'KURIR'      => 'Petugas Pengantaran: mengelola rute pengantaran cucian dan jadwal jemput/antar.',
    ];
    $peranDipilih = old('peran', $user->peran ?? 'FO');
    $aktif = old('aktif', $user->exists ? ($user->aktif ? 1 : 0) : 1);
@endphp
<div class="kepala">
    <div>
        <h1>{{ $user->exists ? 'Ubah Akun Pengguna' : 'Tambah Akun Pengguna' }}</h1>
        <p><a href="{{ route('pengguna.index') }}" class="link">← Kembali ke daftar pengguna</a></p>
    </div>
</div>

<form method="POST" action="{{ $user->exists ? route('pengguna.update', $user) : route('pengguna.store') }}" class="panel stack" style="max-width:680px">
    @csrf
    @if ($user->exists)
        @method('PUT')
    @endif

    <div class="row2">
        <label class="f">
            <span>Nama Lengkap</span>
            <input name="name" value="{{ old('name', $user->name) }}" placeholder="Contoh: Natasya Putri" required>
        </label>
        <label class="f">
            <span>Alamat Email</span>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" placeholder="email@cleanwash.test" required autocomplete="off">
        </label>
    </div>

    <fieldset style="border:0; padding:0; margin:0">
        <legend class="f" style="padding:0; margin-bottom:10px">Peran & Tingkat Akses</legend>
        <div class="pilih-peran">
            @foreach (App\Models\User::PERAN as $kode => $nama)
                <label>
                    <input type="radio" name="peran" value="{{ $kode }}" @checked($peranDipilih === $kode)>
                    <div>
                        <b>{{ $nama }}</b>
                        <span>{{ $deskripsi[$kode] ?? '' }}</span>
                    </div>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="row2">
        <label class="f">
            <span>{{ $user->exists ? 'Kata sandi baru' : 'Kata sandi' }}</span>
            <input type="password" name="password" minlength="8" autocomplete="new-password" {{ $user->exists ? '' : 'required' }} placeholder="Minimal 8 karakter">
            <small>{{ $user->exists ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Gunakan kombinasi yang aman.' }}</small>
        </label>
        <label class="f">
            <span>Ulangi kata sandi</span>
            <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" {{ $user->exists ? '' : 'required' }} placeholder="Ulangi kata sandi">
        </label>
    </div>

    <label class="cek" style="padding:10px 14px; background:var(--surface-alt); border:1px solid var(--line); border-radius:var(--r-s);">
        <input type="hidden" name="aktif" value="0">
        <input type="checkbox" name="aktif" value="1" @checked((int) $aktif === 1)>
        <div>
            <b>Akun aktif</b>
            <div class="faint small">Jika dicentang, pengguna dapat masuk dan beraktivitas di sistem CleanWash.</div>
        </div>
    </label>

    <div style="display:flex; gap:12px; margin-top:8px">
        <button class="btn btn-primary" style="padding:11px 24px">
            {{ $user->exists ? 'Simpan Perubahan' : 'Buat Akun Pengguna' }}
        </button>
        <a href="{{ route('pengguna.index') }}" class="btn btn-soft">Batal</a>
    </div>
</form>
@endsection
