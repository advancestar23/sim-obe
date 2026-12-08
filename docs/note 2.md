# Panduan Format Catatan Serah Terima (Untuk AI Selanjutnya)

> **PETUNJUK BAGI AI / PENGEMBANG SELANJUTNYA:**  
> Setiap kali menyelesaikan suatu tugas, perbaikan fitur, penyesuaian UI, atau pemecahan masalah dalam proyek ini, Anda **wajib mencatatkan dokumentasi serah terima** dengan format terstandar seperti di bawah ini. Tujuannya adalah menjaga rekam jejak keputusan teknis, arsitektur, masalah yang dihadapi, solusi yang diterapkan, serta bukti verifikasi pengujian agar sesi berikutnya memiliki konteks utuh.

### Format Template Standar Catatan Serah Terima:
```markdown
# Catatan Serah Terima Sesi Pengerjaan — [Nama Modul / Topik Sesi]

Tanggal: [Tanggal Bulan Tahun]  
Topik: [Uraian singkat topik pengerjaan]  
Status: Selesai (✅) / Dalam Proses (⏳)

---

## 1. Ringkasan yang Telah Dikerjakan
- [Poin per poin apa saja yang diubah, ditambahkan, atau disesuaikan]
- [Cantumkan nama class, rute, atau path file utama yang dikerjakan]

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: [Judul Permasalahan]
- **Masalah & Gejala:** [Deskripsi apa yang terjadi, error message yang muncul, atau perilaku yang tidak sesuai]
- **Penyebab (Root Cause):** [Mengapa masalah tersebut bisa terjadi secara teknis]
- **Solusi & Implementasi:** [Bagaimana masalah diselesaikan secara konkret beserta alasannya]

### Kendala 2: ...

---

## 3. Hasil Pengujian & Verifikasi
- **Pengujian Unit / Fitur:** [Contoh: `php artisan test --filter=...` -> X passed, Y assertions]
- **Pengujian Seluruh Suite Aplikasi:** [Contoh: `php artisan test` -> 231 passed, 1058 assertions (100% passed)]
- **Format Gaya Kode (Pint):** [Contoh: `./vendor/bin/pint --format agent` -> passed]

---

## 4. Daftar File yang Terlibat
- **File Diubah:** `path/to/file`
- **File Baru:** `path/to/file`
- **File yang Tidak Diubah:** [Penegasan batasan scope]

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perintah commit dan push diserahkan kepada pengguna.*
```

---
---

# Catatan Serah Terima Sesi Pengerjaan — Perapihan Validasi NIM/NIP, Alert Dinamis, & Favicon Aplikasi

Tanggal: 24 November 2026  
Topik: Validasi Panjang Minimal & Angka NIM/NIP, Resolusi Peringatan Alert Form Statis, dan Konsistensi Favicon Sistem  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Validasi Panjang Minimal dan Format Angka (Kelola Mahasiswa & Dosen):**
   - **NIM Mahasiswa:** Menambahkan aturan validasi bahwa NIM wajib berupa angka (`regex:/^[0-9]+$/`), memiliki panjang minimal 12 digit (`min:12` sesuai standar NIM Universitas Trunojoyo Madura), dan maksimal 50 digit (`max:50` sesuai ERD V8).
   - **NIP Dosen:** Menambahkan aturan validasi bahwa NIP wajib berupa angka (`regex:/^[0-9]+$/`), memiliki panjang minimal 15 digit (`min:15`), dan maksimal 20 digit (`max:20` sesuai ERD V8).
   - Memperbarui komponen Livewire `Create` dan `Edit` pada modul Mahasiswa dan Dosen beserta pesan galat spesifiknya.
   - Menyesuaikan placeholder contoh input pada view Blade menjadi format yang sesuai (`210411100001` untuk NIM dan `198001012005011001` untuk NIP).

2. **Perbaikan Alert Validasi Form Menjadi Dinamis (Solusi A):**
   - Menyesuaikan blok alert merah `@if ($errors->any())` di bagian atas formulir tambah dan edit Mahasiswa serta Dosen agar memeriksa konteks kesalahan secara cerdas.
   - Jika kesalahan disebabkan oleh batas panjang minimal (`min`) atau format non-angka (`regex`), alert atas menampilkan pesan kesalahan sebenarnya secara langsung.
   - Jika kesalahan disebabkan oleh data kosong (`required`) atau duplikasi email/NIM/NIP (`unique`), alert atas tetap menampilkan pesan gabungan standar PRD (aturan K-5).

3. **Perbaikan dan Standardisasi Favicon Aplikasi (Opsi 1):**
   - Membuat aset vektor modern `public/favicon.svg` bertema Akademik & OBE (topi toga kelulusan dengan rounded badge gradien biru `#1d72fe` - `#0a53be` dan pita/rumbai emas `#ffc107`).
   - Mengganti file kosong `public/favicon.ico` (sebelumnya 0 byte) dengan file icon biner 32x32 piksel yang valid (351 bytes).
   - Menambahkan tag `<link rel="icon">` secara eksplisit pada kedua layout aplikasi:
     - `resources/views/layouts/app.blade.php` (seluruh halaman terautentikasi: Dashboard, Mahasiswa, Dosen, Pengguna, CPL, CPMK, Kelas, Nilai, Rapor, dll).
     - `resources/views/layouts/guest.blade.php` (halaman Login).

4. **Pengujian Otomatis (Feature Tests) & Penyelarasan Standar:**
   - Menambahkan 4 skenario automated feature tests baru pada `tests/Feature/MahasiswaTest.php` dan `tests/Feature/DosenTest.php` untuk menguji penolakan panjang minimal dan karakter non-angka, serta memastikan alert yang ditampilkan tepat dan tidak kontradiktif.
   - Memastikan seluruh pengujian (231 tests) lulus 100% dan kode diformat dengan Laravel Pint.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Tidak Ada Validasi Panjang Minimal dan Format Angka pada Input NIM dan NIP
- **Masalah & Gejala:**
  Pada form tambah dan edit Mahasiswa serta Dosen, memasukkan NIM atau NIP yang sangat pendek (misal: 1–3 karakter) atau mengandung huruf tetap berhasil lolos validasi dan tersimpan ke database.
- **Penyebab (Root Cause):**
  Rule validasi sebelumnya hanya:
  - Mahasiswa: `'nim' => ['required', 'string', 'max:50', 'unique:mahasiswa,nim']`
  - Dosen: `'nip' => ['required', 'string', 'max:20', 'unique:dosen,nip']`
  Belum ada aturan `min` maupun aturan pembatasan karakter numerik.
- **Solusi & Implementasi:**
  1. Pada `app/Livewire/Mahasiswa/Create.php` dan `Edit.php`:
     - Menambahkan aturan: `'regex:/^[0-9]+$/'`, `'min:12'`, `'max:50'`.
     - Menambahkan pesan galat:
       - `'nim.regex' => 'NIM hanya boleh berisi angka.'`
       - `'nim.min' => 'NIM minimal 12 digit angka.'`
  2. Pada `app/Livewire/Dosen/Create.php` dan `Edit.php`:
     - Menambahkan aturan: `'regex:/^[0-9]+$/'`, `'min:15'`, `'max:20'`.
     - Menambahkan pesan galat:
       - `'nip.regex' => 'NIP hanya boleh berisi angka.'`
       - `'nip.min' => 'NIP minimal 15 digit angka.'`
  3. Memperbarui data uji di `tests/Feature/MahasiswaTest.php` yang sebelumnya menggunakan NIM 10 digit menjadi $\ge 12$ digit agar sesuai aturan domain baru.

---

### Kendala 2: Alert Box Merah Menampilkan 'Data tidak boleh kosong / email atau NIM/NIP sudah digunakan' Saat Validasi Panjang Gagal
- **Masalah & Gejala:**
  Ketika pengguna memasukkan NIM kurang dari 12 digit (misalnya 5 digit) atau NIP kurang dari 15 digit, alert merah di bagian atas formulir justru memunculkan peringatan:  
  `"Data tidak boleh kosong / email atau NIP sudah digunakan"`.  
  Hal ini membingungkan pengguna karena isian tersebut tidak kosong dan bukan duplikat.
- **Penyebab (Root Cause):**
  Pada file view Blade (`resources/views/livewire/mahasiswa/create.blade.php`, `edit.blade.php`, `resources/views/livewire/dosen/create.blade.php`, dan `edit.blade.php`), komponen alert box merah di-hardcode secara statis:
  ```blade
  @if ($errors->any())
      <div class="alert alert-danger ...">
          <div>Data tidak boleh kosong / email atau NIM sudah digunakan</div>
      </div>
  @endif
  ```
  Teks statis ini dibuat pada fase awal (aturan K-5 pada PRD) ketika sistem saat itu hanya menguji kondisi field kosong (`required`) atau duplikasi (`unique`). Ketika rule `min` atau `regex` gagal, `$errors->any()` bernilai `true`, sehingga alert statis tersebut tetap dipicu.
- **Solusi & Implementasi (Solusi A):**
  Mengubah isi teks alert merah menjadi dinamis berdasarkan konteks galat yang terjadi:
  ```blade
  @if ($errors->any())
      <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
          <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
          <div>
              @if ($errors->has('nim') && in_array($errors->first('nim'), ['NIM minimal 12 digit angka.', 'NIM hanya boleh berisi angka.']))
                  {{ $errors->first('nim') }}
              @elseif ($errors->has('email') && in_array($errors->first('email'), ['Format email tidak valid.', 'Email maksimal 50 karakter.']))
                  {{ $errors->first('email') }}
              @else
                  Data tidak boleh kosong / email atau NIM sudah digunakan
              @endif
          </div>
      </div>
  @endif
  ```
  *(Logika serupa diterapkan untuk `nip` pada view Dosen)*.  
  Hasil: Jika panjang/format tidak valid, pengguna langsung membaca pesan yang akurat di alert bagian atas, dan jika kosong/duplikat, pesan gabungan K-5 tetap tampil.

---

### Kendala 3: Favicon Inkonsisten (Sebagian Logo Laravel, Sebagian Kosong/Blank)
- **Masalah & Gejala:**
  Pada tab browser, di beberapa halaman muncul logo default Laravel, sementara di halaman lainnya icon tab browser kosong / bola dunia abu-abu (*blank*).
