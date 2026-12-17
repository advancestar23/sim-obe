# PRD Parsial: Pulihkan dan Hapus Permanen (Kelola CPMK dan Kelola Sub-CPMK)
## 1. Tujuan

Menambah aksi **Pulihkan** dan **Hapus Permanen** untuk data yang sudah di-soft delete, supaya (a) data yang salah hapus bisa dikembalikan, dan (b) kode CPMK/Sub-CPMK yang terkunci oleh baris soft delete bisa dilepas.

## 2. Posisi di UC

- **Tidak ada use case baru.** Fitur berada di dalam use case Kelola CPMK dan Kelola Sub-CPMK (UC V5, 11 use case) [Revisi - 9 butir 1].
- Antarmuka: tab "Aktif | Terhapus" di halaman masing-masing. Aksi Pulihkan dan Hapus Permanen hanya muncul di tab Terhapus.

## 3. Aktor dan Hak Akses

| Aktor | Kelola CPMK terhapus | Kelola Sub-CPMK terhapus |
|---|---|---|
| Admin | Pulihkan, Hapus Permanen | tidak ada akses |
| Dosen Koordinator MK | hanya-baca CPMK aktif (tidak melihat tab Terhapus) | Pulihkan, Hapus Permanen, hanya untuk MK yang dikoordinirnya (`matakuliah.id_dosen_kordinator` = dosen login) |
| Dosen Pengampu non-koordinator, Mahasiswa | tidak ada akses | tidak ada akses |

Sumber: [Revisi - 5 butir 1-5], [Revisi - 9 butir 3]. Penegakan akses di sisi server mengikuti pola [Revisi - 6 butir 2]; disetujui Jaymin (P5).

## 4. Data (ERD V8, tidak ada perubahan struktur)

Nama persis, snake_case. Tidak ada migration baru. `deleted_at` (TIMESTAMP NULL) sudah ada pada tiga tabel.

| Tabel | Kolom yang relevan |
|---|---|
| `cpmk` | `kode_cpmk` (PK), `kode_mk` (FK), `kode_cpl` (FK), `deskripsi_cpmk`, `deleted_at` |
| `sub_cpmk` | `kode_sub_cpmk` (PK), `kode_cpmk` (FK), `indikator`, `deleted_at` |
| `asesmen` | `id_asesmen` (PK), `kode_cpmk` (FK), `teknik_penilaian`, `bobot_persentase`, `deleted_at` |
| `nilai_asesmen` | `id_nilai` (PK), `id_asesmen` (FK), `id_kuliah` (FK), `nilai_angka` |
| `mk_cpl` | `id_mk_cpl` (PK), `kode_mk` (FK), `kode_cpl` (FK) |
| `matakuliah` | `kode_mk` (PK), `id_dosen_kordinator` (FK); tanpa `deleted_at` |

Invarian yang sudah berlaku dan dipakai di sini:
- `matakuliah` tidak pernah soft delete, dan hapus MK ditolak bila dirujuk CPMK atau kelas [Revisi - 8]. Jadi MK induk CPMK selalu ada.
- Hapus CPL ditolak bila dirujuk CPMK, termasuk yang soft delete [Revisi - 4 butir 1]. Jadi CPL milik CPMK terhapus selalu ada di tabel `cpl`.
- CPMK hanya di-soft delete bila sudah ada nilai [Revisi - 4 butir 5]. Karena nilai tidak bisa dikosongkan, CPMK terhapus selalu punya `nilai_asesmen` (N ≥ 1).

## 5. Kebutuhan Fungsional

### KF-TRH-01 Soft delete CPMK memakai satu nilai waktu (perubahan pada fungsi yang sudah ada)
- Saat Hapus CPMK berakhir sebagai soft delete, satu nilai waktu dibuat sekali di awal transaksi, lalu dipakai sebagai `deleted_at` untuk CPMK, seluruh asesmen aktif, dan seluruh Sub-CPMK aktif di bawahnya. Dilarang memanggil `now()` per baris. [Revisi - 9 butir 6]
- Baris yang sudah soft delete sebelumnya (mis. Sub-CPMK yang dihapus sendiri) tidak disentuh dan nilai `deleted_at`-nya tidak diubah.
- **Kriteria penerimaan:** setelah soft delete, `deleted_at` CPMK = `deleted_at` semua anak yang ikut terhapus (nilai identik sampai tingkat detik atau lebih halus).

