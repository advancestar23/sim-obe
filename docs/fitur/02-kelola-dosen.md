## PRD Modul — Kelola Dosen

### 1. Tujuan
Admin mengelola data dosen beserta akun login-nya (tambah, ubah, hapus, lihat) [UC: docs/usecase/02-kelola-dosen.md].

### 2. Aktor dan hak akses
Admin saja [UC: docs/usecase/02-kelola-dosen.md].

### 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-DSN-01 | Admin dapat melihat daftar dosen | [AD: Kelola Dosen 3] [CD: Dosen.getAllDosen()] | Daftar semua dosen tampil. Kolom, pencarian, paging: KF-DSN-14 |
| KF-DSN-02 | Form tambah berisi nama, NIP, email | [AD: Kelola Dosen 5-7] | Form menampilkan 3 isian |
| KF-DSN-03 | Validasi tambah: semua isian wajib; NIP unik; email unik. Gagal → pesan error, tidak ada data tersimpan | [AD: Kelola Dosen 8, 14] | Duplikat atau kosong → ditolak, tabel tidak berubah |
| KF-DSN-04 | Jika valid, buat akun otomatis: `username` = email, `password` = NIP, `role` = dosen | [AD: Kelola Dosen 9] | 1 baris `pengguna` baru dengan nilai tersebut; `is_Active` = true |
| KF-DSN-05 | Simpan ke `dosen` (dengan `id_pengguna`) dan `pengguna` secara atomik | [AD: Kelola Dosen 10] [ERD] | Tidak ada baris yatim |
| KF-DSN-06 | Pesan 'Data berhasil disimpan' + daftar terbaru | [AD: Kelola Dosen 11-12] | Data baru tampil |
| KF-DSN-07 | Form edit terisi nama, NIP, email | [AD: Kelola Dosen 16-18] | Form terisi nilai saat ini |
| KF-DSN-08 | Validasi ubah: tidak boleh kosong; email unik jika diubah; NIP unik. Gagal → satu pesan gabungan (K-5) | [AD: Kelola Dosen 19, 23] [Jaymin: K-5] | Data tidak berubah saat gagal |
| KF-DSN-09 | Email berubah → update `pengguna.username` dan `dosen`; tidak berubah → hanya `dosen`. Password tidak diubah | [AD: Kelola Dosen 20-22] | Sesuai kriteria |
| KF-DSN-10 | Hapus: konfirmasi; Tidak → kembali ke daftar | [AD: Kelola Dosen 24-25, 34] | Tidak ada perubahan bila batal |
| KF-DSN-11 | Cek data terkait. Jika ada: tidak dihapus; akun dinonaktifkan; pesan 'data tidak bisa dihapus karena memiliki riwayat tugas, akun telah dinonaktifkan' | [AD: Kelola Dosen 27-30] [ERD: kelas.id_dosen, matakuliah.id_dosen_koordinator] | Baris dosen tetap; `pengguna.is_Active` = false |
| KF-DSN-12 | Jika tidak ada data terkait: hapus `dosen` lalu `pengguna`-nya; pesan 'Data berhasil dihapus permanen' | [AD: Kelola Dosen 31-33] | Kedua baris hilang |
| KF-DSN-13 | Hanya Admin yang dapat mengakses | [UC] | Non-admin ditolak |
| KF-DSN-14 | **Daftar (Figma):** judul "Kelola Data Dosen"; tombol "Tambah Dosen"; pilihan "Show N entries" (default 10); pencarian "Cari NIP atau Nama Dosen..." (label NIDN di Figma diganti NIP, F-4); kolom NIP, Nama Dosen, Email Kampus (= `pengguna.username`), Status Akun (badge Aktif/Nonaktif dari `pengguna.is_Active`), Aksi (ubah, hapus); kolom NIP, Nama, Email dapat diurutkan; paging Previous/nomor/Next dan teks "Showing x to y of N entries" | [Figma: Kelola Data Dosen] [Jaymin: K-2, K-6] | Dosen nonaktif tetap tampil dengan badge Nonaktif |
| KF-DSN-15 | **Form (Figma):** halaman terpisah dengan tautan "Kembali ke Daftar Dosen". Tambah: judul "Tambah Data Dosen", isian Nama Lengkap Dosen, Nomor Induk Pegawai (NIP), Alamat Email Dosen; tombol Batal dan Simpan. Edit: judul "Edit Data Dosen", isian sama terisi data lama; tombol Batal dan Simpan. NIP (kolom `nidn`): validasi wajib terisi, unik, maksimal 15 karakter (F-5) | [Figma: Tambah/Edit Data Dosen] | Batal kembali ke daftar tanpa menyimpan |
| KF-DSN-16 | **Dialog hapus (Figma):** "Konfirmasi Hapus Dosen" menampilkan NIP, Nama Dosen, Status Riwayat (koordinator MK dan jumlah kelas yang diampu, dari `matakuliah.id_dosen_koordinator` dan `kelas.id_dosen`), dan catatan sistem tentang penonaktifan akun (soft delete); tombol Batal dan Hapus. Tanpa baris Program Studi (F-1). Teks catatan hanya menyebut koordinator MK dan pengampu kelas (F-6) | [Figma: Konfirmasi Hapus Dosen] [Jaymin: P-DSN-1] | Dialog tampil sebelum proses hapus; Batal menutup dialog tanpa perubahan |

### 4. Aturan bisnis
- AD menyebut data terkait "pengampu/koordinator/nilai/CPMK". Di ERD hanya dua FK langsung ke `dosen`: `kelas.id_dosen` (pengampu) dan `matakuliah.id_dosen_koordinator`; nilai dan CPMK terhubung tidak langsung lewat keduanya. Cukup dua FK langsung tersebut [Jaymin: P-DSN-1].
- Dosen nonaktif boleh dipilih sebagai koordinator/pengampu baru [Jaymin: P-DSN-2]; berlaku di Kelola Mata Kuliah dan Kelola Kelas.

### 5. Data
Tabel `dosen` dan `pengguna` sesuai A4. Panjang maksimal: `nidn` VARCHAR(15) (label UI NIP), `nama_dosen` 100, `username` 50 (email maks. 50 karakter, K-1).

### 6. Di luar cakupan
Penentuan koordinator MK (Kelola Mata Kuliah), penugasan pengampu (Kelola Kelas), Login/Logout.

### 7. PERLU DIISI khusus modul
Tidak ada pertanyaan khusus modul. Tidak ada.
