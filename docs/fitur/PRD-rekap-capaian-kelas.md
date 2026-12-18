# PRD Modul: Rekap Capaian Kelas (dan Export)

- **Versi:** draf 0.1 · **Tanggal:** 2026-12-16
- **Dasar:** UC V5 + Revisi - 24 (use case "Lihat Rekap Capaian", nomor revisi usulan) · ERD V9
- **Induk:** baca dulu `PRD-addendum-induk.md` (rumus capaian di bagian 4, konvensi di bagian 5)
- **Prefix kebutuhan:** KF-RKPK (dipilih supaya tidak bentrok dengan nomor PRD capaian angkatan; PERLU DIISI DELBY: konfirmasi prefix)

## 1. Tujuan
Dosen melihat capaian CPMK seluruh mahasiswa pada satu kelas dan satu semester, lalu mengunduhnya sebagai .xlsx. [Revisi - 24, catatan bimbingan 1 dan 3]

## 2. Aktor dan hak akses
| Aktor | Cakupan | Sumber |
|---|---|---|
| Dosen Pengampu MK | Kelas dengan `kelas.id_dosen` = dosen login | [Revisi - 24] |
| Dosen Koordinator MK | Semua kelas pada MK dengan `matakuliah.id_dosen_kordinator` = dosen login | [Revisi - 24] |
| Admin, Mahasiswa | Tidak ada akses (halaman, aksi, dan unduhan ditolak di server, 403) | [Revisi - 24] |

Satu dosen bisa berperan ganda; daftar kelasnya adalah gabungan kedua cakupan tanpa duplikat.

Hubungan dengan rekap angkatan: use case yang sama ("Lihat Rekap Capaian"), tetapi aktor dan halamannya berbeda. Default: dua menu terpisah menurut peran (Admin: rekap angkatan; Dosen: "Rekap Capaian Kelas"). PERLU DIISI DELBY: setujui penempatan dan nama menu.

## 3. Kebutuhan fungsional

**KF-RKPK-01 Otorisasi.** Halaman dan unduhan hanya untuk dosen yang punya minimal satu kelas dalam cakupan. Kelas di luar cakupan ditolak di server walau ID diubah di URL atau permintaan. [Revisi - 24]
- Penerimaan: dosen A tidak bisa membuka atau mengunduh kelas dosen B; Admin dan Mahasiswa mendapat 403.

**KF-RKPK-02 Pilihan kelas dan semester.** Dropdown kelas (format `kode_mk - nama_kls (nama_mk)`) lalu dropdown semester. Semester diambil dari nilai `kuliah.semester` yang berbeda pada kelas itu (peserta `submitted`), diurutkan terbaru lebih dulu, dan terisi semester terbaru secara default. Kelas tanpa peserta tampil dengan pesan kosong. [Revisi - 24] [ERD: Kelas, Kuliah]
- Alasan: kelas tidak punya tahun ajaran; peserta beda semester tidak boleh tercampur.
- Penerimaan: mengganti semester mengubah seluruh tabel; data semester lain tidak ikut.

**KF-RKPK-03 Tabel capaian per mahasiswa.** Baris = peserta berstatus `submitted` pada kelas dan semester terpilih. Kolom = No, NIM, Nama, lalu satu kolom per CPMK. [Revisi - 24] [Revisi - 16]
- Kolom CPMK: CPMK yang terpetakan ke MK kelas itu (melalui `mk_cpmk`) dan punya minimal satu asesmen aktif, diurutkan menurut `kode_cpmk`. CPMK yang di-soft delete tampil hanya bila ada nilai pada kelas + semester ini (mengikuti perilaku rapor; PERLU DIISI DELBY: konfirmasi) dan diberi label "(tidak aktif)".
- Sel berformat `skor (persen%)`, misal `30 (75%)`, tanpa bobot. Aturan hitung: addendum bagian 4. Tanpa nilai: `-`.
- Keterangan di bawah tabel: "Skor (persentase capaian)".
- Penerimaan: untuk Tugas 80 bobot 20 dan UAS 70 bobot 20 hasil sel `30 (75%)`.

**KF-RKPK-04 Baris rata-rata kelas.** Baris terakhir (tebal) berisi rata-rata skor dan rata-rata persentase per CPMK, dihitung dari seluruh peserta kelas + semester itu (bukan hanya halaman yang tampil) yang capaiannya **tidak sementara** dan tidak `-`. Bila tidak ada peserta yang memenuhi: `-`. Format `28 (70%)`; rata-rata dengan desimal mengikuti format angka (contoh `42,5 (85%)`). [Revisi - 24] [Revisi - 18]
- Penerimaan: dua mahasiswa dengan 30 (75%) dan 26 (65%) menghasilkan `28 (70%)`.

