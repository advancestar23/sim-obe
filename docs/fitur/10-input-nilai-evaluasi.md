# PRD Modul: Fitur 10 Input Nilai Evaluasi
- **Aturan untuk AI agent:** jangan menambah fitur, kolom, tabel, atau aturan di luar dokumen ini. Butir **PERLU DIISI** belum diputuskan; hentikan dan tanyakan. Migration `nilai_asesmen` dibuat di fitur ini (K-9), menggantikan `nilai_sub_cpmk`.

Note: Input Nilai Sub-CPMK sama dengan Input Nilai Evaluasi nama tersebut untuk merujuk Activity Diagram Input Nilai Sub-CPMK yang terletak di `docs/Activity Diagram SIM OBE.md`

## 1. Tujuan
Dosen Pengampu MK memasukkan dan mengubah nilai mahasiswa per asesmen suatu CPMK pada kelas yang diampunya [UC: docs/usecase/10-nilai-evaluasi.md].

## 2. Aktor dan hak akses
Dosen Pengampu MK; Dosen Koordinator MK mewarisi (generalisasi UC V5). Hanya kelas dengan `kelas.id_dosen` = dosen yang login. Menu Input Nilai muncul otomatis bagi dosen yang tercatat di `kelas.id_dosen` (fitur 00). Pengguna lain ditolak.