### KF-TRH-02 Tab Terhapus pada Kelola CPMK (Admin)
- Admin memilih MK dari seluruh MK, lalu membuka tab Terhapus. Tab menampilkan CPMK pada MK itu dengan `deleted_at` tidak null. [Revisi - 5 butir 1]
- Kolom: kode CPMK, rumusan CPMK, kode CPL, waktu dihapus (`deleted_at`) [P1]. Tata letak mengikuti pola tabel modul yang sudah ada. Tab kosong menampilkan "Tidak ada data terhapus." (final, lihat bagian 8).
- **Kriteria penerimaan:** CPMK aktif tidak muncul di tab Terhapus, dan CPMK terhapus tidak muncul di tab Aktif.

### KF-TRH-03 Pulihkan CPMK (Admin)
- Pemicu: aksi Pulihkan pada baris CPMK di tab Terhapus.
- Aturan, berurutan:
  1. Jika `kode_cpl` CPMK tidak ada di `mk_cpl` untuk `kode_mk` yang sama, tolak dengan pesan: "CPL belum terdaftar pada MK ini. Tambahkan CPL pada Kelola Mata Kuliah." Tidak ada perubahan data. [Revisi - 9 butir 5]
  2. Jika lolos, dalam satu transaksi: set `deleted_at = null` pada CPMK, dan pada asesmen serta Sub-CPMK anaknya yang `deleted_at`-nya **sama persis** dengan `deleted_at` CPMK. Anak dengan `deleted_at` berbeda tetap terhapus. [Revisi - 9 butir 6]
  3. Total bobot MK boleh melebihi 100 setelah pemulihan. Penanda "belum lengkap" di Kelola CPMK berlaku seperti biasa (total bobot MK < 100) [Revisi - 9 butir 7, Revisi - 2 butir 5, 16].
- Dampak otomatis (turunan dari [Revisi - 2 butir 8]): `nilai_asesmen` tidak pernah dihapus saat soft delete, sehingga nilai kembali masuk rapor dan total bobot MK setelah pemulihan. Tidak ada langkah tambahan.
- Dialog Ya/Tidak sebelum memulihkan CPMK [KF-PRB-04]: "Pulihkan CPMK [kode]? CPMK dan asesmennya akan kembali aktif dan dihitung dalam total bobot MK."
- Pesan sukses [P4 a, opsi 2, final]: "CPMK [kode] berhasil dipulihkan beserta [x] asesmen dan [y] Sub-CPMK." x = jumlah asesmen yang ikut dipulihkan, y = jumlah Sub-CPMK yang ikut dipulihkan.
- **Kriteria penerimaan:**
  - Given CPMK terhapus dengan `kode_cpl` tidak ada di `mk_cpl`, When Pulihkan, Then ditolak dengan pesan di atas dan `deleted_at` tidak berubah.
  - Given CPMK-A terhapus bersama asesmen dan Sub-CPMK-1, dan Sub-CPMK-2 terhapus lebih dulu, When CPMK-A dipulihkan, Then asesmen dan Sub-CPMK-1 aktif lagi dan Sub-CPMK-2 tetap terhapus.
  - Given pemulihan gagal di tengah transaksi, Then tidak ada baris yang berubah.

