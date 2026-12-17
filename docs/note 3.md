# Catatan Serah Terima Sesi Pengerjaan — Dukungan Relasi Many-to-Many CPMK Lintas Mata Kuliah

Tanggal: 8 Desember 2026  
Topik: Perancangan dan Implementasi Relasi Banyak-ke-Banyak (`mk_cpmk`) agar Satu CPMK Dapat Digunakan di Beberapa Mata Kuliah  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Keputusan Arsitektur & Perencanaan (Branch Terpisah `feat/cpmk-multi-mk` & Database Terpisah `sim_obe_v2`):**
   - Menyepakati pengecualian aturan ERD V8 khusus pada branch eksperimen `feat/cpmk-multi-mk` dengan database terpisah hasil ekspor-impor dari branch `master`.
   - Menempatkan relasi **Asesmen & Bobot (`asesmen`)** dan **Indikator Sub-CPMK (`sub_cpmk`)** pada tingkat pasangan MK–CPMK (`id_mk_cpmk`), sehingga setiap MK dapat mengatur komposisi bobot hingga 100% dan Dosen Koordinator tiap MK tetap mengelola indikator Sub-CPMK masing-masing secara independen.
   - Mempertahankan alur UI Admin dalam satu halaman **Tambah CPMK** dengan pilihan mode **"Buat CPMK Baru"** atau **"Pakai CPMK yang Sudah Ada"**.

2. **Migrasi Skema & Backfill Data (`database/migrations/2026_12_08_000013_enable_many_to_many_cpmk_matakuliah.php`):**
   - Membuat tabel pivot `mk_cpmk` (`id_mk_cpmk` PK, `kode_mk` FK, `kode_cpmk` FK, `deleted_at`, `UNIQUE(kode_mk, kode_cpmk)`).
   - Menyalin seluruh relasi `(kode_mk, kode_cpmk, deleted_at)` yang sudah ada pada `cpmk` ke `mk_cpmk`.
   - Memindahkan FK `asesmen` dari `kode_cpmk` menjadi `id_mk_cpmk` beserta pembaruan unique constraint `UNIQUE(id_mk_cpmk, teknik_penilaian)`.
   - Menambahkan *surrogate primary key* `id_sub_cpmk` pada `sub_cpmk`, memindahkan FK dari `kode_cpmk` menjadi `id_mk_cpmk`, serta menambahkan `UNIQUE(id_mk_cpmk, kode_sub_cpmk)`.
   - Menghapus FK dan kolom `kode_mk` serta `deleted_at` dari tabel master `cpmk`.

3. **Pembaruan Model & Relasi Eloquent:**
   - Menambahkan model `App\Models\MkCpmk` (`SoftDeletes`, relasi `matakuliah()`, `cpmk()`, `asesmens()`, `subCpmks()`, `totalBobot()`, dan `hasNilai()`).
   - Memperbarui `App\Models\Cpmk` menjadi master global (menghapus `SoftDeletes` dari master `Cpmk`, menambah relasi `mkCpmks()`, `matakuliahs()`, `isDipakai()`, serta menyesuaikan `generateNextKode()` dan `hasNilai()`).
   - Memperbarui `App\Models\Matakuliah` (`mkCpmks()`, `cpmks()`, `isDipakai()`, `isCplDipakaiCpmk()`), `App\Models\Asesmen` (`id_mk_cpmk`, `mkCpmk()`), dan `App\Models\SubCpmk` (`id_sub_cpmk` PK, `id_mk_cpmk`, `mkCpmk()`, `generateNextKode(int $idMkCpmk, string $kodeCpmk)`, `hasNilai()`).

4. **Pembaruan Komponen Livewire 4 & View Blade:**
   - **Kelola CPMK Admin & Koordinator:**
     - `App\Livewire\Cpmk\Create` & `resources/views/livewire/cpmk/create.blade.php`: penambahan mode `"Buat CPMK Baru"` dan `"Pakai CPMK yang Sudah Ada"` (dropdown memfilter CPMK yang CPL-nya ada di `mk_cpl` MK terpilih dan belum dipetakan pada MK tersebut, dengan pratinjau CPL & rumusan *read-only*).
     - `App\Livewire\Cpmk\Edit` & `resources/views/livewire/cpmk/edit.blade.php`: menerima parameter `id_mk_cpmk` (atau fallback `kode_cpmk`), menampilkan peringatan informatif jika CPMK digunakan oleh lebih dari satu MK, dan menyinkronkan asesmen khusus pada `id_mk_cpmk` terkait.
     - `App\Livewire\Cpmk\Index` & `resources/views/livewire/cpmk/index.blade.php`: operasi daftar, hapus (permanen/soft delete), pulihkan, dan hapus permanen bekerja pada tingkat `MkCpmk`; master `Cpmk` hanya ikut dihapus permanen jika tidak lagi dirujuk oleh `MkCpmk` mana pun.
     - `App\Livewire\Cpmk\DosenIndex` & `resources/views/livewire/cpmk/dosen-index.blade.php`: memuat daftar `MkCpmk` aktif beserta asesmen masing-masing MK yang dikoordinir.
   - **Kelola Sub-CPMK (`App\Livewire\SubCpmk\{Index,Create,Edit}` & Blade views):** menyaring CPMK aktif berdasarkan `MkCpmk` pada MK terpilih dan mengeksekusi CRUD/pemulihan berdasarkan `id_mk_cpmk` dan `id_sub_cpmk`.
   - **Input Nilai Evaluasi (`App\Livewire\Nilai\{Index,Input,Edit}`):** pengecekan total bobot MK = 100%, dropdown CPMK, dan daftar asesmen difilter berdasarkan `MkCpmk` sesuai `kode_mk` kelas agar nilai antar-MK tidak tercampur.
   - **Rapor OBE (`App\Livewire\RaporObe\Index`):** memuat `MkCpmk::withTrashed()` beserta `asesmens` masing-masing MK agar perhitungan skor per MK × CPL dan CPL gabungan tetap terisolasi per MK.

