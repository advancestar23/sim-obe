# PRD Modul: Fitur 08 Kelola Kelas
## 1. Tujuan
Admin mengelola daftar kelas per mata kuliah (MK): melihat, membuka kelas (tambah), mengubah, dan menghapus. Pada form kelas, Admin menugaskan Dosen Pengampu dan menetapkan nama kelas, ruangan, hari, serta jam kuliah [UC: docs/usecase/08-kelola-kelas.md] [AD: Kelola Kelas].

## 2. Aktor dan hak akses
Admin saja [UC: Kelola Kelas]. Pengguna non-admin ditolak. Pengguna yang belum login diarahkan ke halaman login (fitur 00). Dosen dan Mahasiswa tidak punya akses ke modul ini.

## 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-KLS-01 | Admin dapat membuka menu Kelola Kelas. Halaman menampilkan dropdown **Pilih Mata Kuliah** (wajib). Setelah MK dipilih, sistem menampilkan daftar kelas milik MK itu. **Sebelum MK dipilih**, daftar kosong dengan teks "Pilih mata kuliah terlebih dahulu" dan tombol "Tambah Kelas" nonaktif | [AD: Kelola Kelas 2-5] [CD: Kelas.findByMatakuliah(kode_mk)] [Figma: Kelola Data Kelas Mata Kuliah] [Jaymin: FK-5] | MK belum dipilih: tidak ada baris dan tombol Tambah tidak bisa diklik. MK dipilih: hanya baris `kelas` dengan `kode_mk` itu yang tampil. Kolom, pencarian, paging: KF-KLS-12 |
| KF-KLS-02 | Admin dapat membuka form tambah untuk MK yang dipilih. Halaman menampilkan kartu MK terpilih (kode dan nama, tidak dapat diubah) dan isian **Nama Kelas**, **Pilih Dosen Pengampu**, **Ruangan Perkuliahan**, **Hari Perkuliahan**, **Jam Mulai**, **Jam Selesai** | [AD: Kelola Kelas 6-9] [Figma: Tambah Kelas] [Jaymin: Revisi - 22] | Form menampilkan 6 isian, tombol Batal dan Simpan. MK tidak dapat diganti di form |
| KF-KLS-03 | Validasi tambah: Nama Kelas, Dosen Pengampu, Hari, Jam Mulai, dan Jam Selesai wajib terisi; aturan isian dan bentrok jadwal mengikuti KF-KLS-15 dan KF-KLS-16. Jika gagal, tampil pesan pada isian terkait dan tidak ada data tersimpan; isian yang sudah diisi tidak hilang | [AD: Kelola Kelas 10, 15] [Jaymin: Revisi - 21] | Isian wajib kosong, nama ganda, jam tidak valid, atau bentrok ditolak; tabel `kelas` tidak berubah |
| KF-KLS-04 | Jika valid, sistem menyimpan baris baru ke `kelas` dengan `kode_mk` MK terpilih, menampilkan 'Data berhasil disimpan', dan daftar kelas MK itu yang terbaru | [AD: Kelola Kelas 11-13] [CD: Kelas.tambahKelas(data)] [ERD: kelas] | Baris baru muncul di daftar MK itu |
| KF-KLS-05 | Admin dapat membuka form edit yang terisi data kelas saat ini. **MK tidak dapat diubah**: tampil pada kartu "Mata Kuliah Induk" hanya-baca. Nama kelas, dosen pengampu, ruangan, hari, dan jam dapat diubah | [AD: Kelola Kelas 16-19] [Figma: Edit Kelas] [Jaymin: default MK terkunci] | MK tidak dapat diubah lewat form maupun permintaan langsung; isian lain dapat diedit |
| KF-KLS-06 | Validasi ubah: aturan sama dengan KF-KLS-03. Pada keunikan nama dan bentrok jadwal, kelas yang sedang diedit dikecualikan dari pembandingan. Gagal: pesan pada isian terkait dan kembali ke form edit; data tidak berubah | [AD: Kelola Kelas 20, 23] [Jaymin: Revisi - 21] | Isian wajib kosong atau aturan dilanggar ditolak; baris `kelas` tidak berubah |
| KF-KLS-07 | Jika valid, sistem memperbarui baris `kelas`, menampilkan 'Data berhasil diperbarui', dan daftar kelas MK itu yang terbaru. Dosen pengampu **boleh diganti kapan saja**, termasuk setelah kelas punya KRS atau nilai | [AD: Kelola Kelas 21-22, 13] [CD: Kelas.updateKelas(id_kelas, data)] [Jaymin: Revisi - 21] | Data baru tampil di daftar; `kode_mk` tidak berubah; penggantian dosen tidak mengubah data `kuliah` |
| KF-KLS-08 | Admin dapat memilih hapus pada satu baris; tampil dialog konfirmasi. Batal menutup dialog dan daftar tetap seperti semula | [AD: Kelola Kelas 24-25, 29] [CD: Kelas.hapusKelas(id_kelas)] [Figma: Konfirmasi Hapus Kelas] | Tidak ada perubahan data bila batal |
| KF-KLS-09 | Setelah konfirmasi Hapus, sistem mengecek apakah kelas **dipakai**: ada baris `kuliah` dengan `id_kelas` tersebut (kelas sudah punya data KRS). Jika dipakai, kelas **tidak dihapus** dan tampil alert di halaman daftar (bukan layar baru): 'Kelas tidak dapat dihapus karena sudah memiliki data KRS.' | [Jaymin: Revisi - 21 (hapus opsi a), Revisi - 22] [ERD: kuliah] | Baris `kelas` tetap ada; alert tampil. Pemeriksaan ditunda sampai fitur 09 (bagian 5) |
| KF-KLS-10 | Jika tidak dipakai, sistem menghapus baris `kelas` **permanen**, menampilkan 'Data berhasil dihapus', dan daftar terbaru | [AD: Kelola Kelas 26-28, 13] [Jaymin: Revisi - 21] | Baris hilang dari `kelas` dan dari daftar |
| KF-KLS-11 | Hanya Admin yang dapat mengakses modul ini | [UC] | Non-admin ditolak |
| KF-KLS-12 | **Daftar (Figma):** judul "Kelola Data Kelas Mata Kuliah" dan tombol "Tambah Kelas" tanpa subjudul dan tanpa ikon "+" [Jaymin: header polos]; kartu pilihan MK berisi dropdown "Pilih Mata Kuliah" dengan opsi berformat "{kode_mk} - {nama_mk} ({sks} SKS)" untuk semua MK, dan lencana "Koordinator: {nama dosen koordinator}" di sebelahnya setelah MK dipilih; pilihan "Show N entries" (10, 25, 50, 100; default 10); pencarian dengan placeholder "Cari Kelas, Dosen, atau Ruang..." yang mencari di nama kelas, nama dosen, dan ruangan; kolom Nama Kelas, Dosen Pengampu (nama dan NIP), Ruangan, Hari, Jam Kuliah (Jam Mulai - Selesai) dengan tampilan "08:00 - 10:30 WIB", dan Aksi (ikon pensil untuk ubah, ikon tempat sampah untuk hapus); kolom data dapat diurutkan, default urut nama kelas menaik, kolom Hari diurutkan Senin sampai Sabtu (diturunkan) dan Jam Kuliah menurut jam mulai (diturunkan); ruangan kosong tampil "-" (diturunkan); paging Previous/nomor/Next dan teks "Showing x to y of N entries"; MK tanpa kelas menampilkan 'Tidak ada data' (pola CPL). Layout bersama: sidebar berlabel menu **"Kelola Kelas"**, tombol Log Out di dasar sidebar, header akun mengikuti F-3 (email dan role, avatar inisial, dropdown hanya Logout). Titik status berwarna di samping nama kelas, foto, dan "Administrator Utama / Super Admin" di Figma tidak dipakai. Data contoh Figma (nama dosen, 3 baris dengan "4 entries") hanya ilustrasi | [Figma: Kelola Data Kelas Mata Kuliah] [PRD Induk A9, F-3] [Jaymin: FK-2, FK-3, FK-6, FK-9] | Dropdown berisi semua MK; pencarian menyaring baris MK terpilih; tampilan sesuai Figma |
| KF-KLS-13 | **Form (Figma):** halaman terpisah dengan tautan "Kembali ke Daftar Kelas". Tambah: judul "Tambah Kelas Mata Kuliah", kartu MK (lencana kode dan nama MK), kartu "Formulir Buka Kelas Baru", placeholder "Contoh: Kelas A, Kelas B" untuk Nama Kelas, "-- Pilih salah satu dosen pengampu --" untuk dosen, "Contoh: Lab Kom A-201" untuk ruangan, "-- Pilih Hari --" untuk hari, tombol Batal dan Simpan. Edit: judul "Edit Data Kelas", kartu "Mata Kuliah Induk", kartu "Formulir Perubahan Data Kelas", isian terisi, tombol Batal dan **Simpan**. Tanda `*` pada semua isian wajib. **Jam Mulai dan Jam Selesai kosong** pada Tambah dan berformat 24 jam (08:00); "WIB" tidak disimpan. Contoh Figma yang melebihi 15 karakter diganti | [Figma: Tambah Kelas, Edit Kelas] [Jaymin: FK-1, FK-3, FK-4, FK-10] | Batal kembali ke daftar tanpa menyimpan; jam tidak terisi awalnya |
| KF-KLS-14 | **Dialog hapus (Figma):** ikon, judul "Konfirmasi Hapus Kelas", kalimat "Apakah Anda yakin ingin menghapus data kelas {nama_kls} (Mata Kuliah: {kode_mk} - {nama_mk})? Tindakan ini akan menghapus entri jadwal dan alokasi kelas secara permanen jika tidak memiliki relasi KRS.", kotak berisi Kode MK & Nama, Nama Kelas, Dosen Pengampu, dan Jadwal dengan tampilan "Senin, 08:00 - 10:30 WIB ({ruangan})" (tanpa kurung bila ruangan kosong, diturunkan), tombol Batal dan Hapus | [Figma: Konfirmasi Hapus Kelas] [Jaymin: teks dipakai, FK-6] | Dialog tampil sebelum proses hapus; Batal menutup dialog tanpa perubahan |
| KF-KLS-15 | **Aturan isian.** Nama Kelas: wajib, maksimal 15 karakter, **unik per MK** (dua MK berbeda boleh punya kelas bernama sama; tidak membedakan huruf besar kecil, spasi di awal dan akhir diabaikan; pada edit, kelas itu sendiri dikecualikan) [Jaymin: Revisi - 21, **asumsi sementara**, bisa berubah menjadi otomatis]. Ruangan: opsional, maksimal 15 karakter. Hari: wajib, dropdown Senin sampai Sabtu. Jam Mulai dan Jam Selesai: wajib, format 24 jam, `jam_selesai` harus lebih besar dari `jam_mulai` | [Jaymin: Revisi - 21, Revisi - 22 (FK-1)] [ERD: nama_kls VARCHAR(15), ruangan VARCHAR(15), hari VARCHAR(50), jam_mulai DATETIME, jam_selesai DATETIME] | Nama ganda pada MK yang sama ditolak; nama sama pada MK lain diterima; nama atau ruangan 16 karakter ditolak; Jam Selesai sama atau lebih kecil dari Jam Mulai ditolak |
| KF-KLS-16 | **Bentrok jadwal dosen.** Saat Tambah dan Edit, sistem menolak penyimpanan bila dosen pengampu yang dipilih sudah mengampu kelas lain (pada MK mana pun) pada **hari yang sama** dengan jam yang **beririsan**. Dua jam beririsan bila jam mulai satu kelas lebih kecil dari jam selesai kelas lain dan sebaliknya; jam berurutan langsung (selesai = mulai) **tidak** dianggap bentrok. Dosen yang sama pada MK yang sama di dua kelas dengan jam berbeda **diperbolehkan**. Ruangan tidak diperiksa. Dosen nonaktif tetap diperiksa. Pada Edit, penggantian dosen, hari, atau jam diperiksa terhadap jadwal kelas lain milik dosen yang dipilih | [Jaymin: Revisi - 21 (nomor 3 b)] [CD: Kelas.cekBentrokJadwal(id_dosen) pada CD V1-V4] [Diturunkan: definisi irisan dan teks pesan] | Dosen D, Senin 08:00-10:00 sudah ada; tambah Senin 09:00-11:00 untuk D ditolak. Senin 10:00-12:00 untuk D diterima. Senin 08:00-10:00 untuk dosen lain diterima. Selasa 08:00-10:00 untuk D diterima. Dosen D di dua kelas MK yang sama pada jam berbeda diterima |
| KF-KLS-17 | **Isian Dosen Pengampu:** dropdown, wajib. Opsi berisi semua dosen **termasuk yang nonaktif**, dosen nonaktif ditandai "(Nonaktif)". Format opsi: "Nama Dosen - NIP. {nip}" | [Jaymin: Revisi - 8, Revisi - 21] [Figma: Edit Kelas] [ERD: dosen, pengguna.is_active] | Dosen nonaktif dapat dipilih; dosen kosong ditolak |

