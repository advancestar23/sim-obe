# Tasks

Status: ⬜ belum · 🟨 sedang · ✅ selesai

## Cara kerja per tugas
1. Baca `fitur/NN-...md` dan `usecase/NN-...md` yang bernomor sama.
2. Agen menyusun rencana: langkah, file yang diubah, dan hal yang tidak
   diubah. Saya setujui dulu sebelum kode ditulis.
3. Implementasi satu bagian kecil, lalu saya tinjau diff-nya.
4. Jalankan tes, lalu commit. Satu fitur = satu cabang atau beberapa
   commit kecil.
5. Centang kriteria selesai di bawah, lalu ubah statusnya.

## Ringkasan fitur
| No | Fitur | Status | Catatan |
|---|---|---|---|
| 00 | Autentikasi & RBAC | ✅ | Selesai; migrasi tabel pengguna, login, logout, sesi, RBAC, dan tes |
| 01 | Kelola Mahasiswa | ✅ | Selesai; migrasi tabel mahasiswa, Livewire index/create/edit, dialog hapus, dan 15 tes |
| 02 | Kelola Dosen | ✅ | Selesai; migrasi tabel dosen, Livewire index/create/edit, dialog hapus, dan 15 tes |
| 03 | Kelola Pengguna | ✅ | Selesai; Livewire index/create/edit, dialog status, dan 17 tes |
| 04 | Kelola CPL | ✅ | Selesai; migrasi tabel cpl, Livewire index/create/edit, dialog hapus, auto-code CPL, dan 18 tes |
| 05 | Kelola Mata Kuliah (+ pemetaan CPL ke MK) | ✅ | Selesai; migrasi matakuliah & mk_cpl, Livewire index/create/edit, dialog hapus, auto-code MK, dan 22 tes |
| 06 | Kelola CPMK (+ pemetaan CPL, + asesmen) | ✅ | Selesai; migrasi cpmk & asesmen, Livewire index/create/edit/dosen-index, auto-code CPMK, asesmen & bobot, dialog hapus, dan 22 tes |
| 07 | Kelola Sub-CPMK (indikator saja) | ✅ | Selesai; migrasi sub_cpmk, Livewire index/create/edit, dialog hapus permanen & soft delete, dan 22 tes |
| 08 | Kelola Kelas (buka kelas & tugaskan dosen) | ✅ | Selesai; migrasi tabel kelas, Livewire index/create/edit, validasi nama unik per MK, bentrok jadwal dosen, dialog hapus, dan 25 tes |
| 09 | Kelola Peserta Kelas (pengganti KRS) | ✅ | Selesai; migrasi tabel kuliah, Livewire index/create, validasi semester & atomik NIM, daftar ulang, dialog hapus, dan 21 tes |
| 10 | Input Nilai Evaluasi | ✅ | Selesai; migrasi nilai_asesmen, grid nilai, form massal & edit, validasi atomik, dan 16 tes |
| 11 | Laporan OBE / Rapor | ✅ | Selesai; komponen BCE Livewire & SVG radar, matriks MK × CPL, rumus APTIKOM Tabel L, penanda sementara, dan 13 tes |

## Rincian fitur aktif

### 00 Autentikasi & RBAC
- [x] Login dengan username (email) dan password; password ter-hash
- [x] Pesan gagal login satu pesan umum "username atau password salah"
- [x] Akun nonaktif ditolak dengan pesan "Akun Anda dinonaktifkan. Hubungi admin."
- [x] Logout
- [x] Satu dashboard, menu menyesuaikan role
- [x] Menu CPMK/Sub-CPMK otomatis untuk dosen koordinator; menu Input Nilai untuk dosen yang tercatat di `kelas.id_dosen`; dosen tanpa penugasan melihat dashboard tanpa menu fitur
- [x] Pengguna belum login diarahkan ke halaman login
- [x] Sesi berakhir saat akun dinonaktifkan; session bawaan Laravel (120 menit)
- [x] Tes
- [x] Spec dan use case sudah sesuai hasil akhir (Login/Logout bukan use case, opsi A, menunggu konfirmasi)

