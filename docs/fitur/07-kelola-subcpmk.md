# PRD Modul: Fitur 07 Kelola Sub-CPMK (indikator saja)

## 1. Tujuan
Dosen Koordinator MK mengelola indikator Sub-CPMK untuk tiap CPMK pada MK yang dikoordinirnya [UC: docs/usecase/07-kelola-subcpmk.md]. Sub-CPMK hanya data rumusan: tidak punya bobot, nilai, atau pengaruh ke rapor [PRD 11.2; APTIKOM: hlm. 34-41].

## 2. Aktor dan hak akses
Dosen Koordinator MK untuk MK yang dikoordinirnya (`matakuliah.id_dosen_kordinator` = dosen login) [UC: docs/usecase/07-kelola-subcpmk.md]. Pengguna lain ditolak; belum login diarahkan ke login (fitur 00).

## 3. Kebutuhan fungsional
| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-SUB-01 | Hanya Dosen Koordinator yang dapat membuka modul; daftar MK hanya MK yang dikoordinirnya | [AD: Kelola Sub-CPMK 2-3] | Dosen lain ditolak |
| KF-SUB-02 | Alur: pilih MK, pilih CPMK dari dropdown, lalu tampil daftar Sub-CPMK untuk CPMK itu. Dropdown hanya memuat CPMK yang belum di-soft delete | [AD: Kelola Sub-CPMK 4-7] | CPMK ber-`deleted_at` tidak tersedia |
| KF-SUB-03 | Daftar hanya memuat Sub-CPMK yang belum di-soft delete | [KS-05] | Baris ber-`deleted_at` tidak tampil |
| KF-SUB-04 | Form Tambah hanya berisi **indikator**. Isian bobot, bentuk evaluasi, validasi total 100%, **dan kode tidak ada** (kode dibuat sistem, KF-SUB-11) | [PRD 11.5] [KS-05] [Jaymin] | Form hanya memuat indikator |
| KF-SUB-05 | Validasi: indikator wajib terisi. Gagal → pesan 'Data tidak boleh kosong', tidak ada data tersimpan | [AD: Kelola Sub-CPMK 12, 19] | Indikator kosong ditolak |
| KF-SUB-06 | Jika valid, sistem membuat `kode_sub_cpmk` (KF-SUB-11), menyimpan baris `sub_cpmk`, menampilkan 'Data berhasil disimpan' dan daftar terbaru | [AD: Kelola Sub-CPMK 14-16] [CD: Sub_CPMK.tambahSubCpmk(data)] | Baris baru tampil di daftar |
| KF-SUB-07 | Form Edit terisi data saat ini; hanya indikator yang dapat diubah, **kode terkunci** (hanya-baca); validasi sama dengan KF-SUB-05; berhasil → 'Data berhasil diperbarui' | [AD: Kelola Sub-CPMK 21-27] [CD: updateSubCpmk] [Jaymin: kode terkunci] | Kode tidak dapat diubah; data tidak berubah bila validasi gagal |
| KF-SUB-08 | **Hapus (teknik hapus mengikuti Kelola Mahasiswa).** Dialog konfirmasi Ya/Tidak; Tidak → kembali ke daftar tanpa perubahan. Ya → sistem mengecek apakah **CPMK induknya punya nilai** (ada `nilai_asesmen` pada asesmen CPMK itu): **tanpa nilai** → hapus **permanen** (`forceDelete`); **ada nilai** → **soft delete** (isi `deleted_at`, baris tidak hilang). Alasan: Sub-CPMK tidak punya nilai sendiri, tetapi rumusannya bagian dari definisi CPMK pada saat dinilai | [AD: Kelola Sub-CPMK 30-35] [KS-13, KS-15] [Jaymin: Revisi - 17, opsi A] | CPMK induk tanpa nilai → baris hilang; CPMK induk bernilai → `deleted_at` terisi |
| KF-SUB-09 | Kode `sub_cpmk` unik. Pengecekan unik menyertakan baris soft delete. Baris yang dihapus permanen tidak lagi memegang kodenya sehingga kodenya dapat dibuat ulang | [Jaymin: Revisi - 17] | Kode baris soft delete tidak pernah dibuat ulang; kode baris permanen dapat dipakai ulang |
| KF-SUB-10 | Sub-CPMK ikut dihapus bersama CPMK induknya (permanen atau soft delete, mengikuti KF-CPMK-12; dikerjakan di fitur 06) | [KC-09, KC-18] | Lihat KF-CPMK-12 |
| KF-SUB-11 | **Kode otomatis.** Saat simpan, sistem membuat `kode_sub_cpmk` berformat `Sub-CPMK` + angka dari `kode_cpmk` (mis. `011`) + 1 digit nomor urut (contoh CPMK011 → `Sub-CPMK0111`, `Sub-CPMK0112`). Nomor urut dihitung per CPMK: nomor tertinggi pada baris yang masih ada di tabel (termasuk yang di-soft delete) + 1; nomor yang dihapus permanen dipakai ulang. Bila sudah 9, simpan ditolak. Bila dua penyimpanan bersamaan menghasilkan kode sama, yang kedua gagal tanpa menyimpan | [Jaymin: kode otomatis; 1 digit maksimal 9 mengikuti pedoman; Revisi - 17] [APTIKOM: Tabel 15, hlm. 35] | CPMK011 belum punya Sub-CPMK → `Sub-CPMK0111`; panjang kode 12 karakter muat di VARCHAR(15) |
| KF-SUB-12 | **Daftar (Figma):** judul "Kelola Indikator Sub-CPMK" dan tombol "Tambah Sub-CPMK" (polos, tanpa subjudul dan ikon "+"). Kartu pilih: dropdown "Pilih Mata Kuliah" ("kode - nama (n SKS)") dan "Pilih CPMK" (**"kode: rumusan"**, tanpa bobot; keputusan F-9). Tabel: kolom **Kode Sub-CPMK** (ditambahkan karena kode kini kolom sendiri, bukan bagian teks indikator; diturunkan), **Rumusan Indikator Sub-CPMK**, dan **Aksi** (ikon pensil ubah, ikon tempat sampah hapus). Kolom Bobot (%), kolom Bentuk Evaluasi, baris "Total Keseluruhan Bobot Sub-CPMK 100%", dan lencana "Tervalidasi Sesuai" pada Figma **dihapus**. Teks "n Indikator" di dasar tabel dipertahankan | [Figma: Kelola Indikator Sub-CPMK] [Jaymin: F-9 tanpa bobot, header polos] | Tampilan tanpa bobot dan bentuk evaluasi |
| KF-SUB-13 | **Form Tambah (Figma):** tautan "Kembali ke Daftar Sub-CPMK"; judul "Tambah Indikator Sub-CPMK Baru"; kartu "Formulir Spesifikasi Indikator" berisi hanya "Rumusan Indikator" (placeholder: "Tuliskan rumusan indikator kemampuan akhir mahasiswa yang terukur dan spesifik..."); tombol Batal dan Simpan. Isian "Bobot (%)" dan "Bentuk Evaluasi" **dihapus** | [Figma: Tambah Indikator] [Jaymin: F-9] | Form hanya satu isian |
| KF-SUB-14 | **Form Edit (Figma):** tautan "Kembali ke Daftar Sub-CPMK"; judul "Edit Indikator Sub-CPMK"; kartu "Formulir Pemutakhiran Indikator" berisi **Kode Sub-CPMK** hanya-baca dengan ikon gembok (ditambahkan, mengikuti pola CPMK) dan "Rumusan Indikator" (terisi). Bobot dan Bentuk Evaluasi dihapus. Tombol Batal dan Simpan | [Figma: Edit Indikator] [Jaymin: Revisi - 15, F-9] | Kode tidak dapat diedit |
| KF-SUB-15 | **Dialog hapus:** ikon, judul "Konfirmasi Hapus Sub-CPMK" (tulisan "Sub - CPMK" pada Figma dirapikan), kalimat konfirmasi (dua varian, bagian 6), kotak "Rincian Entri Sub-CPMK" berisi Mata Kuliah ("kode - nama"), Kode Entitas (kode Sub-CPMK), CPL Terkait (kode CPL dari CPMK induk), tombol Batal dan Hapus | [Figma: Konfirmasi Hapus Sub-CPMK] [Jaymin: Revisi - 17] | Varian teks mengikuti ada tidaknya nilai pada CPMK induk |