5. **Pembaruan Factories & Feature Tests:**
   - Menambahkan `database/factories/MkCpmkFactory.php` dan menyesuaikan `CpmkFactory`, `AsesmenFactory`, dan `SubCpmkFactory`.
   - Memperbarui 7 berkas Feature Test (`CplTest`, `MatakuliahTest`, `NilaiTest`, `CpmkTest`, `SubCpmkTest`, `PemulihanDataTerhapusTest`, `RaporObeTest`) serta menambahkan skenario uji pemakaian 1 CPMK lintas 2 MK pada Kelola CPMK, Sub-CPMK independen, dan Rapor OBE.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Bentrok Properti Livewire `$subcpmk` pada `App\Livewire\SubCpmk\Edit`
- **Masalah & Gejala:**
  Saat menjalankan pengujian otomatis setelah refaktor `SubCpmk`, muncul 1 kegagalan HTTP `404` pada `route('subcpmk.edit', $sub->id_sub_cpmk)` dan 3 error:
  `Cannot assign int to property App\Livewire\SubCpmk\Edit::$subcpmk of type App\Models\SubCpmk`.
- **Penyebab (Root Cause):**
  Komponen `SubCpmk\Edit` mendeklarasikan properti `public SubCpmk $subcpmk;` yang namanya sama persis dengan parameter rute/mount `$subcpmk` (`int|string`). Ketika `Livewire::test(Edit::class, ['subcpmk' => $sub->id_sub_cpmk])` atau routing Livewire melakukan hidrasi properti sebelum `mount()`, Livewire mencoba mengisikan nilai `int` langsung ke properti bertipe `SubCpmk`.
- **Solusi & Implementasi:**
  Mengganti properti komponen `App\Livewire\SubCpmk\Edit` menjadi properti skalar `public int $subCpmkId;`, memperbarui `mount(SubCpmk|int|string $subcpmk)` agar mendukung model, ID numerik, maupun kode string, serta mengirimkan variabel `'subcpmk' => $model` dari method `render()` ke view `livewire.sub-cpmk.edit`.

### Kendala 2: Potensi Bentrok Primary Key & Auto-Code `Sub-CPMK` Lintas Mata Kuliah
- **Masalah & Gejala:**
  Pada skema awal, `sub_cpmk` memakai `kode_sub_cpmk` (`VARCHAR(15)`, format `Sub-CPMK0111`) sebagai *primary key* tunggal. Jika MK01 dan MK02 sama-sama menggunakan `CPMK011`, maka MK02 tidak bisa membuat `Sub-CPMK0111` karena bentrok kunci utama.
- **Penyebab (Root Cause):**
  Ketergantungan PK pada kode tampilan (`kode_sub_cpmk`) mengasumsikan relasi `1 MK : N CPMK`.
- **Solusi & Implementasi:**
  Menambahkan kolom *auto-increment* `id_sub_cpmk` sebagai PK baru pada tabel `sub_cpmk` dan mengganti keunikannya menjadi komposit `UNIQUE(id_mk_cpmk, kode_sub_cpmk)`, serta menyesuaikan `SubCpmk::generateNextKode(int $idMkCpmk, string $kodeCpmk)` agar urutan 1–9 dihitung per `id_mk_cpmk`.

### Kendala 3: Error Runtime `Base table or view not found: 1146 Table 'sim_obe_v2.mk_cpmk' doesn't exist`
- **Masalah & Gejala:**
  Saat membuka aplikasi di browser setelah mengarahkan `.env` ke database baru `sim_obe_v2` (hasil ekspor-impor database `master`), muncul error SQL:
  `SQLSTATE[42S02]: Base table or view not found: 1146 Table 'sim_obe_v2.mk_cpmk' doesn't exist`.
- **Penyebab (Root Cause):**
  Database `sim_obe_v2` masih berisi struktur tabel versi `master` (sebelum tabel `mk_cpmk` dibuat) karena migration baru `2026_12_08_000013_enable_many_to_many_cpmk_matakuliah.php` belum dieksekusi pada database aplikasi tersebut.
- **Solusi & Implementasi:**
  Menjalankan perintah `php artisan migrate` pada branch `feat/cpmk-multi-mk` agar migration baru membuat tabel `mk_cpmk`, memigrasikan data lama, dan menyelaraskan struktur tabel `asesmen`, `sub_cpmk`, dan `cpmk` di `sim_obe_v2`.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Terfokus (`SubCpmkTest` & `PemulihanDataTerhapusTest`):** **38 passed, 147 assertions** (100% passed).
