# PRD Modul: Fitur 09 Kelola Peserta Kelas (menggantikan Ambil Kelas / KRS)
- **Status: PARSIAL, versi 0.5, tanggal 2026-11-23.** Dasar: UC V5 + Revisi - 5 + Revisi - 6 (UC belum digambar ulang; deskripsi UC dibuat di waktu lain), ERD V8, PRD Induk, dan PRD fitur 10 sebagai pola.
- **Aturan untuk AI agent:** jangan menambah fitur, kolom, tabel, atau aturan di luar dokumen ini. Butir **PERLU DIISI** belum diputuskan; hentikan dan tanyakan. Tidak ada tabel baru: migration `kuliah` dibuat di fitur ini (K-9) sesuai ERD V8 dengan satu perubahan, `semester` VARCHAR(20) (Revisi - 7).
- Fitur ini menggantikan "Ambil Kelas (KRS)" oleh Mahasiswa. Mahasiswa tidak lagi punya aksi KRS. Slug berkas sementara: `fitur/09-kelola-peserta-kelas` (sebelumnya `09-ambil-kelas-krs`).

## 1. Tujuan
Dosen Pengampu MK mendaftarkan mahasiswa ke kelas yang diampunya dengan mengetik daftar NIM ke textbox, dan menghapus peserta dari kelas itu [Log Revisi - 6]. Mahasiswa yang terdaftar langsung menjadi peserta tanpa konfirmasi.
[UC: Kelola Peserta Kelas, **deskripsi UC belum ada**, PERLU DIISI Jaymin di waktu lain]

