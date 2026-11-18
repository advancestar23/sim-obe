## PRD Modul — Kelola Mahasiswa

### 1. Tujuan
Admin mengelola data mahasiswa beserta akun login-nya (tambah, ubah, hapus, lihat) [UC: docs/usecase/01-kelola-mahasiswa.md].

### 2. Aktor dan hak akses
Admin saja [UC: docs/usecase/01-kelola-mahasiswa.md].

### 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-MHS-01 | Admin dapat melihat daftar mahasiswa | [AD: Kelola Mahasiswa 3] [CD: Mahasiswa.getAllMahasiswa()] | Jika Admin membuka menu, daftar semua mahasiswa tampil. Kolom, pencarian, paging: KF-MHS-14 |
| KF-MHS-02 | Admin dapat membuka form tambah dengan isian nama, NIM, email | [AD: Kelola Mahasiswa 5-7] | Form menampilkan 3 isian tersebut |
| KF-MHS-03 | Validasi tambah: semua isian wajib terisi; NIM unik; email unik. Jika gagal, tampil pesan error dan **tidak ada data tersimpan** | [AD: Kelola Mahasiswa 8, 14] | Jika NIM atau email sudah ada, atau ada isian kosong, maka pesan error tampil dan tabel `mahasiswa` dan `pengguna` tidak berubah |
| KF-MHS-04 | Jika valid, sistem membuat akun otomatis: `username` = email, `password` = NIM, `role` = mahasiswa | [AD: Kelola Mahasiswa 9] [ERD: pengguna] | Setelah simpan, ada 1 baris `pengguna` dengan nilai tersebut; `is_Active` = true |
| KF-MHS-05 | Sistem menyimpan data ke `mahasiswa` (dengan `id_pengguna` akun baru) dan `pengguna`. Kedua penyimpanan berhasil bersama atau gagal bersama | [AD: Kelola Mahasiswa 10] [ERD: mahasiswa, pengguna] | Jika salah satu gagal, tidak ada baris yatim di tabel mana pun |
| KF-MHS-06 | Setelah simpan, tampil pesan 'Data berhasil disimpan' dan daftar terbaru | [AD: Kelola Mahasiswa 11-12] | Data baru muncul di daftar |
| KF-MHS-07 | Admin dapat mengubah nama, NIM, email dari form edit yang terisi data lama | [AD: Kelola Mahasiswa 16-18] | Form terisi nilai saat ini |
| KF-MHS-08 | Validasi ubah: isian tidak boleh kosong; email unik jika email diubah; NIM unik. Gagal → satu pesan gabungan (K-5) | [AD: Kelola Mahasiswa 19, 23] [Jaymin: K-5] | Data tidak berubah saat validasi gagal |
| KF-MHS-09 | Jika email berubah, `pengguna.username` dan data mahasiswa ikut diperbarui; jika tidak, hanya data mahasiswa. Password **tidak** diubah oleh proses edit | [AD:Kelola Mahasiswa 20-22] | Setelah email diubah, login memakai email baru (verifikasi penuh setelah KT-01 diputuskan) |
| KF-MHS-10 | Admin dapat memilih hapus pada satu baris; tampil konfirmasi. Pilih Tidak → kembali ke daftar tanpa perubahan | [AD: Kelola Mahasiswa 24-25, 34] | Tidak ada perubahan data bila batal |
| KF-MHS-11 | Setelah konfirmasi Ya, sistem cek apakah mahasiswa punya data terkait (Nilai/KRS). Jika ya: **tidak dihapus**; akun dinonaktifkan; tampil pesan 'data tidak bisa dihapus karena memiliki riwayat data, akun telah dinonaktifkan' | [AD: Kelola Mahasiswa 27-30] [ERD: kuliah.id_mhs] | Baris `mahasiswa` dan `kuliah` tetap ada; `pengguna.is_Active` = false |
| KF-MHS-12 | Jika tidak punya data terkait: hapus baris `mahasiswa`, lalu baris `pengguna`-nya; tampil 'Data berhasil dihapus permanen' | [AD: Kelola Mahasiswa 31-33] | Kedua baris hilang; daftar terbaru tampil |
| KF-MHS-13 | Hanya Admin yang dapat mengakses modul ini | [UC] | Pengguna non-admin ditolak |
| KF-MHS-14 | **Daftar (Figma):** judul "Kelola Data Mahasiswa"; tombol "Tambah Mahasiswa"; pilihan "Show N entries" (default 10); pencarian "Cari NIM atau Nama..."; kolom NIM, Nama Mahasiswa, Email Kampus (= `pengguna.username`), Status Akun (badge Aktif/Nonaktif dari `pengguna.is_Active`), Aksi (ubah, hapus); kolom NIM, Nama, Email dapat diurutkan; paging Previous/nomor/Next dan teks "Showing x to y of N entries". Mahasiswa nonaktif **tetap tampil dengan penanda status** | [Figma: Kelola Data Mahasiswa] [Jaymin: P-MHS-2, K-6] | Mahasiswa nonaktif muncul di daftar dengan badge Nonaktif; pencarian menyaring NIM atau nama |
| KF-MHS-15 | **Form (Figma):** halaman terpisah dengan tautan "Kembali ke Daftar Mahasiswa". Tambah: judul "Tambah Data Mahasiswa", isian Nama Lengkap Mahasiswa, Nomor Induk Mahasiswa (NIM), Alamat Email Mahasiswa; tombol Batal dan Simpan. Edit: judul "Edit Data Mahasiswa", isian sama terisi data lama; tombol Batal dan Simpan Perubahan. NIM: validasi wajib terisi, unik, maksimal 50 karakter (F-5) | [Figma: Tambah/Edit Data Mahasiswa] | Batal kembali ke daftar tanpa menyimpan |
| KF-MHS-16 | **Dialog hapus (Figma):** "Konfirmasi Hapus Mahasiswa" menampilkan NIM, Nama Mahasiswa, Status Riwayat (jumlah KRS), dan catatan sistem tentang penonaktifan akun (soft delete); tombol Batal dan Hapus. Tanpa baris Program Studi (F-1). Teks jumlah KRS: "Terdaftar pada N KRS" (semua semester, F-6) | [Figma: Konfirmasi Hapus Mahasiswa] | Dialog tampil sebelum proses hapus; Batal menutup dialog tanpa perubahan |

