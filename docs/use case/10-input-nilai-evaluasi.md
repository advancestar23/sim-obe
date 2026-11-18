# UC-10 Input Nilai Evaluasi Mahasiswa

- **Aktor:** Dosen Pengampu MK
- **Deskripsi:** Use case ini memungkinkan Dosen Pengampu MK menginput dan mengubah nilai asesmen mahasiswa per CPMK pada kelas yang diampu. Nilai diinput per asesmen dalam bentuk grid mahasiswa dan asesmen. Hanya mahasiswa dengan KRS berstatus submitted yang ditampilkan.
- **Pre-condition:** Dosen Pengampu MK telah login ke sistem, dan total bobot asesmen MK pada kelas tersebut sudah 100.
- **Post-condition:** Nilai asesmen mahasiswa tersimpan/diperbarui. Nilai yang dikosongkan tetap kosong (bukan 0).

## Alur utama
1. Dosen Pengampu MK memilih menu input nilai
2. Sistem menampilkan daftar kelas yang diampu (hanya kelas yang total bobot MK-nya 100)
3. Dosen Pengampu MK memilih kelas
4. Sistem menampilkan pilihan CPMK (CPMK tanpa asesmen tidak ditampilkan)
5. Dosen Pengampu MK memilih CPMK
6. Sistem menampilkan grid mahasiswa dan asesmen CPMK tersebut, dengan bobot pada header kolom
7. Dosen Pengampu MK memilih jalur (Input/Edit)
8. Untuk Input sistem menampilkan layar penuh, sel yang sudah terisi dikunci. Sistem memvalidasi nilai pada rentang 0-100, lalu menyimpan.
9. Untuk Edit Dosen memilih satu mahasiswa dan mengubah nilainya ke nilai lain (tidak boleh dikosongkan). Sistem memvalidasi rentang 0-100, lalu memperbarui nilai.
10. Jika nilai tidak valid, sistem menampilkan pesan format nilai salah.
