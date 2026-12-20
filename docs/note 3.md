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


---
---

# Catatan Serah Terima Sesi Pengerjaan — Tahap 1: Migration `mahasiswa.id_pengguna` Nullable & Null-Safety (`KF-MHS-20..24`)

Tanggal: 17 Desember 2026  
Topik: Membuat `mahasiswa.id_pengguna` Nullable, Penanganan Null-Safety Seluruh Query/View, Tampilan Badge "Belum ada akun", Edit & Hapus Mahasiswa Tanpa Akun, serta Pengujian Otomatis (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Migration `mahasiswa.id_pengguna` Nullable (`KF-MHS-20`):**
   - Membuat migration baru `database/migrations/2026_12_17_023620_make_mahasiswa_id_pengguna_nullable.php` yang melepas sementara FK `id_pengguna`, mengubah kolom `mahasiswa.id_pengguna` menjadi `nullable()` (tetap mempertahankan indeks unik yang mengizinkan banyak nilai `NULL` di MySQL), lalu memasang kembali FK ke `pengguna(id_pengguna)` dengan `cascadeOnDelete()`.
   - Menambahkan helper `hasAkun(): bool` pada `App\Models\Mahasiswa` dan state `tanpaAkun()` pada `Database\Factories\MahasiswaFactory`.

2. **Audit & Perbaikan Null-Safety Query/Tampilan (`KF-MHS-20`, `KF-MHS-21`, `KF-MHS-24`):**
   - `App\Livewire\Mahasiswa\Index`: mengubah `->join('pengguna', ...)` menjadi `->leftJoin('pengguna', ...)` agar mahasiswa tanpa akun (`id_pengguna` `NULL`) tetap tampil pada daftar, pencarian NIM/nama, maupun pengurutan kolom email.
   - `resources/views/livewire/mahasiswa/index.blade.php`: menampilkan email `"-"` dan badge status `"Belum ada akun"` (`text-bg-warning`) untuk mahasiswa tanpa akun, bukan `"Nonaktif"`.
   - `App\Livewire\PesertaKelas\Create`: memperbaiki pengecekan status nonaktif dari `if (! $mhs->pengguna || ! $mhs->pengguna->is_active)` menjadi `if ($mhs->pengguna && ! $mhs->pengguna->is_active)` agar mahasiswa tanpa akun tidak dianggap nonaktif dan tetap boleh didaftarkan ke kelas.
   - Memverifikasi `App\Livewire\CapaianAngkatan\Index`, `App\Livewire\Nilai\*`, `App\Livewire\PesertaKelas\Index`, `App\Livewire\Pengguna\*`, dan `App\Livewire\RaporObe\Index`: tidak ada `inner join` ke `pengguna` yang menghilangkan mahasiswa tanpa akun, dan relasi opsional sudah aman terhadap `NULL`.

3. **Edit Mahasiswa Tanpa Akun (`KF-MHS-22`):**
   - `App\Livewire\Mahasiswa\Edit`: mengubah `public int $penggunaId` menjadi `#[Locked] public ?int $penggunaId = null` dan menambahkan `#[Locked]` pada `$mahasiswaId`.
   - Untuk mahasiswa tanpa akun, email bersifat `nullable` (opsional). Jika email diisi valid dan unik (`max:50`, `unique:pengguna,username`), sistem dalam satu transaksi membuat baris `pengguna` (`username` = email, `password` = hash NIM, `role` = `mahasiswa`, `is_active` = `true`) lalu mengisi `mahasiswa.id_pengguna`. Jika email dikosongkan, `id_pengguna` tetap `NULL`. Mahasiswa yang sudah punya akun tetap wajib mengisi email sesuai aturan lama.
   - `resources/views/livewire/mahasiswa/edit.blade.php`: menyesuaikan label dan atribut `required` pada input email untuk mahasiswa tanpa akun.

4. **Hapus Mahasiswa Tanpa Akun (`KF-MHS-23`):**
   - `App\Livewire\Mahasiswa\Index` & `resources/views/livewire/mahasiswa/index.blade.php`: menambahkan properti `$deleteHasAkun` dan alert error flash.
   - Jika mahasiswa tanpa akun memiliki baris `kuliah` (status apa pun), dialog konfirmasi tidak menyebut akun, tombol `Hapus` disembunyikan, dan aksi `delete()` di server menolak dengan pesan `"Mahasiswa tidak dapat dihapus karena memiliki riwayat kelas."`.
   - Jika tidak memiliki baris `kuliah`, mahasiswa dihapus permanen dan dialog tidak menyebut akun login. Mahasiswa dengan akun tetap mengikuti aturan lama.

5. **Feature Tests (`KF-MHS-20..24`):**
   - `tests/Feature/MahasiswaTest.php`: menambah 7 test case baru (multiple `NULL` di `id_pengguna`, badge `"Belum ada akun"` & null-safety search/sort, edit tanpa email, edit mengisi email membuat `Pengguna` atomik dengan password = hash NIM, tolak email duplikat/invalid, mahasiswa berakun tetap wajib email, hapus permanen & penolakan hapus jika punya `kuliah` untuk mahasiswa tanpa akun).
   - `tests/Feature/PesertaKelasTest.php`: menambah 1 test case bahwa mahasiswa tanpa akun diperbolehkan ditambahkan ke kelas dan tampil di daftar peserta.
   - `tests/Feature/CapaianAngkatanTest.php`: menambah 1 test case bahwa mahasiswa tanpa akun yang sudah dinilai tetap dihitung di rekap capaian angkatan (`KF-MHS-24`).

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Kegagalan 1 Tes Lama pada `CapaianAngkatanTest` (`config/obe.php`)
- **Masalah & Gejala:**
  Saat menjalankan `php artisan test`, terdapat 1 kegagalan di luar cakupan Tahap 1 pada `CapaianAngkatanTest` baris 119 (`batas_lulus_kosong_menampilkan_strip_pada_kolom_lulus_dan_persentase_serta_tidak_menggambar_radar`) dengan pesan `Failed asserting that 70 is null.`
- **Penyebab (Root Cause):**
  File `config/obe.php` pada branch `revisi-dosen2` saat ini berisi `'batas_lulus_cpl' => 70` dan `'batas_lulus_cpmk' => 60`, bukan `null` seperti yang diasumsikan oleh asersi tes lama tersebut.
- **Solusi & Implementasi:**
  Tidak mengubah `config/obe.php` maupun asersi tes lama tersebut karena berada di luar cakupan Tahap 1; temuan dilaporkan apa adanya kepada pengguna.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian Terfokus (`php artisan test tests/Feature/MahasiswaTest.php tests/Feature/PesertaKelasTest.php --compact`):** **47 passed, 243 assertions** (`0 failed`).
- **Pengujian Terkait + Capaian Angkatan (`php artisan test tests/Feature/MahasiswaTest.php tests/Feature/PesertaKelasTest.php tests/Feature/CapaianAngkatanTest.php --compact`):** **55 passed, 1 failed** (307 assertions; 1 gagal hanya pada tes lama `CapaianAngkatanTest` baris 119 karena `config/obe.php` bernilai `70`, sedangkan tes baru `KF-MHS-24` pada file yang sama lulus).
- **Pengujian Full Suite (`php artisan test --compact`):** **282 passed, 1 failed** (1356 assertions; 1 gagal yang sama pada `CapaianAngkatanTest` baris 119).
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `database/migrations/2026_12_17_023620_make_mahasiswa_id_pengguna_nullable.php`

### File yang Diubah (*Modified Files*):
- `app/Models/Mahasiswa.php`
- `database/factories/MahasiswaFactory.php`
- `app/Livewire/Mahasiswa/Index.php`
- `app/Livewire/Mahasiswa/Edit.php`
- `app/Livewire/PesertaKelas/Create.php`
- `resources/views/livewire/mahasiswa/index.blade.php`
- `resources/views/livewire/mahasiswa/edit.blade.php`
- `tests/Feature/MahasiswaTest.php`
- `tests/Feature/PesertaKelasTest.php`
- `tests/Feature/CapaianAngkatanTest.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- Seluruh file migrasi lama di `database/migrations/`.
- `config/obe.php`, `config/app.php`, `.env`, `composer.json`, dan dokumen PRD di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Tahap 2: Import Peserta Kelas dari Excel (`KF-PESERTA-20..28`)

Tanggal: 17 Desember 2026  
Topik: Instalasi `phpoffice/phpspreadsheet`, Layanan Parsing & Transaksi Import Excel (`PesertaImportService`), Penyimpanan Sementara Privat Anti-Manipulasi, Pratinjau Terkelompok, dan Feature Tests (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Instalasi Library Excel (`phpoffice/phpspreadsheet`):**
   - Memverifikasi `ext-zip` (`zip`) dan `ext-gd` (`gd`) aktif di `php -m`, lalu memasang `phpoffice/phpspreadsheet` (`^5.13` / `5.13.0`) melalui Composer.

2. **Layanan Import Excel (`App\Services\PesertaImportService`):**
   - **Penyimpanan sementara privat:** menyimpan file `.xlsx` ke `storage/app/private/imports/peserta-kelas/{uuid}.xlsx` beserta file metadata `{uuid}.json` yang mengikat token ke `id_pengguna`, `id_kelas`, dan batas kedaluwarsa 1 jam (`3600` detik), serta membersihkan file lama atau yang sudah kedaluwarsa.
   - **Pembacaan & validasi file (`A3`, `KF-PESERTA-21`, `KF-PESERTA-22`):** membaca sheet pertama, mencari header `NIM` dan `Nama` (case-insensitive, trim spasi tepi, posisi kolom bebas, kolom lain diabaikan), melewati baris kosong, membaca NIM sebagai teks atau bilangan bulat murni, menolak notasi ilmiah atau desimal, dan memvalidasi NIM (angka 12–50 digit) serta Nama (wajib, maks. 100 karakter) dengan menyebut nomor baris Excel.
   - **Pratinjau terkelompok (`KF-PESERTA-23..26`):** mengelompokkan hasil menjadi *Sudah terdaftar*, *Akan dibuat baru*, *Akan diaktifkan kembali*, dan *Sudah menjadi peserta*; memberi penanda `⚠️ Nama berbeda` (tanpa menimpa nama sistem) dan peringatan `⚠️ Nama sama dengan NIM {nim}. Periksa kembali.` pada calon mahasiswa baru; mendeteksi penyebab batal semua (NIM ganda di file, akun nonaktif `pengguna.is_active = false`, peserta aktif di kelas lain MK sama) sambil tetap mengizinkan mahasiswa tanpa akun (`id_pengguna` `NULL`); serta menampilkan daftar peserta aktif yang tidak ada di file sebagai informasi saja.
   - **Simpan atomik (`KF-PESERTA-27`):** saat Simpan, file dibaca ulang dari storage privat dan divalidasi ulang penuh terhadap kondisi database terkini di dalam `DB::transaction()` (semua berhasil atau rollback total), membuat mahasiswa baru dengan `id_pengguna = null` secara aman terhadap import bersamaan (`insertOrIgnore` + `lockForUpdate`), mendaftarkan `kuliah` `submitted`, dan mengaktifkan kembali baris `dibatalkan`.

3. **Komponen Control & View Boundary (`App\Livewire\PesertaKelas\Create` & `resources/views/livewire/peserta-kelas/create.blade.php`):**
   - Menambahkan tab mode `"Ketik NIM"` (perilaku lama tetap utuh) dan `"Unggah Excel"` (`KF-PESERTA-20`), petunjuk `"Gunakan file dari bagian akademik, jangan mengetik ulang NIM."`, batas unggahan 2 MB tanpa tombol template, `#[Locked] public ?string $importToken`, serta penegakan otorisasi dosen pengampu kelas pada `mount()`, setiap aksi, dan `render()`.
   - Tombol `Simpan` pratinjau tidak ditampilkan apabila terdapat penyebab batal (`! $importPreview['can_save']`).
   - Setelah simpan berhasil, file sementara dihapus dan pengguna diarahkan ke `peserta-kelas.index` dengan ringkasan jumlah (`KF-PESERTA-28`).

4. **Feature Tests (`tests/Feature/PesertaKelasImportTest.php`):**
   - Menulis 10 skenario feature test yang menguji otorisasi server, validasi file/header/ukuran/format, aturan baca sel teks/integer/notasi ilmiah/desimal, pratinjau 4 kelompok + peringatan + peserta tidak di file, penyebab batal semua, izin mahasiswa tanpa akun, keamanan manipulasi pratinjau & `#[Locked]` token, re-validasi atomik DB, import bersamaan NIM baru yang sama, upload ulang file, batal pratinjau, dan cleanup kedaluwarsa 1 jam.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: Referensi *Flyweight* `Cell` pada PhpSpreadsheet 5.x Tertimpa Saat Dua `getCell()` Dipanggil Berurutan
- **Masalah & Gejala:**
  Saat membaca baris Excel dengan memanggil `$nimCell = $sheet->getCell([$nimCol, $row]);` lalu `$namaCell = $sheet->getCell([$namaCol, $row]);` sebelum memanggil `parseNimCell($nimCell, $row)`, sel NIM dengan format ilmiah `0.00E+00` tidak terdeteksi karena `$nimCell` sudah menunjuk ke sel `Nama` (`B2`, format `General`).
- **Penyebab (Root Cause):**
  Di PhpSpreadsheet, `Worksheet::getCell()` dapat menggunakan ulang objek `Cell` internal, sehingga pemanggilan `getCell()` kedua menimpa koordinat dan style pada referensi `Cell` pertama.
- **Solusi & Implementasi:**
  Mengekstrak dan memvalidasi nilai sel `NIM` langsung pada hasil `$sheet->getCell([$nimCol, $row])` terlebih dahulu sebelum memanggil `$sheet->getCell([$namaCol, $row])` untuk `Nama`.

### Kendala 2: `render()` Mengembalikan 404 Alih-alih 403 Saat Manipulasi `$selectedKelasId`
- **Masalah & Gejala:**
  Pada pengujian otorisasi ketika `$selectedKelasId` diubah ke kelas dosen lain, `render()` sebelumnya memakai `->firstOrFail()` sehingga memicu 404 `ModelNotFoundException` sebelum aksi berikutnya berjalan.
- **Solusi & Implementasi:**
  Mengganti query `render()` agar memanggil `$this->resolveAuthorizedKelas()` yang memverifikasi kepemilikan kelas dan mengembalikan `403 Forbidden`.

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"fixed"}` (lulus pemformatan pada `PesertaKelasImportTest.php`).
- **Pengujian Terkait Setelah Edit Terakhir (`php artisan test tests/Feature/PesertaKelasImportTest.php tests/Feature/PesertaKelasTest.php --compact`):** **33 passed, 202 assertions** (`0 failed`).

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `app/Services/PesertaImportService.php`
- `tests/Feature/PesertaKelasImportTest.php`

### File yang Diubah (*Modified Files*):
- `composer.json` (`phpoffice/phpspreadsheet`)
- `composer.lock`
- `app/Livewire/PesertaKelas/Create.php`
- `resources/views/livewire/peserta-kelas/create.blade.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- `app/Livewire/PesertaKelas/Index.php` & `resources/views/livewire/peserta-kelas/index.blade.php`
- Seluruh migrasi, model Eloquent, modul lain, `.env`, dan dokumen PRD di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Tahap 3: Rekap Capaian Kelas & Service Rumus Bersama (`KF-RKPK-01..06, 08`)

