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
- **Fitur 01: Kelola Mahasiswa** (SELESAI ✅ - lihat catatan sesi di bawah)
- **Fitur 02: Kelola Dosen** (SELESAI ✅ - lihat catatan sesi di bawah)
- **Fitur 03: Kelola Pengguna** (BERIKUTNYA ⬜)

---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 01: Kelola Mahasiswa)

Tanggal: 18 November 2026  
Tugas: Implementasi Fitur 01 (Kelola Mahasiswa) & Migrasi Tabel `mahasiswa`  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Migrasi Database & Model:**
   - Membuat migrasi tabel `mahasiswa` (`database/migrations/2026_11_18_000002_create_mahasiswa_table.php`) persis sesuai ERD V8:
     - `id_mhs` (INT AUTO_INCREMENT PK)
     - `id_pengguna` (INT UNSIGNED UNIQUE FK -> `pengguna.id_pengguna`)
     - `nama_mhs` (VARCHAR(100))
     - `nim` (VARCHAR(50) UNIQUE)
     - *(Tanpa timestamps)*
   - Membuat model `app/Models/Mahasiswa.php` (`$primaryKey = 'id_mhs'`, `$timestamps = false`, relasi `belongsTo` ke `Pengguna`, helper method `hasRiwayatKuliah()` dan `getJumlahKrs()`).
   - Menambahkan relasi `hasOne(Mahasiswa::class)` pada `app/Models/Pengguna.php`.
   - Membuat factory `database/factories/MahasiswaFactory.php`.

2. **Komponen Livewire & Views (BCE Architecture):**
   - **Boundary (`«boundary»`):**
     - `resources/views/livewire/mahasiswa/index.blade.php`: Tampilan daftar mahasiswa, show entries (10, 25, 50, 100), pencarian (NIM/Nama), pengurutan tabel, badge status akun (Aktif/Nonaktif), pagination Bootstrap, serta modal dialog *"Konfirmasi Hapus Mahasiswa"*.
     - `resources/views/livewire/mahasiswa/create.blade.php`: Form tambah data mahasiswa baru dengan tampilan penuh (full width), tombol kembali di bawah judul header, tanpa judul ganda, dan validasi pesan error gabungan.
     - `resources/views/livewire/mahasiswa/edit.blade.php`: Form edit data mahasiswa (terisi data lama) dengan tampilan penuh, tombol kembali di bawah judul header, dan tanpa judul ganda.
     - Perapian UI: Mengembalikan elemen "Kembali ke Daftar Mahasiswa" ke bentuk hyperlink teks abu-abu sesuai spesifikasi Figma/PRD, menghapus ikon pada tombol-tombol aksi utama ("Tambah Mahasiswa", "Simpan", "Simpan Perubahan", dan "Hapus" pada dialog konfirmasi agar selaras dengan desain Figma), menghilangkan duplikasi judul halaman, menghapus teks deskripsi sub-judul, dan memperluas lebar form menjadi penuh (full width).
   - **Control (`«control»`):**
     - `app/Livewire/Mahasiswa/Index.php`: Mengelola query, live search, sorting, pagination, serta aksi hapus data (permanen jika tanpa riwayat, soft delete nonaktifkan akun jika ada riwayat).
     - `app/Livewire/Mahasiswa/Create.php`: Mengelola validasi (NIM & Email unik, required), transaksi atomik pembuatan akun `pengguna` (username = email, password = NIM di-hash, role = mahasiswa, is_active = true) dan baris `mahasiswa`.
     - `app/Livewire/Mahasiswa/Edit.php`: Mengelola validasi edit, update data mahasiswa, dan pembaruan `pengguna.username` jika email berubah tanpa mengubah password.
   - **Entity (`«entity»`):**
     - `app/Models/Mahasiswa.php` & `app/Models/Pengguna.php`.

3. **Routing & Otorisasi:**
   - Mendaftarkan rute di `routes/web.php` dalam grup middleware `['auth', 'role:admin']`:
     - `GET /mahasiswa` -> `mahasiswa.index`
     - `GET /mahasiswa/tambah` -> `mahasiswa.create`
     - `GET /mahasiswa/{id}/edit` -> `mahasiswa.edit`
   - Otorisasi berlapis: pemeriksaan `isAdmin()` di middleware rute dan di method mount/aksi komponen Livewire (`Index`, `Create`, `Edit`).
   - Memperbarui sidebar navigasi di `resources/views/layouts/app.blade.php` untuk menu "Kelola Mahasiswa".

4. **Pengujian & Standarisasi Kode:**
   - Membuat 15 pengujian feature test Pest di `tests/Feature/MahasiswaTest.php` (seluruhnya lulus: 15 passed, 81 assertions).
   - Menambahkan pengujian redirect login mahasiswa pada `tests/Feature/AuthTest.php`.
   - Menjalankan seluruh test suite aplikasi: **31 passed, 0 failed, 151 assertions**.
   - Memformat kode menggunakan Laravel Pint (`vendor/bin/pint`).
   - Memperbarui status checklist Fitur 01 di `docs/Tasks.md` menjadi selesai (✅).