### 01 Kelola Mahasiswa
- [x] Migrasi & model
- [x] Halaman daftar + pencarian
- [x] Tambah / ubah
- [x] Akun pengguna dibuat otomatis saat tambah (username = email, password = NIM, role mahasiswa) [AD: Kelola Mahasiswa]
- [x] Hapus permanen; pengecekan data terkait (`kuliah`) ditunda sampai fitur 09 (K-9)
- [x] Hak akses sesuai aktor
- [x] Tes
- [x] Spec dan use case sudah sesuai hasil akhir

### 02 Kelola Dosen
- [x] Migrasi & model
- [x] Halaman daftar + pencarian
- [x] Tambah / ubah
- [x] Akun pengguna dibuat otomatis saat tambah (username = email, password = NIP, role dosen) [AD: Kelola Dosen]
- [x] Hapus permanen; pengecekan data terkait (`matakuliah` dan `kelas`) ditunda sampai fitur 05 & 08 (K-9)
- [x] Hak akses sesuai aktor
- [x] Tes
- [x] Spec dan use case sudah sesuai hasil akhir

### 03 Kelola Pengguna
- [x] Halaman daftar + pencarian + tab role (semua, admin, dosen, mahasiswa) dengan live counts
- [x] Tambah akun admin (email unik, password min 8 karakter)
- [x] Edit akun admin/dosen/mahasiswa (ubah email, reset password opsional min 8 karakter)
- [x] Toggle status akun (aktif/nonaktif) dengan modal dialog konfirmasi eksplisit
- [x] Tanpa tombol/fungsi hapus (KF-PGN-08)
- [x] Hak akses sesuai aktor (Admin saja)
- [x] Tes (17 passed)
- [x] Spec dan use case sudah sesuai hasil akhir

