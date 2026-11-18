# UC-03 Kelola Pengguna

- **Aktor:** Admin
- **Deskripsi:** Use case ini memungkinkan Admin membuat akun Admin baru (username = Email, password diisi manual), serta mereset password dan mengaktifkan/menonaktifkan akun untuk seluruh jenis pengguna (mahasiswa, dosen, admin).
- **Pre-condition:** Admin telah login ke sistem.
- **Post-condition:** Data akun pengguna diperbarui sesuai aksi yang dipilih.

## Alur utama
1. Admin memilih menu kelola pengguna
2. Sistem menampilkan daftar akun pengguna lintas role
3. Admin memilih aksi tambah Akun Admin (validasi Email unik), Edit/Reset Password, atau Aktifkan/Nonaktifkan.
4. Sistem memproses dan menyimpan perubahan.


