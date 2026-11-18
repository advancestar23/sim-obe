## PRD Modul — Login dan Logout (bersyarat)

### 1. Status
Login dan Logout **tidak ada** sebagai use case di UC Versi 5 (hanya ada di Versi 1-4). Modul ini ditulis dengan **asumsi opsi A**: autentikasi adalah fungsi pendukung lintas-modul, bukan use case, sehingga UC tidak berubah (0%). Jika Jaymin/pembimbing memilih opsi B (dua use case baru, ≈18,2%) atau C (satu use case "Autentikasi", ≈9,1%), isi kebutuhan di bawah tetap sama; yang berubah hanya UC dan blok dampak. Agent **tidak boleh** menambah fitur autentikasi di luar bagian E3.

### 2. Tujuan dan aktor
Pengguna masuk ke sistem dengan akun yang dibuat otomatis oleh Kelola Mahasiswa/Kelola Dosen atau oleh Admin, lalu keluar dari sistem. Aktor: semua role (admin, dosen, mahasiswa) [CD: Pengguna.login(), logout(), cekrole()] [ERD: pengguna.role].

### 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-AUTH-01 | Pengguna dapat login dengan `username` (email) dan `password` | [CD: Pengguna.login(): bool] [ERD: pengguna] [AD: Kelola Mahasiswa 9] [AD: Kelola Dosen 9] | Jika username dan password cocok dan akun aktif, login berhasil |
| KF-AUTH-02 | Akun dengan `is_Active` = false ditolak login. Diturunkan dari soft delete/nonaktifkan akun; didukung jawaban P-AUTH-5 | [AD: Kelola Mahasiswa 28-30] [AD: Kelola Dosen 28-30] [AD: Kelola Pengguna 22-26] [ERD: pengguna.is_active] | Akun nonaktif tidak bisa masuk walau password benar |
| KF-AUTH-03 | Setelah login, sistem mengetahui role akun (admin/dosen/mahasiswa) | [CD: Pengguna.cekrole(): String] [ERD: pengguna.role] | Role terbaca dari `pengguna.role` |
| KF-AUTH-04 | Fitur dibatasi sesuai role: Kelola Mahasiswa/Dosen/Pengguna hanya Admin; fitur role lain mengikuti UC Versi 5 | [UC: Versi 5, tabel A2] | Role selain admin ditolak di fitur admin |
| KF-AUTH-05 | Pengguna yang belum login tidak dapat mengakses halaman fitur apa pun | [Jaymin: KF-AUTH-05 disetujui] (diturunkan dari KF-AUTH-04) | Akses langsung ke halaman fitur tanpa login diarahkan ke halaman login |
| KF-AUTH-06 | Pengguna dapat logout; sesi berakhir | [CD: Pengguna.logout(): void] | Setelah logout, akses halaman fitur harus login lagi |
| KF-AUTH-07 | Login gagal (username/password salah) menampilkan pesan gagal dan tidak membuka sesi | [Jaymin: P-AUTH-3(2)]. Teks pesan: satu pesan umum "username atau password salah" | Pesan tampil dan tidak ada sesi terbentuk. Percobaan login gagal **tidak dibatasi** [Jaymin: P-AUTH-3(1)] |
| KF-AUTH-08 | Setelah login, semua role masuk ke **satu dashboard**; isi menu menyesuaikan role (tabel 3a) | [Jaymin: P-AUTH-1] | Menu yang tampil hanya milik role akun |
| KF-AUTH-09 | Menu Kelola CPMK dan Kelola Sub-CPMK muncul otomatis bagi dosen yang tercatat sebagai koordinator (`matakuliah.id_dosen_koordinator`) | [Jaymin: P-AUTH-2] [UC: docs/usecase/] [ERD: matakuliah] | Dosen yang bukan koordinator tidak melihat menu tersebut |
| KF-AUTH-10 | Jika akun dinonaktifkan saat pengguna sedang login, sesi berakhir pada permintaan (request) berikutnya dan pengguna diarahkan ke halaman login | [Jaymin: P-AUTH-5] [ERD: pengguna.is_active] | Setelah Admin menonaktifkan akun, aksi berikutnya dari akun itu ditolak dan sesi berakhir |
| KF-AUTH-11 | Menu Input Nilai Evaluasi Mahasiswa muncul otomatis bagi dosen yang tercatat di `kelas.id_dosen` | [Jaymin: P-AUTH-6(1)] [UC: docs/usecase/] [ERD: kelas] | Dosen yang tidak punya kelas tidak melihat menu Input Nilai |
| KF-AUTH-12 | Akun nonaktif (`is_Active` = false) yang mencoba login mendapat **pesan khusus**, berbeda dari pesan umum KF-AUTH-07. Teks pesan: "Akun Anda dinonaktifkan. Hubungi admin." [Jaymin: P-AUTH-7] | [Jaymin: P-AUTH-3(3)] [ERD: pengguna.is_active] | Pesan khusus tampil dan tidak ada sesi terbentuk |
| KF-AUTH-13 | Dosen yang bukan koordinator dan tidak tercatat di `kelas.id_dosen` melihat dashboard tanpa menu fitur | [Jaymin: P-AUTH-6(2)] | Dashboard tampil tanpa menu fitur |
| KF-AUTH-14 | **Halaman login (Figma):** judul "Sistem Evaluasi OBE"; isian "Username / Email" dan "Password" (tombol tampil/sembunyi); tombol "Masuk". Tidak ada "lupa password", registrasi, atau "remember me" | [Figma: Login] [Jaymin: P-AUTH-4, K-7] | Hanya elemen tersebut yang ada |
| KF-AUTH-15 | **Layout setelah login (Figma):** sidebar menu sesuai role (menu admin sesuai tabel 3a), header, dan tombol "Log Out" di dasar sidebar sebagai pemicu logout. Header menampilkan email dan role akun, avatar inisial dari email, dan dropdown hanya berisi Logout (F-3). Berlaku untuk semua role (turunan dari F-3; konfirmasi bila berbeda) | [Figma: semua layar setelah login] [Jaymin: P-AUTH-1] | Klik Log Out mengakhiri sesi (KF-AUTH-06) |

