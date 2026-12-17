<?php

namespace Tests\Feature;

use App\Models\JenisLayanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayananDanSepatuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_sepatu_service_has_pasang_unit(): void
    {
        $sepatu = JenisLayanan::where('nama', 'like', '%sepatu%')->first();
        $this->assertNotNull($sepatu);
        $this->assertTrue($sepatu->isSepatu());
        $this->assertEquals('pasang', $sepatu->satuan());

        $kiloan = JenisLayanan::where('nama', 'like', '%kiloan%')->first();
        $this->assertNotNull($kiloan);
        $this->assertFalse($kiloan->isSepatu());
        $this->assertEquals('kg', $kiloan->satuan());

        $satuan = JenisLayanan::where('nama', 'like', '%satuan%')->first();
        $this->assertNotNull($satuan);
        $this->assertFalse($satuan->isSepatu());
        $this->assertEquals('potong', $satuan->satuan());
    }

    public function test_layanan_index_displays_table_and_edit_links(): void
    {
        $fo = User::where('peran', 'FO')->first();

        $response = $this->actingAs($fo)->get(route('layanan.index'));
        $response->assertStatus(200);
        $response->assertSee('Daftar Layanan');
        $response->assertSee('pasang');
        $response->assertSee('Ubah');
        $response->assertSee('Tarif Reguler');
        $response->assertSee('Tarif Express');
    }

    public function test_layanan_can_be_edited_and_updated(): void
    {
        $fo = User::where('peran', 'FO')->first();
        $sepatu = JenisLayanan::where('nama', 'like', '%sepatu%')->first();

        // Access edit form
        $responseEdit = $this->actingAs($fo)->get(route('layanan.edit', $sepatu));
        $responseEdit->assertStatus(200);
        $responseEdit->assertSee('Ubah layanan');
        $responseEdit->assertSee('Cuci Sepatu');

        // Update service
        $responseUpdate = $this->actingAs($fo)->put(route('layanan.update', $sepatu), [
            'nama' => 'Cuci Sepatu Premium',
            'metode_hitung' => 'JUMLAH',
            'harga_reguler' => 40000,
            'harga_express' => 60000,
            'perlu_setrika' => '0',
        ]);

        $responseUpdate->assertRedirect(route('layanan.index'));
        $this->assertDatabaseHas('jenis_layanan', ['id' => $sepatu->id, 'nama' => 'Cuci Sepatu Premium']);

        $sepatu->refresh();
        $this->assertEquals('pasang', $sepatu->satuan());
        $this->assertEquals(40000, (float) $sepatu->tarifBerlaku('REGULER')?->harga_satuan);
        $this->assertEquals(60000, (float) $sepatu->tarifBerlaku('EXPRESS')?->harga_satuan);
    }

    public function test_transaksi_create_page_loads_with_sepatu_support(): void
    {
        $fo = User::where('peran', 'FO')->first();

        $response = $this->actingAs($fo)->get(route('transaksi.create'));
        $response->assertStatus(200);
        $response->assertSee('per pasang');
        $response->assertSee('info-tarif');
        $response->assertSee('judul-rincian');
    }
}
