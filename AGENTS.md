# AGENTS.md — Sistem Informasi Manajemen OBE

Sistem web evaluasi capaian pembelajaran berbasis OBE (skripsi), Program Studi
Sistem Informasi, UTM.
Stack: Laravel 13, Livewire 4, Bootstrap 5.3.8 (template AdminLTE 4), PHP 8.5,
MySQL 8.0.30.
Dasar: `docs/PRD.md` v0.21, Use Case V5, ERD V8.

## Cara kerja
- Kerjakan SATU tugas kecil per sesi. Jangan melebar ke fitur lain.
- Sebelum menulis kode, baca `docs/fitur/NN-*.md` dan `docs/usecase/NN-*.md`
  yang bernomor sama dengan tugas, lalu `docs/database.md`.
- Sebelum mengubah file, susun rencana: langkah, file yang diubah, dan
  file yang TIDAK diubah. Tunggu persetujuan saya.
- Ubah seperlunya. Jangan refactor atau merancang ulang bagian yang tidak
  diminta. Jelaskan setiap perubahan secara singkat.
- Jika spesifikasi atau perintah saya bertentangan, tidak jelas, bertabrakan
  dengan aturan di file ini, atau spec/ERD yang dibutuhkan belum ada: berhenti
  dan tanyakan. Jangan menebak. Jelaskan pertentangannya dan tawarkan pilihan.
  Penanda di PRD: **[PERLU DIISI ...]** = belum ada sumber, jangan ditebak;
  **[KONFIRMASI]** = menunggu keputusan, jangan memilih sendiri.
- Migration dibuat per fitur, bukan seluruh ERD sekaligus. Pengecekan data
  terkait yang merujuk tabel yang belum ada ditunda, dan dicatat di
  `docs/tasks.md`.
- Urutan dan status pengerjaan ada di `docs/tasks.md`.

## Aturan domain (tidak boleh dilanggar)
Sumber: `docs/PRD.md` bagian 10–11 (keputusan pembimbing dan keputusan saya).
Jika kode, dokumen lain, atau panduan Laravel Boost
(blok di bagian bawah file ini) bertentangan, aturan ini yang berlaku. Rincian
per fitur (KC-, KS-, KN-, KM-) ada di PRD bagian 11 dan spec `docs/fitur/`.

Penilaian
- Bobot hanya ada di tabel `asesmen` (`bobot_persentase`): satu baris per
  teknik penilaian per CPMK. CPMK dan Sub-CPMK TIDAK punya bobot tersimpan.
  Bobot CPMK = jumlah bobot asesmennya, dihitung, tidak disimpan.
- Penilaian berhenti di level CPMK: Asesmen → CPMK. Sub-CPMK hanya indikator
  (`kode_sub_cpmk`, `kode_cpmk`, `indikator`): tanpa bobot, nilai, atau
  pengaruh ke rapor.
- Total bobot asesmen dalam satu MK (CPMK yang belum di-soft delete): lebih
  dari 100 ditolak saat simpan; kurang dari 100 boleh disimpan dan ditandai
  "belum lengkap". Bobot per asesmen > 0 dan ≤ 100.
- Nilai disimpan di `nilai_asesmen`, unik per (`id_asesmen`, `id_kuliah`).
  Tabel `nilai_sub_cpmk` dan `Nilai_Instrumen` tidak ada dan tidak boleh
  dibuat. Instrumen Penilaian tidak ada di ERD V8.
- Asesmen yang sudah bernilai: baris tidak boleh dihapus, teknik terkunci,
  bobot boleh diubah hanya dengan konfirmasi Ya/Tidak. Asesmen yang belum
  bernilai dihapus permanen (forceDelete).
- Hapus CPMK: tanpa nilai → permanen beserta `asesmen` dan `sub_cpmk`;
  sudah bernilai → soft delete dengan kaskade eksplisit dalam satu transaksi.
  Hapus Sub-CPMK mengikuti CPMK induknya.
