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
- **Fitur 03: Kelola Pengguna** (SELESAI ✅ - lihat catatan sesi di bawah)
- **Fitur 04: Kelola CPL** (BERIKUTNYA ⬜)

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

# Catatan Serah Terima Sesi Pengerjaan (Fitur 03: Kelola Pengguna)

Tanggal: 18 November 2026  
Tugas: Implementasi Fitur 03 (Kelola Pengguna)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Komponen Livewire & Views (BCE Architecture):**
   - **Boundary (`«boundary»`):**
     - `resources/views/livewire/pengguna/index.blade.php`: Tampilan daftar pengguna dengan tab role (`Semua`, `Admin`, `Dosen`, `Mahasiswa`) beserta jumlah hitungan masing-masing, pencarian (email/username, NIP/NIM, nama dosen/mahasiswa), pengurutan tabel, penanda sub-baris identitas peran (NIP dan Nama Dosen, atau NIM dan Nama Mahasiswa), tombol edit dan toggle status aktif/nonaktif, serta modal dialog *"Konfirmasi Ubah Status Pengguna"*.
     - `resources/views/livewire/pengguna/create.blade.php`: Formulir pembuatan akun Admin baru (`role = 'admin'`), dengan input email (maks 50 karakter) dan kata sandi (min 8 karakter dengan toggle lihat/sembunyi), tautan teks kembali ke daftar pengguna di bawah header, tombol simpan polos tanpa ikon, dan tampilan form penuh (*full width*).
     - `resources/views/livewire/pengguna/edit.blade.php`: Formulir edit pengguna dengan panel ringkasan identitas (menampilkan role, email saat ini, dan Nama/NIP/NIM jika dosen/mahasiswa), input pembaruan email, dan isian reset kata sandi opsional (min 8 karakter jika diisi), tautan teks kembali, serta tombol simpan perubahan polos tanpa ikon.
     - Standar UI: Konsisten dengan Fitur 01 & 02 (tanpa duplikasi judul, tanpa deskripsi sub-judul, tombol aksi bersih tanpa ikon sesuai Figma/PRD, form penuh).
   - **Control (`«control»`):**
     - `app/Livewire/Pengguna/Index.php`: Mengelola query pengguna dengan eager loading relasi `['dosen', 'mahasiswa']`, filter per tab role, pencarian lintas nama/identitas/username, pengurutan, pagination Bootstrap, serta aksi toggle status akun (`is_active`).
     - `app/Livewire/Pengguna/Create.php`: Mengelola validasi (email required, email format, max:50, unique di `pengguna.username`; password required, min:8), dan pembuatan akun admin baru dengan password di-hash.
     - `app/Livewire/Pengguna/Edit.php`: Mengelola validasi (email unique dengan pengecualian ID pengguna saat ini; password nullable min:8), pembaruan email dan reset password opsional.
   - **Entity (`«entity»`):**
     - `app/Models/Pengguna.php`, `app/Models/Dosen.php`, `app/Models/Mahasiswa.php`.

2. **Aturan Domain & Keputusan Penting:**
   - **Tanpa Fungsi Hapus (KF-PGN-08):** Halaman Kelola Pengguna tidak memiliki tombol atau aksi hapus akun sama sekali. Penghapusan akun hanya dimungkinkan lewat modul induknya (Kelola Mahasiswa atau Kelola Dosen).
   - **Status Toggle Akun & Modal Konfirmasi Eksplisit (KF-PGN-12):** Mengubah status aktif/nonaktif akun wajib melalui modal konfirmasi dengan teks peringatan dinamis:
     - Jika dinonaktifkan: *"Pengguna tidak akan dapat masuk ke sistem sampai akun diaktifkan kembali."*
     - Jika diaktifkan: *"Pengguna akan dapat masuk kembali ke sistem."*
   - **Akun Admin Tanpa Identitas Tambahan:** Sesuai PRD F-2 dan F-3, akun admin tidak memiliki nama, NIP, atau NIM.
   - **Nonaktifkan Akun Sendiri / Admin Terakhir:** Sesuai keputusan PRD P-PGN-2 Opsi C, sistem tidak membatasi admin menonaktifkan akunnya sendiri atau menonaktifkan akun admin terakhir (tidak ada proteksi buatan yang tidak tercantum di PRD).

3. **Routing & Otorisasi:**
   - Mendaftarkan rute di `routes/web.php` dalam grup middleware `['auth', 'role:admin']`:
     - `GET /pengguna` -> `pengguna.index`
     - `GET /pengguna/tambah` -> `pengguna.create`
     - `GET /pengguna/{id}/edit` -> `pengguna.edit`
   - Otorisasi berlapis: pemeriksaan `isAdmin()` di middleware rute dan di method mount/aksi komponen Livewire (`Index`, `Create`, `Edit`).
   - Memperbarui sidebar navigasi di `resources/views/layouts/app.blade.php` untuk menu "Kelola Pengguna".

4. **Pengujian & Standarisasi Kode:**
   - Membuat 17 pengujian feature test Pest di `tests/Feature/PenggunaTest.php` (seluruhnya lulus: 17 passed, 78 assertions).
   - Menjalankan seluruh test suite aplikasi: **63 passed, 0 failed, 310 assertions** (Auth: 16, Mahasiswa: 15, Dosen: 15, Pengguna: 17).
   - Memformat kode menggunakan Laravel Pint (`vendor/bin/pint`).
   - Memperbarui status checklist Fitur 03 di `docs/tasks.md` menjadi selesai (✅).

---

## 2. Kendala/Masalah yang Muncul & Solusinya

Tidak ada kendala kritis baru yang menghambat implementasi Fitur 03. Seluruh pola arsitektur, konvensi antarmuka pengguna (BCE Architecture, clean action buttons tanpa ikon, form full width), dan pemisahan database testing (`sim_obe_testing`) dari sesi sebelumnya telah berjalan dengan stabil.

---

## 3. Status Terkini

- **Total Pengujian Test Suite:** 63 passed, 310 assertions (`php artisan test` / Pest).
- **Gaya Kode:** Sesuai standar Laravel Pint.
- **Git Status:** Seluruh berkas baru dan modifikasi siap ditinjau dan di-commit oleh pengguna.

---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 04: Kelola CPL)

Tanggal: 19 November 2026  
Tugas: Implementasi Fitur 04 (Kelola CPL) & Migrasi Tabel `cpl`  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Migrasi Database & Model (Entity «entity»):**
   - Membuat migrasi tabel `cpl` (`database/migrations/2026_11_19_000004_create_cpl_table.php`) persis sesuai ERD V8:
     - `kode_cpl` (VARCHAR(15) PRIMARY KEY)
     - `deskripsi_cpl` (TEXT)
     - *(Tanpa `created_at`, `updated_at`, dan tanpa `deleted_at` sesuai ERD V8 & PRD bagian 4 & 5)*
   - Menjalankan migrasi database (`php artisan migrate`).
   - Membuat model `app/Models/Cpl.php` (`$primaryKey = 'kode_cpl'`, `$keyType = 'string'`, `$incrementing = false`, `$timestamps = false`).
   - Mengimplementasikan helper method pada model `Cpl`:
     - `generateNextKode()`: Menghasilkan kode otomatis berformat `CPL` + 2 digit (nomor tertinggi yang aktif + 1; tabel kosong = `CPL01`; nomor tertinggi yang dihapus dipakai ulang; batas maksimal `CPL99` sesuai KF-CPL-15).
     - `isDipakai()`: Memeriksa keterkaitan ke tabel pemetaan `mk_cpl` (fitur 05) dan `cpmk` (fitur 06, termasuk CPMK yang sudah di-soft delete) secara aman sesuai kaidah migrasi bertahap (K-9).
   - Membuat factory `database/factories/CplFactory.php`.

2. **Komponen Livewire & Views (BCE Architecture):**
   - **Boundary (`«boundary»`):**
     - `resources/views/livewire/cpl/index.blade.php`: Tampilan daftar CPL, show entries (10, 25, 50, 100), pencarian (Kode/Rumusan CPL), pengurutan tabel, badge lencana Kode CPL, pagination Bootstrap, tombol tambah CPL polos tanpa ikon, modal dialog *"Konfirmasi Hapus CPL"* (dengan ikon tempat sampah, kotak Target Entitas, tombol Batal dan Hapus tanpa ikon), serta penanganan alert sukses dan alert penolakan hapus.
     - `resources/views/livewire/cpl/create.blade.php`: Form tambah CPL baru dengan tampilan penuh (*full width*), tautan teks kembali di bawah header, satu input textarea *"Rumusan CPL"* (tanpa input kode karena di-generate otomatis), tombol Batal dan Simpan.
     - `resources/views/livewire/cpl/edit.blade.php`: Form edit CPL dengan tampilan penuh, tautan teks kembali, panel informasi Kode CPL read-only (dengan ikon gembok dan badge "Terkunci"), textarea *"Rumusan CPL"*, tombol Batal dan tombol **Simpan** (bukan "Simpan Perubahan", sesuai KF-CPL-13).
   - **Control (`«control»`):**
     - `app/Livewire/Cpl/Index.php`: Mengelola query, live search, sorting, pagination, konfirmasi modal hapus, validasi keterkaitan data (`isDipakai()`), dan eksekusi hapus permanen jika tidak dirujuk.
     - `app/Livewire/Cpl/Create.php`: Mengelola validasi rumusan wajib terisi (`'Data tidak boleh kosong'`), pembuatan kode otomatis, penolakan batas CPL99, dan penanganan bentrok kode.
     - `app/Livewire/Cpl/Edit.php`: Mengelola validasi edit rumusan wajib terisi, penguncian kode CPL agar tetap konstan/tidak berubah, dan pembaruan `deskripsi_cpl`.
   - **Entity (`«entity»`):**
     - `app/Models/Cpl.php` dan tabel database `cpl`.

3. **Routing & Otorisasi:**
   - Mendaftarkan rute di `routes/web.php` dalam grup middleware `['auth', 'role:admin']`:
     - `GET /cpl` -> `cpl.index`
     - `GET /cpl/tambah` -> `cpl.create`
     - `GET /cpl/{kode}/edit` -> `cpl.edit`
   - Otorisasi berlapis: pemeriksaan `isAdmin()` di middleware rute dan di method mount/aksi komponen Livewire (`Index`, `Create`, `Edit`).
   - Memperbarui sidebar navigasi di `resources/views/layouts/app.blade.php` untuk menu "Kelola CPL".

4. **Pengujian & Standarisasi Kode:**
   - Membuat 18 pengujian feature test Pest di `tests/Feature/CplTest.php` (seluruhnya lulus: 18 passed, 79 assertions):
     - Proteksi akses guest & role non-admin (403 Forbidden).
     - Daftar CPL, pencarian, dan pengurutan data.
     - Pembuatan form tambah tanpa input kode.
     - Validasi rumusan kosong ('Data tidak boleh kosong').
     - Auto-generate `CPL01` pada tabel kosong dan penomoran urut.
     - Pemakaian ulang nomor tertinggi yang dihapus.
     - Celah nomor urut tetap dipertahankan jika yang dihapus bukan nomor tertinggi.
     - Penolakan batas teknis CPL99.
     - Form edit dengan kode CPL terkunci (read-only).
     - Validasi dan pembaruan rumusan CPL.
     - Hapus CPL permanen jika tidak dipakai.
     - Penolakan hapus CPL dengan alert jika masih dipakai di `mk_cpl` atau `cpmk` (termasuk soft-deleted `cpmk`).
   - Menjalankan seluruh test suite aplikasi: **81 passed, 0 failed, 389 assertions**.
   - Memformat kode menggunakan Laravel Pint (`vendor/bin/pint`).
   - Memperbarui status checklist Fitur 04 di `docs/tasks.md` menjadi selesai (✅).

---

## 2. Kendala/Masalah yang Muncul & Solusinya

Tidak ada kendala kritis baru yang menghambat implementasi Fitur 04. Seluruh arsitektur BCE, konvensi penomoran otomatis `CPLnn`, aturan domain proteksi hapus, serta konsistensi antarmuka pengguna berbasis AdminLTE 4 / Bootstrap 5.3 berjalan dengan sangat baik dan lulus 100% pada automated test suite.

---

## 3. Status Terkini

