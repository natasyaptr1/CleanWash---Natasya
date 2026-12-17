@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
@php
    $rp = fn ($x) => 'Rp ' . number_format($x, 0, ',', '.');
    $u = auth()->user();
    $stages = [
        'DITERIMA'    => ['label' => 'Diterima', 'step' => '01'],
        'DICUCI'      => ['label' => 'Dicuci', 'step' => '02'],
        'DIKERINGKAN' => ['label' => 'Dikeringkan', 'step' => '03'],
        'DISETRIKA'   => ['label' => 'Disetrika', 'step' => '04'],
        'SELESAI'     => ['label' => 'Siap Diserahkan', 'step' => '05'],
    ];
@endphp
<div class="kepala">
    <div>
        <h1>Halo, {{ strtok($u->name, ' ') }}</h1>
        <p>{{ now()->translatedFormat('l, j F Y') }} &middot; Ringkasan operasional sistem CleanWash</p>
    </div>
    @if ($quickAction && $quickLink)
        <a class="btn btn-primary" href="{{ $quickLink }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            {{ $quickAction }}
        </a>
    @endif
</div>

<div class="stat-grid" aria-label="Ringkasan statistik dashboard">
    @foreach ($cards as $card)
        <section class="stat-card tone-{{ $card['tone'] ?? 'blue' }}">
            <div class="stat-label">{{ $card['label'] }}</div>
            <div class="stat-value">
                @if (!empty($card['money']))
                    {{ $rp($card['value']) }}
                @else
                    {{ number_format($card['value'], 0, ',', '.') }}
                    @if(!empty($card['suffix']))
                        <span>{{ $card['suffix'] }}</span>
                    @endif
                @endif
            </div>
        </section>
    @endforeach
</div>

<div class="alur" aria-label="Jumlah cucian di setiap tahap">
    @foreach ($alur as $s => $n)
        @php
            $tujuan = $u->adalah('FO') ? route('transaksi.index', ['status' => $s]) : ($u->adalah('PRODUKSI') ? route('produksi.index') : ($u->adalah('KURIR') ? route('pengantaran.index') : route('dashboard')));
            $info = $stages[$s] ?? ['label' => ucfirst(strtolower($s)), 'step' => ''];
        @endphp
        <a href="{{ $tujuan }}" class="s-{{ strtolower($s) }}" title="Lihat transaksi status {{ $info['label'] }}">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <span class="faint small" style="font-weight:700; letter-spacing:.05em">TAHAP {{ $info['step'] }}</span>
                <span class="n">{{ $n }}</span>
            </div>
            <div class="t">{{ $info['label'] }}</div>
        </a>
    @endforeach
</div>

<div class="layout-lebar dashboard-layout">
    <section class="panel flush">
        <div style="padding: 0 16px 14px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <div>
                <h2 style="font-size:16px;">Transaksi Terbaru</h2>
                <p class="small faint">Daftar transaksi terakhir yang tercatat di sistem.</p>
            </div>
            @php
                $lihatSemua = $u->adalah('FO') ? route('transaksi.index') : ($u->adalah('KURIR') ? route('pengantaran.index') : ($u->adalah('PRODUKSI') ? route('produksi.index') : route('dashboard')));
            @endphp
            <a href="{{ $lihatSemua }}" class="link small bold">Lihat semua &rarr;</a>
        </div>
        <div class="scroll">
            <table class="tabel" style="border-top: 1px solid var(--line)">
                <thead>
                    <tr>
                        <th>Nota</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($terbaru as $t)
                    <tr>
                        <td class="bold">
                            <a href="{{ route('transaksi.show', $t) }}" class="link bold">{{ $t->nomor_nota }}</a>
                            <div class="faint small">{{ $t->tanggal_terima->translatedFormat('j M Y') }}</div>
                        </td>
                        <td>
                            <div class="bold">{{ $t->pelanggan->nama }}</div>
                            <div class="faint small">{{ $t->pelanggan->no_telp }}</div>
                        </td>
                        <td>
                            <div class="bold">{{ $t->layanan->nama }}</div>
                            <span class="chip {{ $t->tingkat_kecepatan === 'EXPRESS' ? 'st-dikeringkan' : 'st-diterima' }}" style="font-size:11px; margin-top:3px">
                                {{ ucfirst(strtolower($t->tingkat_kecepatan)) }}
                            </span>
                        </td>
                        <td>
                            <span class="chip {{ $t->kelas() }}">{{ $t->statusLabel() }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="kosong">Belum ada transaksi. Nota pertama akan muncul di sini.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel stack">
        <div>
            <h2>Informasi Penting</h2>
            <p class="small faint" style="margin-top:4px;">{{ $quickText ?? 'Lihat ringkasan data yang paling sering dibutuhkan hari ini.' }}</p>
        </div>

        <div class="info-list">
            @foreach ($infoPanel as $item)
                <div>
                    <span>{{ $item['label'] }}</span>
                    <strong>{{ $item['value'] }}</strong>
                </div>
            @endforeach
        </div>

        @if ($quickAction && $quickLink)
            <a class="btn btn-soft btn-block" href="{{ $quickLink }}">{{ $quickAction }}</a>
        @endif
    </section>
</div>
@endsection
