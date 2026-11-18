## PRD Modul — Kelola Pengguna

### 1. Tujuan
Admin mengelola akun login: melihat semua akun, menambah akun admin, mengubah/reset password, mengaktifkan atau menonaktifkan akun [UC: docs/usecase/03-kelola-pengguna.md] [AD: Kelola Pengguna].

### 2. Aktor dan hak akses
Admin saja [UC: docs/usecase/03-kelola-pengguna.md].

### 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-PGN-01 | Admin dapat melihat daftar akun semua role (mahasiswa, dosen, admin) | [AD: Kelola Pengguna 3] [CD: Pengguna.getAllPengguna()] | Semua baris `pengguna` tampil dengan role-nya. Kolom, tab, pencarian, paging: KF-PGN-10 |
| KF-PGN-02 | Admin dapat menambah akun admin lewat form: email (username) dan password minimal 8 karakter, diketik admin (tanpa field nama, K-3) | [AD: Kelola Pengguna 5-7] [Jaymin: K-3, P-PGN-3] [Figma: Tambah Akun Admin] | `role` otomatis admin; tidak ada pilihan role lain; password kurang dari 8 karakter ditolak |
| KF-PGN-03 | Validasi tambah: isian valid dan email unik. Gagal → pesan error, tidak ada data tersimpan | [AD: Kelola Pengguna8, 13] | Email duplikat/kosong ditolak |
| KF-PGN-04 | Jika valid, simpan ke `pengguna`; pesan 'Akun admin berhasil dibuat'; daftar terbaru tampil | [AD: Kelola Pengguna 9-11] [CD: Pengguna.registrasi(data)] | Akun baru tampil di daftar |
| KF-PGN-05 | Admin dapat mengubah username (email) akun **semua role** dan/atau mengganti password lewat form "Edit & Reset Password". Email harus unik dan maksimal 50 karakter. Kata sandi baru opsional: kosong = tidak diubah; jika diisi, minimal 8 karakter, diketik admin. Karena email hanya tersimpan sebagai `pengguna.username` (K-1), tidak ada data dosen/mahasiswa yang perlu diselaraskan | [AD: Kelola Pengguna 15-17] [CD: Pengguna.updateAkun(id_pengguna)] [Jaymin: P-PGN-1 B, P-PGN-3 A] [Figma: Edit & Reset Password] | Setelah email diubah, login memakai email baru; "EMAIL KAMPUS" di daftar dosen/mahasiswa ikut berubah |
| KF-PGN-06 | Validasi ubah: tidak boleh kosong; gagal → 'Data tidak boleh kosong'. Berhasil → 'Akun berhasil diperbarui' dan daftar terbaru | [AD: Kelola Pengguna 18-21] | Data tidak berubah saat gagal |
| KF-PGN-07 | Admin dapat mengaktifkan/menonaktifkan akun; tampil konfirmasi; Ya → ubah `is_Active`, pesan 'Status akun berhasil diubah'; Tidak → kembali ke daftar | [AD: Kelola Pengguna 22-27] [CD: Pengguna.nonaktifkanAkun(id_pengguna)] [ERD: pengguna.is_Active] | Status berubah hanya setelah konfirmasi Ya. Tanpa pembatasan: admin boleh menonaktifkan akunnya sendiri atau admin terakhir [Jaymin: P-PGN-2 C] |
| KF-PGN-08 | Tidak ada fungsi hapus akun di menu ini | [AD: Kelola Pengguna, tidak ada alur hapus] | Tidak ada tombol hapus |
| KF-PGN-09 | Hanya Admin yang dapat mengakses | [UC] | Non-admin ditolak |
| KF-PGN-10 | **Daftar (Figma):** judul "Kelola Data Pengguna"; tombol "Tambah Akun Admin"; tab filter Semua, Admin, Dosen, Mahasiswa beserta jumlah; pilihan "Show N entries" (default 10); pencarian "Cari username, email..."; kolom Username (Email) dengan sub-baris (dosen: NIP, mahasiswa: NIM, dari join ke `dosen`/`mahasiswa`; admin: tanpa sub-baris, F-2), Role (badge), Status (badge Aktif/Nonaktif), Aksi (ubah dan toggle aktif/nonaktif); kolom Username, Role, Status dapat diurutkan; paging | [Figma: Kelola Data Pengguna] [Jaymin: K-6] | Tab menyaring per role dan jumlah sesuai data |
| KF-PGN-11 | **Form (Figma):** Tambah Akun Admin: judul "Tambah Akun Admin", isian Email Pengguna (Username) dan Kata Sandi (Password) dengan tombol tampil/sembunyi; Batal dan Simpan. Edit & Reset Password: lencana Status Akun dan Role, info akun (nama dan NIP/NIM untuk dosen/mahasiswa; untuk admin: email dan role saja, tanpa nama, F-3), isian Username/Email, Kata Sandi Baru (opsional); Batal dan Simpan | [Figma: Tambah Akun Admin, Edit & Reset Password] | Tautan "Kembali ke Daftar Pengguna" tersedia |
| KF-PGN-12 | **Dialog status (Figma):** "Konfirmasi Perubahan Status Akun" menampilkan username/email, peran, perubahan status (Aktif → Nonaktif), dan peringatan bahwa akun nonaktif tidak dapat login hingga diaktifkan kembali oleh Administrator; tombol Batal dan Nonaktifkan Akun. Varian "Aktifkan": lihat A9. Baris "Nama Pengguna" hanya untuk dosen/mahasiswa (F-3) | [Figma: Konfirmasi Perubahan Status Akun] | Dialog tampil sebelum status berubah |

### 4. Aturan bisnis
- Akun dosen/mahasiswa dibuat lewat modul masing-masing, bukan dari sini [AD: Kelola Mahasiswa/Dosen 9].
- Akun nonaktif akibat soft delete dapat diaktifkan kembali di sini (KF-PGN-07). Akun nonaktif ditolak login (KF-AUTH-02, KF-AUTH-12) dan sesi yang sedang berjalan berakhir (KF-AUTH-10).

### 5. Data
Tabel `pengguna` sesuai A4. Panjang: `username` 50 (K-1), `password` 255 (K-7); tidak ada kolom nama.

### 6. Di luar cakupan
Hapus akun, tambah akun dosen/mahasiswa, ganti password oleh pemilik akun sendiri, Login/Logout.

### 7. PERLU DIISI khusus modul
Tidak ada pertanyaan khusus modul. Tidak ada.
