# PRD Perubahan: Peserta Kelas (Import Excel) dan Kelola Mahasiswa

- **Versi:** draf 0.1 · **Tanggal:** 2026-12-16
- **Dasar:** UC V5 + Revisi - 24 dan 25 (nomor usulan) · ERD V9 + `mahasiswa.id_pengguna` nullable
- **Induk:** baca dulu `PRD-addendum-induk.md`
- **Memperbarui:** PRD 09 Kelola Peserta Kelas (v0.5) dan PRD 01 Kelola Mahasiswa. Semua aturan di PRD tersebut tetap berlaku kecuali yang diubah di sini. PRD tersebut tidak tersedia saat dokumen ini ditulis.
- **Nomor kebutuhan:** KF-PESERTA-20 s.d. 28 dan KF-MHS-20 s.d. 24 (PERLU DIISI DELBY: pastikan nomor 20+ belum terpakai di PRD 09 dan 01).

## A. Import peserta kelas dari Excel

### A1. Tujuan dan aktor
Dosen Pengampu menambah banyak peserta ke kelasnya dari file Excel berisi NIM dan nama, tanpa mengetik satu per satu. [Revisi - 24, catatan bimbingan 2] Aktor dan hak akses sama dengan fitur yang ada: hanya dosen dengan `kelas.id_dosen` = dosen login; Admin dan Mahasiswa ditolak di server. [UC: Kelola Peserta Kelas][Revisi - 6]

### A2. Aturan yang sudah ada dan tetap berlaku
Semester format `TTTT/TTTT Ganjil|Genap`, tahun akhir = awal + 1, tahun awal tahun server ± 1 [Revisi - 7]; satu mahasiswa hanya di satu kelas aktif per MK [Revisi - 6]; status `submitted` atau `dibatalkan`, daftar ulang mengaktifkan baris lama dan memperbarui semester [Revisi - 6 butir 7]. Input manual lewat textbox **tidak berubah**: NIM yang belum terdaftar tetap ditolak.

### A3. Format file (asumsi sementara; PERLU DIISI DELBY: contoh file dari dosen belum diterima)
- `.xlsx`, data dibaca dari sheet pertama.
- Baris pertama adalah header dengan kolom `NIM` dan `Nama` (tanpa membedakan huruf besar kecil, spasi di tepi diabaikan). Posisi kolom bebas. Kolom lain diabaikan.
- Baris kosong dilewati. Nomor baris pada pesan kesalahan adalah nomor baris di Excel.
- NIM dibaca sebagai teks. Sel angka dibaca apa adanya sebagai bilangan bulat; sel dengan notasi ilmiah atau desimal ditolak sebagai baris bermasalah.
- Batas ukuran file: PERLU DIISI DELBY (default sementara 2 MB). Tombol "Unduh template": PERLU DIISI DELBY (default sementara tidak ada).
- Bila aturan baca berubah setelah contoh file diterima, yang berubah hanya bagian ini.

### A4. Kebutuhan fungsional
**KF-PESERTA-20 Titik masuk.** Halaman Tambah Peserta punya dua cara: "Ketik NIM" (yang ada) dan "Unggah Excel". Isian semester tetap diisi di form dengan validasi A2 dan berlaku untuk seluruh baris. [Revisi - 24]
- Penerimaan: tanpa semester valid atau tanpa file, tombol proses menolak dengan pesan.

**KF-PESERTA-21 Membaca file.** Sistem membaca file sesuai A3. Header tidak ditemukan atau file bukan .xlsx yang valid: proses berhenti dengan pesan. Tidak ada data yang tersimpan pada tahap ini. [Revisi - 24]

**KF-PESERTA-22 Validasi per baris.** Setiap baris harus: NIM berisi angka saja, 12 sampai 50 digit [aturan NIM yang ada]; nama terisi dan maksimal 100 karakter. Pelanggaran dilaporkan dengan nomor baris Excel dan membatalkan seluruh proses (satu masalah menggagalkan semua). [Revisi - 6 butir 5]