- **Total Pengujian Test Suite:** 81 passed, 389 assertions (`php artisan test` / Pest).
- **Gaya Kode:** Sesuai standar Laravel Pint.
- **Git Status:** Seluruh berkas baru dan modifikasi siap ditinjau dan di-commit oleh pengguna.

---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 05: Kelola Mata Kuliah)

Tanggal: 19 November 2026  
Tugas: Implementasi Fitur 05 (Kelola Mata Kuliah + Pemetaan CPL ke MK) & Migrasi Tabel `matakuliah` serta `mk_cpl`  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Migrasi Database & Model (Entity «entity»):**
   - Membuat migrasi tabel `matakuliah` (`database/migrations/2026_11_19_000005_create_matakuliah_table.php`) persis sesuai ERD V8:
     - `kode_mk` (VARCHAR(15) PRIMARY KEY)
     - `id_dosen_kordinator` (INT UNSIGNED, Foreign Key ke `dosen.id_dosen` — ejaan `kordinator` dipertahankan)
     - `nama_mk` (VARCHAR(100))
     - `sks` (INT)
     - *(Tanpa timestamps dan tanpa `deleted_at`)*
   - Membuat migrasi tabel `mk_cpl` (`database/migrations/2026_11_19_000006_create_mk_cpl_table.php`) persis sesuai ERD V8:
     - `id_mk_cpl` (INT AUTO_INCREMENT PRIMARY KEY)
     - `kode_mk` (VARCHAR(15), Foreign Key ke `matakuliah.kode_mk` cascade)
     - `kode_cpl` (VARCHAR(15), Foreign Key ke `cpl.kode_cpl` cascade)
   - Menjalankan migrasi database (`php artisan migrate`).
   - Membuat model `app/Models/Matakuliah.php` (`$primaryKey = 'kode_mk'`, `$keyType = 'string'`, `$incrementing = false`, `$timestamps = false`):
     - Relasi: `dosenKoordinator()` (`belongsTo`), `cpls()` (`belongsToMany` via `mk_cpl`), `mkCpls()` (`hasMany`).
     - Helper method: `generateNextKode()` (otomatis `MK` + 2 digit atau lebih, format `MK01`..`MK99`, `MK100` dst), `isDipakai()` (cek keterkaitan ke `kelas` dan `cpmk`), dan `isCplDipakaiCpmk()` (proteksi pencabutan CPL jika dipakai CPMK pada MK ini).
   - Membuat model `app/Models/MkCpl.php`.
   - Membuat factory `database/factories/MatakuliahFactory.php`.

2. **Komponen Livewire & Views (BCE Architecture):**
   - **Boundary (`«boundary»`):**
     - `resources/views/livewire/mata-kuliah/index.blade.php`: Tampilan daftar mata kuliah dengan judul "Kelola Data Mata Kuliah", tombol "Tambah MK" polos tanpa ikon, dropdown show entries (10, 25, 50, 100), kotak pencarian "Cari Mata Kuliah..." (menyaring kode_mk dan nama_mk saja), tabel (kolom Kode MK badge, Nama MK, SKS format "N SKS", Dosen Koordinator dengan avatar lingkaran inisial + nama dosen, Aksi ikon pensil dan tempat sampah), pagination Bootstrap, dialog modal "Konfirmasi Hapus Mata Kuliah" (menampilkan kotak rincian Kode, SKS, Nama, Koordinator), alert notifikasi sukses & penolakan hapus.
     - `resources/views/livewire/mata-kuliah/create.blade.php`: Formulir tambah MK baru dengan tampilan penuh (*full width*), tautan teks kembali di bawah header, input Nama Mata Kuliah, input angka SKS (kosong di awal, min 1 max 6), pilihan multi-select CPL Terkait (checkboxes kode CPL dan deskripsi), dropdown Pilih Dosen Koordinator (termasuk dosen nonaktif yang ditandai `(Nonaktif)`), tombol Batal dan Simpan.
     - `resources/views/livewire/mata-kuliah/edit.blade.php`: Formulir edit MK dengan tampilan penuh, tautan teks kembali, panel Kode Mata Kuliah terkunci read-only ("Terkunci (Kode MK permanen sistem)"), input nama MK, SKS, multi-select CPL terpasang, dropdown Dosen Koordinator, tombol Batal dan Simpan.
   - **Control (`«control»`):**
     - `app/Livewire/MataKuliah/Index.php`: Mengelola query eager loading `dosenKoordinator`, live search pada kode_mk dan nama_mk, natural numeric sorting pada `kode_mk` (agar `MK100` terurut setelah `MK99`), sorting kolom lain, pagination, modal dialog hapus, dan transaksi penghapusan permanen beserta baris `mk_cpl` jika tidak dipakai.
     - `app/Livewire/MataKuliah/Create.php`: Mengelola validasi (nama_mk required unique max:100, sks required integer 1–6, id_dosen_kordinator required exists), transaksi atomik penyimpanan `matakuliah` dan baris `mk_cpl` (MK dapat disimpan tanpa CPL), penanganan race condition kode MK.
     - `app/Livewire/MataKuliah/Edit.php`: Mengelola validasi edit, penguncian kode MK, proteksi pencabutan CPL yang masih dipakai oleh CPMK pada MK ini (`isCplDipakaiCpmk`), dan transaksi atomik update `matakuliah` serta sinkronisasi baris `mk_cpl`.
   - **Entity (`«entity»`):**
     - `app/Models/Matakuliah.php`, `app/Models/MkCpl.php`, `app/Models/Dosen.php`, `app/Models/Cpl.php`.

3. **Routing & Otorisasi:**
   - Mendaftarkan rute di `routes/web.php` dalam grup middleware `['auth', 'role:admin']`:
     - `GET /mata-kuliah` -> `matakuliah.index`
     - `GET /mata-kuliah/tambah` -> `matakuliah.create`
     - `GET /mata-kuliah/{kode}/edit` -> `matakuliah.edit`
   - Otorisasi berlapis: pemeriksaan `isAdmin()` di middleware rute dan di method mount/aksi komponen Livewire (`Index`, `Create`, `Edit`).
   - Memperbarui sidebar navigasi di `resources/views/layouts/app.blade.php` untuk menu "Kelola Mata Kuliah".

4. **Pengujian & Standarisasi Kode:**
   - Membuat 22 pengujian feature test Pest di `tests/Feature/MatakuliahTest.php` (seluruhnya lulus: 22 passed, 101 assertions).
   - Menyelaraskan pengujian `AuthTest.php` dan `CplTest.php` yang sebelumnya menggunakan skema mock manual menjadi menggunakan migrasi resmi `matakuliah` dan `mk_cpl`.
   - Menjalankan seluruh test suite aplikasi: **103 passed, 0 failed, 490 assertions** (Auth: 16, Mahasiswa: 15, Dosen: 15, Pengguna: 17, Cpl: 18, Matakuliah: 22).
   - Memformat kode menggunakan Laravel Pint (`vendor/bin/pint`).
   - Memperbarui status checklist Fitur 05 di `docs/tasks.md` menjadi selesai (✅).

---

## 2. Kendala/Masalah yang Muncul & Solusinya

### Kendala: Duplikasi Pembuatan Skema Mock pada Pengujian Terdahulu
- **Masalah:** Pada saat pengujian dijalankan untuk seluruh modul, terjadi galat `Table 'matakuliah' already exists` pada `AuthTest.php` dan `Table 'mk_cpl' already exists` pada `CplTest.php`. Hal ini terjadi karena pada sesi fitur sebelumnya tabel `matakuliah` dan `mk_cpl` belum ada secara resmi, sehingga pengujian tersebut membuat skema tabel sementara via `Schema::create()`. DDL `create table` di MySQL memicu implicit commit yang memutus isolasi rollback `RefreshDatabase`.
- **Solusi:** Menghapus DDL manual `Schema::create('matakuliah')` pada `AuthTest.php` dan `Schema::create('mk_cpl')` pada `CplTest.php` serta mengalihkan ke model resmi `Matakuliah` dan `MkCpl`. Seluruh 103 pengujian kembali lulus 100%.

---

## 3. Status Terkini

- **Total Pengujian Test Suite:** 103 passed, 490 assertions (`php artisan test` / Pest).
- **Gaya Kode:** Sesuai standar Laravel Pint.
- **Git Status:** Seluruh berkas baru dan modifikasi siap ditinjau dan di-commit oleh pengguna.

---

## 4. Aturan yang Masih Menunggu Fitur Lain (K-9 / Pending Dependencies)

Sesuai prinsip migrasi bertahap per fitur (aturan K-9 pada PRD), berikut rincian aturan validasi dan proteksi data pada Fitur 04 dan Fitur 05 yang penegakan penuhnya masih menunggu tabel dari fitur berikutnya:

1. **Pada Fitur 04 (Kelola CPL):**
   - **Proteksi Hapus CPL terhadap data CPMK (KF-CPL-09):** CPL tidak boleh dihapus jika masih dirujuk oleh data `cpmk` (termasuk baris CPMK yang berstatus *soft-delete*). Menunggu **Fitur 06 (Kelola CPMK)** karena tabel `cpmk` belum dibuat. *(Catatan: Pengecekan keterkaitan CPL ke `mk_cpl` sudah aktif dan berfungsi karena tabel `mk_cpl` telah selesai dibuat di Fitur 05).*

2. **Pada Fitur 05 (Kelola Mata Kuliah):**
   - **Proteksi Pencabutan CPL saat Edit MK (KF-MK-08):** Admin dilarang mencabut/membatalkan centang CPL pada suatu MK jika CPL tersebut sudah diturunkan menjadi CPMK pada mata kuliah tersebut (`cpmk.kode_mk` dan `cpmk.kode_cpl`), termasuk baris CPMK yang berstatus *soft-delete*. Menunggu **Fitur 06 (Kelola CPMK)** karena tabel `cpmk` belum dibuat.
   - **Proteksi Hapus MK terhadap data CPMK (KF-MK-10):** Mata Kuliah tidak boleh dihapus jika sudah memiliki CPMK (baik aktif maupun *soft-deleted*). Menunggu **Fitur 06 (Kelola CPMK)**.
   - **Proteksi Hapus MK terhadap data Kelas Perkuliahan (KF-MK-10):** Mata Kuliah tidak boleh dihapus jika sudah dibuka kelas perkuliahannya pada tabel `kelas`. Menunggu **Fitur 08 (Kelola Kelas)** karena tabel `kelas` belum dibuat.

3. **Kesiapan Teknis pada Kode:**
   - Logika proteksi di atas telah disiapkan di model `app/Models/Cpl.php` (`isDipakai()`) dan `app/Models/Matakuliah.php` (`isDipakai()` & `isCplDipakaiCpmk()`) menggunakan `Schema::hasTable(...)`.
   - Selama tabel `cpmk` atau `kelas` belum ada, metode pengecekan mengembalikan `false` secara aman tanpa memicu error SQL. Begitu tabel migrasi dibuat di Fitur 06 dan Fitur 08, aturan-aturan proteksi ini akan otomatis aktif tanpa perlu merombak kode Fitur 04 dan 05.

---

## 5. Pembaruan Tampilan: Relasi CPL pada Daftar Mata Kuliah

- **Kebutuhan Pengguna:** Menampilkan relasi CPL yang dibebankan pada setiap baris mata kuliah di tabel daftar master Mata Kuliah agar relasi kurikulum terlihat jelas.
- **Implementasi:**
  - Menambahkan kolom header `CPL TERKAIT` pada tabel daftar mata kuliah (`resources/views/livewire/mata-kuliah/index.blade.php`).
  - Menampilkan lencana (*badge*) biru muda untuk masing-masing `kode_cpl` yang terpasang pada mata kuliah, lengkap dengan tooltip rumusan deskripsinya. Jika belum memiliki CPL, menampilkan teks penanda `Belum ada`.
  - Mengoptimasi query dengan eager loading relasi `cpls` (`with(['dosenKoordinator', 'cpls'])`) pada `app/Livewire/MataKuliah/Index.php` untuk mencegah masalah N+1 query.
  - Menambahkan 1 automated feature test (`admin can see related CPL badges on the list of mata kuliah`) pada `tests/Feature/MatakuliahTest.php`.
  - **Hasil Pengujian Terkini:** 23 feature test Mata Kuliah lulus (**104 passed, 495 assertions** pada seluruh test suite aplikasi). Database development tidak di-refresh/reset.

---


---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 06: Kelola CPMK)