## 3. Kebutuhan fungsional
| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-NILAI-01 | Alur: pilih Kelas yang diampu → dropdown CPMK (MK kelas itu) → grid nilai. Dropdown Sub-CPMK **dihapus** | [KN-01] | Tidak ada pilihan Sub-CPMK |
| KF-NILAI-02 | Daftar "Kelas yang diampu" hanya memuat kelas yang total bobot asesmen MK-nya = 100 (jumlah bobot `asesmen` seluruh CPMK aktif MK itu). Kelas yang tidak tampil **sepenuhnya tidak dapat diakses**, termasuk untuk Edit nilai yang sudah ada | [KN-07] [MA-01] [Jaymin: tetap tersembunyi] | MK total 90 → kelas tidak tampil dan tidak bisa dibuka; total 100 → tampil |
| KF-NILAI-03 | Dosen pengampu mendapat peringatan di halaman Input Nilai untuk kelas yang tersembunyi karena total < 100: "Nilai belum dapat diinput untuk kelas berikut karena total bobot asesmen MK belum 100: [nama kelas, nama MK]. Hubungi Dosen Koordinator MK." Bila semua kelas tersembunyi, halaman tetap tampil dengan peringatan ini | [KN-16] [KC-12] | Peringatan tampil, halaman tidak kosong/error |
| KF-NILAI-04 | Dropdown CPMK hanya memuat CPMK yang belum di-soft delete **dan** punya asesmen; CPMK tanpa asesmen disembunyikan | [KN-09, KN-15] | CPMK tanpa asesmen tidak tampil |
| KF-NILAI-05 | Grid: baris = mahasiswa kelas itu, **urut NIM menaik dan memakai paging**; kolom = semua asesmen aktif CPMK terpilih (maksimal 4, sesuai ENUM `teknik_penilaian` dan UNIQUE per CPMK). Header kolom menampilkan teknik dan bobot, mis. "UTS (30%)". Di atas grid tampil konteks: kelas, MK, CPMK terpilih | [KN-02, KN-11] [ERD V8] [Jaymin: urut NIM, paging] | Header sesuai teknik dan bobot; mahasiswa terurut NIM; paging tampil |
| KF-NILAI-06 | Hanya mahasiswa dengan `kuliah.status_krs` = `submitted` yang tampil | [KN-03] | KRS belum submitted tidak tampil |
| KF-NILAI-07 | Jalur **Input**: layar penuh seluruh mahasiswa × semua asesmen CPMK, satu tombol Simpan. Sel yang sudah terisi dikunci; hanya sel kosong yang dapat diisi | [KN-04, KN-12] | Sel terisi tidak dapat diubah di jalur ini |
| KF-NILAI-08 | Jalur **Edit**: pilih satu mahasiswa, ubah nilai semua asesmennya, satu tombol Simpan. Sel yang masih **kosong boleh diisi**; sel yang sudah terisi boleh diubah ke nilai lain tetapi **tidak boleh dikosongkan** (ditolak dengan pesan) | [KN-04, KN-13] [Jaymin: F-16] | Sel terisi dikosongkan → ditolak; sel kosong diisi → tersimpan |
| KF-NILAI-09 | Boleh menyimpan sebagian sel. Sel kosong tetap kosong (tidak ada baris `nilai_asesmen`), bukan 0 | [KN-05] | Tidak ada baris bernilai 0 untuk sel kosong |
| KF-NILAI-10 | `nilai_angka` rentang 0-100. Di luar rentang atau bukan angka: pesan "format nilai salah", tidak disimpan | [KN-06] [AD: Input Nilai Sub-CPMK 12-16] | 101 dan 'abc' ditolak; 0 dan 100 diterima |
| KF-NILAI-11 | Nilai tersimpan di `nilai_asesmen` per (`id_asesmen`, `id_kuliah`), unik; Edit memperbarui baris yang ada | [KN-08, KN-14] [ERD V8] | Tidak ada baris ganda |
| KF-NILAI-12 | Asesmen yang sudah bernilai tidak dapat dihapus; hanya bobotnya yang boleh diubah (dikelola di Kelola CPMK, fitur 06) | [KN-10] [KC-08] | Lihat KF-CPMK-09 |
| KF-NILAI-13 | Setelah simpan berhasil, tampil daftar/grid dengan data terbaru | [AD: Input Nilai Sub-CPMK 14] | Grid menampilkan nilai terbaru |
| KF-NILAI-14 | **Simpan atomik.** Bila satu sel pada grid tidak valid, seluruh simpan ditolak dan tidak ada nilai yang tersimpan; sel yang tidak valid ditandai dan pesan tampil | [Jaymin] [KN-06] | Satu sel 101 di antara sel valid → tidak ada baris yang tersimpan |
| KF-NILAI-15 | **Halaman daftar (Figma, disesuaikan F-8):** judul **"Input Nilai"** (di Figma: "Input Nilai Sub-CPMK") dan tombol "Input Nilai" (polos, tanpa subjudul dan ikon "+"). Kartu pilih: dropdown "Pilih Kelas yang Diampu" (format "kode_mk-nama_kls - nama MK", mis. TIF204-A - Rekayasa Perangkat Lunak Terdistribusi) dan dropdown **"Pilih CPMK"** (menggantikan "Pilih Sub-CPMK"; format "kode: rumusan"). Tabel: **NIM**, **Nama Mahasiswa**, satu kolom per asesmen CPMK terpilih (header "Teknik (bobot%)", mis. "UTS (30%)"; sel kosong "-"), dan **Aksi** berisi tombol "Edit Nilai" di tiap baris. Urut NIM, paging Previous/nomor/Next, "Show N entries" dan "Showing x to y of N entries" (default dari A9; tidak ada di Figma) | [Figma: Input Nilai (2 layar)] [Jaymin: F-8 b, urut NIM + paging] | Kolom nilai mengikuti jumlah asesmen CPMK |
| KF-NILAI-16 | **Form Input (Figma, disesuaikan):** tautan "Kembali ke Halaman Input Nilai"; judul **"Form Input Nilai"** (Figma: "Form Input Nilai Sub-CPMK"); subjudul "Kelas: kode kelas \| CPMK: kode CPMK"; tabel NIM, Nama Mahasiswa, dan satu kolom isian per asesmen (header "Teknik (bobot%)", placeholder "0-100"). Sel yang sudah terisi tampil **nonaktif (disabled)** (di Figma masih tampak dapat diedit; diselaraskan dengan KN-12). **Form Input tanpa paging**: seluruh mahasiswa kelas itu tampil dalam satu layar (urut NIM) dan satu tombol Simpan menyimpan seluruhnya secara atomik (KF-NILAI-14); paging hanya ada di halaman daftar (KF-NILAI-15) [Jaymin: Form Input tanpa paging]. Tombol Batal dan Simpan. Batal kembali ke halaman daftar tanpa menyimpan | [Figma: Form Input Nilai Sub-CPMK] [Jaymin: F-8 b, KN-12] | Sel terisi tidak dapat diedit di layar ini |
| KF-NILAI-17 | **Form Edit (Figma, disesuaikan):** tautan "Kembali ke Halaman Input Nilai"; judul "Edit Nilai Mahasiswa"; "Nama Mahasiswa" dan "NIM" hanya-baca; satu isian **"Nilai [Teknik] (0-100)"** untuk **tiap asesmen** CPMK terpilih (Figma hanya satu isian "Nilai (0-100)"); sel kosong boleh diisi (KF-NILAI-08); Batal dan Simpan | [Figma: Edit Nilai Mahasiswa] [Jaymin: F-8 b, F-16] | Isian sebanyak asesmen CPMK |

