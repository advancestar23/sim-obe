# PRD Modul: Fitur 04 Kelola CPL
## 1. Tujuan
Admin mengelola daftar Capaian Pembelajaran Lulusan (CPL): melihat, menambah, mengubah rumusan, dan menghapus [UC: docs/usecase/04-kelola-cpl.md] [AD: Kelola CPL].

## 2. Aktor dan hak akses
Admin saja [UC: docs/usecase/03-kelola-cpl.md]. Pengguna non-admin ditolak. Pengguna yang belum login diarahkan ke halaman login (fitur 00).

## 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-CPL-01 | Admin dapat membuka menu Kelola Data CPL dan melihat daftar semua CPL | [AD: Kelola CPL 2-3] [CD: CPL.getAllCPL()] | Jika Admin membuka menu, semua baris `cpl` tampil. Kolom, pencarian, paging: KF-CPL-12 |
| KF-CPL-02 | Admin dapat membuka form tambah. Form hanya berisi isian **Rumusan CPL**; **tidak ada isian kode** karena kode dibuat sistem (KF-CPL-15) | [AD: Kelola CPL 4-7] [Figma: Tambah CPL] [Jaymin: kode otomatis] | Form menampilkan 1 isian (Rumusan CPL), tombol Batal dan Simpan |
| KF-CPL-03 | Validasi tambah: rumusan wajib terisi. Jika gagal, tampil pesan 'Data tidak boleh kosong' dan tidak ada data tersimpan | [AD: Kelola CPL 8, 13] | Rumusan kosong ditolak; tabel `cpl` tidak berubah |
| KF-CPL-04 | Jika valid, sistem membuat kode (KF-CPL-15), menyimpan baris baru ke `cpl`, menampilkan 'Data berhasil disimpan', dan daftar terbaru | [AD: Kelola CPL 9-11] [CD: CPL.tambahCPL(data)] [ERD: cpl] | Baris baru dengan kode yang dibuat sistem muncul di daftar |
| KF-CPL-05 | Admin dapat membuka form edit yang terisi data CPL saat ini. **Kode CPL tidak dapat diubah**: tampil terkunci dan hanya-baca dengan teks "Kode CPL bersifat permanen dan tidak dapat diubah (Read-only)" dan label "Terkunci". Hanya rumusan yang dapat diubah | [AD: Kelola CPL 14-17] [Figma: Edit CPL] [Jaymin: kode terkunci] | Kode tidak dapat diedit; rumusan dapat diedit |
| KF-CPL-06 | Validasi ubah: rumusan wajib terisi. Gagal → pesan 'Data tidak boleh kosong' dan kembali ke form edit; data tidak berubah | [AD: Kelola CPL 18, 21] | Rumusan kosong ditolak; baris `cpl` tidak berubah |
| KF-CPL-07 | Jika valid, sistem memperbarui `cpl.deskripsi_cpl`, menampilkan 'Data berhasil diperbarui', dan daftar terbaru | [AD: Kelola CPL 19-20, 11] [CD: CPL.updateCPL(kode_cpl, data)] | Rumusan baru tampil di daftar; kode tidak berubah |
| KF-CPL-08 | Admin dapat memilih hapus pada satu baris; tampil dialog konfirmasi Ya/Tidak. Batal → kembali ke daftar tanpa perubahan | [AD: Kelola CPL 22-23, 27] [CD: CPL.hapusCPL(kode_cpl)] | Tidak ada perubahan data bila batal |
| KF-CPL-09 | Setelah konfirmasi Hapus, sistem mengecek apakah CPL **dipakai**: ada baris `mk_cpl` atau `cpmk` dengan `kode_cpl` tersebut. Jika dipakai, CPL **tidak dihapus** dan tampil pesan alert di halaman daftar (bukan layar baru) | [Jaymin: hapus ditolak bila dipakai; penolakan sebagai alert] [ERD: mk_cpl, cpmk] | Baris `cpl` tetap ada; alert tampil. Baris `cpmk` yang sudah di-soft delete tetap dihitung "dipakai" karena masih merujuk `kode_cpl` (diturunkan) |
| KF-CPL-10 | Jika tidak dipakai, sistem menghapus baris `cpl` secara permanen, menampilkan 'Data berhasil dihapus', dan daftar terbaru | [AD: Kelola CPL 24-26, 11] | Baris hilang dari `cpl` dan dari daftar |
| KF-CPL-11 | Hanya Admin yang dapat mengakses modul ini | [UC] | Non-admin ditolak |
| KF-CPL-12 | **Daftar (Figma):** judul "Kelola Data CPL" dan tombol "Tambah CPL" tanpa subjudul dan tanpa ikon "+" [Jaymin: header polos]; pilihan "Show N entries" (10, 25, 50, 100; default 10); pencarian dengan placeholder "Cari CPL..." yang mencari di kode dan rumusan (default, diturunkan); kolom Kode CPL (tampil sebagai lencana), Rumusan CPL, dan Aksi (ikon pensil untuk ubah, ikon tempat sampah untuk hapus); kolom Kode CPL dan Rumusan CPL dapat diurutkan, default urut kode menaik; paging Previous/nomor/Next dan teks "Showing x to y of N entries"; daftar kosong menampilkan 'Tidak ada data'. Layout bersama: sidebar, tombol Log Out di dasar sidebar, dan header akun mengikuti F-3 (email dan role, avatar inisial, dropdown hanya Logout; KF-AUTH-15). Foto dan "Administrator Utama / Super Admin" di Figma tidak dipakai | [Figma: Kelola Data CPL] [PRD Induk A9, F-3] | Pencarian menyaring baris; tampilan sesuai Figma |
| KF-CPL-13 | **Form (Figma):** halaman terpisah dengan tautan "Kembali ke Daftar CPL". Tambah: judul "Tambah Capaian Pembelajaran Lulusan (CPL)", kartu "Formulir Tambah CPL", isian "Rumusan CPL" (placeholder berisi contoh rumusan), tombol Batal dan Simpan. Edit: judul "Edit Capaian Pembelajaran Lulusan (CPL)", kartu "Formulir Perubahan CPL", kode terkunci (KF-CPL-05), isian "Rumusan CPL" terisi, tombol Batal dan **Simpan** (bukan "Simpan Perubahan") | [Figma: Tambah CPL, Edit CPL] | Batal kembali ke daftar tanpa menyimpan |
| KF-CPL-14 | **Dialog hapus (Figma, disesuaikan):** ikon, judul "Konfirmasi Hapus CPL", kalimat "Apakah Anda yakin ingin menghapus data CPL03? Tindakan ini tidak dapat dibatalkan." (nama CPL pada Figma dan frasa "memengaruhi riwayat pemetaan" dihapus), kotak "Target Entitas: Kode: CPL03", tombol Batal dan Hapus | [Figma: Konfirmasi Hapus CPL] [Jaymin: disetujui penyesuaian] | Dialog tampil sebelum proses hapus; Batal menutup dialog tanpa perubahan |
| KF-CPL-15 | **Kode otomatis.** Saat Simpan, sistem membuat `kode_cpl` berformat `CPL` + 2 digit (contoh `CPL01`): angka tertinggi pada kode di tabel `cpl` saat ini ditambah 1; jika tabel kosong, `CPL01`. Hanya baris yang masih ada yang dihitung. Akibatnya: bila CPL bernomor tertinggi dihapus, nomornya dipakai lagi (CPL01-CPL05 ada, CPL05 dihapus, CPL baru menjadi **CPL05**); bila yang dihapus bukan nomor tertinggi (CPL03 dihapus, CPL05 masih ada), celah tidak diisi dan CPL baru menjadi **CPL06**. Bila angka tertinggi sudah 99, simpan ditolak dengan pesan 'Jumlah CPL sudah mencapai batas kode (CPL99)' (diturunkan). Bila dua penyimpanan bersamaan menghasilkan kode yang sama, yang kedua gagal tanpa menyimpan dan menampilkan 'Kode CPL sudah digunakan, silakan coba lagi' (diturunkan) | [Jaymin: kode otomatis, nomor tertinggi + 1, pakai ulang bila yang tertinggi dihapus] [APTIKOM: Tabel 2, hlm. 17; hlm. 31] | Tabel kosong → `CPL01`. CPL01-CPL05, hapus CPL05, tambah → `CPL05`. CPL01, 02, 04, 05, tambah → `CPL06`. Angka tertinggi 99 → ditolak |