Tanggal: 19 November 2026  
Tugas: Implementasi Fitur 06 (Kelola CPMK + Pemetaan CPL dan Asesmen) & Migrasi Tabel `cpmk` serta `asesmen`  
Status: Selesai (✅)

---

## 1. Ringkasan Implementasi

Pada sesi ini, telah diselesaikan implementasi **Fitur 06: Kelola Capaian Pembelajaran Mata Kuliah (CPMK)** secara penuh sesuai PRD `docs/fitur/06-kelola-cpmk.md`, use case `docs/use case/06-kelola-cpmk.md`, arsitektur BCE (Boundary-Control-Entity), dan aturan domain `AGENTS.md`.

### A. Skema Basis Data & Entitas (Entity)
1. **Migrasi `cpmk` (`2026_11_19_000007_create_cpmk_table.php`):**
   - Kolom: `kode_cpmk` VARCHAR(15) PK, `kode_mk` VARCHAR(15) FK, `kode_cpl` VARCHAR(15) FK, `deskripsi_cpmk` TEXT, `deleted_at` TIMESTAMP NULL.
2. **Migrasi `asesmen` (`2026_11_19_000008_create_asesmen_table.php`):**
   - Kolom: `id_asesmen` INT AUTO_INCREMENT PK, `kode_cpmk` VARCHAR(15) FK, `teknik_penilaian` ENUM('tugas', 'quiz', 'uts', 'uas'), `bobot_persentase` FLOAT(10,2), `deleted_at` TIMESTAMP NULL.
   - Constraint: `UNIQUE(kode_cpmk, teknik_penilaian)`.
3. **Model `Cpmk` (`app/Models/Cpmk.php`):**
   - Menggunakan trait `SoftDeletes`. Relasi ke `Matakuliah`, `Cpl`, dan `Asesmen`.
   - Metode `generateNextKode($kodeCpl)`: format otomatis `CPMK` + 2 digit CPL + 1 digit nomor urut (1–9). Menghitung dari kode tertinggi pada CPL tersebut di database (termasuk yang di-soft delete) + 1. Mengembalikan `null` jika nomor sudah mencapai batas (9).
   - Metode `totalBobot()`: menghitung akumulasi bobot asesmen CPMK.
   - Metode `hasNilai()`: mengecek keterkaitan nilai evaluasi pada tabel `nilai_asesmen` (aman jika tabel belum dibuat).
4. **Model `Asesmen` (`app/Models/Asesmen.php`):**
   - Menggunakan trait `SoftDeletes`. Relasi ke `Cpmk`. Cast `bobot_persentase` ke `float`.
   - Metode `hasNilai()`: memeriksa riwayat nilai evaluasi pada tabel `nilai_asesmen`.
5. **Factories:**
   - `database/factories/CpmkFactory.php`
   - `database/factories/AsesmenFactory.php`

### B. Komponen Kontrol & Tampilan (Boundary & Control)
1. **Admin - Daftar & Kelola CPMK (`app/Livewire/Cpmk/Index.php` & `resources/views/livewire/cpmk/index.blade.php`):**
   - Dropdown pilih Mata Kuliah berisi seluruh MK terdaftar.
   - Lencana informasi koordinator dosen dan SKS mata kuliah.
   - Penanda (*banner alert*) "Belum lengkap" jika total bobot asesmen seluruh CPMK aktif pada MK tersebut < 100%.
   - Tabel CPMK dengan sorting (Kode CPMK, Rumusan CPMK), pencarian, badge CPL terkait, bobot per CPMK, serta aksi Ubah dan Hapus.
   - Modal Konfirmasi Hapus bercabang (KF-CPMK-12 & KF-CPMK-20):
     - Tanpa nilai: teks konfirmasi hapus permanen (`forceDelete()`) CPMK beserta asesmen dan Sub-CPMK di bawahnya.
     - Ada nilai: teks konfirmasi soft delete (`delete()`) CPMK beserta asesmen dan Sub-CPMK di bawahnya.
2. **Admin - Tambah CPMK (`app/Livewire/Cpmk/Create.php` & `resources/views/livewire/cpmk/create.blade.php`):**
   - Kartu rincian MK dan total CPMK aktif.
   - Proteksi MK tanpa CPL: menampilkan peringatan "MK ini belum memiliki CPL. Tambahkan CPL pada Kelola Mata Kuliah." dan menonaktifkan simpan (KF-CPMK-05).
   - Dropdown CPL hanya memuat CPL yang dipetakan pada MK tersebut (`mk_cpl`) (KF-CPMK-04).
   - Form tanpa isian kode (kode dibuat otomatis oleh sistem).
   - Baris dinamis teknik asesmen (maksimal 4 baris, teknik unik per CPMK).
   - Validasi bobot tiap asesmen > 0 dan ≤ 100, serta total bobot seluruh CPMK pada MK ≤ 100 (>100 ditolak; <100 diizinkan simpan).
   - Penyimpanan dalam transaksi database atomik (KF-CPMK-07).
3. **Admin - Ubah CPMK (`app/Livewire/Cpmk/Edit.php` & `resources/views/livewire/cpmk/edit.blade.php`):**
   - Kode CPMK dan CPL terkait terkunci *read-only* dengan ikon gembok (KF-CPMK-16).
   - Rumusan dan baris asesmen dapat diubah/ditambah.
   - Asesmen bernilai: teknik terkunci *read-only*, baris tidak dapat dihapus. Jika bobotnya diubah, memicu dialog konfirmasi Ya/Tidak (KF-CPMK-10).
   - Asesmen belum bernilai yang dihapus dari form di-`forceDelete()` secara permanen (KF-CPMK-11).
4. **Dosen Koordinator - Tampilan Hanya-Baca (`app/Livewire/Cpmk/DosenIndex.php` & `resources/views/livewire/cpmk/dosen-index.blade.php`):**
   - Hak akses khusus Dosen yang mengoordinir minimal satu MK (`matakuliah.id_dosen_kordinator`). Dosen non-koordinator, mahasiswa, dan guest ditolak 403.
   - Satu tabel gabungan dari seluruh MK yang dikoordinirnya (hanya CPMK dan asesmen yang belum di-soft delete).
   - Kolom: Mata Kuliah ("kode - nama"), Kode CPMK, Rumusan CPMK, Asesmen dan Bobot (format: "Tugas 20%, UTS 30%, UAS 50%" dengan urutan Tugas, Quiz, UTS, UAS).
   - Tanpa kolom CPL terkait, tanpa total bobot, tanpa penanda "belum lengkap", tanpa kolom aksi atau tombol tulis (KF-CPMK-21).
5. **Navigasi & Routing:**
   - `routes/web.php`: Rute `cpmk.*` untuk Admin (`role:admin`), rute `cpmk.dosen` untuk Dosen (`role:dosen`).
   - `resources/views/layouts/app.blade.php`: Menu sidebar Admin "Kelola CPMK" dan menu Dosen Koordinator "CPMK".

---

## 2. Hasil Pengujian & Kualitas Kode

1. **Pengujian Modul CPMK (`tests/Feature/CpmkTest.php`):**
   - 22 automated feature tests mencakup otorisasi RBAC (Admin, Dosen Koordinator, Dosen Pengampu, Mahasiswa, Guest), penanda belum lengkap, pencarian, validasi CPL, validasi batas bobot, auto-code sequential & limit 9, penguncian edit, dialog konfirmasi ubah bobot bernilai, hapus permanen vs soft delete, dan tabel hanya-baca dosen koordinator.
   - Hasil: **22 passed, 99 assertions**.
2. **Pengujian Seluruh Modul Aplikasi (`php artisan test`):**
   - Seluruh 126 tes pada test suite aplikasi lulus 100% (**126 passed, 594 assertions**).
   - Pengujian dijalankan terisolasi pada database `sim_obe_testing`.
   - **Database development (`sim_obe`) utuh dan TIDAK dilakukan `migrate:refresh` / `migrate:fresh`.**
3. **Format Kode:**
   - Diformat rapi menggunakan Laravel Pint (`vendor/bin/pint --format agent`).

---

## 3. Status Integrasi Antar-Fitur & Ketergantungan (K-9)

1. **Integrasi dengan Fitur 04 (Kelola CPL):**
   - Proteksi hapus CPL terhadap CPMK (`cpl.isDipakai()`) kini telah sepenuhnya aktif karena tabel `cpmk` telah tersedia. CPL yang masih dirujuk CPMK (termasuk yang di-soft delete) tertolak untuk dihapus.
2. **Integrasi dengan Fitur 05 (Kelola Mata Kuliah):**
   - Proteksi hapus MK dan pencabutan CPL terhadap data CPMK (`matakuliah.isDipakai()` & `isCplDipakaiCpmk()`) kini telah sepenuhnya aktif.
3. **Aturan yang Menunggu Fitur Berikutnya:**
   - **Tabel `sub_cpmk` (Fitur 07):** Kaskade penghapusan Sub-CPMK saat CPMK dihapus telah disiapkan menggunakan pengecekan `Schema::hasTable('sub_cpmk')`. Begitu tabel dibuat di Fitur 07, kaskade otomatis berjalan.
   - **Tabel `nilai_asesmen` (Fitur 10):** Logika pemisahan hapus permanen vs soft delete pada CPMK serta penguncian teknik/konfirmasi bobot asesmen bernilai telah siap diimplementasikan dan diuji via tabel simulasi. Saat Fitur 10 selesai secara resmi, pengecekan ini akan aktif terhadap data evaluasi nyata.

---

## 4. Penyesuaian Desain & Validasi Bobot

Sesuai permintaan arahan pengguna:
1. **Judul Halaman (`<h3>`):**
   - Mengubah wadah judul pada `resources/views/layouts/app.blade.php` dari `col-sm-6` menjadi `col-12` (lebar penuh), sehingga teks kepanjangan dan singkatan seperti *"Kelola Capaian Pembelajaran Mata Kuliah (CPMK)"* tampil menyatu dalam satu baris (tidak lagi terpisah/turun baris).
2. **Halaman Tambah CPMK:**
   - Menghapus ikon dekoratif pada bagian *"Asesmen & Bobot Penilaian"* dan tombol aksi.
   - Meratakan kolom isian teknik, bobot, dan tombol hapus secara responsif membentang penuh ke kanan (`w-100` pada tombol hapus).
3. **Halaman Edit CPMK:**
   - Lencana *"Mata Kuliah: kode - nama"* pada *card header* diratakan ke kanan (`ms-auto text-end`), dan teks penekanan tebal (`<strong>`) dihilangkan menjadi normal.
   - Bagian asesmen & bobot penilaian diselaraskan penuh seperti halaman tambah (tanpa ikon, proporsi membentang penuh ke kanan).
4. **Halaman Daftar CPMK (Index):**
   - Menghapus format tebal (`<strong>`) serta ikon pada lencana informasi *Dosen Koordinator* dan *Bobot SKS*.
5. **Validasi Bobot Bilangan Bulat:**
   - Input bobot persentase asesmen (baik di formulir tambah maupun edit) diwajibkan berupa bilangan bulat (integer) rentang 1–100 (`step="1"` pada input HTML, serta validasi regex `^-?\d+$` pada komponen Livewire). Input desimal ditolak dengan pesan: *"Bobot harus bilangan bulat antara 1 sampai 100"*.
6. **Proteksi Input Bobot Negatif (seperti -1):**
   - Menambahkan atribut `min="1"` dan `max="100"` pada elemen input kolom bobot HTML, serta *event handler* `onkeydown` untuk mencegah pengetikan tanda minus (`-`), plus (`+`), eksponen (`e`, `E`), dan titik (`.`).
   - Menambahkan hook reaktif Livewire `updatedAsesmens()` pada komponen `Create.php` dan `Edit.php` yang secara otomatis membersihkan (*clearing*) input jika terdeteksi nilai bertanda minus atau bernilai negatif saat diketik/ditempel (*paste*).
   - Menambahkan automated test untuk memastikan nilai negatif otomatis dibersihkan secara *real-time*.

---

## 5. Filter Mata Kuliah pada Halaman CPMK Dosen Koordinator (`cpmk.dosen`)

