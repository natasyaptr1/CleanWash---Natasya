@extends('layouts.app')
@section('title', 'Pengantaran')
@section('content')
<div class="kepala">
    <div>
        <h1>Pengantaran Laundry</h1>
        <p>Jadwalkan beberapa nota sekaligus, catat hasil tiap alamat, dan ulangi pengantaran yang gagal.</p>
    </div>
</div>
<section class="panel stack" style="margin-bottom:24px">
    <h2>1. Buat jadwal pengantaran</h2>
    <form method="POST" action="{{ route('pengantaran.store') }}" class="stack">
        @csrf
        <label class="f">
            <span>Tanggal dan Jam Berangkat</span>
            <input type="datetime-local" name="tanggal_jadwal" value="{{ old('tanggal_jadwal', now()->addHour()->format('Y-m-d\TH:i')) }}" required>
        </label>
        <div class="bold">Pilih nota siap antar (boleh lebih dari satu)</div>
        @forelse($siap as $t)
            <label style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--line);border-radius:10px">
                <input type="checkbox" name="transaksi_ids[]" value="{{ $t->id }}" @checked(in_array($t->id, old('transaksi_ids', [])))>
                <span>
                    <b>{{ $t->nomor_nota }} · {{ $t->pelanggan->nama }}</b>
                    <span class="muted small" style="display:block">{{ $t->pelanggan->alamat ?: 'Alamat belum diisi' }} · {{ $t->sisa_bayar > 0 ? 'Bayar setelah antar disetujui' : 'Lunas' }}</span>
                </span>
            </label>
        @empty
            <p class="muted">Tidak ada nota siap antar. Nota harus berstatus SELESAI dan lunas, kecuali pelanggan diizinkan membayar setelah penerimaan.</p>
        @endforelse
        <button class="btn btn-primary" type="submit" @disabled($siap->isEmpty())>Buat Jadwal dan Simpan Nota</button>
    </form>
</section>
<section class="stack">
    <h2>2. Perjalanan dan riwayat pengantaran</h2>
    @forelse($jadwal as $g)
        <article class="panel stack">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                <div>
                    <b>Perjalanan #{{ $g->id }}</b>
                    <div class="small muted">{{ $g->tanggal_jadwal->translatedFormat('d F Y H:i') }} · {{ $g->kurir?->name }}</div>
                </div>
                <span class="chip st-diterima">{{ str_replace('_',' ',$g->status) }}</span>
            </div>
            @if($g->status === 'DIJADWALKAN')
                <form method="POST" action="{{ route('pengantaran.mulai', $g) }}">
                    @csrf
                    <button class="btn btn-primary btn-sm">Mulai Perjalanan</button>
                </form>
            @endif
            <div class="scroll">
                <table class="tabel">
                    <thead><tr><th>Urutan / Nota</th><th>Alamat</th><th>Status</th><th>Tindakan</th></tr></thead>
                    <tbody>
                    @foreach($g->detail as $d)
                        <tr>
                            <td>
                                <a class="link bold" href="{{ route('transaksi.show',$d->transaksi) }}">{{ $d->urutan_tujuan }}. {{ $d->transaksi?->nomor_nota }}</a>
                                <div class="small faint">{{ $d->transaksi?->pelanggan?->nama }}</div>
                            </td>
                            <td>{{ $d->alamat_tujuan }}</td>
                            <td><b>{{ $d->status_per_stop }}</b>
                                @if($d->alasan_gagal)<div class="small muted">Alasan: {{ $d->alasan_gagal }}</div>@endif
                                @if($d->diterima_pada)<div class="small faint">{{ $d->diterima_pada->format('d/m/Y H:i') }}</div>@endif
                            </td>
                            <td style="min-width:240px">
                                @if($g->status==='DALAM_PERJALANAN' && $d->status_per_stop==='DALAM_PERJALANAN')
                                    <form method="POST" action="{{ route('pengantaran.hasil',$d) }}" class="stack" style="gap:8px">
                                        @csrf
                                        <select name="hasil" required>
                                            <option value="DITERIMA">Diterima pelanggan</option>
                                            <option value="GAGAL">Gagal diantar</option>
                                        </select>
                                        <input name="alasan_gagal" placeholder="Alasan bila gagal (wajib)">
                                        <button class="btn btn-dark btn-sm">Simpan Hasil Nota</button>
                                    </form>
                                @elseif($d->status_per_stop==='GAGAL')
                                    <form method="POST" action="{{ route('pengantaran.jadwalkan-ulang',$d) }}" class="stack" style="gap:8px">
                                        @csrf
                                        <label class="small">Jadwal ulang</label>
                                        <input type="datetime-local" name="tanggal_jadwal" value="{{ now()->addDay()->format('Y-m-d\TH:i') }}" required>
                                        <button class="btn btn-soft btn-sm">Jadwalkan Ulang</button>
                                    </form>
                                @else
                                    <span class="small faint">Tidak ada tindakan</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @empty
        <div class="panel"><p class="muted">Belum ada jadwal pengantaran.</p></div>
    @endforelse
    {{ $jadwal->links() }}
</section>
@endsection
