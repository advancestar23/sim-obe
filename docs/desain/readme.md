# Desain UI (Figma)
Tanggal ekspor: 17/11/2026
Template: AdminLTE 4 (Bootstrap 5). Desain Figma meniru Adminator, jadi hasil di AdminLTE boleh sedikit berbeda. Desain hanya acuan tampilan.

## Aturan
1. Desain adalah acuan tampilan. Jika bertentangan dengan PRD, PRD menang.
2. Jangan menambah menu, fitur, atau field yang tidak ada di PRD.
3. Terjemahkan ke Blade/Livewire + Bootstrap (kerangka layout AdminLTE 4). Jangan memasang React/Tailwind, dan jangan memakai halaman demo atau mode gelap AdminLTE.
4. Buka hanya layar yang relevan dengan tugas.
5. Jika tugas menyangkut fitur yang belum punya file desain (lihat "Fitur yang belum punya desain"),
   jangan menebak tampilan dan jangan membuat desain baru. Gunakan layout bersama dan pola default PRD (A9),
   lalu tanyakan sebelum membangun layar yang tidak punya acuan.

## Pemetaan layar
Nama file: `nomor fitur-nama fitur-layar.png` (nomor dan nama fitur sama dengan file PRD modul di `docs/fitur/`). Nama layar mengikuti judul layar di PRD.

| Nama layar di PRD | File | KF |
|---|---|---|
| Login | 00-login.png | KF-AUTH-14 |
| Kelola Data Mahasiswa | 01-kelola-mahasiswa-daftar.png | KF-MHS-14 |
| Tambah Data Mahasiswa | 01-kelola-mahasiswa-tambah.png | KF-MHS-15 |
| Edit Data Mahasiswa | 01-kelola-mahasiswa-edit.png | KF-MHS-15 |
| Konfirmasi Hapus Mahasiswa | 01-kelola-mahasiswa-hapus.png | KF-MHS-16 |
| Kelola Data Dosen | 02-kelola-dosen-daftar.png | KF-DSN-14 |
| Tambah Data Dosen | 02-kelola-dosen-tambah.png | KF-DSN-15 |
| Edit Data Dosen | 02-kelola-dosen-edit.png | KF-DSN-15 |
| Konfirmasi Hapus Dosen | 02-kelola-dosen-hapus.png | KF-DSN-16 |
| Kelola Data Pengguna | 03-kelola-pengguna-daftar.png | KF-PGN-10 |
| Tambah Akun Admin | 03-kelola-pengguna-tambah.png | KF-PGN-11 |
| Edit & Reset Password | 03-kelola-pengguna-edit.png | KF-PGN-11 |
| Konfirmasi Perubahan Status Akun | 03-kelola-pengguna-status.png | KF-PGN-12 |
| Kelola Data CPL | 04-kelola-cpl-daftar.png | KF-CPL-12 |
| Tambah Capaian Pembelajaran Lulusan (CPL) | 04-kelola-cpl-tambah.png | KF-CPL-13 |
| Edit Capaian Pembelajaran Lulusan (CPL) | 04-kelola-cpl-edit.png | KF-CPL-13 |
| Konfirmasi Hapus CPL | 04-kelola-cpl-hapus.png | KF-CPL-14 |
| Kelola Mata Kuliah | 05-kelola-mata-kuliah-daftar.png | KF-MK-01 |
| Tambah Mata Kuliah Baru | 05-kelola-mata-kuliah-tambah.png | KF-MK-05 |
| Edit Data Mata Kuliah | 05-kelola-mata-kuliah-edit.png | KF-MK-13 |
| Konfirmasi Hapus Mata Kuliah | 05-kelola-mata-kuliah-hapus.png | KF-MK-17 |
| Kelola Capaian Pembelajaran Mata Kuliah (CPMK) | 06-kelola-cpmk-daftar.png | KF-CPMK-17 |
| Tambah Capaian Pembelajaran Mata Kuliah (CPMK) | 06-kelola-cpmk-tambah.png | KF-CPMK-18 |
| Edit Capaian Pembelajaran Mata Kuliah (CPMK) | 06-kelola-cpmk-edit.png | KF-CPMK-19 |
| Konfirmasi Hapus CPMK | 06-kelola-cpmk-hapus.png | KF-CPMK-20 |
| Kelola Indikator Sub-CPMK | 07-kelola-subcpmk-daftar.png | KF-SUB-12 |
| Tambah Indikator Sub-CPMK Baru | 07-kelola-subcpmk-tambah.png | KF-SUB-13 |
| Edit Indikator Sub-CPMK | 07-kelola-subcpmk-edit.png | KF-SUB-14 |
| Konfirmasi Hapus Sub-CPMK | 07-kelola-subcpmk-hapus.png | KF-SUB-15 |
| Kelola Data Kelas Mata Kuliah | 08-kelola-kelas-daftar.png | KF-KLS-12 |
| Tambah Kelas Mata Kuliah | 08-kelola-kelas-tambah.png | KF-KLS-13 |
| Edit Data Kelas | 08-kelola-kelas-edit.png | KF-KLS-13 |
| Konfirmasi Hapus Kelas | 08-kelola-kelas-hapus.png | KF-KLS-14 |
| Input Nilai | 10-input-nilai-daftar.png | KF-NILAI-15 |
| Input Nilai (state sebagian sudah ada nilai, tombol "Input Nilai" tersembunyi) | 10-input-nilai-daftar-sebagian.png | KF-NILAI-15 |
| Form Input Nilai | 10-input-nilai-tambah.png | KF-NILAI-16 |
| Edit Nilai Mahasiswa | 10-input-nilai-edit.png | KF-NILAI-17 |
| Rapor OBE (Capaian CPL Mahasiswa) | 11-rapor-obe.png | KF-RPR-09, KF-RPR-10 |