Sesuai permintaan arahan pengguna:
1. **Latar Belakang:** Dosen koordinator berpotensi mengoordinir lebih dari satu mata kuliah. Untuk memudahkan peninjauan, ditambahkan filter per mata kuliah layaknya pada antarmuka admin.
2. **Implementasi Komponen & Tampilan (`DosenIndex.php` & `dosen-index.blade.php`):**
   - Menambahkan properti `$selectedMk` dengan sinkronisasi query string `mk`.
   - Menambahkan kartu dropdown *"Pilih Mata Kuliah"* di atas tabel CPMK:
     - Opsi default: *"Semua Mata Kuliah"* (menampilkan seluruh MK yang dikoordinir dosen login).
     - Pilihan per mata kuliah: format `kode_mk - nama_mk (n SKS)`.
     - Lencana bobot: menampilkan informasi `Bobot: n SKS` rata kanan jika suatu mata kuliah dipilih.
   - Tabel CPMK secara otomatis menyaring baris data CPMK sesuai mata kuliah terpilih, serta mereset pagination saat filter diubah.
3. **Pengujian (`tests/Feature/CpmkTest.php`):**
   - Menambahkan automated test untuk memvalidasi dropdown filter mata kuliah pada halaman CPMK dosen (menampilkan semua MK secara default, menyaring per MK terpilih, dan menampilkan badge SKS).
   - Seluruh 128 tes pada test suite aplikasi lulus 100% (**128 passed, 610 assertions**).

---

## 6. Perbaikan Bug Pemilihan Mata Kuliah pada Form Tambah CPMK

### Kendala: Form Tambah CPMK Selalu Kembali ke Mata Kuliah Pertama
- **Masalah & Gejala:**
  Ketika pengguna memilih mata kuliah selain mata kuliah pertama pada dropdown halaman daftar CPMK (misal memilih MK ke-2 atau ke-3) lalu mengklik tombol "Tambah CPMK", formulir tambah CPMK tidak memuat mata kuliah yang dipilih tersebut, melainkan selalu kembali ke mata kuliah pertama di database.
- **Penyebab (Root Cause):**
  1. Tombol "Tambah CPMK" pada `resources/views/livewire/cpmk/index.blade.php` mengirim parameter `kode_mk` (`['kode_mk' => $selectedMk]`), berbeda dengan standar parameter query `mk` (`#[Url(as: 'mk')]`) yang digunakan di halaman daftar CPMK maupun modul Kelola Kelas.
  2. Komponen `App\Livewire\Cpmk\Create` tidak memiliki atribut `#[Url(as: 'mk')]` pada properti `$kode_mk` dan method `mount(?string $kode_mk = null)` tidak membaca query string HTTP (`request()->query()`). Pada rute tanpa parameter path, Livewire tidak mengikat query URL ke argumen `mount()`, sehingga `$this->kode_mk` bernilai `null` dan memicu logika *fallback* `$firstMk = Matakuliah::orderBy('kode_mk')->first()`.
- **Solusi & Implementasi:**
  1. Pada `app/Livewire/Cpmk/Create.php`, menambahkan atribut `#[Url(as: 'mk')]` pada properti `public ?string $kode_mk = null;` serta memperbarui method `mount(?string $mk = null, ?string $kode_mk = null)` agar menangkap parameter URL `mk` atau `kode_mk` secara fleksibel (`$mk ?? $kode_mk ?? (string) request()->query('mk', request()->query('kode_mk', ''))`), persis pola yang diterapkan pada `App\Livewire\Kelas\Create`.
  2. Pada `resources/views/livewire/cpmk/index.blade.php`, menyelaraskan tautan tombol menjadi `route('cpmk.create', ['mk' => $selectedMk])`.
  3. Menambahkan automated feature test di `tests/Feature/CpmkTest.php` untuk memvalidasi bahwa membuka form create dengan query `?mk=MK02` menampilkan data dan CPL mata kuliah kedua, bukan mata kuliah pertama.
- **Hasil Verifikasi:** Seluruh 47 pengujian pada `CpmkTest` lulus (199 assertions) dan seluruh 235 tes aplikasi lulus 100% (1075 assertions).

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 07: Kelola Sub-CPMK)

Tanggal: 19 November 2026  
Tugas: Implementasi Fitur 07 (Kelola Sub-CPMK - Indikator Saja) & Migrasi Tabel `sub_cpmk`  
Status: Selesai (✅)

---

## 1. Ringkasan Implementasi

Pada sesi ini, telah diselesaikan implementasi **Fitur 07: Kelola Sub-CPMK (Indikator Saja)** secara penuh sesuai PRD `docs/fitur/07-kelola-subcpmk.md`, use case `docs/usecase/07-kelola-subcpmk.md`, arsitektur BCE (Boundary-Control-Entity), dan aturan domain `AGENTS.md`.

### A. Skema Basis Data & Entitas (Entity «entity»)
1. **Migrasi `sub_cpmk` (`2026_11_19_000009_create_sub_cpmk_table.php`):**
   - Kolom: `kode_sub_cpmk` VARCHAR(15) PK, `kode_cpmk` VARCHAR(15) FK (merujuk ke `cpmk.kode_cpmk`), `indikator` TEXT, `deleted_at` TIMESTAMP NULL.
   - Tanpa timestamps (`created_at` / `updated_at`).
2. **Model `SubCpmk` (`app/Models/SubCpmk.php`):**
   - Menggunakan trait `SoftDeletes` dan `HasFactory`.
   - Primary key non-incrementing string `kode_sub_cpmk`.
   - Relasi: `cpmk()` (`belongsTo` ke model `Cpmk`).
   - Helper methods:
     - `generateNextKode(string $kodeCpmk): ?string`: Menghasilkan format `Sub-CPMK` + digit CPMK + 1 digit nomor urut (1–9). Menggunakan nomor tertinggi pada baris yang masih ada di tabel (termasuk yang di-soft delete) + 1. Mengembalikan `null` jika nomor urut mencapai 9. Baris yang dihapus permanen kodenya otomatis dipakai ulang.
     - `hasNilai(): bool`: Mengakses status nilai asesmen dari CPMK induknya (`$this->cpmk?->hasNilai()`).
3. **Pembaruan Model `Cpmk` (`app/Models/Cpmk.php`):**
   - Menambahkan relasi `subCpmks(): HasMany` ke `SubCpmk`.
4. **Factory `SubCpmkFactory` (`database/factories/SubCpmkFactory.php`):**
   - Blueprint seeder dummy untuk pengujian otomatis.

### B. Komponen Kontrol (Control «control»)
1. **`app/Livewire/SubCpmk/Index.php`:**
   - Otorisasi ketat: Hanya Dosen yang mengoordinir minimal satu MK yang diizinkan mengakses halaman.
   - Filter dropdown berjenjang:
     - Pilihan MK dibatasi hanya MK yang dikoordinirnya (`matakuliah.id_dosen_kordinator = dosen login`).
     - Pilihan CPMK otomatis terisi CPMK aktif (`deleted_at IS NULL`) dari MK terpilih.
   - Pengurutan tabel, pencarian (kode dan rumusan indikator), dan pagination.
   - Penanganan hapus (`confirmDelete`, `cancelDelete`, `delete`):
     - Memeriksa keterkaitan nilai asesmen pada CPMK induk.
     - Jika tanpa nilai: dihapus permanen (`forceDelete()`).
     - Jika bernilai: di-soft delete (`delete()`).
2. **`app/Livewire/SubCpmk/Create.php`:**
   - Menerima parameter `cpmk` via query string.
   - Memvalidasi kepemilikan MK oleh dosen koordinator login.
   - Validasi form: `indikator` wajib terisi dengan pesan `'Data tidak boleh kosong'` (KF-SUB-05).
   - Penomoran otomatis aman terhadap race condition dan penolakan jika mencapai batas 9 Sub-CPMK.
3. **`app/Livewire/SubCpmk/Edit.php`:**
   - Memvalidasi kepemilikan Sub-CPMK oleh dosen koordinator login.
   - Mengunci `kode_sub_cpmk` sebagai nilai read-only (KF-SUB-14).
   - Validasi dan pembaruan `indikator` dengan pesan `'Data tidak boleh kosong'`.

### C. Tampilan & Antarmuka (Boundary «boundary»)
1. **`resources/views/livewire/sub-cpmk/index.blade.php`:**
   - Judul halaman "Kelola Indikator Sub-CPMK" dan tombol "Tambah Sub-CPMK" polos tanpa ikon (KF-SUB-12).
   - Dropdown pilihan Mata Kuliah dan CPMK (tanpa bobot per keputusan F-9).
   - Tabel: Kolom Kode Sub-CPMK (lencana), Rumusan Indikator, dan Aksi (ubah dan hapus).
   - Dihilangkan: Kolom bobot, bentuk evaluasi, total 100%, dan lencana "Tervalidasi Sesuai" (KF-SUB-12).
   - Teks ringkasan di bawah tabel: `n Indikator` (mis. "2 Indikator").
   - Modal Konfirmasi Hapus bercabang dua varian pesan teks (permanen vs riwayat soft delete) dilengkapi kotak rincian MK, Kode Entitas, dan CPL terkait (KF-SUB-15).
2. **`resources/views/livewire/sub-cpmk/create.blade.php`:**
   - Tautan kembali ke daftar, judul "Tambah Indikator Sub-CPMK Baru", kartu "Formulir Spesifikasi Indikator" berisi hanya textarea rumusan indikator dengan placeholder terstandar. Tombol Batal dan Simpan tanpa ikon (KF-SUB-13).
3. **`resources/views/livewire/sub-cpmk/edit.blade.php`:**
   - Tautan kembali, judul "Edit Indikator Sub-CPMK", kartu "Formulir Pemutakhiran Indikator" dengan field Kode Sub-CPMK terkunci read-only berikon gembok, serta textarea rumusan indikator (KF-SUB-14).
4. **`resources/views/layouts/app.blade.php` & `routes/web.php`:**
   - Mendaftarkan rute `subcpmk.*` di bawah grup middleware `role:dosen`.
   - Mengaktifkan menu sidebar "Kelola Sub-CPMK" untuk Dosen Koordinator.

---

## 2. Hasil Pengujian & Kualitas Kode

1. **Pengujian Modul Sub-CPMK (`tests/Feature/SubCpmkTest.php`):**
   - 22 automated feature tests mencakup otorisasi RBAC (Dosen Koordinator vs Dosen non-koordinator/Admin/Mahasiswa/Guest), filter dropdown MK koordinasi, filter CPMK aktif, form tambah/edit, auto-code sequential & limit 9, daur ulang kode hapus permanen, penahanan kode soft delete, dialog hapus permanen vs soft delete, dan kaskade penghapusan dari CPMK induk.
   - Hasil: **22 passed, 82 assertions**.
2. **Pengujian Seluruh Modul Aplikasi (`php artisan test`):**
   - Seluruh 149 tes pada test suite aplikasi lulus 100% (**149 passed, 679 assertions**).
   - Pengujian dijalankan terisolasi pada database `sim_obe_testing`.
   - **Database development (`sim_obe`) utuh dan TIDAK dilakukan migrasi/reset.**
3. **Format Kode:**
   - Diformat rapi menggunakan Laravel Pint (`vendor/bin/pint --dirty --format agent`).

---

## 3. Status Integrasi Antar-Fitur & Ketergantungan (K-9)

1. **Integrasi dengan Fitur 06 (Kelola CPMK):**
   - Kaskade penghapusan Sub-CPMK saat CPMK induk dihapus (baik jalur forceDelete maupun soft delete) kini telah terhubung dan teruji penuh pada `SubCpmkTest.php`.
2. **Aturan yang Menunggu Fitur Berikutnya:**
   - **Tabel `nilai_asesmen` (Fitur 10):** Jalur penghapusan Sub-CPMK (permanen jika tanpa nilai, soft delete jika bernilai) telah disiapkan dan diuji menggunakan tabel pengujian terisolasi. Saat Fitur 10 selesai secara resmi, logika ini akan otomatis aktif terhadap data nilai evaluasi nyata.

---

## 4. Kendala/Masalah yang Muncul & Solusinya

### Kendala: Galat Basis Data Tabel `sim_obe.sub_cpmk` Belum Dibuat saat Diakses di Browser
- **Masalah:** Saat modul diakses melalui browser pada lingkungan web lokal, muncul galat:
  `SQLSTATE[42S02]: Base table or view not found: 1146 Table 'sim_obe.sub_cpmk' doesn't exist (Connection: mysql, Database: sim_obe, SQL: select count(*) as aggregate from sub_cpmk where kode_cpmk = CPMK011 and deleted_at is null and sub_cpmk.deleted_at is null)`.
  Hal ini terjadi karena sebelumnya migrasi `2026_11_19_000009_create_sub_cpmk_table.php` hanya dieksekusi di basis data pengujian `sim_obe_testing` (sesuai isolasi automated testing), sehingga migrasi untuk tabel `sub_cpmk` berstatus *pending* pada database development (`sim_obe`).
