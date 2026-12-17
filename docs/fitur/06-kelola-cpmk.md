# PRD Modul: Fitur 06 Kelola CPMK (+ pemetaan CPL dan asesmen)

## 1. Tujuan
**Admin** mengelola CPMK pada MK mana pun: merumuskan CPMK, memilih CPL terkait, dan menetapkan asesmen (teknik penilaian + bobot) per CPMK. **Dosen Koordinator MK** hanya melihat CPMK dan asesmen pada MK yang dikoordinirnya [UC: docs/usecase/06-kelola-cpmk.md].

## 2. Aktor dan hak akses
- **Admin** (`pengguna.role` = admin): akses penuh (lihat, tambah, ubah, hapus) untuk seluruh MK.
- **Dosen Koordinator MK**: hanya-baca, hanya untuk MK dengan `matakuliah.id_dosen_kordinator` = dosen yang login [UC]. Menu tampilan ini muncul otomatis bagi dosen yang menjadi koordinator minimal satu MK.
- Dosen Pengampu (bukan koordinator), Mahasiswa: ditolak. Yang belum login diarahkan ke halaman login (fitur 00).
- Penolakan ditegakkan di sisi server, bukan hanya dengan menyembunyikan tombol.

## 3. Kebutuhan fungsional
| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-CPMK-01 | Modul kelola hanya dapat dibuka **Admin**; dropdown MK berisi **seluruh MK**. Dosen Koordinator tidak dapat membuka halaman kelola maupun menjalankan aksi Tambah/Ubah/Hapus (lihat KF-CPMK-21 untuk tampilan hanya-baca) | [AD: Kelola CPMK 2-3] [UC] [KC-19] | Dosen ditolak di halaman dan aksi kelola; Admin melihat semua MK |
| KF-CPMK-02 | Setelah Admin memilih MK, tampil daftar CPMK MK itu (hanya yang belum di-soft delete): kode, rumusan, CPL terkait, bobot CPMK (jumlah bobot asesmennya, dihitung, tidak disimpan) | [AD: Kelola CPMK 4-5] [PRD 11.2, 11.5] | CPMK ber-`deleted_at` tidak tampil |
| KF-CPMK-03 | Penanda "belum lengkap" tampil (tampilan Admin) bila total bobot asesmen seluruh CPMK aktif dalam MK itu < 100 | [KC-12] | Total 90 → penanda tampil; total 100 → tidak |
| KF-CPMK-04 | Form Tambah: rumusan CPMK, CPL terkait (dropdown satu pilihan, wajib, hanya CPL dari `mk_cpl` MK itu), dan baris asesmen (teknik + bobot). **Tidak ada isian kode**: kode dibuat sistem (KF-CPMK-15) | [AD: Kelola CPMK 7-9] [KM-03, KM-04] [Jaymin: kode otomatis] | Dropdown tidak memuat CPL di luar `mk_cpl` MK itu; form tanpa isian kode |
| KF-CPMK-05 | MK tanpa baris `mk_cpl` belum bisa diberi CPMK; tampil pesan KM-06 ("Tambahkan CPL pada Kelola Mata Kuliah.") | [KM-06] | Tombol/aksi Tambah tidak menyimpan; pesan tampil |
| KF-CPMK-06 | Validasi simpan: data wajib terisi; satu teknik hanya sekali per CPMK; bobot tiap asesmen angka > 0 dan ≤ 100; total bobot asesmen MK ≤ 100 (>100 ditolak; <100 boleh disimpan) | [AD: Kelola CPMK 10, 15] [KC-03, KC-07a] [APTIKOM: hlm. 50, 58] [Jaymin: batas bobot disetujui] | Total 101 ditolak; total 90 tersimpan dengan penanda "belum lengkap"; bobot 0 dan 101 ditolak |
| KF-CPMK-07 | Jika valid, sistem membuat `kode_cpmk` (KF-CPMK-15), lalu menyimpan `cpmk` dan baris `asesmen`-nya dalam satu transaksi, menampilkan 'Data berhasil disimpan' dan daftar terbaru | [AD: Kelola CPMK 11-13] [CD: CPMK.tambahCPMK(data)] | Kedua tabel terisi atau keduanya tidak |
| KF-CPMK-08 | Form Edit terisi data saat ini. **Kode CPMK dan CPL terkait terkunci** (hanya-baca; KF-CPMK-16). Rumusan dan baris asesmen dapat diubah (tambah, ubah bobot, hapus baris), dengan validasi sama seperti KF-CPMK-06 | [AD: Kelola CPMK 17-23] | Kode dan CPL tidak dapat diubah; data tidak berubah bila validasi gagal |
| KF-CPMK-09 | Asesmen yang **sudah bernilai** (ada baris `nilai_asesmen`): bobot boleh diubah; baris tidak boleh dihapus; **teknik penilaiannya terkunci** (tidak boleh diganti, karena sama dengan menghapus) | [KC-08] [Jaymin: teknik terkunci] | Hapus baris bernilai ditolak; teknik bernilai tidak dapat diubah |
| KF-CPMK-10 | Mengubah bobot asesmen bernilai wajib konfirmasi Ya/Tidak dengan teks: "Asesmen ini sudah memiliki nilai. Mengubah bobot akan mengubah capaian CPMK mahasiswa. Lanjutkan?" Tidak = data tidak berubah | [KC-15] [Jaymin: teks disetujui] | Tanpa "Ya", bobot tetap |
| KF-CPMK-11 | Menghapus baris asesmen yang belum bernilai (lewat form Edit) = hapus permanen (`forceDelete`) | [KC-14] | Baris hilang dari `asesmen` |
| KF-CPMK-12 | **Hapus CPMK (teknik hapus mengikuti Kelola Mahasiswa).** Dialog konfirmasi Ya/Tidak. Ya → sistem mengecek apakah CPMK **punya nilai** (ada baris `nilai_asesmen` pada asesmen mana pun milik CPMK itu): **tanpa nilai** → hapus **permanen** (`forceDelete`) `cpmk` beserta `asesmen` dan `sub_cpmk` di bawahnya; **ada nilai** → **soft delete** `cpmk`, `asesmen`, dan `sub_cpmk` (isi `deleted_at`; nilai tetap tersimpan di `nilai_asesmen`), CPMK keluar dari total bobot MK. Keduanya dilakukan eksplisit dalam satu transaksi (berhasil bersama atau gagal bersama). Teks dialog berbeda per kasus (bagian 6, KF-CPMK-20) | [AD: Kelola CPMK 24-28] [KC-09, KC-18] [Jaymin: Revisi - 17, opsi A] | CPMK tanpa nilai hilang dari ketiga tabel; CPMK bernilai terisi `deleted_at` di ketiga tabel |
| KF-CPMK-13 | Kode `cpmk` unik. Pengecekan unik menyertakan baris soft delete. Baris yang dihapus **permanen** tidak lagi memegang kodenya, sehingga kodenya dapat dibuat ulang | [Jaymin: Revisi - 17] | Kode baris soft delete tidak pernah dibuat ulang; kode baris permanen dapat dipakai ulang |
| KF-CPMK-14 | Satu CPL boleh dipakai beberapa CPMK; satu CPMK terkait tepat satu CPL | [KM-03] | Dua CPMK dengan `kode_cpl` sama tersimpan |
| KF-CPMK-15 | **Kode otomatis.** Saat simpan, sistem membuat `kode_cpmk` berformat `CPMK` + 2 digit angka dari `kode_cpl` + 1 digit nomor urut (contoh CPL01 → `CPMK011`, `CPMK012`). Nomor urut dihitung per CPL di seluruh MK: nomor tertinggi pada kode CPL itu **di baris yang masih ada di tabel (termasuk yang di-soft delete)** + 1. Konsekuensi: bila CPMK bernomor tertinggi dihapus permanen, nomornya dipakai lagi; bila yang di-soft delete, nomornya tetap terpakai. Bila nomor tertinggi sudah 9, simpan ditolak. Bila dua penyimpanan bersamaan menghasilkan kode sama, yang kedua gagal tanpa menyimpan | [Jaymin: kode otomatis; 1 digit maksimal 9 mengikuti pedoman; Revisi - 17] [APTIKOM: Tabel 12, hlm. 31] | CPL01 belum punya CPMK → `CPMK011`; ada 011, 012, lalu 012 dihapus permanen → `CPMK012`; 012 di-soft delete → `CPMK013` |
| KF-CPMK-16 | Setelah CPMK dibuat, kode dan `kode_cpl` tidak dapat diubah. Kode memuat angka CPL, jadi mengganti CPL membuat kode menyesatkan; kode adalah PK yang dirujuk `sub_cpmk` dan `asesmen` | [Jaymin: opsi (a) CPL terkunci] | Form Edit menampilkan keduanya hanya-baca |
| KF-CPMK-17 | **Daftar kelola (Figma, untuk Admin):** judul "Kelola Capaian Pembelajaran Mata Kuliah (CPMK)" dan tombol "Tambah CPMK", polos tanpa subjudul dan tanpa ikon "+" (pola Kelola CPL). Kartu pilih MK: dropdown "Pilih Mata Kuliah" berisi **semua MK** dengan format "kode - nama (n SKS / Kelas A & B)" (nama kelas dari `kelas.nama_kls`, diturunkan), lencana "Koordinator: nama dosen" dan "Bobot: n SKS". Tabel: "Show N entries" (10, 25, 50, 100; default 10), pencarian "Cari CPMK..." (kode dan rumusan, diturunkan), kolom **Kode CPMK** (bisa diurutkan, gaya tautan biru), **Rumusan CPMK** (bisa diurutkan), **CPL Terkait** (lencana berisi kode CPL saja, mis. CPL02; nama pendek CPL pada Figma dihapus karena tidak ada kolomnya), **Bobot** (jumlah bobot asesmen CPMK, dalam %; kolom ini ditambahkan, keputusan F-10), **Aksi** (ikon pensil ubah, ikon tempat sampah hapus). Penanda "Belum lengkap" (KF-CPMK-03) tampil di atas tabel. Paging Previous/nomor/Next dan "Showing x to y of N entries"; kosong → 'Tidak ada data' | [Figma: Kelola CPMK] [Jaymin: F-10 b, header polos] [PRD A9] | Tampilan sesuai Figma ditambah kolom Bobot; dropdown memuat semua MK |
| KF-CPMK-18 | **Form Tambah (Figma + bagian Asesmen default):** tautan "Kembali ke Daftar CPMK"; judul "Tambah Capaian Pembelajaran Mata Kuliah (CPMK)"; kartu MK: "kode - nama" dan "n SKS • Koordinator: nama dosen" (teks "Semester Ganjil 2024/2025" **dihapus**, BD-01), kanan: "Total CPMK Terdaftar: n Rumusan" (CPMK aktif MK itu). Kartu "Formulir Tambah CPMK": dropdown "Pilih CPL Terkait" (placeholder "-- Pilih salah satu CPL yang dibebankan pada MK ini --"; label "Relasi 1:1 CPL-CPMK" **dihapus**), textarea "Rumusan CPMK" (placeholder: "Tuliskan rumusan capaian mata kuliah secara jelas menggunakan kata kerja operasional Taksonomi Bloom (C3-C6)..."). **Bagian "Asesmen" (tidak ada di Figma, pola default):** baris dinamis, tiap baris = dropdown Teknik (Tugas, Quiz, UTS, UAS; teknik yang sudah dipakai di CPMK ini tidak dapat dipilih lagi) + isian Bobot (%) + tombol hapus baris; tombol "Tambah Asesmen" (maksimal 4 baris); ringkasan "Total bobot asesmen MK: x / 100". Tombol Batal dan Simpan | [Figma: Tambah CPMK] [Jaymin: F-10 b, F-13, F-14] | Tidak ada isian kode; dropdown tanpa CPL di luar `mk_cpl` |
| KF-CPMK-19 | **Form Edit (Figma + Asesmen):** tautan "Kembali ke Daftar CPMK"; judul "Edit Capaian Pembelajaran Mata Kuliah (CPMK)"; kartu "Formulir Perubahan CPMK" dengan lencana "Mata Kuliah: kode - nama". **Kode CPMK** hanya-baca dengan ikon gembok. **CPL terkait** hanya-baca dengan ikon gembok (format "CPL03 - deskripsi"; di Figma masih dropdown yang dapat diubah, **diselaraskan** dengan keputusan Revisi - 15). Rumusan CPMK dapat diubah. Bagian "Asesmen" seperti KF-CPMK-18; baris yang sudah bernilai: teknik hanya-baca (gembok), bobot dapat diubah, tombol hapus baris tidak tersedia. Tombol Batal dan Simpan; konfirmasi KF-CPMK-10 tampil saat Simpan bila bobot asesmen bernilai berubah | [Figma: Edit CPMK] [Jaymin: Revisi - 15] | Kode dan CPL tidak dapat diedit |
| KF-CPMK-20 | **Dialog hapus:** ikon, judul "Konfirmasi Hapus CPMK", kalimat konfirmasi (dua varian, bagian 6), kotak "Rincian Entri Kurikulum" berisi Mata Kuliah ("kode - nama"), Kode Entitas (kode CPMK), CPL Terkait (kode CPL), tombol Batal dan Hapus. Nama CPMK dan nama pendek CPL pada Figma **dihapus** (tidak ada kolomnya) | [Figma: Konfirmasi Hapus CPMK] [Jaymin: Revisi - 17] | Varian teks mengikuti ada tidaknya nilai; Batal menutup tanpa perubahan |
| KF-CPMK-21 (baru) | **Tampilan hanya-baca Dosen Koordinator.** Satu tabel gabungan dari semua MK dengan `matakuliah.id_dosen_kordinator` = dosen login; hanya CPMK dan asesmen yang belum di-soft delete. Kolom: **Mata Kuliah** ("kode - nama"), **Kode CPMK**, **Rumusan CPMK**, **Asesmen dan Bobot** (satu sel per CPMK berisi daftar bobot per asesmen, misal "Tugas 20%, UTS 30%, UAS 50%"; urutan Tugas, Quiz, UTS, UAS; CPMK tanpa asesmen menampilkan "Belum ada asesmen"). **Tanpa** CPL terkait, total bobot, penanda "belum lengkap", kolom Aksi, tombol Tambah/Ubah/Hapus. Judul halaman "Capaian Pembelajaran Mata Kuliah (CPMK)" (tanpa kata "Kelola"). "Show N entries" (10, 25, 50, 100; default 10), pencarian "Cari CPMK..." (mata kuliah, kode, dan rumusan), kolom Mata Kuliah dan Kode CPMK dapat diurutkan; paging seperti KF-CPMK-17; kosong → 'Tidak ada data'. Nama menu: "CPMK" (default turunan, boleh diubah). Tidak ada layar Figma untuk tampilan ini; memakai pola tabel Kelola CPMK (F-16) | [KC-19] [Jaymin: kolom ditetapkan] [PRD A9: pola default] | Dosen dengan 2 MK koordinasi melihat CPMK keduanya dalam satu tabel; tidak ada kolom CPL, total bobot, atau penanda; tidak ada tombol tulis; CPMK/asesmen soft delete tidak tampil; dosen yang tidak mengoordinir MK apa pun tidak melihat menu ini |