- **Penyebab (Root Cause):**
  1. File `public/favicon.ico` berukuran **0 byte (kosong/korup)**.
  2. File layout aplikasi ([layouts/app.blade.php](file:///d:/coding/sim-obe/resources/views/layouts/app.blade.php) dan [layouts/guest.blade.php](file:///d:/coding/sim-obe/resources/views/layouts/guest.blade.php)) **tidak memiliki tag `<link rel="icon">`** di dalam elemen `<head>`.
  3. Browser yang tidak menemukan tag icon HTML otomatis memanggil `GET /favicon.ico`. Karena filenya 0 byte, browser gagal merender icon sehingga tab menjadi kosong.
  4. Namun pada halaman yang pernah memicu halaman bawaan Laravel (seperti exception page atau welcome page), browser menyimpan *cache* favicon Laravel untuk URL tersebut. Hal ini menciptakan kesan inkonsisten antar halaman.
- **Solusi & Implementasi (Opsi 1):**
  1. Membuat file vektor `public/favicon.svg` bertema Akademik & OBE (topi toga wisuda berlatar belakang badge gradien biru `#1d72fe` ke `#0a53be` dengan rumbai emas `#ffc107`).
  2. Menghasilkan file biner `public/favicon.ico` 32x32 piksel yang valid (351 bytes) menggunakan ekstensi PHP GD.
  3. Menambahkan tag favicon eksplisit di elemen `<head>` pada `layouts/app.blade.php` dan `layouts/guest.blade.php`:
     ```html
     <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
     <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
     ```
  Hasil: Seluruh halaman aplikasi (Login, Dashboard, dan seluruh modul) kini memiliki icon akademik yang seragam, tajam, dan tidak lagi mengandalkan cache bawaan Laravel.

---

## 3. Hasil Pengujian & Verifikasi

1. **Feature Tests Spesifik:**
   - `MahasiswaTest`: **17 passed, 101 assertions** (100% passed).
   - `DosenTest`: **17 passed, 101 assertions** (100% passed).
   - `AuthTest`: **15 passed, 70 assertions** (100% passed).
2. **Pengujian Menyeluruh Aplikasi (`php artisan test`):**
   - **231 passed, 1058 assertions** (100% passed, 0 failed).
3. **Format Standar Kode (`vendor/bin/pint --format agent`):**
   - Lolos pemformatan standar Laravel Pint tanpa pelanggaran gaya kode.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/Mahasiswa/Create.php` (Validasi `regex`, `min:12`, `max:50`, dan pesan error)
- `app/Livewire/Mahasiswa/Edit.php` (Validasi `regex`, `min:12`, `max:50`, dan pesan error)
- `app/Livewire/Dosen/Create.php` (Validasi `regex`, `min:15`, `max:20`, dan pesan error)
- `app/Livewire/Dosen/Edit.php` (Validasi `regex`, `min:15`, `max:20`, dan pesan error)
- `resources/views/livewire/mahasiswa/create.blade.php` (Alert dinamis & placeholder 12 digit)
- `resources/views/livewire/mahasiswa/edit.blade.php` (Alert dinamis & placeholder 12 digit)
- `resources/views/livewire/dosen/create.blade.php` (Alert dinamis)
- `resources/views/livewire/dosen/edit.blade.php` (Alert dinamis)
- `resources/views/layouts/app.blade.php` (Deklarasi tag `<link rel="icon">`)
- `resources/views/layouts/guest.blade.php` (Deklarasi tag `<link rel="icon">`)
- `public/favicon.ico` (File biner icon 32x32 valid menggantikan file 0 byte)
- `tests/Feature/MahasiswaTest.php` (Penyesuaian data uji & test penolakan min/regex)
- `tests/Feature/DosenTest.php` (Test penolakan min/regex)

### File Baru (*New Files*):
- `public/favicon.svg` (Aset icon SVG vektor SIM OBE)
- `docs/note 2.md` (Dokumen catatan serah terima sesi dan panduan format)

### File yang TIDAK Diubah:
- Database, skema migrasi, dan model Eloquent tetap utuh sesuai ERD V8.
- Modul bisnis lainnya (Mata Kuliah, CPL, CPMK, Sub-CPMK, Kelas, Peserta Kelas, Nilai, Rapor OBE) tidak disentuh.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Implementasi Halaman Error Kustom (404, 403, 500) Model A

Tanggal: 24 November 2026  
Topik: Pembuatan Halaman Error Kustom Standar AdminLTE / Bootstrap 5 (Model A: Kartu Mandiri Layar Penuh)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Pembuatan Layout Khusus Error (`resources/views/errors/layout.blade.php`):**
   - Menggunakan tema terang konsisten (`data-bs-theme="light"`), latar belakang lembut (`bg-body-secondary`), serta kartu di tengah layar berbayang halus (`shadow-sm`, `border-radius: 14px`).
   - Menyertakan favicon resmi SIM OBE (`favicon.svg` dan `favicon.ico`) dan bundling aset Vite.

2. **Halaman Error 404 — Not Found (`resources/views/errors/404.blade.php`):**
   - Menampilkan badge pill kuning `Error 404`, angka 404 besar, judul "Halaman Tidak Ditemukan", dan pesan ramah.
   - Tombol aksi cerdas: jika pengguna terautentikasi (`@auth`), menampilkan tombol *"Kembali ke Dashboard"*, sedangkan jika guest menampilkan tombol *"Kembali ke Halaman Login"*, serta tombol riwayat *"Kembali"*.

3. **Halaman Error 403 — Forbidden (`resources/views/errors/403.blade.php`):**
   - Menampilkan badge pill merah `Error 403`, angka 403 besar, judul "Akses Ditolak", dan pesan dinamis dari `$exception->getMessage()` (atau fallback teks izin akses).
   - Tombol aksi kembali ke Dashboard / Login dan kembali ke halaman sebelumnya.

4. **Halaman Error 500 — Server Error (`resources/views/errors/500.blade.php`):**
   - Menampilkan badge pill abu-abu `Error 500`, angka 500 besar, judul "Terjadi Kesalahan Server", dan tombol navigasi kembali.

5. **Pengujian Otomatis (`tests/Feature/ErrorPagesTest.php`):**
   - Pengujian kunjungan guest ke URL tidak valid menampilkan halaman 404 kustom dan tombol Login.
   - Pengujian kunjungan user terautentikasi ke URL tidak valid menampilkan halaman 404 kustom dan tombol Dashboard.
   - Pengujian otorisasi terlarang (mahasiswa membuka modul admin) menghasilkan 403 kustom dan pesan "Akses Ditolak".

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Halaman Error 404 dan 403 Masih Tampilan Bawaan Polos Laravel
- **Masalah & Gejala:**
  Saat URL salah diakses atau ketika pengguna mencoba membuka halaman di luar hak aksesnya (misalnya role mahasiswa mencoba membuka halaman kelola dosen/mahasiswa), layar menampilkan halaman error bawaan Laravel yang polos, hitam-putih, tanpa gaya AdminLTE, dan tanpa navigasi kembali.
- **Penyebab (Root Cause):**
  Direktori `resources/views/errors/` belum pernah dibuat di dalam proyek, sehingga Laravel menggunakan template bawaan framework (*vendor minimal error views*).
- **Solusi & Implementasi (Model A - Kartu Mandiri Layar Penuh):**
  1. Membuat direktori `resources/views/errors/`.
  2. Mengimplementasikan `layout.blade.php`, `404.blade.php`, `403.blade.php`, dan `500.blade.php` dengan tata letak kartu mandiri layar penuh (*centered standalone card*).
  3. Menguji fungsionalitasnya dengan automated feature test di `ErrorPagesTest.php`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Error Pages (`ErrorPagesTest`):** **3 passed, 15 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **234 passed, 1073 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `resources/views/errors/layout.blade.php`
- `resources/views/errors/404.blade.php`
- `resources/views/errors/403.blade.php`
- `resources/views/errors/500.blade.php`
- `tests/Feature/ErrorPagesTest.php`

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Tampilan Kode CPL & Kode MK (Teks Biasa Tanpa Badge & Tooltip)

Tanggal: 24 November 2026  
Topik: Penghapusan Badge Kotak Biru pada Kode CPL dan Kode MK Menjadi Teks Biasa, Serta Penghapusan Tooltip Keterangan CPL pada Tabel Mata Kuliah  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Kelola CPL (Tabel & Form Edit):**
   - Mengubah kolom `KODE CPL` pada tabel daftar CPL ([resources/views/livewire/cpl/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpl/index.blade.php)) dari lencana kotak biru (`badge text-bg-primary-subtle ...`) menjadi teks biasa semibold (`<td class="fw-semibold">{{ $cpl->kode_cpl }}</td>`), selaras dengan format kolom NIM pada Mahasiswa dan NIP pada Dosen.
   - Mengubah tampilan kode CPL terkunci pada form edit ([resources/views/livewire/cpl/edit.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpl/edit.blade.php)) dari badge biru menjadi teks tebal biasa (`<span class="fw-bold fs-6 text-dark">{{ $kode_cpl }}</span>`).

2. **Kelola Mata Kuliah (Tabel, Form Edit, & Form Tambah):**
   - Mengubah kolom `KODE MK` pada tabel daftar Mata Kuliah ([resources/views/livewire/mata-kuliah/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mata-kuliah/index.blade.php)) dari lencana kotak biru menjadi teks biasa semibold (`<td class="fw-semibold">{{ $mk->kode_mk }}</td>`).
   - Mengubah kolom relasi `CPL Terkait` pada tabel Mata Kuliah dari rentetan badge biru ber-tooltip menjadi teks biasa bersih yang dipisahkan koma (`{{ $mk->cpls->pluck('kode_cpl')->join(', ') }}`) serta menghapus atribut `title="..."` sehingga tidak lagi memicu tooltip bawaan browser saat kursor diarahkan.
   - Mengubah tampilan kode MK terkunci pada form edit ([resources/views/livewire/mata-kuliah/edit.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mata-kuliah/edit.blade.php)) dari badge biru menjadi teks tebal biasa (`<span class="fw-bold fs-6 text-dark">{{ $kode_mk }}</span>`).
   - Merapikan label daftar checkbox pilihan CPL pada form tambah ([create.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mata-kuliah/create.blade.php)) dan form edit ([edit.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mata-kuliah/edit.blade.php)) dari badge biru menjadi format teks penanda yang rapi: `[{{ $cpl->kode_cpl }}]`.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Kotak Berwarna Biru dan Munculnya Keterangan Tooltip Mengganggu Kerapian Visual
- **Masalah & Gejala:**
  Kode CPL dan Kode MK sebelumnya dibungkus dalam elemen `<span>` dengan kelas Bootstrap `badge text-bg-primary-subtle text-primary border border-primary-subtle` yang memunculkan kotak berwarna biru terang. Selain itu, pada daftar CPL di tabel Mata Kuliah, saat kursor diarahkan ke kode CPL, browser menampilkan tooltip pop-up dari atribut `title="{{ $cpl->deskripsi_cpl }}"`.
- **Penyebab (Root Cause):**
  Spesifikasi awal desain Figma meniru gaya tag/lencana untuk penanda kode unik sehingga diimplementasikan menggunakan komponen Badge Bootstrap dengan atribut `title`.
- **Solusi & Implementasi:**
  1. Menghilangkan kelas `badge text-bg-primary-subtle ...` pada seluruh tampilan Kode CPL dan Kode MK, menggantikannya dengan teks biasa `fw-semibold` (pada tabel) dan `fw-bold fs-6` (pada form edit).
  2. Mengganti render badge multi-CPL di tabel Mata Kuliah dengan pemanggilan `$mk->cpls->pluck('kode_cpl')->join(', ')` tanpa atribut `title`.
  3. Mengganti badge pilihan CPL pada form tambah/edit Mata Kuliah menjadi penanda teks kurung siku `[{{ $cpl->kode_cpl }}]`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Spesifik CPL (`CplTest`):** **18 passed, 79 assertions** (100% passed).
- **Pengujian Spesifik Mata Kuliah (`MatakuliahTest`):** **23 passed, 106 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **234 passed, 1073 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/cpl/index.blade.php`
- `resources/views/livewire/cpl/edit.blade.php`
- `resources/views/livewire/mata-kuliah/index.blade.php`
- `resources/views/livewire/mata-kuliah/edit.blade.php`
- `resources/views/livewire/mata-kuliah/create.blade.php`
- `docs/note 2.md`

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*




---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Tampilan Kelola CPMK

Tanggal: 24 November 2026  
Topik: Mengubah Kode CPMK & CPL Terkait menjadi Teks Biasa, Menghapus Badge Bobot SKS, dan Memperlebar Dropdown Mata Kuliah  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Kode CPMK Diubah Menjadi Teks Biasa (Bukan Link):**
   - Pada tabel Kelola CPMK Admin ([resources/views/livewire/cpmk/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpmk/index.blade.php)), tag hyperlink `<a>` pada kolom Kode CPMK dihapus dan diganti menjadi teks biasa `<td class="fw-semibold">{{ $cpmk->kode_cpmk }}</td>`. Navigasi ubah/edit tetap tersedia melalui tombol aksi berikon pensil.
   - Pada tabel CPMK Dosen Koordinator ([resources/views/livewire/cpmk/dosen-index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpmk/dosen-index.blade.php)), badge biru `badge text-bg-primary-subtle` pada kolom Kode CPMK dihapus dan diselaraskan menjadi teks biasa `<td class="fw-semibold">{{ $cpmk->kode_cpmk }}</td>`.

2. **CPL Terkait Diubah Menjadi Teks Biasa:**
   - Pada kolom `CPL TERKAIT` di tabel CPMK Admin ([resources/views/livewire/cpmk/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpmk/index.blade.php)), lencana biru `badge text-bg-primary-subtle` diganti menjadi teks biasa semibold yang rapi `<td class="text-center fw-semibold">{{ $cpmk->kode_cpl }}</td>`.

3. **Penghapusan Badge "Bobot: X SKS" & Penataan Ulang Kartu Filter:**
   - Menghapus badge `Bobot: {{ $selectedMkModel->sks }} SKS` pada kartu filter pilihan Mata Kuliah di [index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpmk/index.blade.php) dan [dosen-index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/cpmk/dosen-index.blade.php). Hal ini menghilangkan redundansi karena informasi SKS telah tertera di dropdown `(X SKS)` sekaligus menghindari kerancuan istilah "Bobot" antara SKS dan Bobot Asesmen (%).
   - Menata ulang layout kartu filter Admin menggunakan kontainer *flexbox* Bootstrap (`d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3`), di mana dropdown pilihan mata kuliah menggunakan `flex-grow-1` sehingga melebar penuh (*full width*) dari sisi kiri hingga batas badge **Dosen Koordinator** di sisi paling kanan (`flex-shrink-0 text-md-end`).
   - Pada tampilan Dosen Koordinator, kartu filter disederhanakan sehingga dropdown mata kuliah mengisi penuh lebar kartu.

4. **Pembaruan Pengujian Fitur:**
   - Menyesuaikan pengujian pada [tests/Feature/CpmkTest.php](file:///d:/coding/sim-obe/tests/Feature/CpmkTest.php) dengan menghapus asersi `->assertSee('Bobot: 3 SKS')` dan `->assertSee('Bobot: 4 SKS')` yang sebelumnya memeriksa keberadaan badge tersebut.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Tautan pada Kode CPMK Redundan & Badge Bobot SKS Membatasi Lebar Dropdown
- **Masalah & Gejala:**
  - Kode CPMK pada tabel Admin berupa tautan biru bergaris bawah ke halaman edit, padahal kolom Aksi sudah memiliki tombol edit khusus.
  - Terdapat dua badge berjejer di kartu filter: "Dosen Koordinator: ..." dan "Bobot: X SKS", yang membuat dropdown mata kuliah berukuran sempit (`col-md-6`) dan informasi SKS menjadi redundan dengan opsi dropdown.
  - Kode CPMK dan Kode CPL di tabel menggunakan kotak badge biru yang kontras dengan konsistensi modul CPL dan Mata Kuliah yang sudah disederhanakan ke teks biasa.
- **Penyebab (Root Cause):**
  - Implementasi awal mengikuti rincian prototipe terdahulu tanpa mempertimbangkan redundansi teks opsi dropdown dan ketersediaan tombol aksi terpisah.
- **Solusi & Implementasi:**
  - Menghapus tag tautan `<a>` dan seluruh badge biru pada Kode CPMK dan CPL Terkait, menggantikannya dengan teks semibold standar Bootstrap.
  - Menghapus badge SKS dan menata ulang layout kartu dengan `flex-grow-1` sehingga dropdown mata kuliah memanjang penuh secara dinamis sampai batas badge Dosen Koordinator di sisi kanan.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Spesifik CPMK (`CpmkTest`):** **46 passed, 195 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **234 passed, 1071 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/cpmk/index.blade.php` — Mengubah Kode CPMK & CPL ke teks biasa, menghapus badge Bobot SKS, menata layout dropdown fleksibel penuh ke badge Dosen Koordinator.
- `resources/views/livewire/cpmk/dosen-index.blade.php` — Menghapus badge Bobot SKS dan mengubah Kode CPMK ke teks biasa.
- `tests/Feature/CpmkTest.php` — Menyesuaikan asersi pengujian tampilan filter CPMK dosen.
- `docs/note 2.md` — Dokumentasi serah terima penyesuaian Kelola CPMK.

### File yang Tidak Diubah:
- `resources/views/livewire/cpmk/create.blade.php` & `resources/views/livewire/cpmk/edit.blade.php`.
- `app/Livewire/Cpmk/Index.php` & `app/Livewire/Cpmk/DosenIndex.php`.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Tampilan Kartu Filter Kelola Kelas

Tanggal: 24 November 2026  
Topik: Memperlebar Dropdown Mata Kuliah dan Melengkapi Label Badge Menjadi "Dosen Koordinator MK" pada Halaman Daftar Kelola Kelas  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Memperlebar Dropdown Mata Kuliah Melebar Penuh (*Full Width*):**
   - Pada kartu filter mata kuliah [resources/views/livewire/kelas/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/kelas/index.blade.php), struktur tata letak baris/kolom `row g-3 align-items-center` dengan `col-12 col-md-6` diubah menjadi *flexbox* dinamis Bootstrap: `d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3`.
   - Dropdown pilihan mata kuliah kini dibungkus dengan kelas `flex-grow-1`, sehingga otomatis memanjang dan mengisi seluruh ruang kosong secara dinamis dari sisi kiri hingga menyentuh batas badge di sisi kanan.

2. **Melengkapi Label Badge Menjadi "Dosen Koordinator MK":**
   - Pada kartu filter mata kuliah [resources/views/livewire/kelas/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/kelas/index.blade.php), teks label badge koordinator diubah dari:
     `Koordinator: {{ $matakuliahAktif->dosenKoordinator?->nama_dosen ?? '-' }}`
     menjadi:
     `Dosen Koordinator MK: {{ $matakuliahAktif->dosenKoordinator?->nama_dosen ?? '-' }}`.
   - Posisi badge diletakkan rapi di sebelah kanan dengan pembungkus `flex-shrink-0 text-md-end`.

3. **Pembaruan Pengujian Fitur:**
   - Menyesuaikan pengujian pada [tests/Feature/KelasTest.php](file:///d:/coding/sim-obe/tests/Feature/KelasTest.php) pada baris 87 dan 134 dari `assertSee('Koordinator: ...')` menjadi `assertSee('Dosen Koordinator MK: ...')`.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Dropdown MK Terbagi Dua Kolom Kaku & Label Kurang Deskriptif
- **Masalah & Gejala:**
  - Sebelumnya, kartu filter menggunakan grid `col-md-6` untuk dropdown dan `col-md-6` untuk badge koordinator, sehingga dropdown terasa sempit meskipun nama mata kuliah cukup panjang.
  - Label badge hanya bertuliskan `Koordinator: ...` yang kurang spesifik dibandingkan modul CPMK.
- **Penyebab (Root Cause):**
  - Grid statis 6-kolom membagi area 50:50 secara kaku terlepas dari panjang teks nama mata kuliah dan nama koordinator.
- **Solusi & Implementasi:**
  - Mengubah layout menjadi flexbox dengan `flex-grow-1` pada dropdown dan `flex-shrink-0` pada badge di sisi kanan.
  - Mengubah label badge menjadi `Dosen Koordinator MK: ...` agar seragam, jelas, dan informatif.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Spesifik Kelola Kelas (`KelasTest`):** **48 passed, 199 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **234 passed, 1071 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/kelas/index.blade.php` — Tata letak flexbox dropdown MK dan teks badge "Dosen Koordinator MK".
- `tests/Feature/KelasTest.php` — Penyesuaian asersi pengujian terhadap teks badge baru.
- `docs/note 2.md` — Dokumentasi serah terima penyesuaian Kelola Kelas.

### File yang Tidak Diubah:
- `resources/views/livewire/kelas/create.blade.php` & `resources/views/livewire/kelas/edit.blade.php`.
- `app/Livewire/Kelas/Index.php`.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Tampilan Kelola Sub-CPMK dan Kelola Peserta Kelas

Tanggal: 24 November 2026  
Topik: Mengubah Tombol Edit Sub-CPMK Menjadi Biru, Memperlebar Dropdown Kelas yang Diampu, dan Menyamakan Warna Badge Kelas pada Tambah Peserta  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Tombol Edit Sub-CPMK Diubah Menjadi Warna Biru:**
   - Pada tabel Kelola Sub-CPMK ([resources/views/livewire/sub-cpmk/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/sub-cpmk/index.blade.php)), tombol aksi ubah/edit diubah dari kelas abu-abu `btn btn-sm btn-outline-secondary` menjadi tombol biru `btn btn-sm btn-outline-primary`, seragam dengan tombol aksi edit pada Kelola CPMK.

2. **Dropdown Pilih Kelas yang Diampu Melebar Penuh (*Full Width*):**
   - Pada halaman daftar Peserta Kelas ([resources/views/livewire/peserta-kelas/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/peserta-kelas/index.blade.php)), tata letak kartu filter diubah dari grid `row g-3 align-items-center` dengan `col-12 col-md-6` menjadi kontainer *flexbox* responsif Bootstrap (`d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3`).
   - Dropdown pilihan kelas dibungkus dengan kelas `flex-grow-1` sehingga memanjang penuh secara dinamis dari sisi kiri hingga menyentuh batas badge jadwal dan ruangan di sisi kanan (`flex-shrink-0 text-md-end`).

3. **Penyelarasan Warna Badge Kelas pada Form Tambah Peserta:**
   - Pada form tambah peserta kelas ([resources/views/livewire/peserta-kelas/create.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/peserta-kelas/create.blade.php)), badge kelas yang sebelumnya bernuansa gelap (`bg-secondary-subtle`) telah diubah menjadi terang `bg-light text-dark border px-3 py-2 fw-normal`, persis seragam dengan badge Mata Kuliah di sampingnya.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Inkonsistensi Visual Tombol Edit, Lebar Dropdown Kaku, dan Warna Badge Gelap Sendiri
- **Masalah & Gejala:**
  - Tombol edit di Sub-CPMK berwarna abu-abu (`btn-outline-secondary`), berbeda dengan modul CPMK yang berwarna biru (`btn-outline-primary`).
  - Dropdown kelas yang diampu terbagi dua kolom 50:50 dengan badge jadwal, menyebabkan judul kelas/nama MK yang panjang tampak sempit.
  - Badge informasi kelas di header form tambah peserta menggunakan `bg-secondary-subtle` sehingga tampak kusam/gelap sendiri dibanding badge MK (`bg-light`).
- **Penyebab (Root Cause):**
  - Ketidakkonsistenan penamaan kelas utilitas Bootstrap antar-komponen view blade.
- **Solusi & Implementasi:**
  - Menyamakan kelas tombol edit menjadi `btn-outline-primary`.
  - Mengubah layout filter kartu menjadi flexbox dengan `flex-grow-1` untuk dropdown kelas.
  - Menyamakan kelas badge kelas pada form tambah menjadi `bg-light text-dark border`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Spesifik Sub-CPMK (`SubCpmkTest`):** **22 passed, 82 assertions** (100% passed).
- **Pengujian Spesifik Peserta Kelas (`PesertaKelasTest`):** **22 passed, 87 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **234 passed, 1071 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/sub-cpmk/index.blade.php` — Mengubah tombol edit menjadi biru `btn-outline-primary`.
- `resources/views/livewire/peserta-kelas/index.blade.php` — Menata dropdown filter kelas fleksibel penuh ke badge jadwal di kanan.
- `resources/views/livewire/peserta-kelas/create.blade.php` — Menyamakan warna badge kelas dengan badge MK (`bg-light`).
- `docs/note 2.md` — Dokumentasi serah terima sesi penyesuaian Sub-CPMK dan Peserta Kelas.

### File yang Tidak Diubah:
- Komponen backend `app/Livewire/SubCpmk/*` & `app/Livewire/PesertaKelas/*`.
- View blade create/edit Sub-CPMK.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Tampilan Modul Input Nilai

Tanggal: 24 November 2026  
Topik: Mengubah Warna Tautan Kembali Menjadi Warna Standar dan Menghapus Badge pada Bobot CPMK  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Warna Tautan Kembali Diubah Menjadi Warna Standar:**
   - Pada form input nilai massal ([resources/views/livewire/nilai/input.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/nilai/input.blade.php)) dan form edit nilai per mahasiswa ([resources/views/livewire/nilai/edit.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/nilai/edit.blade.php)), tautan navigasi `Kembali ke Halaman Input Nilai` yang sebelumnya berwarna biru terang (`text-primary`) diganti menjadi warna standar netral/abu-abu (`text-secondary small`), konsisten dengan modul lainnya (Kelas, Peserta Kelas, dan CPMK).

2. **Penghapusan Badge Abu-abu pada Persentase Bobot CPMK:**
   - Pada halaman daftar input nilai ([resources/views/livewire/nilai/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/nilai/index.blade.php)), elemen lencana `<span class="badge bg-secondary">...</span>` pada bagian "Bobot CPMK (dari asesmen):" dihapus dan diganti menjadi teks biasa tebal `<strong class="text-dark">{{ $asesmens->sum('bobot_persentase') }}%</strong>`, sehingga tidak terlihat seperti label/tombol dan informasi terlihat bersih.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Tautan Terlalu Menarik Perhatian & Badge Bobot Tidak Konsisten
- **Masalah & Gejala:**
  - Tautan kembali pada form input/edit nilai menggunakan `text-primary` yang membuat warna biru terlalu dominan dan kontras dibanding navigasi form lainnya.
  - Angka persentase bobot CPMK dibungkus dalam `badge bg-secondary` yang menyerupai tag/label tombol, padahal hanya teks informasi nilai bobot.
- **Penyebab (Root Cause):**
  - Pemilihan elemen Bootstrap `badge` dan warna `text-primary` yang belum diselaraskan dengan konvensi desain modul lainnya.
- **Solusi & Implementasi:**
  - Mengubah kelas tautan kembali menjadi `text-secondary small`.
  - Mengganti pembungkus badge pada persentase bobot dengan tag teks tebal semantik `<strong>`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Spesifik Input Nilai (`NilaiTest`):** **16 passed, 77 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **234 passed, 1071 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/nilai/input.blade.php` — Mengubah tautan kembali menjadi `text-secondary small`.
- `resources/views/livewire/nilai/edit.blade.php` — Mengubah tautan kembali menjadi `text-secondary small`.
- `resources/views/livewire/nilai/index.blade.php` — Menghapus badge abu-abu pada persentase Bobot CPMK menjadi teks tebal biasa.
- `docs/note 2.md` — Dokumentasi serah terima sesi penyesuaian Input Nilai.

### File yang Tidak Diubah:
- Komponen backend `app/Livewire/Nilai/*`.
- File tes `tests/Feature/NilaiTest.php`.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---

# Catatan Serah Terima Sesi Pengerjaan — Perapihan Page Navigation & Penataan Checkbox CPL Terkait Mata Kuliah

Tanggal: 25 November 2026  
Topik: Standardisasi Template Pagination Livewire Bootstrap & Perapihan Pembungkus Kanan Semua Tabel, Serta Penataan Flexbox Checkbox CPL Terkait pada Form Mata Kuliah  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Pembuatan Template Pagination Livewire Kustom (`resources/views/vendor/livewire/bootstrap.blade.php`):**
   - Meng-override view default pagination Livewire 4 (`vendor/livewire/livewire/src/Features/SupportPagination/views/bootstrap.blade.php`) yang menyertakan container `justify-content-sm-between` dan teks `Showing X to Y of Z results` ganda.
   - Template baru hanya merender daftar tombol pagination Bootstrap murni (`<nav><ul class="pagination pagination-sm mb-0 justify-content-center justify-content-md-end">...</ul></nav>`), sehingga bersih, kompak, dan menghilangkan teks ganda di sisi kanan.

2. **Perapihan & Penyelarasan Wadah Pagination di Seluruh 11 Tabel Index Modul:**
   - Memperbaiki typo kelas Bootstrap `justify-md-end` menjadi `justify-content-md-end` pada kolom pembungkus pagination kanan di modul CPL, Mata Kuliah, CPMK (Admin & Dosen), Mahasiswa, Dosen, dan Pengguna sehingga tombol pagination benar-benar merapat ke kanan pada layar medium ke atas (`>= 768px`) dan di tengah pada layar ponsel.
   - Menyelaraskan struktur footer tabel pada modul Kelas, Peserta Kelas, dan Input Nilai agar seragam menggunakan grid Bootstrap 2-kolom:
     - Kiri (`col-12 col-md-6 text-center text-md-start`): Teks informasi `Showing X to Y of Z entries`.
     - Kanan (`col-12 col-md-6 d-flex justify-content-center justify-content-md-end`): Tombol pagination `$list->links()`.
     - Pembungkus: `row align-items-center g-2 mt-3 pt-2 border-top`.

3. **Perbaikan Tampilan Checkbox CPL Terkait pada Form Tambah & Edit Mata Kuliah:**
   - Memperbaiki item checkbox CPL Terkait pada [resources/views/livewire/mata-kuliah/create.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mata-kuliah/create.blade.php) dan [resources/views/livewire/mata-kuliah/edit.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/mata-kuliah/edit.blade.php) dengan menghapus sepenuhnya kelas `.form-check` pada kontainer agar terbebas dari aturan bawaan Bootstrap/AdminLTE (`float: left` dan `margin-left: -1.5em`).
   - Menerapkan struktur flexbox terisolasi:
     - Kontainer: `div.d-flex.align-items-start.gap-2.mb-2`.
     - Kotak Checkbox: `input.form-check-input.flex-shrink-0.mt-1` dengan `float: none; margin: 0.25rem 0 0 0; cursor: pointer;`.
     - Label: `label.small.text-dark.mb-0.lh-base.text-break.flex-grow-1` dengan `cursor: pointer;`.
   - Menjalankan `php artisan view:clear` untuk membersihkan cache tampilan view terkompilasi Blade di `storage/framework/views`.
   - Mengatasi masalah teks rumusan CPL yang panjang turun ke bawah lalu menimpa/tumpang tindih dengan checkbox atau item lain. Seluruh baris teks kini berada rapi di kolom kanan checkbox dengan jarak antar-item yang konsisten.

4. **Pengujian Menyeluruh & Pemformatan Kode:**
   - Menjalankan `php artisan test`: seluruh 238 tests lulus (1091 assertions, 0 failed).
   - Menjalankan Laravel Pint (`vendor/bin/pint --format agent`): lolos pemformatan standar.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Tombol Navigasi Halaman (Page Navigation) di Sisi Kanan Bawah Tabel Tidak Rapi di Semua Modul
- **Masalah & Gejala:**
  - Di sebelah kanan bawah tabel, tombol nomor halaman dan panah *Previous/Next* bertumpukan dengan teks *"Showing X to Y of Z results"*.
  - Di beberapa modul, tombol pagination tetap berada di posisi tengah (*center*) meskipun dibuka pada layar lebar (desktop), tidak merapat ke sisi kanan.
- **Penyebab (Root Cause):**
  1. Template pagination bawaan Livewire (`Features/SupportPagination/views/bootstrap.blade.php`) menyertakan elemen teks keterangan *showing* di dalam kontainernya sendiri. Karena view tabel kita sudah memiliki keterangan *showing* di kolom kiri, keterangan tersebut muncul dua kali dan bertabrakan dengan tombol-tombol halaman.
  2. Terdapat kekeliruan penamaan kelas CSS pada pembungkus kolom kanan: ditulis `justify-md-end` (tidak valid di Bootstrap 5) alih-alih `justify-content-md-end`. Akibatnya aturan `justify-content-center` aktif secara permanen di seluruh ukuran layar.
  3. Beberapa modul (Kelas, Peserta Kelas, Nilai) menggunakan flexbox sederhana tanpa grid bootstrap terstruktur sehingga tata letak tidak simetris.
- **Solusi & Implementasi:**
  1. Membuat view kustom [resources/views/vendor/livewire/bootstrap.blade.php](file:///d:/coding/sim-obe/resources/views/vendor/livewire/bootstrap.blade.php) yang memangkas teks bawaan Livewire dan hanya menghasilkan komponen `<nav><ul class="pagination pagination-sm mb-0 ...">...</ul></nav>`.
  2. Mengoreksi kelas flex pembungkus menjadi `justify-content-center justify-content-md-end` di seluruh 11 view index tabel.
  3. Menstandarkan struktur wadah bawah tabel menjadi `row align-items-center g-2 mt-3 pt-2 border-top` dengan `col-12 col-md-6` simetris kiri dan kanan.

---

### Kendala 2: Checkbox CPL Terkait pada Form Tambah/Edit Mata Kuliah Saling Tumpang Tindih Saat Rumusan Panjang
- **Masalah & Gejala:**
  - Ketika deskripsi rumusan CPL cukup panjang (terdiri dari 2 baris kalimat atau lebih), baris kalimat berikutnya turun ke bawah dan saling menimpa atau menabrak kotak checkbox dan elemen di bawahnya di dalam kartu scroll CPL Terkait.
- **Penyebab (Root Cause):**
  - Implementasi sebelumnya menggunakan `.form-check` bawaan Bootstrap yang mengandalkan `float: left` dan margin negatif pada checkbox (`margin-left: -1.5em`). Di dalam kontainer scroll (`overflow-y: auto`), float ini menyebabkan *layout collapse* ketika teks mengalir lebih dari satu baris, sehingga teks masuk ke bawah checkbox dan batas tinggi antar item menjadi kacau.
- **Solusi & Implementasi:**
  - Menghapus kelas `.form-check` sepenuhnya dari pembungkus agar tidak mewarisi perilaku `float` dan margin negatif.
  - Mengubah kontainer pilihan CPL menjadi flexbox murni: `d-flex align-items-start gap-2 mb-2`.
  - Memberi checkbox sifat `flex-shrink-0 mt-1` serta `style="cursor: pointer; float: none; margin: 0.25rem 0 0 0;"` agar kotak checkbox selalu berada di baris pertama, tidak mengecil, dan tidak bergeser ke kiri.
  - Memberi label kelas `small text-dark mb-0 lh-base text-break flex-grow-1` dengan gaya kursor pointer, sehingga teks deskripsi mengalir rapi di kolom teks tersendiri dengan jarak baris (`line-height`) yang proporsional tanpa saling tumpang tindih.
  - Membersihkan cache tampilan view terkompilasi Blade melalui `php artisan view:clear`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **238 passed, 1091 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint (`{"tool":"pint","result":"passed"}`).

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `resources/views/vendor/livewire/bootstrap.blade.php` (Template pagination kustom Bootstrap 5 untuk Livewire)

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/cpl/index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/mata-kuliah/index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/cpmk/index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/cpmk/dosen-index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/sub-cpmk/index.blade.php` (Penyelarasan border dan padding container pagination)
- `resources/views/livewire/kelas/index.blade.php` (Standardisasi struktur 2-kolom footer pagination)
- `resources/views/livewire/peserta-kelas/index.blade.php` (Standardisasi struktur 2-kolom footer pagination)
- `resources/views/livewire/nilai/index.blade.php` (Standardisasi struktur 2-kolom footer pagination)
- `resources/views/livewire/mahasiswa/index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/dosen/index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/pengguna/index.blade.php` (Perbaikan pembungkus pagination kanan `justify-content-md-end`)
- `resources/views/livewire/mata-kuliah/create.blade.php` (Tata letak flexbox checkbox CPL Terkait)
- `resources/views/livewire/mata-kuliah/edit.blade.php` (Tata letak flexbox checkbox CPL Terkait)
- `docs/note 2.md` (Catatan serah terima sesi pengerjaan)

### File yang Tidak Diubah:
- Komponen backend PHP Livewire (`app/Livewire/*`) dan model Eloquent tetap utuh.
- Seluruh file migrasi dan database tidak disentuh.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Implementasi Pulihkan dan Hapus Permanen Data Terhapus (Kelola CPMK & Kelola Sub-CPMK)

Tanggal: 25 November 2026  
Topik: Implementasi Fungsionalitas Pulihkan dan Hapus Permanen untuk Data Soft Delete di Modul Kelola CPMK (Aktor Admin) dan Kelola Sub-CPMK (Aktor Dosen Koordinator MK) Sesuai PRD Parsial KF-TRH-01 s.d. KF-TRH-10  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **KF-TRH-01: Soft Delete CPMK Menggunakan Satu Nilai Waktu Identik:**
   - Memperbarui method `delete()` pada `App\Livewire\Cpmk\Index` agar saat CPMK memiliki riwayat nilai evaluasi (`hasNilai() == true`), dibuat satu nilai waktu seragam di awal transaksi (`$waktu = now();`).
   - Nilai waktu ini diterapkan seragam pada baris `sub_cpmk` aktif (`whereNull('deleted_at')`), baris `asesmen` aktif (`whereNull('deleted_at')`), dan baris `cpmk`.
   - Data anak yang sebelumnya telah terhapus lebih dulu tidak disentuh sehingga nilai `deleted_at`-nya tetap utuh.

2. **KF-TRH-02 & KF-TRH-05: Tab "Aktif | Terhapus" pada Kelola CPMK & Kelola Sub-CPMK:**
   - Menambahkan navigasi Tab Bootstrap `Aktif | Terhapus` di atas tabel pada `resources/views/livewire/cpmk/index.blade.php` dan `resources/views/livewire/sub-cpmk/index.blade.php`.
   - Menambahkan properti Livewire `$tab = 'aktif'` dan method `setTab(string $tab)` dengan reset pagination.
   - Tab Terhapus CPMK menampilkan kolom: `KODE CPMK`, `RUMUSAN CPMK`, `CPL TERKAIT`, `WAKTU DIHAPUS`, dan `AKSI` (Pulihkan, Hapus Permanen).
   - Tab Terhapus Sub-CPMK menampilkan kolom: `KODE SUB-CPMK`, `RUMUSAN INDIKATOR SUB-CPMK`, `WAKTU DIHAPUS`, dan `AKSI` (Pulihkan, Hapus Permanen).
   - Menampilkan teks *"Tidak ada data terhapus."* secara tepat saat data di tab terhapus kosong.
   - Sesuai KF-TRH-05 (Keputusan P2 opsi a), Sub-CPMK terhapus yang CPMK induknya juga terhapus otomatis tersembunyi karena dropdown pilihan CPMK hanya memuat CPMK aktif.

3. **KF-TRH-03: Pulihkan CPMK (Aktor Admin):**
   - Menambahkan modal dialog konfirmasi Ya/Tidak persis sesuai PRD: *"Pulihkan CPMK [kode]? Asesmen dan nilainya akan kembali masuk ke rapor dan total bobot MK."*
   - Memvalidasi keterdaftaran `kode_cpl` milik CPMK pada tabel `mk_cpl` untuk mata kuliah terkait. Jika belum terdaftar, pemulihan ditolak dengan flash error persis: *"CPL belum terdaftar pada MK ini. Tambahkan CPL pada Kelola Mata Kuliah."* tanpa ada perubahan data.
   - Jika lolos, dalam satu transaksi database dilakukan pemulihan kaskade: `deleted_at = null` pada CPMK, serta seluruh baris `asesmen` dan `sub_cpmk` anaknya yang memiliki `deleted_at` **sama persis** dengan CPMK. Data anak yang terhapus di waktu berbeda tetap berada dalam status terhapus.
   - Pesan sukses persis: *"CPMK [kode] berhasil dipulihkan beserta [x] asesmen dan [y] Sub-CPMK."*

4. **KF-TRH-04: Hapus Permanen CPMK (Aktor Admin):**
   - Menambahkan modal dialog konfirmasi hapus permanen yang menghitung dan menampilkan jumlah nilai mahasiswa terdampak ($N$) dengan teks peringatan persis: *"Hapus permanen CPMK [kode]? Seluruh asesmen, Sub-CPMK, dan [N] nilai mahasiswa pada CPMK ini akan dihapus permanen dan tidak dapat dipulihkan. Ketik kode CPMK untuk melanjutkan."*
   - Tombol konfirmasi di UI dan server menolak eksekusi bila ketikan kode CPMK tidak cocok persis.
   - Dalam satu transaksi database (force delete kaskade): menghapus `nilai_asesmen` pada asesmen CPMK, seluruh baris `asesmen` (termasuk yang soft delete), seluruh baris `sub_cpmk` (termasuk yang soft delete lebih dulu), dan baris `cpmk`.
   - Kode CPMK dan Sub-CPMK yang telah dihapus permanen bebas dipakai ulang. Pesan sukses persis: *"Data berhasil dihapus permanen."*

5. **KF-TRH-06: Pulihkan Sub-CPMK (Aktor Dosen Koordinator MK):**
   - Aksi pulihkan dieksekusi langsung tanpa dialog konfirmasi.
   - Validasi server-side: Dosen yang login harus merupakan koordinator MK terkait (`matakuliah.id_dosen_kordinator = dosen login`).
   - Jika CPMK induk masih terhapus, pemulihan ditolak dengan pesan persis: *"Sub-CPMK tidak dapat dipulihkan karena CPMK induknya masih terhapus. Pulihkan CPMK terlebih dahulu."*
   - Jika CPMK induk aktif, memulihkan Sub-CPMK tersebut (`deleted_at = null`) dengan pesan sukses persis: *"Data berhasil dipulihkan."*

6. **KF-TRH-07: Hapus Permanen Sub-CPMK (Aktor Dosen Koordinator MK):**
   - Menambahkan modal dialog konfirmasi Ya/Tidak persis: *"Hapus permanen Sub-CPMK [kode]? Data tidak dapat dipulihkan."*
   - Mengeksekusi `forceDelete()` pada baris `sub_cpmk` dengan validasi otorisasi Dosen Koordinator. Pesan sukses persis: *"Data berhasil dihapus permanen."*

7. **KF-TRH-08: Validasi Kode Bentrok pada Tambah CPMK & Sub-CPMK:**
   - Pada `App\Livewire\Cpmk\Create`, penambahan CPMK dengan kode yang sama dengan baris soft delete ditolak dengan pesan: *"Kode [kode] sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu."*
   - Pada `App\Livewire\SubCpmk\Create`, penambahan Sub-CPMK dengan kode yang sama dengan baris soft delete ditolak dengan pesan: *"Kode [kode] sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu."*

8. **KF-TRH-09: Kunci `kode_sub_cpmk` Saat Edit Sub-CPMK:**
   - Memastikan form edit menampilkan kode secara read-only dan penegakan di server pada `App\Livewire\SubCpmk\Edit` hanya mengizinkan pembaruan kolom `indikator`.

9. **KF-TRH-10: Atomisitas dan Penanganan Kegagalan Transaksi:**
   - Seluruh operasi kaskade (KF-TRH-01, KF-TRH-03, KF-TRH-04) dibungkus dalam `DB::transaction`. Jika terjadi kegagalan sistem, seluruh operasi di-rollback penuh dan menampilkan pesan persis: *"Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi."*

10. **Pembuatan Automated Feature Test Menyeluruh:**
    - Membuat file pengujian baru `tests/Feature/PemulihanDataTerhapusTest.php` yang memverifikasi ke-10 kebutuhan fungsional (14 test cases, 55 assertions, 100% lulus).

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Relasi Eloquent `belongsTo` Mengembalikan Null Saat Model Induk Berstatus Soft Delete
- **Masalah & Gejala:**
  Saat Sub-CPMK terhapus hendak dipulihkan, pemanggilan `$subCpmk->cpmk?->matakuliah?->id_dosen_kordinator` menghasilkan `null`, yang menyebabkan pemeriksaan otorisasi memicu `abort(403)` secara keliru meskipun dosen yang login adalah koordinator MK yang sah.
- **Penyebab (Root Cause):**
  Relasi bawaan Laravel Eloquent `belongsTo(Cpmk::class, ...)` menyaring baris `whereNull('deleted_at')` secara implisit. Ketika CPMK induk sedang dalam status soft delete, pemanggilan properti relasi dinamis `$subCpmk->cpmk` mengembalikan `null`.
- **Solusi & Implementasi:**
  Menggunakan query eksplisit dengan `withTrashed()`:
  `$cpmk = Cpmk::withTrashed()->with('matakuliah')->find($subCpmk->kode_cpmk);`
  sehingga data relasi matakuliah dan dosen koordinator tetap terbaca utuh untuk otorisasi server-side, sekaligus menyediakan status `$cpmk->trashed()` untuk validasi aturan bisnis KF-TRH-06.

---

### Kendala 2: Mass Assignment Eloquent Mengabaikan `deleted_at` pada Operasi Soft Delete Kaskade
- **Masalah & Gejala:**
  Saat mengeksekusi `$cpmk->update(['deleted_at' => $waktu])`, nilai `deleted_at` tidak tersimpan ke database dan model CPMK tetap berstatus aktif (`trashed() == false`).
- **Penyebab (Root Cause):**
  Atribut `deleted_at` tidak termasuk dalam array `$fillable` pada `Cpmk.php`, sehingga Eloquent secara diam-diam (*silently*) membuang atribut tersebut saat dipanggil via `update()`.
- **Solusi & Implementasi:**
  Menetapkan nilai secara langsung pada atribut model lalu menyimpannya:
  `$cpmk->deleted_at = $waktu; $cpmk->save();`
  serta untuk baris relasi menggunakan `DB::table('asesmen')->where(...)->update(['deleted_at' => $waktu])` dan `DB::table('sub_cpmk')->where(...)->update(['deleted_at' => $waktu])`. Dengan demikian, seluruh entitas tersimpan dengan nilai timestamp identik sampai tingkat detik.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Fitur Pemulihan Data Terhapus (`PemulihanDataTerhapusTest`):** **14 passed, 55 assertions** (100% passed).
- **Pengujian Fitur Terkait (`CpmkTest` & `SubCpmkTest`):**
  - `CpmkTest`: **47 passed, 199 assertions** (100% passed).
  - `SubCpmkTest`: **22 passed, 82 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **252 passed, 1146 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint (`{"tool":"pint","result":"passed"}`).

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/Cpmk/Index.php` (Soft delete satu waktu KF-TRH-01, pulihkan CPMK KF-TRH-03, hapus permanen CPMK KF-TRH-04, tab terhapus KF-TRH-02).
- `resources/views/livewire/cpmk/index.blade.php` (Tab Aktif | Terhapus, tabel data terhapus, modal pulihkan CPMK, modal hapus permanen CPMK).
- `app/Livewire/Cpmk/Create.php` (Validasi kode bentrok dengan soft delete KF-TRH-08).
- `app/Livewire/SubCpmk/Index.php` (Tab terhapus KF-TRH-05, pulihkan Sub-CPMK KF-TRH-06, hapus permanen Sub-CPMK KF-TRH-07).
- `resources/views/livewire/sub-cpmk/index.blade.php` (Tab Aktif | Terhapus, tabel Sub-CPMK terhapus, modal hapus permanen Sub-CPMK).
- `app/Livewire/SubCpmk/Create.php` (Validasi kode bentrok dengan soft delete KF-TRH-08).
- `app/Livewire/SubCpmk/Edit.php` (Kunci kode_sub_cpmk di server KF-TRH-09).
- `docs/note 2.md` (Catatan serah terima sesi pengerjaan).

### File Baru (*New Files*):
- `tests/Feature/PemulihanDataTerhapusTest.php` (14 skenario uji otomatis mencakup seluruh kriteria penerimaan KF-TRH-01 sampai KF-TRH-10).

### File yang Tidak Diubah:
- Database dan skema migrasi tidak diubah (struktur kolom `deleted_at` sudah ada pada `cpmk`, `sub_cpmk`, `asesmen`).
- Tidak ada penambahan route baru di `routes/web.php`.
- Model Eloquent tetap utuh.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Preservasi State Pilihan MK & CPMK saat Refresh (Kelola Sub-CPMK)

Tanggal: 26 November 2026  
Topik: Sinkronisasi URL Query String (`#[Url]`) pada Modul Kelola Sub-CPMK  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan
1. **Binding Query String Menggunakan Atribut Modern Livewire 3/4 (`#[Url]`):**
   - Menggantikan konfigurasi lama `protected $queryString` pada `app/Livewire/SubCpmk/Index.php` dengan atribut `#[Url(as: 'kode_mk')]` pada properti `$selectedMk` dan `#[Url(as: 'kode_cpmk')]` pada properti `$selectedCpmk`.
   - Mengikat properti `$search` dan `$perPage` dengan `#[Url]`.
2. **Penyesuaian Logika `mount()` & `syncSelectedCpmk()`:**
   - Memprioritaskan nilai `$this->selectedMk` yang telah dibaca dari URL query string sehingga saat peramban di-refresh, pilihan mata kuliah tidak di-reset ke data nomor satu (`$coordinatedMks->first()`).
   - Mempertahankan `$this->selectedCpmk` yang dibaca dari URL query string (`kode_cpmk`) agar CPMK yang dipilih tetap aktif setelah refresh.
   - Mengosongkan `$this->selectedCpmk` saat dosen sengaja mengganti mata kuliah di dropdown (`updatedSelectedMk()`), sehingga otomatis memilih CPMK pertama dari MK yang baru dipilih.
3. **Pengujian Fitur (`tests/Feature/SubCpmkTest.php`):**
   - Menambahkan test case `selected MK and CPMK are preserved from query string on mount and refresh`.
4. **Penyempurnaan Teks Notifikasi Pulihkan CPMK (`app/Livewire/Cpmk/Index.php`):**
   - Menghilangkan redundansi kata "CPMK" ganda saat kode CPMK sudah berawalan "CPMK", sehingga formatnya rapi: `"CPMK011 berhasil dipulihkan beserta [x] asesmen dan [y] Sub-CPMK."`
5. **Keputusan Integritas Sistem (Pilihan A):**
   - Tetap mempertahankan alur yang ada saat ini untuk Hapus Permanen Sub-CPMK di tab Terhapus oleh Dosen Koordinator karena Sub-CPMK tidak memiliki bobot/nilai sehingga aman dihapus permanen tanpa mengganggu integritas database.

---

## 2. Hasil Pengujian & Verifikasi
- **Pengujian SubCpmkTest:** **23 passed, 86 assertions** (100% passed).
- **Pengujian PemulihanDataTerhapusTest:** **14 passed, 55 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **253 passed, 1150 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint.

---

## 3. Daftar File yang Terlibat
### File yang Diubah (*Modified Files*):
- `app/Livewire/SubCpmk/Index.php` (Penggunaan `#[Url]` dan perbaikan logika `mount()` & `syncSelectedCpmk()`).
- `app/Livewire/Cpmk/Index.php` (Penyempurnaan teks notifikasi sukses pulihkan CPMK).
- `tests/Feature/SubCpmkTest.php` (Penambahan skenario uji preservasi state saat refresh).
- `tests/Feature/PemulihanDataTerhapusTest.php` (Penyesuaian assertion notifikasi pulihkan CPMK).
- `docs/note 2.md` (Catatan serah terima sesi).

### File yang Tidak Diubah:
- Seluruh view Blade, modul lainnya, database, dan file migrasi tetap utuh.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Tampilan Kode Sub-CPMK (Teks Biasa Tanpa Badge)

Tanggal: 26 November 2026  
Topik: Penghapusan Badge pada Kode Sub-CPMK Menjadi Teks Biasa Semibold di Modul Kelola Sub-CPMK  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Penghapusan Badge Kode Sub-CPMK pada Tabel Aktif:**
   - Pada tabel Kelola Sub-CPMK ([resources/views/livewire/sub-cpmk/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/sub-cpmk/index.blade.php)), lencana kotak biru `badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 ...` pada kolom Kode Sub-CPMK dihapus dan diubah menjadi teks biasa semibold: `<td class="fw-semibold">{{ $item->kode_sub_cpmk }}</td>`.

2. **Penghapusan Badge Kode Sub-CPMK pada Tabel Data Terhapus:**
   - Pada tabel tab Terhapus ([resources/views/livewire/sub-cpmk/index.blade.php](file:///d:/coding/sim-obe/resources/views/livewire/sub-cpmk/index.blade.php)), lencana abu-abu `badge bg-secondary-subtle text-dark border ...` pada kolom Kode Sub-CPMK diselaraskan menjadi teks biasa semibold: `<td class="fw-semibold">{{ $item->kode_sub_cpmk }}</td>`.

3. **Penghapusan Badge Kode Entitas pada Modal Konfirmasi Hapus Sub-CPMK:**
   - Pada dialog konfirmasi hapus Sub-CPMK, rincian "Kode Entitas" diubah dari `badge bg-secondary-subtle text-dark border` menjadi teks tebal biasa: `<span class="fw-semibold text-dark">{{ $deleteKodeSubCpmk }}</span>`, seragam dengan tampilan rincian Mata Kuliah di sampingnya.

4. **Pembersihan Cache View & Pengujian:**
   - Menjalankan pembersihan cache tampilan terkompilasi Blade melalui `php artisan view:clear`.
   - Menjalankan `php artisan test --filter=SubCpmkTest`: 23 passed, 86 assertions.
   - Menjalankan `php artisan test` (seluruh suite): 253 passed, 1150 assertions (100% passed, 0 failed).
   - Memastikan standar gaya kode Laravel Pint (`./vendor/bin/pint --format agent`): lolos (`passed`).

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Tampilan Badge pada Kode Sub-CPMK Kontras dan Tidak Konsisten dengan Modul Lainnya
- **Masalah & Gejala:**
  - Kode Sub-CPMK di tabel aktif dibungkus dalam lencana biru (`badge bg-primary ...`) dan di tab terhapus dibungkus lencana abu-abu (`badge bg-secondary-subtle ...`), yang membuat tampilan menyerupai label/tombol dan tidak konsisten dengan modul CPL, Mata Kuliah, dan CPMK yang sudah distandardisasi menjadi teks biasa.
- **Penyebab (Root Cause):**
  - Implementasi awal pada saat pembuatan modul Sub-CPMK mengikuti template badge Bootstrap.
- **Solusi & Implementasi:**
  - Menghilangkan seluruh elemen `<span>` berkelas `badge ...` pada kolom Kode Sub-CPMK dan menggantinya dengan teks semibold `<td class="fw-semibold">{{ $item->kode_sub_cpmk }}</td>`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian SubCpmkTest:** **23 passed, 86 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **253 passed, 1150 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint (`{"tool":"pint","result":"passed"}`).

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `resources/views/livewire/sub-cpmk/index.blade.php` (Pengubahan tampilan Kode Sub-CPMK pada tabel aktif, tabel terhapus, dan modal hapus menjadi teks biasa semibold).
- `docs/note 2.md` (Pencatatan dokumentasi serah terima sesi pengerjaan).

### File yang Tidak Diubah:
- `resources/views/livewire/sub-cpmk/create.blade.php` & `resources/views/livewire/sub-cpmk/edit.blade.php`.
- Komponen backend `app/Livewire/SubCpmk/*`.
- Seluruh modul lain, skema database, dan migrasi tetap utuh.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Preservasi State Sub-CPMK, Notifikasi Pulihkan CPMK, SOP Hapus Data, & Panduan Struktur Source Code

Tanggal: 30 November 2026  
Topik: Preservasi Query URL Sub-CPMK saat Refresh, Perbaikan Redundansi Notifikasi Restore CPMK, Penambahan SOP Hapus Data Kelas & Mata Kuliah, serta Pembuatan Panduan Struktur Source Code & Arsitektur SIM OBE  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Preservasi State Query String Modul Sub-CPMK saat Refresh (F5):**
   - Mengganti properti warisan `protected $queryString` dengan atribut modern Livewire 4 `#[Url(as: 'kode_mk')]` pada `$selectedMk` dan `#[Url(as: 'kode_cpmk')]` pada `$selectedCpmk` di `app/Livewire/SubCpmk/Index.php`.
   - Menyesuaikan method `mount()` dan `syncSelectedCpmk()` agar memprioritaskan parameter query URL yang sudah ada sehingga saat browser di-refresh, pilihan Mata Kuliah dan CPMK tidak ter-reset ke item pertama (`first()`).
   - Menambahkan pengujian otomatis di `tests/Feature/SubCpmkTest.php` untuk memastikan state query string terpelihara saat inisialisasi awal maupun *refresh*.

2. **Perbaikan Redundansi Teks Notifikasi Pemulihan CPMK (Pilihan 1):**
   - Menghilangkan redundansi kata "CPMK" ganda pada notifikasi pemulihan data terhapus di `app/Livewire/Cpmk/Index.php` melalui pengecekan prefix:
     `$prefix = str_starts_with($cpmk->kode_cpmk, 'CPMK') ? '' : 'CPMK ';`
     sehingga menghasilkan kalimat `"CPMK011 berhasil dipulihkan..."` alih-alih `"CPMK CPMK011..."`.
   - Menyelaraskan aseri pada `tests/Feature/PemulihanDataTerhapusTest.php`.

3. **Keputusan Domain Sub-CPMK pada Tab Terhapus (Pilihan A):**
   - Mempertahankan hak Dosen Koordinator MK untuk melakukan *force delete* pada tab data Sub-CPMK terhapus karena Sub-CPMK tidak memiliki nilai maupun bobot evaluasi, sehingga penghapusan permanennya aman dan tidak merusak integritas penilaian.

4. **Penambahan SOP 7 & SOP 8 pada Panduan Alur Data & Soft Delete:**
   - Memperbarui `docs/panduan-alur-data-dan-soft-delete-sim-obe.html` dengan menambahkan:
     - **SOP 7: Menghapus Data Kelas Mata Kuliah (Aktor: Admin)** — Syarat mutlak: belum memiliki data peserta kelas / KRS pada tabel `kuliah`.
     - **SOP 8: Menghapus Data Mata Kuliah (Aktor: Admin)** — Syarat mutlak: bersih dari kelas (tabel `kelas`), bersih dari CPMK aktif, dan bersih dari CPMK terhapus (wajib *force delete* di tab Terhapus terlebih dahulu).
   - Memperbaiki sintaks label Mermaid v10 (`-->|"label"|`) dan mengganti string LaTeX mentah (`$\le$`, `$\rightarrow$`) menjadi entitas HTML standar (`&le;`, `&rarr;`).

5. **Pembuatan Dokumen Panduan Struktur Source Code & Arsitektur SIM OBE:**
   - Membuat file panduan komprehensif `docs/panduan-struktur-source-code-sim-obe.html` dan artefak markdown `panduan-struktur-source-code-sim-obe.md`.
   - Menguraikan:
     - Diagram alir arsitektur & siklus eksekusi (*Client* &harr; *Livewire 4 Lifecycle* &harr; *Middleware Pipeline* &harr; *Eloquent Models* &harr; *MySQL* &harr; *Blade Diff*).
     - Peta struktur direktori proyek berbasis blok kode berjenjang (`<pre class="code-block">` dengan `white-space: pre !important;`).
     - Pemetaan 12 Model Eloquent ERD V8 beserta aturan integritas bisnis dan *SoftDeletes*.
     - Matriks 12 modul komponen Livewire 4 beserta pasangan view Blade-nya.
     - Layout Blade dan integrasi kerangka AdminLTE 4 (Bootstrap 5.3.8).
     - Penataan rute dan RBAC bernomor pada baris baru terpisah (Nomor 1 s.d. 6).
     - Rangkuman pengujian otomatis Pest (253 tests lulus 100%, 1150 aseri).

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Dropdown Sub-CPMK Ter-reset ke Pilihan Pertama saat Halaman Di-refresh
- **Masalah & Gejala:**
  Saat pengguna memilih Mata Kuliah dan CPMK tertentu di halaman Kelola Sub-CPMK lalu menekan F5 (refresh), filter kembali memilih item pertama dari koleksi MK.
- **Penyebab (Root Cause):**
  Implementasi lama menggunakan `protected $queryString` bawaan Livewire 3 yang tidak selalu reaktif menyinkronkan state ke browser URL pada Livewire 4, dan method `mount()` selalu meng-assign `$this->selectedMk = $matakuliahList->first()?->kode_mk`.
- **Solusi & Implementasi:**
  Menggunakan atribut modern Livewire 4 `#[Url(as: 'kode_mk')]` dan `#[Url(as: 'kode_cpmk')]` serta mengecek `$targetMk = $kode_mk ?: $this->selectedMk` sebelum mengambil fallback `first()`.

### Kendala 2: Blok Kode Pohon Direktori & Rute Saling Menyambung ke Samping
- **Masalah & Gejala:**
  Tampilan struktur direktori dan cuplikan rute pada file HTML panduan arsitektur tampak runtuh menjadi satu baris panjang tanpa jeda baris (*newline*).
- **Penyebab (Root Cause):**
  Elemen pembungkus menggunakan tag `<div>` biasa dan properti CSS `.code-block` belum mendeklarasikan `white-space: pre;`, sehingga parser peramban memperlakukan karakter ganti baris sebagai spasi tunggal.
- **Solusi & Implementasi:**
  Menambahkan aturan CSS `white-space: pre !important;`, `overflow-x: auto;`, dan `tab-size: 4;` serta mengubah tag pembungkus menjadi `<pre class="code-block">`. Selain itu, merombak bagian Routing & RBAC menjadi kartu-kartu bernomor terpisah (Nomor 1 s.d. 6) dengan setiap rute dan sub-nomor berada di baris baru.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian SubCpmkTest:** **23 passed, 86 assertions** (100% passed).
- **Pengujian PemulihanDataTerhapusTest:** **14 passed, 82 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **253 passed, 1150 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint):** Lolos pemformatan standar Laravel Pint (`{"tool":"pint","result":"passed"}`).

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/SubCpmk/Index.php` (Penggunaan atribut `#[Url]` dan preservasi state query string).
- `app/Livewire/Cpmk/Index.php` (Pencegahan duplikasi prefix "CPMK" pada notifikasi pulihkan data).
- `docs/panduan-alur-data-dan-soft-delete-sim-obe.html` (Penambahan SOP 7 & SOP 8 hapus kelas & MK, perbaikan sintaks label Mermaid dan entitas HTML).
- `tests/Feature/SubCpmkTest.php` (Penambahan pengujian preservasi query string).
- `tests/Feature/PemulihanDataTerhapusTest.php` (Penyelarasan aseri pesan notifikasi pemulihan CPMK).
- `docs/panduan-struktur-source-code-sim-obe.html` (Perbaikan tampilan pohon direktori dan penataan rute RBAC bernomor per baris).
- `docs/note 2.md` (Pencatatan dokumentasi serah terima sesi pengerjaan).

### File Baru (*New Files*):
- `docs/panduan-struktur-source-code-sim-obe.html` (Panduan struktur source code dan arsitektur SIM OBE siap cetak).

### File yang Tidak Diubah:
- Seluruh kode backend modul lain, skema database, migrasi, dan konfigurasi sistem tetap utuh.

---

*Catatan: Sesuai batasan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Perbaikan Judul Halaman Ganda pada Role Dosen (Sub-CPMK & Input Nilai)

Tanggal: 8 Desember 2026  
Topik: Penyeragaman Judul Halaman di Layout Utama untuk Modul Dosen Koordinator (Sub-CPMK) dan Dosen Pengampu (Input Nilai)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Penambahan Parameter `title` Layout pada Komponen Livewire `SubCpmk`:**
   - `app/Livewire/SubCpmk/Index.php`: menambahkan `['title' => 'Kelola Indikator Sub-CPMK']` pada `->layout('layouts.app', ...)`.
   - `app/Livewire/SubCpmk/Create.php`: menambahkan `['title' => 'Tambah Indikator Sub-CPMK Baru']` pada `->layout('layouts.app', ...)`.
   - `app/Livewire/SubCpmk/Edit.php`: menambahkan `['title' => 'Edit Indikator Sub-CPMK']` pada `->layout('layouts.app', ...)`.

2. **Penghapusan Heading `<h4>` Judul Halaman Duplikat pada View Blade `sub-cpmk/*`:**
   - `resources/views/livewire/sub-cpmk/index.blade.php`: menghapus `<h4 class="fw-bold text-dark mb-0">Kelola Indikator Sub-CPMK</h4>` dan merapikan tombol `Tambah Sub-CPMK` menjadi rata kanan (`d-flex justify-content-end mb-3`) saat `$selectedCpmk` tersedia.
   - `resources/views/livewire/sub-cpmk/create.blade.php`: menghapus blok `<h4 class="fw-bold text-dark mb-0">Tambah Indikator Sub-CPMK Baru</h4>`.
   - `resources/views/livewire/sub-cpmk/edit.blade.php`: menghapus blok `<h4 class="fw-bold text-dark mb-0">Edit Indikator Sub-CPMK</h4>`.

3. **Penghapusan Heading `<h4>` Judul Halaman Duplikat pada View Blade `nilai/*`:**
   - `resources/views/livewire/nilai/index.blade.php`: menghapus `<h4 class="mb-0 fw-bold">Input Nilai</h4>` dan merapikan tombol `Input Nilai` menjadi rata kanan (`d-flex justify-content-end mb-3`).
   - `resources/views/livewire/nilai/input.blade.php`: menghapus `<h4 class="mb-1 fw-bold">Form Input Nilai</h4>` sambil mempertahankan subjudul konteks `Kelas: ... | CPMK: ...`.
   - `resources/views/livewire/nilai/edit.blade.php`: menghapus `<h4 class="mb-1 fw-bold">Edit Nilai Mahasiswa</h4>` sambil mempertahankan subjudul konteks `Mata Kuliah: ... | Kelas: ... | CPMK: ...`.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Judul Halaman Ganda pada Fitur Dosen Koordinator (Kelola Sub-CPMK) dan Dosen Pengampu (Input Nilai)
- **Masalah & Gejala:**
  1. Pada halaman **Kelola Indikator Sub-CPMK** (beserta form Tambah dan Edit-nya), header atas di `.app-content-header` tetap bertuliskan **`Dashboard`**, sedangkan di bawah garis pemisah muncul judul kedua **`Kelola Indikator Sub-CPMK`** (atau judul form Tambah/Edit).
  2. Pada halaman **Input Nilai** (daftar, `Form Input Nilai`, dan `Edit Nilai Mahasiswa`), judul muncul dua kali berturut-turut dengan teks yang sama (di header `.app-content-header` sebagai `<h3>` dan di dalam konten `$slot` sebagai `<h4>`).
- **Penyebab (Root Cause):**
  1. Layout utama `resources/views/layouts/app.blade.php` sudah merender judul halaman di `.app-content-header` melalui `<h3 class="mb-0 fw-bold">{{ $title ?? 'Dashboard' }}</h3>`.
  2. Komponen `SubCpmk\Index`, `SubCpmk\Create`, dan `SubCpmk\Edit` memanggil `->layout('layouts.app')` tanpa mengirim key `'title'`, sehingga layout menampilkan nilai fallback `'Dashboard'`.
  3. Di saat yang sama, seluruh view `sub-cpmk/{index,create,edit}.blade.php` dan `nilai/{index,input,edit}.blade.php` masih menuliskan heading `<h4>` judul halaman secara manual di dalam `$slot`, berbeda dari modul lain (`Cpmk\DosenIndex`, `PesertaKelas`, dan modul Admin) yang hanya mengandalkan `$title` di layout utama.
- **Solusi & Implementasi:**
  Menyeragamkan pola agar semua halaman menggunakan satu judul utama dari `$title` milik `layouts/app.blade.php`: mengirim `'title'` pada tiga komponen `SubCpmk` dan menghapus `<h4>` judul halaman duplikat pada enam view `sub-cpmk/*` dan `nilai/*` tanpa menghilangkan tombol aksi maupun subjudul konteks kelas/MK/CPMK.

---

## 3. Hasil Pengujian & Verifikasi
- **Pengujian `SubCpmkTest` (`php artisan test tests/Feature/SubCpmkTest.php`):** **23 passed, 86 assertions** (100% passed).
- **Pengujian `NilaiTest` & `PemulihanDataTerhapusTest` (`php artisan test tests/Feature/NilaiTest.php tests/Feature/PemulihanDataTerhapusTest.php`):** **30 passed, 132 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** **253 passed, 1150 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** Lolos (`{"tool":"pint","result":"passed"}`).

---

## 4. Daftar File yang Terlibat
- **File Diubah:**
  - `app/Livewire/SubCpmk/Index.php`
  - `app/Livewire/SubCpmk/Create.php`
  - `app/Livewire/SubCpmk/Edit.php`
  - `resources/views/livewire/sub-cpmk/index.blade.php`
  - `resources/views/livewire/sub-cpmk/create.blade.php`
  - `resources/views/livewire/sub-cpmk/edit.blade.php`
  - `resources/views/livewire/nilai/index.blade.php`
  - `resources/views/livewire/nilai/input.blade.php`
  - `resources/views/livewire/nilai/edit.blade.php`
  - `docs/note 2.md`
- **File Baru:** Tidak ada.
- **File yang Tidak Diubah:** `resources/views/layouts/app.blade.php`, komponen `app/Livewire/Nilai/*.php`, `Cpmk/DosenIndex`, `PesertaKelas/*`, `RaporObe/*`, `Dashboard`, seluruh modul Admin, file test di `tests/Feature/`, skema database/migrasi, dan dokumen PRD/usecase di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perintah commit dan push diserahkan kepada pengguna.*