## 2. Aktor dan hak akses
Dosen Pengampu MK adalah aktor utama; Dosen Koordinator MK mewarisi (generalisasi UC V5). Satu aturan akses: dosen yang login hanya mengelola kelas dengan `kelas.id_dosen` = dosen itu, baik ia koordinator MK maupun bukan [Log Revisi - 6 #2; Jaymin]. Menu "Kelola Peserta Kelas" muncul otomatis bagi dosen yang tercatat di `kelas.id_dosen` (pola fitur 00). Admin dan Mahasiswa tidak punya akses; ditolak di sisi server.

## 3. Kebutuhan fungsional
| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-PESERTA-01 | Alur: pilih Kelas yang diampu → tampil daftar peserta kelas itu → aksi Tambah Peserta atau Hapus Peserta | [Log Revisi - 6 #1] [AD KRS lama sebagai pola] | Dosen hanya melihat kelas dengan `id_dosen` miliknya |
| KF-PESERTA-02 | Form Tambah Peserta: satu textbox berisi daftar NIM dan satu isian `semester`. NIM dipisah baris baru atau koma (keduanya diterima); spasi di sekitar NIM diabaikan. Tidak ada batas jumlah NIM per simpan | [Log Revisi - 6 #1, #3, #8] [default Jaymin: pemisah] [Jaymin: tanpa batas] | Input "A, B" dan "A⏎B" menghasilkan dua NIM |
| KF-PESERTA-03 | `semester` diketik dosen dengan format baku `TTTT/TTTT Ganjil` atau `TTTT/TTTT Genap` (mis. `2026/2027 Ganjil`, 16 karakter). Aturan (disetujui Jaymin; (d) diubah oleh Jaymin): (a) huruf besar-kecil diterima dan disimpan dalam bentuk baku; (b) tahun akhir = tahun awal + 1; (c) hanya Ganjil dan Genap; (d) **tahun awal harus berada dalam rentang tahun berjalan ± 1** (tahun berjalan diambil dari tanggal server; pada 2026, tahun awal 2025 sampai 2027 diterima); (e) isian langsung berisi semester terakhir yang diketik dosen dan boleh diubah. Satu nilai semester berlaku untuk semua NIM pada satu simpan. Kolom `kuliah.semester` diperlebar menjadi VARCHAR(20) | [Log Revisi - 7] [ERD V8 direvisi: kuliah] | Pada tahun berjalan 2026: `2026/2027 Ganjil` dan `2025/2026 Genap` diterima dan tersimpan utuh; `2026/2028 Ganjil`, `2026/2027 Pendek`, `2062/2063 Ganjil`, `2023/2024 Ganjil`, dan kosong ditolak |
| KF-PESERTA-04 | Simpan membuat satu baris `kuliah` per NIM: `id_kelas`, `id_mhs`, `semester`, `status_krs` = `submitted`. Mahasiswa langsung terdaftar, tanpa konfirmasi | [Log Revisi - 6 #1, #3] [ERD: kuliah] | N NIM valid menghasilkan N baris `submitted` |
| KF-PESERTA-05 | **Simpan atomik** (pola KN-17). Bila satu NIM bermasalah, seluruh simpan ditolak, tidak ada baris tersimpan, dan pesan menyebut NIM yang bermasalah. NIM bermasalah: (a) tidak ditemukan di `mahasiswa.nim`; (b) sudah menjadi peserta aktif (`submitted`) di kelas itu; (c) akun `pengguna.is_active` = false; (d) ganda di dalam input yang sama (disetujui Jaymin) | [Log Revisi - 6 #4] [KN-17] | Satu NIM salah di antara 10 NIM valid: 0 baris tersimpan |
| KF-PESERTA-06 | Cek duplikat dilakukan di aplikasi, karena ERD V8 tidak punya UNIQUE (`id_kelas`, `id_mhs`) | [ERD V8] [Log Revisi - 6] | Tidak ada dua baris `kuliah` aktif untuk (`id_kelas`, `id_mhs`) yang sama |
| KF-PESERTA-07 | **Daftar ulang:** NIM yang baris `kuliah`-nya berstatus `dibatalkan` pada kelas yang sama tidak membuat baris baru; baris lama diaktifkan kembali (`status_krs` = `submitted`) dan `semester` diperbarui sesuai input | [Log Revisi - 6 #6; disetujui Jaymin] | Tidak ada baris ganda setelah daftar ulang |
| KF-PESERTA-08 | **Hapus peserta** (konfirmasi Ya/Tidak): bila mahasiswa belum punya `nilai_asesmen` pada baris `kuliah` itu → hapus permanen; bila sudah punya → `status_krs` diubah menjadi `dibatalkan` (nilai tetap tersimpan, tidak ada `deleted_at`) | [Log Revisi - 6 #5] [KC-08, KC-18 sebagai pola] | Tanpa nilai: baris hilang. Bernilai: baris ada, status `dibatalkan` |
| KF-PESERTA-09 | Daftar peserta hanya menampilkan baris `status_krs` = `submitted` (disetujui Jaymin). Baris `dibatalkan` tidak tampil dan tidak muncul di grid Input Nilai (KN-03 hanya membaca `submitted`) | [KN-03] [Jaymin] | Peserta `dibatalkan` tidak tampil di kedua tempat |
| KF-PESERTA-10 | Setelah simpan atau hapus berhasil, daftar peserta dimuat ulang dengan data terbaru | [pola AD modul lain] | Daftar menampilkan data terbaru |
| KF-PESERTA-11 | Daftar peserta: kolom NIM, Nama Mahasiswa, Semester, Aksi (Hapus); urut NIM menaik; paging dan "Show N entries" mengikuti A9. **Tata letak belum ada di Figma** | [diturunkan dari pola fitur 10] [pola default disetujui Jaymin] | Sesuai kolom di kiri |
| KF-PESERTA-12 | Mahasiswa tidak lagi memiliki menu atau aksi KRS; sidebar Mahasiswa hanya memuat Rapor OBE (fitur 11, ditahan) | [Log Revisi - 6 #7] | Tidak ada menu KRS untuk Mahasiswa |

## 4. Aturan bisnis
- `status_krs` memakai dua nilai: `submitted` dan `dibatalkan`. Kolom `VARCHAR(15)` tidak di-ENUM-kan karena ERD tidak berubah [ERD V8; Log Revisi - 6].
- Tidak ada validasi kuota, prasyarat, dan jadwal (di luar cakupan sistem, PRD Induk bagian 7).
- Tahun ajaran tidak disimpan (BD-01); `semester` hanyalah teks yang diketik dosen.
- Baris `kuliah` dengan status apa pun dianggap riwayat. Penghapusan mahasiswa (fitur 01) tetap soft delete bila ada baris `kuliah`, termasuk `dibatalkan` (A3 butir 2).
- Menghapus peserta bernilai tidak menghapus nilainya; apakah nilai baris `dibatalkan` ikut dihitung di Rapor OBE diputuskan saat fitur 11 dibuka.

## 5. Kebutuhan data
`kuliah`: `id_kuliah` INT PK · `id_kelas` INT FK · `id_mhs` INT FK · `semester` **VARCHAR(20)** (diperlebar dari VARCHAR(15) di ERD V8; Log Revisi - 7) · `status_krs` VARCHAR(15). Tidak ada kolom atau tabel baru. Perubahan ini disetujui pembimbing (menurut Jaymin, 2026-11-23). Dibaca: `kelas` (`id_dosen`, `kode_mk`), `matakuliah`, `mahasiswa` (`nim`, `nama_mhs`, `id_pengguna`), `pengguna` (`is_active`), `nilai_asesmen` (untuk menentukan hapus permanen atau `dibatalkan`). Pengecekan "data terkait" mahasiswa (fitur 01) ke `kuliah` ditambahkan dan diuji setelah fitur ini selesai (K-9).
Rujukan Class Diagram (tertunda): `Kelas.tambahMahasiswa(id_mhs)`, `Kelas.hapusMahasiswaDariKelas(id_mhs)`, `Kuliah.findByMahasiswaAndKelas(id_mhs, id_kelas)`. `Mahasiswa.ambilKrs()` tidak dipakai.

## 6. Validasi dan pesan (semua teks disetujui Jaymin, 2026-11-23)
| Situasi | Pesan |
|---|---|
| Textbox NIM kosong / semester kosong | 'Data tidak boleh kosong' |
| Format semester salah (termasuk tahun tidak berurutan) | 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap' |
| Tahun semester di luar tahun berjalan ± 1 | 'Tahun semester harus dalam rentang tahun berjalan ± 1' |
| NIM tidak ditemukan | 'NIM tidak ditemukan: [daftar NIM]' |
| NIM sudah terdaftar di kelas | 'NIM sudah terdaftar di kelas ini: [daftar NIM]' |
| NIM akun nonaktif | 'Akun mahasiswa nonaktif: [daftar NIM]' |
| NIM ganda dalam input | 'NIM ganda dalam daftar: [daftar NIM]' |
| Tambah berhasil | 'Data berhasil disimpan' |
| Konfirmasi hapus | 'Yakin ingin menghapus peserta ini dari kelas?' |
| Hapus tanpa nilai berhasil | 'Data berhasil dihapus permanen' |
| Hapus bernilai berhasil | 'Peserta memiliki nilai, status diubah menjadi dibatalkan' |
| Daftar kosong | 'Tidak ada data' (A9) |

## 7. Perilaku saat gagal
Satu NIM bermasalah: seluruh simpan ditolak, tidak ada baris yang tersimpan, pesan menyebut NIM-nya (KF-PESERTA-05). Simpan dan hapus dilakukan dalam satu transaksi. Dosen yang membuka kelas bukan miliknya ditolak di sisi server.

## 8. Di luar cakupan
Konfirmasi mahasiswa (invite lalu accept; Opsi B ditolak); validasi kuota, prasyarat, dan jadwal; impor berkas (CSV/Excel); ubah `semester` peserta yang sudah terdaftar; pembuatan kelas dan penugasan dosen (fitur 08); input nilai (fitur 10); Rapor OBE (fitur 11); pulihkan data (ditunda).

## 9. Keselarasan APTIKOM dan dampak artefak
- **APTIKOM:** pendaftaran peserta kelas (KRS) tidak ditemukan di potongan pedoman. Dicatat di luar cakupan sistem, bukan penyimpangan.
- **UC:** "Ambil Kelas (KRS)" menjadi "Kelola Peserta Kelas" (aktor dan alur berubah). Proporsi UC ≈ 22,7% (2,5/11), di atas 20%, disetujui pembimbing menurut Jaymin [Log Revisi - 6]. File UC baru dan deskripsi UC belum dibuat.
- **ERD:** **berubah** terhadap V8: `kuliah.semester` VARCHAR(15) → VARCHAR(20) (Log Revisi - 7). Tabel `kuliah` terhitung diubah (+0,5). Perkiraan total ERD terhadap V7: 31,8%-45,5% menurut log, atau 50,0% (5,5/11) menurut PRD 11.7. Di atas 20%; pelebaran `semester` disetujui pembimbing menurut Jaymin.
- **PRD lain yang terdampak:** PRD Induk (bagian 2, 4, 5, A3 butir 2, dan F-6 "Terdaftar pada N KRS" menjadi "Terdaftar pada N kelas"); PRD fitur 01 (teks dialog hapus mahasiswa); PRD fitur 10 (dependensi tetap 09; KN-03 tidak berubah).
- **Antrean AD/CD (tertunda):** AD KRS ditulis ulang (swimlane Dosen Pengampu MK; input NIM + semester; validasi atomik; hapus bercabang permanen / `dibatalkan`; daftar ulang). CD: `Mahasiswa.ambilKrs()` dipindah atau dihapus; `status_krs` bernilai `submitted`/`dibatalkan`.

## 9a. Penyesuaian terhadap desain Figma
Belum ada layar Figma untuk fitur ini. Sampai desain tersedia, agent memakai pola tata letak halaman daftar dan form fitur 10 (A1, A8) tanpa menambah elemen di luar PRD. Jaymin memilih pola default (2026-11-23) setelah melihat bentuknya, dan **menyetujuinya**: halaman pilih kelas, daftar peserta (NIM, Nama Mahasiswa, Semester, Aksi), form Tambah Peserta, dan dialog hapus Ya/Tidak. Pola ini berlaku sampai layar Figma dibuat.

## 10. Butir terbuka (PERLU DIISI Jaymin)
1. Nama use case final: "Kelola Peserta Kelas" (disetujui Jaymin). Deskripsi UC belum dibuat (dikerjakan di waktu lain).
2. Desain UI (daftar peserta, form Tambah, dialog hapus): pola default fitur 10 **disetujui Jaymin** (2026-11-23) setelah melihat bentuknya. Teks pesan di bagian 6 sudah disetujui.
3-7. **Sudah diputuskan Jaymin** (2026-11-23): tanpa batas jumlah NIM; NIM ganda dalam input ditolak; daftar ulang mengaktifkan baris `dibatalkan` lama; daftar peserta menyembunyikan baris `dibatalkan`; tidak ada fitur ubah `semester` per peserta (kalau salah: hapus lalu daftarkan ulang).
8. Nilai baris `dibatalkan` di Rapor OBE (ditunda ke fitur 11).
9. Sudah diputuskan: pelebaran `kuliah.semester` ke VARCHAR(20) disetujui pembimbing (menurut Jaymin). Aturan semester (a) sampai (e) disetujui Jaymin.
10. Sudah diputuskan: "tahun berjalan ± 1" berlaku pada tahun awal semester, dari tanggal server.