Tanggal: 17 Desember 2026  
Topik: Pembuatan Service Rumus Capaian Bersama (`CapaianService`), Halaman Rekap Capaian Kelas (`RekapCapaianKelas\Index`), Integrasi Menu Dosen, dan Feature Tests (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Service Rumus Bersama (`App\Services\CapaianService`):**
   - Menyatukan rumus capaian addendum bagian 4: `hitungSkorAsesmen()`, `hitungCapaianPersen()`, `evaluasiMkCpmkMahasiswa()` (termasuk aturan asesmen soft delete bernilai ikut dihitung, soft delete tanpa nilai diabaikan, dan asesmen aktif tanpa nilai memicu tanda sementara `*`), `formatAngka()`, `formatSkorPersen()`, dan `formatSkorBobotPersen()`.
   - Menyediakan `getDosenScopedClasses()` (gabungan kelas yang diampu dan kelas pada MK yang dikoordinir tanpa duplikat), `getClassSemesters()` (daftar `kuliah.semester` unik berstatus `submitted`, diurutkan terbaru lebih dulu), dan `hitungRekapCapaianKelas()` (perhitungan per peserta dan rata-rata kelas seluruh peserta non-sementara).

2. **Komponen Control & View Boundary (`App\Livewire\RekapCapaianKelas\Index` & `resources/views/livewire/rekap-capaian-kelas/index.blade.php`):**
   - **Otorisasi ketat (`KF-RKPK-01`):** hanya untuk Dosen; Admin, Mahasiswa, dan guest ditolak (403/login). Mengakses atau mengubah ID kelas ke kelas tidak ada atau di luar cakupan ditolak `403`.
   - **Filter Kelas & Semester (`KF-RKPK-02`):** dropdown kelas berformat `kode_mk - nama_kls (nama_mk)`, dropdown semester otomatis terisi semester terbaru, perubahan kelas/semester memuat ulang tabel.
   - **Tabel & Rata-rata Kelas (`KF-RKPK-03..06`):** kolom `No`, `NIM`, `Nama`, dan per CPMK terurut alami (CPMK soft delete hanya tampil jika bernilai pada kelas + semester tersebut dengan label `(tidak aktif)`). Sel berformat `skor (persen%)` dengan `*` sementara atau `-` tanpa nilai. Baris `Rata-rata Kelas` dihitung dari seluruh peserta non-sementara dan selalu berada di bawah tanpa ikut terurut atau terpaginasi.
   - **Pencarian, Urutan, Paginasi & Kondisi Kosong (`KF-RKPK-06`, `KF-RKPK-08`):** pencarian NIM/Nama, sorting `NIM` (default asc) & `Nama`, pilihan `10/25/50/100` entri, `"Showing x to y of z entries"`, serta pesan kondisi kosong (`"Anda belum memiliki kelas."`, `"Pilih kelas terlebih dahulu."`, `"Tidak ada data"`). Mahasiswa tanpa akun (`id_pengguna` `NULL`) tampil normal dan ikut dihitung.

3. **Rute & Menu Sidebar (`routes/web.php` & `resources/views/layouts/app.blade.php`):**
   - Menambahkan rute `/rekap-capaian-kelas` (`rekap-capaian-kelas.index`) dengan middleware `role:dosen`.
   - Menambahkan menu sidebar `"Rekap Capaian Kelas"` di bawah Menu Dosen bagi dosen yang menjadi Koordinator MK dan/atau Pengampu MK (dosen tanpa penugasan tidak melihat menu fitur).

4. **Feature Tests (`tests/Feature/RekapCapaianKelasTest.php`):**
   - Menguji otorisasi penuh (guest, Admin, Mahasiswa, dosen kosong, kelas dosen lain, ID kelas tidak ada), cakupan gabungan koordinator + pengampu tanpa duplikat, urutan & filter semester, rumus `30 (75%)` & `28 (70%)` & `42,5 (85%)`, penanda sementara `*` dikecualikan dari rata-rata, soft delete bernilai vs tanpa nilai, null-safety mahasiswa tanpa akun, serta pencarian/sorting/paginasi yang tidak memengaruhi rata-rata kelas.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

- Tidak ada kendala teknis berarti; seluruh kebutuhan `KF-RKPK-01..06, 08` berjalan dan lulus seluruh pengujian.

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"fixed"}` (lulus pemformatan pada `app/Services/CapaianService.php`).
- **Pengujian Terkait Setelah Edit Terakhir (`php artisan test tests/Feature/RekapCapaianKelasTest.php --compact`):** **4 passed, 53 assertions** (`0 failed`).
- **Pengujian Menu & Auth (`php artisan test tests/Feature/AuthTest.php --compact`):** **15 passed, 70 assertions** (`0 failed`).

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `app/Services/CapaianService.php`
- `app/Livewire/RekapCapaianKelas/Index.php`
- `resources/views/livewire/rekap-capaian-kelas/index.blade.php`
- `tests/Feature/RekapCapaianKelasTest.php`

### File yang Diubah (*Modified Files*):
- `routes/web.php`
- `resources/views/layouts/app.blade.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- Seluruh migrasi, model Eloquent, modul lain (termasuk `RaporObe`), `.env`, `composer.json`, dan dokumen PRD di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Tahap 4: Export Rekap Capaian Kelas ke `.xlsx` (`KF-RKPK-07`)