**KF-PESERTA-23 Pratinjau terkelompok.** Sebelum simpan, tampil pratinjau dengan kelompok berikut. [Revisi - 24, 25]
| Kelompok | Kondisi | Isi tabel |
|---|---|---|
| Sudah terdaftar | NIM ada di tabel `mahasiswa`, belum menjadi peserta aktif kelas ini | NIM, nama di Excel, nama di sistem |
| Akan dibuat baru | NIM tidak ada di `mahasiswa` | NIM, nama di Excel |
| Akan diaktifkan kembali | NIM sudah punya baris `kuliah` `dibatalkan` di kelas ini | NIM, nama di sistem |
| Sudah menjadi peserta | NIM sudah `submitted` di kelas ini (semester berapa pun) | NIM, nama di sistem; dilewati, bukan kesalahan |
- Nama di Excel berbeda dari nama di sistem (setelah trim, huruf kecil, spasi ganda dirapikan): baris diberi tanda ⚠️ "Nama berbeda". Data tidak ditimpa.
- Penerimaan: file berisi 1 NIM lama, 1 baru, 1 yang sudah di kelas menampilkan satu baris di tiga kelompok yang sesuai.

**KF-PESERTA-24 Peringatan nama sama.** Untuk baris "Akan dibuat baru", bila nama (setelah normalisasi) sama dengan mahasiswa lain di sistem, tampil ⚠️ "Nama sama dengan NIM {nim}. Periksa kembali." Hanya peringatan; tidak menolak dan tidak mengubah hasil simpan (nama kembar sah). [Revisi - 25, keputusan 2026-12-15]

**KF-PESERTA-25 Penyebab batal semua.** Pratinjau tidak dapat disimpan dan menampilkan penyebabnya bila ada baris: NIM ganda di dalam file; mahasiswa yang punya akun **nonaktif** (`pengguna.is_active` = false); sudah peserta aktif di kelas lain pada MK yang sama. Mahasiswa tanpa akun (`id_pengguna` NULL) **bukan** nonaktif dan diperbolehkan. [Revisi - 6 butir 5][Revisi - 25]
- Penerimaan: satu baris bermasalah membuat tombol Simpan tidak tersedia, dan pesan menyebut NIM serta alasannya.

**KF-PESERTA-26 Informasi "tidak ada di file".** Di bawah pratinjau, tampilkan daftar peserta aktif kelas ini yang tidak ada di file, hanya sebagai informasi. Tidak ada yang dihapus. [Revisi - 24, keputusan 2026-12-15]

**KF-PESERTA-27 Simpan.** Tombol Simpan menjalankan, dalam satu transaksi: validasi ulang **seluruh** aturan KF-PESERTA-22 dan 25 terhadap kondisi database saat itu; membuat baris `mahasiswa` untuk kelompok "Akan dibuat baru" (`nim`, `nama_mhs`, `id_pengguna` NULL); membuat baris `kuliah` (`id_kelas`, `id_mhs`, `semester`, `status_krs` = `submitted`) untuk kelompok "Sudah terdaftar" dan "Akan dibuat baru"; mengaktifkan kembali baris `dibatalkan` (`status_krs` = `submitted`, semester diperbarui). Kelompok "Sudah menjadi peserta" dilewati. Gagal di tengah: tidak ada perubahan sama sekali. [Revisi - 25][Revisi - 6]
- Keamanan: data pratinjau tidak boleh dapat dimanipulasi dari klien; hasil simpan harus sama dengan yang dihitung server dari file, bukan dari nilai yang dikirim browser.
- Nama dari Excel tidak pernah menimpa `nama_mhs` mahasiswa yang sudah ada.
- Penerimaan: dua dosen mengimpor NIM baru yang sama bersamaan menghasilkan satu baris `mahasiswa` saja dan tidak ada galat tidak tertangani (indeks unik `nim` tetap dijaga).

**KF-PESERTA-28 Pesan hasil.** Setelah berhasil, kembali ke daftar peserta kelas dengan ringkasan jumlah: ditambahkan, mahasiswa baru dibuat, diaktifkan kembali, dilewati. (Usulan teks; PERLU DIISI DELBY.) Upload ulang file yang sama dengan sebagian baris baru **berhasil** menambahkan yang baru dan melewati yang lama. [Revisi - 24, keputusan 2026-12-15]