---

## 2. Kendala/Masalah yang Muncul & Solusinya

### Kendala 1: Kerapian dan Inkonsistensi Tampilan UI terhadap Desain Figma
- **Masalah:**
  1. **Duplikasi Judul Halaman:** Judul halaman muncul dua kali di layar, yaitu pada bilah atas layout AdminLTE (`$title` di `app-content-header`) dan tag `<h4>` di dalam file view komponen Livewire.
  2. **Inkonsistensi Elemen "Kembali":** Navigasi kembali ke daftar mahasiswa sempat diubah menjadi komponen tombol (*button outline*), yang tidak sesuai dengan spesifikasi PRD (KF-MHS-15) dan acuan Figma yang menentukannya sebagai tautan teks (*hyperlink*). Posisinya juga sempat terjepit di antara dua judul.
  3. **Lebar Form Tidak Penuh:** Formulir tambah dan edit dibatasi pada `col-lg-8`, menyisakan area kosong di sisi kanan layar desktop sehingga kartu form tidak memenuhi lebar layar.
  4. **Teks Deskripsi Sub-Judul:** Terdapat teks deskripsi bantuan di bawah judul halaman yang membuat tampilan visual kurang ringkas dan tidak ada di desain Figma.
  5. **Inkonsistensi Ikon pada Tombol Aksi:** Tombol-tombol aksi utama (*Tambah Mahasiswa*, *Simpan*, *Simpan Perubahan*, dan tombol *Hapus* pada dialog modal) sempat diberi ikon grafis, yang tidak konsisten dengan desain UI Figma yang menggunakan tombol teks polos.
- **Solusi:**
  1. Menghapus elemen judul ganda pada [index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mahasiswa/index.blade.php), [create.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mahasiswa/create.blade.php), dan [edit.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mahasiswa/edit.blade.php), sehingga hanya menyisakan satu judul utama di header AdminLTE.
  2. Mengembalikan elemen *"Kembali ke Daftar Mahasiswa"* menjadi tautan teks (*hyperlink*) abu-abu dengan ikon panah (`text-decoration-none text-muted small`) dan diletakkan tepat di bawah judul header.
  3. Menghapus batasan `col-lg-8` sehingga kartu form tampil penuh (*full width*, 100% lebar kontainer).
  4. Menghapus seluruh teks deskripsi sub-judul agar tampilan lebih bersih dan minimalis.
  5. Menghilangkan ikon di dalam tombol-tombol aksi utama agar tampilan seragam dan konsisten dengan desain antarmuka Figma.

### Kendala 2: Login Akun Mahasiswa Dialihkan ke Halaman 'Akses tidak diizinkan' (403)
- **Penyebab:** Pada komponen login (`App\Livewire\Auth\Login`), sebelumnya digunakan `$this->redirectIntended(route('dashboard'))`. Saat Admin membuka halaman `/mahasiswa` lalu sesi kedaluwarsa atau logout, Laravel secara otomatis menyimpan URL terakhir di `session('url.intended')`. Ketika akun mahasiswa login pada peramban yang sama, Laravel mengarahkan mahasiswa ke URL intended tersebut (`/mahasiswa`) yang diproteksi oleh middleware `role:admin`, sehingga memicu HTTP 403 *"Akses tidak diizinkan."*.
- **Solusi:** Mengubah logika pengalihan di `Login.php` menjadi `$this->redirect(route('dashboard'))` agar persis sesuai spesifikasi aturan PRD KF-AUTH-08: *"Setelah login, semua role masuk ke satu dashboard; isi menu menyesuaikan role"*. Menambahkan automated test untuk memastikan login mahasiswa selalu mengarah ke dashboard tanpa terpengaruh intended URL admin sebelumnya.

---

## 3. Status Terkini

- **Total Pengujian Test Suite:** 31 passed, 151 assertions (`php artisan test`).
- **Gaya Kode:** Sesuai standar Laravel Pint.
- **Git Status:** Seluruh berkas baru dan modifikasi siap ditinjau dan di-commit oleh pengguna.

---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 02: Kelola Dosen)

Tanggal: 18 November 2026  
Tugas: Implementasi Fitur 02 (Kelola Dosen) & Migrasi Tabel `dosen`  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Migrasi Database & Model:**
   - Membuat migrasi tabel `dosen` (`database/migrations/2026_11_18_000003_create_dosen_table.php`) persis sesuai ERD V8:
     - `id_dosen` (INT AUTO_INCREMENT PK)
     - `id_pengguna` (INT UNSIGNED UNIQUE FK -> `pengguna.id_pengguna`)
     - `nip` (VARCHAR(20) UNIQUE)
     - `nama_dosen` (VARCHAR(100))
     - *(Tanpa timestamps)*
   - Membuat model `app/Models/Dosen.php` (`$primaryKey = 'id_dosen'`, `$timestamps = false`, relasi `belongsTo` ke `Pengguna`, helper method `hasRiwayatTugas()` dan `getRiwayatTugasText()`).
   - Menambahkan relasi `hasOne(Dosen::class)` pada `app/Models/Pengguna.php`.
   - Membuat factory `database/factories/DosenFactory.php`.

