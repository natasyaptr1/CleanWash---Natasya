<?php

namespace App\Http\Controllers;

use App\Models\{DetailPakaian, LaporanKompensasi, TransaksiLaundry};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InsidenController extends Controller
{
    /** Dipakai oleh petugas produksi; kompensasi tidak langsung mengubah tagihan. */
    public function store(Request $r, TransaksiLaundry $transaksi)
    {
        $v=$r->validate([
            'detail_pakaian_id'=>'required|integer|exists:detail_pakaian,id',
            'jenis'=>'required|in:RUSAK,HILANG',
            'deskripsi'=>'required|string|max:255',
        ]);
        if (in_array($transaksi->status,['DIBATALKAN','DIAMBIL','DIKIRIM'],true)) {
            return back()->withErrors(['jenis'=>'Transaksi sudah ditutup.']);
        }
        if (!DetailPakaian::whereKey($v['detail_pakaian_id'])->where('transaksi_laundry_id',$transaksi->id)->exists()) {
            return back()->withErrors(['detail_pakaian_id'=>'Pakaian tidak berada dalam nota ini.']);
        }
        $transaksi->insiden()->create($v + ['tanggal_laporan'=>today(),'status_persetujuan'=>'MENUNGGU']);
        return back()->with('ok','Laporan kerusakan/kehilangan disimpan, menunggu keputusan kompensasi.');
    }

    public function putusan(Request $r, LaporanKompensasi $insiden)
    {
        $v=$r->validate([
            'status_persetujuan'=>'required|in:DISETUJUI,DITOLAK',
            'nilai_kompensasi'=>'nullable|numeric|min:0',
        ]);
        if ($insiden->status_persetujuan !== 'MENUNGGU') {
            throw ValidationException::withMessages(['status_persetujuan'=>'Keputusan kompensasi sudah dicatat.']);
        }
        if ($v['status_persetujuan']==='DISETUJUI' && !isset($v['nilai_kompensasi'])) {
            throw ValidationException::withMessages(['nilai_kompensasi'=>'Nilai kompensasi wajib diisi bila disetujui.']);
        }
        $insiden->update([
            'status_persetujuan'=>$v['status_persetujuan'],
            'nilai_kompensasi'=>$v['status_persetujuan']==='DISETUJUI' ? $v['nilai_kompensasi'] : 0,
        ]);
        return back()->with('ok','Keputusan kompensasi dicatat. Perubahan tagihan harus mengikuti kebijakan laundry.');
    }
}