### KF-TRH-04 Hapus Permanen CPMK (Admin)
- Pemicu: aksi Hapus Permanen pada baris CPMK di tab Terhapus. Tidak tersedia untuk CPMK aktif.
- Dialog konfirmasi wajib menampilkan jumlah nilai terdampak (N = jumlah `nilai_asesmen` pada seluruh asesmen CPMK itu) dan meminta Admin mengetik `kode_cpmk` persis. Tombol konfirmasi aktif hanya bila ketikan cocok. [Revisi - 9 butir 4]
- Teks peringatan (final): "Hapus permanen CPMK [kode]? Seluruh asesmen, Sub-CPMK, dan [N] nilai mahasiswa pada CPMK ini akan dihapus permanen dan tidak dapat dipulihkan. Ketik kode CPMK untuk melanjutkan."
- Eksekusi dalam satu transaksi (force delete): `nilai_asesmen` pada asesmen CPMK itu, semua `asesmen` (termasuk yang soft delete), semua `sub_cpmk` (termasuk yang terhapus lebih dulu), lalu `cpmk`. [Revisi - 9 butir 4, Revisi - 4 butir 5]
- Setelah selesai, `kode_cpmk` dan `kode_sub_cpmk` yang dihapus bebas dipakai ulang.
- **Kriteria penerimaan:**
  - Given ketikan kode tidak cocok, Then konfirmasi tidak dapat dilakukan.
  - Given hapus permanen berhasil, Then tidak ada baris `cpmk`, `asesmen`, `sub_cpmk`, dan `nilai_asesmen` yang tersisa untuk CPMK itu.
  - Given transaksi gagal, Then semua data tetap utuh.

### KF-TRH-05 Tab Terhapus pada Kelola Sub-CPMK (Dosen Koordinator)
- Alur mengikuti AD Kelola Sub-CPMK: pilih MK yang dikoordinir, pilih CPMK, lalu tab Terhapus menampilkan Sub-CPMK terhapus pada CPMK itu.
- Sub-CPMK terhapus yang CPMK induknya juga terhapus **tidak ditampilkan** di tab Terhapus [P2 a, final]. Sub-CPMK itu muncul setelah CPMK dipulihkan (jika `deleted_at`-nya berbeda dari CPMK) atau ikut aktif kembali bersama CPMK (jika sama). Karena tersembunyi, tidak ada Hapus Permanen terpisah untuk kasus ini; Sub-CPMK itu hanya hilang lewat hapus permanen CPMK induknya (KF-TRH-04).
- Kolom: kode Sub-CPMK, indikator, waktu dihapus (`deleted_at`) [P1]. Tab kosong menampilkan "Tidak ada data terhapus." (final).

### KF-TRH-06 Pulihkan Sub-CPMK (Dosen Koordinator)
- Jika CPMK induk masih terhapus (`cpmk.deleted_at` tidak null), tolak. Pesan menyuruh memulihkan CPMK dulu [Revisi - 9 butir 8]. Teks pesan [final]: "Sub-CPMK tidak dapat dipulihkan karena CPMK induknya masih terhapus. Pulihkan CPMK terlebih dahulu." Pulihkan Sub-CPMK tanpa dialog konfirmasi [final]. Pesan sukses [final]: "Data berhasil dipulihkan."
- Jika lolos, set `deleted_at = null` pada Sub-CPMK itu saja.
- **Kriteria penerimaan:** Given CPMK induk terhapus, When Pulihkan Sub-CPMK, Then ditolak dan data tidak berubah.

### KF-TRH-07 Hapus Permanen Sub-CPMK (Dosen Koordinator)
- Hanya untuk Sub-CPMK di tab Terhapus. Tidak punya nilai dan bobot [Revisi - 2 butir 4], sehingga hanya menghapus baris `sub_cpmk`.
- Konfirmasi: dialog Ya/Tidak [P3, final]: "Hapus permanen Sub-CPMK [kode]? Data tidak dapat dipulihkan." Pesan sukses [final]: "Data berhasil dihapus permanen."

### KF-TRH-08 Validasi kode bentrok pada Tambah
- Tambah CPMK (Admin) atau Sub-CPMK (Dosen Koordinator) dengan kode yang sama dengan baris yang masih soft delete ditolak dengan pesan persis: "Kode [kode] sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu." [Revisi - 9 butir 9]
- Pemeriksaan harus menyertakan baris soft delete (jangan memakai query yang menyaring `deleted_at`).
- Kasus UNIQUE (`kode_cpmk`, `teknik_penilaian`) pada `asesmen` otomatis aman karena kode CPMK sudah dikunci.