## 4. Aturan bisnis
- Satu kelas milik tepat satu MK dan satu dosen pengampu; `kode_mk` tidak dapat diubah setelah kelas dibuat [ERD: kelas] [Jaymin: default MK terkunci].
- Nama kelas diisi manual Admin dan unik per MK. **Aturan ini sementara** dan dapat berubah menjadi otomatis [Jaymin: Revisi - 21].
- Dosen pengampu wajib; dosen nonaktif boleh dipilih; boleh diganti kapan saja [Jaymin: Revisi - 8, Revisi - 21].
- Bentrok hanya dihitung untuk dosen yang sama (hari sama dan jam beririsan). Satu dosen boleh mengampu satu MK di dua kelas pada jam berbeda [Jaymin: Revisi - 21].
- Tidak ada kuota kelas dan tidak ada status kelas; `cekKuota` tidak dipakai. KRS tidak dibatasi kuota [ERD: tanpa kuota] [Jaymin: Revisi - 22].
- Kelas boleh dibuat untuk MK yang belum punya CPMK atau asesmen; syarat total bobot asesmen 100 hanya mengunci Input Nilai, bukan pembukaan kelas [Jaymin: MA-01, default].
- Kelas yang sudah punya data KRS (`kuliah`) tidak dapat dihapus. **Teknik hapus kelas:** tanpa relasi permanen, ada relasi ditolak, bukan soft delete, karena soft delete kelas memerlukan `kelas.deleted_at` (perubahan ERD) [Jaymin: Revisi - 21, opsi b tidak dipilih].
- Hanya jam yang dipakai pada `jam_mulai` dan `jam_selesai` (kolom DATETIME); bagian tanggal tidak dipakai, tidak ditampilkan, dan tidak dibandingkan. Perbedaan tipe ERD (DATETIME) dan CD V6 (time) tidak diubah di PRD ini [ERD] [CD] [Diturunkan].
- `kelas.id_dosen` menentukan kelas yang diampu pada Input Nilai (fitur 10) dan kapan menu Input Nilai muncul bagi dosen (fitur 00) [Jaymin: Revisi - 4].
- Tidak ada semester, tahun ajaran, atau kuota pada tampilan [BD-01].
- Nama kolom database tetap `nama_kls` (CD memakai `nama_kelas`; ERD V8 menjadi acuan). Label tampilan "Nama Kelas".

