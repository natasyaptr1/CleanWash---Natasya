<?php

namespace Tests\Feature;

use App\Models\JenisLayanan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_transaksi_methods_and_status_classes(): void
    {
        $fo = User::where('peran', 'FO')->first();
        $pelanggan = Pelanggan::first();
        $layanan = JenisLayanan::where('nama', 'like', '%sepatu%')->first();

        $transaksi = TransaksiLaundry::create([
            'nomor_nota' => 'CW-TEST-0001',
            'pelanggan_id' => $pelanggan->id,
            'jenis_layanan_id' => $layanan->id,
            'user_id' => $fo->id,
            'tingkat_kecepatan' => 'REGULER',
            'tanggal_terima' => today(),
            'status' => 'DITERIMA',
            'total_harga' => 35000,
            'diskon_voucher' => 0,
            'uang_muka' => 10000,
            'sisa_bayar' => 25000,
        ]);

        $this->assertEquals('st-diterima', $transaksi->kelas());
        $this->assertEquals('Diterima', $transaksi->statusLabel());

        $transaksi->status = 'SELESAI';
        $this->assertEquals('st-selesai', $transaksi->kelas());
        $this->assertEquals('Siap Diambil', $transaksi->statusLabel());
    }

    public function test_transaksi_show_page_renders_successfully(): void
    {
        $fo = User::where('peran', 'FO')->first();
        $pelanggan = Pelanggan::first();
        $layanan = JenisLayanan::where('nama', 'like', '%sepatu%')->first();

        $transaksi = TransaksiLaundry::create([
            'nomor_nota' => 'CW-261119-0001',
            'pelanggan_id' => $pelanggan->id,
            'jenis_layanan_id' => $layanan->id,
            'user_id' => $fo->id,
            'tingkat_kecepatan' => 'REGULER',
            'tanggal_terima' => today(),
            'status' => 'DITERIMA',
            'total_harga' => 35000,
            'diskon_voucher' => 0,
            'uang_muka' => 10000,
            'sisa_bayar' => 25000,
        ]);

        $transaksi->detail()->create([
            'nama_item' => 'Sneakers Canvas',
            'jumlah' => 1,
            'kondisi_awal' => 'Kotor sol bawah',
            'harga_satuan_snapshot' => 35000,
            'subtotal' => 35000,
        ]);

        $transaksi->pembayaran()->create([
            'user_id' => $fo->id,
            'jenis' => 'UANG_MUKA',
            'jumlah' => 10000,
            'metode' => 'TUNAI',
            'status' => 'BERHASIL',
        ]);

        $response = $this->actingAs($fo)->get(route('transaksi.show', $transaksi));
        $response->assertStatus(200);
        $response->assertSee('CW-261119-0001');
        $response->assertSee('st-diterima');
        $response->assertSee('Diterima');
        $response->assertSee('Sneakers Canvas');
        $response->assertSee('pasang');
    }

    public function test_store_sepatu_transaction_and_redirect_to_show(): void
    {
        $fo = User::where('peran', 'FO')->first();
        $pelanggan = Pelanggan::first();
        $layanan = JenisLayanan::where('nama', 'like', '%sepatu%')->first();

        $response = $this->actingAs($fo)->post(route('transaksi.store'), [
            'pelanggan_id' => $pelanggan->id,
            'jenis_layanan_id' => $layanan->id,
            'tingkat_kecepatan' => 'REGULER',
            'items' => [
                [
                    'nama_item' => 'Sepatu Kain',
                    'jumlah' => 2,
                    'kondisi_awal' => 'Kotor',
                ],
            ],
            'uang_muka' => 20000,
            'metode' => 'TUNAI',
        ]);

        $transaksi = TransaksiLaundry::latest('id')->first();
        $this->assertNotNull($transaksi);
        $response->assertRedirect(route('transaksi.show', $transaksi));
        $this->assertEquals(70000, (float) $transaksi->total_harga);
        $this->assertEquals(50000, (float) $transaksi->sisa_bayar);
    }
}
