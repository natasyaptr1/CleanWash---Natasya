@extends('layouts.app')
@section('title', 'Antrean Produksi')
@section('content')
<div class="kepala">
    <div>
        <h1>Antrean Produksi</h1>
        <p>Kelola dan perbarui tahap pengerjaan cucian pelanggan yang sedang diproses.</p>
    </div>
    <div class="chip ok" style="font-size:13px; padding:6px 14px">
        <span>{{ count($data) }} nota dalam proses</span>
    </div>
</div>

<div class="antrean">
    @forelse ($data as $t)
        @php
            $isExpress = $t->tingkat_kecepatan === 'EXPRESS';
            $next = $t->tahapBerikutnya();
        @endphp
        <article class="item st-{{ strtolower($t->status) }}-b" style="display:flex; flex-direction:column; justify-content:space-between; min-height: 210px;">
            <div>
                {{-- Header Kartu --}}
                <div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start">
                    <div>
                        <a href="{{ route('transaksi.show', $t) }}" class="bold link" style="font-size:15px">{{ $t->nomor_nota }}</a>
                        <div class="faint small">{{ $t->tanggal_terima->translatedFormat('j M Y') }}</div>
                    </div>
                    <span class="chip {{ $t->kelas() }}">{{ $t->statusLabel() }}</span>
                </div>

                {{-- Detail Pelanggan & Layanan --}}
                <div style="margin-top:14px; padding: 10px 12px; background: var(--surface-alt); border-radius: var(--r-s); border: 1px solid var(--line-2)">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span class="bold" style="font-size:14px">{{ $t->pelanggan->nama }}</span>
                        @if ($isExpress)
                            <span class="chip st-dikeringkan" style="font-size:10.5px">EXPRESS</span>
                        @endif
                    </div>
                    <div class="faint small" style="margin-top:3px; display:flex; align-items:center; gap:5px">
                        <span>{{ $t->layanan->nama }}</span>
                        <span>&middot;</span>
                        <span>{{ $t->detail->count() }} item rincian</span>
                    </div>
                </div>
            </div>

            <a class="link" href="{{ route('transaksi.show', $t) }}">Lihat detail / timbang ulang / insiden</a>
            {{-- Tombol Aksi Maju Tahap --}}
            <div style="margin-top:16px;">
                @if ($next)
                    <form method="POST" action="{{ route('produksi.maju', $t) }}">
                        @csrf
                        <button class="btn btn-primary btn-block btn-sm" style="padding: 10px; font-weight:700">
                            Tandai {{ ucfirst(strtolower($next)) }} &rarr;
                        </button>
                    </form>
                @else
                    <div class="center small bold faint" style="padding:8px; background:var(--green-s); color:var(--green-d); border-radius:var(--r-s)">
                        Tahap produksi selesai
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="panel kosong" style="grid-column:1/-1; background:#fff; padding:60px 20px;">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:12px"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg>
            <h2 style="font-size: 18px; margin-bottom: 6px;">Antrean Produksi Kosong</h2>
            <p class="muted">Tidak ada cucian yang sedang menunggu pengerjaan saat ini. Nota baru akan otomatis muncul di sini setelah dibuat oleh kasir.</p>
        </div>
    @endforelse
</div>
@endsection