## 4. Aturan bisnis
- Sub-CPMK = `kode_sub_cpmk`, `kode_cpmk`, `indikator`, `deleted_at` saja [KS-05]. Tidak ada nilai per Sub-CPMK (`nilai_sub_cpmk` dihapus di ERD V8).
- Penilaian berhenti di level CPMK; Sub-CPMK tidak masuk perhitungan capaian [PRD 11.2].
- **Teknik hapus:** mengikuti CPMK induk (KF-SUB-08) [Jaymin: Revisi - 17]. Fitur pulihkan ditunda.
- Konvensi proses KV-01 berlaku (sistem tidak menegakkan penetapan di awal tahun ajaran).

## 5. Kebutuhan data
`sub_cpmk`: `kode_sub_cpmk` VARCHAR(15) PK · `kode_cpmk` VARCHAR(15) FK · `indikator` TEXT · `deleted_at` TIMESTAMP NULL [ERD V8]. Dibaca: `cpmk`, `matakuliah`. Tidak ada batas panjang indikator di luar tipe TEXT.

## 6. Validasi dan pesan (teks "diturunkan" kecuali disebut lain)
| Situasi | Pesan |
|---|---|
| Simpan berhasil | 'Data berhasil disimpan' [AD: Kelola Sub-CPMK 15] |
| Ubah berhasil | 'Data berhasil diperbarui' [AD: Kelola Sub-CPMK 27] |
| Hapus berhasil | 'Data berhasil dihapus' [AD: Kelola Sub-CPMK 34] |
| Hapus **permanen** (CPMK induk tanpa nilai) | "Apakah Anda yakin ingin menghapus data Sub-CPMK0111? Tindakan ini menghapus Sub-CPMK secara permanen dan tidak dapat dibatalkan." (diturunkan, boleh diubah) |
| Hapus **soft delete** (CPMK induk bernilai) | "Apakah Anda yakin ingin menghapus data Sub-CPMK0111? Sub-CPMK tidak akan ditampilkan lagi, dan disimpan sebagai riwayat karena CPMK induknya sudah memiliki nilai." (diturunkan, boleh diubah) |
| Indikator kosong | 'Data tidak boleh kosong' [AD: Kelola Sub-CPMK 19] |
| Nomor urut mencapai 9 | 'Jumlah Sub-CPMK untuk CPMK ini sudah mencapai batas kode (9)' (diturunkan) |
| Kode bentrok saat simpan bersamaan | 'Kode Sub-CPMK sudah digunakan, silakan coba lagi' (diturunkan) |

