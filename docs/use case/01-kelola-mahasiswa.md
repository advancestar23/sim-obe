# UC-01 Kelola Mahasiswa

- **Aktor:** Admin
- **Deskripsi:** Use case ini memungkinkan Admin mengelola data mahasiswa (tambah, edit, hapus). Penambahan data baru secara otomatis membuat akun pengguna (username = Email, password = NIM).
- **Pre-condition:** Admin telah login ke sistem.
- **Post-condition:** Data mahasiswa tersimpan/diperbarui/terhapus (permanen atau nonaktif) sesuai kondisi data terkait.

## Alur utama
1. Admin memilih menu kelola Mahasiswa
2. Sistem menampilkan daftar mahasiswa
3. Admin memilih aksi (Tambah/Edit/Hapus)
4. Untuk Tambah sistem memvalidasi NIM dan Email unik, lalu membuat akun pengguna otomatis.
5. Untuk Edit jika Email diubah, sistem memperbarui username akun mengikuti Email baru.
6. Untuk Hapus sistem memeriksa apakah mahasiswa memiliki data terkait (KRS/Nilai). Jika tidak ada, data dihapus permanen jika ada, data dan akun dinonaktifkan (soft delete).