## 4. Aturan bisnis
- Bobot CPMK = jumlah bobot asesmen, tidak disimpan; `cpmk` tidak punya kolom bobot [KC-06]. Tampilan Dosen Koordinator memakai bobot per asesmen, bukan total (KF-CPMK-21).
- **Teknik hapus:** mengikuti Kelola Mahasiswa: tanpa riwayat nilai → permanen; ada riwayat nilai → soft delete. Pemicu riwayat = ada `nilai_asesmen` [Jaymin: Revisi - 17]. Asesmen yang belum bernilai dalam CPMK yang di-soft delete ikut di-soft delete (bukan permanen) agar CPMK utuh.
- **Keterbatasan:** CPMK yang di-soft delete tetap merujuk `kode_cpl`, sehingga CPL itu tetap dianggap dipakai dan tidak dapat dihapus (KF-CPL-09). Fitur pulihkan ditunda.
- `teknik_penilaian` ENUM: `tugas`, `quiz`, `uts`, `uas` (sementara, bisa berubah) [MA-03; ERD V8]. Perubahan ENUM kelak mengubah struktur `asesmen`.
- Aturan "`kode_cpl` di `cpmk` harus ada di `mk_cpl` MK yang sama" ditegakkan di aplikasi, bukan FK [ERD V8].
- Mencabut CPL dari MK yang masih dipakai CPMK aktif ditolak di Kelola MK [KM-05]; bukan di modul ini.
- Penetapan CPMK/bobot di awal tahun ajaran adalah konvensi proses; sistem tidak menegakkannya (tidak ada data tahun ajaran) [KV-01, BD-01]. Pengamannya KF-CPMK-09 dan KF-CPMK-10. Pelaku perubahan adalah Admin.
- Pembagian akses (Admin kelola, Dosen Koordinator lihat) tidak mengubah aturan KC lain, hanya pelakunya [KC-19].
- MA-01: kelas tidak tampil di Input Nilai sampai total bobot MK = 100 (lihat fitur 10).
- Kelola Sub-CPMK (fitur 07) tetap dioperasikan Dosen Koordinator; CPMK induknya dibuat Admin di modul ini.

