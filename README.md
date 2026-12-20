# BengTix – Ticketing App (WBK 2026) · SOAL 2: Manajemen Tipe Tiket

Proyek Ticketing App hasil Modul 1–14, ditambah fitur **Soal 2 (NIM genap): Manajemen Tipe Tiket (CRUD)**.
Database proyek ini: `ticketing_app_soal2` (file `ticketing_app_soal2.sql` ada di folder ini).

## Cara menjalankan (Laragon)

1. Letakkan folder ini di mana saja (misalnya `C:\laragon\www\ticketing_app_soal2`).
2. Di Laragon klik **Start All**, lalu import database:
   - **HeidiSQL** (tombol *Database* di Laragon): *File → Run SQL file…* → pilih `ticketing_app_soal2.sql`
   - atau **phpMyAdmin**: tab *Import* → pilih `ticketing_app_soal2.sql`

   Database `ticketing_app_soal2` dibuat otomatis, sudah berisi tabel dan data awal.
3. Klik tombol **Terminal** di Laragon, masuk ke folder ini, lalu jalankan:

   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan serve
   ```

4. Buka http://localhost:8000

Pengaturan database di `.env`: `DB_DATABASE=ticketing_app_soal2`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong, default Laragon).

- Tidak perlu `php artisan migrate --seed` jika file SQL sudah di-import.
- Tanpa file SQL: jalankan `php artisan migrate --seed` (ketik `yes` jika ditanya membuat database).
- Mengulang data dari awal: `php artisan migrate:fresh --seed`.
- Jika di PowerShell muncul `'php' is not recognized`, pakai Terminal Laragon atau *Laragon → Tools → Path → Add Laragon to Path*.
- Tailwind CSS dan DaisyUI dimuat dari CDN (sesuai modul), jadi perlu internet saat membuka web.

## Akun dari seeder

| Role  | Email           | Password |
|-------|-----------------|----------|
| Admin | admin@gmail.com | password |
| User  | user@gmail.com  | password |

## SOAL 2 – Manajemen Tipe Tiket (CRUD)

### Yang ditambahkan

- Menu **Tipe Tiket** di sidebar admin (`/admin/ticket-types`) untuk **tambah, lihat, edit, hapus** tipe tiket.
  Data awal: Reguler, Premium, VIP, Early Bird.
- Atribut: **nama tipe tiket** (wajib diisi, tidak boleh sama).
- Kolom *Dipakai oleh Tiket* menunjukkan berapa tiket yang memakai tipe tersebut.
- Tipe tiket yang **masih dipakai tiket tidak bisa dihapus** (muncul pesan error), sesuai soal:
  yang dihapus adalah tipe tiket yang sudah tidak digunakan.
- **Dipakai di sistem**: di modul, `tikets.tipe` berupa `enum('reguler', 'premium')` yang ditulis tetap di kode,
  jadi admin tidak bisa membuat tiket VIP atau Early Bird. Sekarang tiket menyimpan `tipe_tiket_id`
  yang berelasi ke tabel `tipe_tikets`:
  - dropdown di modal *Tambah/Edit Ticket* (halaman Detail Event admin) diambil dari tabel ini;
  - nama tipe tampil di detail event pembeli, ringkasan checkout, detail pesanan, dan history admin;
  - jika nama tipe diubah (misalnya *Premium* → *Premium Plus*), semua tiket otomatis ikut berubah.

### File baru

| File | Isi |
|------|-----|
| `database/migrations/2026_01_08_000001_create_tipe_tikets_table.php` | Tabel `tipe_tikets` (id, nama unik, timestamps) |
| `database/migrations/2026_01_08_000002_change_tipe_to_tipe_tiket_id_on_tikets_table.php` | Ganti `tikets.tipe` (enum) menjadi `tikets.tipe_tiket_id` (foreign key) |
| `app/Models/TipeTiket.php` | Model + relasi `hasMany(Tiket)` |
| `app/Http/Controllers/Admin/TipeTiketController.php` | CRUD: `index`, `store`, `update`, `destroy` |
| `resources/views/admin/ticket-type/index.blade.php` | Halaman tabel + modal tambah/edit/hapus |
| `database/seeders/TipeTiketSeeder.php` | Data awal tipe tiket |
| `tests/Feature/TipeTiketTest.php` | Pengujian fitur Soal 2 |

### File yang diubah (ditandai komentar `SOAL 2` di kode)

| File | Perubahan |
|------|-----------|
| `routes/web.php` | `Route::resource('ticket-types', ...)` di grup admin |
| `resources/views/components/admin/sidebar.blade.php` | Menu *Tipe Tiket* |
| `app/Models/Tiket.php` | `tipe` → `tipe_tiket_id` di `$fillable`, relasi `tipeTiket()` |
| `app/Http/Controllers/Admin/TiketController.php` | Validasi `tipe_tiket_id` → `exists:tipe_tikets,id` |
| `app/Http/Controllers/Admin/EventController.php` | Kirim daftar tipe tiket ke halaman detail event admin |
| `resources/views/admin/event/show.blade.php` | Dropdown tipe tiket dari database, tabel tiket menampilkan nama tipe |
| `app/Http/Controllers/User/EventController.php`, `resources/views/events/show.blade.php` | Tampilkan nama tipe tiket ke pembeli |
| `app/Http/Controllers/User/OrderController.php`, `resources/views/orders/show.blade.php` | Nama tipe di pesan stok & detail pesanan |
| `app/Http/Controllers/Admin/HistoriesController.php`, `resources/views/admin/history/show.blade.php` | Nama tipe di detail transaksi admin |
| `database/seeders/DatabaseSeeder.php`, `TicketSeeder.php` | Panggil seeder baru, tiket contoh memakai `tipe_tiket_id` |

### Alur kerja (untuk presentasi)

1. **Read** – Admin klik menu → `GET /admin/ticket-types` → `TipeTiketController@index` mengambil data
   dengan `withCount('tikets')` (sekalian menghitung pemakaian) → dikirim ke view.
2. **Create** – Modal *Tambah* mengirim `POST /admin/ticket-types` → `store()` memvalidasi
   `required|unique:tipe_tikets,nama` → `TipeTiket::create()` → kembali dengan pesan sukses.
3. **Update** – Tombol *Edit* mengisi modal lewat JavaScript (`data-id`, `data-nama`) lalu mengirim
   `PUT /admin/ticket-types/{id}` → `update()`. Aturan unique memakai `Rule::unique(...)->ignore($id)`.
4. **Delete** – `DELETE /admin/ticket-types/{id}` → `destroy()` mengecek `tikets_count`.
   Jika lebih dari 0 → ditolak dengan pesan error; jika 0 → dihapus.
   Di database juga ada foreign key `restrictOnDelete()` sebagai pengaman kedua.
5. **Migration perubahan tabel tiket** (`..._change_tipe_to_tipe_tiket_id_on_tikets_table.php`):
   (1) tambah kolom `tipe_tiket_id`, (2) pindahkan data lama — tiket `premium` → tipe *Premium*,
   `reguler` → *Reguler*, (3) hapus kolom enum `tipe`. Jadi jika `php artisan migrate` dijalankan di database
   lama dari modul, data tiket yang sudah ada tidak hilang.
6. **Dipakai di tiket** – `Admin\EventController@show` mengirim `$ticketTypes` → dropdown modal tiket →
   `TiketController` memvalidasi `exists:tipe_tikets,id` → disimpan ke `tikets.tipe_tiket_id`.
   Saat ditampilkan, view memanggil `$tiket->tipeTiket->nama`.
7. **Relasi** – `TipeTiket hasMany Tiket`, `Tiket belongsTo TipeTiket`.

### Pengujian

```bash
php artisan test                         # semua tes (52)
php artisan test --filter=TipeTiketTest  # tes Soal 2 saja (10)
```

## Peta Modul 1–14 ke file

| Modul | File utama |
|-------|------------|
| 1. Setup Laravel | `.env.example`, `composer.json` |
| 2. Migration & Model | `database/migrations/*`, `app/Models/*` |
| 3. Seeder | `database/seeders/*` |
| 4. Authentication (Breeze) | `app/Http/Controllers/Auth/*`, `resources/views/auth/*` |
| 5. Layout Admin | `resources/views/components/layouts/admin.blade.php`, `resources/views/components/admin/sidebar.blade.php` |
| 6. Dashboard Admin | `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php` |
| 7. Admin Middleware | `app/Http/Middleware/AdminMiddleware.php`, `bootstrap/app.php`, `AuthenticatedSessionController@store` |
| 8. Manajemen Kategori | `Admin/CategoryController.php`, `resources/views/admin/category/index.blade.php` |
| 9. Manajemen Event | `Admin/EventController.php`, `resources/views/admin/event/*` |
| 10. Manajemen Tiket | `Admin/TiketController.php`, bagian tiket di `resources/views/admin/event/show.blade.php` |
| 11. Riwayat Transaksi Admin | `Admin/HistoriesController.php`, `resources/views/admin/history/*` |
| 12. Homepage Pembeli | `User/HomeController.php`, `resources/views/home.blade.php`, `resources/views/components/layouts/app.blade.php`, `resources/views/components/user/*` |
| 13. Detail Event | `User/EventController.php`, `resources/views/events/show.blade.php` |
| 14. Order Tiket | `User/OrderController.php`, `resources/views/orders/*` |

Semua route ada di `routes/web.php`.

## Perbaikan dari modul asli (Modul 1–14)

Struktur dan kodenya mengikuti modul. Beberapa bagian diperbaiki karena di modul aslinya akan error atau tidak aman:

1. **View kategori**: controller memanggil `admin.category.index`, jadi file view diletakkan di
   `resources/views/admin/category/index.blade.php` (di modul file-nya ditulis di folder `pages/`, sehingga "View not found").
2. **Lokasi gambar event disamakan**: semua gambar disimpan dan ditampilkan dari `public/images/events`,
   kolom `gambar` hanya berisi nama file. Di modul, halaman pembeli, riwayat, dan seeder memakai path yang berbeda-beda
   sehingga gambar tidak muncul. Gambar contoh untuk 3 event seeder sudah disertakan.
3. **Keamanan order (Modul 14)**:
   - route `/orders` sekarang wajib login (di modul, tamu yang membuka `/orders` melihat pesanan milik user pertama);
   - detail pesanan hanya bisa dibuka oleh pemiliknya;
   - checkout menolak tiket yang bukan milik event tersebut, dan jumlah tiket yang sama dijumlahkan sebelum cek stok.
4. **Tombol Konfirmasi checkout**: script dari Modul 14 dimasukkan ke dalam blok script Modul 13.
   Jika ditulis terpisah seperti di modul, variabel `tickets` tidak terbaca dan tombol Konfirmasi error.
   Pesan error dari server juga ditampilkan dengan rapi.
5. **Update event**: error validasi tidak lagi "tertelan" oleh `try-catch`, jadi pesan per field tetap muncul.
6. Hal kecil: typo `/li>` di sidebar, route kategori/tiket hanya memakai method yang dipakai,
   validasi tipe tiket `reguler/premium`, label ukuran gambar "max 2MB" (sesuai validasi),
   notifikasi sukses di riwayat pembelian, menu "Dashboard Admin" di navbar untuk admin,
   dan user yang baru register diarahkan ke homepage.

Logo `public/assets/images/logo_bengkod.svg` hanya placeholder. Ganti dengan logo resmi dari materi kelas jika ada
(nama file tetap sama).
