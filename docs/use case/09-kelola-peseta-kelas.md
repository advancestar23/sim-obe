# UC-09 Kelola Peserta Kelas

- **Aktor:** Dosen Pengampu MK (Dosen Koordinator MK mewarisi)
- **Deskripsi:** Use case ini memungkinkan Dosen Pengampu MK mengelola peserta kelas yang diampunya (tambah, hapus). Penambahan dilakukan dengan mengetik daftar NIM dan semester; mahasiswa yang terdaftar langsung menjadi peserta tanpa konfirmasi.
- **Pre-condition:** Dosen telah login ke sistem dan tercatat sebagai pengampu (`kelas.id_dosen`) pada kelas yang dikelola.
- **Post-condition:** Peserta kelas tersimpan atau terhapus (permanen atau berstatus `dibatalkan`) sesuai ada tidaknya nilai mahasiswa.

## Alur utama
1. Dosen memilih menu Kelola Peserta Kelas
2. Sistem menampilkan daftar kelas yang diampu dosen tersebut
3. Dosen memilih kelas
4. Sistem menampilkan daftar peserta kelas tersebut (hanya berstatus `submitted`)
5. Dosen memilih aksi (Tambah/Hapus)
6. Untuk Tambah, dosen mengetik daftar NIM (dipisah baris baru atau koma) dan semester. Sistem memvalidasi format dan rentang tahun semester, serta setiap NIM (ditemukan, belum terdaftar di kelas, akun aktif, tidak ganda). Jika ada NIM bermasalah, seluruh simpan ditolak dan pesan menyebut NIM tersebut. Jika semua valid, sistem menyimpan satu data peserta per NIM dengan status `submitted`; NIM yang sebelumnya berstatus `dibatalkan` diaktifkan kembali dan semesternya diperbarui.
7. Untuk Hapus, sistem meminta konfirmasi (Ya/Tidak) lalu memeriksa apakah mahasiswa sudah memiliki nilai asesmen pada kelas tersebut. Jika belum, data peserta dihapus permanen; jika sudah, status diubah menjadi `dibatalkan` dan nilai tetap tersimpan.
8. Sistem memuat ulang daftar peserta dengan data terbaru.