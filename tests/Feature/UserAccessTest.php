<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_model_roles_and_methods(): void
    {
        $superadmin = User::where('peran', 'SUPERADMIN')->first();
        $this->assertNotNull($superadmin);
        $this->assertEquals('Superadmin', $superadmin->labelPeran());
        $this->assertTrue($superadmin->adalah('SUPERADMIN'));
        $this->assertTrue($superadmin->adalah('FO'));
        $this->assertTrue($superadmin->adalah('PRODUKSI'));
        $this->assertTrue($superadmin->adalah('KURIR'));

        $fo = User::where('peran', 'FO')->first();
        $this->assertNotNull($fo);
        $this->assertEquals('Petugas Kasir', $fo->labelPeran());
        $this->assertTrue($fo->adalah('FO'));
        $this->assertFalse($fo->adalah('SUPERADMIN'));
        $this->assertFalse($fo->adalah('PRODUKSI'));
    }

    public function test_dashboard_renders_for_superadmin_without_500(): void
    {
        $superadmin = User::where('peran', 'SUPERADMIN')->first();

        $response = $this->actingAs($superadmin)->get('/');
        $response->assertStatus(200);
        $response->assertSee('Pengguna');
    }

    public function test_dashboard_renders_for_kasir(): void
    {
        $fo = User::where('peran', 'FO')->first();

        $response = $this->actingAs($fo)->get('/');
        $response->assertStatus(200);
        $response->assertSee('Buat transaksi');
    }

    public function test_superadmin_can_access_pengguna_management(): void
    {
        $superadmin = User::where('peran', 'SUPERADMIN')->first();

        $response = $this->actingAs($superadmin)->get(route('pengguna.index'));
        $response->assertStatus(200);
        $response->assertSee('Akun Pengguna');

        $responseCreate = $this->actingAs($superadmin)->get(route('pengguna.create'));
        $responseCreate->assertStatus(200);

        // Test create user
        $responseStore = $this->actingAs($superadmin)->post(route('pengguna.store'), [
            'name' => 'Karyawan Baru',
            'email' => 'karyawan@cleanwash.test',
            'peran' => 'FO',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'aktif' => '1',
        ]);
        $responseStore->assertRedirect(route('pengguna.index'));
        $this->assertDatabaseHas('users', ['email' => 'karyawan@cleanwash.test', 'peran' => 'FO', 'aktif' => 1]);

        $newUser = User::where('email', 'karyawan@cleanwash.test')->first();

        // Test update user (change role to PRODUKSI and deactivate)
        $responseUpdate = $this->actingAs($superadmin)->put(route('pengguna.update', $newUser), [
            'name' => 'Karyawan Baru Edit',
            'email' => 'karyawan@cleanwash.test',
            'peran' => 'PRODUKSI',
            'aktif' => '0',
        ]);
        $responseUpdate->assertRedirect(route('pengguna.index'));
        $this->assertDatabaseHas('users', ['email' => 'karyawan@cleanwash.test', 'peran' => 'PRODUKSI', 'aktif' => 0]);

        // Test delete user
        $responseDelete = $this->actingAs($superadmin)->delete(route('pengguna.destroy', $newUser));
        $responseDelete->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    public function test_non_superadmin_cannot_access_pengguna_management(): void
    {
        $fo = User::where('peran', 'FO')->first();

        $response = $this->actingAs($fo)->get(route('pengguna.index'));
        $response->assertStatus(403);
    }
}