## 7. Perilaku saat gagal
Validasi gagal: tampil pesan dan kembali ke form tanpa menyimpan [AD: Kelola Sub-CPMK 19, 29].

## 8. Di luar cakupan
Bobot, bentuk evaluasi, dan validasi total 100% (dihapus); nilai per Sub-CPMK; Rapor OBE (fitur 11); fitur pulihkan soft delete (ditunda); pengelolaan CPMK dan asesmen (fitur 06).

## 9. Keselarasan APTIKOM dan dampak artefak
- **APTIKOM:** Sub-CPMK dirumuskan dari CPMK (Tabel 15, hlm. 34-41). Pedoman tidak mensyaratkan Sub-CPMK dinilai, sehingga tidak ada penyimpangan; jangan mengklaim bobot Sub-CPMK "sesuai pedoman".
- **UC/ERD:** UC tidak berubah (menurut Jaymin); ERD V8 disetujui pembimbing (menurut Jaymin).
- **Antrean AD/CD (tertunda):** AD Kelola Sub-CPMK: buang bobot, bentuk evaluasi, dan validasi 100%. CD: `Sub_CPMK` tanpa `bobot_persentase` dan `bentuk_evaluasi`; tambah `deleted_at`; hapus `nilaiSubCpmk()`.

## 9a. Penyesuaian terhadap desain Figma (Revisi - 16 dan 17)
| Kode | Temuan pada Figma | Penanganan |
|---|---|---|
| F-9 | Bobot, Bentuk Evaluasi, total 100%, "Tervalidasi Sesuai", "(Bobot CPMK: 30%)" di dropdown | Semua dihapus; dropdown CPMK tanpa bobot |
| F-12 | Kode "Sub-CPMK 1.1" di dalam teks indikator | Kode kini kolom sendiri `Sub-CPMK0111`; ditampilkan sebagai kolom/isian hanya-baca |
| F-15 | Dialog: "secara permanen", "Sub - CPMK" | Dua varian teks menurut ada tidaknya nilai pada CPMK induk (Revisi - 17); ejaan dirapikan |
| F-17 | Label dan struktur menu sidebar | Di luar PRD ini (tabel menu per role, E3a) |
| F-3 | Foto dan nama di header | Header memakai email dan role, avatar inisial (PRD Induk A9) |

Label teknik Tugas/Quiz/UTS/UAS pada desain lama sama dengan ENUM `teknik_penilaian`; kini hanya dipakai pada asesmen di Kelola CPMK (fitur 06).

## 10. Butir terbuka
Tidak ada yang menghalangi. Catatan: teks dialog hapus (dua varian) adalah usulan Claude (diturunkan) dan boleh diubah Jaymin.