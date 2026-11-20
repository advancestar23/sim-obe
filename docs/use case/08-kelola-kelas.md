# UC-08 Kelola Kelas

- **Aktor:** Admin
- **Deskripsi:** Use case ini memungkinkan Admin mengelola kelas pada suatu mata kuliah (tambah, edit, hapus). Pada form, Admin menugaskan Dosen Pengampu MK dan menetapkan nama kelas, ruangan, hari, dan jam kuliah.
- **Pre-condition:** Admin telah login ke sistem, dan data mata kuliah dan dosen sudah tersedia.
- **Post-condition:** Data kelas tersimpan/diperbarui/terhapus permanen sesuai kondisi data terkait, dan dosen pengampu telah ditugaskan.

## Alur utama
1. Admin memilih menu Kelola Kelas
2. Admin memilih mata kuliah, lalu sistem menampilkan daftar kelas mata kuliah tersebut
3. Admin memilih aksi (Tambah/Edit/Hapus)
4. Untuk Tambah, Admin mengisi nama kelas, dosen pengampu, ruangan, hari, dan jam. Sistem memvalidasi isian, keunikan nama kelas pada mata kuliah tersebut, dan bentrok jadwal dosen, lalu menyimpan data kelas.
5. Untuk Edit, mata kuliah tidak dapat diubah. Admin dapat mengubah isian lain, termasuk mengganti dosen pengampu, dan sistem memvalidasi dengan aturan yang sama seperti Tambah.
6. Untuk Hapus, sistem memeriksa apakah kelas sudah memiliki data KRS. Jika ada, penghapusan ditolak. Jika tidak ada, data kelas dihapus permanen.