**KF-RKPK-05 Capaian sementara.** Sel dengan asesmen aktif yang belum dinilai diberi tanda `*` dan tidak dihitung di rata-rata. Keterangan: "* Capaian sementara: masih ada asesmen yang belum dinilai, tidak dihitung dalam rata-rata." [Revisi - 18][KONTEKS bagian 5, fitur 11]

**KF-RKPK-06 Pencarian, urutan, paginasi.** Pencarian NIM atau nama, urut kolom NIM dan Nama, pilihan 10/25/50/100 entri, "Showing x to y of z entries". Default urut NIM naik. Baris rata-rata selalu tampil di bawah dan tidak ikut terurut atau terpaginasi. [pola halaman yang ada]

**KF-RKPK-07 Export .xlsx.** Tombol "Export Excel" mengunduh data kelas + semester terpilih, dengan semua peserta (bukan hanya halaman yang tampil, dan mengabaikan pencarian). [Revisi - 24, catatan bimbingan 3]
- Isi sheet pertama: blok judul (nama MK, kode MK, nama kelas, semester, dosen pengampu, tanggal export), lalu tabel.
- Kolom: No, NIM, Nama, dan **dua kolom per CPMK**: `{kode_cpmk} Skor` dan `{kode_cpmk} Capaian (%)`, berisi angka sungguhan (bukan teks) supaya bisa diurutkan dan dihitung. NIM berformat teks. Baris terakhir: rata-rata kelas dengan aturan KF-RKPK-04. Sel `-` dikosongkan.
- Kolom terakhir "Keterangan": daftar CPMK yang capaiannya sementara untuk mahasiswa itu (misal `CPMK011 sementara`). PERLU DIISI DELBY: setujui cara menandai sementara di file (default ini).
- Nama file: `rekap-capaian_{kode_mk}_{nama_kls}_{semester}_{tanggal}.xlsx` dengan karakter terlarang diganti `-` (addendum bagian 5).
- Tombol nonaktif saat tidak ada peserta. Otorisasi sama dengan KF-RKPK-01.
- Penerimaan: file terbuka di Excel tanpa peringatan; angka bisa dijumlahkan; NIM tidak berubah ke notasi ilmiah.

**KF-RKPK-08 Kondisi kosong.** Tanpa kelas dalam cakupan: "Anda belum memiliki kelas." Tanpa peserta: "Tidak ada data". Belum memilih kelas: "Pilih kelas terlebih dahulu." (usulan teks, PERLU DIISI DELBY)

## 4. Kebutuhan data
Hanya baca. Tidak ada migration. Tabel: `kelas`, `matakuliah`, `kuliah` (`id_kelas`, `id_mhs`, `semester`, `status_krs`), `mahasiswa` (`nim`, `nama_mhs`), `mk_cpmk`, `cpmk` (`kode_cpmk`, `kode_cpl`, `deskripsi_cpmk`, `deleted_at`), `asesmen` (`bobot_persentase`, `deleted_at`), `nilai_asesmen` (`id_asesmen`, `id_kuliah`, `nilai_angka`). [ERD V9]
- Satu baris `kuliah` yang `submitted` per mahasiswa per kelas yang dihitung. Peserta `dibatalkan` tidak tampil.
- Mahasiswa tanpa akun (`id_pengguna` NULL) tampil normal.

## 5. Perilaku saat gagal
- ID kelas tidak ada atau di luar cakupan: 403 (bukan 404, agar sama dengan KF-RKPK-01).
- Kegagalan membuat file: pesan "File tidak dapat dibuat, coba lagi." (usulan) tanpa menampilkan detail teknis.

## 6. Di luar cakupan
Persentase lulus per kelas, batas lulus, grafik, rekap per CPL pada kelas, export CSV dan PDF, rekap lintas kelas, peringatan total bobot MK (default: tidak disyaratkan agar rekap tampil; PERLU DIISI DELBY: apakah perlu peringatan bila total bobot MK ≠ 100).

## 7. Pertanyaan terbuka (PERLU DIISI DELBY)
1. Penempatan dan nama menu (bagian 2).
2. CPMK soft delete di kolom (KF-RKPK-03).
3. Penandaan sementara di file export (KF-RKPK-07).
4. Peringatan total bobot MK ≠ 100 (bagian 6).
5. Teks pesan kosong dan gagal (KF-RKPK-08, bagian 5).
6. Prefix KF-RKPK.
7. Library Excel: lihat addendum bagian 7.