# UC-11 Rapor OBE

- **Aktor:** Mahasiswa
- **Deskripsi:** Use case ini memungkinkan Mahasiswa melihat capaian CPL miliknya sendiri. Capaian dihitung dari nilai asesmen pada mata kuliah yang telah dinilai, lalu ditampilkan sebagai matriks mata kuliah × CPL beserta grafik radar. Capaian CPL gabungan dihitung dari jumlah skor yang diperoleh dibagi jumlah skor maksimal lintas mata kuliah, bukan rata-rata persentase. Asesmen yang belum dinilai dilewati sehingga capaian bersifat sementara dan diberi penanda. Rapor bersifat baca-saja dan hanya menampilkan data milik Mahasiswa yang sedang login.
- **Pre-condition:** Mahasiswa telah login ke sistem.
- **Post-condition:** Rapor OBE Mahasiswa ditampilkan di layar. Tidak ada data yang diubah atau disimpan, dan hasil capaian dihitung ulang setiap halaman dibuka.

## Alur utama
1. Mahasiswa memilih menu Rapor OBE
2. Sistem mengambil nilai asesmen milik Mahasiswa dari semua kuliah yang sudah memiliki nilai, apa pun status KRS dan semesternya. Jika satu mata kuliah diulang, hanya kuliah terbaru yang dihitung. CPMK dan asesmen yang di-soft delete tetap ikut diambil
3. Jika Mahasiswa belum memiliki nilai sama sekali, sistem menampilkan pesan 'Data nilai belum tersedia' dan use case selesai
4. Sistem menghitung skor tiap asesmen (nilai × bobot ÷ 100). Asesmen yang belum dinilai dilewati dari skor dan skor maksimal
5. Sistem menghitung capaian CPL per mata kuliah (skor yang diperoleh ÷ skor maksimal CPMK-CPMK berkode CPL tersebut pada mata kuliah itu)
6. Sistem menghitung capaian CPL gabungan lintas mata kuliah (jumlah skor yang diperoleh ÷ jumlah skor maksimal)
7. Sistem menampilkan matriks mata kuliah × CPL. Kolom hanya CPL yang memiliki capaian, sel tanpa CPMK untuk CPL tersebut berisi "-", dan baris terakhir berisi Capaian CPL Gabungan. Sel yang masih memiliki asesmen belum dinilai diberi penanda "sementara"
8. Sistem menampilkan grafik radar capaian CPL gabungan. Jika CPL yang memiliki capaian kurang dari 3, sistem menampilkan keterangan "Grafik tampil jika minimal 3 CPL memiliki capaian" sebagai pengganti grafik