## 5. Kebutuhan data
- `cpmk`: `kode_cpmk` VARCHAR(15) PK · `kode_mk` VARCHAR(15) FK · `kode_cpl` VARCHAR(15) FK · `deskripsi_cpmk` TEXT · `deleted_at` TIMESTAMP NULL.
- `asesmen` (baru): `id_asesmen` INT PK · `kode_cpmk` VARCHAR(15) FK · `teknik_penilaian` ENUM(tugas,quiz,uts,uas) · `bobot_persentase` FLOAT(10,2) · `deleted_at` TIMESTAMP NULL. UNIQUE (`kode_cpmk`, `teknik_penilaian`).
- Dibaca: `mk_cpl` (dropdown CPL, KM-04), `matakuliah` (semua MK untuk Admin; `id_dosen_kordinator` untuk tampilan dosen), `dosen` (nama koordinator), `nilai_asesmen` (status "bernilai").
- Sub-CPMK di bawah CPMK ikut dihapus/di-soft delete (KF-CPMK-12); strukturnya di fitur 07.
- Pengecekan hapus CPL yang merujuk `cpmk` ditambahkan di fitur 04 setelah fitur ini selesai (K-9).

## 6. Validasi dan pesan (teks "diturunkan" kecuali disebut lain)
| Situasi | Pesan |
|---|---|
| Simpan berhasil | 'Data berhasil disimpan' [AD: Kelola CPMK 12] |
| Ubah berhasil | 'Data berhasil diperbarui' [AD: Kelola CPMK 22] |
| Hapus berhasil | 'Data berhasil dihapus' [AD: Kelola CPMK 28] |
| Data kosong | 'Data tidak boleh kosong' [AD: Kelola CPMK 23] |
| Teknik ganda | 'Teknik penilaian tidak boleh ganda dalam satu CPMK' (diturunkan) |
| Total bobot > 100 | 'Total bobot asesmen pada MK ini melebihi 100' (diturunkan) |
| MK belum punya CPL | 'MK ini belum memiliki CPL. Tambahkan CPL pada Kelola Mata Kuliah.' (disetujui Jaymin, KM-06) |
| Hapus asesmen bernilai | 'Asesmen yang sudah memiliki nilai tidak dapat dihapus' (diturunkan) |
| Konfirmasi ubah bobot bernilai | Teks KF-CPMK-10 (disetujui Jaymin) |
| Nomor urut mencapai 9 | 'Jumlah CPMK untuk CPL ini sudah mencapai batas kode (9)' (diturunkan) |
| Kode bentrok saat simpan bersamaan | 'Kode CPMK sudah digunakan, silakan coba lagi' (diturunkan) |
| Hapus CPMK **tanpa nilai** (permanen) | "Apakah Anda yakin ingin menghapus data CPMK011? Tindakan ini menghapus CPMK beserta Sub-CPMK dan asesmennya secara permanen dan tidak dapat dibatalkan." (diturunkan, boleh diubah) |
| Hapus CPMK **bernilai** (soft delete) | "CPMK ini memiliki asesmen yang sudah bernilai. CPMK akan dipindahkan ke tab Terhapus dan bobotnya tidak dihitung dalam total bobot MK, tetapi nilainya tetap dihitung di rapor mahasiswa. Lanjutkan?" (KF-PRB-03) |
| Ubah teknik asesmen bernilai | 'Teknik penilaian asesmen yang sudah bernilai tidak dapat diubah' (diturunkan) |
| Bobot di luar batas | 'Bobot harus lebih dari 0 dan maksimal 100' (diturunkan) |
| Dosen mengakses halaman/aksi kelola | Ditolak (akses tidak diizinkan); teks mengikuti pola penolakan akses fitur 00 |
| Tampilan dosen kosong | 'Tidak ada data' (A9); CPMK tanpa asesmen: 'Belum ada asesmen' (diturunkan) |

