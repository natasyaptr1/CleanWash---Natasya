@extends('layouts.app')
@section('title', isset($editLayanan) ? 'Ubah Layanan' : 'Layanan')
@section('content')
<div class="kepala">
    <div>
        <h1>Layanan dan tarif</h1>
        <p>Kelola daftar layanan cuci, satuan hitung, dan tarif kecepatan yang berlaku.</p>
    </div>
</div>

<div class="master-layout">
    {{-- Form Tambah / Ubah Layanan --}}
    <details class="master-form" @if($errors->any() || isset($editLayanan)) open @endif>
<summary class="btn btn-primary">+ Tambah layanan</summary>
<form method="POST" action="{{ isset($editLayanan) ? route('layanan.update', $editLayanan) : route('layanan.store') }}" class="panel stack">
        @csrf
        @if (isset($editLayanan))
            @method('PUT')
        @endif

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px">
            <h2>{{ isset($editLayanan) ? 'Ubah layanan' : 'Tambah layanan' }}</h2>
            @if (isset($editLayanan))
                <a href="{{ route('layanan.index') }}" class="link small">Batal</a>
            @endif
        </div>

        <label class="f">
            <span>Nama layanan</span>
            <input name="nama" value="{{ old('nama', $editLayanan->nama ?? '') }}" placeholder="Mis. Cuci Kiloan, Cuci Sepatu" required>
        </label>

        <label class="f">
            <span>Cara hitung & satuan</span>
            <select name="metode_hitung" id="metode_hitung">
                <option value="BERAT" @selected(old('metode_hitung', $editLayanan->metode_hitung ?? '') === 'BERAT')>Per kilogram (kg)</option>
                <option value="JUMLAH" @selected(old('metode_hitung', $editLayanan->metode_hitung ?? '') === 'JUMLAH')>Per potong / per pasang (sepatu)</option>
            </select>
            <small class="faint">Otomatis satuan "pasang" jika nama mengandung kata sepatu/sandal.</small>
        </label>

        <div class="row2">
            <label class="f">
                <span>Tarif reguler (Rp)</span>
                <input name="harga_reguler" id="harga_reguler" type="number" min="0" value="{{ old('harga_reguler', $reguler ?? '') }}" required placeholder="Contoh: 35000">
                <small id="prev_reguler" class="faint" style="font-weight:600">Rp 0</small>
            </label>
            <label class="f">
                <span>Tarif express (Rp)</span>
                <input name="harga_express" id="harga_express" type="number" min="0" value="{{ old('harga_express', $express ?? '') }}" required placeholder="Contoh: 50000">
                <small id="prev_express" class="faint" style="font-weight:600">Rp 0</small>
            </label>
        </div>

        <label class="cek">
            <input type="checkbox" name="perlu_setrika" value="1" @checked(old('perlu_setrika', $editLayanan->perlu_setrika ?? true))>
            Melewati tahap setrika
        </label>

        <div style="display:flex; gap:10px; margin-top:8px">
            <button class="btn btn-primary {{ isset($editLayanan) ? '' : 'btn-block' }}">
                {{ isset($editLayanan) ? 'Simpan perubahan' : 'Simpan layanan' }}
            </button>
            @if (isset($editLayanan))
                <a href="{{ route('layanan.index') }}" class="btn btn-soft">Batal</a>
            @endif
        </div>
    </form>
</details>

    {{-- Tabel Layanan (berisi border dan tabel terstruktur agar tidak ngawang) --}}
    <div>
        <div class="panel flush" style="border: 1px solid var(--line); box-shadow: 0 1px 3px rgba(0,0,0,0.04)">
            <div style="padding: 0 14px 12px; display:flex; justify-content:space-between; align-items:center;">
                <h2 style="font-size:16px;">Daftar Layanan</h2>
                <span class="chip" style="font-size:12px; font-weight:600">{{ count($data) }} layanan</span>
            </div>
            <div class="scroll">
                <table class="tabel" style="border-top: 1px solid var(--line)">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Satuan</th>
                            <th class="nowrap">Tarif Reguler</th>
                            <th class="nowrap">Tarif Express</th>
                            <th>Tahap Pengerjaan</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($data as $l)
                        @php
                            $reg = $l->tarifBerlaku('REGULER')?->harga_satuan ?? 0;
                            $exp = $l->tarifBerlaku('EXPRESS')?->harga_satuan ?? 0;
                            $sedangDiedit = isset($editLayanan) && $editLayanan->id === $l->id;
                        @endphp
                        <tr @if($sedangDiedit) style="background:#F0F5FF" @endif>
                            <td>
                                <div class="bold">{{ $l->nama }}</div>
                                @if ($l->perlu_setrika)
                                    <span class="chip st-disetrika" style="margin-top:4px;font-size:11px">Dengan Setrika</span>
                                @else
                                    <span class="chip st-diterima" style="margin-top:4px;font-size:11px">Tanpa Setrika</span>
                                @endif
                            </td>
                            <td>
                                <span class="chip {{ $l->satuan() === 'pasang' ? 'st-dikeringkan' : '' }}">{{ $l->satuan() }}</span>
                            </td>
                            <td class="nowrap">
                                <b class="bold">Rp {{ number_format($reg, 0, ',', '.') }}</b>
                                <span class="faint small">/ {{ $l->satuan() }}</span>
                            </td>
                            <td class="nowrap">
                                <b class="bold" style="color:var(--blue-d)">Rp {{ number_format($exp, 0, ',', '.') }}</b>
                                <span class="faint small">/ {{ $l->satuan() }}</span>
                            </td>
                            <td class="small faint" style="max-width:200px">
                                @foreach ($l->daftar_tahap_proses as $tahap)
                                    {{ ucfirst(strtolower($tahap)) }}@if (!$loop->last) → @endif
                                @endforeach
                            </td>
                            <td class="aksi">
                                <a href="{{ route('layanan.edit', $l) }}" class="link">Ubah</a>
                                <form method="POST" action="{{ route('layanan.destroy', $l) }}" onsubmit="return confirm('Hapus layanan {{ e($l->nama) }}?')" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="link bahaya">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="kosong">Belum ada layanan yang terdaftar.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function formatRp(val) {
        const num = parseFloat(val) || 0;
        return 'Rp ' + num.toLocaleString('id-ID');
    }
    const inpReg = document.getElementById('harga_reguler');
    const inpExp = document.getElementById('harga_express');
    const prevReg = document.getElementById('prev_reguler');
    const prevExp = document.getElementById('prev_express');

    function updatePreview() {
        if (prevReg && inpReg) prevReg.textContent = formatRp(inpReg.value);
        if (prevExp && inpExp) prevExp.textContent = formatRp(inpExp.value);
    }
    if (inpReg) inpReg.addEventListener('input', updatePreview);
    if (inpExp) inpExp.addEventListener('input', updatePreview);
    updatePreview();
</script>
@endpush