## 4. Aturan bisnis
- Kode CPL: format `CPL` + 2 digit, **dibuat otomatis oleh sistem** (bukan diisi Admin), unik, dan tidak dapat diubah setelah dibuat [Jaymin]. Format mengikuti contoh pedoman (CPL01, CPL02, ...; kode CPMK diturunkan dari kode CPL 2 digit) [APTIKOM: Tabel 2, hlm. 17; hlm. 31]. Tampilan Figma "CPL-01" (dengan tanda hubung) tidak dipakai [Jaymin: `CPL01`].
- Pemakaian ulang nomor aman: CPL yang dipakai (`mk_cpl` atau `cpmk`, termasuk `cpmk` yang di-soft delete) tidak dapat dihapus (KF-CPL-09), dan `cpl` tidak memakai soft delete. Jadi nomor yang dipakai ulang tidak membawa data lama dan tidak berbenturan dengan baris `cpl` yang di-soft delete (tidak ada).
- Jumlah CPL tidak dibatasi oleh aturan bisnis [Jaymin]; batas teknis hanya dari 2 digit kode (maksimal 99). Pedoman menyarankan 10 sampai 15 CPL per prodi [APTIKOM: hlm. 17]; itu saran, tidak ditegakkan sistem.
- CPL yang dipakai tidak dapat dihapus [Jaymin]. Tidak ada kolom `deleted_at` pada `cpl`. **Teknik hapus CPL tidak berubah** (Revisi - 17, opsi A): tanpa relasi → permanen; ada relasi → ditolak, bukan soft delete, karena soft delete CPL memerlukan perubahan ERD dan berisiko data yatim di `mk_cpl` dan `cpmk`. Keterbatasan: CPMK yang di-soft delete tetap merujuk `kode_cpl`, sehingga CPL itu tetap dianggap dipakai dan tidak dapat dihapus.
- Pemetaan CPL ke MK dilakukan di Kelola Mata Kuliah (fitur 05, KM-01 sampai KM-06), bukan di modul ini.
- Label tampilan "Rumusan CPL" dipakai di semua layar; nama kolom database tetap `deskripsi_cpl`.