### KF-TRH-09 Kunci kode_sub_cpmk saat Edit
- Form Edit Sub-CPMK menampilkan `kode_sub_cpmk` read-only. Hanya `indikator` yang bisa diubah. Penegakan di server, bukan hanya di tampilan. [Revisi - 9 butir 10; sejajar Revisi - 4 butir 3 dan 4]

### KF-TRH-10 Atomisitas
- Semua aksi yang menyentuh lebih dari satu baris (KF-TRH-01, 03, 04) dijalankan dalam satu transaksi database. Pola mengikuti simpan atomik yang sudah dipakai di modul lain.

## 6. Perilaku Saat Gagal

- Penolakan aturan bisnis: tampilkan pesan, tidak ada perubahan data.
- Kegagalan sistem di tengah transaksi: rollback penuh. Teks pesan kegagalan umum [final]: "Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi."

## 7. Di Luar Cakupan

- Use case baru (opsi "Kelola Data Terhapus" ditolak) [Revisi - 9].
- Pemulihan Asesmen sebagai aksi sendiri (asesmen hanya mengikuti CPMK).
- Soft delete untuk MK, CPL, Pengguna, atau peserta kelas. Pengguna dan peserta kelas sudah punya jalur pemulihan sendiri.
- Perubahan ERD, migration, atau struktur kolom.
- Dosen Pengampu non-koordinator.
- Desain visual: tidak ada mockup. Agent mengikuti pola komponen modul yang sudah ada.

## 8. Keputusan Jaymin (P1 sampai P6)

| Butir | Keputusan | Status |
|---|---|---|
| P1 | Kolom tab Terhapus sesuai KF-TRH-02 dan KF-TRH-05 | final |
| P2 | Opsi a: Sub-CPMK terhapus dengan CPMK induk terhapus disembunyikan | final |
| P3 | Hapus Permanen Sub-CPMK: dialog Ya/Tidak | final |
| P4 a | Pesan sukses Pulihkan CPMK: opsi 2 (menyebut jumlah asesmen dan Sub-CPMK) | final |
| P4 b-f | Pesan sukses Hapus Permanen, Pulihkan Sub-CPMK, penolakan Sub-CPMK, kegagalan sistem, tab kosong | final (disetujui Jaymin, 'setuju semua') |
| Dialog Pulihkan | Pulihkan CPMK pakai dialog Ya/Tidak; Pulihkan Sub-CPMK tanpa dialog | final (disetujui Jaymin, 'setuju semua') |
| P5 | Otorisasi server mengikuti pola Revisi - 6 | final |
| P6 | PRD Kelola Sub-CPMK = fitur 07 | final |

Daftar teks (rujukan cepat untuk agent):
- Pulihkan CPMK berhasil: "CPMK [kode] berhasil dipulihkan beserta [x] asesmen dan [y] Sub-CPMK." (final)
- Pulihkan CPMK ditolak (`kode_cpl` tidak ada di `mk_cpl`): "CPL belum terdaftar pada MK ini. Tambahkan CPL pada Kelola Mata Kuliah." (final)
- Hapus Permanen berhasil: "Data berhasil dihapus permanen." (final)
- Pulihkan Sub-CPMK berhasil: "Data berhasil dipulihkan." (final)
- Pulihkan Sub-CPMK ditolak: "Sub-CPMK tidak dapat dipulihkan karena CPMK induknya masih terhapus. Pulihkan CPMK terlebih dahulu." (final)
- Kode bentrok: "Kode [kode] sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu." (final)
- Kegagalan sistem: "Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi." (final)
- Tab kosong: "Tidak ada data terhapus." (final)

## 9. PERLU DIISI Jaymin

Tidak ada. Seluruh butir terjawab. Teks peringatan Hapus Permanen CPMK (KF-TRH-04) dan semua pesan di bagian 8 final.