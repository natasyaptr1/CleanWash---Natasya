@extends('layouts.app')
@section('title', $transaksi->nomor_nota)
@section('content')
@php
    $rp = fn ($x) => 'Rp ' . number_format($x, 0, ',', '.');
    $u = auth()->user();
    $tahap = $transaksi->layanan->daftar_tahap_proses;
    $kini = array_search($transaksi->status, $tahap, true);
    $berikut = $transaksi->tahapBerikutnya();
    $isSepatu = $transaksi->layanan->isSepatu();
@endphp

<div class="kepala no-print">
    <div>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px">
            <a href="{{ $u->adalah('FO') ? route('transaksi.index') : ($u->adalah('KURIR') ? route('pengantaran.index') : route('produksi.index')) }}" class="link small bold">← Kembali ke daftar transaksi</a>
        </div>
        <h1>Nota #{{ $transaksi->nomor_nota }}</h1>
        <p>Diterima pada {{ $transaksi->tanggal_terima->translatedFormat('l, j F Y') }} oleh <b>{{ $transaksi->petugas->name }}</b></p>
    </div>
    <div style="display:flex; gap:10px; align-items:center">
        <span class="chip {{ $transaksi->kelas() }}" style="font-size:13px; padding:6px 14px">
            {{ $transaksi->statusLabel() }}
        </span>
        <button type="button" onclick="window.print()" class="btn btn-soft btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak Nota
        </button>
    </div>
</div>

