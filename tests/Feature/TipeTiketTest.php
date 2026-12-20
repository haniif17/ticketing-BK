<?php

namespace Tests\Feature;

use App\Models\Tiket;
use App\Models\TipeTiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SOAL 2 - Pengujian fitur Manajemen Tipe Tiket.
 * Jalankan: php artisan test --filter=TipeTiketTest
 */
class TipeTiketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@gmail.com')->firstOrFail();
    }

    private function user(): User
    {
        return User::where('email', 'user@gmail.com')->firstOrFail();
    }

    public function test_admin_bisa_melihat_daftar_tipe_tiket(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/ticket-types')
            ->assertOk()
            ->assertSee('Manajemen Tipe Tiket')
            ->assertSee('Reguler')
            ->assertSee('Premium')
            ->assertSee('VIP')
            ->assertSee('Early Bird');
    }

    public function test_menu_tipe_tiket_ada_di_sidebar(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertSee(route('admin.ticket-types.index'));
    }

    public function test_admin_bisa_tambah_edit_hapus_tipe_tiket(): void
    {
        $admin = $this->admin();

        // CREATE
        $this->actingAs($admin)->post('/admin/ticket-types', ['nama' => 'Presale'])
            ->assertRedirect(route('admin.ticket-types.index'))
            ->assertSessionHas('success');
        $tipe = TipeTiket::where('nama', 'Presale')->firstOrFail();

        // UPDATE
        $this->actingAs($admin)->put("/admin/ticket-types/{$tipe->id}", ['nama' => 'Presale 1'])
            ->assertRedirect(route('admin.ticket-types.index'));
        $this->assertDatabaseHas('tipe_tikets', ['id' => $tipe->id, 'nama' => 'Presale 1']);

        // DELETE (belum dipakai tiket -> boleh)
        $this->actingAs($admin)->delete("/admin/ticket-types/{$tipe->id}")
            ->assertRedirect(route('admin.ticket-types.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('tipe_tikets', ['id' => $tipe->id]);
    }

    public function test_nama_wajib_diisi_dan_tidak_boleh_duplikat(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/ticket-types', ['nama' => ''])
            ->assertSessionHasErrors('nama');

        $this->actingAs($admin)->post('/admin/ticket-types', ['nama' => 'VIP'])
            ->assertSessionHasErrors('nama');

        // edit dengan nama sendiri tetap boleh
        $vip = TipeTiket::where('nama', 'VIP')->first();
        $this->actingAs($admin)->put("/admin/ticket-types/{$vip->id}", ['nama' => 'VIP'])
            ->assertSessionHasNoErrors();
    }

    public function test_tipe_tiket_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $premium = TipeTiket::where('nama', 'Premium')->first(); // dipakai tiket seeder

        $this->actingAs($this->admin())->delete("/admin/ticket-types/{$premium->id}")
            ->assertRedirect(route('admin.ticket-types.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tipe_tikets', ['id' => $premium->id]);
    }

    public function test_user_biasa_tidak_bisa_mengelola_tipe_tiket(): void
    {
        $this->actingAs($this->user())->get('/admin/ticket-types')->assertRedirect('/login');
        $this->post('/admin/ticket-types', ['nama' => 'Hack'])->assertRedirect('/login');
        $this->assertDatabaseMissing('tipe_tikets', ['nama' => 'Hack']);
    }

    public function test_form_tiket_di_detail_event_memakai_daftar_tipe_tiket(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/events/1')
            ->assertOk()
            ->assertSee('name="tipe_tiket_id"', false)
            ->assertSee('Early Bird')
            ->assertSee('VIP');
    }

    public function test_admin_bisa_menambah_tiket_vip_dan_tampil_di_halaman_pembeli(): void
    {
        $vip = TipeTiket::where('nama', 'VIP')->first();

        $this->actingAs($this->admin())->post('/admin/tickets', [
            'event_id' => 1, 'tipe_tiket_id' => $vip->id, 'harga' => 2500000, 'stok' => 20,
        ])->assertRedirect(route('admin.events.show', 1));

        $this->get('/events/1')
            ->assertOk()
            ->assertSee('VIP')
            ->assertSee('Rp 2.500.000');
    }

    public function test_tiket_dengan_tipe_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin())->post('/admin/tickets', [
            'event_id' => 1, 'tipe_tiket_id' => 999, 'harga' => 1000, 'stok' => 1,
        ])->assertSessionHasErrors('tipe_tiket_id');
    }

    public function test_ganti_nama_tipe_tiket_ikut_berubah_di_semua_tiket(): void
    {
        $premium = TipeTiket::where('nama', 'Premium')->first();

        $this->actingAs($this->admin())->put("/admin/ticket-types/{$premium->id}", ['nama' => 'Premium Plus']);

        $this->get('/events/1')->assertSee('Premium Plus');
        $this->actingAs($this->user())->get('/orders/1')->assertSee('Premium Plus');
        $this->assertEquals(3, Tiket::where('tipe_tiket_id', $premium->id)->count());
    }
}
