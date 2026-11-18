# Catatan Serah Terima Sesi Pengerjaan (Fitur 00: Autentikasi & RBAC)

Tanggal: 18 November 2026  
Tugas: Migrasi Database Per Fitur & Implementasi Fitur 00 (Autentikasi & RBAC)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Perencanaan & Konfirmasi Aturan Domain:**
   - Menyepakati migrasi per fitur (aturan K-9 pada `AGENTS.md` dan `PRD.md`), yaitu hanya membuat tabel yang dibutuhkan oleh Fitur 00 terlebih dahulu (`pengguna`).
   - Memilih **Opsi B** untuk migrasi bawaan Laravel: menghapus tabel `users` dan `password_reset_tokens`, namun mempertahankan tabel infrastruktur Laravel (`sessions`, `cache`, `jobs`).
   - Menyepakati arsitektur «control» langsung di komponen Livewire (`App\Livewire\Auth\Login`) dengan atribut `#[Validate]`, tanpa controller tambahan.

2. **Migrasi Database & Model:**
   - Membuat migrasi tabel `pengguna` persis sesuai ERD V8:
     - `id_pengguna` (INT AUTO_INCREMENT PK)
     - `username` (VARCHAR(50) UNIQUE)
     - `password` (VARCHAR(255))
     - `role` (ENUM: `admin`, `dosen`, `mahasiswa`)
     - `is_active` (BOOLEAN, default `true`)
     - *(Tanpa `created_at`, `updated_at`, atau `remember_token`)*
   - Menghapus migrasi bawaan `create_users_table.php`, membuat `create_sessions_table.php`.
   - Menghapus `app/Models/User.php` dan menggantikannya dengan `app/Models/Pengguna.php` (`Authenticatable`, `$timestamps = false`, cast `password => hashed`, `is_active => boolean`).
   - Memperbarui `config/auth.php` agar guard web menggunakan model `Pengguna`.
   - Membuat `database/factories/PenggunaFactory.php`.
   - Mengonfigurasi `database/seeders/DatabaseSeeder.php` dengan akun admin awal:
     - **Username:** `admin@sim-obe.ac.id`
     - **Password:** `admin123`
     - **Role:** `admin`

3. **Halaman & Komponen Livewire:**
   - **Komponen Login (`app/Livewire/Auth/Login.php`):**
     - Validasi username (email) dan password.
     - Penanganan login gagal: pesan umum *"username atau password salah"* (KF-AUTH-07).
     - Penanganan akun nonaktif: pesan khusus *"Akun Anda dinonaktifkan. Hubungi admin."* (KF-AUTH-02, KF-AUTH-12).
   - **View Login (`resources/views/livewire/auth/login.blade.php` & `resources/views/layouts/guest.blade.php`):**
     - Sesuai Figma & AdminLTE 4: judul "Sistem Evaluasi OBE", isian Username / Email, Password dengan toggle lihat/sembunyi, tombol "Masuk", tanpa tautan "lupa password" / registrasi / "remember me" (KF-AUTH-14).
   - **Layout Utama (`resources/views/layouts/app.blade.php`) & Dashboard (`app/Livewire/Dashboard.php`):**
     - Kerangka layout AdminLTE 4 (`app-wrapper`, `app-header`, `app-sidebar`, `app-main`).
     - Header: menampilkan username (email), badge role, avatar inisial, dan dropdown berisi menu Logout (KF-AUTH-15).
     - Sidebar RBAC dinamis:
       - **Admin:** Menu Kelola Mahasiswa, Dosen, Pengguna, CPL, Mata Kuliah, Kelas.
       - **Dosen:** Menu Kelola CPMK & Sub-CPMK (jika koordinator), Input Nilai (jika pengampu); jika tanpa penugasan menampilkan dashboard tanpa menu fitur (KF-AUTH-09, 11, 13).
       - **Mahasiswa:** Menu Ambil Kelas (KRS), Rapor OBE.
       - Tombol "Log Out" di bagian bawah sidebar (KF-AUTH-15).

4. **Keamanan & Middleware:**
   - `EnsureUserIsActive`: memutus sesi secara otomatis pada request berikutnya jika status `is_active` akun diubah menjadi `false` saat sedang login (KF-AUTH-10).
   - `CheckRole`: memvalidasi hak akses role pada route.