### 4. Aturan bisnis
- Data terkait = ada baris `kuliah` untuk `id_mhs` (nilai di `nilai_sub_cpmk` selalu lewat `kuliah`) [ERD]. Semua baris `kuliah` dihitung, apa pun `status_krs` [Jaymin: P-MHS-1].
- Mahasiswa dinonaktifkan dapat diaktifkan kembali lewat Kelola Pengguna [AD: Kelola Pengguna 22-26].

### 5. Data
Tabel `mahasiswa` dan `pengguna` sesuai A4. Panjang maksimal mengikuti ERD: `nama_mhs` 100, `nim` 50, `username` 50, sehingga email maksimal 50 karakter (K-1). Format email: format email standar (aturan validasi email bawaan Laravel); default diturunkan, lihat A9.

### 6. Perilaku saat gagal
Validasi tambah maupun ubah yang gagal menampilkan satu pesan gabungan yang mencakup isian kosong, email sudah dipakai, dan NIM sudah dipakai (K-5). Teks mengacu ke AD ('data tidak boleh kosong / email sudah digunakan') dengan tambahan NIM; perluasan ini diturunkan dari K-5.

### 7. Di luar cakupan
Impor massal, reset password dari modul ini (ada di Kelola Pengguna), pengisian KRS/nilai, Login/Logout.

### 8. PERLU DIISI khusus modul
Tidak ada pertanyaan khusus modul. Tidak ada.