- **Solusi:**
  1. Menjalankan perintah `php artisan migrate` untuk mengeksekusi berkas migrasi pending `2026_11_19_000009_create_sub_cpmk_table.php` ke database `sim_obe`.
  2. Tabel `sub_cpmk` berhasil dibuat tanpa mereset atau menghapus tabel dan data yang sudah ada di database `sim_obe`.
  3. Memverifikasi eksekusi query Eloquent `SubCpmk::count()` pada `sim_obe` berjalan normal dengan hasil 0 (sukses).

---

## 5. Penyesuaian Tampilan (UI)
- **Halaman Tambah & Edit Sub-CPMK:**
  - Menyelaraskan wadah informasi *Mata Kuliah: kode - nama* dan *CPMK: kode* pada *card header* formulir tambah (`create.blade.php`) dan edit (`edit.blade.php`) agar posisinya membentang penuh rata kanan (`ms-auto text-end d-flex flex-wrap justify-content-end align-items-center gap-2`), serta padding badge `px-3 py-2 fw-normal` konsisten dengan standar antarmuka pemutakhiran CPMK.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 08: Kelola Kelas)

Tanggal: 20 November 2026  
Tugas: Implementasi Fitur 08 (Kelola Kelas - Buka Kelas & Tugaskan Dosen) & Migrasi Tabel `kelas`  
Status: Selesai (✅)

---

## 1. Ringkasan Implementasi

Pada sesi ini, telah diselesaikan implementasi **Fitur 08: Kelola Kelas** secara penuh sesuai PRD `docs/fitur/08-kelola-kelas.md`, use case `docs/use case/08-kelola-kelas.md`, arsitektur BCE (Boundary-Control-Entity), arahan pengguna terkait tampilan (tanpa SKS pada dropdown, dosen pengampu hanya nama tanpa NIP di tabel), serta aturan domain `AGENTS.md`.

### A. Skema Basis Data & Entitas (Entity «entity»)
1. **Migrasi `kelas` (`2026_11_20_000010_create_kelas_table.php`):**
   - Kolom: `id_kelas` INT AUTO_INCREMENT PK, `kode_mk` VARCHAR(15) FK (merujuk ke `matakuliah.kode_mk`), `id_dosen` INT UNSIGNED FK (merujuk ke `dosen.id_dosen`), `nama_kls` VARCHAR(15), `ruangan` VARCHAR(15) NULL, `hari` VARCHAR(50), `jam_mulai` DATETIME, `jam_selesai` DATETIME.
   - Tanpa timestamps (`created_at` / `updated_at`), tanpa `deleted_at`, tanpa kuota.
2. **Model `Kelas` (`app/Models/Kelas.php`):**
   - Relasi: `matakuliah(): BelongsTo` dan `dosenPengampu(): BelongsTo`.
   - Helper methods & accessors:
     - `cekBentrokJadwal(int $idDosen, string $hari, string $jamMulai, string $jamSelesai, ?int $exceptKelasId = null): bool`: Memeriksa bentrok jadwal mengajar dosen pada hari yang sama dan jam yang beririsan ($S_1 < E_2 \text{ AND } S_2 < E_1$). Jam berurutan (selesai = mulai) tidak bentrok.
     - `isDipakai(): bool`: Memeriksa keterkaitan data KRS pada tabel `kuliah` secara aman.
     - `jam_mulai_format`, `jam_selesai_format`: Memformat waktu 24 jam `HH:mm`.
     - `jam_kuliah_text`: Format `HH:mm - HH:mm WIB`.
     - `jadwal_lengkap`: Format `Hari, HH:mm - HH:mm WIB (Ruangan)`.
3. **Pembaruan Model `Matakuliah` & `Dosen`:**
   - Menambahkan relasi `kelas(): HasMany` pada `Matakuliah.php` dan `Dosen.php`.
4. **Factory `KelasFactory` (`database/factories/KelasFactory.php`):**
   - Blueprint seeder dummy untuk pengujian otomatis.

### B. Komponen Kontrol (Control «control»)
1. **`app/Livewire/Kelas/Index.php`:**
   - Otorisasi ketat Admin (`role:admin`).
   - Dropdown pilih Mata Kuliah (hanya menampilkan `{kode_mk} - {nama_mk}`, tanpa SKS sesuai arahan pengguna).
   - Penanganan keadaan sebelum MK dipilih (tabel kosong bertuliskan *"Pilih mata kuliah terlebih dahulu"*, tombol Tambah Kelas nonaktif).
   - Setelah MK dipilih: menampilkan lencana Koordinator MK, tombol Tambah Kelas aktif polos tanpa ikon.
   - Sorting tabel (nama kelas, dosen pengampu, ruangan, hari Senin-Sabtu, jam kuliah), live search, dan pagination Bootstrap.
   - Penanganan dialog konfirmasi hapus: memeriksa keterkaitan ke tabel `kuliah`. Jika ada data KRS, ditolak dengan flash alert; jika tidak ada, dihapus permanen (`delete()`).
2. **`app/Livewire/Kelas/Create.php`:**
   - Menerima parameter `mk` via query string. Mata kuliah terkunci dan tidak dapat diubah.
   - Validasi form:
     - Isian wajib (`nama_kls`, `id_dosen`, `hari`, `jam_mulai`, `jam_selesai`) dengan pesan `'Data tidak boleh kosong'`.
     - Maksimal 15 karakter untuk `nama_kls` dan `ruangan` dengan pesan `'Maksimal 15 karakter.'`.
     - Validasi jam: `jam_selesai` harus lebih besar dari `jam_mulai`.
     - Keunikan `nama_kls` per mata kuliah (case-insensitive & trim whitespace).
     - Validasi bentrok jadwal mengajar dosen (`cekBentrokJadwal`) dengan pesan `'Dosen sudah mengampu kelas lain pada hari dan jam yang beririsan.'`.
     - Dosen nonaktif tetap dapat dipilih sebagai pengampu.
   - Transaksi penyimpanan ke tabel `kelas` dan pengalihan ke daftar kelas dengan flash message sukses.
3. **`app/Livewire/Kelas/Edit.php`:**
   - Mengambil data kelas berdasarkan ID; mata kuliah induk berstatus read-only (terkunci).
   - Isian terisi lengkap; dosen pengampu boleh diganti kapan saja.
   - Validasi pembaruan dengan pengecualian ID kelas saat ini (pada keunikan nama dan bentrok jadwal).
   - Tombol simpan berlabel **Simpan** (sesuai KF-KLS-13).

### C. Tampilan & Antarmuka (Boundary «boundary»)
1. **`resources/views/livewire/kelas/index.blade.php`:**
   - Dropdown Mata Kuliah bersih tanpa bobot SKS.
   - Kolom Dosen Pengampu menampilkan nama dosen saja tanpa NIP.
   - Kolom Ruangan kosong menampilkan `"-"`.
   - Dialog konfirmasi hapus modal menampilkan kotak rincian jadwal dan tombol Batal/Hapus tanpa ikon.
2. **`resources/views/livewire/kelas/create.blade.php`:**
   - Tautan kembali ke daftar kelas di bawah header, kartu header MK, 6 field formulir, tombol Batal dan Simpan tanpa ikon.
3. **`resources/views/livewire/kelas/edit.blade.php`:**
   - Tautan kembali, kartu MK induk read-only, formulir pemutakhiran kelas, tombol Batal dan Simpan tanpa ikon.
4. **`resources/views/layouts/app.blade.php` & `routes/web.php`:**
   - Mendaftarkan rute `kelas.*` di bawah middleware `['auth', 'role:admin']`.
   - Mengaktifkan menu sidebar Admin "Kelola Kelas".

---

## 2. Hasil Pengujian & Kualitas Kode

1. **Pengujian Modul Kelas (`tests/Feature/KelasTest.php`):**
   - 25 automated feature tests mencakup otorisasi RBAC (Admin vs Dosen/Mahasiswa/Guest), tampilan dropdown tanpa SKS, kolom dosen hanya nama tanpa NIP, pencarian, pengurutan, validasi form buka kelas, validasi jam selesai > jam mulai, keunikan nama per MK, bentrok jadwal vs jam berurutan, dosen nonaktif, update data, modal konfirmasi hapus, hapus permanen vs penolakan KRS, dan pengujian integrasi (Dosen, Matakuliah, isDosenPengampu).
   - Hasil: **25 passed, 110 assertions**.
2. **Pengujian Seluruh Modul Aplikasi (`php artisan test`):**
   - Seluruh 175 tes pada test suite aplikasi lulus 100% (**175 passed, 802 assertions**).
   - Pengujian dijalankan terisolasi pada database `sim_obe_testing`.
   - **Database development (`sim_obe`) utuh dan TIDAK dilakukan migrasi/reset.**
3. **Format Kode:**
   - Diformat rapi menggunakan Laravel Pint (`vendor/bin/pint --dirty --format agent`).

---

## 3. Status Integrasi Antar-Fitur & Ketergantungan (K-9)

1. **Integrasi dengan Fitur 02 (Kelola Dosen):**
   - Proteksi penonaktifan akun dosen saat memiliki riwayat mengajar kelas (`dosen.hasRiwayatTugas()`) kini telah sepenuhnya aktif karena tabel `kelas` telah resmi tersedia.
2. **Integrasi dengan Fitur 05 (Kelola Mata Kuliah):**
   - Proteksi penghapusan mata kuliah jika kelas perkuliahannya sudah dibuka (`matakuliah.isDipakai()`) kini telah sepenuhnya aktif.
3. **Integrasi dengan Fitur 00 (Autentikasi & RBAC):**
   - Logika peran dosen pengampu (`pengguna.isDosenPengampu()`) kini aktif mendeteksi penugasan kelas pada tabel `kelas`.
4. **Aturan yang Menunggu Fitur Berikutnya:**
   - **Tabel `kuliah` (Fitur 09 - KRS):** Pengecekan proteksi hapus kelas yang sudah memiliki peserta KRS (`kelas.isDipakai()`) telah disiapkan menggunakan pengecekan aman `Schema::hasTable('kuliah')`. Begitu tabel `kuliah` dibuat di Fitur 09, aturan ini otomatis aktif terhadap data KRS nyata.

---

## 4. Kendala/Masalah yang Muncul & Solusinya

### Kendala: Galat Basis Data Tabel `sim_obe.kelas` Belum Dibuat saat Diakses di Browser
- **Masalah:** Saat modul diakses melalui browser pada lingkungan web lokal, muncul galat:
  `SQLSTATE[42S02]: Base table or view not found: 1146 Table 'sim_obe.kelas' doesn't exist (Connection: mysql, Host: 127.0.0.1, Port: 3306, Database: sim_obe, SQL: select count(*) as aggregate from kelas where kode_mk = MK01)`.
  Hal ini terjadi karena sebelumnya migrasi `2026_11_20_000010_create_kelas_table.php` hanya dieksekusi di basis data pengujian `sim_obe_testing` (sesuai isolasi automated testing), sehingga migrasi untuk tabel `kelas` berstatus *pending* pada database development (`sim_obe`).
- **Solusi:**
  1. Menjalankan perintah `php artisan migrate` untuk mengeksekusi berkas migrasi pending `2026_11_20_000010_create_kelas_table.php` ke database `sim_obe`.
  2. Tabel `kelas` berhasil dibuat tanpa mereset atau menghapus tabel dan data yang sudah ada di database `sim_obe`.
  3. Memverifikasi eksekusi query Eloquent `Kelas::count()` pada `sim_obe` berjalan normal dengan hasil 0 (sukses).

---

## 5. Penyesuaian Tampilan (UI)
- **Tombol Aksi Ubah & Hapus di Tabel:**
  - Mengubah tombol aksi dari link teks menjadi tombol outline berbingkai kotak (`btn btn-sm btn-outline-primary` dengan ikon pensil, dan `btn btn-sm btn-outline-danger` dengan ikon tempat sampah), persis selaras dengan antarmuka CPMK.
