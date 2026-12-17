<?php

namespace App\Http\Controllers;

use App\Models\JenisLayanan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiController extends Controller
{
    public function index(Request $r)
    {
        $data = TransaksiLaundry::with(['pelanggan', 'layanan'])
            ->when($r->status, fn ($q, $s) => $q->where('status', $s))
            ->when($r->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nomor_nota', 'like', "%$s%")
                ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%$s%"))))
            ->latest()->paginate(10)->withQueryString();
        return view('transaksi.index', compact('data'));
    }

    public function create()
    {
        return view('transaksi.create', [
            'pelanggan' => Pelanggan::orderBy('nama')->get(),
            'layanan'   => JenisLayanan::all(),
        ]);
    }

    /** Use case: Mencatat Transaksi Laundry (+ Detail Pakaian, Hitung Biaya, Terapkan Voucher). */
    public function store(Request $r)
    {
        $v = $r->validate([
            'pelanggan_id'      => 'required|exists:pelanggan,id',
            'jenis_layanan_id'  => 'required|exists:jenis_layanan,id',
            'tingkat_kecepatan' => 'required|in:REGULER,EXPRESS',
            'items'             => 'required|array|min:1',
            'items.*.nama_item' => 'required|string|max:100',
            'items.*.jumlah'    => 'required|integer|min:1',
            'items.*.berat_kg'  => 'nullable|numeric|min:0.1',
            'items.*.kondisi_awal' => 'nullable|string|max:150',
            'kode_voucher'      => 'nullable|string|max:30',
            'uang_muka'         => 'nullable|numeric|min:0',
            'metode'            => 'nullable|string|max:30',
        ]);

        $layanan = JenisLayanan::findOrFail($v['jenis_layanan_id']);
        $tarif = $layanan->tarifBerlaku($v['tingkat_kecepatan']);
        if (!$tarif) {
            return back()->withInput()->withErrors(['tingkat_kecepatan' => 'Tarif layanan ini belum tersedia.']);
        }

        // Hitung biaya: berat x tarif/kg  atau  jumlah x tarif/potong (tarif disimpan sebagai snapshot)
        $perBerat = $layanan->metode_hitung === 'BERAT';
        $baris = [];
        $total = 0;
        foreach ($v['items'] as $i => $it) {
            if ($perBerat && empty($it['berat_kg'])) {
                return back()->withInput()->withErrors(["items.$i.berat_kg" => 'Berat wajib diisi untuk layanan kiloan.']);
            }
            $qty = $perBerat ? (float) $it['berat_kg'] : (int) $it['jumlah'];
            $sub = round($qty * $tarif->harga_satuan);
            $total += $sub;
            $baris[] = [
                'nama_item' => $it['nama_item'], 'jumlah' => $it['jumlah'],
                'berat_kg' => $perBerat ? $it['berat_kg'] : null,
                'kondisi_awal' => $it['kondisi_awal'] ?? null,
                'harga_satuan_snapshot' => $tarif->harga_satuan, 'subtotal' => $sub,
            ];
        }

        // Voucher (opsional, maksimal satu)
        $voucher = null;
        $diskon = 0;
        if (!empty($v['kode_voucher'])) {
            $voucher = Voucher::where('nomor_voucher', strtoupper(trim($v['kode_voucher'])))->first();
            if (!$voucher || !$voucher->sah()) {
                return back()->withInput()->withErrors(['kode_voucher' => 'Voucher tidak ditemukan, kedaluwarsa, atau sudah dipakai. Kosongkan kolom ini untuk lanjut tanpa voucher.']);
            }
            $diskon = min((float) $voucher->nilai, $total);
        }

        $tagihan = $total - $diskon;
        $dp = (float) ($v['uang_muka'] ?? 0);
        if ($dp > $tagihan) {
            return back()->withInput()->withErrors(['uang_muka' => 'Uang muka tidak boleh melebihi tagihan setelah diskon.']);
        }

        $transaksi = DB::transaction(function () use ($v, $baris, $total, $diskon, $tagihan, $dp, $voucher, $r) {
            $urut = TransaksiLaundry::whereDate('tanggal_terima', today())->count() + 1;
            $t = TransaksiLaundry::create([
                'nomor_nota' => 'CW-' . now()->format('ymd') . '-' . str_pad($urut, 4, '0', STR_PAD_LEFT),
                'pelanggan_id' => $v['pelanggan_id'], 'jenis_layanan_id' => $v['jenis_layanan_id'],
                'user_id' => $r->user()->id, 'voucher_id' => $voucher?->id,
                'tingkat_kecepatan' => $v['tingkat_kecepatan'], 'tanggal_terima' => today(),
                'status' => 'DITERIMA', 'total_harga' => $total, 'diskon_voucher' => $diskon,
                'uang_muka' => $dp, 'sisa_bayar' => $tagihan - $dp,
            ]);
            $t->detail()->createMany($baris);
            $t->riwayat()->create(['status' => 'DITERIMA', 'user_id' => $r->user()->id, 'waktu_ubah' => now()]);
            if ($dp > 0) {
                $t->pembayaran()->create(['user_id' => $r->user()->id, 'jenis' => 'UANG_MUKA', 'jumlah' => $dp, 'metode' => $v['metode'] ?? 'TUNAI']);
            }
            if ($voucher) {
                // Claim atomik: dua kasir tidak dapat memakai voucher satu kali secara bersamaan.
                $dipakai = Voucher::whereKey($voucher->id)->where('status', 'AKTIF')->whereDate('berlaku_sampai', '>=', today())
                    ->update(['status' => 'TERPAKAI']);
                if ($dipakai !== 1) {
                    throw ValidationException::withMessages(['kode_voucher' => 'Voucher baru saja digunakan. Ulangi transaksi tanpa voucher.']);
                }
            } // // hangus setelah transaksi tersimpan
            return $t;
        });

        return redirect()->route('transaksi.show', $transaksi)->with('ok', 'Transaksi tersimpan. Nota ' . $transaksi->nomor_nota);
    }

    public function show(TransaksiLaundry $transaksi)
    {
        $transaksi->load(['pelanggan', 'layanan', 'petugas', 'voucher', 'detail', 'pembayaran.petugas', 'riwayat.petugas', 'revisi', 'insiden.detailPakaian', 'detailPengantaran.pengantaran']);
        return view('transaksi.show', compact('transaksi'));
    }

    /** Use case: Mencatat Pembayaran (pelunasan). */
    public function bayar(Request $r, TransaksiLaundry $transaksi)
    {
        $v = $r->validate(['jumlah' => 'required|numeric|min:1', 'metode' => 'required|string|max:30']);
        if ($transaksi->status === 'DIBATALKAN') {
            return back()->withErrors(['jumlah' => 'Transaksi sudah dibatalkan.']);
        }
        DB::transaction(function () use ($transaksi, $v, $r) {
            $t = TransaksiLaundry::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            if ($t->status === 'DIBATALKAN' || $v['jumlah'] > $t->sisa_bayar) {
                throw ValidationException::withMessages(['jumlah' => 'Transaksi dibatalkan atau nominal melebihi sisa tagihan.']);
            }
            $t->pembayaran()->create(['user_id' => $r->user()->id, 'jenis' => 'PELUNASAN', 'jumlah' => $v['jumlah'], 'metode' => $v['metode']]);
            $t->decrement('sisa_bayar', $v['jumlah']);
        });
        return back()->with('ok', 'Pembayaran tercatat.');
    }

    /** Use case: Mencatat Pengambilan. */
    public function ambil(Request $r, TransaksiLaundry $transaksi)
    {
        if ($transaksi->detailPengantaran()->whereIn('status_per_stop', ['MENUNGGU','DALAM_PERJALANAN','DITERIMA'])->exists()) {
            return back()->withErrors(['ambil' => 'Nota tercatat dalam pengantaran; gunakan proses kurir.']);
        }
        if ($transaksi->status !== 'SELESAI') {
            return back()->withErrors(['ambil' => 'Cucian belum selesai, belum bisa diambil.']);
        }
        if ($transaksi->sisa_bayar > 0 && !$transaksi->pelanggan->boleh_bayar_tempo) {
            return back()->withErrors(['ambil' => 'Tagihan belum lunas. Catat pelunasan terlebih dahulu.']);
        }
        $catatan = $transaksi->sisa_bayar > 0 ? 'Diambil dengan piutang Rp ' . number_format($transaksi->sisa_bayar, 0, ',', '.') : null;
        $transaksi->catatStatus('DIAMBIL', $r->user()->id, $catatan);
        return back()->with('ok', 'Cucian diserahkan ke pelanggan.');
    }
    /** Revisi layanan: hanya jika tahap sebelumnya kompatibel, semua detail dapat dihitung ulang. */
    public function ubahLayanan(Request $r, TransaksiLaundry $transaksi)
    {
        $v = $r->validate([
            'jenis_layanan_id' => 'required|exists:jenis_layanan,id',
            'tingkat_kecepatan' => 'required|in:REGULER,EXPRESS',
            'alasan' => 'required|string|max:255',
        ]);
        DB::transaction(function () use ($r, $transaksi, $v) {
            $t = TransaksiLaundry::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            if (in_array($t->status, ['SELESAI','DIAMBIL','DIKIRIM','DIBATALKAN'], true)
                || $t->detailPengantaran()->where('status_per_stop','!=','GAGAL')->exists()) {
                throw ValidationException::withMessages(['jenis_layanan_id'=>'Transaksi sudah selesai/diantar/dibatalkan, sehingga tidak dapat diubah.']);
            }
            $lama = $t->layanan;
            $baru = JenisLayanan::findOrFail($v['jenis_layanan_id']);
            $tahapLama = $lama->daftar_tahap_proses;
            $idx = array_search($t->status, $tahapLama, true);
            if ($idx === false || array_slice($baru->daftar_tahap_proses, 0, $idx + 1) !== array_slice($tahapLama, 0, $idx + 1)) {
                throw ValidationException::withMessages(['jenis_layanan_id'=>'Layanan baru tidak kompatibel dengan tahap yang sudah dilalui.']);
            }
            $tarif = $baru->tarifBerlaku($v['tingkat_kecepatan']);
            if (!$tarif) throw ValidationException::withMessages(['jenis_layanan_id'=>'Tarif layanan baru belum tersedia.']);
            $total = 0;
            foreach ($t->detail as $d) {
                if ($baru->metode_hitung === 'BERAT' && (!$d->berat_kg || $d->berat_kg <= 0)) {
                    throw ValidationException::withMessages(['jenis_layanan_id'=>'Setiap rincian memerlukan berat untuk berpindah ke layanan kiloan.']);
                }
                $qty = $baru->metode_hitung === 'BERAT' ? $d->berat_kg : $d->jumlah;
                $sub = round($qty * $tarif->harga_satuan);
                $d->update(['harga_satuan_snapshot'=>$tarif->harga_satuan, 'subtotal'=>$sub]);
                $total += $sub;
            }
            $diskon = min((float) $t->diskon_voucher, $total);
            $bayar = $t->pembayaran()->where('status','BERHASIL')->sum('jumlah');
            if ($total - $diskon < $bayar) throw ValidationException::withMessages(['jenis_layanan_id'=>'Tagihan baru di bawah total pembayaran. Refund harus diselesaikan lebih dahulu.']);
            $t->revisi()->create(['user_id'=>$r->user()->id,'jenis'=>'LAYANAN','alasan'=>$v['alasan'],
                'nilai_lama'=>$lama->nama.' / '.$t->tingkat_kecepatan.' / Rp '.$t->total_harga,
                'nilai_baru'=>$baru->nama.' / '.$v['tingkat_kecepatan'].' / Rp '.$total]);
            $t->update(['jenis_layanan_id'=>$baru->id,'tingkat_kecepatan'=>$v['tingkat_kecepatan'],
                'total_harga'=>$total,'diskon_voucher'=>$diskon,'sisa_bayar'=>$total-$diskon-$bayar]);
        });
        return back()->with('ok','Layanan dan perhitungan nota diperbarui; revisi disimpan.');
    }

    /** Pembatalan tercatat; biaya proses diputuskan manual sesuai kebijakan laundry. */
    public function batalkan(Request $r, TransaksiLaundry $transaksi)
    {
        $v = $r->validate(['alasan'=>'required|string|max:255', 'biaya_proses'=>'nullable|numeric|min:0']);
        DB::transaction(function () use ($r,$transaksi,$v) {
            $t=TransaksiLaundry::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            if (in_array($t->status,['DIAMBIL','DIKIRIM','DIBATALKAN','SELESAI'],true)
                || $t->detailPengantaran()->where('status_per_stop','!=','GAGAL')->exists()) {
                throw ValidationException::withMessages(['alasan'=>'Nota telah selesai/diserahterimakan; pembatalan ditolak.']);
            }
            if ($t->status !== 'DITERIMA' && !array_key_exists('biaya_proses',$v)) {
                throw ValidationException::withMessages(['biaya_proses'=>'Tentukan biaya proses sesuai kebijakan laundry.']);
            }
            $biaya = $t->status === 'DITERIMA' ? (float) ($v['biaya_proses'] ?? 0) : (float) $v['biaya_proses'];
            $dibayar = $t->pembayaran()->where('status','BERHASIL')->sum('jumlah');
            if ($dibayar > $biaya) {
                throw ValidationException::withMessages(['biaya_proses'=>'Ada kelebihan pembayaran. Penyelesaian refund diperlukan sebelum pembatalan.']);
            }
            $t->revisi()->create(['user_id'=>$r->user()->id, 'jenis'=>'BATAL', 'alasan'=>$v['alasan'],
                'nilai_lama'=>'Rp '.$t->total_harga, 'nilai_baru'=>'Biaya proses Rp '.$biaya]);
            $t->update(['total_harga'=>$biaya, 'diskon_voucher'=>0, 'sisa_bayar'=>$biaya-$dibayar]);
            $t->catatStatus('DIBATALKAN',$r->user()->id,$v['alasan']);
        });
        return back()->with('ok','Pembatalan dan alasan berhasil dicatat.');
    }
}