## 5. Kebutuhan data
Tabel `cpl` sesuai ERD Versi 8 (sama dengan V7): `kode_cpl` VARCHAR(15) PK · `deskripsi_cpl` TEXT. Tidak ada kolom atau tabel baru. Tidak ada batas panjang rumusan di luar tipe TEXT. Tabel lain yang hanya dibaca untuk pengecekan KF-CPL-09: `mk_cpl.kode_cpl` dan `cpmk.kode_cpl` (termasuk baris `cpmk` yang sudah di-soft delete).
Pola migration per fitur (K-9): fitur ini hanya membuat tabel `cpl`. Pengecekan KF-CPL-09 untuk `mk_cpl` ditunda sampai fitur 05, dan untuk `cpmk` sampai fitur 06; selama tabelnya belum ada, belum ada CPL yang dipakai sehingga hapus bersifat permanen. Pengecekan wajib ditambahkan dan diuji saat fitur 05 dan 06 selesai.

## 6. Validasi dan pesan (teks default "diturunkan" kecuali disebut lain)
| Situasi | Pesan |
|---|---|
| Tambah berhasil | 'Data berhasil disimpan' [AD: Kelola CPL10] |
| Ubah berhasil | 'Data berhasil diperbarui' [AD: Kelola CPL 20] |
| Hapus berhasil | 'Data berhasil dihapus' [AD: Kelola CPL26] |
| Rumusan kosong | 'Data tidak boleh kosong' [AD: Kelola CPL 21] |
| Hapus ditolak karena dipakai | 'CPL tidak dapat dihapus karena masih dipakai pada Mata Kuliah atau CPMK.' (diturunkan; tampil sebagai alert di daftar) |
| Kode mencapai CPL99 | 'Jumlah CPL sudah mencapai batas kode (CPL99)' (diturunkan) |
| Kode bentrok saat simpan bersamaan | 'Kode CPL sudah digunakan, silakan coba lagi' (diturunkan) |

## 7. Perilaku saat gagal
Validasi tambah yang gagal menampilkan pesan dan kembali ke form tambah tanpa menyimpan [AD: Kelola CPL 13]. Validasi ubah yang gagal kembali ke form edit [AD: Kelola CPL 21]. Penolakan hapus tidak mengubah data dan mengembalikan Admin ke daftar dengan alert.

## 8. Di luar cakupan
Pemetaan CPL ke MK (fitur 05), pembuatan CPMK (fitur 06), penghitungan capaian CPL `hitungCapaianCPL` (Rapor OBE, fitur 11, ditunda), impor massal, soft delete CPL, pengisian kode manual, penggunaan ulang kode CPL yang dipakai, label dan struktur menu sidebar (diatur di tabel menu per role E3a), Login/Logout (fitur 00).

## 9. Keselarasan APTIKOM dan dampak artefak
- **APTIKOM:** selaras. Format kode CPLnn dan saran 10-15 CPL ada di E.2, hlm. 17; tidak ada modifikasi dan tidak ada penyimpangan.
- **UC:** tidak berubah. **ERD:** tidak berubah. Tidak ada perubahan proporsi.
- **Antrean pembaruan AD/CD (tertunda):** AD Kelola CPL: form tambah hanya rumusan, kode dibuat otomatis, kode terkunci di form edit, jalur Hapus dengan pengecekan "dipakai" dan alert penolakan. CD CPL: tidak ada perubahan atribut; `hitungCapaianCPL` termasuk Rapor (ditunda).

## 10. PERLU DIISI Jaymin
Tidak ada yang menghalangi. Catatan non-blokir: label menu sidebar di Figma ("Kelola Mata Kuliah & Dosen" sebagai satu menu) berbeda dengan UC V5 yang memisahkan Kelola Mata Kuliah dan Kelola Dosen. Itu diatur di tabel menu per role (E3a) dan perlu keputusan terpisah, bukan di PRD ini.