2. **Komponen Livewire & Views (BCE Architecture):**
   - **Boundary (`«boundary»`):**
     - `resources/views/livewire/dosen/index.blade.php`: Tampilan daftar dosen, show entries (10, 25, 50, 100), pencarian (NIP/Nama Dosen), pengurutan tabel, badge status akun (Aktif/Nonaktif), pagination Bootstrap, tombol tambah dosen tanpa ikon, serta modal dialog *"Konfirmasi Hapus Dosen"*.
     - `resources/views/livewire/dosen/create.blade.php`: Form tambah data dosen baru dengan tampilan penuh (*full width*), tautan teks kembali di bawah header, tombol simpan polos tanpa ikon, dan validasi pesan error gabungan.
     - `resources/views/livewire/dosen/edit.blade.php`: Form edit data dosen (terisi data lama) dengan tampilan penuh, tautan teks kembali, tombol simpan perubahan polos tanpa ikon.
     - Standar UI: Konsisten dengan Fitur 01 (tanpa duplikasi judul, tanpa deskripsi sub-judul berlebih, tombol aksi bersih tanpa ikon sesuai Figma).
   - **Control (`«control»`):**
     - `app/Livewire/Dosen/Index.php`: Mengelola query, live search, sorting, pagination, serta aksi hapus data (permanen jika tanpa riwayat penugasan, soft delete nonaktifkan akun jika ada riwayat tugas koordinator/pengampu).
     - `app/Livewire/Dosen/Create.php`: Mengelola validasi (NIP & Email unik, required), transaksi atomik pembuatan akun `pengguna` (username = email, password = NIP di-hash, role = dosen, is_active = true) dan baris `dosen`.
     - `app/Livewire/Dosen/Edit.php`: Mengelola validasi edit, update data dosen, dan pembaruan `pengguna.username` jika email berubah tanpa mengubah password.
   - **Entity (`«entity»`):**
     - `app/Models/Dosen.php` & `app/Models/Pengguna.php`.

3. **Routing & Otorisasi:**
   - Mendaftarkan rute di `routes/web.php` dalam grup middleware `['auth', 'role:admin']`:
     - `GET /dosen` -> `dosen.index`
     - `GET /dosen/tambah` -> `dosen.create`
     - `GET /dosen/{id}/edit` -> `dosen.edit`
   - Otorisasi berlapis: pemeriksaan `isAdmin()` di middleware rute dan di method mount/aksi komponen Livewire (`Index`, `Create`, `Edit`).
   - Memperbarui sidebar navigasi di `resources/views/layouts/app.blade.php` untuk menu "Kelola Dosen".

4. **Pengujian & Standarisasi Kode:**
   - Membuat 15 pengujian feature test Pest di `tests/Feature/DosenTest.php` (seluruhnya lulus: 15 passed, 81 assertions).
   - Menyesuaikan pengujian di `tests/Feature/AuthTest.php` agar menggunakan tabel migrasi `dosen` nyata (menghilangkan duplikasi pembuatan tabel di pengujian).
   - Menjalankan seluruh test suite aplikasi: **46 passed, 0 failed, 232 assertions**.
   - Memformat kode menggunakan Laravel Pint (`vendor/bin/pint`).
   - Memperbarui status checklist Fitur 02 di `docs/Tasks.md` menjadi selesai (✅).

---

## 2. Kendala yang Muncul & Solusinya

### Kendala: Uji Coba AuthTest Gagal Karena Tabel `dosen` Sudah Ada
- **Penyebab:** Pada sesi Fitur 00 sebelumnya, tabel `dosen` belum ada sehingga `AuthTest.php` membuat tabel dummy `dosen` secara manual dengan `Schema::create('dosen', ...)`. Ketika migrasi resmi `dosen` dijalankan di Fitur 02, `RefreshDatabase` sudah otomatis membuat tabel `dosen`, menyebabkan konflik `Table 'dosen' already exists`.
- **Solusi:** Menghapus pembuatan tabel manual `Schema::create('dosen')` dan `Schema::dropIfExists('dosen')` pada `AuthTest.php` karena tabel telah dikelola oleh migrasi Laravel resmi. Seluruh pengujian AuthTest kembali lulus 100%.

---

## 3. Status Terkini

- **Total Pengujian Test Suite:** 46 passed, 232 assertions (`php artisan test`).
- **Gaya Kode:** Sesuai standar Laravel Pint.
- **Git Status:** Seluruh berkas baru dan modifikasi siap ditinjau dan di-commit oleh pengguna.

---
*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*
