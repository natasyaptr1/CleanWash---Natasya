<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema mengikuti Class Diagram (Gambar 2) pada laporan UTS.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->string('no_telp', 20);
            $t->string('alamat')->nullable();
            $t->boolean('boleh_bayar_tempo')->default(false); // fasilitas bayar setelah ambil
            $t->timestamps();
        });

        Schema::create('jenis_layanan', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 80);
            $t->string('metode_hitung', 10);            // BERAT | JUMLAH
            $t->boolean('perlu_setrika')->default(true);
            $t->json('daftar_tahap_proses');           // urutan tahap per layanan
            $t->timestamps();
        });

        Schema::create('tarif_layanan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('jenis_layanan_id')->constrained('jenis_layanan')->cascadeOnDelete();
            $t->string('tingkat_kecepatan', 10);         // REGULER | EXPRESS
            $t->decimal('harga_satuan', 12, 2);          // per kg atau per potong
            $t->date('berlaku_mulai');
            $t->date('berlaku_sampai')->nullable();
            $t->timestamps();
        });

        Schema::create('voucher', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_voucher', 30)->unique();
            $t->decimal('nilai', 12, 2);
            $t->date('berlaku_sampai');
            $t->string('status', 10)->default('AKTIF'); // AKTIF | TERPAKAI | NONAKTIF
            $t->timestamps();
        });

        Schema::create('transaksi_laundry', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_nota', 30)->unique();
            $t->foreignId('pelanggan_id')->constrained('pelanggan');
            $t->foreignId('jenis_layanan_id')->constrained('jenis_layanan');
            $t->foreignId('user_id')->constrained('users');                  // petugas penerima
            $t->foreignId('voucher_id')->nullable()->constrained('voucher'); // 0..1
            $t->string('tingkat_kecepatan', 10);
            $t->date('tanggal_terima');
            $t->string('status', 20)->default('DITERIMA');
            $t->decimal('total_harga', 12, 2)->default(0);                   // harga saat transaksi
            $t->decimal('diskon_voucher', 12, 2)->default(0);
            $t->decimal('uang_muka', 12, 2)->default(0);
            $t->decimal('sisa_bayar', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('detail_pakaian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaksi_laundry_id')->constrained('transaksi_laundry')->cascadeOnDelete();
            $t->string('nama_item', 100);
            $t->decimal('berat_kg', 8, 2)->nullable();
            $t->unsignedInteger('jumlah')->default(1);
            $t->string('kondisi_awal', 150)->nullable();
            $t->string('catatan_khusus', 150)->nullable();
            $t->decimal('harga_satuan_snapshot', 12, 2);
            $t->decimal('subtotal', 12, 2);
            $t->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaksi_laundry_id')->constrained('transaksi_laundry')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->string('jenis', 15);                     // UANG_MUKA | PELUNASAN
            $t->decimal('jumlah', 12, 2);
            $t->string('metode', 30)->default('TUNAI');
            $t->string('status', 15)->default('BERHASIL');
            $t->timestamps();
        });

        Schema::create('riwayat_status', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaksi_laundry_id')->constrained('transaksi_laundry')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->string('status', 20);
            $t->string('catatan')->nullable();
            $t->timestamp('waktu_ubah')->useCurrent();
        });

        // ---- Tabel di bawah sudah siap, fiturnya belum dibuat (lihat README) ----
        Schema::create('revisi_transaksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaksi_laundry_id')->constrained('transaksi_laundry')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users');
            $t->string('jenis', 20);                     // BERAT | LAYANAN | BATAL
            $t->string('alasan')->nullable();
            $t->string('nilai_lama')->nullable();
            $t->string('nilai_baru')->nullable();
            $t->timestamps();
        });

        Schema::create('laporan_kompensasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaksi_laundry_id')->constrained('transaksi_laundry')->cascadeOnDelete();
            $t->foreignId('detail_pakaian_id')->constrained('detail_pakaian');
            $t->string('jenis', 10);                     // RUSAK | HILANG
            $t->string('deskripsi')->nullable();
            $t->decimal('nilai_kompensasi', 12, 2)->nullable();
            $t->string('status_persetujuan', 15)->default('MENUNGGU');
            $t->date('tanggal_laporan');
            $t->timestamps();
        });

        Schema::create('pengantaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users'); // kurir
            $t->string('tugas', 10)->default('ANTAR');      // JEMPUT | ANTAR
            $t->dateTime('tanggal_jadwal');
            $t->string('status', 20)->default('DIJADWALKAN');
            $t->string('catatan_gagal')->nullable();
            $t->dateTime('tanggal_jadwal_ulang')->nullable();
            $t->timestamps();
        });

        Schema::create('detail_pengantaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengantaran_id')->constrained('pengantaran')->cascadeOnDelete();
            $t->foreignId('transaksi_laundry_id')->constrained('transaksi_laundry');
            $t->unsignedInteger('urutan_tujuan')->default(1);
            $t->string('alamat_tujuan');
            $t->string('status_per_stop', 20)->default('MENUNGGU'); // MENUNGGU|DITERIMA|GAGAL
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['detail_pengantaran','pengantaran','laporan_kompensasi','revisi_transaksi','riwayat_status',
                  'pembayaran','detail_pakaian','transaksi_laundry','voucher','tarif_layanan','jenis_layanan','pelanggan'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