**3a. Menu per role (dari UC Versi 5)**

| Role / kondisi | Menu |
|---|---|
| Admin | Kelola Mahasiswa, Kelola Dosen, Kelola Pengguna, Kelola CPL, Kelola Mata Kuliah, Kelola Kelas |
| Dosen yang tercatat koordinator MK | Kelola CPMK, Kelola Sub-CPMK, dan menu Dosen Pengampu (Koordinator mewarisi Pengampu pada UC) |
| Dosen Pengampu MK (dosen yang tercatat di `kelas.id_dosen`) | Input Nilai Evaluasi Mahasiswa |
| Mahasiswa | Ambil Kelas (KRS), Rapor OBE |

Sumber: [UC: Versi 5, asosiasi aktor-use case dan generalisasi]. Menu fitur lain di luar PRD ini mengikuti PRD modulnya masing-masing.

Catatan: password awal akun = NIM (mahasiswa) / NIP (dosen), dibuat otomatis [AD]. Keputusan K-7: password ter-hash, session bawaan Laravel (120 menit), tanpa audit log; "remember me" tidak ada di desain Figma sehingga tidak dibangun.

### 4. Data
Hanya tabel `pengguna`: `id_pengguna`, `username` VARCHAR(50), `password` VARCHAR(255), `role` ENUM(admin,dosen,mahasiswa), `is_Active`. Tidak ada tabel atau kolom baru.

### 5. Di luar cakupan
Registrasi mandiri, lupa password, ganti password oleh pemilik akun (**diputuskan P-AUTH-4: tidak ada ganti password mandiri**; reset hanya oleh Admin lewat Kelola Pengguna), login pihak ketiga, dan autentikasi dua faktor. Semuanya tidak ada di UC Versi 5 maupun CD Versi 6.

### 6. PERLU DIISI khusus modul
Tidak ada. Semua pertanyaan P-AUTH-1 sampai P-AUTH-7 sudah dijawab. Teks login gagal dan dashboard non-admin: lihat A9.