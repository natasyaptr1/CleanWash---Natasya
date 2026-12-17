<?php

namespace Database\Seeders;

use App\Models\{JenisLayanan, Pelanggan, User, Voucher};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Aman dijalankan berulang: data yang sudah ada tidak diganda. */
    public function run(): void
    {
        foreach ([
            ['Superadmin', 'admin@cleanwash.test', 'SUPERADMIN'],
            ['Petugas Kasir', 'kasir@cleanwash.test', 'FO'],
            ['Petugas Produksi', 'produksi@cleanwash.test', 'PRODUKSI'],
            ['Petugas Pengantaran', 'kurir@cleanwash.test', 'KURIR'],
        ] as [$nama, $email, $peran]) {
            $u = User::firstOrNew(['email' => $email]);
            if (!$u->exists) {
                $u->forceFill(['name' => $nama, 'peran' => $peran, 'aktif' => true, 'password' => 'password'])->save();
            }
        }

        if (JenisLayanan::count() === 0) {
            foreach ([
                ['Cuci Kiloan', 'BERAT', true, 7000, 10000],
                ['Cuci Satuan', 'JUMLAH', true, 12000, 18000],
                ['Cuci Sepatu', 'JUMLAH', false, 35000, 50000],
            ] as [$nama, $metode, $setrika, $reg, $exp]) {
                $l = JenisLayanan::create([
                    'nama' => $nama, 'metode_hitung' => $metode, 'perlu_setrika' => $setrika,
                    'daftar_tahap_proses' => array_values(array_filter(['DITERIMA', 'DICUCI', 'DIKERINGKAN', $setrika ? 'DISETRIKA' : null, 'SELESAI', 'DIAMBIL'])),
                ]);
                $l->tarif()->create(['tingkat_kecepatan' => 'REGULER', 'harga_satuan' => $reg, 'berlaku_mulai' => today()->subMonth()]);
                $l->tarif()->create(['tingkat_kecepatan' => 'EXPRESS', 'harga_satuan' => $exp, 'berlaku_mulai' => today()->subMonth()]);
            }
        }

        if (Pelanggan::count() === 0) {
            Pelanggan::create(['nama' => 'Siti Aminah', 'no_telp' => '081234567890', 'alamat' => 'Jl. Dhoho No. 12, Kediri']);
            Pelanggan::create(['nama' => 'Budi Santoso', 'no_telp' => '085712345678', 'alamat' => 'Jl. Veteran No. 5, Kediri', 'boleh_bayar_tempo' => true]);
        }

        Voucher::firstOrCreate(['nomor_voucher' => 'HEMAT10'], ['nilai' => 10000, 'berlaku_sampai' => today()->addMonths(2), 'status' => 'AKTIF']);
        Voucher::firstOrCreate(['nomor_voucher' => 'LAMA'], ['nilai' => 5000, 'berlaku_sampai' => today()->subDay(), 'status' => 'AKTIF']);
    }
}
