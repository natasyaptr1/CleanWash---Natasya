@extends('layouts.app')
@section('title', 'Voucher Diskon')
@section('content')
<div class="kepala">
    <div>
        <h1>Voucher Diskon</h1>
        <p>Kelola kode voucher diskon yang dapat digunakan pelanggan saat pembuatan nota transaksi.</p>
    </div>
</div>

<div class="master-layout">
    {{-- Form Tambah Voucher --}}
    <details class="master-form" @if($errors->any()) open @endif>
<summary class="btn btn-primary">+ Tambah voucher</summary>
<form method="POST" action="{{ route('voucher.store') }}" class="panel stack">
        @csrf
        <h2>Tambah voucher baru</h2>
        
        <label class="f">
            <span>Kode voucher</span>
            <input name="nomor_voucher" value="{{ old('nomor_voucher') }}" placeholder="Contoh: HEMAT10, PROMO20" style="text-transform:uppercase; font-weight:700; letter-spacing:.05em" required>
            <small class="faint">Gunakan huruf kapital dan angka tanpa spasi.</small>
        </label>
        
        <label class="f">
            <span>Nominal potongan (Rp)</span>
            <input name="nilai" id="nilai_voucher" type="number" min="1" value="{{ old('nilai') }}" placeholder="Contoh: 10000" required>
            <small id="prev_voucher" class="faint" style="font-weight:600">Rp 0</small>
        </label>
        
        <label class="f">
            <span>Berlaku sampai tanggal</span>
            <input name="berlaku_sampai" type="date" value="{{ old('berlaku_sampai', today()->addMonth()->format('Y-m-d')) }}" required>
        </label>
        
        <button class="btn btn-primary btn-block">Simpan Voucher</button>
    </form>
</details>

    {{-- Tabel Data Voucher --}}
    <div>
        <div class="panel flush">
            <div style="padding: 0 16px 12px; display:flex; justify-content:space-between; align-items:center;">
                <span class="small faint">Daftar voucher diskon</span>
                <span class="chip" style="font-size:12px; font-weight:600">{{ $data->total() }} voucher</span>
            </div>
            <div class="scroll">
                <table class="tabel" style="border-top: 1px solid var(--line)">
                    <thead>
                        <tr>
                            <th>Kode Voucher</th>
                            <th>Nilai Potongan</th>
                            <th>Masa Berlaku</th>
                            <th>Status</th>
                            <th class="aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($data as $v)
                        @php $lewat = $v->status === 'AKTIF' && !$v->sah(); @endphp
                        <tr>
                            <td>
                                <span style="background:#EFF6FF; border:1px dashed #3B82F6; color:#1D4ED8; font-weight:700; padding:4px 9px; border-radius:6px; font-size:13px; letter-spacing:.04em">
                                    {{ $v->nomor_voucher }}
                                </span>
                            </td>
                            <td>
                                <b class="bold" style="font-size:14px; color:var(--green-d)">Rp {{ number_format($v->nilai, 0, ',', '.') }}</b>
                            </td>
                            <td>
                                <div class="bold">{{ $v->berlaku_sampai->translatedFormat('j M Y') }}</div>
                                <div class="faint small">{{ $lewat ? 'Sudah lewat' : 'Aktif s/d tanggal ini' }}</div>
                            </td>
                            <td>
                                @if ($lewat)
                                    <span class="chip off">Kedaluwarsa</span>
                                @elseif ($v->status === 'AKTIF')
                                    <span class="chip ok">Aktif</span>
                                @else
                                    <span class="chip">{{ ucfirst(strtolower($v->status)) }}</span>
                                @endif
                            </td>
                            <td class="aksi">
                                <form method="POST" action="{{ route('voucher.destroy', $v) }}" onsubmit="return confirm('Hapus voucher {{ e($v->nomor_voucher) }}?')" style="display:inline">
                                    @csrf @method('DELETE')
                                    <button class="link bahaya">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="kosong">Belum ada voucher yang dibuat. Tambahkan melalui tombol tambah.</td>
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

@push('scripts')
<script>
    const inpV = document.getElementById('nilai_voucher');
    const prevV = document.getElementById('prev_voucher');
    if (inpV && prevV) {
        const update = () => {
            const num = parseFloat(inpV.value) || 0;
            prevV.textContent = 'Rp ' + num.toLocaleString('id-ID');
        };
        inpV.addEventListener('input', update);
        update();
    }
</script>
@endpush