- Tahun ajaran tidak ada di sistem (arahan pembimbing). Jangan menambahkannya.
- Fitur 11 (Rapor OBE) dan rumus capaian CPMK/CPL DITAHAN. Jangan dikerjakan
  atau ditebak rumusnya.

Input Nilai
- Dosen Pengampu: pilih kelas yang diampu → pilih CPMK → grid mahasiswa ×
  asesmen, satu tombol Simpan (batch, bukan satu per satu). Rentang nilai 0–100.
- Hanya mahasiswa dengan `kuliah.status_krs` = `submitted`. Sel kosong tetap
  kosong (tidak ada baris), bukan 0. Simpan bersifat atomik.
- Kelas tidak tampil di Input Nilai sampai total bobot asesmen MK = 100
  (MA-01), dan dosen pengampu mendapat peringatan (KN-16).

Peran dan akun
- Kelola CPMK (termasuk asesmen dan bobotnya) dioperasikan Admin untuk semua
  MK. Dosen Koordinator MK hanya melihat (hanya-baca) CPMK dan asesmen pada MK
  yang dikoordinirnya; aksi Tambah/Ubah/Hapus CPMK oleh Dosen ditolak di sisi
  server.
- Kelola Sub-CPMK tetap menjadi tanggung jawab Dosen Koordinator MK, hanya
  untuk MK yang dikoordinirnya. Dosen Koordinator mewarisi hak Dosen Pengampu.
- "Dosen Koordinator MK" dan "Dosen Pengampu MK" BUKAN nilai `role`. Keduanya
  ditentukan dari data: `matakuliah.id_dosen_kordinator` dan `kelas.id_dosen`.
- Hak akses (RBAC): Admin, Dosen (Koordinator MK, Pengampu MK), Mahasiswa.
  Setiap halaman dan aksi harus dicek otorisasinya. Login diwajibkan untuk
  semua fitur.
- Tambah Mahasiswa/Dosen otomatis membuat akun di `pengguna` (username =
  email, password awal = NIM untuk Mahasiswa, NIP untuk Dosen, `is_active` =
  true). Password harus di-hash, tidak boleh disimpan atau dicatat sebagai
  teks biasa. Email hanya disimpan sebagai `pengguna.username` (maks. 50
  karakter); mengubah email mengubah username. Akun admin tidak punya nama.
- Hapus Mahasiswa/Dosen: jika punya data terkait (peserta kelas `kuliah`/nilai atau
  penugasan/CPMK), akun dinonaktifkan (`pengguna.is_active` = false), bukan
  hapus permanen. Selama tabel terkait belum ada, hapus bersifat permanen
  (migration per fitur); pengecekan wajib ditambahkan dan diuji saat tabelnya
  dibuat.
- Dosen yang dinonaktifkan boleh dipilih sebagai koordinator/pengampu baru.
- Pendaftaran peserta kelas (pengganti KRS) adalah versi sederhana: tanpa
  validasi kuota, prasyarat, atau jadwal. Jangan menambahkannya.
- Pendaftaran peserta kelas dilakukan Dosen Pengampu MK (Dosen Koordinator
  mewarisi), hanya untuk kelas dengan `kelas.id_dosen` = dosen login. Mahasiswa
  tidak punya aksi KRS. `kuliah.status_krs` hanya bernilai `submitted` atau
  `dibatalkan` (VARCHAR, bukan ENUM). Detail: `docs/fitur/09-kelola-peserta-kelas.md`.

## Konvensi kode
- Satu komponen Livewire per fitur/halaman. View Bootstrap di
  `resources/views/livewire/`.
- Figma menjadi acuan tampilan. Desainnya meniru Adminator, jadi hasil di
  AdminLTE boleh sedikit berbeda; jika bertentangan, PRD menang. AdminLTE tidak
  boleh menambah fitur, menu, atau field di luar PRD. Pakai hanya kerangka
  layout (app-wrapper, app-header, app-sidebar, app-main); jangan memakai
  halaman demo, mode gelap, atau tombol tema. Aset template harus kompatibel
  Bootstrap 5.3.8; jika ada bagian yang memakai versi lain, laporkan, jangan
  dicampur. Aset dipasang lewat npm (paket `admin-lte` seri 4.x), bukan
  disalin ke proyek. Bootstrap harus ter-resolve ke 5.3.8; catat versi
  AdminLTE yang terpasang di `docs/tasks.md`. Elemen yang tidak ada di Figma
  memakai teks dan pola default di PRD bagian 10 (A9).