5. **Pengujian & Standarisasi Kode:**
   - Membuat 15 pengujian Feature Test Pest di `tests/Feature/AuthTest.php` (seluruhnya lulus: 15 passed, 65 assertions).
   - Menjalankan format gaya kode dengan `vendor/bin/pint`.
   - Memperbarui status checklist Fitur 00 di `docs/tasks.md` menjadi selesai (✅).

---

## 2. Kendala/Masalah yang Muncul & Solusinya

### Kendala 1: Driver `pdo_sqlite` Tidak Aktif di PHP CLI
- **Masalah:** Saat pertama kali menjalankan automated test dengan Pest, terjadi error `could not find driver (Connection: sqlite, Database: :memory:)` karena konfigurasi default `phpunit.xml` menggunakan SQLite, sedangkan ekstensi `pdo_sqlite` tidak aktif di PHP Laragon lingkungan saat ini.
- **Solusi:** Mengalihkan konfigurasi koneksi testing di `phpunit.xml` ke MySQL (`pdo_mysql` yang sudah aktif).

### Kendala 2: Database Testing Sempat Menimpa Database Development (`sim_obe`)
- **Masalah:** Saat `phpunit.xml` dialihkan ke MySQL dengan database `sim_obe`, proses `RefreshDatabase` pada tes mereset data dan membuat data dummy pengujian dengan password bawaan factory (`password`). DDL commit pada tes membuat password akun `admin@sim-obe.ac.id` tertimpa menjadi `password`, sehingga saat dicoba login manual dengan `admin123` gagal dengan pesan *"username atau password salah"*.
- **Solusi:**
  1. Membuat database baru khusus testing di MySQL bernama `sim_obe_testing`.
  2. Mengarahkan `phpunit.xml` ke database `sim_obe_testing`, sehingga eksekusi automated test tidak akan pernah menyentuh atau menghapus data development di `sim_obe`.
  3. Memulihkan password akun admin di database `sim_obe` menjadi `admin123` dan mengubah `DatabaseSeeder.php` menggunakan `updateOrCreate`.

### Kendala 3: Tema Halaman Mengikuti Mode Gelap (Dark Mode) Perangkat Pengguna
- **Masalah:** Halaman login dan konten dashboard otomatis menjadi mode gelap karena Bootstrap 5.3 secara default membaca pengaturan preferensi tema perangkat/browser (`prefers-color-scheme: dark`). Permintaan pengguna adalah tema terang (*light*) untuk seluruh halaman, kecuali bilah samping (sidebar) yang tetap gelap.
- **Solusi:**
  1. Menambahkan atribut eksplisit `data-bs-theme="light"` pada tag `<html>` di `resources/views/layouts/guest.blade.php` dan `resources/views/layouts/app.blade.php`.
  2. Mempertahankan atribut `data-bs-theme="dark"` khusus pada elemen `<aside class="app-sidebar ...">`.
  3. Hasil: Halaman login, header, dan konten utama terkunci pada mode terang, sementara sidebar tetap bernuansa gelap.

---

## 3. Status Terkini & Informasi Akun

- **Kredensial Login Admin (Development):**
  - URL: `/login`
  - Username / Email: `admin@sim-obe.ac.id`
  - Password: `admin123`
  - Role: `admin`
- **Database Utama:** `sim_obe`
- **Database Pengujian:** `sim_obe_testing`
- **Hasil Pengujian Test Suite:** 15 passed, 65 assertions (`php artisan test`).
- **Gaya Kode:** Sesuai standar Laravel Pint.

---

## 4. Antrean Tugas Berikutnya

Berdasarkan `docs/tasks.md`:
- **Fitur 01: Kelola Mahasiswa**
  - Migrasi tabel `mahasiswa` sesuai ERD V8 (`id_mhs`, `id_pengguna`, `nama_mhs`, `nim`).
  - Halaman daftar mahasiswa + pencarian (Livewire).
  - Form tambah/ubah mahasiswa (otomatis membuat akun di tabel `pengguna` dengan `role = mahasiswa`, password awal = NIM).
  - Hapus mahasiswa (permanen saat ini, penundaan cek `kuliah` hingga fitur 09).
  - Pembatasan hak akses (hanya Admin).
  - Automated tests (Pest).

---
*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*