- **Dialog Konfirmasi Hapus Modal:**
  - Menyelaraskan struktur dialog modal hapus persis seperti modul CPMK: kartu modal terpusat (`modal-body p-4 text-center`), ikon lingkaran tempat sampah merah di bagian atas (`rounded-circle bg-danger-subtle text-danger p-3 mb-3`), kotak rincian jadwal kelas dengan border rapi, serta tombol Batal (`btn btn-light border px-4`) dan Hapus (`btn btn-danger px-4`) di tengah.
- **Pemilihan Otomatis Mata Kuliah Pertama (Opsi A - Konsisten dengan CPMK):**
  - Menambahkan inisialisasi `$firstMk = Matakuliah::orderBy('kode_mk')->first()` pada method `mount()` komponen `Kelas/Index.php` jika belum ada mata kuliah yang dipilih.
  - Setiap kali Admin berpindah menu atau kembali ke halaman Kelola Kelas, sistem otomatis langsung menampilkan mata kuliah pertama tanpa harus memilih ulang secara manual dari awal.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 09: Kelola Peserta Kelas)

Tanggal: 23 November 2026 (Diperbarui: 24 November 2026)  
Tugas: Implementasi Fitur 09 (Kelola Peserta Kelas - Pengganti KRS) & Migrasi Tabel `kuliah`  
Status: Selesai (✅)

---

## 1. Ringkasan Implementasi

Pada sesi ini, telah diselesaikan implementasi **Fitur 09: Kelola Peserta Kelas** secara penuh sesuai PRD `docs/fitur/09-kelola-peserta-kelas.md`, use case `docs/use case/09-kelola-peseta-kelas.md`, arsitektur BCE (Boundary-Control-Entity), dan aturan domain `AGENTS.md`.

### A. Skema Basis Data & Entitas (Entity «entity»)
1. **Migrasi `kuliah` (`2026_11_23_000011_create_kuliah_table.php`):**
   - Kolom: `id_kuliah` INT AUTO_INCREMENT PK, `id_kelas` INT UNSIGNED FK (merujuk ke `kelas.id_kelas`), `id_mhs` INT UNSIGNED FK (merujuk ke `mahasiswa.id_mhs`), `semester` VARCHAR(20) (sesuai Revisi - 7), `status_krs` VARCHAR(15) default `'submitted'`.
   - Tanpa timestamps (`created_at` / `updated_at`), tanpa `deleted_at`.
2. **Model `Kuliah` (`app/Models/Kuliah.php`):**
   - Relasi: `kelas(): BelongsTo` dan `mahasiswa(): BelongsTo`.
   - Scopes: `scopeSubmitted()` dan `scopeDibatalkan()`.
   - Helper methods:
     - `hasNilai(): bool`: Memeriksa apakah baris perkuliahan telah memiliki data evaluasi di `nilai_asesmen` secara aman menggunakan `Schema::hasTable`.
     - `findByMahasiswaAndKelas(int $idMhs, int $idKelas): ?Kuliah`: Pencarian baris entitas peserta kelas.
3. **Pembaruan Model `Kelas` & `Mahasiswa`:**
   - Menambahkan relasi `kuliah(): HasMany` dan `pesertaSubmitted(): HasMany` pada `Kelas.php`.
   - Menambahkan relasi `kuliah(): HasMany` pada `Mahasiswa.php`.
4. **Factory `KuliahFactory` (`database/factories/KuliahFactory.php`):**
   - Blueprint seeder dummy untuk pengujian otomatis.

### B. Komponen Kontrol (Control «control»)
1. **`app/Livewire/PesertaKelas/Index.php`:**
   - Otorisasi ketat Dosen Pengampu: Dosen hanya dapat mengelola kelas miliknya (`kelas.id_dosen = auth()->user()->dosen->id_dosen`). Admin, Mahasiswa, dan Guest ditolak di sisi server.
   - Dropdown pilih kelas yang diampu: format `{kode_mk} - {nama_kls} ({nama_mk})` dengan auto-select kelas pertama jika belum dipilih.
   - Filter daftar peserta: hanya menampilkan baris berstatus `submitted` (KF-PESERTA-09). Baris `dibatalkan` disembunyikan.
   - Sorting tabel (NIM, Nama Mahasiswa, Semester), live search pencarian (NIM / Nama), dan pagination Bootstrap.
   - Aksi hapus peserta bercabang (KF-PESERTA-08):
     - Tanpa nilai di `nilai_asesmen`: dihapus permanen (`delete()`) dengan flash alert `'Data berhasil dihapus permanen'`.
     - Sudah bernilai: status diubah menjadi `'dibatalkan'` (nilai tetap utuh tersimpan) dengan flash alert `'Peserta memiliki nilai, status diubah menjadi dibatalkan'`.
2. **`app/Livewire/PesertaKelas/Create.php`:**
   - Parameter `kelas` terkunci pada query string dan divalidasi kepemilikannya oleh dosen yang login.
   - Isian semester otomatis terisi dengan semester terakhir yang pernah diketik dosen (KF-PESERTA-03 (e)).
   - Parsing daftar NIM: mendukung pemisah baris baru (Enter) maupun tanda koma (`,`), spasi di sekitar NIM diabaikan, tanpa batas jumlah NIM (KF-PESERTA-02).
   - Validasi semester baku (KF-PESERTA-03):
     - Format: `TTTT/TTTT Ganjil` atau `TTTT/TTTT Genap` (case-insensitive, disimpan Title Case).
     - Tahun akhir = tahun awal + 1.
     - Tahun awal harus berada dalam rentang tahun berjalan server $\pm 1$.
   - Validasi atomik kolektif (KF-PESERTA-05):
     - Deteksi data kosong (`'Data tidak boleh kosong'`).
     - Deteksi NIM ganda di dalam textarea input (`'NIM ganda dalam daftar: [daftar NIM]'`).
     - Deteksi NIM tidak terdaftar di database `mahasiswa` (`'NIM tidak ditemukan: [daftar NIM]'`).
     - Deteksi akun mahasiswa nonaktif (`'Akun mahasiswa nonaktif: [daftar NIM]'`).
     - Deteksi NIM yang sudah aktif terdaftar di kelas ini (`'NIM sudah terdaftar di kelas ini: [daftar NIM]'`).
     - Deteksi NIM yang sudah aktif terdaftar di kelas lain pada mata kuliah yang sama (`'NIM sudah terdaftar pada kelas lain di mata kuliah ini: [daftar NIM]'`).
     - Jika ada salah satu NIM bermasalah, seluruh penyimpanan dibatalkan (0 baris tersimpan).
   - Logika Daftar Ulang (KF-PESERTA-07): NIM yang sebelumnya berstatus `dibatalkan` pada kelas yang sama tidak membuat baris baru, melainkan diaktifkan kembali menjadi `submitted` dan semesternya diperbarui.
   - Transaksi penyimpanan atomik (`DB::transaction`) dan pengalihan ke daftar peserta dengan flash alert `'Data berhasil disimpan'`.

### C. Tampilan & Antarmuka (Boundary «boundary»)
1. **`resources/views/livewire/peserta-kelas/index.blade.php`:**
   - Header aksi "Tambah Peserta", dropdown pemilihan kelas diampu dengan kartu informasi jadwal dan ruangan.
   - Toolbar entries dan pencarian NIM / Nama.
   - Tabel peserta dengan kolom: NIM, Nama Mahasiswa, Semester, dan tombol Hapus outline berikon tempat sampah.
   - Dialog konfirmasi modal hapus terpusat dengan teks persis PRD: `'Yakin ingin menghapus peserta ini dari kelas?'`.
2. **`resources/views/livewire/peserta-kelas/create.blade.php`:**
   - Tautan kembali ke daftar peserta di bawah header.
   - Header kartu informasi mata kuliah dan kelas yang sedang ditambahkan.
   - Textarea daftar NIM dengan petunjuk pemisah koma/enter dan input semester ber-placeholder format baku.
   - Tombol Batal dan Simpan.
3. **`resources/views/layouts/app.blade.php` & `routes/web.php`:**
   - Mendaftarkan rute `peserta-kelas.index` dan `peserta-kelas.create` di bawah middleware `['auth', 'role:dosen']`.
   - Menambahkan menu sidebar "Kelola Peserta Kelas" otomatis untuk Dosen Pengampu.
   - Menghapus menu "Ambil Kelas (KRS)" pada Mahasiswa sesuai aturan KF-PESERTA-12.

---

## 2. Hasil Pengujian & Kualitas Kode

1. **Pengujian Modul Kelola Peserta Kelas (`tests/Feature/PesertaKelasTest.php`):**
   - 22 automated feature tests mencakup otorisasi RBAC (Dosen Pengampu vs Dosen lain/Admin/Mahasiswa/Guest), filter kelas diampu, form tambah, format semester baku & rentang tahun $\pm 1$, normalisasi huruf besar-kecil, validasi atomik kolektif (NIM ganda, NIM tidak ditemukan, akun nonaktif, NIM sudah terdaftar di kelas ini, NIM sudah terdaftar di kelas lain pada MK yang sama), simpan atomik multi-NIM pemisah koma/enter, logika daftar ulang re-aktivasi status `dibatalkan`, dialog konfirmasi hapus, hapus permanen vs `dibatalkan` saat bernilai, dan integrasi K-9 (Mahasiswa & Kelas).
   - Hasil: **22 passed, 87 assertions**.
2. **Pengujian Seluruh Modul Aplikasi (`php artisan test`):**
   - Seluruh 198 tes pada test suite aplikasi lulus 100% (**198 passed, 892 assertions**).
   - Pengujian dijalankan terisolasi pada database `sim_obe_testing`.
   - **Database development (`sim_obe`) utuh dan TIDAK dilakukan migrasi refresh/reset.**
3. **Migrasi Database Development:**
   - Mengeksekusi `php artisan migrate` (hanya menjalankan migrasi baru `create_kuliah_table`) ke database development `sim_obe`.
4. **Format Kode:**
   - Diformat rapi menggunakan Laravel Pint (`vendor/bin/pint --dirty --format agent`).

---

## 3. Status Integrasi Antar-Fitur & Ketergantungan (K-9)

1. **Integrasi dengan Fitur 01 (Kelola Mahasiswa):**
   - Pengecekan riwayat kuliah pada `Mahasiswa::hasRiwayatKuliah()` dan `Mahasiswa::getJumlahKrs()` kini telah aktif penuh secara nyata terhadap tabel `kuliah`. Mahasiswa yang sudah terdaftar sebagai peserta kelas otomatis tertahan saat akan dihapus (akun dinonaktifkan/soft-delete, bukan hapus permanen).
2. **Integrasi dengan Fitur 08 (Kelola Kelas):**
   - Proteksi penghapusan kelas yang sudah memiliki peserta KRS (`Kelas::isDipakai()`) kini telah aktif penuh secara nyata terhadap tabel `kuliah`. Kelas yang sudah memiliki peserta ditolak dihapus dengan alert peringatan.
3. **Integrasi dengan Fitur 10 (Input Nilai Evaluasi):**
   - Tabel `kuliah` dengan kolom `id_kuliah` dan `status_krs = 'submitted'` kini telah tersedia untuk menjadi sumber peserta dan foreign key pada modul Input Nilai Evaluasi (Fitur 10).
   - Aturan validasi satu kelas per mata kuliah menjamin setiap mahasiswa hanya memiliki satu rekam perkuliahan aktif per mata kuliah, mencegah ambiguitas nilai evaluasi pada Fitur 10.

---

## 4. Pembaruan Validasi Tambahan: Pembatasan 1 Mahasiswa per Mata Kuliah

Tanggal: 24 November 2026  
Penyesuaian: Menambahkan aturan validasi atomik bahwa mahasiswa hanya dapat terdaftar pada 1 kelas aktif per mata kuliah.

1. **Aturan Baru:**
   - Saat Dosen Pengampu mendaftarkan NIM ke kelas, sistem memeriksa apakah NIM tersebut sudah berstatus `submitted` di kelas lain yang memiliki `kode_mk` yang sama.
   - Jika ditemukan, seluruh simpan dibatalkan dan menampilkan pesan error baku:
     `'NIM sudah terdaftar pada kelas lain di mata kuliah ini: [daftar NIM]'`.