## 5. Kebutuhan data
Tabel sesuai ERD Versi 8. Tidak ada kolom atau tabel baru.
- `kelas`: `id_kelas` INT PK · `kode_mk` VARCHAR(15) FK ke `matakuliah.kode_mk` · `id_dosen` INT FK ke `dosen.id_dosen` · `nama_kls` VARCHAR(15) · `ruangan` VARCHAR(15) · `hari` VARCHAR(50) · `jam_mulai` DATETIME · `jam_selesai` DATETIME. Tanpa `deleted_at`, tanpa kuota.
- Hanya dibaca: `matakuliah` (kode_mk, nama_mk, sks, id_dosen_kordinator), `dosen` (id_dosen, nip, nama_dosen), `pengguna.is_active`, `kuliah.id_kelas` (untuk pengecekan hapus).

Pola migration per fitur (K-9): fitur ini membuat tabel `kelas`. Pemeriksaan hapus KF-KLS-09 ke `kuliah` ditunda sampai fitur 09; selama `kuliah` belum ada, belum ada kelas yang dipakai sehingga hapus bersifat permanen, dan tidak boleh timbul galat karena tabel tidak ada. Pengecekan wajib ditambahkan dan diuji saat fitur 09 selesai.

Saat fitur 08 selesai, tambahkan dan uji: (a) pengecekan hapus Dosen terhadap `kelas.id_dosen` (fitur 02); (b) pemeriksaan ke `kelas` pada hapus MK (KF-MK-10, fitur 05); lalu hapus catatannya di `tasks.md`. Pemeriksaan hapus Mahasiswa ke `kuliah` tetap menunggu fitur 09.

