<?php

namespace App\Http\Controllers;

use App\Models\{DetailPengantaran, LaporanKompensasi, Pembayaran, Pengantaran, TransaksiLaundry, User, Voucher, Pelanggan};

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $tahap = ['DITERIMA', 'DICUCI', 'DIKERINGKAN', 'DISETRIKA', 'SELESAI'];
        $hitung = TransaksiLaundry::selectRaw('status, count(*) as jumlah')
            ->whereIn('status', $tahap)
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $alur = [];
        foreach ($tahap as $s) {
            $alur[$s] = (int) ($hitung[$s] ?? 0);
        }

        $stat = [
            'masuk_hari_ini' => TransaksiLaundry::whereDate('tanggal_terima', today())->count(),
            'pemasukan'      => Pembayaran::whereDate('created_at', today())->sum('jumlah'),
            'piutang'        => TransaksiLaundry::where('status', '!=', 'DIBATALKAN')->sum('sisa_bayar'),
        ];

        $cards = [];
        $infoPanel = [];
        $quickAction = null;
        $quickLink = null;
        $quickText = null;

        if ($user->adalah('SUPERADMIN') && strtoupper((string) $user->peran) === 'SUPERADMIN') {
            $cards = [
                ['label' => 'Total Pengguna', 'value' => User::count(), 'suffix' => 'akun', 'tone' => 'blue'],
                ['label' => 'Pengguna Aktif', 'value' => User::where('aktif', true)->count(), 'suffix' => 'akun', 'tone' => 'green'],
                ['label' => 'Transaksi Aktif', 'value' => TransaksiLaundry::whereNotIn('status', ['DIAMBIL', 'DIKIRIM', 'DIBATALKAN'])->count(), 'suffix' => 'nota', 'tone' => 'violet'],
                ['label' => 'Pemasukan Hari Ini', 'value' => $stat['pemasukan'], 'prefix' => 'Rp ', 'money' => true, 'tone' => 'amber'],
            ];
            $infoPanel = [
                ['label' => 'Petugas Kasir', 'value' => User::where('peran', 'FO')->count().' akun'],
                ['label' => 'Petugas Produksi', 'value' => User::where('peran', 'PRODUKSI')->count().' akun'],
                ['label' => 'Petugas Pengantaran', 'value' => User::where('peran', 'KURIR')->count().' akun'],
                ['label' => 'Voucher Aktif', 'value' => Voucher::where('status', 'AKTIF')->count().' voucher'],
            ];
            $quickAction = 'Kelola pengguna';
            $quickLink = route('pengguna.index');
            $quickText = 'Pantau akun pengguna dan hak akses sistem.';
        } elseif ($user->adalah('FO')) {
            $cards = [
                ['label' => 'Nota Masuk Hari Ini', 'value' => $stat['masuk_hari_ini'], 'suffix' => 'nota', 'tone' => 'blue'],
                ['label' => 'Siap Diambil', 'value' => TransaksiLaundry::where('status', 'SELESAI')->count(), 'suffix' => 'nota', 'tone' => 'green'],
                ['label' => 'Piutang Belum Lunas', 'value' => $stat['piutang'], 'prefix' => 'Rp ', 'money' => true, 'tone' => 'amber'],
                ['label' => 'Pemasukan Hari Ini', 'value' => $stat['pemasukan'], 'prefix' => 'Rp ', 'money' => true, 'tone' => 'violet'],
            ];
            $infoPanel = [
                ['label' => 'Pelanggan Terdaftar', 'value' => Pelanggan::count().' pelanggan'],
                ['label' => 'Pelanggan Tempo', 'value' => Pelanggan::where('boleh_bayar_tempo', true)->count().' pelanggan'],
                ['label' => 'Voucher Aktif', 'value' => Voucher::where('status', 'AKTIF')->count().' voucher'],
                ['label' => 'Transaksi Dibatalkan', 'value' => TransaksiLaundry::where('status', 'DIBATALKAN')->count().' nota'],
            ];
            $quickAction = 'Buat transaksi';
            $quickLink = route('transaksi.create');
            $quickText = 'Gunakan tombol ini untuk mencatat nota baru pelanggan.';
        } elseif ($user->adalah('PRODUKSI')) {
            $cards = [
                ['label' => 'Antrean Baru', 'value' => TransaksiLaundry::where('status', 'DITERIMA')->count(), 'suffix' => 'nota', 'tone' => 'blue'],
                ['label' => 'Sedang Diproses', 'value' => TransaksiLaundry::whereIn('status', ['DICUCI', 'DIKERINGKAN', 'DISETRIKA'])->count(), 'suffix' => 'nota', 'tone' => 'violet'],
                ['label' => 'Selesai Diproses', 'value' => TransaksiLaundry::where('status', 'SELESAI')->count(), 'suffix' => 'nota', 'tone' => 'green'],
                ['label' => 'Insiden Menunggu', 'value' => LaporanKompensasi::where('status_persetujuan', 'MENUNGGU')->count(), 'suffix' => 'laporan', 'tone' => 'amber'],
            ];
            $infoPanel = [
                ['label' => 'Perlu Cuci', 'value' => TransaksiLaundry::where('status', 'DITERIMA')->count().' nota'],
                ['label' => 'Perlu Kering', 'value' => TransaksiLaundry::where('status', 'DICUCI')->count().' nota'],
                ['label' => 'Perlu Setrika', 'value' => TransaksiLaundry::where('status', 'DIKERINGKAN')->count().' nota'],
                ['label' => 'Siap Final Check', 'value' => TransaksiLaundry::where('status', 'DISETRIKA')->count().' nota'],
            ];
            $quickAction = 'Buka produksi';
            $quickLink = route('produksi.index');
            $quickText = 'Periksa antrean cucian dan lanjutkan status proses.';
        } elseif ($user->adalah('KURIR')) {
            $siapAntar = TransaksiLaundry::where('status', 'SELESAI')
                ->whereHas('pelanggan', fn ($q) => $q->whereNotNull('alamat')->where('alamat', '!=', ''))
                ->whereDoesntHave('detailPengantaran', fn ($q) => $q->whereIn('status_per_stop', ['MENUNGGU', 'DALAM_PERJALANAN', 'DITERIMA']))
                ->count();

            $cards = [
                ['label' => 'Siap Dijadwalkan', 'value' => $siapAntar, 'suffix' => 'nota', 'tone' => 'blue'],
                ['label' => 'Jadwal Hari Ini', 'value' => Pengantaran::whereDate('tanggal_jadwal', today())->count(), 'suffix' => 'perjalanan', 'tone' => 'green'],
                ['label' => 'Perjalanan Aktif', 'value' => Pengantaran::where('status', 'DALAM_PERJALANAN')->count(), 'suffix' => 'jadwal', 'tone' => 'violet'],
                ['label' => 'Gagal Antar', 'value' => DetailPengantaran::where('status_per_stop', 'GAGAL')->count(), 'suffix' => 'nota', 'tone' => 'amber'],
            ];
            $infoPanel = [
                ['label' => 'Belum Berangkat', 'value' => Pengantaran::where('status', 'DIJADWALKAN')->count().' jadwal'],
                ['label' => 'Dalam Perjalanan', 'value' => Pengantaran::where('status', 'DALAM_PERJALANAN')->count().' jadwal'],
                ['label' => 'Perjalanan Selesai', 'value' => Pengantaran::where('status', 'SELESAI')->count().' jadwal'],
                ['label' => 'Berhasil Diterima', 'value' => DetailPengantaran::where('status_per_stop', 'DITERIMA')->count().' nota'],
            ];
            $quickAction = 'Buka pengantaran';
            $quickLink = route('pengantaran.index');
            $quickText = 'Atur jadwal antar dan catat hasil pengiriman nota.';
        }

        $terbaru = TransaksiLaundry::with(['pelanggan', 'layanan'])->latest()->limit(6)->get();

        return view('dashboard', compact('alur', 'stat', 'terbaru', 'cards', 'infoPanel', 'quickAction', 'quickLink', 'quickText'));
    }
}
