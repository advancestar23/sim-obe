# PRD Perubahan: Rapor OBE (Unduh PDF per Mahasiswa)

- **Versi:** draf 0.1 · **Tanggal:** 2026-12-16
- **Dasar:** UC V5 + Revisi - 24 butir 6 (nomor usulan) · ERD V9
- **Induk:** baca dulu `PRD-addendum-induk.md` (rumus capaian di bagian 4)
- **Memperbarui:** PRD 11 Rapor OBE. Halaman Rapor OBE di layar **tidak berubah** kecuali tombol unduh. Nomor kebutuhan KF-RPR-20 s.d. 26 (PERLU DIISI DELBY: pastikan nomor 20+ belum terpakai).

## 1. Tujuan
Mahasiswa mengunduh rapor capaiannya sebagai PDF yang bisa dibaca mandiri, lengkap dengan rumusan CPL dan CPMK. [Revisi - 24, catatan bimbingan 4; keputusan 2026-12-16]

## 2. Aktor dan hak akses
Hanya Mahasiswa, hanya data miliknya. Identitas diambil dari akun yang login (mahasiswa yang `id_pengguna`-nya = pengguna login). Tidak ada parameter ID mahasiswa di permintaan. Admin dan Dosen ditolak (403) di server. Mahasiswa tanpa akun tidak bisa login, jadi belum bisa mengunduh (lihat KF-MHS-24). [Revisi - 24, 25]

## 3. Kebutuhan fungsional

**KF-RPR-20 Tombol unduh.** Halaman Rapor OBE punya tombol "Unduh PDF". Bila belum ada nilai ("Data nilai belum tersedia"), tombol tidak ditampilkan. [UC: Rapor OBE][Revisi - 24]

**KF-RPR-21 Otorisasi dan pembuatan file.** Server membuat PDF dari data mahasiswa login pada saat diminta, dengan rumus yang sama dengan halaman Rapor OBE (addendum bagian 4). Tidak ada file PDF yang disimpan permanen. [Revisi - 24][KONTEKS bagian 5, fitur 11]

**KF-RPR-22 Isi dan urutan PDF** (A4 tegak). [keputusan 2026-12-16]
1. **Identitas:** judul "Laporan Capaian Pembelajaran (Rapor OBE)", nama, NIM, **tanggal cetak**.
2. **Ringkasan CPL:** tabel kode CPL, rumusan CPL, dan capaian gabungan. Disertai grafik radar CPL (KF-RPR-24).
3. **Matriks capaian MK × CPL**, isi dan tanda `*` sama dengan halaman Rapor OBE (satu desimal berkoma, `-` bila tidak ada CPMK).
4. **Rincian per CPL:** judul berisi kode dan rumusan CPL. Di bawahnya per mata kuliah yang berkontribusi: nama MK dan capaian CPL pada MK itu; lalu daftar CPMK milik MK dan CPL itu dengan kode CPMK, rumusan CPMK, dan capaian.
5. **Keterangan:** arti `*` ("capaian sementara: masih ada asesmen yang belum dinilai") dan cara membaca format capaian.
- Nilai per asesmen (tugas, UTS, UAS) **tidak** dicetak. [keputusan 2026-12-16]
- Rumusan CPL dan CPMK mencerminkan data saat PDF dibuat; tanggal cetak menjadi penanda.
- CPMK yang di-soft delete tetap ikut (mengikuti rapor [Revisi - 14, 15]) dengan label "(tidak aktif)". PERLU DIISI DELBY: konfirmasi label ini.
- Penerimaan: angka di PDF identik dengan halaman Rapor OBE pada saat yang sama; setiap CPMK yang tampil di rapor muncul di PDF di bawah CPL-nya.

**KF-RPR-23 Format capaian.** Default: mengikuti halaman Rapor OBE, yaitu `skor / bobot (persen)` (contoh `30 / 40 (75%)`) untuk CPMK dan baris gabungan CPL [keputusan 2026-12-14]. Catatan: teks Revisi - 24 butir 6 yang saya tulis sebelumnya menyebut "skor (persen)" untuk PDF, sedangkan "skor (persen)" tanpa bobot hanya disepakati untuk tabel rekap kelas. PERLU DIISI DELBY: pilih format PDF (default: `skor / bobot (persen)`) dan koreksi teks Revisi - 24 bila perlu.

**KF-RPR-24 Grafik radar.** Radar CPL ikut di PDF, mengikuti aturan halaman Rapor OBE (tampil bila minimal 3 CPL punya capaian; bila kurang, bagian grafik dihilangkan dengan satu kalimat keterangan). [keputusan 2026-12-16][Revisi - 16] Jika library PDF yang dipilih tidak dapat merender radar, **hentikan dan laporkan opsinya**, jangan menghilangkannya diam-diam (addendum bagian 7). Radar CPMK tidak ikut di PDF (PERLU DIISI DELBY: konfirmasi; radar CPMK di layar memakai filter per CPL yang tidak ada di PDF).

**KF-RPR-25 Berkas.** Nama file `rapor-obe_{nim}_{tanggal}.pdf`. Setiap halaman bernomor "Halaman x dari y". Tabel yang melewati satu halaman mengulang header bila didukung library. Tanggal cetak memakai zona waktu aplikasi (PERLU DIISI DELBY: konfirmasi zona waktu, mis. Asia/Jakarta).

**KF-RPR-26 Kondisi gagal.** Gagal membuat PDF: pesan "PDF tidak dapat dibuat, coba lagi." (usulan teks) tanpa detail teknis. Tanpa nilai: tombol tidak tersedia, dan akses langsung ke alamat unduh dijawab dengan pesan yang sama dengan KF-RPR-20 atau penolakan yang aman.

## 4. Kebutuhan data
Hanya baca; tidak ada migration. Tabel: `mahasiswa`, `kuliah`, `kelas`, `matakuliah`, `mk_cpl`, `mk_cpmk`, `cpl` (`deskripsi_cpl`), `cpmk` (`deskripsi_cpmk`, `kode_cpl`, `deleted_at`), `asesmen`, `nilai_asesmen`. [ERD V9]
- MK yang diulang memakai baris `kuliah` dengan `id_kuliah` bernilai terbesar [KONTEKS bagian 5, fitur 11]. Semua status KRS dan semester ikut.

## 5. Di luar cakupan
Unduh oleh dosen atau Admin, PDF massal per kelas, tanda tangan atau pengesahan digital, nilai per asesmen, rapor per semester, pengiriman lewat email, penyimpanan arsip PDF.

## 6. Catatan bagi agent
Snapshot view `rapor-obe/index.blade.php` yang dibaca saat PRD ini ditulis hanya memuat kartu matriks CPL dan grafik CPL. Tabel CPMK "skor / bobot (persen)" dan radar CPMK (Revisi - 16, 17) tidak terlihat di snapshot itu. Periksa branch yang aktif sebelum mulai (PERLU DIISI DELBY: branch dasar pengerjaan dan apakah tabel CPMK sudah ada di sana).

## 7. Pertanyaan terbuka (PERLU DIISI DELBY)
1. Format capaian di PDF (KF-RPR-23).
2. Label "(tidak aktif)" untuk CPMK soft delete (KF-RPR-22).
3. Radar CPMK tidak ikut (KF-RPR-24).
4. Zona waktu tanggal cetak (KF-RPR-25).
5. Teks pesan gagal (KF-RPR-26).
6. Branch dasar dan status tabel CPMK (bagian 6).
7. Library PDF dan kemampuan radar: addendum bagian 7.