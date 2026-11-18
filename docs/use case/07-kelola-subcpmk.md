# UC-07 Kelola Sub-CPMK

- **Aktor:** Dosen Kordinator MK
- **Deskripsi:** Use case ini memungkinkan Dosen Kordinator MK mengelola Sub-CPMK (tambah, edit, hapus) pada CPMK di MK yang dikoordinir. Sub-CPMK hanya berisi kode dan indikator, tanpa bobot dan nilai, serta tidak memengaruhi rapor.
- **Pre-condition:** Dosen Kordinator MK telah login ke sistem dan CPMK sudah tersedia pada MK yang dikoordinir.
- **Post-condition:** Data Sub-CPMK tersimpan/diperbarui/dihapus (soft delete).

## Alur utama
1. Dosen Kordinator MK memilih menu kelola Sub-CPMK
2. Sistem menampilkan daftar MK yang dikoordinir
3. Dosen Kordinator MK memilih MK, lalu memilih CPMK
4. Sistem menampilkan daftar Sub-CPMK pada CPMK terpilih
5. Dosen Kordinator MK memilih aksi (Tambah/Edit/Hapus)
6. Untuk Tambah dan Edit sistem memvalidasi data (kode Sub-CPMK dan indikator), lalu menyimpan atau memperbarui data.
7. Untuk Hapus sistem meminta konfirmasi, lalu melakukan soft delete pada Sub-CPMK.