## 7. Perilaku saat gagal
Validasi gagal: tampil pesan, kembali ke form, tidak ada data tersimpan [AD: Kelola CPMK 15, 23]. Transaksi simpan atau hapus gagal di tengah jalan: tidak ada perubahan sebagian [KC-09]. Akses tulis oleh non-Admin: ditolak di sisi server, tidak ada data berubah.

## 8. Di luar cakupan
Rapor OBE dan rumus capaian CPMK/CPL (fitur 11, ditunda); fitur pulihkan soft delete (ditunda; keterbatasan UNIQUE `asesmen` pada PRD 11.6); tahun ajaran (BD-01); Sub-CPMK (fitur 07); pemilihan CPL di Kelola MK (fitur 05); tampilan lihat untuk Dosen Pengampu non-koordinator (belum diminta pembimbing); alur usulan koordinator ke Admin (di luar sistem).

## 9. Keselarasan APTIKOM dan dampak artefak
- **APTIKOM:** CPMK diturunkan dari CPL (Tabel 12, hlm. 31-32; Tabel 14, hlm. 33-34); bobot/asesmen per CPMK (Tabel 17-18, hlm. 50-61). Pembagian peran Admin/Dosen Koordinator: pedoman tidak mengatur operator sistem (Bagian I.1, hlm. 31); selaras. `teknik_penilaian` 4 nilai berbeda dari Tabel 16 (hlm. 49): modifikasi MA-03, diputuskan Jaymin, persetujuan pembimbing khusus bagian ini belum dinyatakan. Total bobot < 100 boleh disimpan: bagian dari MA-01.
- **UC/ERD:** UC tetap 11, proporsi 18,2% (aktor Kelola CPMK: Admin CRUD, Dosen Koordinator lihat).
- **Antrean AD/CD (tertunda):** AD Kelola CPMK: swimlane Dosen Koordinator → Admin, dropdown semua MK, baris asesmen, validasi total MK, hapus bercabang. AD baru/ditinjau: tampilan lihat CPMK Dosen Koordinator. CD: `Asesmen` baru, `CPMK` tanpa bobot, `deleted_at`.