<div class="layout-lebar">
    <div class="stack">
        {{-- Tiket Fisik / Lembar Nota --}}
        <section class="tiket">
            <div class="tiket-kepala">
                <div>
                    <div class="faint small" style="text-transform:uppercase; letter-spacing:.05em; font-weight:700">Nota Resmi CleanWash</div>
                    <div class="nota">{{ $transaksi->nomor_nota }}</div>
                </div>
                <div class="right">
                    <div class="faint small" style="text-transform:uppercase; letter-spacing:.05em; font-weight:700">Tanggal Transaksi</div>
                    <b style="font-size:15px">{{ $transaksi->tanggal_terima->translatedFormat('j F Y') }}</b>
                </div>
            </div>

            <div class="sobek"></div>

            <div class="pasangan">
                <div>
                    <span>Pelanggan</span>
                    <b>{{ $transaksi->pelanggan->nama }}</b>
                    <div class="muted small" style="margin-top:2px">{{ $transaksi->pelanggan->no_telp }}</div>
                    @if($transaksi->pelanggan->alamat)
                        <div class="faint small" style="margin-top:2px">{{ $transaksi->pelanggan->alamat }}</div>
                    @endif
                </div>
                <div>
                    <span>Layanan & Kecepatan</span>
                    <b>{{ $transaksi->layanan->nama }}</b>
                    <div style="margin-top:4px">
                        <span class="chip {{ $transaksi->tingkat_kecepatan === 'EXPRESS' ? 'st-dikeringkan' : 'st-diterima' }}" style="font-size:11px">
                            {{ ucfirst(strtolower($transaksi->tingkat_kecepatan)) }}
                        </span>
                        <span class="chip" style="font-size:11px">Dihitung per {{ $transaksi->layanan->satuan() }}</span>
                    </div>
                </div>
            </div>

            <div class="sobek"></div>

            {{-- Tabel Rincian Item --}}
            <div class="scroll">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>{{ $isSepatu ? 'Rincian Sepatu' : 'Rincian Pakaian' }}</th>
                            <th style="width:110px">Jumlah</th>
                            @if ($transaksi->layanan->metode_hitung === 'BERAT')
                                <th style="width:110px">Berat</th>
                            @endif
                            <th class="right" style="width:130px">Tarif</th>
                            <th class="right" style="width:140px">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($transaksi->detail as $d)
                        <tr>
                            <td>
                                <div class="bold" style="font-size:14px">{{ $d->nama_item }}</div>
                                @if ($d->kondisi_awal)
                                    <div class="faint small" style="margin-top:2px">Kondisi: {{ $d->kondisi_awal }}</div>
                                @endif
                            </td>
                            <td>{{ $d->jumlah }} <span class="faint small">{{ $transaksi->layanan->satuan() }}</span></td>
                            @if ($transaksi->layanan->metode_hitung === 'BERAT')
                                <td>{{ $d->berat_kg ? rtrim(rtrim($d->berat_kg, '0'), '.') . ' kg' : '–' }}</td>
                            @endif
                            <td class="right nowrap">{{ $rp($d->harga_satuan_snapshot) }}</td>
                            <td class="right nowrap bold" style="color:var(--ink)">{{ $rp($d->subtotal) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Perhitungan Total --}}
            <div class="total">
                <div>
                    <span class="muted">Total Harga Cucian:</span>
                    <b style="font-size:14.5px">{{ $rp($transaksi->total_harga) }}</b>
                </div>
                @if ($transaksi->diskon_voucher > 0)
                    <div style="color:var(--green-d)">
                        <span>Diskon Voucher ({{ $transaksi->voucher?->nomor_voucher }}):</span>
                        <b>− {{ $rp($transaksi->diskon_voucher) }}</b>
                    </div>
                @endif
                <div>
                    <span class="muted">Sudah Dibayar:</span>
                    <span style="color:var(--green-d); font-weight:600">{{ $rp($transaksi->pembayaran->sum('jumlah')) }}</span>
                </div>
                <div class="akhir">
                    <span>Sisa Tagihan:</span>
                    @if ($transaksi->sisa_bayar > 0)
                        <span style="color:var(--red-d)">{{ $rp($transaksi->sisa_bayar) }}</span>
                    @else
                        <span style="color:var(--green-d)">Lunas</span>
                    @endif
                </div>
            </div>
        </section>

        {{-- Riwayat Pembayaran --}}
        <section class="panel no-print">
            <h2>Riwayat Pembayaran</h2>
            @if ($transaksi->pembayaran->isEmpty())
                <p class="muted" style="margin-top:10px">Belum ada riwayat pembayaran yang tercatat.</p>
            @else
                <ul class="riwayat" style="margin-top:10px">
                    @foreach ($transaksi->pembayaran as $p)
                        <li>
                            <div>
                                <span class="bold">{{ $p->jenis === 'UANG_MUKA' ? 'Uang Muka (DP)' : 'Pelunasan' }}</span>
                                <span class="chip st-diterima" style="font-size:11px; margin-left:6px">{{ ucfirst(strtolower($p->metode)) }}</span>
                                <div class="faint small" style="margin-top:2px">
                                    {{ $p->created_at->translatedFormat('j F Y, H:i') }} WIB · dicatat oleh {{ $p->petugas?->name ?? 'Petugas' }}
                                </div>
                            </div>
                            <b class="bold" style="font-size:15px; color:var(--green-d)">{{ $rp($p->jumlah) }}</b>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    {{-- Kolom Aksi Samping (Sidebar) --}}
    <aside class="stack no-print">
        {{-- Majukan Tahap Produksi --}}
        @if ($u->adalah('PRODUKSI') && $berikut && $berikut !== 'DIAMBIL' && $transaksi->status !== 'DIBATALKAN')
            <form method="POST" action="{{ route('produksi.maju', $transaksi) }}" class="panel stack" style="border: 2px solid var(--blue-border); background: #F0F6FF">
                @csrf
                <div>
                    <h2 style="color:var(--blue-d); margin-bottom:4px">Proses Produksi</h2>
                    <p class="small muted">Status saat ini: <b>{{ $transaksi->statusLabel() }}</b></p>
                </div>
                <button class="btn btn-primary btn-block" style="padding:12px; font-weight:700">
                    Tandai {{ ucfirst(strtolower($berikut)) }} →
                </button>
            </form>
        @endif

        {{-- Form Catat Pembayaran / Pelunasan --}}
        @if ($u->adalah('FO') && $transaksi->sisa_bayar > 0 && $transaksi->status !== 'DIBATALKAN')
            <form method="POST" action="{{ route('transaksi.bayar', $transaksi) }}" class="panel stack">
                @csrf
                <div>
                    <h2>Catat Pembayaran</h2>
                    <p class="small muted">Sisa tagihan: <b style="color:var(--red-d)">{{ $rp($transaksi->sisa_bayar) }}</b></p>
                </div>
                <label class="f">
                    <span>Nominal Bayar (Rp)</span>
                    <input name="jumlah" type="number" min="1" max="{{ (int) $transaksi->sisa_bayar }}" value="{{ (int) $transaksi->sisa_bayar }}" required>
                </label>
                <label class="f">
                    <span>Metode Pembayaran</span>
                    <select name="metode">
                        <option>TUNAI</option>
                        <option>TRANSFER</option>
                        <option>QRIS</option>
                    </select>
                </label>
                <button class="btn btn-dark btn-block" style="padding:11px">Simpan Pembayaran</button>
            </form>
        @endif

        {{-- Form Penyerahan Cucian --}}
        @if ($u->adalah('FO') && $transaksi->status === 'SELESAI')
            <form method="POST" action="{{ route('transaksi.ambil', $transaksi) }}" class="panel stack" style="border: 2px solid #FDE68A; background: #FFFBEB">
                @csrf
                <div>
                    <h2 style="color:#B45309; margin-bottom:4px">Pengambilan Cucian</h2>
                    <p class="small muted">Pastikan pelanggan membawa nota atau bukti nomor nota sebelum cucian diserahkan.</p>
                </div>
                <button class="btn btn-sun btn-block" style="padding:12px">Serahkan Cucian ke Pelanggan</button>
            </form>
        @endif

        {{-- Pengelolaan revisi dan kejadian mengacu pada use case laporan UTS. --}}
        @if ($u->adalah('PRODUKSI') && $transaksi->layanan->metode_hitung === 'BERAT' && !in_array($transaksi->status,['SELESAI','DIAMBIL','DIKIRIM','DIBATALKAN']))
            <section class="panel stack">
                <h2>Penimbangan Ulang</h2>
                <p class="small muted">Gunakan tarif yang tersimpan pada nota saat diterima.</p>
                <form method="POST" action="{{ route('produksi.timbang',$transaksi) }}" class="stack">
                    @csrf
                    <label class="f"><span>Rincian Pakaian</span>
                        <select name="detail_pakaian_id" required>
                            @foreach($transaksi->detail as $d)
                                <option value="{{ $d->id }}">{{ $d->nama_item }} ({{ $d->berat_kg }} kg)</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="f"><span>Berat Hasil Timbang (kg)</span><input name="berat_kg" type="number" min="0.1" step="0.01" required></label>
                    <label class="f"><span>Alasan (opsional)</span><input name="alasan" maxlength="255" placeholder="Selisih berat setelah timbang ulang"></label>
                    <button class="btn btn-soft btn-block">Simpan Berat dan Hitung Ulang</button>
                </form>
            </section>
        @endif
        @if ($u->adalah('PRODUKSI') && !in_array($transaksi->status,['DIAMBIL','DIKIRIM','DIBATALKAN']))
            <section class="panel stack">
                <h2>Laporkan Rusak / Hilang</h2>
                <form method="POST" action="{{ route('insiden.store',$transaksi) }}" class="stack">
                    @csrf
                    <label class="f"><span>Detail Pakaian</span><select name="detail_pakaian_id">
                        @foreach($transaksi->detail as $d)<option value="{{ $d->id }}">{{ $d->nama_item }}</option>@endforeach
                    </select></label>
                    <label class="f"><span>Jenis Kejadian</span><select name="jenis"><option value="RUSAK">Rusak</option><option value="HILANG">Hilang</option></select></label>
                    <label class="f"><span>Deskripsi</span><textarea name="deskripsi" maxlength="255" rows="3" required></textarea></label>
                    <button class="btn btn-soft btn-block">Simpan Laporan</button>
                </form>
            </section>
        @endif
        @if($u->adalah('FO') && !in_array($transaksi->status,['SELESAI','DIAMBIL','DIKIRIM','DIBATALKAN']))
            <section class="panel stack">
                <h2>Revisi Layanan</h2>
                <form method="POST" action="{{ route('transaksi.ubah-layanan',$transaksi) }}" class="stack">
                    @csrf
                    <label class="f"><span>Layanan Baru</span><select name="jenis_layanan_id">
                        @foreach(\App\Models\JenisLayanan::orderBy('nama')->get() as $l)
                            <option value="{{ $l->id }}" @selected($l->id === $transaksi->jenis_layanan_id)>{{ $l->nama }}</option>
                        @endforeach
                    </select></label>
                    <label class="f"><span>Kecepatan</span><select name="tingkat_kecepatan">
                        @foreach(['REGULER','EXPRESS'] as $k)<option value="{{ $k }}" @selected($k === $transaksi->tingkat_kecepatan)>{{ $k }}</option>@endforeach
                    </select></label>
                    <label class="f"><span>Alasan Revisi</span><input name="alasan" required maxlength="255"></label>
                    <button class="btn btn-soft btn-block">Simpan Revisi Layanan</button>
                </form>
            </section>
            <section class="panel stack">
                <h2>Batalkan Transaksi</h2>
                <p class="small muted">Jika sudah diproses, tentukan biaya yang timbul sesuai kebijakan. Jika sudah ada pembayaran lebih dari biaya pembatalan, selesaikan refund terlebih dahulu.</p>
                <form method="POST" action="{{ route('transaksi.batal',$transaksi) }}" class="stack" onsubmit="return confirm('Batalkan transaksi ini? Riwayat tetap tercatat.');">
                    @csrf
                    <label class="f"><span>Alasan Pembatalan</span><input name="alasan" required maxlength="255"></label>
                    <label class="f"><span>Biaya Proses (Rp)</span><input name="biaya_proses" type="number" min="0" step="1" value="0" required></label>
                    <button class="btn btn-soft btn-block">Konfirmasi Pembatalan</button>
                </form>
            </section>
        @endif
        @if($transaksi->insiden->isNotEmpty())
            <section class="panel stack">
                <h2>Laporan Kerusakan / Kehilangan</h2>
                @foreach($transaksi->insiden as $insiden)
                    <div style="border-bottom:1px solid var(--line);padding-bottom:12px">
                        <b>{{ $insiden->jenis }} · {{ $insiden->detailPakaian?->nama_item }}</b>
                        <p class="small muted">{{ $insiden->deskripsi }}<br>Status: {{ $insiden->status_persetujuan }}</p>
                        @if($insiden->nilai_kompensasi !== null)<p class="small">Kompensasi: {{ $rp($insiden->nilai_kompensasi) }}</p>@endif
                        @if($u->adalah('FO') && $insiden->status_persetujuan==='MENUNGGU')
                            <form method="POST" action="{{ route('insiden.putusan',$insiden) }}" class="stack" style="gap:8px">
                                @csrf
                                <select name="status_persetujuan"><option value="DISETUJUI">Setujui kompensasi</option><option value="DITOLAK">Tolak kompensasi</option></select>
                                <input type="number" name="nilai_kompensasi" min="0" step="1" placeholder="Nilai kompensasi (Rp)">
                                <button class="btn btn-soft btn-sm">Simpan Keputusan</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>
        @endif
        @if($transaksi->revisi->isNotEmpty())
            <section class="panel stack"><h2>Riwayat Revisi</h2>
                @foreach($transaksi->revisi as $rev)
                    <div class="small" style="border-bottom:1px solid var(--line);padding:7px 0">
                        <b>{{ $rev->jenis }}</b> · {{ $rev->created_at->format('d/m/Y H:i') }}<br>
                        <span class="muted">{{ $rev->alasan }}</span><br>
                        {{ $rev->nilai_lama }} → {{ $rev->nilai_baru }}
                    </div>
                @endforeach
            </section>
        @endif
        @if($transaksi->detailPengantaran->isNotEmpty())
            <section class="panel stack"><h2>Riwayat Pengantaran</h2>
                @foreach($transaksi->detailPengantaran as $peng)
                    <div class="small">Perjalanan #{{ $peng->pengantaran_id }} · <b>{{ $peng->status_per_stop }}</b>
                        @if($peng->alasan_gagal)<div class="muted">{{ $peng->alasan_gagal }}</div>@endif
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Diagram Tahap Pengerjaan (Timeline) --}}
        <section class="panel">
            <h2 style="margin-bottom:18px">Tahap Pengerjaan</h2>
            @if ($transaksi->status === 'DIBATALKAN')
                <div class="center" style="padding:20px; background:var(--red-s); border-radius:var(--r-s); color:var(--red-d)">
                    <b>Transaksi ini telah dibatalkan.</b>
                </div>
            @else
                <ol class="langkah">
                    @foreach ($tahap as $i => $s)
                        <li class="{{ $kini !== false && $i < $kini ? 'lalu' : ($i === $kini ? 'kini' : '') }}">
                            {{ ucfirst(strtolower($s)) }}
                        </li>
                    @endforeach
                </ol>
            @endif

            <ul class="riwayat" style="margin-top:22px">
                @foreach ($transaksi->riwayat as $r)
                    <li>
                        <div>
                            <b>{{ ucfirst(strtolower($r->status)) }}</b>
                            @if ($r->catatan)
                                <div class="faint small">{{ $r->catatan }}</div>
                            @endif
                        </div>
                        <span class="faint small right">
                            {{ $r->waktu_ubah->translatedFormat('j M, H:i') }}<br>
                            {{ $r->petugas?->name ?? 'Petugas' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </aside>
</div>
@endsection