Layout bersama (sidebar, header, Log Out) terlihat di semua layar selain Login (KF-AUTH-15).

## Bagian desain yang berbeda dari PRD (ikuti PRD)
| Di gambar | Yang dipakai | Keputusan |
|---|---|---|
| Label NIDN | NIP | F-4 |
| Program Studi (dialog hapus, info bar Edit Pengguna) | Dihapus | F-1 |
| "ID Akun: ADM-2024-001" | Dihapus | F-2 |
| "Super Admin", foto, nama admin di header | Email + role, avatar inisial | F-3 |
| Placeholder "(11 digit)", "(10 digit)" | Hanya contoh, bukan aturan validasi | F-5 |
| Teks Status Riwayat dan catatan sistem pada dialog hapus | Sesuai PRD | F-6 |
| Input Nilai: dropdown "Pilih Sub-CPMK", satu kolom nilai, judul "Input Nilai Sub-CPMK" | "Pilih CPMK", satu kolom per asesmen, judul "Input Nilai" | F-8 |
| Input Nilai: tombol "Edit Nilai" juga pada baris kosong | Tetap ada; Edit boleh mengisi sel kosong | F-16 |
| Form Input Nilai: sel terisi tampak dapat diedit | Ditampilkan nonaktif | KN-12 |
| Form Tambah/Edit MK tanpa field CPL | Field CPL (multi-pilih, opsional) ditambahkan dengan pola default | FM-1 |
| Form Tambah MK: SKS terisi 3 | Kosong saat awal | FM-3 |
| Dialog hapus MK: "Beban SKS", "Koordinator Pengampu" | "SKS", "Dosen Koordinator" | FM-8 |
| Daftar Kelas: titik status berwarna di samping nama kelas | Dihapus | KF-KLS-12 |
| Form Tambah Kelas: Jam Mulai dan Jam Selesai terisi, memakai "WIB" | Kosong saat awal, format 24 jam, "WIB" tidak disimpan | KF-KLS-13 |
| Form Kelas: contoh isian melebihi 15 karakter | Diganti contoh yang muat 15 karakter | KF-KLS-13 |
| Rapor OBE: kode CPL contoh "CPL-1" | `kode_cpl` apa adanya, mis. CPL01 | KF-RPR-09 |
| Rapor OBE: label baris total pada matriks | "Capaian CPL Gabungan" (bukan rata-rata) | FR-2 |

Penyesuaian khusus CPL, CPMK, dan Sub-CPMK (kode "CPL-01" jadi `CPL01`, CPL terkunci saat Edit CPMK, bobot dan bentuk evaluasi Sub-CPMK dihapus, teks dialog hapus, dan lainnya) ada di bagian "Penyesuaian terhadap desain Figma" pada PRD fitur 04, 06, dan 07. Penyesuaian fitur 10 (judul, dropdown CPMK, kolom per asesmen, dan lainnya) ada di bagian 9a PRD fitur 10. Penyesuaian fitur 05 tercantum pada butir KF-MK-01 s.d. KF-MK-17 dan bagian 7 PRD fitur 05. Penyesuaian fitur 08 ada pada KF-KLS-12 s.d. KF-KLS-14 PRD fitur 08. Penyesuaian fitur 11 ada pada KF-RPR-09, KF-RPR-10, dan KF-RPR-14 PRD fitur 11.

## Fitur yang belum punya desain
File desain di atas hanya mencakup fitur 00-04, 06, dan 07. Fitur berikut belum punya layar Figma.
Spesifikasi ada di `docs/fitur/NN-*.md`. Saat desainnya diekspor, tambahkan layarnya ke tabel "Pemetaan layar".

| No | Fitur | Spec | Desain |
|---|---|---|---|
| 05 | Kelola Mata Kuliah (+ pemetaan CPL) | fitur/05-kelola-mata-kuliah | Belum ada |
| 08 | Kelola Kelas | fitur/08-kelola-kelas | Belum ada |
| 09 | Ambil Kelas (KRS) | fitur/09-ambil-kelas-krs | Belum ada |
| 10 | Input Nilai Evaluasi | fitur/10-input-nilai | Belum ada. Bentuk layar sudah ditetapkan KN-04 (PRD 11.3): Input = layar penuh seluruh mahasiswa x semua asesmen CPMK dengan satu tombol Simpan; Edit = pilih satu mahasiswa |
| - | Dashboard Dosen dan Mahasiswa | PRD A9 | Tidak ada layar. Layout sama (sidebar menu per role, header, Log Out); area konten tanpa widget; dosen tanpa penugasan tanpa menu fitur |
| 11 | Laporan OBE / Rapor | fitur/11-rapor-obe | DITAHAN. Jangan dikerjakan dan jangan dibuatkan tampilan |

## Elemen yang tidak ada di desain
Teks dan pola default ada di PRD Induk (A9). Jangan membuat desain baru. Contoh pada fitur yang sudah punya desain: bagian "Asesmen" pada form Tambah/Edit CPMK, kolom Bobot, dan penanda "Belum lengkap" (KF-CPMK-17 s.d. 19), serta varian "Aktifkan" pada dialog status akun (KF-PGN-12).