## 9a. Penyesuaian terhadap desain Figma (Revisi - 16 dan 17)
| Kode | Temuan pada Figma | Penanganan |
|---|---|---|
| F-10 | Tidak ada layar asesmen dan kolom bobot | Opsi (b): bagian Asesmen, kolom Bobot, dan penanda "Belum lengkap" memakai pola default (KF-CPMK-17 s.d. 19) |
| F-11 | CPL dapat diubah saat Edit | Diselaraskan: hanya-baca (Revisi - 15) |
| F-12 | Kode "CPMK-01" dengan tanda hubung | Dipakai `CPMK011`, tanpa tanda hubung |
| F-13 | "Semester Ganjil 2024/2025" | Dihapus (BD-01) |
| F-14 | Label "Relasi 1:1 CPL-CPMK" | Dihapus (relasi sebenarnya 1 CPL : N CPMK) |
| F-15 | Dialog: "secara permanen", nama CPMK, nama CPL | Nama dihapus; dua varian teks (permanen atau soft delete) menurut ada tidaknya nilai (Revisi - 17) |
| F-16 (baru) | Figma Kelola CPMK dirancang untuk Dosen Koordinator; kini dipakai Admin. Tidak ada layar tampilan hanya-baca dosen | Layar kelola dipakai apa adanya untuk Admin (dropdown semua MK). Tampilan dosen (KF-CPMK-21) memakai pola tabel yang sama tanpa kolom Aksi, CPL, dan total bobot |
| F-17 | Menu ganda "Kelola CPMK" / "Kelola Data CPMK" di sidebar | Di luar PRD ini; diatur di tabel menu per role (E3a) |
| F-3 | Foto dan nama di header | Header memakai email dan role, avatar inisial (PRD Induk A9) |

## 10. Butir terbuka
Tidak ada yang menghalangi. Catatan: teks dialog hapus (dua varian) adalah usulan Claude (diturunkan) dan boleh diubah Jaymin. Nama menu tampilan dosen ("CPMK"), urutan teknik asesmen, dan teks "Belum ada asesmen" adalah default turunan dan boleh diubah. Semua butir lain sudah diputuskan (Revisi - 15, 16, 17).