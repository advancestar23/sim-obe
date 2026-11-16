# AGENTS.md — Sistem Evaluasi Managemen OBE

Sistem web evaluasi capaian pembelajaran berbasis OBE (skripsi), Program Studi
Sistem Informasi, UTM.
Stack: Laravel 13, Livewire 4, Bootstrap 5.3.8 (template Adminator, aset
disalin ke proyek), PHP 8.5, MySQL 8.0.30.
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
Jika kode, dokumen lain, atau blok `<laravel-boost-guidelines>` (dari Laravel
Boost) bertentangan, aturan ini yang berlaku. Rincian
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
- Pengelolaan CPMK dan Sub-CPMK menjadi tanggung jawab Dosen Koordinator MK,
  hanya untuk MK yang dikoordinirnya. Dosen Koordinator mewarisi hak Dosen
  Pengampu.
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
- Hapus Mahasiswa/Dosen: jika punya data terkait (KRS/nilai atau
  penugasan/CPMK), akun dinonaktifkan (`pengguna.is_active` = false), bukan
  hapus permanen. Selama tabel terkait belum ada, hapus bersifat permanen
  (migration per fitur); pengecekan wajib ditambahkan dan diuji saat tabelnya
  dibuat.
- Dosen yang dinonaktifkan boleh dipilih sebagai koordinator/pengampu baru.
- KRS adalah versi sederhana: tanpa validasi kuota, prasyarat, atau jadwal.
  Jangan menambahkannya.

## Konvensi kode
- Satu komponen Livewire per fitur/halaman. View Bootstrap di
  `resources/views/livewire/`.
- Figma menjadi acuan tampilan. Adminator tidak boleh menambah fitur, menu,
  atau field di luar PRD. Aset template harus kompatibel Bootstrap 5.3.8; jika
  ada bagian yang memakai versi lain, laporkan, jangan dicampur. Elemen yang
  tidak ada di Figma memakai teks dan pola default di PRD bagian 10 (A9).
- "Show N entries", pencarian, dan urutan kolom: perilakunya ada di PRD,
  cara implementasinya belum diputuskan. Jangan memasang plugin tabel
  JavaScript di atas tabel Livewire.
- Nama tabel dan kolom: snake_case, persis ERD V8 (`docs/database.md`). Jangan
  membetulkan ejaan `matakuliah.id_dosen_kordinator` dan `kelas.nama_kls`.
  Tidak ada tabel atau kolom di luar ERD V8. Nilai ENUM snake_case.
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
  (dependency dev) boleh dipasang.
- Jangan menghapus atau menimpa file di `docs/`.
- Jangan commit atau push sendiri; saya yang melakukannya.
- Jangan mengerjakan fitur 11 (Rapor OBE) atau rumus capaian CPMK/CPL.

## Referensi
- `docs/PRD.md` — gambaran sistem, daftar fitur, konteks bersama (bagian 10),
  dan aturan penilaian (bagian 11)
- `docs/database.md` — skema dan ERD V8
- `docs/usecase/` dan `docs/fitur/` — spesifikasi per fitur
- `docs/tasks.md` — status pengerjaan

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