## 6. Validasi dan pesan (teks default "diturunkan" kecuali disebut lain)
| Situasi | Pesan |
|---|---|
| Tambah berhasil | 'Data berhasil disimpan' [AD: Kelola Kelas 12] |
| Ubah berhasil | 'Data berhasil diperbarui' [AD: Kelola Kelas 22] |
| Hapus berhasil | 'Data berhasil dihapus' [AD: Kelola Kelas 28] |
| Isian wajib kosong | 'Data tidak boleh kosong' [AD: Kelola Kelas 23] |
| Nama kelas ganda pada MK yang sama | 'Nama kelas sudah digunakan pada mata kuliah ini.' (diturunkan) |
| Nama kelas atau ruangan lebih dari 15 karakter | 'Maksimal 15 karakter.' (diturunkan) |
| Jam selesai tidak lebih besar dari jam mulai | 'Jam selesai harus lebih besar dari jam mulai.' (diturunkan) |
| Bentrok jadwal dosen | 'Dosen sudah mengampu kelas lain pada hari dan jam yang beririsan.' (diturunkan; tampil pada isian dosen pengampu) |
| Hapus ditolak karena sudah ada KRS | 'Kelas tidak dapat dihapus karena sudah memiliki data KRS.' (diturunkan; tampil sebagai alert di daftar) |

