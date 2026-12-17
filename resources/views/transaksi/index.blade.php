@extends('layouts.app')
@section('title', 'Transaksi')
@section('content')
<div class="kepala">
    <div>
        <h1>Daftar Transaksi</h1>
        <p>Kelola semua nota cucian, pantau status pengerjaan, dan sisa pembayaran.</p>
    </div>
    <a href="{{ route('transaksi.create') }}" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Buat transaksi baru
    </a>
</div>

<form class="cari" method="GET" action="{{ route('transaksi.index') }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nomor nota atau nama pelanggan...">
    <select name="status" onchange="this.form.submit()">
        <option value="">-- Semua Status --</option>
        @foreach (['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI', 'DIAMBIL', 'DIBATALKAN'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(strtolower($s)) }}</option>
        @endforeach
    </select>
    <button class="btn btn-soft">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        Cari
    </button>
    @if(request('q') || request('status'))
        <a href="{{ route('transaksi.index') }}" class="btn btn-soft">Reset</a>
    @endif
</form>

<div class="panel flush">
    <div style="padding: 0 16px 12px; display:flex; justify-content:space-between; align-items:center;">
        <span class="small faint">Menampilkan hasil transaksi</span>
        <span class="chip" style="font-size:12px; font-weight:600">{{ $data->total() }} total nota</span>
    </div>
    <div class="scroll">
        <table class="tabel" style="border-top: 1px solid var(--line)">
            <thead>
                <tr>
                    <th>Nota</th>
                    <th>Pelanggan</th>
                    <th>Layanan & Kecepatan</th>
                    <th class="right">Sisa Tagihan</th>
                    <th>Status</th>
                    <th class="aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($data as $t)
                <tr>
                    <td>
                        <a class="bold link" href="{{ route('transaksi.show', $t) }}" style="font-size:14px">{{ $t->nomor_nota }}</a>
                        <div class="faint small">{{ $t->tanggal_terima->translatedFormat('j M Y') }}</div>
                    </td>
                    <td>
                        <div class="bold">{{ $t->pelanggan->nama }}</div>
                        <div class="faint small">{{ $t->pelanggan->no_telp }}</div>
                    </td>
                    <td>
                        <div class="bold">{{ $t->layanan->nama }}</div>
                        <span class="chip {{ $t->tingkat_kecepatan === 'EXPRESS' ? 'st-dikeringkan' : 'st-diterima' }}" style="font-size:11px; margin-top:2px">
                            {{ ucfirst(strtolower($t->tingkat_kecepatan)) }}
                        </span>
                    </td>
                    <td class="right nowrap">
                        @if ($t->sisa_bayar > 0)
                            <b style="color:var(--red-d); font-size:14px">Rp {{ number_format($t->sisa_bayar, 0, ',', '.') }}</b>
                            <div class="faint small">Belum lunas</div>
                        @else
                            <span class="chip ok" style="font-size:11.5px">Lunas</span>
                        @endif
                    </td>
                    <td>
                        <span class="chip {{ $t->kelas() }}">{{ $t->statusLabel() }}</span>
                    </td>
                    <td class="aksi">
                        <a href="{{ route('transaksi.show', $t) }}" class="btn btn-soft btn-sm">Buka Nota</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="kosong">Tidak ada transaksi yang cocok dengan pencarian Anda.</td>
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
