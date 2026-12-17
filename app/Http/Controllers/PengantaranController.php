<?php

namespace App\Http\Controllers;

use App\Models\{DetailPengantaran, Pengantaran, TransaksiLaundry};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengantaranController extends Controller
{
    public function index()
    {
        $siap = TransaksiLaundry::with('pelanggan')
            ->where('status', 'SELESAI')
            ->whereDoesntHave('detailPengantaran', fn ($q) => $q->whereIn('status_per_stop', ['MENUNGGU', 'DALAM_PERJALANAN', 'DITERIMA']))
            ->orderBy('tanggal_terima')->get()
            ->filter(fn ($t) => $t->sisa_bayar <= 0 || $t->pelanggan->boleh_bayar_tempo);
        $jadwal = Pengantaran::with(['kurir', 'detail.transaksi.pelanggan'])
            ->orderByDesc('tanggal_jadwal')->paginate(12);
        return view('pengantaran.index', compact('siap','jadwal'));
    }

    /** Satu pengantaran dapat mencakup beberapa transaksi. */
    public function store(Request $r)
    {
        $v = $r->validate([
            'tanggal_jadwal' => 'required|date|after_or_equal:now',
            'transaksi_ids' => 'required|array|min:1',
            'transaksi_ids.*' => 'required|distinct|integer|exists:transaksi_laundry,id',
        ]);
        DB::transaction(function () use ($r, $v) {
            $ids = $v['transaksi_ids'];
            $transaksi = TransaksiLaundry::with('pelanggan')->whereIn('id', $ids)->lockForUpdate()->get();
            if ($transaksi->count() !== count($ids)) {
                throw ValidationException::withMessages(['transaksi_ids'=>'Daftar nota tidak valid.']);
            }
            foreach ($transaksi as $t) {
                if ($t->status !== 'SELESAI' || !$t->pelanggan->alamat || ($t->sisa_bayar > 0 && !$t->pelanggan->boleh_bayar_tempo)
                    || $t->detailPengantaran()->whereIn('status_per_stop', ['MENUNGGU','DALAM_PERJALANAN','DITERIMA'])->exists()) {
                    throw ValidationException::withMessages(['transaksi_ids'=>"Nota {$t->nomor_nota} belum siap, belum memenuhi syarat pembayaran, atau sudah dijadwalkan."]);
                }
            }
            $jadwal = Pengantaran::create([
                'user_id'=>$r->user()->id, 'tugas'=>'ANTAR',
                'tanggal_jadwal'=>$v['tanggal_jadwal'], 'status'=>'DIJADWALKAN',
            ]);
            foreach ($transaksi->values() as $i => $t) {
                $jadwal->detail()->create([
                    'transaksi_laundry_id'=>$t->id, 'urutan_tujuan'=>$i+1,
                    'alamat_tujuan'=>$t->pelanggan->alamat,
                    'status_per_stop'=>'MENUNGGU',
                ]);
            }
        });
        return back()->with('ok','Jadwal antar dan daftar nota berhasil disimpan.');
    }

    public function mulai(Pengantaran $pengantaran)
    {
        if ($pengantaran->status !== 'DIJADWALKAN') {
            return back()->withErrors(['pengantaran'=>'Perjalanan ini tidak bisa dimulai lagi.']);
        }
        DB::transaction(function () use ($pengantaran) {
            $pengantaran->update(['status'=>'DALAM_PERJALANAN']);
            $pengantaran->detail()->where('status_per_stop','MENUNGGU')->update(['status_per_stop'=>'DALAM_PERJALANAN']);
        });
        return back()->with('ok','Status perjalanan diperbarui.');
    }

    /** Status hasil dicatat per nota, bukan mengganti semua nota dalam perjalanan. */
    public function hasil(Request $r, DetailPengantaran $detail)
    {
        $v = $r->validate([
            'hasil'=>'required|in:DITERIMA,GAGAL',
            'alasan_gagal'=>'required_if:hasil,GAGAL|nullable|string|max:255',
        ]);
        DB::transaction(function () use ($r, $detail, $v) {
            $d = DetailPengantaran::whereKey($detail->id)->lockForUpdate()->firstOrFail();
            if ($d->pengantaran->status !== 'DALAM_PERJALANAN' || $d->status_per_stop !== 'DALAM_PERJALANAN') {
                throw ValidationException::withMessages(['hasil'=>'Nota ini tidak berada dalam perjalanan aktif.']);
            }
            $d->update([
                'status_per_stop'=>$v['hasil'],
                'alasan_gagal'=>$v['hasil']==='GAGAL' ? $v['alasan_gagal'] : null,
                'diterima_pada'=>$v['hasil']==='DITERIMA' ? now() : null,
            ]);
            if ($v['hasil'] === 'DITERIMA') {
                $d->transaksi->catatStatus('DIKIRIM', $r->user()->id, 'Diterima melalui pengantaran #'.$d->pengantaran_id);
            }
            if (!$d->pengantaran->detail()->where('status_per_stop','DALAM_PERJALANAN')->exists()) {
                $d->pengantaran->update(['status'=>'SELESAI']);
            }
        });
        return back()->with('ok','Hasil pengantaran nota tercatat.');
    }

    /** Menggunakan detail perjalanan baru supaya percobaan gagal tidak terhapus. */
    public function jadwalkanUlang(Request $r, DetailPengantaran $detail)
    {
        $v=$r->validate(['tanggal_jadwal'=>'required|date|after_or_equal:now']);
        DB::transaction(function () use ($r, $detail, $v) {
            $d=DetailPengantaran::whereKey($detail->id)->lockForUpdate()->firstOrFail();
            if ($d->status_per_stop !== 'GAGAL') {
                throw ValidationException::withMessages(['tanggal_jadwal'=>'Hanya nota gagal antar yang boleh dijadwalkan ulang.']);
            }
            if ($d->transaksi->detailPengantaran()->whereIn('status_per_stop',['MENUNGGU','DALAM_PERJALANAN','DITERIMA'])->exists()) {
                throw ValidationException::withMessages(['tanggal_jadwal'=>'Nota ini sudah dijadwalkan ulang atau berhasil diterima.']);
            }
            $baru=Pengantaran::create(['user_id'=>$r->user()->id,'tugas'=>'ANTAR',
                'tanggal_jadwal'=>$v['tanggal_jadwal'],'status'=>'DIJADWALKAN']);
            $baru->detail()->create(['transaksi_laundry_id'=>$d->transaksi_laundry_id,
                'urutan_tujuan'=>1,'alamat_tujuan'=>$d->alamat_tujuan,'status_per_stop'=>'MENUNGGU']);
        });
        return back()->with('ok','Jadwal baru dibuat. Riwayat kegagalan tetap tersimpan.');
    }
}