2. **Pembaruan Komponen & Pengujian:**
   - Ditambahkan pada `App\Livewire\PesertaKelas\Create.php`.
   - Ditambahkan pengujian automated test pada `tests/Feature/PesertaKelasTest.php` (`validasi atomik menolak jika mahasiswa sudah terdaftar aktif di kelas lain pada mata kuliah yang sama`).
   - Hasil pengujian: Modul Peserta Kelas lulus **22 passed, 87 assertions**; Seluruh suite aplikasi lulus **198 passed, 892 assertions**.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 10: Input Nilai Evaluasi)

Tanggal: 24 November 2026  
Status: Selesai diimplementasikan dan diverifikasi penuh  
Arsitektur: **BCE (Boundary-Control-Entity)**

---

## 1. Komponen yang Dibuat & Dimodifikasi

### A. Entity (`«entity»`)
1. **Migrasi `2026_11_24_000012_create_nilai_asesmen_table.php`:**
   - Tabel `nilai_asesmen`:
     - `id_nilai` (INT AUTO_INCREMENT PK)
     - `id_asesmen` (INT UNSIGNED FK -> `asesmen.id_asesmen`)
     - `id_kuliah` (INT UNSIGNED FK -> `kuliah.id_kuliah`)
     - `nilai_angka` (FLOAT(10,2))
     - `UNIQUE(id_asesmen, id_kuliah)`
     - Tanpa `timestamps` dan tanpa `deleted_at` sesuai ERD V8.
   - Telah dieksekusi ke database development `sim_obe` via `php artisan migrate`.
2. **Model `App\Models\NilaiAsesmen`:**
   - Mengatur relasi `belongsTo` ke `Asesmen` dan `Kuliah`.
   - Casting `nilai_angka` ke `float`.
3. **Factory `database/factories/NilaiAsesmenFactory.php`:**
   - Menyediakan data dummy untuk pengujian otomatis.
4. **Pembaruan Model Terkait:**
   - `App\Models\Kuliah`: Menambahkan relasi `nilaiAsesmens(): HasMany`.
   - `App\Models\Asesmen`: Menambahkan relasi `nilaiAsesmens(): HasMany`.

### B. Control (`«control»`)
1. **`App\Livewire\Nilai\Index`:**
   - Otorisasi ketat Dosen Pengampu (`kelas.id_dosen` = dosen login).
   - Penegakan aturan **MA-01**: Menghitung total bobot asesmen aktif pada seluruh CPMK aktif per mata kuliah. Kelas dengan total bobot = 100 masuk kategori *eligible*, sedangkan total < 100 tersembunyi sepenuhnya dari dropdown pilihan kelas.
   - Penegakan aturan **KN-16**: Menampilkan banner peringatan kuning berisi daftar kelas dan mata kuliah yang belum dapat diinput karena total bobot belum 100. Halaman tetap dapat diakses meskipun semua kelas tersembunyi.
   - Dropdown CPMK (KF-NILAI-04, KN-15): Hanya menampilkan CPMK aktif yang memiliki minimal 1 teknik asesmen aktif.
   - Query grid peserta kelas (KF-NILAI-05, KN-03): Hanya memuat mahasiswa berstatus `submitted`, terurut NIM menaik (*ascending*), dengan *pagination* ("Show N entries" & pagination links).
   - Deteksi tombol "Input Nilai": Tombol aktif jika masih ada sel nilai yang belum terisi pada kelas & CPMK terpilih; tombol tersembunyi jika seluruh mahasiswa telah terisi nilai penuh (selaras desain `10-input-nilai-daftar-sebagian.png`).
2. **`App\Livewire\Nilai\Input`:**
   - Validasi otorisasi dosen pengampu, aturan MA-01 (total bobot = 100), dan validasi keberadaan asesmen pada CPMK.
   - Form input grid seluruh mahasiswa kelas dalam 1 layar tanpa *paging* (KF-NILAI-16).
   - Sel yang sudah memiliki nilai di database otomatis ditampilkan terkunci (*disabled*) dan nilainya tidak dapat diubah di jalur ini (KF-NILAI-07, KN-12).
   - Simpan atomik (KF-NILAI-14): Validasi nilai angka rentang 0–100. Jika salah satu sel tidak valid (bukan angka atau di luar rentang), seluruh penyimpanan dibatalkan dan memicu pesan error `'format nilai salah'`.
   - Mendukung *partial save* (KF-NILAI-09): Sel yang dibiarkan kosong tidak disimpan ke database (tidak membuat baris `nilai_asesmen`, bukan bernilai 0).
3. **`App\Livewire\Nilai\Edit`:**
   - Form pengeditan nilai per mahasiswa untuk seluruh asesmen pada CPMK terpilih (KF-NILAI-17).
   - Informasi Nama Mahasiswa (`nama_mhs`) dan NIM ditampilkan secara *readonly*.
   - Aturan khusus KF-NILAI-08 & KN-13:
     - Sel yang sebelumnya kosong diperbolehkan untuk diisi nilai baru (0–100).
     - Sel yang sudah memiliki nilai diperbolehkan diubah ke nilai valid lain.
     - Mengosongkan sel yang sudah bernilai ditolak secara tegas dengan pesan error `'Nilai tidak boleh dikosongkan'`.

### C. Boundary (`«boundary»`)
1. `resources/views/livewire/nilai/index.blade.php`: Halaman utama daftar & grid nilai, filter kelas & CPMK, peringatan KN-16, tombol aksi "Input Nilai" dan "Edit Nilai" per baris.
2. `resources/views/livewire/nilai/input.blade.php`: Form grid input nilai massal tanpa paging, sel disabled untuk nilai lama, tombol Batal & Simpan.
3. `resources/views/livewire/nilai/edit.blade.php`: Form edit nilai satu mahasiswa per asesmen aktif, kartu responsif Bootstrap 5.3.8 & AdminLTE 4.

### D. Routing & Navigasi
1. `routes/web.php`: Mendaftarkan route grup `nilai.*` (`index`, `input`, `edit`) di bawah middleware `role:dosen`.
2. `resources/views/layouts/app.blade.php`: Menghubungkan menu navigasi sidebar "Input Nilai Evaluasi Mahasiswa" ke `route('nilai.index')` dengan *state active* otomatis.

---

## 2. Pengujian & Verifikasi

1. **Automated Feature Tests (`tests/Feature/NilaiTest.php`):**
   - 15 skenario pengujian spesifik untuk Fitur 10 mencakup otorisasi RBAC, filter MA-01, peringatan KN-16, dropdown CPMK, sorting NIM, validasi atomik 0–100, penolakan pengosongan nilai pada edit, penguncian sel input massal, dan deteksi `hasNilai()` pada model.
   - Hasil: **15 passed, 72 assertions**.
2. **Pengujian Regresi Menyeluruh (Full Test Suite):**
   - Menghubungkan simulasi pengujian pada modul sebelumnya (CPMK, Sub-CPMK, Peserta Kelas) langsung ke tabel `nilai_asesmen` yang kini nyata di `sim_obe_testing`.
   - Menghilangkan DDL `Schema::create` sementara di dalam tes yang sebelumnya menyebabkan *implicit transaction commit*.
   - Hasil eksekusi `vendor/bin/pest`: **213 passed, 964 assertions** (100% lulus tanpa kegagalan).
3. **Format Kode (Code Style):**
   - Menjalankan `vendor/bin/pint --dirty --format agent` dengan hasil seluruh file lolos pemformatan standar Laravel Pint.

## 3. Penyesuaian Tampilan (UI) Fitur 10 Berdasarkan Feedback

Tanggal: 24 November 2026

1. **Halaman Daftar Input Nilai (`Index`):**
   - **Kondisi Data Kosong:** Menambahkan pengecekan `$hasAnyNilai`. Ketika kelas & CPMK terpilih belum memiliki data nilai sama sekali, kolom header `Aksi` dan tombol `Edit Nilai` di setiap baris disembunyikan (selaras desain Figma awal `10-input-nilai-daftar.png`).
   - **Kondisi Sudah Ada Nilai:** Ketika sudah ada minimal satu nilai yang terisi, kolom `Aksi` dan tombol `Edit Nilai` otomatis dimunculkan (selaras dengan `10-input-nilai-daftar-sebagian.png`).
   - **Penyederhanaan Tampilan Angka Asesmen:** Menghapus kotak pembungkus (*badge border*) pada sel nilai asesmen (Tugas, Quiz, UTS, UAS), sehingga nilai angka ditampilkan bersih sebagai teks biasa rata tengah di dalam tabel.

2. **Halaman Edit Nilai Mahasiswa (`Edit`):**
   - Menghapus pembatasan `max-width: 600px;` pada kartu form, sehingga form kini melebar penuh (*full-width*) ke sisi kanan kontainer layout.

3. **Hasil Pengujian & Verifikasi:**
   - Menambahkan pengujian di `tests/Feature/NilaiTest.php` untuk memastikan sembunyi/munculnya kolom aksi secara dinamis serta verifikasi ketiadaan badge border.
   - Hasil pengujian spesifik `NilaiTest`: **16 passed, 77 assertions**.
   - Hasil pengujian seluruh suite (`vendor/bin/pest`): **214 passed, 969 assertions** (100% passed).
   - Format kode lolos `vendor/bin/pint --dirty --format agent`.
---

*Catatan: Seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan (Fitur 11: Rapor OBE)

Tanggal: 24 November 2026  
Status: Selesai diimplementasikan dan diverifikasi penuh  
Arsitektur: **BCE (Boundary-Control-Entity)**

---

## 1. Komponen yang Dibuat & Dimodifikasi

### A. Entity (`«entity»`)
1. **Model Terkait yang Digunakan:**
   - `App\Models\Mahasiswa` & `App\Models\Pengguna`: Memetakan akun mahasiswa login (`id_pengguna` -> `id_mhs`, NIM, Nama).
   - `App\Models\Kuliah` & `App\Models\Kelas`: Mengakses perkuliahan dan kelas yang diikuti mahasiswa.
   - `App\Models\Matakuliah`: Label baris pada matriks capaian (`nama_mk`, `kode_mk`).
   - `App\Models\Cpmk`: Pemetaan CPMK ke CPL (`kode_cpl`) dan MK (`kode_mk`), mencakup baris soft-delete (`withTrashed()`).
   - `App\Models\Asesmen`: Bobot asesmen (`bobot_persentase`) sebagai skor maksimal, mencakup baris soft-delete (`withTrashed()`).
   - `App\Models\NilaiAsesmen`: Nilai angka evaluasi mahasiswa (0–100) per asesmen per kuliah.
   - `App\Models\Cpl`: Label kolom matriks (`kode_cpl`, `deskripsi_cpl`).
2. **Karakteristik Skema Basis Data:**
   - Tidak ada migrasi atau tabel baru (KF-RPR-11). Fitur ini sepenuhnya bersifat baca-saja (*read-only*) dari skema basis data ERD V8 yang telah ada.

### B. Control (`«control»`)
1. **`App\Livewire\RaporObe\Index`:**
   - **Otorisasi RBAC (KF-RPR-01, KF-RPR-02):** Memastikan hanya aktor role `mahasiswa` yang dapat mengakses. Data yang diakses terkunci murni pada `id_mhs` dari akun login pengguna, mencegah manipulasi data mahasiswa lain.
   - **Kondisi Tanpa Nilai (KF-RPR-04):** Mendeteksi apakah mahasiswa telah memiliki riwayat nilai pada tabel `nilai_asesmen`. Jika kosong, langsung mengembalikan state data nilai belum tersedia tanpa merender matriks dan grafik.
   - **Filter MK Mengulang (KF-RPR-12):** Jika mahasiswa mengambil mata kuliah yang sama lebih dari satu kali, sistem secara otomatis hanya memperhitungkan baris `kuliah` dengan `id_kuliah` terbesar (terbaru) yang memiliki nilai asesmen. Kuliah lama diabaikan dari pembilang dan penyebut.
   - **Penanganan Soft Delete (KF-RPR-13):** Membaca baris CPMK dan Asesmen yang berstatus soft-deleted (`withTrashed()`) agar riwayat capaian mahasiswa tetap valid dan utuh.
   - **Penerapan Rumus Capaian OBE (APTIKOM Tabel L hlm. 78–79, Revisi 23–26):**
     - Skor asesmen: $\text{nilai\_angka} \times \text{bobot\_persentase} / 100$. Skor maksimal = $\text{bobot\_persentase}$.
     - Asesmen yang belum dinilai dilewati dari pembilang dan penyebut (KF-RPR-06), tidak dihitung sebagai 0 agar tidak menurunkan capaian secara prematur.
     - Capaian CPL per MK: $\Sigma \text{skor dinilai} / \Sigma \text{bobot dinilai} \times 100\%$ (KF-RPR-07). Format tampilan 1 desimal dengan koma (mis. `"84,0%"`), sel tanpa CPMK terisi `"-"`.
     - Capaian CPL Gabungan Lintas MK: $\Sigma \text{skor seluruh MK} / \Sigma \text{bobot maksimal dinilai seluruh MK} \times 100\%$ (KF-RPR-08). **Bukan** rata-rata dari persentase per MK.
   - **Penanda Capaian Sementara (KF-RPR-15):** Menandai sel matriks dan baris gabungan dengan simbol `*` jika terdapat asesmen penyusun yang belum dinilai pada perkuliahan yang dihitung.
   - **Geometri Grafik Radar SVG (KF-RPR-10):** Menghitung koordinat sudut poligon konsentris (level 20, 40, 60, 80, 100), sumbu radial tiap CPL, penempatan label teks, dan poligon data capaian gabungan mahasiswa secara presisi.