## 4. Aturan bisnis
- Nilai disimpan di level asesmen; tidak ada nilai per Sub-CPMK [PRD 11.2]. Rumus capaian CPMK/CPL belum diputuskan (fitur 11 ditahan): modul ini hanya menyimpan nilai.
- **MA-01** (kelas tersembunyi sampai total bobot MK = 100) adalah modifikasi APTIKOM yang diputuskan Jaymin; persetujuan pembimbing belum dinyatakan. APTIKOM menetapkan total bobot 100 (hlm. 50, 58). Total < 100 boleh disimpan di Kelola CPMK (KC-07a).
- Menurunkan bobot asesmen bernilai bisa membuat total < 100 sehingga kelas hilang dari Input Nilai padahal nilainya ada [Sedang; PRD 11.6]. Hanya dosen pengampu yang diberi tahu (KF-NILAI-03).
- Perubahan bobot di tengah tahun menimpa baris yang sama; nilai lama terhitung dengan bobot baru (keterbatasan, PRD 11.6; BD-01).

## 5. Kebutuhan data
`nilai_asesmen`: `id_nilai` INT PK · `id_asesmen` INT FK · `id_kuliah` INT FK · `nilai_angka` FLOAT(10,2); UNIQUE (`id_asesmen`, `id_kuliah`) [ERD V8]. Dibaca: `kelas`, `kuliah` (`status_krs`), `mahasiswa`, `matakuliah`, `cpmk`, `asesmen`. Pengecekan data terkait mahasiswa (fitur 01) ke `kuliah` ditambahkan setelah fitur 09 selesai (K-9).

## 6. Validasi dan pesan (teks "diturunkan" kecuali disebut lain)
| Situasi | Pesan |
|---|---|
| Format nilai salah | 'format nilai salah' [AD: Input Nilai Sub-CPMK 16, 23; KN-06]; seluruh simpan ditolak (KF-NILAI-14) |
| Peringatan kelas tersembunyi | Teks KF-NILAI-03 [KN-16] |
| Mengosongkan nilai di jalur Edit | 'Nilai tidak boleh dikosongkan' (diturunkan) |
| Simpan berhasil | 'Data berhasil disimpan' (diturunkan dari pola AD modul lain) |
| Tidak ada kelas diampu / tidak ada mahasiswa | 'Tidak ada data' (A9) |

## 7. Perilaku saat gagal
Format nilai salah: tampil pesan, tidak ada nilai tersimpan [AD: Input Nilai Sub-CPMK 16]. Simpan dilakukan dalam satu transaksi: satu sel tidak valid menolak seluruh simpan [KF-NILAI-14].

## 8. Di luar cakupan
Rapor OBE dan rumus capaian CPMK/CPL (fitur 11, ditunda); pengelolaan asesmen (fitur 06); KRS (fitur 09); impor nilai massal; pembuatan kelas (fitur 08); pulihkan soft delete (ditunda).

## 9. Keselarasan APTIKOM dan dampak artefak
- **APTIKOM:** penilaian per CPMK dengan teknik dan bobot (Tabel 17-18, hlm. 50-61); nilai 0-100 (rubrik skala hlm. 56-57, 69). MA-01 dan `teknik_penilaian` 4 nilai (MA-03) menyimpang dari pedoman sebagai modifikasi.
- **UC/ERD:** UC tidak berubah (menurut Jaymin); ERD V8 disetujui pembimbing (menurut Jaymin).
- **Antrean AD/CD (tertunda):** AD Input Nilai: dropdown CPMK, grid, dua jalur, cek total bobot, filter `status_krs`, peringatan KN-16. CD: `Nilai_Sub_CPMK` menjadi `Nilai_Asesmen`.

## 9a. Penyesuaian terhadap desain Figma (Revisi - 16)
| Kode | Temuan pada Figma | Penanganan |
|---|---|---|
| F-8 | Dropdown "Pilih Sub-CPMK", satu kolom nilai, judul dan menu "Input Nilai Sub-CPMK" | Opsi (b): Figma menjadi acuan tata letak; dropdown menjadi "Pilih CPMK", kolom per asesmen, judul "Input Nilai" |
| F-16 | Tombol "Edit Nilai" juga pada baris kosong | Edit boleh mengisi sel kosong (KF-NILAI-08) |
| - | Sel terisi tampak dapat diedit di Form Input | Ditampilkan nonaktif (KN-12) |
| - | NIM contoh berbeda (21081010045 vs 2110511001) | Data contoh; diabaikan |
| F-17 | Sidebar Pengampu MK memuat menu Kelola CPMK/Sub-CPMK | Di luar PRD ini (tabel menu per role, E3a) |
| F-3 | Foto dan nama di header | Header memakai email dan role, avatar inisial (PRD Induk A9) |

## 10. Butir terbuka
Tidak ada. Semua butir sudah diputuskan (Revisi - 15 dan 16). Satu catatan: bagian tampilan fitur 06 dan 07 masih menunggu teks dialog hapus (F-15), di luar fitur ini.