<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Pengujian alur utama aplikasi ticketing (Module 1 - 14).
 * Jalankan dengan: php artisan test
 */
class TicketingAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Isi data awal dari DatabaseSeeder (Module 3) untuk setiap test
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

    // ---------- Halaman pembeli ----------

    public function test_homepage_menampilkan_event_dan_kategori(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Konser Musik Rock')
            ->assertSee('Rp 500.000') // harga termurah konser (reguler)
            ->assertSee('Workshop')
            ->assertSee('Login');
    }

    public function test_homepage_bisa_filter_kategori(): void
    {
        $this->get('/?kategori=2')
            ->assertOk()
            ->assertSee('Pameran Seni Kontemporer')
            ->assertDontSee('Konser Musik Rock');
    }

    public function test_detail_event_menampilkan_tiket_dan_tombol_login_untuk_tamu(): void
    {
        $this->get('/events/1')
            ->assertOk()
            ->assertSee('Pilih Tiket')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Login untuk Checkout')
            ->assertSee('images/events/konser_rock.jpg');
    }

    public function test_detail_event_menampilkan_tombol_checkout_untuk_user_login(): void
    {
        $this->actingAs($this->user())
            ->get('/events/1')
            ->assertOk()
            ->assertSee('checkoutButton')
            ->assertSee('Riwayat Pembelian');
    }

    // ---------- Login & middleware ----------

    public function test_admin_diarahkan_ke_dashboard_admin_setelah_login(): void
    {
        $this->post('/login', ['email' => 'admin@gmail.com', 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_user_diarahkan_ke_homepage_setelah_login(): void
    {
        $this->post('/login', ['email' => 'user@gmail.com', 'password' => 'password'])
            ->assertRedirect('/');
    }

    public function test_user_biasa_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->actingAs($this->user())
            ->get('/admin')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_tamu_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->get('/admin/events')->assertRedirect('/login');
    }

    // ---------- Halaman admin ----------

    public function test_semua_halaman_admin_bisa_dibuka(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('Dashboard Admin')->assertSee('Total Transaksi');
        $this->actingAs($admin)->get('/admin/categories')->assertOk()->assertSee('Seminar');
        $this->actingAs($admin)->get('/admin/events')->assertOk()->assertSee('Festival Makanan Internasional');
        $this->actingAs($admin)->get('/admin/events/create')->assertOk()->assertSee('Tambah Event Baru');
        $this->actingAs($admin)->get('/admin/events/1')->assertOk()->assertSee('List Ticket');
        $this->actingAs($admin)->get('/admin/events/1/edit')->assertOk()->assertSee('Edit Event');
        $this->actingAs($admin)->get('/admin/histories')->assertOk()->assertSee('Regular User');
        $this->actingAs($admin)->get('/admin/histories/1')->assertOk()->assertSee('Detail Pemesanan');
    }

    public function test_dashboard_admin_menampilkan_event_aktif(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-23 10:00:00');

        Event::create([
            'user_id' => $this->admin()->id,
            'judul' => 'Event Aktif Hari Ini',
            'deskripsi' => 'Event aktif untuk pengujian dashboard.',
            'tanggal_waktu' => '2026-12-23 15:00:00',
            'lokasi' => 'Aula Aktif',
            'kategori_id' => 1,
            'gambar' => 'aktif.jpg',
        ]);
        Event::create([
            'user_id' => $this->admin()->id,
            'judul' => 'Event Sudah Lewat',
            'deskripsi' => 'Event lama untuk pengujian dashboard.',
            'tanggal_waktu' => '2026-12-22 15:00:00',
            'lokasi' => 'Aula Lama',
            'kategori_id' => 1,
            'gambar' => 'lama.jpg',
        ]);

        $this->actingAs($this->admin())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Event yang Sedang Aktif')
            ->assertSee('Event Aktif Hari Ini')
            ->assertDontSee('Event Sudah Lewat');

        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_admin_crud_kategori(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/categories', ['nama' => 'Olahraga'])
            ->assertRedirect(route('admin.categories.index'));
        $kategori = Kategori::where('nama', 'Olahraga')->firstOrFail();

        $this->actingAs($admin)->put("/admin/categories/{$kategori->id}", ['nama' => 'Sport'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id, 'nama' => 'Sport']);

        $this->actingAs($admin)->delete("/admin/categories/{$kategori->id}")
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('kategoris', ['id' => $kategori->id]);
    }

    public function test_admin_crud_event_dengan_upload_gambar(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/events', [
            'judul' => 'Seminar Laravel',
            'deskripsi' => 'Belajar Laravel dari nol.',
            'tanggal_waktu' => '2027-01-20T09:00',
            'lokasi' => 'Aula Kampus',
            'kategori_id' => 2,
            'gambar' => UploadedFile::fake()->image('poster.jpg', 800, 400),
        ]);
        $response->assertRedirect(route('admin.events.index'));

        $event = Event::where('judul', 'Seminar Laravel')->firstOrFail();
        $this->assertEquals($admin->id, $event->user_id);
        $this->assertFileExists(public_path('images/events/' . $event->gambar));

        // Gambar tampil di homepage dan detail event
        $this->get('/')->assertSee('images/events/' . $event->gambar);

        $this->actingAs($admin)->put("/admin/events/{$event->id}", [
            'judul' => 'Seminar Laravel 12',
            'deskripsi' => 'Belajar Laravel dari nol.',
            'tanggal_waktu' => '2027-01-21T09:00',
            'lokasi' => 'Aula Kampus',
            'kategori_id' => 2,
        ])->assertRedirect(route('admin.events.index'));
        $this->assertDatabaseHas('events', ['id' => $event->id, 'judul' => 'Seminar Laravel 12']);

        // Validasi gagal tetap memunculkan pesan error per field
        $this->actingAs($admin)->from("/admin/events/{$event->id}/edit")
            ->put("/admin/events/{$event->id}", ['judul' => ''])
            ->assertSessionHasErrors(['judul', 'deskripsi']);

        File::delete(public_path('images/events/' . $event->gambar));

        $this->actingAs($admin)->delete("/admin/events/{$event->id}")
            ->assertRedirect(route('admin.events.index'));
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_admin_bisa_upload_gambar_event_webp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'event-webp-');
        $image = imagecreatetruecolor(100, 100);
        imagewebp($image, $path);
        imagedestroy($image);

        $file = new UploadedFile($path, 'poster.webp', 'image/webp', null, true);

        $this->actingAs($this->admin())->post('/admin/events', [
            'judul' => 'Event WEBP',
            'deskripsi' => 'Pengujian upload gambar WEBP.',
            'tanggal_waktu' => '2027-02-20T09:00',
            'lokasi' => 'Aula Kampus',
            'kategori_id' => 2,
            'gambar' => $file,
        ])->assertRedirect(route('admin.events.index'));

        $event = Event::where('judul', 'Event WEBP')->firstOrFail();
        $this->assertStringEndsWith('.webp', $event->gambar);
        $this->assertFileExists(public_path('images/events/' . $event->gambar));

        File::delete(public_path('images/events/' . $event->gambar));
        File::delete($path);
    }

    public function test_admin_crud_tiket(): void
    {
        $admin = $this->admin();

        // SOAL 2: tipe tiket memakai id dari tabel tipe_tikets
        $reguler = \App\Models\TipeTiket::where('nama', 'Reguler')->value('id');

        $this->actingAs($admin)->post('/admin/tickets', [
            'event_id' => 2, 'tipe_tiket_id' => $reguler, 'harga' => 75000, 'stok' => 50,
        ])->assertRedirect(route('admin.events.show', 2));
        $tiket = Tiket::where('event_id', 2)->where('tipe_tiket_id', $reguler)->firstOrFail();

        $this->actingAs($admin)->put("/admin/tickets/{$tiket->id}", [
            'tipe_tiket_id' => $reguler, 'harga' => 80000, 'stok' => 40,
        ])->assertRedirect(route('admin.events.show', 2));
        $this->assertDatabaseHas('tikets', ['id' => $tiket->id, 'stok' => 40]);

        $this->actingAs($admin)->delete("/admin/tickets/{$tiket->id}")
            ->assertRedirect(route('admin.events.show', 2));
        $this->assertDatabaseMissing('tikets', ['id' => $tiket->id]);
    }

    // ---------- Order tiket ----------

    public function test_user_bisa_checkout_dan_stok_berkurang(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->postJson('/orders', [
            'event_id' => 1,
            'items' => [
                ['tiket_id' => 1, 'jumlah' => 2], // premium 1.500.000
                ['tiket_id' => 2, 'jumlah' => 3], // reguler 500.000
            ],
        ]);

        $response->assertOk()->assertJson(['ok' => true, 'redirect' => route('orders.index')]);

        $order = Order::findOrFail($response->json('order_id'));
        $this->assertEquals(4500000, (float) $order->total_harga);
        $this->assertEquals(2, $order->detailOrders()->count());
        $this->assertEquals(98, Tiket::find(1)->stok);
        $this->assertEquals(497, Tiket::find(2)->stok);

        // Muncul di riwayat pembelian + detail
        $this->actingAs($user)->get('/orders')->assertOk()
            ->assertSee('Order #' . $order->id)->assertSee('Pesanan berhasil dibuat.');
        $this->actingAs($user)->get("/orders/{$order->id}")->assertOk()
            ->assertSee('Rp 4.500.000');
    }

    public function test_checkout_ditolak_jika_stok_tidak_cukup(): void
    {
        $this->actingAs($this->user())->postJson('/orders', [
            'event_id' => 1,
            'items' => [['tiket_id' => 1, 'jumlah' => 101]],
        ])->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertEquals(100, Tiket::find(1)->stok);
    }

    public function test_checkout_ditolak_jika_tiket_bukan_milik_event(): void
    {
        $this->actingAs($this->user())->postJson('/orders', [
            'event_id' => 1,
            'items' => [['tiket_id' => 3, 'jumlah' => 1]], // tiket event 2
        ])->assertStatus(422);
    }

    public function test_tamu_tidak_bisa_checkout_atau_melihat_riwayat(): void
    {
        $this->postJson('/orders', [
            'event_id' => 1,
            'items' => [['tiket_id' => 1, 'jumlah' => 1]],
        ])->assertUnauthorized();

        $this->get('/orders')->assertRedirect('/login');
    }

    public function test_user_tidak_bisa_melihat_pesanan_milik_orang_lain(): void
    {
        $lain = User::factory()->create();

        $this->actingAs($lain)->get('/orders')->assertOk()
            ->assertSee('Anda belum memiliki pesanan.');
        $this->actingAs($lain)->get('/orders/1')->assertForbidden();
    }
}
