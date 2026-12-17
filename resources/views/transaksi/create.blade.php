@extends('layouts.app')
@section('title', 'Transaksi baru')
@section('content')
@php
    $tarif = $layanan->mapWithKeys(fn ($l) => [$l->id => [
        'nama' => $l->nama,
        'metode' => $l->metode_hitung,
        'isSepatu' => $l->isSepatu(),
        'satuan' => $l->satuan(),
        'REGULER' => (float) ($l->tarifBerlaku('REGULER')?->harga_satuan ?? 0),
        'EXPRESS' => (float) ($l->tarifBerlaku('EXPRESS')?->harga_satuan ?? 0),
    ]]);
@endphp
<div class="kepala">
    <div>
        <h1>Transaksi baru</h1>
        <p>Catat nota masuk pelanggan. Total dan rincian dihitung otomatis dari tarif aktif.</p>
    </div>
</div>

<form method="POST" action="{{ route('transaksi.store') }}" class="layout-lebar">
    @csrf
    <div class="stack">
        {{-- Data Pelanggan & Pilihan Layanan --}}
        <section class="panel stack" style="border: 1px solid var(--line); box-shadow: 0 1px 3px rgba(0,0,0,0.04)">
            <h2>1. Pelanggan dan layanan</h2>
            <label class="f">
                <span>Pelanggan</span>
                <select name="pelanggan_id" required>
                    <option value="">-- Pilih pelanggan terdaftar --</option>
                    @foreach ($pelanggan as $p)
                        <option value="{{ $p->id }}" @selected(old('pelanggan_id') == $p->id)>{{ $p->nama }} · {{ $p->no_telp }}</option>
                    @endforeach
                </select>
                <small class="faint">Belum terdaftar? Tambahkan dulu di menu <a href="{{ route('pelanggan.index') }}" class="link">Pelanggan</a>.</small>
            </label>

            <div class="row2">
                <label class="f">
                    <span>Layanan</span>
                    <select name="jenis_layanan_id" id="layanan" required>
                        @foreach ($layanan as $l)
                            @php
                                $reg = $l->tarifBerlaku('REGULER')?->harga_satuan ?? 0;
                                $exp = $l->tarifBerlaku('EXPRESS')?->harga_satuan ?? 0;
                            @endphp
                            <option value="{{ $l->id }}" @selected(old('jenis_layanan_id') == $l->id)>
                                {{ $l->nama }} (per {{ $l->satuan() }}) · Reg: Rp {{ number_format($reg, 0, ',', '.') }} | Exp: Rp {{ number_format($exp, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:8px">
                        <span id="badge-jenis" class="chip">Layanan</span>
                        <span id="info-tarif" class="chip st-diterima" style="font-weight:600">Tarif aktif: Rp 0</span>
                    </div>
                </label>

                <label class="f">
                    <span>Tingkat Kecepatan</span>
                    <select name="tingkat_kecepatan" id="kecepatan">
                        <option value="REGULER">Reguler</option>
                        <option value="EXPRESS" @selected(old('tingkat_kecepatan') === 'EXPRESS')>Express</option>
                    </select>
                </label>
            </div>
        </section>

        {{-- Tabel Rincian Item (Sepatu / Pakaian) --}}
        <section class="panel flush" style="border: 1px solid var(--line); box-shadow: 0 1px 3px rgba(0,0,0,0.04)">
            <div style="padding: 0 16px 14px; display:flex; justify-content:space-between; align-items:flex-end">
                <div>
                    <h2 id="judul-rincian" style="font-size:17px">2. Rincian pakaian</h2>
                    <p id="subjudul-rincian" class="small faint">Masukkan daftar pakaian yang dicuci.</p>
                </div>
                <button type="button" id="tambah" class="btn btn-soft btn-sm">+ Tambah baris</button>
            </div>

            <div class="scroll">
                <table class="tabel" style="border-top: 1px solid var(--line); border-bottom: 1px solid var(--line-2)">
                    <thead>
                        <tr>
                            <th id="col-nama" style="min-width:180px">Jenis Pakaian</th>
                            <th id="col-jumlah" style="width:110px; text-align:center">Jumlah</th>
                            <th id="col-berat" class="kolom-berat" style="width:110px; text-align:right">Berat (kg)</th>
                            <th class="right" style="width:130px">Subtotal</th>
                            <th style="min-width:170px">Kondisi Awal</th>
                            <th style="width:40px; text-align:center"></th>
                        </tr>
                    </thead>
                    <tbody id="baris"></tbody>
                </table>
            </div>
            <div style="padding: 10px 16px; background:#FAFBFE; display:flex; justify-content:space-between; align-items:center;">
                <span class="small faint">Klik <b>+ Tambah baris</b> untuk mencatat item cucian lainnya.</span>
                <span id="ringkasan-item" class="small bold faint">0 item</span>
            </div>
        </section>
    </div>

    {{-- Panel Samping: Voucher, Pembayaran, Ringkasan --}}
    <aside class="stack">
        <section class="panel stack" style="border: 1px solid var(--line); box-shadow: 0 1px 3px rgba(0,0,0,0.04)">
            <h2>3. Voucher dan uang muka</h2>
            <label class="f">
                <span>Kode voucher</span>
                <input name="kode_voucher" value="{{ old('kode_voucher') }}" placeholder="Mis. HEMAT10 (opsional)" style="text-transform:uppercase">
            </label>
            <label class="f">
                <span>Uang muka (Rp)</span>
                <input name="uang_muka" id="uang_muka" type="number" min="0" value="{{ old('uang_muka') }}" placeholder="0">
                <small id="preview-uang-muka" class="faint" style="font-weight:600">Rp 0</small>
            </label>
            <label class="f">
                <span>Metode bayar</span>
                <select name="metode">
                    <option>TUNAI</option>
                    <option>TRANSFER</option>
                    <option>QRIS</option>
                </select>
            </label>
        </section>

        {{-- Kotak Rincian Biaya POS --}}
        <div class="panel" style="background:#F0F5FF; border:1px solid #D0E0FF; border-radius:var(--r); padding:18px;">
            <div style="font-size:13px; font-weight:700; color:var(--blue-d); text-transform:uppercase; letter-spacing:.03em; margin-bottom:10px;">Ringkasan Biaya</div>
            <div style="display:flex; justify-content:space-between; padding:5px 0; font-size:14px;">
                <span class="muted">Subtotal cucian:</span>
                <b id="subtotal-biaya">Rp 0</b>
            </div>
            <div style="display:flex; justify-content:space-between; padding:5px 0; font-size:14px;">
                <span class="muted">Uang muka (DP):</span>
                <span id="dp-biaya" style="color:var(--green); font-weight:600">Rp 0</span>
            </div>
            <div style="border-top: 1px dashed #B8D0FF; margin-top:8px; padding-top:10px; display:flex; justify-content:space-between; align-items:baseline;">
                <span style="font-weight:700; color:var(--ink);">Sisa tagihan:</span>
                <b id="taksiran" style="font:700 22px var(--font-h); color:var(--blue-d);">Rp 0</b>
            </div>
        </div>

        <button class="btn btn-primary btn-block" style="padding: 13px; font-size: 15px;">Simpan dan terbitkan nota</button>
    </aside>
</form>

{{-- Template Baris Tabel HTML Native (rapi, sejajar, tanpa glitch visual) --}}
<template id="tpl">
    <tr>
        <td>
            <input data-f="nama_item" class="input-nama" placeholder="Jenis pakaian" required aria-label="Jenis item" style="padding: 8px 10px;">
        </td>
        <td style="text-align:center">
            <input data-f="jumlah" class="input-jumlah" type="number" min="1" value="1" required aria-label="Jumlah" style="padding: 8px 10px; text-align:center">
        </td>
        <td class="kolom-berat" style="text-align:right">
            <input data-f="berat_kg" class="berat" type="number" step="0.1" min="0.1" placeholder="kg" aria-label="Berat" style="padding: 8px 10px; text-align:right">
        </td>
        <td class="right nowrap">
            <span class="subtotal-item bold" style="color:var(--blue-d); font-size:14px">Rp 0</span>
        </td>
        <td>
            <input data-f="kondisi_awal" placeholder="Kondisi awal (opsional)" aria-label="Kondisi awal" style="padding: 8px 10px;">
        </td>
        <td class="aksi" style="text-align:center">
            <button type="button" class="hapus" aria-label="Hapus baris" title="Hapus baris" style="font-size:18px; line-height:1; width:28px; height:28px; border-radius:50%; background:var(--red-s); color:var(--red); border:0; cursor:pointer; display:inline-grid; place-items:center;">×</button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
    const TARIF = @json($tarif);
    const LAMA = @json(old('items', []));
    const wadah = document.getElementById('baris'), tpl = document.getElementById('tpl');
    const selLayanan = document.getElementById('layanan'), selCepat = document.getElementById('kecepatan');
    const inpDp = document.getElementById('uang_muka'), prevDp = document.getElementById('preview-uang-muka');
    let n = 0;

    function tambah(isi = {}) {
        const el = tpl.content.firstElementChild.cloneNode(true);
        el.querySelectorAll('[data-f]').forEach(i => {
            i.name = `items[${n}][${i.dataset.f}]`;
            if (isi[i.dataset.f] !== undefined && isi[i.dataset.f] !== null) i.value = isi[i.dataset.f];
        });
        n++;
        wadah.appendChild(el);
        atur();
    }

    function atur() {
        const t = TARIF[selLayanan.value];
        const isSepatu = t?.isSepatu || (t?.nama && /sepatu|shoes|sneaker|sandal|boot/i.test(t.nama));
        const perBerat = t?.metode === 'BERAT';

        const judul = document.getElementById('judul-rincian');
        const subjudul = document.getElementById('subjudul-rincian');
        const colNama = document.getElementById('col-nama');
        const colJumlah = document.getElementById('col-jumlah');
        const badgeJenis = document.getElementById('badge-jenis');

        if (badgeJenis) {
            if (isSepatu) {
                badgeJenis.textContent = 'Khusus Sepatu';
                badgeJenis.className = 'chip st-dikeringkan';
            } else if (perBerat) {
                badgeJenis.textContent = 'Layanan Kiloan';
                badgeJenis.className = 'chip st-diterima';
            } else {
                badgeJenis.textContent = 'Layanan Satuan';
                badgeJenis.className = 'chip st-disetrika';
            }
        }

        if (isSepatu) {
            if (judul) judul.textContent = 'Rincian sepatu';
            if (subjudul) subjudul.textContent = 'Masukkan rincian jenis sepatu yang dicuci (dihitung per pasang).';
            if (colNama) colNama.textContent = 'Jenis Sepatu';
            if (colJumlah) colJumlah.textContent = 'Jml (pasang)';
            wadah.querySelectorAll('.input-nama').forEach(i => {
                i.placeholder = 'Jenis sepatu (mis. sneakers, pantofel, boots, canvas)';
                i.setAttribute('aria-label', 'Jenis sepatu');
            });
        } else {
            if (judul) judul.textContent = 'Rincian pakaian';
            if (subjudul) subjudul.textContent = 'Masukkan daftar pakaian yang dicuci.';
            if (colNama) colNama.textContent = 'Jenis Pakaian';
            if (colJumlah) colJumlah.textContent = perBerat ? 'Jumlah' : 'Jml (potong)';
            wadah.querySelectorAll('.input-nama').forEach(i => {
                i.placeholder = 'Jenis pakaian (mis. kemeja, celana, kaos, jaket)';
                i.setAttribute('aria-label', 'Jenis pakaian');
            });
        }

        // Tampilkan atau sembunyikan kolom berat (kg) secara rapi pada thead dan tbody
        document.querySelectorAll('.kolom-berat').forEach(el => {
            el.style.display = perBerat ? '' : 'none';
        });

        wadah.querySelectorAll('.berat').forEach(i => {
            i.disabled = !perBerat;
            i.required = perBerat;
            if (!perBerat) i.value = '';
        });

        hitung();
    }

    function hitung() {
        const t = TARIF[selLayanan.value];
        if (!t) return;
        const harga = t[selCepat.value] || 0;
        let total = 0;
        let countBaris = 0;

        const infoTarif = document.getElementById('info-tarif');
        if (infoTarif) {
            infoTarif.textContent = `Tarif aktif: Rp ${harga.toLocaleString('id-ID')} / ${t.satuan} (${selCepat.value === 'EXPRESS' ? 'Express' : 'Reguler'})`;
        }

        wadah.querySelectorAll('tr').forEach(b => {
            countBaris++;
            const jml = parseFloat(b.querySelector('[data-f=jumlah]').value) || 0;
            const brt = parseFloat(b.querySelector('[data-f=berat_kg]').value) || 0;
            const subtotal = Math.round((t.metode === 'BERAT' ? brt : jml) * harga);
            total += subtotal;

            const subEl = b.querySelector('.subtotal-item');
            if (subEl) {
                subEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            }
        });

        const ringkasanItem = document.getElementById('ringkasan-item');
        if (ringkasanItem) ringkasanItem.textContent = `${countBaris} item baris`;

        const dp = parseFloat(inpDp?.value) || 0;
        const sisa = Math.max(0, total - dp);

        const subtotalBiaya = document.getElementById('subtotal-biaya');
        if (subtotalBiaya) subtotalBiaya.textContent = 'Rp ' + total.toLocaleString('id-ID');

        const dpBiaya = document.getElementById('dp-biaya');
        if (dpBiaya) dpBiaya.textContent = 'Rp ' + dp.toLocaleString('id-ID');

        const elTaksiran = document.getElementById('taksiran');
        if (elTaksiran) elTaksiran.textContent = 'Rp ' + sisa.toLocaleString('id-ID');
    }

    function updateDpPreview() {
        if (inpDp && prevDp) {
            const val = parseFloat(inpDp.value) || 0;
            prevDp.textContent = 'Rp ' + val.toLocaleString('id-ID');
        }
        hitung();
    }

    wadah.addEventListener('input', hitung);
    wadah.addEventListener('click', e => {
        if (e.target.classList.contains('hapus') && wadah.children.length > 1) {
            e.target.closest('tr').remove();
            hitung();
        }
    });

    document.getElementById('tambah').onclick = () => tambah();
    selLayanan.onchange = atur;
    selCepat.onchange = hitung;
    if (inpDp) {
        inpDp.addEventListener('input', updateDpPreview);
    }

    (LAMA.length ? LAMA : [{}]).forEach(tambah);
    updateDpPreview();
</script>
@endpush