### C. Boundary (`«boundary»`)
1. **`resources/views/livewire/rapor-obe/index.blade.php`:**
   - **Header Identitas Mahasiswa (KF-RPR-14):** Menampilkan nama lengkap dan NIM mahasiswa login secara bersih tanpa program studi dan tanpa foto.
   - **Empty State Alert (KF-RPR-04):** Menampilkan banner alert informatif `'Data nilai belum tersedia'` ketika mahasiswa belum memiliki rekam nilai evaluasi.
   - **Kartu Matriks "Capaian CPL per Mata Kuliah" (KF-RPR-09):** Tabel matriks responsif Bootstrap 5 / AdminLTE 4 dengan kolom hanya memuat CPL yang memiliki capaian, baris mata kuliah bernilai, sel capaian 1 desimal berkoma dengan penanda `*`, sel tanpa CPMK `"-"`, dan baris total `"Capaian CPL Gabungan"`.
   - **Footer Keterangan Penanda Sementara (KF-RPR-15):** Menampilkan teks keterangan `'* Capaian sementara: masih ada asesmen yang belum dinilai'` di bawah tabel ketika ada sel sementara.
   - **Kartu Grafik "Grafik Capaian CPL" (KF-RPR-10):**
     - Jumlah CPL bercapaian $\ge 3$: Merender grafik radar Native SVG responsif dengan garis bantu level 20, 40, 60, 80, 100, label sumbu CPL beserta nilai persentase, poligon transparan, titik data, dan legenda `'Capaian CPL (%)'`.
     - Jumlah CPL bercapaian $< 3$: Menampilkan kotak informasi `'Grafik tampil jika minimal 3 CPL memiliki capaian'`.

### D. Routing & Navigasi
1. `routes/web.php`: Mendaftarkan rute grup `rapor-obe.index` di bawah middleware `['auth', 'role:mahasiswa']`.
2. `resources/views/layouts/app.blade.php`: Menghubungkan menu sidebar navigasi Mahasiswa "Rapor OBE" ke `route('rapor-obe.index')` dengan *state active* otomatis.

---

## 2. Pengujian & Verifikasi

1. **Automated Feature Tests (`tests/Feature/RaporObeTest.php`):**
   - 13 skenario pengujian komprehensif mencakup:
     1. Pengalihan guest ke halaman login saat mengakses menu Rapor OBE.
     2. Penolakan otorisasi pengguna admin dan dosen (HTTP 403 Forbidden).
     3. Akses berhasil untuk mahasiswa dan verifikasi tampilan identitas diri di header.
     4. Tampilan pesan `'Data nilai belum tersedia'` ketika mahasiswa belum punya nilai evaluasi.
     5. Proteksi privasi data: mahasiswa hanya melihat datanya sendiri dan tidak melihat data mahasiswa lain.
     6. Verifikasi Contoh 1 APTIKOM Tabel L hlm. 78-79 (MK01 & MK02 untuk CPL01 menghasilkan capaian gabungan 75,0%).
     7. Verifikasi Contoh 2 APTIKOM: pembuktian bahwa capaian gabungan dihitung dari akumulasi skor dibagi akumulasi bobot maksimal, bukan rata-rata persentase per MK (90/120 = 75,0%, bukan 65,0%).
     8. Verifikasi Contoh 3 APTIKOM: asesmen belum dinilai dilewati dari pembilang dan penyebut serta memicu penanda sementara `*`.
     9. Aturan MK mengulang: hanya kuliah terbaru dengan `id_kuliah` terbesar yang diperhitungkan.
     10. CPMK dan asesmen soft-delete tetap dihitung secara sah dalam riwayat mahasiswa.
     11. Filter kolom matriks: hanya CPL yang memiliki minimal satu capaian yang tampil sebagai kolom.
     12. Fallback grafik radar ketika CPL $< 3$ menampilkan pesan `'Grafik tampil jika minimal 3 CPL memiliki capaian'`.
     13. Visualisasi grafik radar Native SVG dan legenda ketika CPL $\ge 3$.
   - Hasil eksekusi pengujian spesifik `RaporObeTest`: **13 passed, 49 assertions** (100% lulus).
2. **Pengujian Regresi Menyeluruh (Full Test Suite):**
   - Menjalankan seluruh pengujian modul aplikasi dari Fitur 00 sampai Fitur 11 via `php artisan test`.
   - Hasil eksekusi: **227 passed, 1018 assertions** (100% lulus tanpa kegagalan).
3. **Format Kode (Code Style):**
   - Menjalankan `vendor/bin/pint --dirty --format agent` dengan hasil seluruh file lolos pemformatan standar Laravel Pint.

## 3. Penyesuaian Tampilan (UI) Fitur 11 Berdasarkan Feedback

Tanggal: 24 November 2026

1. **Header Identitas Mahasiswa:**
   - Menghapus badge label *"Role Mahasiswa"* pada kartu profil identitas mahasiswa, menyisakan nama lengkap dan NIM yang rapi dan ringkas.

2. **Tata Letak Kartu & Matriks Capaian (Full Width & Spacing):**
   - Mengubah layout matriks *"Capaian CPL per Mata Kuliah"* menjadi lebar penuh (*full-width*, `col-12`) agar tabel capaian lebih leluasa, rapi, dan mudah dibaca pada berbagai ukuran layar.
   - Memberikan jarak/celah (*padding*) pada kontainer kartu (`card-body p-3 p-md-4`) sehingga tabel tidak menempel langsung ke tepi kartu (*border card*).
   - Merapikan padding dan jarak vertikal/horizontal sel tabel (`py-3`, `px-3`), serta batas lebar minimum per kolom (`min-width: 220px` untuk kolom Mata Kuliah, dan `min-width: 100px` untuk kolom CPL).
   - Menempatkan keterangan penanda sementara secara rapi di dalam kartu tepat di bawah tabel.

3. **Tata Letak Grafik Radar:**
   - Memindahkan kartu *"Grafik Capaian CPL"* ke bawah tabel matriks dengan kartu mandiri full width yang memuat visualisasi grafik radar SVG di tengah area kartu beserta legendanya.

4. **Penghapusan Tooltip Rumusan CPL:**
   - Menghapus atribut `title` yang memuat rumusan/deskripsi CPL pada header kolom CPL tabel matriks, sehingga saat kursor diarahkan tidak lagi memunculkan tooltip deskripsi CPL.

5. **Penyelarasan Ketebalan Baris Capaian CPL Gabungan:**
   - Menghilangkan `border-top border-2` yang sebelumnya membuat garis pembatas 2px lebih tebal dari garis-garis di atasnya, mengembalikannya ke garis standar 1px tabel.
   - Menyamakan padding vertikal sel dari `py-3` menjadi `py-2` agar tinggi baris Capaian CPL Gabungan persis setara dengan baris mata kuliah di atasnya.
   - Menyesuaikan ketebalan teks dari `fw-bold` menjadi `fw-semibold` agar bobot visual teks selaras dengan baris di atasnya.

6. **Hasil Pengujian & Verifikasi:**
   - Hasil pengujian spesifik `RaporObeTest`: **13 passed, 49 assertions** (100% passed).
   - Hasil pengujian seluruh suite (`php artisan test`): **227 passed, 1018 assertions** (100% passed).
   - Format kode lolos pemformatan Laravel Pint (`vendor/bin/pint --dirty --format agent`).

---

## 4. Perbaikan Penanda Capaian Sementara (KF-RPR-06, KF-RPR-07, KF-RPR-15)

Tanggal: 25 November 2026

### A. Masalah & Penyebab (Root Cause)
- **Masalah:**
  Sel atau baris Capaian CPL Gabungan yang dihitung dengan melewati asesmen belum dinilai tidak diberi penanda "sementara" (`*`), dan keterangan di bawah matriks tidak tampil.
- **Penyebab:**
  Ketika suatu sel (MK × CPL) memiliki asesmen tetapi belum ada satu pun yang dinilai oleh dosen (`$bobotDinilai == 0`), sel tersebut masuk ke blok `else`. Di blok tersebut, status asesmen yang belum dinilai tidak diakumulasikan ke akumulator kolom CPL (`$cplAccumulator[$kodeCpl]`), sehingga baris Capaian CPL Gabungan menganggap seluruh asesmen pada kolom CPL tersebut telah lengkap (tidak bertanda `*`). Selain itu, sel yang skor maksimalnya 0 (`'-'`) sempat mendapatkan flag sementara, bertentangan dengan aturan bahwa sel `'-'` tidak boleh bertanda.

### B. Solusi & Implementasi
1. **Pencatatan Jumlah Asesmen Belum Dinilai per Sel & Kolom CPL:**
   - Menambahkan field `unassessed_count` pada akumulator CPL (`$cplAccumulator[$kodeCpl]`).
   - Setiap asesmen milik MK pada kuliah yang dihitung (termasuk asesmen & CPMK soft delete) yang tidak memiliki pasangan nilai (outer join ke `nilai_asesmen`) dicatat sebagai belum dinilai (`$unassessedCount++`).
   - Jumlah asesmen belum dinilai selalu diakumulasikan ke `$cplAccumulator[$kodeCpl]['unassessed_count']`.
2. **Aturan Penanda Sementara per Sel Matriks:**
   - Sel diberi penanda `*` jika `bobotDinilai > 0` DAN `$unassessedCount > 0` (sel memiliki angka capaian).
   - Sel dengan `bobotDinilai == 0` tetap menampilkan `'-'` tanpa penanda (`is_provisional = false`).
3. **Aturan Penanda Sementara Capaian CPL Gabungan:**
   - Sel Capaian CPL Gabungan diberi penanda `*` jika `total_bobot > 0` DAN `unassessed_count > 0`.
4. **Keterangan di Bawah Matriks:**
   - Keterangan `* Capaian sementara: masih ada asesmen yang belum dinilai` tampil hanya bila ada minimal satu penanda pada matriks atau baris gabungan (`$hasGlobalProvisional = true`).
5. **Penyaringan Kolom CPL (FR-3 a):**
   - CPL yang semua asesmennya belum dinilai pada semua MK (`total_bobot == 0`) tidak muncul sebagai kolom matriks.

### C. Pengujian & Verifikasi Kriteria Penerimaan
- **Kasus 1:** MK-A punya asesmen CPL03 bobot 40 (belum dinilai), MK-B punya asesmen CPL03 bobot 60 nilai 80 (skor 48).
  Hasil: sel MK-A × CPL03 = `"-"`, sel MK-B × CPL03 = `"80,0%"`, Capaian CPL Gabungan CPL03 = `"80,0%"` DENGAN penanda `*`, keterangan sementara tampil.
- **Kasus 2:** Lanjutan kasus 1, asesmen MK-A dinilai 50 (skor 20).
  Hasil: sel MK-A × CPL03 = `"50,0%"`, Capaian CPL Gabungan = `"68,0%"`, penanda `*` dan keterangan sementara hilang.
- **Kasus 3:** CPL yang semua asesmennya belum dinilai pada semua MK tidak muncul sebagai kolom.
- **Hasil Pengujian:**
  - `RaporObeTest`: **16 passed, 65 assertions** (100% passed).
  - Seluruh test suite (`php artisan test`): **238 passed, 1091 assertions** (100% passed).
  - Format kode: Lolos linter Laravel Pint.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---