- "Show N entries", pencarian, dan urutan kolom: perilakunya ada di PRD,
  cara implementasinya belum diputuskan. Jangan memasang plugin tabel
  JavaScript di atas tabel Livewire.
- Nama tabel dan kolom: snake_case, persis ERD V8 (`docs/database.md`). Jangan
  membetulkan ejaan `matakuliah.id_dosen_kordinator` dan `kelas.nama_kls`.
  Tidak ada tabel atau kolom di luar ERD V8. Satu-satunya perubahan terhadap
  ERD V8: `kuliah.semester` VARCHAR(20) (Revisi - 7). Nilai ENUM snake_case.
- Migrasi bawaan Laravel (`users`, `password_reset_tokens`, `sessions`,
  `cache`, `jobs`) belum diputuskan nasibnya terhadap aturan di atas, dan akun
  memakai `pengguna`, bukan `users`. Saat mengerjakan fitur 00 (Autentikasi),
  tanyakan dulu sebelum menghapus, mengubah, atau menjalankan migrasi itu.
  Jangan menjalankan `php artisan migrate` sebelum ada keputusan.
- Struktur kelas «control» (Controller/Service/Action) belum diputuskan.
  Jangan menentukannya sendiri; tanyakan atau ikuti arahan terpisah.
- Validasi: atribut `#[Validate]` / `rules()` di komponen Livewire (atau Form
  Object Livewire jika field banyak). Jangan campur dengan Form Request.
- Otorisasi: Policy untuk aksi pada model, middleware untuk akses per role.
  Cek juga di dalam method komponen Livewire, bukan hanya di route.
- Soft delete memakai SoftDeletes bawaan Laravel (`deleted_at`), hanya pada
  `cpmk`, `asesmen`, dan `sub_cpmk`. Kaskade ditulis eksplisit dalam satu
  transaksi. Penonaktifan akun memakai `pengguna.is_active`.
- Gaya kode: Laravel Pint. Jalankan sebelum commit.
- Jangan mengubah migrasi lama yang sudah dijalankan. Buat migrasi baru.

## Perintah
- Jalankan tes: `php artisan test`
- Gaya kode: `./vendor/bin/pint`
- Migrasi: `php artisan migrate` (JANGAN `migrate:fresh` atau perintah
  yang menghapus data tanpa izin saya)
- Jalankan server dev: `php artisan serve` dan `npm run dev`

## Batasan
- Jangan membaca, mengubah, atau mencetak isi `.env` atau kredensial.
- Jangan menambah paket Composer/NPM tanpa izin. Pengecualian: `laravel/boost`
  (dependency dev) dan `admin-lte` (npm, seri 4.x) boleh dipasang.
- Jangan menghapus atau menimpa file di `docs/`.
- Jangan commit atau push sendiri; saya yang melakukannya.
- Jangan mengerjakan fitur 11 (Rapor OBE) atau rumus capaian CPMK/CPL.

## Referensi
- `docs/PRD.md` — gambaran sistem, daftar fitur, konteks bersama (bagian 10),
  dan aturan penilaian (bagian 11)
- `docs/database.md` — skema dan ERD V8
- `docs/usecase/`  — spesifikasi per fitur
- `docs/fitur/` - PRD parsial atau PRD per fitur
- `docs/tasks.md` — status pengerjaan
- `docs/desain` - User Interface untuk SIM OBE
- `docs/Class Diagram SIM OBE.md` dan `docs/Activity Diagram SIM OBE.md` - informasi tambahan untuk Deskripsi Use Case Diagram dan Class Diagram

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>