## 7. Perilaku saat gagal
Validasi tambah yang gagal menampilkan pesan dan tetap di form tambah tanpa menyimpan [AD: Kelola Kelas 15]. Validasi ubah yang gagal kembali ke form edit [AD: Kelola Kelas 23]. Penolakan hapus tidak mengubah data dan mengembalikan Admin ke daftar dengan alert.

## 8. Di luar cakupan
Peserta kelas dan KRS (fitur 09; method `tambahMahasiswa` dan `hapusMahasiswaDariKelas` pada CD tidak dikerjakan di modul ini), kuota kelas, status kelas, pemeriksaan bentrok ruangan, tahun ajaran dan semester, soft delete kelas, nama kelas otomatis (sementara belum), Input Nilai (fitur 10), label dan struktur menu sidebar per role (diatur di tabel menu E3a), Login/Logout (fitur 00).

## 9. Keselarasan APTIKOM dan dampak artefak
- **APTIKOM:** administrasi data kelas tidak ditemukan di potongan pedoman (di luar cakupan). Tidak ada penyimpangan.
- **UC:** tidak berubah. **ERD:** tidak berubah. Proporsi kumulatif tetap UC 0% / ERD ≈45,5% (perkiraan).
- **Antrean pembaruan AD/CD (tertunda):** AD Kelola Kelas: validasi nama unik per MK, hari dan jam wajib, jam selesai > jam mulai, validasi bentrok dosen di Tambah dan Edit, dosen pengampu wajib dan dosen nonaktif boleh dipilih, MK belum dipilih (daftar kosong dan Tambah nonaktif), percabangan hapus (punya KRS ditolak, selain itu permanen). CD Kelas: `nama_kelas` disamakan dengan `nama_kls`, `cekBentrokJadwal` dikembalikan dengan parameter dosen, hari, jam mulai, jam selesai, dan kelas yang dikecualikan, `cekKuota` tetap tidak ada.

## 10. PERLU DIISI Jaymin
Tidak ada yang menghalangi. Catatan non-blokir:
- Aturan nama kelas manual dan unik per MK bersifat sementara (Revisi - 21); bila berubah menjadi otomatis, KF-KLS-15 dan pesannya perlu direvisi.
- Dua turunan Claude belum dikonfirmasi eksplisit dan berlaku sebagai default: jam berurutan tidak bentrok, dan teks pesan bentrok jadwal.
- Label menu "Kelola Kelas" perlu masuk ke tabel menu per role (E3a).
- Pembaruan setelah fitur 08 selesai: pengecekan hapus Dosen dan hapus MK ke `kelas` (bagian 5), serta penyesuaian PRD fitur 05 bila ingin mencantumkan bahwa pemeriksaan `kelas` sudah aktif.