- **Pengujian Seluruh Suite Aplikasi (`php artisan test --compact`):** **256 passed, 1172 assertions** (100% passed, 0 failed).
- **Format Gaya Kode (Pint — `php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `database/migrations/2026_12_08_000013_enable_many_to_many_cpmk_matakuliah.php`
- `app/Models/MkCpmk.php`
- `database/factories/MkCpmkFactory.php`
- `docs/note 3.md`

### File yang Diubah (*Modified Files*):
- `app/Models/Asesmen.php`
- `app/Models/Cpmk.php`
- `app/Models/Matakuliah.php`
- `app/Models/SubCpmk.php`
- `app/Livewire/Cpmk/Create.php`
- `app/Livewire/Cpmk/DosenIndex.php`
- `app/Livewire/Cpmk/Edit.php`
- `app/Livewire/Cpmk/Index.php`
- `app/Livewire/SubCpmk/Create.php`
- `app/Livewire/SubCpmk/Edit.php`
- `app/Livewire/SubCpmk/Index.php`
- `app/Livewire/Nilai/Edit.php`
- `app/Livewire/Nilai/Index.php`
- `app/Livewire/Nilai/Input.php`
- `app/Livewire/RaporObe/Index.php`
- `resources/views/livewire/cpmk/create.blade.php`
- `resources/views/livewire/cpmk/dosen-index.blade.php`
- `resources/views/livewire/cpmk/edit.blade.php`
- `resources/views/livewire/cpmk/index.blade.php`
- `resources/views/livewire/sub-cpmk/create.blade.php`
- `resources/views/livewire/sub-cpmk/edit.blade.php`
- `resources/views/livewire/sub-cpmk/index.blade.php`
- `database/factories/AsesmenFactory.php`
- `database/factories/CpmkFactory.php`
- `database/factories/SubCpmkFactory.php`
- `tests/Feature/CplTest.php`
- `tests/Feature/CpmkTest.php`
- `tests/Feature/MatakuliahTest.php`
- `tests/Feature/NilaiTest.php`
- `tests/Feature/PemulihanDataTerhapusTest.php`
- `tests/Feature/RaporObeTest.php`
- `tests/Feature/SubCpmkTest.php`

### File yang Tidak Diubah:
- Seluruh file migrasi lama di `database/migrations/`.
- File konfigurasi `.env` dan seluruh dokumen lain di `docs/` (`PRD.md`, `database.md`, `tasks.md`, `note 2.md`, dll.).
- Modul `Auth`, `Dashboard`, `Mahasiswa`, `Dosen`, `Pengguna`, `Cpl`, `Kelas`, `PesertaKelas`, `Middleware`, `routes/web.php`, serta layout `resources/views/layouts/*`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Audit & Penguatan Guard Nilai, Pencabutan CPL MK, dan Penambahan Tes Lintas MK

Tanggal: 8 Desember 2026  
Topik: Penguatan Otorisasi & Guard `save()` pada `Nilai\Input`/`Nilai\Edit`, Penyesuaian `isCplDipakaiCpmk()` Khusus CPMK Aktif, serta Penambahan Feature Tests Celah Verifikasi  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Penguatan Otorisasi & Guard Server-Side pada `Nilai\Input` dan `Nilai\Edit`:**
   - Menambahkan atribut `#[Locked]` (`Livewire\Attributes\Locked`) pada properti `$kelasId` dan `$cpmkId` di `App\Livewire\Nilai\Input` serta `$kuliahId` dan `$cpmkId` di `App\Livewire\Nilai\Edit` untuk mencegah manipulasi identitas komponen dari sisi client/browser.
   - Mengekstrak helper `ensureKelasEligible(Kelas $kelasModel, Dosen $dosen)` pada `App\Livewire\Nilai\Input` dan `ensureKuliahEligible(Kuliah $kuliahModel, Dosen $dosen)` pada `App\Livewire\Nilai\Edit`, lalu memanggilnya ulang di `mount()` maupun `save()` untuk memverifikasi:
     - Kepemilikan kelas oleh dosen yang sedang login (`$kelas->id_dosen === $dosen->id_dosen`).
     - Total bobot asesmen mata kuliah tepat `100` (aturan MA-01).
     - Status KRS peserta `submitted`: pada `Nilai\Edit` dicek lewat `$kuliahModel->status_krs !== 'submitted'` di `mount()` dan `save()`, sedangkan pada `Nilai\Input::save()` setiap entri non-kosong di `$nilaiInputs` yang menargetkan `id_kuliah` di luar daftar `submitted()` kelas terkait ditolak dengan `403`.

2. **Penyesuaian `Matakuliah::isCplDipakaiCpmk()` & Pesan Validasi Cabut CPL:**
   - Memperbarui `App\Models\Matakuliah::isCplDipakaiCpmk(string $kodeCpl)` dengan menambahkan filter `->whereNull('mk_cpmk.deleted_at')`, sehingga pencabutan CPL pada Kelola Mata Kuliah hanya ditolak apabila masih ada CPMK **aktif** pada MK tersebut yang memakai CPL terkait.
   - Memperbarui pesan error pada `App\Livewire\MataKuliah\Edit::save()` menjadi:  
     `"CPL tidak dapat dicabut karena masih digunakan oleh CPMK aktif pada MK ini."`

3. **Penambahan 6 Feature Tests Baru & Pembaruan Assertion Uji:**
   - **`tests/Feature/NilaiTest.php`:**
     - `simpan nilai ke kelas dosen lain ditolak`
     - `bobot bukan 100 ditolak saat simpan dan edit nilai`
     - `peserta dibatalkan ditolak saat simpan dan edit nilai`
   - **`tests/Feature/MatakuliahTest.php`:**
     - Pembaruan assertion pesan error pada `revocation of CPL is rejected if still used by CPMK on this MK (KF-MK-08)`
     - `hapus MK dengan mk_cpmk aktif dan soft delete ditolak`
     - `cabut CPL saat CPMK terhapus berhasil`
   - **`tests/Feature/CpmkTest.php`:**
     - `hapus CPMK bernilai di satu MK tidak mengubah MK lain`

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Validasi Kepemilikan Kelas, Bobot 100, dan Status KRS Belum Dicek Ulang di `save()` serta Properti Nilai Belum `#[Locked]`
- **Masalah & Gejala:**
  Dari audit kode `App\Livewire\Nilai\Input` dan `App\Livewire\Nilai\Edit`, pengecekan `$kelas->id_dosen === $dosen->id_dosen` dan total bobot MK = 100 baru dilakukan di `mount()`, pengecekan `$kuliahModel->status_krs === 'submitted'` belum ada di `Nilai\Edit`, dan `$kelasId`, `$kuliahId`, serta `$cpmkId` belum diberi atribut `#[Locked]`.
- **Penyebab (Root Cause):**
  Komponen awal mengandalkan validasi satu kali saat inisialisasi halaman (`mount()`) tanpa mengunci properti identitas komponen dan tanpa memvalidasi ulang status data saat aksi `save()` dieksekusi.
- **Solusi & Implementasi:**
  Memberi `#[Locked]` pada `$kelasId`, `$kuliahId`, dan `$cpmkId`, memindahkan pengecekan kelayakan ke `ensureKelasEligible()` / `ensureKuliahEligible()` yang dipanggil di `mount()` maupun `save()`, serta menolak (`403`) di `Nilai\Input::save()` apabila ada nilai non-kosong yang dikirim untuk `id_kuliah` di luar peserta `submitted()` kelas tersebut.

### Kendala 2: Pencabutan CPL dari MK Masih Terblokir oleh `mk_cpmk` yang Sudah di-Soft Delete
- **Masalah & Gejala:**
  Admin tidak dapat mencabut CPL dari suatu Mata Kuliah apabila di MK tersebut pernah ada CPMK terkait CPL itu yang kini sudah berstatus soft delete (`mk_cpmk.deleted_at` terisi).
- **Penyebab (Root Cause):**
  Query pada `App\Models\Matakuliah::isCplDipakaiCpmk()` melakukan join `mk_cpmk` dan `cpmk` tanpa `->whereNull('mk_cpmk.deleted_at')`.
- **Solusi & Implementasi:**
  Menambahkan `->whereNull('mk_cpmk.deleted_at')` pada `Matakuliah::isCplDipakaiCpmk()` serta menyesuaikan pesan error di `App\Livewire\MataKuliah\Edit::save()` agar mencerminkan pengecekan CPMK aktif.

### Kendala 3: Celah Cakupan Feature Tests Setelah Audit Multi-MK
- **Masalah & Gejala:**
  Beberapa skenario penting belum memiliki pengujian eksplisit: penolakan `save()` nilai ke kelas dosen lain / bobot != 100 / peserta `dibatalkan`, penolakan hapus MK dengan `mk_cpmk` aktif maupun soft-deleted, keberhasilan cabut CPL saat CPMK terkait di-soft delete, serta isolasi soft-delete CPMK bernilai pada satu MK terhadap MK lain yang memakai CPMK yang sama.
- **Penyebab (Root Cause):**
  Pengujian sebelumnya baru mencakup alur normal pengisian nilai, penolakan hapus MK berbasis `Kelas`, penolakan cabut CPL berbasis `MkCpmk` aktif, serta penghapusan CPMK tanpa nilai lintas MK.
- **Solusi & Implementasi:**
  Menambahkan 6 test case baru pada `NilaiTest.php`, `MatakuliahTest.php`, dan `CpmkTest.php` yang seluruhnya lulus.

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** `{"tool":"pest","result":"passed","tests":262,"passed":262,"assertions":1203,"duration_ms":22370}` (**262 passed, 1203 assertions**, 0 failed).

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/Nilai/Input.php`
- `app/Livewire/Nilai/Edit.php`
- `app/Models/Matakuliah.php`
- `app/Livewire/MataKuliah/Edit.php`
- `tests/Feature/NilaiTest.php`
- `tests/Feature/MatakuliahTest.php`
- `tests/Feature/CpmkTest.php`
- `docs/note 3.md`

### File Baru (*New Files*):
- Tidak ada.

### File yang Tidak Diubah:
- `app/Models/Cpl.php` & `app/Livewire/Cpl/*` (penghapusan CPL tetap menolak jika masih dipakai `mk_cpl` atau `cpmk`, termasuk yang `mk_cpmk`-nya di-soft delete).
- `app/Models/Matakuliah::isDipakai()` & `app/Livewire/MataKuliah/Index.php` (penghapusan MK tetap menolak jika ada `mk_cpmk` aktif maupun soft delete).
- Seluruh file migrasi di `database/migrations/`, `.env`, serta dokumen lain di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Audit & Penguatan Guard Nilai, Pencabutan CPL MK, dan Penambahan Tes Lintas MK

Tanggal: 8 Desember 2026  
Topik: Penguatan Otorisasi & Guard `save()` pada `Nilai\Input`/`Nilai\Edit`, Penyesuaian `isCplDipakaiCpmk()` Khusus CPMK Aktif, serta Penambahan Feature Tests Celah Verifikasi  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Penguatan Otorisasi & Guard Server-Side pada `Nilai\Input` dan `Nilai\Edit`:**
   - Menambahkan atribut `#[Locked]` (`Livewire\Attributes\Locked`) pada properti `$kelasId` dan `$cpmkId` di `App\Livewire\Nilai\Input` serta `$kuliahId` dan `$cpmkId` di `App\Livewire\Nilai\Edit` untuk mencegah manipulasi identitas komponen dari sisi client/browser.
   - Mengekstrak helper `ensureKelasEligible(Kelas $kelasModel, Dosen $dosen)` pada `App\Livewire\Nilai\Input` dan `ensureKuliahEligible(Kuliah $kuliahModel, Dosen $dosen)` pada `App\Livewire\Nilai\Edit`, lalu memanggilnya ulang di `mount()` maupun `save()` untuk memverifikasi:
     - Kepemilikan kelas oleh dosen yang sedang login (`$kelas->id_dosen === $dosen->id_dosen`).
     - Total bobot asesmen mata kuliah tepat `100` (aturan MA-01).
     - Status KRS peserta `submitted`: pada `Nilai\Edit` dicek lewat `$kuliahModel->status_krs !== 'submitted'` di `mount()` dan `save()`, sedangkan pada `Nilai\Input::save()` setiap entri non-kosong di `$nilaiInputs` yang menargetkan `id_kuliah` di luar daftar `submitted()` kelas terkait ditolak dengan `403`.

2. **Penyesuaian `Matakuliah::isCplDipakaiCpmk()` & Pesan Validasi Cabut CPL:**
   - Memperbarui `App\Models\Matakuliah::isCplDipakaiCpmk(string $kodeCpl)` dengan menambahkan filter `->whereNull('mk_cpmk.deleted_at')`, sehingga pencabutan CPL pada Kelola Mata Kuliah hanya ditolak apabila masih ada CPMK **aktif** pada MK tersebut yang memakai CPL terkait.
   - Memperbarui pesan error pada `App\Livewire\MataKuliah\Edit::save()` menjadi:  
     `"CPL tidak dapat dicabut karena masih digunakan oleh CPMK aktif pada MK ini."`

3. **Penambahan 6 Feature Tests Baru & Pembaruan Assertion Uji:**
   - **`tests/Feature/NilaiTest.php`:**
     - `simpan nilai ke kelas dosen lain ditolak`
     - `bobot bukan 100 ditolak saat simpan dan edit nilai`
     - `peserta dibatalkan ditolak saat simpan dan edit nilai`
   - **`tests/Feature/MatakuliahTest.php`:**
     - Pembaruan assertion pesan error pada `revocation of CPL is rejected if still used by CPMK on this MK (KF-MK-08)`
     - `hapus MK dengan mk_cpmk aktif dan soft delete ditolak`
     - `cabut CPL saat CPMK terhapus berhasil`
   - **`tests/Feature/CpmkTest.php`:**
     - `hapus CPMK bernilai di satu MK tidak mengubah MK lain`

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Validasi Kepemilikan Kelas, Bobot 100, dan Status KRS Belum Dicek Ulang di `save()` serta Properti Nilai Belum `#[Locked]`
- **Masalah & Gejala:**
  Dari audit kode `App\Livewire\Nilai\Input` dan `App\Livewire\Nilai\Edit`, pengecekan `$kelas->id_dosen === $dosen->id_dosen` dan total bobot MK = 100 baru dilakukan di `mount()`, pengecekan `$kuliahModel->status_krs === 'submitted'` belum ada di `Nilai\Edit`, dan `$kelasId`, `$kuliahId`, serta `$cpmkId` belum diberi atribut `#[Locked]`.
- **Penyebab (Root Cause):**
  Komponen awal mengandalkan validasi satu kali saat inisialisasi halaman (`mount()`) tanpa mengunci properti identitas komponen dan tanpa memvalidasi ulang status data saat aksi `save()` dieksekusi.
- **Solusi & Implementasi:**
  Memberi `#[Locked]` pada `$kelasId`, `$kuliahId`, dan `$cpmkId`, memindahkan pengecekan kelayakan ke `ensureKelasEligible()` / `ensureKuliahEligible()` yang dipanggil di `mount()` maupun `save()`, serta menolak (`403`) di `Nilai\Input::save()` apabila ada nilai non-kosong yang dikirim untuk `id_kuliah` di luar peserta `submitted()` kelas tersebut.

### Kendala 2: Pencabutan CPL dari MK Masih Terblokir oleh `mk_cpmk` yang Sudah di-Soft Delete
- **Masalah & Gejala:**
  Admin tidak dapat mencabut CPL dari suatu Mata Kuliah apabila di MK tersebut pernah ada CPMK terkait CPL itu yang kini sudah berstatus soft delete (`mk_cpmk.deleted_at` terisi).
- **Penyebab (Root Cause):**
  Query pada `App\Models\Matakuliah::isCplDipakaiCpmk()` melakukan join `mk_cpmk` dan `cpmk` tanpa `->whereNull('mk_cpmk.deleted_at')`.
- **Solusi & Implementasi:**
  Menambahkan `->whereNull('mk_cpmk.deleted_at')` pada `Matakuliah::isCplDipakaiCpmk()` serta menyesuaikan pesan error di `App\Livewire\MataKuliah\Edit::save()` agar mencerminkan pengecekan CPMK aktif.

### Kendala 3: Celah Cakupan Feature Tests Setelah Audit Multi-MK
- **Masalah & Gejala:**
  Beberapa skenario penting belum memiliki pengujian eksplisit: penolakan `save()` nilai ke kelas dosen lain / bobot != 100 / peserta `dibatalkan`, penolakan hapus MK dengan `mk_cpmk` aktif maupun soft-deleted, keberhasilan cabut CPL saat CPMK terkait di-soft delete, serta isolasi soft-delete CPMK bernilai pada satu MK terhadap MK lain yang memakai CPMK yang sama.
- **Penyebab (Root Cause):**
  Pengujian sebelumnya baru mencakup alur normal pengisian nilai, penolakan hapus MK berbasis `Kelas`, penolakan cabut CPL berbasis `MkCpmk` aktif, serta penghapusan CPMK tanpa nilai lintas MK.
- **Solusi & Implementasi:**
  Menambahkan 6 test case baru pada `NilaiTest.php`, `MatakuliahTest.php`, dan `CpmkTest.php` yang seluruhnya lulus.

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.
- **Pengujian Seluruh Suite Aplikasi (`php artisan test`):** `{"tool":"pest","result":"passed","tests":262,"passed":262,"assertions":1203,"duration_ms":22370}` (**262 passed, 1203 assertions**, 0 failed).

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/Nilai/Input.php`
- `app/Livewire/Nilai/Edit.php`
- `app/Models/Matakuliah.php`
- `app/Livewire/MataKuliah/Edit.php`
- `tests/Feature/NilaiTest.php`
- `tests/Feature/MatakuliahTest.php`
- `tests/Feature/CpmkTest.php`
- `docs/note 3.md`

### File Baru (*New Files*):
- Tidak ada.

### File yang Tidak Diubah:
- `app/Models/Cpl.php` & `app/Livewire/Cpl/*` (penghapusan CPL tetap menolak jika masih dipakai `mk_cpl` atau `cpmk`, termasuk yang `mk_cpmk`-nya di-soft delete).
- `app/Models/Matakuliah::isDipakai()` & `app/Livewire/MataKuliah/Index.php` (penghapusan MK tetap menolak jika ada `mk_cpmk` aktif maupun soft delete).
- Seluruh file migrasi di `database/migrations/`, `.env`, serta dokumen lain di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Tanda Capaian Sementara dan Teks Dialog CPMK (KF-PRB-01 s.d. 04)

Tanggal: 14 Desember 2026  
Topik: Pengabaian Asesmen Soft-Delete Tanpa Nilai pada Tanda Capaian Sementara Rapor OBE, Pembaruan Teks Dialog Hapus/Pulihkan CPMK, serta Penyesuaian Tes dan Dokumen PRD (Branch `revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Pengecualian Asesmen Soft-Delete Tanpa Nilai pada Perhitungan Penanda Sementara (`App\Livewire\RaporObe\Index`):**
   - Pada `app/Livewire/RaporObe/Index.php` method `hitungRapor()`, cabang `else` pada loop `$mkCpmk->asesmens` diubah menjadi `} elseif (! $asesmen->trashed()) {` sehingga asesmen yang sudah di-soft delete **dan** tidak memiliki `nilai_asesmen` pada kuliah yang dihitung tidak lagi menaikkan `$unassessedCount` dan tidak memicu tanda capaian sementara (`*`) maupun keterangan `"Capaian sementara: masih ada asesmen yang belum dinilai"` (KF-PRB-01).
   - Query `withTrashed()` serta rumus capaian (termasuk perhitungan asesmen soft delete yang memiliki nilai dan asesmen aktif yang belum dinilai) tidak diubah (KF-PRB-02).

2. **Pembaruan Teks Dialog Hapus & Pulihkan CPMK (`resources/views/livewire/cpmk/index.blade.php`):**
   - Dialog hapus CPMK yang sudah bernilai (KF-PRB-03) diperbarui menjadi:  
     `"CPMK ini memiliki asesmen yang sudah bernilai. CPMK akan dipindahkan ke tab Terhapus dan bobotnya tidak dihitung dalam total bobot MK, tetapi nilainya tetap dihitung di rapor mahasiswa. Lanjutkan?"`
   - Dialog pulihkan CPMK (KF-PRB-04) diperbarui menjadi:  
     `"Pulihkan CPMK {{ $restoreKodeCpmk }}? CPMK dan asesmennya akan kembali aktif dan dihitung dalam total bobot MK."`

3. **Pembaruan & Penambahan Feature Tests:**
   - `tests/Feature/RaporObeTest.php`: Menambahkan skenario tes `"asesmen soft delete tanpa nilai tidak membuat capaian sementara"` dengan struktur `MkCpmk` pada branch `revisi-dosen2` (satu MK, satu CPL, CPMK lama + asesmen lalu di-soft delete, CPMK baru + asesmen bernilai 80, mengharapkan tampil `"80,0%"` dan tidak tampil `"Capaian sementara"`). Tes dipastikan gagal terlebih dahulu sebelum perubahan `Index.php`, lalu lulus setelah perbaikan diterapkan.
   - `tests/Feature/CpmkTest.php`: Memperbarui assertion teks dialog hapus CPMK bernilai sesuai KF-PRB-03.
   - `tests/Feature/PemulihanDataTerhapusTest.php`: Memperbarui assertion teks dialog pulihkan CPMK sesuai KF-PRB-04.

4. **Penyesuaian Tiga Dokumen PRD:**
   - `docs/fitur/11-rapor-obe.md`: Menambahkan pengecualian KF-PRB-01 pada `KF-RPR-15`.
   - `docs/fitur/06-kelola-cpmk.md`: Menghapus pernyataan bahwa CPMK keluar dari rapor pada `KF-CPMK-12` dan mengganti teks dialog hapus CPMK bernilai di bagian 6.
   - `docs/fitur/PRD-parsial-pemulihan-data-terhapus.md`: Mengganti teks dialog pulihkan CPMK pada `KF-TRH-03`.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Penyesuaian Spesifikasi PRD (`master` commit `9c61913`) terhadap Struktur `mk_cpmk` di Branch `revisi-dosen2`
- **Masalah & Gejala:**
  Petunjuk pada PRD disusun berdasarkan `master` (`9c61913`) sebelum implementasi tabel pivot `mk_cpmk`, sedangkan branch aktif `revisi-dosen2` (commit `cb9ebf8`, posisi sama dengan `feat/cpmk-multi-mk`) sudah memakai relasi many-to-many melalui `App\Models\MkCpmk`.
- **Penyebab (Root Cause):**
  Pada `revisi-dosen2`, `App\Livewire\RaporObe\Index::hitungRapor()` mengambil `MkCpmk::withTrashed()` dan relasi `asesmens` melalui `id_mk_cpmk`, serta `Asesmen` pada tes memakai `id_mk_cpmk` alih-alih `kode_cpmk`.
- **Solusi & Implementasi:**
  Mencocokkan struktur terlebih dahulu bersama pengguna: cabang `} else {` pada loop `$mkCpmk->asesmens` di `app/Livewire/RaporObe/Index.php` tetap ekuivalen sehingga langsung diubah ke `} elseif (! $asesmen->trashed()) {`, sementara tes baru di `tests/Feature/RaporObeTest.php` disusun mengikuti struktur `Cpmk` + `MkCpmk` + `Asesmen` (`id_mk_cpmk`) milik `revisi-dosen2`.

### Kendala 2: Verifikasi Kegagalan Awal Sebelum Perbaikan Logika Rapor OBE
- **Masalah & Gejala:**
  Sebelum `app/Livewire/RaporObe/Index.php` diubah, tes baru `"asesmen soft delete tanpa nilai tidak membuat capaian sementara"` gagal dengan error assertion bahwa output HTML masih memuat teks `"Capaian sementara"`.
- **Penyebab (Root Cause):**
  Cabang `else` sebelumnya menaikkan `$unassessedCount++` untuk semua asesmen tanpa nilai, termasuk asesmen yang berstatus soft delete (`deleted_at` tidak null).
- **Solusi & Implementasi:**
  Mengganti `else` menjadi `elseif (! $asesmen->trashed())`, lalu menjalankan ulang tes pada database testing `sim_obe_testing` hingga lulus.

---

## 3. Hasil Pengujian & Verifikasi

- **Verifikasi Pra-Perubahan A (`RaporObeTest` filter tes baru):** `1 failed, 2 assertions` (gagal pada `assertDontSee('Capaian sementara')` sesuai harapan).
- **Pengujian Terkait Setelah Perubahan (`php artisan test tests/Feature/RaporObeTest.php tests/Feature/CpmkTest.php tests/Feature/PemulihanDataTerhapusTest.php` pada `sim_obe_testing`):** **59 passed, 266 assertions** (0 failed).
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/RaporObe/Index.php`
- `resources/views/livewire/cpmk/index.blade.php`
- `tests/Feature/RaporObeTest.php`
- `tests/Feature/CpmkTest.php`
- `tests/Feature/PemulihanDataTerhapusTest.php`
- `docs/fitur/11-rapor-obe.md`
- `docs/fitur/06-kelola-cpmk.md`
- `docs/fitur/PRD-parsial-pemulihan-data-terhapus.md`
- `docs/note 3.md`

### File Baru (*New Files*):
- Tidak ada (tidak ada migration baru).

### File yang Tidak Diubah:
- Seluruh file migration (`database/migrations/`), model (`app/Models/`), komponen Livewire dan view selain yang tercantum di atas, file tes lainnya, `.env`, serta dokumen lainnya di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Fitur Lihat Capaian Angkatan (`docs/fitur/prd-lihat-capaian-angkatan.md`)

Tanggal: 14 Desember 2026  
Topik: Implementasi Halaman Admin Lihat Capaian Angkatan (Tab CPL & CPMK, Konfigurasi Batas Lulus `config/obe.php`, Grafik Radar SVG, dan Feature Tests)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Verifikasi Prasyarat & Skema Database:**
   - Memastikan branch `feat/cpmk-multi-mk` sudah tergabung di branch `revisi-dosen2` (commit `cb9ebf8`) dan PRD Parsial *"Tanda Capaian Sementara dan Teks Dialog CPMK"* sudah selesai dikerjakan.
   - Mencocokkan seluruh tabel dan kolom di bagian 6 PRD (`mahasiswa`, `kuliah`, `kelas`, `mk_cpmk`, `cpmk`, `cpl`, `asesmen`, `nilai_asesmen`) dengan file migration tanpa menambah migration baru.

2. **Konfigurasi Batas Lulus (`config/obe.php`):**
   - Membuat file `config/obe.php` dengan `'batas_lulus_cpl' => null` dan `'batas_lulus_cpmk' => null` sesuai aturan bagian 4.3 dan default bagian 10.

3. **Rute & Menu Navigasi Admin:**
   - Menambahkan rute `/capaian-angkatan` (`capaian-angkatan.index`) dengan middleware `role:admin` pada `routes/web.php`.
   - Menambahkan item menu `"Lihat Capaian Angkatan"` pada bagian Menu Admin di `resources/views/layouts/app.blade.php`.

4. **Komponen Livewire & View (`App\Livewire\CapaianAngkatan\Index` & `resources/views/livewire/capaian-angkatan/index.blade.php`):**
   - Otorisasi Admin diperiksa di `mount()`, `setTab()`, dan `render()` (403 untuk Dosen/Mahasiswa).
   - Pilihan angkatan diturunkan dari 2 digit awal `mahasiswa.nim` yang ada di database (default angkatan terbaru), dipertahankan saat berpindah antara tab `CPL` dan `CPMK` (`KF-CPA-02`, `KF-CPA-03`), termasuk mahasiswa dengan akun nonaktif.
   - Pengambilan data dilakukan secara massal dalam 4 query tetap tanpa query berulang per mahasiswa, menerapkan aturan perhitungan Rapor OBE (MK mengulang ambil `id_kuliah` terbesar bernilai, CPMK/asesmen soft delete bernilai ikut dihitung, asesmen soft delete tanpa nilai diabaikan).
   - Tab `CPMK` menggabungkan satu baris per `kode_cpmk` lintas MK dan menyediakan filter CPL (default `"Semua CPL"`) yang berlaku untuk grafik radar maupun tabel (`KF-CPA-05`, `KF-CPA-06`).
   - Grafik radar SVG ditampilkan di atas tabel jika batas lulus tidak kosong dan minimal 3 baris memiliki persentase, lengkap dengan teks cara membaca CPL/CPMK; jika tidak memenuhi, tampil pesan `"Grafik tampil jika minimal 3 data memiliki persentase"` dan kolom `Lulus` serta `Persentase` menampilkan `"-"` saat batas lulus kosong (`KF-CPA-07` s.d. `KF-CPA-10`).

5. **Feature Tests (`tests/Feature/CapaianAngkatanTest.php`):**
   - Menguji otorisasi role dan visibilitas menu, pilihan angkatan & perpindahan tab, batas lulus kosong, contoh verifikasi bagian 4.4 (batas uji 60 → Bernilai `3`, Sementara `1`, Dihitung `2`, Lulus `1`, Persentase `50,0%`), batas lulus tepat sama (`>=`), aturan MK mengulang dan soft delete, tab CPMK lintas MK + filter CPL + radar >= 3 vs < 3, serta kestabilan jumlah query tanpa N+1.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Kegagalan 1 Tes Lama pada `NilaiTest` Saat Eksekusi Full Suite Berurutan
- **Masalah & Gejala:**
  Saat menjalankan `php artisan test` untuk seluruh suite (271 tes), 270 tes lulus namun 1 tes lama gagal: `NilaiTest` (`kelas dengan total bobot asesmen mk kurang dari 100 tersembunyi dan memicu peringatan kn-16`) pada baris 199 dengan pesan `does not contain "<option value="50">"`.
- **Penyebab (Root Cause):**
  Pada MySQL dengan `RefreshDatabase` berbasis transaksi, nilai `AUTO_INCREMENT` `kelas.id_kelas` terus bertambah sepanjang eksekusi suite dan kebetulan mencapai angka `50` pada tes tersebut. Assertion lama `assertDontSeeHtml('<option value="'.$this->kelasHidden->id_kelas.'">')` bentrok dengan `<option value="50">50</option>` milik dropdown `perPage` (`Show 10/25/50/100 entries`) di halaman yang sama. Saat dijalankan terpisah (`php artisan test tests/Feature/NilaiTest.php --filter=...`), tes tersebut lulus (`1 passed, 5 assertions`).
- **Solusi & Implementasi:**
  Tidak mengubah `tests/Feature/NilaiTest.php` karena berada di luar cakupan PRD ini; temuan dicatat apa adanya untuk pengguna.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Fitur Baru (`php artisan test tests/Feature/CapaianAngkatanTest.php` pada `sim_obe_testing`):** **8 passed, 71 assertions** (0 failed).
- **Pengujian Full Suite (`php artisan test` pada `sim_obe_testing`):** **270 passed, 1 failed** (1273 assertions; kegagalan hanya pada `NilaiTest` baris 199 karena `id_kelas = 50` bentrok dengan opsi `perPage` `50`, yang lulus saat dijalankan terisolasi: `1 passed, 5 assertions`).
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `config/obe.php`
- `app/Livewire/CapaianAngkatan/Index.php`
- `resources/views/livewire/capaian-angkatan/index.blade.php`
- `tests/Feature/CapaianAngkatanTest.php`

### File yang Diubah (*Modified Files*):
- `routes/web.php`
- `resources/views/layouts/app.blade.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- Seluruh file migration (`database/migrations/`), model (`app/Models/`), fitur `RaporObe`, `Nilai`, `Cpmk`, serta file PRD/dokumen spesifikasi lainnya di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Penambahan Bagian Capaian CPMK pada Rapor OBE Mahasiswa

Tanggal: 14 Desember 2026  
Topik: Penambahan Kartu "Capaian CPMK", Grafik Radar SVG CPMK, Filter per CPL, dan Feature Tests pada Halaman Rapor OBE Mahasiswa (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Perhitungan Capaian CPMK pada `App\Livewire\RaporObe\Index` (`app/Livewire/RaporObe/Index.php`):**
   - Menambahkan properti `$selectedCpl` untuk filter CPL bagian CPMK (`"Semua CPL"` sebagai default).
   - Menambahkan akumulasi skor diperoleh, bobot dinilai, dan jumlah asesmen aktif belum dinilai per `kode_cpmk` (gabungan lintas MK pada struktur `mk_cpmk`) di dalam `hitungRapor()` tanpa mengubah rumus capaian CPL yang sudah ada.
   - Menerapkan aturan hitung yang sama: nilai dari CPMK/asesmen yang di-soft delete tetap dihitung, asesmen terhapus tanpa nilai diabaikan (`! $asesmen->trashed()`), dan asesmen aktif tanpa nilai memicu tanda sementara (`*`).
   - Menambahkan helper `formatAngkaRingkas()` dan `naturalCodeSortKey()` untuk menampilkan format capaian `"30 / 40 (75%)"` serta menyiapkan `cpmkCplOptions`, `cpmkRows`, `hasCpmkProvisional`, dan `cpmkRadarData` (menggunakan `generateRadarChartData()`).

2. **Tampilan Kartu Capaian CPMK (`resources/views/livewire/rapor-obe/index.blade.php`):**
   - Menambahkan kartu baru `"Capaian CPMK"` di bawah kartu `"Grafik Capaian CPL"`.
   - Menyertakan dropdown filter CPL (`wire:model.live="selectedCpl"`), grafik radar SVG CPMK (tampil bila minimal 3 CPMK memiliki capaian setelah filter; jika kurang, tampil `"Grafik tampil jika minimal 3 CPMK memiliki capaian"`), tabel CPMK dengan format `"skor / bobot (persen%)"` beserta tanda `*`, keterangan cara membaca `"Cara membaca capaian: skor diperoleh / bobot asesmen yang sudah dinilai."`, dan catatan sementara bila ada asesmen aktif belum dinilai.

3. **Pembaruan Pengujian (`tests/Feature/RaporObeTest.php`):**
   - Menambahkan 2 skenario tes untuk bagian Capaian CPMK: tampilan format `30 / 40 (75%)`, keterangan cara membaca, grafik radar CPMK, filter CPL yang memengaruhi radar dan tabel, soft delete bernilai tetap dihitung, soft delete tanpa nilai diabaikan, serta tanda `*` untuk asesmen aktif belum dinilai.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala: Kesesuaian Agregasi `kode_cpmk` Lintas MK dengan Grafik Radar CPMK
- **Masalah & Gejala:**
  Pada branch `revisi-dosen2` yang memiliki tabel pivot `mk_cpmk`, satu `kode_cpmk` dapat dipetakan ke lebih dari satu MK.
- **Penyebab (Root Cause):**
  Jika baris/sumbu radar dipecah per `mk_cpmk`, satu kode CPMK yang muncul di dua MK akan menghasilkan sumbu ganda pada grafik radar CPMK.
- **Solusi & Implementasi:**
  Mengakumulasikan capaian per `kode_cpmk` lintas MK (1 baris tabel dan 1 sumbu radar per `kode_cpmk`) dengan tetap menghitung MK terbaru yang bernilai per `kode_mk` seperti rumus CPL Rapor OBE.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian `RaporObeTest` (`php artisan test --filter=RaporObeTest` pada `sim_obe_testing`):** **20 passed, 95 assertions** (`0 failed`).
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/RaporObe/Index.php`
- `resources/views/livewire/rapor-obe/index.blade.php`
- `tests/Feature/RaporObeTest.php`
- `docs/note 3.md`

### File Baru (*New Files*):
- Tidak ada (tidak ada migration baru).

### File yang Tidak Diubah:
- Rumus capaian CPL pada `RaporObe\Index`, seluruh migration, seluruh model, komponen fitur lain (`CapaianAngkatan`, `Cpmk`, `Nilai`), serta dokumen spesifikasi lainnya.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*

---
---

# Catatan Serah Terima Sesi Pengerjaan — Penyesuaian Format Tampilan "Capaian CPL per Mata Kuliah" Rapor OBE

Tanggal: 14 Desember 2026  
Topik: Mengubah Format Sel Matriks (MK × CPL) dan Baris "Capaian CPL Gabungan" Menjadi `"skor / bobot (persen)"` (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Format Tampilan Sel & Baris Gabungan CPL (`app/Livewire/RaporObe/Index.php`):**
   - Mengekstrak helper `formatCapaianSkorBobot(float $skor, float $bobot, float $capaian)` yang memformat nilai menjadi `"skor / bobot (persen%)"` memakai `formatAngkaRingkas()` (tanpa nol di belakang koma yang tidak perlu, pemisah desimal koma, persen maksimal 1 desimal).
   - Menerapkan format tersebut pada sel matriks `MK × CPL` (`$rowCells`) dan baris `Capaian CPL Gabungan` (`$gabunganRows`) serta tabel `Capaian CPMK`.
   - Tidak mengubah rumus capaian CPL, tanda `*` untuk capaian sementara, sel `-` tanpa CPMK, maupun format persentase Radar CPL (`number_format(..., 1, ',', '').'%'`).

2. **Penyesuaian Tabel Matriks pada View (`resources/views/livewire/rapor-obe/index.blade.php`):**
   - Menjaga tabel tetap berada di dalam `<div class="table-responsive">` dan menambahkan `text-nowrap` serta `min-width: 150px` pada kolom CPL agar format `"skor / bobot (persen%)"` beserta tanda `*` tidak terpotong baris dan dapat di-scroll horizontal bila tabel terlalu lebar.

3. **Pembaruan & Penambahan Tes (`tests/Feature/RaporObeTest.php`):**
   - Memperbarui assertion nilai matriks dan CPL gabungan di seluruh tes `RaporObeTest` ke format baru `"skor / bobot (persen%)"`.
   - Menambahkan skenario tes untuk contoh angka desimal (`36 / 40 (90%)`, `74,7 / 90 (83%)`, `110,7 / 130 (85,2%)`) sekaligus memverifikasi label Radar CPL tetap tidak berubah.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

- Tidak ada kendala teknis; seluruh assertion tes lama yang memeriksa string persen tunggal (`80,0%`, `75,0%`, dll.) disesuaikan dengan format baru `"skor / bobot (persen%)"`, sementara data Radar CPL dipertahankan memakai `number_format(..., 1, ',', '').'%'` sesuai aturan agar tidak berubah.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian `RaporObeTest` (`php artisan test --filter=RaporObeTest` pada `sim_obe_testing`):** **21 passed, 102 assertions** (`0 failed`).
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.

---

## 4. Daftar File yang Terlibat

### File yang Diubah (*Modified Files*):
- `app/Livewire/RaporObe/Index.php`
- `resources/views/livewire/rapor-obe/index.blade.php`
- `tests/Feature/RaporObeTest.php`
- `docs/note 3.md`

### File Baru (*New Files*):
- Tidak ada.

### File yang Tidak Diubah:
- Rumus capaian CPL dan Radar CPL pada `RaporObe\Index`, seluruh migration, seluruh model, komponen fitur lain, serta dokumen spesifikasi lainnya.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk dilakukan peninjauan serta commit.*