### 04 Kelola CPL
- [x] Migrasi & model (tabel `cpl`, `kode_cpl` PK, `deskripsi_cpl`, tanpa timestamps)
- [x] Halaman daftar + pencarian (kode dan rumusan) + sorting
- [x] Tambah (kode dibuat otomatis `CPL` + 2 digit, nomor tertinggi + 1, pakai ulang jika nomor tertinggi dihapus, batas CPL99)
- [x] Edit (kode terkunci read-only, ubah rumusan)
- [x] Hapus permanen; dialog modal konfirmasi hapus; penolakan jika masih dipakai pada `mk_cpl` atau `cpmk` (termasuk soft-delete)
- [x] Hak akses sesuai aktor (Admin saja)
- [x] Tes (18 passed, 79 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

### 05 Kelola Mata Kuliah
- [x] Migrasi & model (`matakuliah` dan `mk_cpl`, `id_dosen_kordinator`, tanpa timestamps)
- [x] Halaman daftar + pencarian (kode dan nama) + sorting (natural numeric kode_mk)
- [x] Tambah (kode otomatis `MK` + minimal 2 digit, nomor tertinggi + 1, pakai ulang nomor tertinggi yang dihapus, simpan pemetaan CPL `mk_cpl`)
- [x] Edit (kode terkunci read-only, update data, sinkronisasi CPL di `mk_cpl`, proteksi pencabutan CPL jika dipakai CPMK)
- [x] Hapus permanen beserta `mk_cpl`; dialog konfirmasi hapus; penolakan jika masih memiliki kelas atau CPMK
- [x] Hak akses sesuai aktor (Admin saja)
- [x] Tes (23 passed, 106 assertions)
- [x] Integrasi data terkait: Dosen koordinator tertahan nonaktif jika ada MK; CPL tertahan jika ada di `mk_cpl`
- [x] Spec dan use case sudah sesuai hasil akhir

### 06 Kelola CPMK
- [x] Migrasi & model (`cpmk` dan `asesmen`, SoftDeletes, tanpa timestamps)
- [x] Halaman daftar Admin + dropdown pilih MK + pencarian (kode dan rumusan) + sorting + penanda "belum lengkap" bila total bobot < 100
- [x] Tambah CPMK (kode otomatis `CPMK` + 2 digit CPL + 1 digit urut 1-9; dropdown CPL hanya dari `mk_cpl` MK; baris asesmen dinamis maks 4 teknik unik; total bobot MK <= 100; simpan atomik dalam transaksi)
- [x] Edit CPMK (kode CPMK dan CPL terkunci read-only; rumusan dapat diubah; sinkronisasi asesmen; teknik bernilai terkunci; konfirmasi perubahan bobot jika asesmen sudah bernilai)
- [x] Hapus CPMK: cek riwayat nilai pada `nilai_asesmen` (tanpa nilai = forceDelete permanen; ada nilai = soft delete) beserta asesmen di bawahnya dalam transaksi atomik
- [x] Tampilan hanya-baca Dosen Koordinator (tabel gabungan seluruh MK koordinasi dosen login, kolom Mata Kuliah, Kode CPMK, Rumusan, Asesmen dan Bobot; tanpa CPL/total bobot/penanda/aksi)
- [x] Hak akses sesuai aktor (Admin CRUD penuh, Dosen Koordinator hanya-baca MK koordinasinya, Dosen pengampu/mahasiswa/guest ditolak)
- [x] Tes (22 passed, 99 assertions; suite total 126 passed, 594 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

### 07 Kelola Sub-CPMK
- [x] Migrasi & model (`sub_cpmk`, `kode_sub_cpmk` PK, `kode_cpmk` FK, `indikator`, SoftDeletes, tanpa timestamps)
- [x] Halaman daftar Dosen Koordinator + dropdown bertingkat Pilih MK (MK dikoordinir) & Pilih CPMK (aktif/belum soft-delete) + sorting + pencarian + ringkasan "n Indikator"
- [x] Tambah Sub-CPMK (form hanya rumusan indikator tanpa bobot/evaluasi/kode; kode otomatis Sub-CPMK + digit CPMK + nomor urut 1-9; batas 9 Sub-CPMK; daur ulang kode hapus permanen; simpan atomik)
- [x] Edit Sub-CPMK (kode terkunci read-only; rumusan indikator terisi data lama dan dapat diperbarui)
- [x] Hapus Sub-CPMK: cek riwayat nilai pada CPMK induk (tanpa nilai = forceDelete permanen; ada nilai = soft delete) dengan dua varian dialog konfirmasi
- [x] Kaskade Sub-CPMK: ikut terhapus bersama CPMK induknya (permanen atau soft delete)
- [x] Hak akses sesuai aktor (hanya Dosen Koordinator pada MK koordinasinya; Dosen non-koordinator, Admin, Mahasiswa, Guest ditolak)
- [x] Tes (22 passed, 82 assertions; suite total 149 passed, 679 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

### 08 Kelola Kelas
- [x] Migrasi & model (`kelas`, `id_kelas` PK, `kode_mk` FK, `id_dosen` FK, `nama_kls`, `ruangan`, `hari`, `jam_mulai`, `jam_selesai`, tanpa timestamps)
- [x] Halaman daftar Admin + dropdown Pilih MK (tanpa SKS) + tabel kelas per MK + penanda Koordinator + sorting + pencarian + pagination (dosen pengampu hanya nama tanpa NIP)
- [x] Tambah Kelas (form buka kelas baru; MK terpilih terkunci; nama_kls unik per MK; validasi jam selesai > jam mulai; validasi bentrok jadwal dosen pada hari dan jam beririsan; dosen nonaktif dapat dipilih)
- [x] Edit Kelas (MK terkunci read-only; dosen pengampu dapat diganti; validasi nama unik dan bentrok jadwal mengecualikan kelas saat ini)
- [x] Hapus Kelas: cek relasi KRS ke tabel `kuliah` (tanpa relasi = hapus permanen; ada relasi = ditolak dengan alert)
- [x] Hak akses sesuai aktor (Admin saja; non-admin ditolak 403; guest diarahkan ke login)
- [x] Integrasi data terkait (K-9): Dosen pengampu tertahan nonaktif jika memiliki kelas; Mata kuliah tertahan jika memiliki kelas; Pengguna::isDosenPengampu mendeteksi penugasan kelas
- [x] Tes (25 passed, 110 assertions; suite total 175 passed, 802 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

### 09 Kelola Peserta Kelas
- [x] Migrasi & model (`kuliah`, `id_kuliah` PK, `id_kelas` FK, `id_mhs` FK, `semester` VARCHAR(20), `status_krs` VARCHAR(15), tanpa timestamps)
- [x] Halaman daftar Dosen Pengampu + dropdown pilih Kelas diampu (auto-select kelas pertama) + tabel peserta + pencarian (NIM/Nama) + sorting + pagination
- [x] Tambah Peserta: form dengan textbox daftar NIM (pemisah koma/baris baru, tanpa batas jumlah) dan isian semester (format baku TTTT/TTTT Ganjil/Genap, tahun awal berjalan ± 1, normalisasi huruf besar-kecil)
- [x] Validasi atomik kolektif: tolak seluruh simpan jika NIM tidak ditemukan, akun nonaktif, sudah terdaftar aktif (`submitted`) di kelas ini maupun di kelas lain pada MK yang sama, atau ganda dalam input
- [x] Daftar ulang: NIM yang sebelumnya berstatus `dibatalkan` diaktifkan kembali menjadi `submitted` dan `semester` diperbarui tanpa membuat baris baru
- [x] Hapus Peserta: cek nilai pada `nilai_asesmen` (tanpa nilai = hapus permanen; ada nilai = status diubah menjadi `dibatalkan`)
- [x] Filter status: daftar peserta hanya menampilkan baris `status_krs` = `submitted`; baris `dibatalkan` disembunyikan
- [x] Hak akses sesuai aktor: hanya Dosen Pengampu pada kelas miliknya; Dosen lain, Admin, Mahasiswa, Guest ditolak
- [x] Sidebar: menu "Kelola Peserta Kelas" otomatis untuk Dosen Pengampu; menu "Ambil Kelas (KRS)" pada Mahasiswa dihapus (KF-PESERTA-12)
- [x] Integrasi data terkait (K-9): Mahasiswa tertahan nonaktif jika memiliki riwayat kuliah; Kelas tertahan jika memiliki riwayat kuliah
- [x] Tes (22 passed, 87 assertions; suite total 198 passed, 892 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

### 10 Input Nilai Evaluasi
- [x] Migrasi & model (`nilai_asesmen`, `id_nilai` PK, `id_asesmen` FK, `id_kuliah` FK, `nilai_angka` FLOAT(10,2), UNIQUE(`id_asesmen`, `id_kuliah`), tanpa timestamps)
- [x] Aturan MA-01 & KN-07: filter kelas yang tampil hanya yang total bobot asesmen MK = 100; kelas dengan total < 100 tersembunyi sepenuhnya dan tidak dapat diakses
- [x] Peringatan KN-16 (KF-NILAI-03): alert warning untuk dosen pengampu memuat daftar kelas tersembunyi karena total bobot belum 100; halaman tetap dapat dibuka bila semua kelas tersembunyi
- [x] Dropdown CPMK (KF-NILAI-04, KN-15): hanya memuat CPMK yang memiliki asesmen aktif
- [x] Grid Nilai (KF-NILAI-05, KF-NILAI-15): konteks di atas grid, kolom asesmen format Teknik (Bobot%), baris mahasiswa (`status_krs` = `submitted`) terurut NIM ASC, paging, sel kosong '-', sel bernilai menampilkan angka
- [x] Form Input Massal (KF-NILAI-07, KF-NILAI-16): tanpa paging, sel terisi dikunci (disabled), sel kosong dapat diisi (0-100), partial save (sel kosong tidak disimpan ke DB, bukan 0)
- [x] Simpan Atomik (KF-NILAI-14, KN-06): jika salah satu sel tidak valid (bukan angka atau di luar 0-100), seluruh simpan ditolak dan pesan 'format nilai salah' ditampilkan
- [x] Form Edit Nilai (KF-NILAI-08, KF-NILAI-17, KN-13): nama dan NIM readonly, isian per asesmen aktif, sel kosong boleh diisi, sel terisi boleh diubah tetapi tidak boleh dikosongkan (ditolak 'Nilai tidak boleh dikosongkan')
- [x] Hak akses (RBAC): Dosen Pengampu pada kelas miliknya; Dosen lain, Admin, Mahasiswa, Guest ditolak
- [x] Sidebar: menu "Input Nilai Evaluasi Mahasiswa" terhubung ke `route('nilai.index')`
- [x] Integrasi data terkait (K-9): relasi `nilaiAsesmens` di `Kuliah` dan `Asesmen`, integrasi `hasNilai()` aktif di CPMK, Sub-CPMK, dan Peserta Kelas
- [x] Tes (16 passed, 77 assertions; suite total 214 passed, 969 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

### 11 Rapor OBE
- [x] Komponen Control (`App\Livewire\RaporObe\Index`) & Boundary (`resources/views/livewire/rapor-obe/index.blade.php`) berbasis arsitektur BCE
- [x] Otorisasi ketat (RBAC): hanya Mahasiswa login yang dapat mengakses; data spesifik miliknya (`pengguna` -> `mahasiswa`); Admin/Dosen/Guest ditolak (KF-RPR-01, KF-RPR-02)
- [x] Kondisi data kosong: pesan 'Data nilai belum tersedia' jika belum ada riwayat nilai (KF-RPR-04)
- [x] Penanganan MK mengulang: hanya kuliah terbaru dengan `id_kuliah` terbesar yang punya nilai asesmen yang dihitung (KF-RPR-12)
- [x] Dukungan Soft Delete: CPMK dan Asesmen soft-deleted (`deleted_at` terisi) tetap dihitung dalam riwayat nilai (KF-RPR-13)
- [x] Rumus skor asesmen: nilai_angka × bobot ÷ 100; skor maksimal = bobot (KF-RPR-05)
- [x] Rumus capaian CPL per MK: pembagian skor asesmen dinilai dengan bobot dinilai; asesmen belum dinilai dilewati dari pembilang & penyebut (KF-RPR-06, KF-RPR-07)
- [x] Rumus capaian CPL gabungan lintas MK: total skor diperoleh dari seluruh MK dibagi total bobot maksimal dari seluruh MK, bukan rata-rata persentase per MK (KF-RPR-08)
- [x] Matriks MK × CPL: kartu "Capaian CPL per Mata Kuliah", kolom hanya CPL dengan minimal 1 capaian, sel format 1 desimal berkoma (contoh: "84,0%"), sel tanpa CPMK "-", baris terakhir "Capaian CPL Gabungan" (KF-RPR-09)
- [x] Penanda capaian sementara: tanda '*' pada sel matriks dan baris gabungan jika masih ada asesmen belum dinilai, serta teks keterangan di bawah tabel (KF-RPR-15)
- [x] Grafik Radar Capaian CPL: kartu "Grafik Capaian CPL", grafik radar Native SVG (skala 0-100, garis bantu 20, 40, 60, 80, 100, legenda "Capaian CPL (%)"), fallback teks keterangan jika CPL < 3 (KF-RPR-10)
- [x] Navigasi: rute `rapor-obe.index` dan menu sidebar Mahasiswa "Rapor OBE" terhubung otomatis (KF-RPR-14)
- [x] Tes (13 passed, 49 assertions; suite total 227 passed, 1018 assertions)
- [x] Spec dan use case sudah sesuai hasil akhir

(Tambahkan rincian fitur berikutnya saat fitur itu mulai dikerjakan.)

## Catatan & masalah terbuka
- [2026-11-13] Migration per fitur (K-9). Pengecekan data terkait: Kelola Mahasiswa → `kuliah` (fitur 09) telah selesai diimplementasikan dan diuji. Pengecekan Kelola Dosen → `matakuliah` (fitur 05) dan `kelas` (fitur 08) telah selesai diimplementasikan dan diuji.
- [2026-11-14] ERD V8 tersedia dan disetujui pembimbing menurut Jaymin (Revisi - 14). Nama kolom mengikuti V8: `dosen.nip` VARCHAR(20) (fitur 02) dan `pengguna.is_active` (fitur 00, 03). Ejaan ERD V8 dipertahankan: `id_dosen_kordinator`, `nama_kls`.
- [2026-11-14] Perubahan bobot ke asesmen mencakup fitur 06, 07, dan 10 (PRD bagian 11). Migration `asesmen` dan `nilai_asesmen` dibuat saat fitur itu dikerjakan (K-9). `asesmen.teknik_penilaian` = ENUM(tugas,quiz,uts,uas) sementara (MA-03). UNIQUE: `asesmen` (`kode_cpmk`, `teknik_penilaian`), `nilai_asesmen` (`id_asesmen`, `id_kuliah`). Fitur 11 ditahan.
- [2026-11-13] KC-08 dan KC-15 (ubah bobot asesmen bernilai, dialog konfirmasi) baru bisa diuji setelah fitur 10 dan `nilai_asesmen` ada. KV-01 (penetapan di awal tahun ajaran) adalah konvensi proses, tidak ada fitur kunci.
- [2026-11-14] Cek saat migration: `deleted_at` TIMESTAMP NULL pada `cpmk`, `asesmen`, `sub_cpmk` (bukan `delete_at`); `matakuliah` tanpa `deleted_at`. Fitur pulihkan ditunda: kode dan pasangan UNIQUE yang di-soft delete tidak bisa dipakai ulang.
- [2026-11-13] Fitur 05 memuat aturan KM-01 s.d. KM-06 (pemilihan CPL di form MK, `mk_cpl`). Fitur 06: CPMK belum bisa dibuat bila MK belum punya CPL (KM-06); dropdown CPL hanya dari `mk_cpl` MK itu (KM-04).
- [2026-11-13] Fitur 04: pengecekan hapus CPL dipakai ditunda sampai tabel `mk_cpl` (fitur 05) dan `cpmk` (fitur 06) ada; tambahkan dan uji saat fitur itu selesai (K-9). Kode CPL dibuat otomatis berformat `CPLnn` (nomor tertinggi + 1, nomor tertinggi yang dihapus dipakai ulang) dan terkunci saat edit.
- [2026-11-14] Teknik hapus (Revisi - 17): CPMK tanpa `nilai_asesmen` dihapus permanen (beserta `asesmen` dan `sub_cpmk`); CPMK bernilai di-soft delete. Sub-CPMK mengikuti CPMK induk. Kode CPMK/Sub-CPMK dibuat otomatis dan nomor urut dihitung dari baris yang masih ada (nomor yang dihapus permanen dipakai ulang; baris soft delete tetap terhitung). Uji kedua jalur hapus (permanen dan soft delete) di fitur 06 dan 07.
- [2026-11-24] Pengecekan "CPMK punya nilai" (fitur 06, 07, 09) kini terhubung langsung ke tabel `nilai_asesmen` (fitur 10). KC-08/KC-15 (bobot asesmen bernilai), penguncian teknik asesmen bernilai, dan proteksi hapus peserta kelas telah teruji secara nyata dengan tabel `nilai_asesmen`.
- [2026-11-14] Fitur 04: CPMK yang di-soft delete tetap menahan CPL-nya (CPL tidak dapat dihapus). Pengecekan hapus CPL dipakai tetap ditunda sampai `mk_cpl` (fitur 05) dan `cpmk` (fitur 06) ada.
- [2026-11-14] Form Input Nilai tanpa paging (semua mahasiswa kelas satu layar, simpan atomik); paging hanya di halaman daftar. Edit Nilai boleh mengisi sel kosong dan tidak boleh mengosongkan sel terisi.
- [2026-11-18] Template UI AdminLTE 4 terpasang via npm: admin-lte@4.10.2, Bootstrap ter-resolve ke 5.3.8 (bootstrap@5.3.8), @popperjs/core@^2.11.8, dan bootstrap-icons@^1.13.2. Tailwind CSS telah dihapus.
