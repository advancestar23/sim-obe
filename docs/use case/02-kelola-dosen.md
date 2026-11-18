# UC-02 Kelola Dosen

- **Aktor:** Admin
- **Deskripsi:** Use case ini memungkinkan Admin mengelola data dosen (tambah, edit, hapus). Penambahan data baru secara otomatis membuat akun pengguna (username = Email, password = NIP).
- **Pre-condition:** Admin telah login ke sistem.
- **Post-condition:** Data dosen tersimpan/diperbarui/terhapus (permanen atau nonaktif) sesuai kondisi data terkait.

## Alur utama
1. Admin memilih menu kelola Dosen
2. Sistem menampilkan daftar Dosen
3. Admin memilih aksi (Tambah/Edit/Hapus)
4. Untuk Tambah sistem memvalidasi NIP dan Email unik, lalu membuat akun pengguna otomatis.
5. Untuk Edit jika Email diubah, sistem memperbarui username akun mengikuti Email baru.
6. Untuk Hapus sistem memeriksa apakah dosen memiliki data terkait (penugasan sebagai pengampu/koordinator, riwayat input nilai, atau CPMK yang dibuat). Jika tidak ada, data dihapus permanen; jika ada, data dan akun dinonaktifkan (soft delete).

