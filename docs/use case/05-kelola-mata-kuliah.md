# UC-05 Kelola Mata Kuliah

- **Aktor:** Admin
- **Deskripsi:** Use case ini memungkinkan Admin mengelola data mata kuliah (tambah, edit, hapus). Pada form, Admin menentukan Dosen Koordinator MK dan memilih CPL yang dibebankan ke mata kuliah. Kode mata kuliah dibuat otomatis oleh sistem.
- **Pre-condition:** Admin telah login ke sistem.
- **Post-condition:** Data mata kuliah beserta pemetaan CPL-nya tersimpan/diperbarui/terhapus permanen sesuai kondisi data terkait.

## Alur utama
1. Admin memilih menu Kelola Mata Kuliah
2. Sistem menampilkan daftar mata kuliah
3. Admin memilih aksi (Tambah/Edit/Hapus)
4. Untuk Tambah sistem memvalidasi nama, SKS (bilangan bulat 1 sampai 6), dan Dosen Koordinator, lalu membuat kode mata kuliah otomatis dan menyimpan data beserta CPL yang dipilih.
5. Untuk Edit kode mata kuliah tidak dapat diubah. Jika Admin mencabut CPL, sistem menolak bila CPL tersebut masih dipakai CPMK pada mata kuliah ini.
6. Untuk Hapus sistem memeriksa apakah mata kuliah memiliki kelas atau CPMK. Jika ada, penghapusan ditolak. Jika tidak ada, data mata kuliah dan pemetaan CPL-nya dihapus permanen.