# UC-05 Kelola CPMK

- **Aktor:** Dosen Kordinator MK
- **Deskripsi:** Use case ini memungkinkan Dosen Kordinator MK mengelola CPMK pada MK yang dikoordinir (tambah, edit, hapus), termasuk asesmen (teknik penilaian dan bobot) yang dimiliki tiap CPMK. Penilaian hanya sampai CPMK, bobot CPMK adalah jumlah bobot asesmennya.
- **Pre-condition:** Dosen Kordinator MK telah login ke sistem dan MK yang dikoordinir sudah memiliki CPL.
- **Post-condition:** Data CPMK dan asesmen tersimpan/diperbarui/dihapus. CPMK yang belum memiliki nilai dihapus permanen, sedangkan CPMK yang sudah memiliki nilai dihapus secara soft delete (bersama asesmen dan Sub-CPMK di bawahnya). Total bobot MK terhitung ulang.

## Alur utama
1. Dosen Kordinator MK memilih menu kelola CPMK
2. Sistem menampilkan daftar MK yang dikoordinir
3. Dosen Kordinator MK memilih MK
4. Sistem menampilkan daftar CPMK beserta asesmennya, dan penanda "belum lengkap" jika total bobot MK kurang dari 100
5. Dosen Kordinator MK memilih aksi (Tambah/Edit/Hapus)
6. Untuk Tambah sistem menampilkan form CPMK (kode CPMK, deskripsi CPMK, CPL, dan baris asesmen). Pilihan CPL hanya berasal dari CPL yang dipetakan ke MK tersebut. Jika MK belum memiliki CPL, sistem menampilkan pesan "MK belum memiliki CPL. Hubungi Admin." dan CPMK belum dapat dibuat.
7. Untuk Edit sistem mengunci kode CPMK. Dosen dapat mengubah deskripsi, CPL, serta menambah, mengubah, atau menghapus baris asesmen. Mengubah bobot asesmen yang sudah bernilai wajib dikonfirmasi (Ya/Tidak).
8. Untuk menghapus baris asesmen, jika belum bernilai baris dihapus permanen, jika sudah bernilai tidak dapat dihapus.
9. Untuk Hapus CPMK sistem meminta konfirmasi lalu memeriksa apakah asesmen CPMK tersebut sudah memiliki nilai. Jika belum ada nilai, CPMK dihapus permanen bersama asesmen dan Sub-CPMK di bawahnya (termasuk Sub-CPMK yang sebelumnya sudah di-soft delete) dalam satu transaksi. Jika sudah ada nilai, sistem melakukan soft delete pada CPMK, asesmen, dan Sub-CPMK di bawahnya dalam satu transaksi, dan nilai dari CPMK tersebut dikeluarkan dari rapor dan dari total bobot MK.