### A5. Keterbatasan yang dicatat
Sistem tidak dapat memverifikasi kebenaran NIM yang belum terdaftar (integrasi sistem akademik di luar cakupan). Halaman import menampilkan petunjuk: "Gunakan file dari bagian akademik, jangan mengetik ulang NIM." (usulan teks)

## B. Kelola Mahasiswa: mahasiswa tanpa akun

**KF-MHS-20 Data dan null-safety.** `mahasiswa.id_pengguna` boleh NULL lewat migration baru yang aman untuk data yang ada. Semua kode, query, dan tampilan yang memakai relasi ke `pengguna` harus menangani NULL (tanpa join yang menghilangkan baris). Catat daftar tempat yang diubah di laporan pekerjaan. [Revisi - 25] [ERD: Mahasiswa]

**KF-MHS-21 Tampilan daftar.** Mahasiswa tanpa akun: kolom Email "-" dan Status Akun badge "Belum ada akun" (bukan "Nonaktif"). Pencarian NIM dan nama tetap bekerja. [Revisi - 25]

**KF-MHS-22 Edit mahasiswa tanpa akun.** Email boleh dikosongkan; nama dan NIM tetap divalidasi seperti sekarang (NIM angka, 12-50 digit, unik). Bila email diisi (format valid, maksimal 50 karakter, belum dipakai sebagai `username`), sistem dalam satu transaksi membuat akun (`username` = email, `password` = hash NIM, `role` = mahasiswa, `is_active` = true) dan mengisi `id_pengguna`. Mahasiswa yang sudah punya akun mengikuti aturan lama (email wajib; ubah email mengubah `username`; password tidak berubah). Tambah Mahasiswa manual tidak berubah (email wajib). [Revisi - 25 butir 4]

**KF-MHS-23 Hapus mahasiswa tanpa akun.** Bila punya baris `kuliah` berstatus apa pun: ditolak (tidak ada akun untuk dinonaktifkan). Teks usulan: "Mahasiswa tidak dapat dihapus karena memiliki riwayat kelas." Bila tidak punya: hapus permanen. Mahasiswa dengan akun mengikuti aturan lama. Dialog hapus menyesuaikan teks agar tidak menyebut akun untuk mahasiswa tanpa akun. [Revisi - 25 butir 5]

**KF-MHS-24 Rekap tidak boleh menghilangkan mahasiswa tanpa akun.** Rapor, rekap kelas, dan rekap angkatan membaca mahasiswa dari `mahasiswa` dan `kuliah`, bukan dari `pengguna`. Mahasiswa tanpa akun belum bisa login, sehingga belum bisa mengakses Rapor OBE atau PDF. [Revisi - 25]
- Penerimaan: mahasiswa tanpa akun yang sudah dinilai tampil di rekap kelas.

## C. Kebutuhan data
- Perubahan: `mahasiswa.id_pengguna` nullable (indeks unik dan foreign key tetap).
- Tabel yang ditulis import: `mahasiswa`, `kuliah`. Tidak ada tabel baru. Tidak membuat baris `pengguna` saat import.
- Pembuatan akun hanya di KF-MHS-22.

## D. Perilaku saat gagal
Pembacaan file gagal, validasi gagal, atau transaksi gagal: tidak ada perubahan data, dan pesan menyebut penyebab dan nomor baris atau NIM bila relevan. Detail teknis (stack trace) tidak ditampilkan.

## E. Di luar cakupan
Membuat akun otomatis saat import, mengimpor email, kolom selain NIM dan nama, import oleh Admin, import ke beberapa kelas sekaligus, penghapusan massal peserta, verifikasi NIM ke sumber resmi.

## F. Pertanyaan terbuka (PERLU DIISI DELBY)
1. Contoh file Excel dari dosen (A3).
2. Batas ukuran file dan tombol template (A3).
3. Semua teks pesan berlabel usulan.
4. Nomor kebutuhan 20+ belum terpakai.
5. Library Excel: lihat addendum bagian 7.