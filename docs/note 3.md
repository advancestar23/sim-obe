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