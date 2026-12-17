@extends('layouts.app')
@section('title', 'Akun Pengguna')
@section('content')
<div class="kepala">
    <div>
        <h1>Akun Pengguna & Hak Akses</h1>
        <p>Atur akun petugas, hak akses peran (Superadmin, FO, Produksi, Kurir), dan status aktif pengguna.</p>
    </div>
    <a href="{{ route('pengguna.create') }}" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah akun baru
    </a>
</div>

<form class="cari" method="GET" action="{{ route('pengguna.index') }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari berdasarkan nama atau email...">
    <select name="peran" onchange="this.form.submit()">
        <option value="">-- Semua Peran --</option>
        @foreach (App\Models\User::PERAN as $kode => $nama)
            <option value="{{ $kode }}" @selected(request('peran') === $kode)>{{ $nama }}</option>
        @endforeach
    </select>
    <button class="btn btn-soft">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        Cari
    </button>
    @if(request('q') || request('peran'))
        <a href="{{ route('pengguna.index') }}" class="btn btn-soft">Reset</a>
    @endif
</form>

<div class="panel flush">
    <div style="padding: 0 16px 12px; display:flex; justify-content:space-between; align-items:center;">
        <span class="small faint">Daftar pengguna aplikasi</span>
        <span class="chip" style="font-size:12px; font-weight:600">{{ $data->total() }} akun terdaftar</span>
    </div>
    <div class="scroll">
        <table class="tabel" style="border-top: 1px solid var(--line)">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Peran / Hak Akses</th>
                    <th>Status Akun</th>
                    <th class="aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($data as $p)
                <tr>
                    <td>
                        <div class="bold" style="font-size:14px">
                            {{ $p->name }}
                            @if ($p->id === auth()->id())
                                <span class="chip st-diterima" style="font-size:10.5px; margin-left:4px">Akun Anda</span>
                            @endif
                        </div>
                        <div class="faint small">{{ $p->email }}</div>
                    </td>
                    <td>
                        @php
                            $roleClass = match($p->peran) {
                                'SUPERADMIN' => 'st-dikeringkan',
                                'FO' => 'st-diterima',
                                'PRODUKSI' => 'st-dicuci',
                                'KURIR' => 'st-disetrika',
                                default => '',
                            };
                        @endphp
                        <span class="chip {{ $roleClass }}" style="font-weight:700">
                            {{ $p->labelPeran() }}
                        </span>
                    </td>
                    <td>
                        <span class="chip {{ $p->aktif ? 'ok' : 'off' }}">
                            {{ $p->aktif ? 'Aktif' : 'Dinonaktifkan' }}
                        </span>
                    </td>
                    <td class="aksi">
                        <a href="{{ route('pengguna.edit', $p) }}" class="btn btn-soft btn-sm">Ubah</a>
                        @if ($p->id !== auth()->id())
                            <form method="POST" action="{{ route('pengguna.destroy', $p) }}" onsubmit="return confirm('Hapus akun {{ e($p->name) }}?')" style="display:inline">
                                @csrf @method('DELETE')
                                <button class="link bahaya" style="margin-left:8px">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="kosong">Tidak ada akun yang cocok dengan filter atau kata kunci.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div style="margin-top: 18px">
    {{ $data->links() }}
</div>
@endsection
