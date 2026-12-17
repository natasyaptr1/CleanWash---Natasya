<?php

use App\Http\Controllers\{AuthController, DashboardController, PelangganController, LayananController,
    VoucherController, TransaksiController, ProduksiController, UserController, PengantaranController, InsidenController};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Superadmin: kelola akun pengguna
    Route::middleware('peran:SUPERADMIN')->group(function () {
        Route::resource('pengguna', UserController::class)
            ->parameters(['pengguna' => 'user'])->except(['show']);
    });

    // Petugas kasir (FO)
    Route::middleware('peran:FO')->group(function () {
        Route::resource('pelanggan', PelangganController::class)->only(['index', 'store', 'destroy']);
        Route::resource('layanan', LayananController::class)->except(['show']);
        Route::resource('voucher', VoucherController::class)->only(['index', 'store', 'destroy']);
        Route::get('transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('transaksi/buat', [TransaksiController::class, 'create'])->name('transaksi.create');
        Route::post('transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
        Route::post('transaksi/{transaksi}/bayar', [TransaksiController::class, 'bayar'])->name('transaksi.bayar');
        Route::post('transaksi/{transaksi}/ambil', [TransaksiController::class, 'ambil'])->name('transaksi.ambil');
        Route::post('transaksi/{transaksi}/batal', [TransaksiController::class, 'batalkan'])->name('transaksi.batal');
        Route::post('transaksi/{transaksi}/ubah-layanan', [TransaksiController::class, 'ubahLayanan'])->name('transaksi.ubah-layanan');
        Route::post('insiden/{insiden}/putusan', [InsidenController::class, 'putusan'])->name('insiden.putusan');
    });

    // Petugas produksi
    Route::middleware('peran:PRODUKSI')->group(function () {
        Route::get('produksi', [ProduksiController::class, 'index'])->name('produksi.index');
        Route::post('produksi/{transaksi}/maju', [ProduksiController::class, 'maju'])->name('produksi.maju');
        Route::post('produksi/{transaksi}/timbang', [ProduksiController::class, 'timbang'])->name('produksi.timbang');
        Route::post('produksi/{transaksi}/insiden', [InsidenController::class, 'store'])->name('insiden.store');
    });

    // Pengantaran: satu perjalanan dapat mencakup beberapa nota, dan histori gagal tetap utuh.
    Route::middleware('peran:KURIR')->group(function () {
        Route::get('pengantaran', [PengantaranController::class, 'index'])->name('pengantaran.index');
        Route::post('pengantaran', [PengantaranController::class, 'store'])->name('pengantaran.store');
        Route::post('pengantaran/{pengantaran}/mulai', [PengantaranController::class, 'mulai'])->name('pengantaran.mulai');
        Route::post('pengantaran/detail/{detail}/hasil', [PengantaranController::class, 'hasil'])->name('pengantaran.hasil');
        Route::post('pengantaran/detail/{detail}/jadwalkan-ulang', [PengantaranController::class, 'jadwalkanUlang'])->name('pengantaran.jadwalkan-ulang');
    });

    // Detail nota: semua peran
    Route::get('transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
});
