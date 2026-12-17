@extends('layouts.app')
@section('title', 'Pelanggan')
@section('content')
<div class="kepala">
    <div>
        <h1>Data Pelanggan</h1>
        <p>Kelola data kontak pelanggan untuk pembuatan nota dan riwayat cucian.</p>
    </div>
</div>

<div class="master-layout">
    {{-- Form Tambah Pelanggan --}}
    <details class="master-form" @if($errors->any()) open @endif>
<summary class="btn btn-primary">+ Tambah pelanggan</summary>
<form method="POST" action="{{ route('pelanggan.store') }}" class="panel stack">
        @csrf
        <h2>Tambah pelanggan baru</h2>
        
        <label class="f">
            <span>Nama lengkap</span>
            <input name="nama" value="{{ old('nama') }}" placeholder="Contoh: Budi Santoso" required>
        </label>
        
        <label class="f">
            <span>Nomor WhatsApp / HP</span>
            <input name="no_telp" value="{{ old('no_telp') }}" placeholder="Contoh: 081234567890" required inputmode="tel">
        </label>
        
        <label class="f">
            <span>Alamat tempat tinggal</span>
            <textarea name="alamat" rows="3" placeholder="Alamat penjemputan / pengantaran (opsional)">{{ old('alamat') }}</textarea>
        </label>
        
        <label class="cek">
            <input type="checkbox" name="boleh_bayar_tempo" value="1" @checked(old('boleh_bayar_tempo'))>
            Boleh bayar setelah ambil (Tempo)
        </label>
        
        <button class="btn btn-primary btn-block">Simpan Pelanggan</button>
    </form>
</details>

    {{-- Tabel Data Pelanggan --}}
    <div>
        <form class="cari" method="GET" action="{{ route('pelanggan.index') }}">
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau nomor telepon pelanggan...">
            <button class="btn btn-soft">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Cari
            </button>
            @if(request('q'))
                <a href="{{ route('pelanggan.index') }}" class="btn btn-soft">Reset</a>
            @endif
        </form>

        <div class="panel flush">
            <div style="padding: 0 16px 12px; display:flex; justify-content:space-between; align-items:center;">
                <span class="small faint">Daftar pelanggan terdaftar</span>
                <span class="chip" style="font-size:12px; font-weight:600">{{ $data->total() }} pelanggan</span>
            </div>
            <div class="scroll">
                <table class="tabel" style="border-top: 1px solid var(--line)">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>No. Kontak</th>
                            <th class="center" style="width:100px">Total Nota</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($data as $p)
                        <tr>
                            <td>
                                <div class="bold" style="font-size:14px">{{ $p->nama }}</div>
                                @if ($p->alamat)
                                    <div class="faint small" style="margin-top:2px">{{ $p->alamat }}</div>
                                @endif
                                @if ($p->boleh_bayar_tempo)
                                    <span class="chip st-disetrika" style="margin-top:4px; font-size:11px">Tempo (Bayar Nanti)</span>
                                @endif
                            </td>
                            <td class="nowrap">
                                <span class="bold" style="font-size:13.5px">{{ $p->no_telp }}</span>
                            </td>
                            <td class="center">
                                <span class="chip {{ $p->transaksi_count > 0 ? 'st-diterima' : '' }}" style="font-size:12px">
                                    {{ $p->transaksi_count }} nota
                                </span>
                            </td>
                            <td class="aksi">
                                <form method="POST" action="{{ route('pelanggan.destroy', $p) }}" onsubmit="return confirm('Hapus pelanggan {{ e($p->nama) }}?')" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="link bahaya">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="kosong">Belum ada pelanggan terdaftar. Tambahkan melalui tombol tambah.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div style="margin-top: 18px">
            {{ $data->links() }}
        </div>
    </div>
</div>
@endsection
