# UC-04 Kelola CPL

- **Aktor:** Admin
- **Deskripsi:** Use case ini memungkinkan Admin mengelola data CPL (tambah, edit, hapus). Kode CPL tidak dapat diubah setelah dibuat. CPL yang masih dirujuk MK atau CPMK tidak dapat dihapus.
- **Pre-condition:** Admin telah login ke sistem.
- **Post-condition:** Data CPL tersimpan/diperbarui/terhapus permanen. CPL yang masih dirujuk tetap tersimpan.

## Alur utama
1. Admin memilih menu kelola CPL
2. Sistem menampilkan daftar CPL
3. Admin memilih aksi (Tambah/Edit/Hapus)
4. Untuk Tambah sistem memvalidasi data, lalu menyimpan CPL baru (kode CPL dan deskripsi CPL).
5. Untuk Edit sistem hanya mengizinkan perubahan deskripsi CPL, sedangkan kode CPL dikunci.
6. Untuk Hapus sistem meminta konfirmasi lalu memeriksa apakah CPL dirujuk oleh data pemetaan MK-CPL atau CPMK (termasuk CPMK yang sudah dihapus secara soft delete). Jika tidak dirujuk, CPL dihapus permanen. Jika dirujuk, penghapusan ditolak dan sistem menampilkan pesan "CPL tidak dapat dihapus karena masih dipakai pada Mata Kuliah atau CPMK."