Tanggal: 17 Desember 2026  
Topik: Implementasi Export `.xlsx` Rekap Capaian Kelas (`RekapKelasExportService`), Tombol & Aksi Unduh pada `RekapCapaianKelas\Index`, dan Feature Tests (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Layanan Export Excel (`App\Services\RekapKelasExportService`):**
   - `buildFilename()`: membentuk nama berkas `rekap-capaian_{kode_mk}_{nama_kls}_{semester}_{tanggal}.xlsx` dengan mengganti karakter terlarang (seperti `/` pada semester) menjadi `-` agar sesuai Addendum bagian 5.
   - `generateXlsxBinary()`: menyusun file `.xlsx` memakai `phpoffice/phpspreadsheet` dan data dari `CapaianService::hitungRekapCapaianKelas()` (seluruh peserta `submitted` pada kelas + semester terpilih, mengabaikan filter pencarian & paginasi):
     - Blok judul di bagian atas: Mata Kuliah, Kode MK, Nama Kelas, Semester, Dosen Pengampu, dan Tanggal Export.
     - Header kolom: `No`, `NIM`, `Nama`, dua kolom per CPMK (`{kode_cpmk} Skor` dan `{kode_cpmk} Capaian (%)`, termasuk `(tidak aktif)` untuk CPMK soft delete bernilai), dan kolom `Keterangan`.
     - Sel `NIM` disimpan sebagai teks (`DataType::TYPE_STRING` dengan format `NumberFormat::FORMAT_TEXT` `'@'`) agar tidak berubah ke notasi ilmiah.
     - Sel skor & capaian (%) diisi angka numerik murni (`DataType::TYPE_NUMERIC`, dibulatkan maks. 1 desimal agar identik dengan tampilan layar); sel tanpa nilai (`-`) dikosongkan (`null`).
     - Kolom `Keterangan` memuat daftar CPMK sementara (contoh: `CPMK011 sementara`).
     - Baris terakhir `Rata-rata Kelas` (tebal) berisi rata-rata angka numerik dari peserta non-sementara.

2. **Integrasi Komponen & View (`App\Livewire\RekapCapaianKelas\Index` & `resources/views/livewire/rekap-capaian-kelas/index.blade.php`):**
   - Menambahkan tombol `"Export Excel"` yang otomatis nonaktif (`disabled`) bila belum memilih kelas atau tidak ada peserta.
   - Menambahkan method `exportExcel()` yang menegakkan otorisasi server (hanya Dosen dalam cakupan pengampu/koordinator kelas terkait; kelas di luar cakupan ditolak `403`), menangani kegagalan pembuatan file dengan pesan aman `"File tidak dapat dibuat, coba lagi."` tanpa detail teknis, dan mengirimkan file unduhan `.xlsx`.

3. **Feature Tests (`tests/Feature/RekapCapaianKelasTest.php`):**
   - Menambahkan 3 skenario uji baru untuk `KF-RKPK-07`: tombol nonaktif saat kosong & otorisasi unduhan, verifikasi isi biner `.xlsx` dengan `PhpSpreadsheet\Reader\Xlsx` (blok judul, seluruh peserta lintas halaman & mengabaikan search, NIM string format `'@'`, skor/capaian numerik, sel kosong, kolom `Keterangan`, baris `Rata-rata Kelas`, serta sanitasi nama file), dan penanganan error aman saat gagal membuat file.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

- Tidak ada kendala teknis; rumus di UI dan export `.xlsx` identik karena sama-sama bersumber dari `App\Services\CapaianService`.

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.
- **Pengujian Terkait (`php artisan test tests/Feature/RekapCapaianKelasTest.php --compact`):** **7 passed, 90 assertions** (`0 failed`).

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `app/Services/RekapKelasExportService.php`

### File yang Diubah (*Modified Files*):
- `app/Livewire/RekapCapaianKelas/Index.php`
- `resources/views/livewire/rekap-capaian-kelas/index.blade.php`
- `tests/Feature/RekapCapaianKelasTest.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- `app/Services/CapaianService.php` (sudah siap dari Tahap 3), seluruh migrasi, model Eloquent, modul `RaporObe`, `.env`, `composer.json`, dan dokumen PRD di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk peninjauan serta commit.*


---
---

# Catatan Serah Terima Sesi Pengerjaan — Tahap 5: Unduh PDF Rapor OBE Mahasiswa (`KF-RPR-20..26`)

Tanggal: 17 Desember 2026  
Topik: Instalasi `barryvdh/laravel-dompdf`, Uji Coba & Integrasi Grafik Radar CPL Vector SVG pada PDF, Penyatuan Rumus Rapor di `CapaianService`, Controller & Template PDF A4 Tegak, serta Feature Tests (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Instalasi & Uji Coba Library PDF (`barryvdh/laravel-dompdf`):**
   - Memasang `barryvdh/laravel-dompdf` (`v3.1.2`, dengan `dompdf/dompdf` `v3.1.6` & `dompdf/php-svg-lib` `1.0.2`).
   - Melakukan uji coba 1 halaman grafik radar CPL terlebih dahulu menggunakan SVG ber-atribut presentasi langsung (`<img src="data:image/svg+xml;base64,...">`) dan memverifikasi hasil render PDF secara visual sebelum membangun sisa dokumen.

2. **Penyatuan Rumus Rapor di Service Bersama (`App\Services\CapaianService` & `App\Livewire\RaporObe\Index`):**
   - Memindahkan logika `hitungRapor()` dan `generateRadarChartData()` ke `CapaianService::hitungRaporMahasiswa()` dan `CapaianService::generateRadarChartData()` beserta penyusunan `cpl_details` (rincian per CPL → MK berkontribusi → daftar CPMK milik MK & CPL tersebut).
   - Memperbarui `App\Livewire\RaporObe\Index` agar memanggil `CapaianService::hitungRaporMahasiswa()` sehingga tampilan layar Rapor OBE dan PDF memakai satu rumus yang identik tanpa duplikasi.

3. **Pembuatan PDF, Rute, Controller, & Template (`RaporPdfService`, `RaporObePdfController`, `resources/views/pdf/rapor-obe.blade.php`):**
   - **Tombol Unduh (`KF-RPR-20`):** menambahkan tombol `"Unduh PDF"` pada `resources/views/livewire/rapor-obe/index.blade.php` (hanya tampil bila `$hasNilai` bernilai `true`; bagian layar lainnya tidak diubah) serta alert flash error.
   - **Otorisasi & Rute (`KF-RPR-21`, `KF-RPR-26`):** menambahkan rute `GET /rapor-obe/unduh-pdf` (`rapor-obe.pdf`) dengan middleware `role:mahasiswa` dan pemeriksaan server-side pada `RaporObePdfController` (hanya data mahasiswa login tanpa parameter ID mahasiswa; Admin/Dosen/guest ditolak; tanpa nilai diarahkan aman ke `rapor-obe.index` dengan pesan `"Data nilai belum tersedia"`; gagal buat PDF menampilkan `"PDF tidak dapat dibuat, coba lagi."` tanpa detail teknis).
   - **Isi & Urutan PDF A4 Tegak (`KF-RPR-22..25`):**
     1. Identitas (`"Laporan Capaian Pembelajaran (Rapor OBE)"`, Nama, NIM, Tanggal Cetak zona waktu `Asia/Jakarta` / WIB tanpa mengubah `config/app.php`).
     2. Ringkasan CPL (Kode CPL, Rumusan CPL, Capaian Gabungan format `skor / bobot (persen%)`) + Grafik Radar CPL (`KF-RPR-24`, fallback teks bila < 3 CPL; tanpa Radar CPMK).
     3. Matriks Capaian MK × CPL beserta baris `Capaian CPL Gabungan`.
     4. Rincian per CPL → per MK berkontribusi → daftar CPMK (`kode_cpmk`, rumusan CPMK, capaian, termasuk label `(tidak aktif)` untuk CPMK soft delete bernilai; nilai per asesmen tidak dicetak).
     5. Keterangan arti `*` dan cara membaca format capaian.
   - **Berkas (`KF-RPR-25`):** nama file `rapor-obe_{nim}_{tanggal}.pdf`, header tabel berulang (`thead { display: table-header-group; }`), dan penomoran `"Halaman {PAGE_NUM} dari {PAGE_COUNT}"` di tiap halaman via Dompdf canvas `page_text()` (tanpa menyimpan file permanen).

4. **Feature Tests (`tests/Feature/RaporObePdfTest.php` & `tests/Feature/RaporObeTest.php`):**
   - Menambahkan 5 skenario uji PDF (otorisasi Admin/Dosen/guest, kondisi tanpa nilai & akses langsung URL unduhan, verifikasi isi HTML/PDF identik dengan `CapaianService` termasuk MK mengulang + soft delete `(tidak aktif)` + tanpa Radar CPMK + tanpa nilai per asesmen + header download `.pdf`, kondisi < 3 CPL tanpa grafik, dan pesan aman saat kegagalan pembuatan PDF).

---

## 2. Kendala / Masalah yang Muncul & Solusinya

- **Pertanyaan/Catatan Uji Coba Radar:** Uji coba 1 halaman grafik radar CPL pada `barryvdh/laravel-dompdf` berhasil merender poligon grid, angka skala, sumbu, poligon data transparan, titik, dan label CPL secara tajam sebagai SVG vektor base64, sehingga tidak diperlukan fallback PNG GD maupun `spatie/laravel-pdf`.
- **Temuan Pra-Ada:** Pada full suite `php artisan test --compact`, 1 tes lama pada `CapaianAngkatanTest` baris 119 tetap gagal karena `config/obe.php` bernilai `70` alih-alih `null` (sudah tercatat sejak Tahap 1).

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.
- **Pengujian Rapor OBE & PDF (`php artisan test tests/Feature/RaporObeTest.php tests/Feature/RaporObePdfTest.php --compact`):** **26 passed, 145 assertions** (`0 failed`).
- **Pengujian Full Suite (`php artisan test --compact`):** **304 passed, 1 failed** (1599 assertions; 1 gagal hanya pada tes lama `CapaianAngkatanTest` baris 119 karena `config/obe.php`).

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `app/Services/RaporPdfService.php`
- `app/Http/Controllers/RaporObePdfController.php`
- `resources/views/pdf/rapor-obe.blade.php`
- `tests/Feature/RaporObePdfTest.php`

### File yang Diubah (*Modified Files*):
- `composer.json` (`barryvdh/laravel-dompdf`)
- `composer.lock`
- `app/Services/CapaianService.php`
- `app/Livewire/RaporObe/Index.php`
- `resources/views/livewire/rapor-obe/index.blade.php`
- `routes/web.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- `config/app.php`, `config/obe.php`, seluruh migrasi, model Eloquent, `.env`, dan dokumen PRD di `docs/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk peninjauan serta commit.*



---
---

# Catatan Serah Terima Sesi Pengerjaan — Perbaikan UI Rekap, Rapor OBE, & Pemisahan Halaman Import Peserta Kelas

Tanggal: 17 Desember 2026  
Topik: Penghapusan Ikon Tombol Export/Unduh PDF, Perataan Kanan Tombol Unduh PDF Rapor OBE, Pemindahan Import Excel ke Halaman Tersendiri dari Daftar Peserta Kelas, dan Penyeragaman Tabel Pratinjau Import (`revisi-dosen2`)  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Penghapusan Ikon Tombol Export & Unduh PDF (`rekap-capaian-kelas` & `rapor-obe`):**
   - `resources/views/livewire/rekap-capaian-kelas/index.blade.php`: menghapus elemen ikon `<i class="bi bi-file-earmark-excel me-1"></i>` dari tombol `"Export Excel"`.
   - `resources/views/livewire/rapor-obe/index.blade.php`: menghapus elemen ikon `<i class="bi bi-file-earmark-pdf me-1"></i>` dari tombol `"Unduh PDF"`.

2. **Perataan Kanan Penuh Tombol `"Unduh PDF"` pada Rapor OBE:**
   - `resources/views/livewire/rapor-obe/index.blade.php`: memindahkan layout flex dari elemen `.card-body` (yang di AdminLTE/Bootstrap memiliki pseudo-element `::after` sehingga dapat menggeser posisi akhir item) ke pembungkus `<div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 w-100">` di dalam `.card-body`, dengan pembungkus tombol `ms-sm-auto text-sm-end` agar tombol `"Unduh PDF"` rata kanan penuh pada layar desktop/tablet.

3. **Pemindahan Fitur Import Excel ke Halaman Tersendiri di Sebelah `"Tambah Peserta"`:**
   - `routes/web.php`: menambahkan rute `GET /peserta-kelas/import` (`peserta-kelas.import`) yang mengarah ke `App\Livewire\PesertaKelas\Import` di dalam grup middleware `role:dosen`.
   - `app/Livewire/PesertaKelas/Import.php` & `resources/views/livewire/peserta-kelas/import.blade.php`: membuat komponen Livewire dan tampilan khusus untuk import peserta kelas dari Excel (`.xlsx`), termasuk dukungan query parameter `#[Url(as: 'kelas')]` (`?kelas={id_kelas}`), kunci token/path di server via `#[Locked]`, otorisasi kepemilikan kelas di `mount()`, `previewImport()`, `cancelImportPreview()`, dan `confirmImport()`, serta penyimpanan sementara privat yang dibersihkan saat Simpan/Batal.
   - `resources/views/livewire/peserta-kelas/index.blade.php`: menambahkan tombol `"Import Excel"` (`btn btn-success`) mengarah ke `route('peserta-kelas.import', ['kelas' => $selectedKelas->id_kelas])` tepat di sebelah tombol `"Tambah Peserta"` (nonaktif bila belum ada kelas yang dipilih).
   - `app/Livewire/PesertaKelas/Create.php` & `resources/views/livewire/peserta-kelas/create.blade.php`: mengembalikan halaman `"Tambah Peserta"` agar fokus pada input NIM manual (`Ketik NIM`) tanpa tab `Ketik NIM` / `Unggah Excel`.

4. **Penyeragaman Tabel Pratinjau Import Excel:**
   - `app/Services/PesertaImportService.php`: menambahkan kunci `'preview_rows'` pada keluaran `buildPreview()` (tetap mempertahankan `'groups'` dan `'not_in_file'`) yang berisi daftar baris pratinjau terurut dengan `'status_key'`, `'status_label'`, `'row_number'`, `'nim'`, `'nama_excel'`, `'nama_sistem'`, `'name_differs'`, dan `'same_name_warning'`.
   - `resources/views/livewire/peserta-kelas/import.blade.php`: menampilkan hasil pratinjau dalam satu tabel terpadu bergaya daftar Kelola Peserta Kelas (`table table-hover table-striped align-middle mb-0`) dengan kolom `NIM`, `Nama di Excel`, `Nama di Sistem`, `Status` (badge status), dan `Keterangan` (catatan perbedaan nama/peringatan nama sama), diikuti tabel informasi untuk peserta terdaftar yang tidak tercantum di file.

5. **Pembaruan Feature Tests:**
   - `tests/Feature/PesertaKelasImportTest.php`: menyesuaikan seluruh skenario import ke komponen `App\Livewire\PesertaKelas\Import`, memverifikasi keberadaan tombol `"Import Excel"` di `PesertaKelas\Index`, ketiadaan tab `"Unggah Excel"` di `PesertaKelas\Create`, serta struktur satu tabel pratinjau (`table-hover table-striped`, kolom `Status` & `Keterangan`).
   - `tests/Feature/RekapCapaianKelasTest.php` & `tests/Feature/RaporObePdfTest.php`: memverifikasi ketiadaan kelas ikon tombol (`bi-file-earmark-excel`, `bi-file-earmark-pdf`) dan posisi rata kanan tombol `"Unduh PDF"` (`ms-sm-auto text-sm-end`).

---

## 2. Kendala / Masalah yang Muncul & Solusinya

- **Pertanyaan Klarifikasi Letak & Format Pratinjau:**
  - User sebelumnya mengklarifikasi bahwa `"Import Excel"` diletakkan di halaman Kelola Peserta Kelas tepat di sebelah tombol `"Tambah Peserta"` dan mengarah ke halaman tersendiri, serta tabel pratinjau diseragamkan menjadi satu tabel `table-hover table-striped` dengan kolom `Status` dan `Keterangan` per baris.
- **Kegagalan Tes Lama pada Full Suite:**
  - Satu kegagalan lama yang sama di luar cakupan sesi ini masih muncul pada `tests/Feature/CapaianAngkatanTest.php:119` (`Failed asserting that 70 is null.`) karena `config/obe.php` saat ini bernilai `70` untuk `batas_lulus_cpl`.

---

## 3. Hasil Pengujian & Verifikasi

- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** `{"tool":"pint","result":"passed"}`.
- **Pengujian Terfokus (`php artisan test tests/Feature/PesertaKelasImportTest.php tests/Feature/PesertaKelasTest.php tests/Feature/RekapCapaianKelasTest.php tests/Feature/RaporObeTest.php tests/Feature/RaporObePdfTest.php --compact`):** **66 passed, 450 assertions** (`0 failed`).
- **Pengujian Full Suite (`php artisan test --compact`):** **304 passed, 1 failed** (305 total tests, 1612 assertions; 1 gagal hanya pada tes lama `CapaianAngkatanTest` baris 119).

---

## 4. Daftar File yang Terlibat

### File Baru (*New Files*):
- `app/Livewire/PesertaKelas/Import.php`
- `resources/views/livewire/peserta-kelas/import.blade.php`

### File yang Diubah (*Modified Files*):
- `app/Services/PesertaImportService.php`
- `app/Livewire/PesertaKelas/Create.php`
- `resources/views/livewire/peserta-kelas/create.blade.php`
- `resources/views/livewire/peserta-kelas/index.blade.php`
- `resources/views/livewire/rekap-capaian-kelas/index.blade.php`
- `resources/views/livewire/rapor-obe/index.blade.php`
- `routes/web.php`
- `tests/Feature/PesertaKelasImportTest.php`
- `tests/Feature/RekapCapaianKelasTest.php`
- `tests/Feature/RaporObePdfTest.php`
- `docs/note 3.md`

### File yang Tidak Diubah:
- `config/obe.php`, `config/app.php`, `.env`, `composer.json`, seluruh migration lama, dan dokumen PRD di `docs/fitur/`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perubahan git belum di-commit/push dan diserahkan kepada pengguna untuk peninjauan serta commit.*



---
---

# Catatan Serah Terima Sesi Pengerjaan — Pemindahan Kelola CPMK dari Admin ke Dosen Koordinator MK

Tanggal: 18 Desember 2026  
Topik: Pemindahan CRUD Penuh Kelola CPMK dari Admin ke Dosen Koordinator MK, Penghapusan Tampilan Baca-Saja Koordinator, Penguncian Nomor Kode CPMK, Dialog Konfirmasi Rumusan Lintas MK, dan Penyesuaian Pesan KM-06/KN-16  
Status: Selesai (✅)

---

## 1. Ringkasan yang Telah Dikerjakan

1. **Pemindahan Hak Akses & Rute Kelola CPMK (`routes/web.php`, `resources/views/layouts/app.blade.php`):**
   - Memindahkan grup rute `cpmk.*` (`/cpmk`, `/cpmk/tambah`, `/cpmk/{cpmk}/edit`) dari middleware `role:admin` ke `role:dosen`, sehingga akses langsung oleh Admin, Mahasiswa, maupun tamu ditolak (`403` / redirect login).
   - Menghapus rute baca-saja `/dosen/cpmk` (`cpmk.dosen`) beserta komponen `App\Livewire\Cpmk\DosenIndex` dan view `resources/views/livewire/cpmk/dosen-index.blade.php`.
   - Menghapus menu `Kelola CPMK` dari blok sidebar Admin di `resources/views/layouts/app.blade.php`, serta mengganti menu `CPMK` pada blok Dosen Koordinator menjadi `Kelola CPMK` yang mengarah ke `route('cpmk.index')`.

2. **Penegakan Otorisasi Sisi Server & Properti `#[Locked]` (`app/Livewire/Cpmk/Index.php`, `Create.php`, `Edit.php`):**
   - Menegakkan otorisasi Dosen Koordinator MK (`pengguna.role === 'dosen'` dan `matakuliah.id_dosen_kordinator === id_dosen` login) pada `mount()`, `render()`, dan setiap aksi Livewire (`confirmDelete`, `delete`, `confirmRestore`, `restore`, `confirmForceDelete`, `forceDelete`, `save`, `addAsesmenRow`, `removeAsesmenRow`, `confirmSaveAfterPrompt`, `confirmRumusanChange`).
   - Mengunci properti identitas dan konteks dengan atribut `#[Locked]`:
     - `Cpmk\Index`: `$deleteMkCpmkId`, `$deleteKodeCpmk`, `$deleteKodeMk`, `$deleteNamaMk`, `$deleteKodeCpl`, `$deleteHasNilai`, `$restoreMkCpmkId`, `$restoreKodeCpmk`, `$forceDeleteMkCpmkId`, `$forceDeleteKodeCpmk`, `$forceDeleteNilaiCount`.
     - `Cpmk\Create`: `$kode_mk`.
     - `Cpmk\Edit`: `$id_mk_cpmk`, `$kode_cpmk`, `$kode_mk`, `$kode_cpl`, `$deskripsi_cpl`, `$nama_mk`, `$sharedMkList`, `$bobotChangeConfirmed`, `$rumusanChangeConfirmed`.
   - Pada `Cpmk\Edit::save()` dan `removeAsesmenRow()`, validasi status bernilai (`hasNilai()`), `teknik_penilaian` asli, dan `bobot_persentase` asli diverifikasi langsung terhadap record `Asesmen` di database agar tidak bergantung pada array input dari sisi client.
   - Dropdown pilihan MK pada `Cpmk\Index` dibatasi hanya untuk MK yang dikoordinir oleh dosen yang login, dengan penanda **"belum lengkap"** dan lencana **Total Bobot MK: X% / 100%** tetap tampil.

3. **Pembuatan Kode CPMK Aman Konkurensi & Mode "Pakai CPMK yang Sudah Ada" (`app/Models/Cpmk.php`, `app/Livewire/Cpmk/Create.php`):**
   - Memindahkan pemanggilan `Cpmk::generateNextKode()` dan seluruh pengecekan kode ke dalam `DB::transaction(...)` dengan penguncian baris (`lockForUpdate()` pada baris induk `cpl` dan baris `cpmk` ber-prefix sama, serta `lockForUpdate()` pada baris `matakuliah` untuk pengecekan batas total bobot 100%).
   - Mode **"Pakai CPMK yang Sudah Ada"** hanya menampilkan CPMK (kode, rumusan, CPL) yang `kode_cpl`-nya ada di `mk_cpl` MK tujuan dan belum dipetakan ke MK itu, serta melakukan pengecekan ulang terhadap `mk_cpl` dan `mk_cpmk` di dalam transaksi saat simpan.

4. **Dialog Konfirmasi Perubahan Rumusan CPMK Lintas MK (`app/Livewire/Cpmk/Edit.php`, `resources/views/livewire/cpmk/edit.blade.php`):**
   - Menghapus kotak info statis R10 (`CPMK Lintas Mata Kuliah`) dari form Edit.
   - Menambahkan modal dialog konfirmasi **Ya** / **Batal** yang menampilkan daftar MK lain yang terpengaruh (`kode_mk - nama_mk`) apabila Koordinator mengubah rumusan CPMK yang dipakai oleh lebih dari satu relasi `mk_cpmk` aktif. Jika hanya dipakai satu MK aktif, penyimpanan berlangsung tanpa dialog.

5. **Pembaruan Teks Pesan (`create.blade.php`, `Create.php`, `Index.php`, `nilai/index.blade.php`):**
   - KM-06 dan pesan gagal pulihkan CPMK saat CPL belum terdaftar pada `mk_cpl`: `"MK ini belum memiliki CPL. Hubungi Admin."`
   - Peringatan KN-16 pada Input Nilai (`resources/views/livewire/nilai/index.blade.php`): diakhiri dengan `"Hubungi Dosen Koordinator MK."`

6. **Pembaruan Pengujian Fitur (`tests/Feature/CpmkTest.php`, `PemulihanDataTerhapusTest.php`, `NilaiTest.php`, `SubCpmkTest.php`):**
   - Memperbarui skenario uji untuk Admin ditolak 403, Dosen tanpa koordinasi ditolak 403, Koordinator MK lain ditolak 403 pada rute maupun aksi Livewire, Koordinator berhak penuh CRUD/Pulihkan/Hapus Permanen di MK-nya sendiri, validasi `#[Locked]`, mode existing, dialog konfirmasi rumusan lintas MK, serta teks pesan baru.

---

## 2. Kendala / Masalah yang Muncul & Solusinya

### Kendala 1: `SubCpmkTest` Masih Menguji Hapus CPMK Induk Menggunakan Aktor Admin
- **Masalah & Gejala:**
  Saat menjalankan `php artisan test --filter=Cpmk`, test `parent CPMK deletion cascades to sub-cpmk (KF-SUB-10)` di `tests/Feature/SubCpmkTest.php` gagal dengan error `Invalid Livewire snapshot structure` karena komponen `App\Livewire\Cpmk\Index` langsung mengembalikan `403 Forbidden` ketika diuji dengan aktor Admin.
- **Penyebab (Root Cause):**
  Test tersebut ditulis sebelum pemindahan otorisasi Kelola CPMK, sehingga menggunakan `$admin` untuk memanggil `Livewire::test(App\Livewire\Cpmk\Index::class)` guna menghapus CPMK induk.
- **Solusi & Implementasi:**
  Memperbarui test di `tests/Feature/SubCpmkTest.php:474` agar bertindak sebagai `$this->userKoordinator` (Dosen Koordinator MK terkait).

### Kendala 2: `updatedSelectedExistingCpmk()` Mengosongkan Pilihan Sebelum Pengecekan Ulang di `save()`
- **Masalah & Gejala:**
  Saat menguji skenario penolakan server apabila client mengirim `selectedExistingCpmk` yang CPL-nya tidak terdaftar pada `mk_cpl`, pesan error yang muncul adalah `"Data tidak boleh kosong"` alih-alih `"CPL milik CPMK ini belum terdaftar pada mata kuliah ini"`.
- **Penyebab (Root Cause):**
  Hook `updatedSelectedExistingCpmk()` di `Cpmk\Create` sempat mereset `$this->selectedExistingCpmk = ''` ketika CPMK tidak valid untuk MK tujuan, sehingga saat `save()` dipanggil properti sudah kosong.
- **Solusi & Implementasi:**
  Pada `updatedSelectedExistingCpmk()`, hanya mengosongkan pratinjau `$this->kode_cpl` dan `$this->deskripsi_cpmk` jika tidak cocok, tanpa menghapus `$this->selectedExistingCpmk`, sehingga pengecekan ulang di `save()` tetap menangkap pelanggaran `mk_cpl` secara akurat.

### Kendala 3: Kegagalan Tes Lama pada Full Suite di `CapaianAngkatanTest`
- **Masalah & Gejala:**
  Pada eksekusi penuh `php artisan test`, 302 test lulus dan 1 test di luar cakupan (`CapaianAngkatanTest::batas lulus kosong menampilkan strip...` baris 119) gagal karena `config('obe.batas_lulus_cpl')` bernilai `70` padahal test mengharapkan `null`.
- **Penyebab (Root Cause):**
  Konfigurasi lokal (`config/obe.php` / `obe.batas_lulus_cpl`) di luar modul CPMK/Pemulihan Data/Nilai.
- **Solusi & Implementasi:**
  Tidak mengubah konfigurasi maupun test di luar scope sesuai aturan `AGENTS.md`, serta mencatat hasil pengujian secara terpisah.

---

## 3. Hasil Pengujian & Verifikasi

- **Pengujian `Cpmk` (`php artisan test --filter=Cpmk`):** **76 passed, 392 assertions** (100% passed; mencakup `CpmkTest` dan `SubCpmkTest`).
- **Pengujian `PemulihanData` (`php artisan test --filter=PemulihanData`):** **14 passed, 62 assertions** (100% passed).
- **Pengujian `Nilai` (`php artisan test --filter=Nilai`):** **43 passed, 247 assertions** (100% passed, dijalankan sebelum pembersihan import oleh Pint di `CpmkTest.php`).
- **Pengujian Seluruh Suite (`php artisan test`):** **302 passed, 1 failed (`CapaianAngkatanTest` baris 119 karena `config('obe.batas_lulus_cpl')` bernilai `70`), 1632 assertions**.
- **Format Gaya Kode (`php vendor/bin/pint --dirty --format agent`):** Lolos (`{"tool":"pint","result":"passed"}`).

---

## 4. Daftar File yang Terlibat

- **File Diubah:**
  - `routes/web.php`
  - `resources/views/layouts/app.blade.php`
  - `app/Models/Cpmk.php`
  - `app/Livewire/Cpmk/Index.php`
  - `app/Livewire/Cpmk/Create.php`
  - `app/Livewire/Cpmk/Edit.php`
  - `resources/views/livewire/cpmk/index.blade.php`
  - `resources/views/livewire/cpmk/create.blade.php`
  - `resources/views/livewire/cpmk/edit.blade.php`
  - `resources/views/livewire/nilai/index.blade.php`
  - `tests/Feature/CpmkTest.php`
  - `tests/Feature/PemulihanDataTerhapusTest.php`
  - `tests/Feature/NilaiTest.php`
  - `tests/Feature/SubCpmkTest.php`
  - `docs/note 3.md`
- **File Dihapus:**
  - `app/Livewire/Cpmk/DosenIndex.php`
  - `resources/views/livewire/cpmk/dosen-index.blade.php`
- **File yang Tidak Diubah:**
  - Modul Sub-CPMK (`app/Livewire/SubCpmk/*`, `resources/views/livewire/sub-cpmk/*`), komponen backend `app/Livewire/Nilai/*.php`, model selain `Cpmk.php`, seluruh file di `database/migrations/`, `docs/PRD.md`, `docs/database.md`, `docs/fitur/*`, `docs/usecase/*`, dan `docs/note 2.md`.

---

*Catatan: Sesuai aturan di `AGENTS.md`, seluruh perintah commit dan push diserahkan kepada pengguna.*
