<?php

namespace App\Http\Controllers;

use App\Models\TransaksiLaundry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProduksiController extends Controller
{
    public function index()
    {
        $data = TransaksiLaundry::with(['pelanggan', 'layanan'])
            ->whereNotIn('status', ['SELESAI', 'DIAMBIL', 'DIKIRIM', 'DIBATALKAN'])
            ->oldest()->get();
        return view('produksi.index', compact('data'));
    }

    /** Use case: Mengelola Proses Produksi - maju ke tahap berikutnya sesuai jenis layanan. */
    public function maju(Request $r, TransaksiLaundry $transaksi)
    {
        $next = DB::transaction(function () use ($r, $transaksi) {
            $t = TransaksiLaundry::with('layanan')->whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            $next = $t->tahapBerikutnya();
            if ($t->status === 'DIBATALKAN' || !$next || $next === 'DIAMBIL') {
                throw ValidationException::withMessages(['maju'=>'Tidak ada tahap produksi berikutnya untuk nota ini.']);
            }
            $t->catatStatus($next, $r->user()->id);
            return $next;
        });
        return back()->with('ok', "{$transaksi->nomor_nota} → $next");
    }
    /** Timbang ulang satu rincian kiloan; tarif snapshot nota tidak berubah. */
    public function timbang(Request $r, TransaksiLaundry $transaksi)
    {
        $v=$r->validate([
            'detail_pakaian_id'=>'required|exists:detail_pakaian,id',
            'berat_kg'=>'required|numeric|min:0.1',
            'alasan'=>'nullable|string|max:255',
        ]);
        DB::transaction(function () use ($r,$transaksi,$v) {
            $t=TransaksiLaundry::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();
            if ($t->layanan->metode_hitung!=='BERAT' || in_array($t->status,['SELESAI','DIAMBIL','DIKIRIM','DIBATALKAN'],true)) {
                throw ValidationException::withMessages(['berat_kg'=>'Penimbangan ulang hanya untuk layanan kiloan yang masih diproduksi.']);
            }
            $d=$t->detail()->whereKey($v['detail_pakaian_id'])->first();
            if (!$d) throw ValidationException::withMessages(['detail_pakaian_id'=>'Detail tidak termasuk nota ini.']);
            if (abs((float)$d->berat_kg-(float)$v['berat_kg'])<0.001) {
                throw ValidationException::withMessages(['berat_kg'=>'Berat tidak berubah, revisi tidak diperlukan.']);
            }
            $old=(float)$d->berat_kg;
            $newSub=round((float)$v['berat_kg']*(float)$d->harga_satuan_snapshot);
            $newTotal=(float)$t->total_harga-(float)$d->subtotal+$newSub;
            $discount=min((float)$t->diskon_voucher,$newTotal);
            $paid=$t->pembayaran()->where('status','BERHASIL')->sum('jumlah');
            if ($newTotal-$discount<$paid) {
                throw ValidationException::withMessages(['berat_kg'=>'Total baru di bawah pembayaran yang sudah masuk; perlu prosedur refund.']);
            }
            $d->update(['berat_kg'=>$v['berat_kg'],'subtotal'=>$newSub]);
            $t->update(['total_harga'=>$newTotal,'diskon_voucher'=>$discount,'sisa_bayar'=>$newTotal-$discount-$paid]);
            $t->revisi()->create(['user_id'=>$r->user()->id,'jenis'=>'BERAT','alasan'=>$v['alasan'] ?? 'Penimbangan ulang',
                'nilai_lama'=>$d->nama_item.': '.$old.' kg',
                'nilai_baru'=>$d->nama_item.': '.$v['berat_kg'].' kg']);
        });
        return back()->with('ok','Berat diperbarui dan nota dihitung ulang menggunakan tarif awal.');
    }
}
