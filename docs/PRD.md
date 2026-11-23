# PRD Induk Sistem Informasi Manajemen OBE (SIM OBE)
> Penanda: **[PERLU DIISI Jaymin]** = belum ada sumber, jangan ditebak oleh agent. **[KONFIRMASI]** = ada sumber tetapi berbeda dengan template, menunggu keputusan.

## 1. Ringkasan
Sistem web untuk mengelola dan mengevaluasi capaian pembelajaran berbasis
OBE (Outcome-Based Education) pada Program Studi Sistem Informasi, UTM. [Konteks skripsi]

## 2. Tujuan
- Menghitung capaian CPMK dan CPL mahasiswa dari nilai Sub-CPMK, lalu menampilkannya sebagai Rapor OBE [AD: Rapor OBE Mahasiswa]
- Mengelola data CPL, CPMK, Sub-CPMK, mahasiswa, dosen, pengguna, dan peserta kelas [Jaymin]

## 3. Stack & metodologi
Laravel, Livewire, Bootstrap. Pengembangan dengan metode RAD.
- Bootstrap: 5.3.8 [Revisi - 13]
- Template UI: AdminLTE 4 (berbasis Bootstrap 5), menggantikan Adminator [Revisi - 19; bagian 8]. Aset dipasang lewat npm (bukan disalin ke proyek) [Revisi - 19]. Versi AdminLTE: 4 (seri 4.x; versi persisnya mengikuti `package-lock.json` saat dipasang). Bootstrap menjadi peer dependency AdminLTE (^5.3.8) dan harus ter-resolve ke 5.3.8; jika berbeda, agent melaporkannya (A1)
- Laravel 13, PHP 8.5, database MySQL [Jaymin]
- Versi Livewire: 4 
- Versi MySQL: 8.0.30 

## 4. Aktor & hak akses
| Aktor | Hak akses utama | Sumber |
|---|---|---|
| Admin | Kelola Mahasiswa, Dosen, Pengguna, CPL, Mata Kuliah, Kelas,CPMK (termasuk asesmen dan bobotnya) | [UC V5; Revisi-5] |
| Dosen Koordinator MK (PJMK) | Melihat CPMK dan asesmen (hanya-baca) pada MK yang dikoordinir; Kelola Sub-CPMK; mewarisi hak Dosen Pengampu MK (generalisasi) | [UC V5; Revisi - 5] |
| Dosen Pengampu MK | Input Nilai Evaluasi Mahasiswa; Kelola Peserta Kelas (hanya kelas dengan `kelas.id_dosen` = dosen login) | [UC V5; Revisi - 6] |
| Mahasiswa | Lihat Rapor OBE | [UC V5; Revisi - 6] |

Catatan: Login/Logout tidak ada di UC Versi 5; ditangani sebagai fitur 00 (bersyarat opsi A: bukan use case).

## 5. Daftar fitur (urutan pengerjaan)
Urutan 00-03 ditetapkan Jaymin (PRD per fitur sudah dibuat); fitur 00 dikerjakan sebelum 01. Urutan 04-11 disusun berdasarkan dependensi dan disetujui Jaymin.

| No | Fitur | Aktor | Bergantung pada | Spec | UC |
|---|---|---|---|---|---|
| 00 | Autentikasi & RBAC | Semua | - | fitur/00-autentikasi-rbac | - |
| 01 | Kelola Mahasiswa | Admin | 00 | fitur/01-kelola-mahasiswa | usecase/01-kelola-mahasiswa |
| 02 | Kelola Dosen | Admin | 00 | fitur/02-kelola-dosen | usecase/02-kelola-dosen |
| 03 | Kelola Pengguna | Admin | 00, 01, 02 | fitur/03-kelola-pengguna | usecase/03-kelola-pengguna |
| 04 | Kelola CPL | Admin | 00 | fitur/04-kelola-cpl | usecase/04-kelola-cpl |
| 05 | Kelola Mata Kuliah (+ pemetaan CPL ke MK, tabel `mk_cpl`; aturan KM-01 s.d. KM-06, bagian 11.3) | Admin | 02, 04 | fitur/05-kelola-mata-kuliah | usecase/05-kelola-mata-kuliah |
| 06 | Kelola CPMK (+ pemetaan CPL, + asesmen) [desain asesmen: bagian 11; ERD V8 tersedia]; tampilan hanya-baca untuk Dosen Koordinator (KC-19) | Admin (kelola); Dosen Koordinator (lihat) | 04, 05 | fitur/06-kelola-cpmk | usecase/06-kelola-cpmk |
| 07 | Kelola Sub-CPMK (indikator saja) **[bagian 11; ERD V8 tersedia]** | PJMK | 06 | fitur/07-kelola-sub-cpmk | usecase/07-kelola-sub-cpmk |
| 08 | Kelola Kelas (buka kelas & tugaskan dosen pengampu) | Admin | 02, 05 | fitur/08-kelola-kelas | usecase/08-kelola-kelas |
| 09 | Kelola Peserta Kelas (menggantikan Ambil Kelas / KRS) | Dosen Pengampu MK (Dosen Koordinator mewarisi) | 01, 08 | fitur/09-kelola-peserta-kelas | usecase/09-kelola-peserta-kelas |
| 10 | Input Nilai Evaluasi **[desain: bagian 11; ERD V8 tersedia]** | Dosen Pengampu (dan PJMK) | 06, 09 | fitur/10-input-nilai | usecase/10-input-nilai |
| 11 | Laporan OBE / Rapor **[DITAHAN: ditunda]** | Mahasiswa | 10 | fitur/11-rapor-obe | usecase/11-rapor-obe |

Dasar dependensi baru: Kelola Mata Kuliah memilih Dosen Koordinator (FK `matakuliah.id_dosen_kordinator`) sehingga bergantung pada Kelola Dosen [ERD V8; AD: Kelola MK]; Kelola Pengguna mengubah email akun dosen/mahasiswa sehingga bergantung pada 01 dan 02 [Revisi - 8].
Penamaan slug berkas spec/UC disetujui Jaymin.
Perubahan bobot ke asesmen dikerjakan bertahap (keputusan Jaymin) dan kini mencakup fitur 06, 07, dan 10 (bagian 11). Fitur 11 (Rapor OBE) dan rumus capaian CPMK/CPL tetap ditahan. Dependensi fitur 10 diubah menjadi 06 dan 09, karena nilai kini di level asesmen, bukan Sub-CPMK.
Status pengerjaan dicatat di `tasks.md`, bukan di sini.

## 6. Aturan lintas fitur
Aturan domain yang tidak boleh dilanggar ada di `AGENTS.md`. Jangan diulang di sini.
`AGENTS.md` belum ada; pembuatannya ditunda (kata Jaymin: nanti). Sementara itu, aturan lintas modul yang sudah diputuskan ada di bagian 10 (A3).

## 7. Di luar cakupan
- Integrasi dengan sistem akademik yang sudah ada (pendaftaran peserta kelas, pengganti KRS, dibuat sebagai versi
  sederhana tanpa validasi kuota, prasyarat, dan jadwal) [template; sesuai ERD V8 yang tidak punya kolom kuota]
- [PERLU DIISI Jaymin: hal lain di luar cakupan, mis. evaluasi kurikulum prodi (APTIKOM Bagian B)?]

## 8. Keputusan desain dari bimbingan
| Tanggal | Keputusan | Dampak |
|---|---|---|
| 2026-11-12 | ERD tidak boleh diubah sebelum ada izin (disampaikan Jaymin) [Revisi - 13]. **Pembaruan 2026-11-14:** ERD V8 sudah jadi dan disetujui dosen pembimbing menurut Jaymin; penahanan ini gugur [Revisi - 14] | ERD V8 menjadi acuan nama kolom: `dosen.nip` VARCHAR(20) (K-2, K-8) dan `pengguna.is_active` (K-4b). Label UI tetap NIP |
| 2026-11-12 | Bootstrap 5.3.8; aset Adminator disalin ke proyek [Revisi - 13]. **Pembaruan 2026-11-17:** template Adminator digantikan AdminLTE 4 (baris 2026-11-17; Revisi - 19); Bootstrap 5.3.8 tetap | Tampilan mengikuti desain Figma yang meniru Adminator |
| 2026-11-13 | Bobot dipindah dari CPMK dan Sub-CPMK ke tabel `asesmen`; penilaian berhenti di level CPMK; nilai disimpan per asesmen di `nilai_asesmen`; Sub-CPMK hanya indikator. Menurut Jaymin disetujui pembimbing lewat "Revisi - 2" (nomor di catatan perubahan fitur di sesi lain; versi perubahan fitur dan PRD akan diberitahukan Jaymin) | Bagian 11. ERD V8: 12 tabel, 15 relasi (tersedia, disetujui pembimbing menurut Jaymin; Revisi - 14). Cakupan: fitur 06, 07, 10. Ditunda: Rapor OBE |
| [tanggal belum disebutkan] | Arahan pembimbing: tahun ajaran tidak ditambahkan ke sistem karena terlalu rumit [Jaymin] | Sistem tidak menegakkan penetapan di awal tahun ajaran; menjadi konvensi proses (KV-01). Perubahan bobot di tengah tahun menimpa baris yang sama (keterbatasan, bagian 11.6) |
| 2026-11-14 | `asesmen.teknik_penilaian` ENUM 4 nilai (tugas, quiz, uts, uas) dipakai **sementara**, mengikuti kebiasaan dosen SI UTM, dapat berubah (keputusan Jaymin, MA-03). Persetujuan pembimbing khusus bagian ini belum dinyatakan [Revisi - 14] | Perubahan ENUM kelak berarti perubahan struktur `asesmen`; hitung ulang terhadap batas 20% saat terjadi |
| 2026-11-17 | Template UI diganti dari Adminator ke AdminLTE 4 (berbasis Bootstrap 5, tanpa jQuery) [Revisi - 19]. Disetujui pembimbing pada 2026-11-17 (menurut Jaymin) | Hanya lapisan tampilan; ERD, aturan domain, dan spec fitur tidak berubah. Figma masih meniru Adminator dan tetap menjadi acuan; hasil di AdminLTE boleh sedikit berbeda, dan jika bertentangan PRD menang. Figma tetap dipakai apa adanya (keputusan Jaymin). Aset dipasang lewat npm, bukan disalin ke proyek. Versi AdminLTE: 4 |
| 2026-11-19 | Arahan pembimbing: Kelola CPMK dipegang **Admin** (pilih MK dulu, lalu aksi); Dosen Koordinator hanya **melihat** CPMK dan asesmen MK yang dikoordinirnya. Aturan umum CPMK tidak berubah [Log Revisi - 5] | UC tetap 11 (satu use case Kelola CPMK; aktor: Admin CRUD, Dosen Koordinator lihat; UC 18,2%). ERD tidak berubah. Teks KM-06 dan KN-16 disesuaikan. Fitur 06 diperbarui (KC-19, KF-CPMK-21). Kelola Sub-CPMK tetap di Dosen Koordinator |
| 2026-11-23 | Kelola Peserta Kelas menggantikan Ambil Kelas (KRS); pelebaran `kuliah.semester` ke VARCHAR(20) disetujui pembimbing menurut Jaymin [Log Revisi - 6, 7] | UC ≈ 22,7%; ERD berubah (tabel `kuliah`); fitur 09 ditulis ulang |
| [PERLU DIISI Jaymin] | keputusan bimbingan lain jika ada | |

## 9. Referensi
- Skema database: `docs/database.md`
- Use case: `docs/usecase/`
- Spec fitur dan PRD per fitur : `docs/fitur/`
- `docs/desain` - User Interface untuk SIM OBE
- `docs/Class Diagram SIM OBE.md` dan `docs/Activity Diagram SIM OBE.md` - informasi tambahan untuk Deskripsi Use Case Diagram dan Class Diagram

## 10. Konteks Bersama (Bagian A)
Bagian ini dipakai bersama oleh PRD tiap fitur. Penomoran A1-A9 dipertahankan agar rujukan dari PRD fitur tetap berlaku. Isi yang sudah ada di bagian 1-9 tidak diulang (AdminLTE dan Bootstrap 5.3.8 di bagian 3; aktor dan hak akses dasar di bagian 4; urutan pengerjaan di bagian 5; di luar cakupan di bagian 7; ERD tidak boleh diubah sebelum izin di bagian 8).
Sumber isi: PRD fitur akun v1.3 (Kelola Dosen, Kelola Mahasiswa, Kelola Pengguna, Login/Logout), disesuaikan dengan ERD Versi 8.

### A1. Stack dan konvensi (tambahan atas bagian 3)
- **Figma tetap menjadi acuan tampilan.** Template AdminLTE tidak boleh menambah fitur, menu, atau field di luar PRD. Hanya kerangka layout yang dipakai; halaman demo dan mode gelap AdminLTE tidak dipakai. Aset template harus kompatibel dengan Bootstrap 5.3.8; jika ada bagian yang memakai versi Bootstrap lain, agent melaporkannya dan tidak mencampur versi. [Ringan]
- **Keputusan terbuka (implementasi):** "Show N entries", pencarian, dan urutan kolom pada Figma lazimnya fitur plugin tabel JavaScript, sedangkan stack memakai Livewire. PRD hanya menetapkan perilakunya; cara implementasi belum diputuskan. Jangan memasang plugin tabel JavaScript di atas tabel Livewire sebelum diputuskan.
- **Nama tabel dan kolom:** snake_case, persis seperti ERD Versi 8 (lihat A4). Ejaan `kordinator` pada `matakuliah.id_dosen_kordinator` dan `nama_kls` pada `kelas` memang ejaan ERD Versi 8; agent tidak boleh membetulkannya sendiri. Class Diagram memakai `id_dosen_koordinator` dan `nama_kelas`; penyamaan masuk antrean CD (bagian 11.8).
- **Pemetaan «control» pada Livewire belum diputuskan.** Jangan menentukan struktur kelas (Controller/Service/Action) kecuali diminta; ikuti arahan terpisah.
- Versi perangkat: Laravel 13, PHP 8.5, MySQL (bagian 3). Versi Livewire 4 dan versi MySQL: 8.0.30.

### A2. Aktor dan hak akses (catatan tambahan atas bagian 4)
"Dosen Koordinator MK" dan "Dosen Pengampu MK" bukan nilai `role`. Keduanya ditentukan dari data: `matakuliah.id_dosen_kordinator` dan `kelas.id_dosen` [ERD]. Login dan Logout tidak ada di UC Versi 5; ditulis dengan asumsi opsi A (bukan use case, UC tidak berubah) dan menunggu konfirmasi Jaymin atau pembimbing.

Kelola CPMK dioperasikan Admin (`role` = admin); Dosen Koordinator hanya melihat CPMK dan asesmen MK yang dikoordinirnya [Log Revisi - 5].

### A3. Aturan lintas modul (dari AD)
Catatan: bagian ini dipindahkan ke `AGENTS.md` setelah berkas itu dibuat (keputusan Jaymin).
1. Saat data mahasiswa/dosen ditambah, sistem otomatis membuat akun di `pengguna`: `username` = email, `password` awal = NIM (mahasiswa) / NIP (dosen), `role` sesuai [AD: Kelola Mahasiswa langkah 9; AD: Kelola Dosen langkah 9].
2. Penghapusan mahasiswa/dosen yang sudah punya data terkait **tidak** menghapus baris; akun dinonaktifkan (soft delete), termasuk bila hanya ada baris `kuliah` berstatus `dibatalkan` [AD: langkah 27-30; Log Revisi - 6].
3. Perubahan email mengubah `username` akun terkait [AD: langkah 20-21].
4. Dosen yang dinonaktifkan **boleh** dipilih sebagai koordinator/pengampu baru di Kelola Mata Kuliah dan Kelola Kelas [Jaymin: P-DSN-2].

### A4. Ringkasan ERD Versi 8 (12 tabel, 15 relasi)
Nama tabel ditulis huruf kecil; kolom persis ERD Versi 8. PK = primary key, FK = foreign key. `deleted_at` = TIMESTAMP NULL (SoftDeletes Laravel).

| Tabel | Kolom |
|---|---|
| `pengguna` | `id_pengguna` INT PK · `username` VARCHAR(50) · `password` VARCHAR(255) · `role` ENUM(admin,dosen,mahasiswa) · `is_active` BOOLEAN |
| `mahasiswa` | `id_mhs` INT PK · `id_pengguna` INT FK · `nama_mhs` VARCHAR(100) · `nim` VARCHAR(50) |
| `dosen` | `id_dosen` INT PK · `id_pengguna` INT FK · `nip` VARCHAR(20) · `nama_dosen` VARCHAR(100) |
| `matakuliah` | `kode_mk` VARCHAR(15) PK · `id_dosen_kordinator` INT FK · `nama_mk` VARCHAR(100) · `sks` INT |
| `kelas` | `id_kelas` INT PK · `kode_mk` VARCHAR(15) FK · `id_dosen` INT FK · `nama_kls` VARCHAR(15) · `ruangan` VARCHAR(15) · `hari` VARCHAR(50) · `jam_mulai` DATETIME · `jam_selesai` DATETIME |
| `kuliah` | `id_kuliah` INT PK · `id_kelas` INT FK · `id_mhs` INT FK · `semester` VARCHAR(20) · `status_krs` VARCHAR(15) |
| `cpl` | `kode_cpl` VARCHAR(15) PK · `deskripsi_cpl` TEXT |
| `mk_cpl` | `id_mk_cpl` INT PK · `kode_mk` VARCHAR(15) FK · `kode_cpl` VARCHAR(15) FK |
| `cpmk` | `kode_cpmk` VARCHAR(15) PK · `kode_mk` VARCHAR(15) FK · `kode_cpl` VARCHAR(15) FK · `deskripsi_cpmk` TEXT · `deleted_at` TIMESTAMP NULL |
| `sub_cpmk` | `kode_sub_cpmk` VARCHAR(15) PK · `kode_cpmk` VARCHAR(15) FK · `indikator` TEXT · `deleted_at` TIMESTAMP NULL |
| `asesmen` | `id_asesmen` INT PK · `kode_cpmk` VARCHAR(15) FK · `teknik_penilaian` ENUM(tugas,quiz,uts,uas) (sementara, MA-03) · `bobot_persentase` FLOAT(10,2) · `deleted_at` TIMESTAMP NULL |
| `nilai_asesmen` | `id_nilai` INT PK · `id_asesmen` INT FK · `id_kuliah` INT FK · `nilai_angka` FLOAT(10,2) |

Relasi (semua 1 : 0..N kecuali dua yang 1 : 1): `pengguna` 1:1 `mahasiswa`; `pengguna` 1:1 `dosen`; `dosen` → `matakuliah` (koordinator); `dosen` → `kelas`; `matakuliah` → `kelas`; `matakuliah` → `mk_cpl`; `cpl` → `mk_cpl`; `matakuliah` → `cpmk`; `cpl` → `cpmk`; `cpmk` → `sub_cpmk`; `cpmk` → `asesmen`; `asesmen` → `nilai_asesmen`; `kuliah` → `nilai_asesmen`; `kelas` → `kuliah`; `mahasiswa` → `kuliah`.

Constraint (ERD V8): `asesmen` UNIQUE (`kode_cpmk`, `teknik_penilaian`); `nilai_asesmen` UNIQUE (`id_asesmen`, `id_kuliah`). `deleted_at` hanya pada `cpmk`, `asesmen`, `sub_cpmk`; `matakuliah` tidak memakai `deleted_at`. Kaskade soft delete ditulis eksplisit dalam satu transaksi; hapus permanen memakai `forceDelete`. Aturan "`kode_cpl` di `cpmk` harus ada di `mk_cpl` pada MK yang sama" ditegakkan di aplikasi, bukan lewat FK.

ERD V8 **sudah jadi dan disetujui dosen pembimbing menurut Jaymin** [Revisi - 14]. Perubahan terhadap V7: `dosen.nidn` → `dosen.nip` VARCHAR(20); `pengguna.is_Active` → `is_active`; `cpmk` dan `sub_cpmk` tanpa bobot dan `bentuk_evaluasi`, plus `deleted_at`; `asesmen` baru; `nilai_asesmen` menggantikan `nilai_sub_cpmk`; `kuliah.semester` VARCHAR(15) → VARCHAR(20) (Log Revisi - 7; persentase perubahan ERD belum dihitung ulang, lihat PRD fitur 09 bagian 9). Label UI tetap "NIP". Perkiraan perubahan ERD terhadap V7: ≈45,5% (rincian di 11.7); di atas batas 20% tetapi sudah disetujui pembimbing menurut Jaymin. Selama ERD V8 berlaku, ERD V8 menjadi sumber nama kolom final.

### A5. Modifikasi terhadap APTIKOM
- Modul administrasi akun (Kelola Mahasiswa, Kelola Dosen, Kelola Pengguna) dan Login/Logout tidak ditemukan di potongan pedoman (E.2, I.1-I.3, J.1-J.6). Dicatat **di luar cakupan pedoman**; tidak ada modifikasi dan tidak ada penyimpangan.
- Pembagian peran Kelola CPMK (Admin mengelola, Dosen Koordinator melihat; Log Revisi - 5): selaras. Pedoman menyebut Program Studi yang menentukan CPMK (Bagian I.1, hlm. 31) dan tidak mengatur siapa operatornya di sistem; bukan modifikasi dan bukan penyimpangan.
- **MA-01** (Input Nilai tidak dapat diakses sampai total bobot asesmen MK = 100; total < 100 boleh disimpan, KC-07a; APTIKOM menetapkan total 100, hlm. 50, 58): modifikasi disengaja, diputuskan Jaymin; belum dinyatakan disetujui pembimbing. **KV-01** (penetapan CPL, CPMK, Sub-CPMK, asesmen di awal tahun ajaran baru) adalah konvensi proses di luar sistem, bukan modifikasi APTIKOM; MA-02 dikeluarkan dari daftar.
- Modifikasi lain: belum ada yang tercatat. Aturan baru yang tampak berbeda dari pedoman harus ditanyakan dulu (disengaja atau tidak, diputuskan Jaymin atau pembimbing) sebelum dicatat.

### A6. Selisih antar-sumber (sudah diputuskan)
(AD/CD belum diperbarui; sumber kebenaran: UC/ERD + keputusan di A7.)
1. Email: AD memakai email; ERD tidak punya kolom email → K-1(a): email hanya disimpan sebagai `pengguna.username`.
2. Identitas dosen: AD "NIP", ERD V7/CD `nidn` → K-2: kolom diganti `dosen.nip` (ERD V8); label UI "NIP".
3. Nama akun admin: AD meminta nama, `pengguna` tidak punya kolom → K-3(a): field nama dihapus dari form admin.
4. Nilai awal akun baru → K-4: `is_active` = true.

### A7. Keputusan bersama

| ID | Keputusan |
|---|---|
| K-1 | Email disimpan hanya sebagai `pengguna.username` (tanpa kolom baru). Konsekuensi: email maksimal 50 karakter. |
| K-2 | `dosen.nidn` diganti `dosen.nip` di ERD V8 (disetujui pembimbing menurut Jaymin). Label UI: NIP. Agent memakai `dosen.nip` pada migration fitur 02. |
| K-3 | Akun admin tidak punya nama; form admin hanya email dan password. |
| K-4 | Nilai awal `is_active` akun baru = true. |
| K-4b | "Nonaktif" = `pengguna.is_active = false` saja (`mahasiswa`/`dosen` tidak punya kolom status). Penulisan `is_active` mengikuti ERD V8. |
| K-5 | Saat edit, NIM (mahasiswa) dan NIP (dosen) wajib unik juga. Satu pesan error gabungan untuk semua penyebab (isian kosong, email sudah dipakai, NIM/NIP sudah dipakai). |
| K-6 | Tampilan daftar, form, dan dialog mengikuti desain Figma (`UI_Login-kelola_dosen_dan_mhs_dan_kelola_pengguna.pdf`), dengan penyesuaian di A8. |
| K-7 | Non-fungsional: (a) password ter-hash (bawaan Laravel); (b) session bawaan Laravel (120 menit); (c) tanpa audit log; (d) target performa tidak ditetapkan. |
| K-8 | `dosen.nip` VARCHAR(20) (tipe dari keputusan Revisi - 7, ikut berlaku bersama K-2). Catatan [Sedang]: jika NIP 18 digit, 20 karakter cukup. |
| K-9 | **Migration dibuat per fitur** (bukan seluruh ERD Versi 8 sekaligus). Tabel dibuat saat fiturnya dikerjakan; tidak ada tabel atau kolom di luar ERD Versi 8. Pengecekan data terkait yang merujuk tabel yang belum ada ditunda sampai fitur tabel itu dikerjakan, dan agent mencatatnya di `tasks.md`: Kelola Mahasiswa → tabel `kuliah` (fitur 09); Kelola Dosen → `matakuliah` (fitur 05) dan `kelas` (fitur 08). Kelola CPL → `mk_cpl` (fitur 05) dan `cpmk` (fitur 06). Selama tabelnya belum ada, belum ada data terkait, sehingga hapus bersifat permanen. Saat fitur tabel itu selesai, pengecekan wajib ditambahkan dan diuji. |

**Masih PERLU DIISI Jaymin:**
- Tidak ada lagi (KT-02 sudah diputuskan sebagai K-9).

### A8. Desain UI (Figma) dan temuan
Desain Figma meniru Adminator; implementasi memakai AdminLTE 4 [Revisi - 19], sehingga hasilnya boleh sedikit berbeda. Jika bertentangan, PRD menang.

Sumber: `UI_Login-kelola_dosen_dan_mhs_dan_kelola_pengguna.pdf` (13 layar: login; Kelola Dosen: daftar, tambah, edit, konfirmasi hapus; Kelola Mahasiswa: daftar, tambah, edit, konfirmasi hapus; Kelola Pengguna: daftar, tambah akun admin, edit dan reset password, konfirmasi ubah status). Layout bersama: sidebar (menu), header, tombol Log Out di dasar sidebar.

| ID | Keputusan |
|---|---|
| F-1 | Program Studi **dihapus** dari desain (dialog hapus dosen, dialog hapus mahasiswa, info bar Edit Pengguna). Tidak ada perubahan ERD. |
| F-2 | "ID Akun" **dihapus**; baris admin di daftar pengguna tanpa sub-baris. Tidak ada perubahan ERD. |
| F-3 | Header menampilkan **email dan role**, avatar inisial dari email, dropdown hanya Logout. Tidak ada "Super Admin", foto, atau nama admin. Baris "Nama Pengguna" di dialog status hanya untuk dosen/mahasiswa. |
| F-4 | Semua label NIDN diganti **NIP**. |
| F-5 | Placeholder "(11 digit)" dan "(10 digit)" hanya contoh. Validasi NIM dan NIP: wajib terisi, unik, maksimal panjang kolom (NIM 50, NIP 20). Kata "(11 digit)"/"(10 digit)" disarankan dihapus dari placeholder. |
| F-6 | Teks dialog disesuaikan dengan aturan. Dialog hapus dosen: Status Riwayat "Aktif sebagai Koordinator MK & Pengampu N Kelas"; catatan sistem hanya menyebut koordinator MK dan pengampu kelas. Dialog hapus mahasiswa: "Terdaftar pada N kelas" (N = jumlah semua baris `kuliah`, semua semester). |
| F-7 | Elemen yang belum ada di desain memakai teks/pola default dari AD dan PRD (A9), bukan desain baru. Ikon aksi daftar pengguna: pensil + toggle. |

### A9. Teks dan pola default
Dipakai agent untuk elemen yang tidak ada di Figma. Baris "diturunkan" disusun Claude dari pola AD/desain, bukan dari jawaban Jaymin; boleh diubah kapan saja.

| Elemen | Teks / perilaku | Sumber |
|---|---|---|
| Tambah berhasil (mahasiswa, dosen) | 'Data berhasil disimpan' | [AD: Kelola Mahasiswa/Dosen 11] |
| Edit berhasil (mahasiswa, dosen) | 'Data berhasil diperbarui' | diturunkan dari pola AD modul lain |
| Hapus permanen berhasil | 'Data berhasil dihapus permanen' | [AD: 33] |
| Hapus ditolak karena riwayat (soft delete) | Mahasiswa: 'Data tidak bisa dihapus karena memiliki riwayat data, akun telah dinonaktifkan'. Dosen: 'Data tidak bisa dihapus karena memiliki riwayat tugas, akun telah dinonaktifkan' | [AD: 30] |
| Validasi gagal, form mahasiswa | 'Data tidak boleh kosong / email atau NIM sudah digunakan' | [AD: 23] + K-5; penambahan NIM diturunkan |
| Validasi gagal, form dosen | 'Data tidak boleh kosong / email atau NIP sudah digunakan' | [AD: 23] + K-5; penambahan NIP diturunkan |
| Pengguna: tambah/ubah/status berhasil | 'Akun admin berhasil dibuat'; 'Akun berhasil diperbarui'; 'Status akun berhasil diubah' | [AD: Kelola Pengguna 10, 20, 26] |
| Pengguna: validasi gagal | 'Data tidak boleh kosong'; 'Email sudah digunakan'; 'Email maksimal 50 karakter'; 'Password minimal 8 karakter' | [AD: 21]; [Jaymin: P-PGN-3]; pesan email diturunkan |
| Login gagal | 'username atau password salah' | [Jaymin: P-AUTH-3] |
| Login akun nonaktif | 'Akun Anda dinonaktifkan. Hubungi admin.' | [Jaymin: P-AUTH-7] |
| Dialog aktifkan akun | Judul 'Konfirmasi Perubahan Status Akun'; 'Yakin ingin mengaktifkan akun ini?'; 'Nonaktif → Aktif'; tombol Batal dan 'Aktifkan Akun' | diturunkan dari dialog Nonaktifkan di Figma |
| Status Riwayat tanpa riwayat | 'Tidak ada riwayat' | diturunkan |
| Ikon aksi daftar pengguna | Pensil (Edit & Reset Password) dan toggle (aktif/nonaktif) | [Figma] [Jaymin: F-7 b] |
| Jumlah entri per halaman | Pilihan 10, 25, 50, 100; default 10 | diturunkan |
| Daftar kosong | 'Tidak ada data' | diturunkan |
| Format email valid | Format email standar (validasi email bawaan Laravel), maksimal 50 karakter | diturunkan; 50 dari K-1 |
| Dashboard dosen, mahasiswa, dosen tanpa penugasan | Layout sama (sidebar menu per role, header, Log Out); area konten tanpa widget; dosen tanpa penugasan tanpa menu fitur | diturunkan; tidak ada sumber widget |


## 11. Perubahan Penilaian Berbasis Asesmen: Fitur 06 Kelola CPMK, 07 Kelola Sub-CPMK, 10 Input Nilai
Versi bagian: 1.4 (tidak ada PERLU DIISI tersisa) · Tanggal: 2026-11-14 · Dasar: UC V5 dan ERD V8 (disetujui pembimbing menurut Jaymin; ERD V7 = versi dasar proporsi); keputusan Jaymin di sesi penyusunan PRD.
Status ERD: **V8 tersedia** (Revisi - 14). Struktur data di bagian ini mengikuti ERD V8. Migration `asesmen`, `nilai_asesmen`, penghapusan kolom bobot, dan `deleted_at` mengikuti pola migration per fitur (K-9): dibuat saat fitur 06, 07, dan 10 dikerjakan.
Di luar cakupan: Rapor OBE (fitur 11) dan rumus capaian CPMK/CPL (ditunda).

### 11.1 Arti awalan kode
| Awalan | Arti | Isi |
|---|---|---|
| KC- | Kelola CPMK dan asesmen | KC-01, 02, 03, 06, 07a, 08, 09, 12, 14, 15, 16, 17, 18 |
| KS- | Kelola Sub-CPMK | KS-05, KS-13, KS-14, KS-15 |
| KN- | Input Nilai | KN-01 sampai KN-18 |
| KM- | Kelola MK (bagian CPL) | KM-01 sampai KM-06 (11.3) |
| KV- | Konvensi proses (di luar sistem) | KV-01 |
| BD- | Batasan desain | BD-01 (11.3) |
| MA- | Modifikasi APTIKOM | MA-01, MA-03 (MA-02 dikeluarkan) |

Padanan kode lama (PRD induk v0.11 memakai awalan KP-):
| Kode lama | Kode baru | Keterangan |
|---|---|---|
| KP-01, 02, 03, 06, 07a, 08, 09, 12, 14, 15 | KC-01, 02, 03, 06, 07a, 08, 09, 12, 14, 15 | Nomor sama |
| KP-05, KP-13 | KS-05, KS-13 | Nomor sama |
| KP-10 | KV-01 | Digabung dengan MA-02 |
| KP-07b | MA-01 | Diganti: mekanisme konkret (kelas tidak tampil di Input Nilai sampai total = 100) |
| KP-11 | tidak dipakai | Isi ("tidak ada UC baru") ada di 11.2 |
K-04 tidak pernah diterbitkan.

### 11.2 Ringkasan perubahan
- Bobot dipindah dari `cpmk` dan `sub_cpmk` ke tabel baru `asesmen` (teknik penilaian per CPMK). Penilaian berhenti di level CPMK [APTIKOM: Bagian J, Tabel 16-18, hlm. 48-61].
- Bobot CPMK = jumlah bobot asesmennya (dihitung, tidak disimpan).
- Sub-CPMK hanya CRUD: `kode_sub_cpmk`, `kode_cpmk`, `indikator`. Tidak punya bobot, nilai, atau pengaruh ke rapor. Sub-CPMK ada di Bagian I/RPS [APTIKOM: hlm. 34-41].
- Nilai disimpan per asesmen di `nilai_asesmen`, unik pada (`id_asesmen`, `id_kuliah`).
- Tidak ada use case baru dan jumlah UC tetap 11. Asesmen dikelola di form Tambah/Edit CPMK. Menurut Jaymin, UC tidak berubah.
- `deleted_at` = TIMESTAMP NULL, memakai SoftDeletes bawaan Laravel. Kaskade soft delete ditulis eksplisit dalam satu transaksi. Hapus permanen memakai forceDelete.
- Konvensi: snake_case; nilai ENUM snake_case.

### 11.3 Aturan yang mengikat agent

**Kelola CPMK dan asesmen (KC)**
| No | Aturan | Sumber |
|---|---|---|
| KC-01 | Tabel `asesmen`: `kode_cpmk`, `teknik_penilaian`, `bobot_persentase`. Unik pada (`kode_cpmk`, `teknik_penilaian`). | Revisi - 2 #1 |
| KC-02 | `teknik_penilaian` ENUM: `tugas`, `quiz`, `uts`, `uas`. **Sementara, bisa berubah** (MA-03). Menggantikan 6 nilai awal (`partisipasi`, `observasi`, `unjuk_kerja`, `tes_tulis_uts`, `tes_tulis_uas`, `tes_lisan`) sesuai Tabel 16 APTIKOM, hlm. 49. | ERD V8; [Revisi - 14]; [Jaymin: kebiasaan dosen SI UTM] |
| KC-03 | Satu teknik hanya sekali per CPMK. | Konvensi disepakati |
| KC-06 | Kolom `bobot_persentase` di `cpmk` dihapus. | Revisi - 2 #5 |
| KC-07a | Total bobot asesmen (CPMK yang belum di-soft delete) dalam satu MK: lebih dari 100 ditolak saat simpan. Kurang dari 100 boleh disimpan dan ditandai "belum lengkap". | Revisi - 2 #5; [APTIKOM: hlm. 50, 58] |
| KC-08 | Asesmen yang sudah bernilai: bobot boleh diubah, baris tidak boleh dihapus. | Revisi - 2 #6 |
| KC-09 | Hapus CPMK = soft delete. `asesmen` dan `sub_cpmk` di bawahnya ikut di-soft delete, eksplisit dan dalam satu transaksi (berhasil bersama atau gagal bersama). CPMK terhapus keluar dari total bobot MK dan dari rapor. | Revisi - 2 #8 |
| KC-12 | Penanda "belum lengkap" (total bobot MK < 100) hanya tampil di Kelola CPMK, **dan** sebagai peringatan untuk dosen pengampu di Input Nilai (KN-16). | Jaymin |
| KC-14 | Hapus baris asesmen yang belum bernilai (lewat form Edit CPMK) = hapus permanen (forceDelete). | Jaymin |
| KC-15 | Ubah bobot asesmen yang sudah bernilai wajib konfirmasi Ya/Tidak. Teks (disetujui Jaymin, tanpa tambahan peringatan): "Asesmen ini sudah memiliki nilai. Mengubah bobot akan mengubah capaian CPMK mahasiswa. Lanjutkan?" | Jaymin |
| KC-16 | Kode CPMK dibuat otomatis: `CPMK` + 2 digit angka CPL + 1 digit nomor urut per CPL (termasuk baris soft delete), maksimal 9 per CPL. Kode dan CPL terkunci saat Edit. Format dan batas 9 dikonfirmasi Jaymin (mengikuti pedoman). | Jaymin (Revisi - 15) |
| KC-17 | Asesmen bernilai: teknik terkunci (bobot boleh diubah dengan konfirmasi KC-15). Hapus CPMK yang memiliki asesmen bernilai memakai teks konfirmasi khusus. Bobot per asesmen > 0 dan ≤ 100. | Jaymin (Revisi - 15) |
| KC-18 | Teknik hapus CPMK mengikuti Kelola Mahasiswa dan **mengubah KC-09**: CPMK tanpa nilai (`nilai_asesmen`) dihapus permanen beserta `asesmen` dan `sub_cpmk`; CPMK bernilai di-soft delete (kaskade eksplisit, atomik). Nomor urut kode dihitung dari baris yang masih ada, termasuk soft delete; nomor yang dihapus permanen dipakai ulang. | Jaymin (Revisi - 17) |

**Kelola Sub-CPMK (KS)**
| No | Aturan | Sumber |
|---|---|---|
| KS-05 | Sub-CPMK hanya `kode_sub_cpmk`, `kode_cpmk`, `indikator`, `deleted_at`. Kolom `bobot_persentase` dan `bentuk_evaluasi` dihapus. | Revisi - 2 #4 |
| KS-13 | Hapus Sub-CPMK langsung = soft delete. | Jaymin |
| KS-14 | Kode Sub-CPMK dibuat otomatis: `Sub-CPMK` + angka kode CPMK + 1 digit nomor urut per CPMK (termasuk baris soft delete), maksimal 9. Kode terkunci saat Edit. Format dan batas 9 dikonfirmasi Jaymin (mengikuti pedoman). | Jaymin (Revisi - 15) |
| KS-15 | Teknik hapus Sub-CPMK mengikuti CPMK induk dan **mengubah KS-13**: induk tanpa nilai → permanen; induk bernilai → soft delete. | Jaymin (Revisi - 17) |

**Kelola MK, bagian CPL (KM)**
| No | Aturan | Sumber |
|---|---|---|
| KM-01 | `mk_cpl` diisi Admin di form Tambah/Edit MK: nol atau lebih CPL per MK. | Jaymin |
| KM-02 | Pemilihan CPL di Kelola MK termasuk maksud UC V5, bukan perubahan UC. | Jaymin |
| KM-03 | Satu CPMK terkait tepat satu CPL (`cpmk.kode_cpl` dipertahankan; wajib terisi, diturunkan). Satu CPL boleh dipakai beberapa CPMK (dikonfirmasi Jaymin; relasi `cpl` 1 : 0..N `cpmk` di ERD V7 dan V8). | Jaymin; [ERD: cpmk] |
| KM-04 | Dropdown "CPL terkait" di form CPMK hanya memuat CPL dari `mk_cpl` MK itu. | Jaymin |
| KM-05 | Edit MK: mencabut CPL ditolak bila masih ada CPMK aktif (belum di-soft delete) yang memakainya. Teks default (diturunkan): "CPL tidak dapat dicabut karena masih dipakai CPMK pada MK ini." | Jaymin |
| KM-06 | Input MK boleh tanpa CPL. Selama `mk_cpl` kosong, CPMK untuk MK itu belum bisa dibuat. Teks (disetujui Jaymin, Log Revisi - 5): "MK ini belum memiliki CPL. Tambahkan CPL pada Kelola Mata Kuliah." | Jaymin |

**Konvensi proses (KV), batasan desain (BD), dan modifikasi APTIKOM (MA)**
| No | Aturan | Sumber |
|---|---|---|
| KV-01 | Prodi menetapkan CPL, CPMK, Sub-CPMK, dan asesmen di awal tahun ajaran baru. **Sistem tidak menegakkan aturan ini**: sistem tidak menyimpan data tahun ajaran, sesuai arahan pembimbing agar tahun ajaran tidak ditambahkan (terlalu rumit). Secara teknis **Admin** (CPMK dan bobot asesmen) masih bisa mengubahnya di tengah tahun. Pengaman: KC-08 (asesmen bernilai tidak bisa dihapus) dan KC-15 (perubahan bobot asesmen bernilai wajib konfirmasi). Menggabungkan K-10, KP-01, MA-02; MA-02 dikeluarkan dari daftar modifikasi APTIKOM. | Jaymin; Log Revisi - 5 |
| MA-03 | `asesmen.teknik_penilaian` memakai ENUM 4 nilai (tugas, quiz, uts, uas) **sementara**, mengikuti kebiasaan dosen SI UTM dan dapat berubah. APTIKOM Tabel 16 memuat 6 teknik. **Diputuskan Jaymin; persetujuan pembimbing khusus bagian ini belum dinyatakan.** Perubahan ENUM kelak mengubah struktur `asesmen` (hitung ulang batas 20%). | [APTIKOM: Tabel 16, hlm. 49]; Jaymin |
| BD-01 | Tahun ajaran tidak ditambahkan ke sistem karena terlalu rumit (arahan pembimbing). Dasar KV-01. | Jaymin (dikonfirmasi); pembimbing |
| MA-01 | Input Nilai tidak dapat diakses (kelas tidak tampil) sampai total bobot asesmen MK = 100. **Modifikasi disengaja, diputuskan Jaymin; persetujuan pembimbing belum dinyatakan.** | [APTIKOM: hlm. 50, 58]; Jaymin |

**Input Nilai (KN)**
| No | Aturan |
|---|---|
| KN-01 | Alur: pilih Kelas yang diampu, dropdown CPMK, grid nilai. Dropdown Sub-CPMK dihapus. |
| KN-02 | Grid: baris = mahasiswa kelas itu; kolom = semua asesmen CPMK terpilih (maks. 4, sesuai ENUM `teknik_penilaian` dan UNIQUE per CPMK). |
| KN-03 | Hanya mahasiswa dengan `kuliah.status_krs` = `submitted` yang tampil. |
| KN-04 | Jalur Input dan Edit dipisah. Input = layar penuh seluruh mahasiswa x semua asesmen CPMK, satu tombol Simpan. Edit = pilih satu mahasiswa, ubah nilai semua asesmennya, satu tombol Simpan. |
| KN-05 | Boleh simpan sebagian sel. Sel kosong tetap kosong (tidak ada baris), bukan 0. |
| KN-06 | `nilai_angka` 0-100. Di luar rentang atau bukan angka: pesan "format nilai salah", tidak disimpan. |
| KN-07 | Kelas yang total bobot asesmen MK-nya belum 100 tidak muncul di daftar "Kelas yang diampu" (MA-01). |
| KN-08 | Nilai tersimpan di `nilai_asesmen` per (`id_asesmen`, `id_kuliah`). |
| KN-09 | Dropdown CPMK dan kolom grid hanya memuat CPMK dan asesmen yang belum di-soft delete. |
| KN-10 | Asesmen yang sudah bernilai tidak bisa dihapus, hanya bobotnya yang boleh diubah (KC-08; dikelola di Kelola CPMK). |
| KN-11 | Konteks di atas grid: kelas, MK, CPMK terpilih. Header kolom menampilkan teknik dan bobot, misal "UTS (30%)". |
| KN-12 | Jalur Input: sel yang sudah terisi dikunci; hanya sel kosong yang bisa diisi. |
| KN-13 | Jalur Edit: nilai hanya boleh diubah ke nilai lain; mengosongkan sel ditolak dengan pesan. |
| KN-14 | `nilai_asesmen` unik pada (`id_asesmen`, `id_kuliah`). Edit memperbarui baris yang ada. |
| KN-15 | CPMK tanpa asesmen disembunyikan dari dropdown CPMK. |
| KN-16 (baru) | Dosen pengampu mendapat peringatan di halaman Input Nilai untuk kelas yang tidak tampil karena total bobot asesmen MK belum 100 [Jaymin: "tambahkan peringatan juga ke dosen pengampu"]. Teks default (diturunkan): "Nilai belum dapat diinput untuk kelas berikut karena total bobot asesmen MK belum 100: [nama kelas, nama MK]. Hubungi Dosen Koordinator MK." Jika semua kelas yang diampu tersembunyi, halaman tetap tampil dengan peringatan ini. |
| KN-17 | Simpan grid atomik: satu sel tidak valid menolak seluruh simpan. Mahasiswa urut NIM menaik dengan paging. Kelas yang tersembunyi karena total bobot < 100 sepenuhnya tidak dapat diakses, termasuk untuk Edit (MA-01). | Jaymin (Revisi - 15) |
| KN-18 | Edit Nilai boleh mengisi sel yang kosong; sel terisi tidak boleh dikosongkan. Judul dan menu "Input Nilai" (bukan "Input Nilai Sub-CPMK"); dropdown "Pilih CPMK" menggantikan "Pilih Sub-CPMK". | Jaymin (Revisi - 16) |
| KC-19 (baru) | **Pembagian akses Kelola CPMK.** Semua fungsi kelola (Tambah, Edit, Hapus CPMK; kelola baris asesmen dan bobot) hanya untuk **Admin**, yang memilih MK dari seluruh MK lalu melakukan aksi. **Dosen Koordinator hanya melihat** (hanya-baca): satu tabel gabungan semua MK dengan `id_dosen_kordinator` = dosen login, kolom Mata Kuliah, Kode CPMK, Rumusan CPMK, serta Asesmen dan bobot per asesmen. Hanya CPMK dan asesmen yang belum di-soft delete. Tanpa CPL terkait, tanpa total bobot, tanpa penanda "belum lengkap", tanpa tombol Tambah/Ubah/Hapus. Aturan KC lain tidak berubah; hanya pelakunya. Dosen Pengampu tidak termasuk (asumsi; mewarisi hak lihat bila kelak diperluas, bukan sebaliknya). | Log Revisi - 5; Jaymin |

### 11.4 Data (ERD V8: 12 tabel, 15 relasi)
- **`asesmen` (baru):** PK `id_asesmen` INT; FK `kode_cpmk` VARCHAR(15); `teknik_penilaian` ENUM(tugas,quiz,uts,uas) (sementara, MA-03); `bobot_persentase` FLOAT(10,2); `deleted_at` TIMESTAMP NULL. UNIQUE (`kode_cpmk`, `teknik_penilaian`).
- **`nilai_asesmen` (menggantikan `nilai_sub_cpmk`):** PK `id_nilai` INT; FK `id_asesmen` INT; FK `id_kuliah` INT; `nilai_angka` FLOAT(10,2). `kuliah.status_krs` dibaca untuk KN-03.
- **`cpmk`:** hapus `bobot_persentase`; tambah `deleted_at` TIMESTAMP NULL.
- **`sub_cpmk`:** hapus `bobot_persentase` dan `bentuk_evaluasi`; tambah `deleted_at` TIMESTAMP NULL.
- **Relasi baru:** `cpmk` 1 : 0..N `asesmen`; `asesmen` 1 : 0..N `nilai_asesmen` (menggantikan `sub_cpmk` → `nilai_sub_cpmk`); `kuliah` → `nilai_asesmen` tetap.
- Hanya `cpmk`, `asesmen`, dan `sub_cpmk` yang memakai `deleted_at`; penonaktifan akun tetap memakai `pengguna.is_active` (K-4b).

### 11.5 Perilaku dan kriteria penerimaan

**Fitur 06 Kelola CPMK** (aktor: **Admin** untuk kelola; **Dosen Koordinator MK** untuk lihat, hanya MK dengan `matakuliah.id_dosen_kordinator` = dosen login) [UC V5; AD: Kelola CPMK; Log Revisi - 5]
- Alur Admin: pilih MK dari seluruh MK, daftar CPMK, Tambah / Edit / Hapus.
- Daftar CPMK (tampilan Admin) menampilkan bobot CPMK (jumlah bobot asesmen) dan penanda "belum lengkap".
- Form Tambah/Edit: rumusan CPMK, CPL terkait (dropdown satu pilihan, wajib terisi, hanya memuat CPL dari `mk_cpl` MK itu: KM-03, KM-04), dan baris asesmen (teknik + bobot).
- Validasi: data wajib terisi; tidak ada teknik ganda; total bobot MK <= 100. MK yang belum punya CPL di `mk_cpl` belum bisa diberi CPMK (KM-06).
- Hapus: konfirmasi Ya/Tidak, lalu hapus permanen atau soft delete sesuai KC-18.
- Tampilan Dosen Koordinator: hanya-baca sesuai KC-19 (detail di PRD fitur 06, KF-CPMK-21).
- Kriteria: simpan asesmen yang membuat total MK 101 ditolak; total 90 tersimpan dan penanda "belum lengkap" tampil; ubah bobot asesmen bernilai tanpa menekan "Ya" tidak mengubah data; hapus CPMK bernilai mengisi `deleted_at` pada `cpmk`, `asesmen`, dan `sub_cpmk`; Dosen Koordinator tidak dapat membuka halaman kelola maupun menjalankan aksi tulis (ditolak di sisi server); Admin dapat memilih MK mana pun.

**Fitur 07 Kelola Sub-CPMK** (aktor: Dosen Koordinator MK) [UC V5; AD: Kelola Sub-CPMK]
- Alur: pilih MK, pilih CPMK, daftar Sub-CPMK, Tambah / Edit / Hapus.
- Form hanya berisi indikator. Input bobot, bentuk evaluasi, dan validasi total 100% dihapus.
- Hapus: konfirmasi Ya/Tidak, lalu soft delete.
- Kriteria: form tidak memuat bobot dan bentuk evaluasi; hapus mengisi `deleted_at`, baris tidak hilang.

**Fitur 10 Input Nilai Evaluasi Mahasiswa** (aktor: Dosen Pengampu MK, Dosen Koordinator mewarisi; hanya kelas dengan `kelas.id_dosen` = dosen login) [UC: generalisasi; AD: Input Nilai]
- Perilaku sesuai KN-01 sampai KN-16.
- Kriteria: kelas dengan total bobot MK 90 tidak tampil dan dosen pengampu mendapat peringatan (KN-16); dengan 100 tampil; sel terisi tidak bisa diubah di jalur Input; di jalur Edit, mengosongkan sel ditolak.

### 11.6 Catatan sementara dan tindak lanjut
- **Keputusan `cpmk.kode_cpl` (Jaymin):** dipertahankan. Selaras pedoman: tiap CPMK diturunkan dari satu CPL (Tabel 12, hlm. 31-32; Tabel 14, hlm. 33-34) dan capaian CPL dihitung dari CPMK (Tabel 20, hlm. 65-66; Tabel L, hlm. 78). Keputusan sebelumnya "dropdown berisi semua CPL (sementara)" digantikan oleh KM-04.
- [Sedang] Menurunkan bobot asesmen bernilai bisa membuat total MK < 100, sehingga kelas hilang dari Input Nilai padahal nilainya ada. Teks KC-15 tetap seperti disetujui (tanpa tambahan peringatan); KN-16 hanya memberi tahu dosen pengampu.
- [Sedang] Perubahan CPMK/bobot di tahun ajaran baru menimpa baris yang sama, sehingga nilai tahun lalu terhitung dengan bobot baru. Dicatat sebagai keterbatasan; ditunda ke sesi kebijakan soft delete/pulihkan.
- [Ringan] `kode_cpmk` dan `kode_sub_cpmk` adalah PK, jadi kode yang sudah di-soft delete tidak bisa dipakai ulang. Validasi kode unik wajib ikut memeriksa baris yang sudah di-soft delete dan menampilkan pesan yang jelas ('kode sudah digunakan').
- Fitur pulihkan soft delete dan kebijakan soft delete umum: ditunda (Jaymin, 2026-11-14). Sejak Revisi - 17 keterbatasan UNIQUE `asesmen` dan kode yang terkunci **hanya berlaku untuk CPMK yang sudah bernilai** (di-soft delete); CPMK tanpa nilai dihapus permanen sehingga kodenya dan pasangan UNIQUE-nya bebas. Keterbatasan baru: CPMK yang di-soft delete menahan CPL-nya sehingga CPL itu tidak dapat dihapus.
- Penomoran: "Revisi - 2" adalah nomor di catatan perubahan fitur di sesi lain; versi perubahan fitur dan PRD akan diberitahukan Jaymin.

### 11.7 Proporsi perubahan (perkiraan, ERD V8 terhadap ERD V7 dan UC V5)
- **UC:** tidak berubah menurut Jaymin (0%; 11 use case). Catatan Claude: jika kriteria "fungsi di dalamnya ditambah atau dihapus" diterapkan, Kelola CPMK, Kelola Sub-CPMK, dan Input Nilai bisa dihitung 0,5 masing-masing (1,5/11 ≈ 13,6%). Keputusan 0% tetap berlaku. Pemilihan CPL di Kelola MK dinyatakan termasuk maksud UC V5 (KM-02).
- **ERD (11 tabel dasar):** `dosen` (`nidn` → `nip`) 0,5; `pengguna` (`is_Active` → `is_active`) 0,5; `cpmk` 0,5; `sub_cpmk` 0,5; `asesmen` baru 1; `nilai_asesmen` baru 1; `nilai_sub_cpmk` dihapus 1. Total 5/11 ≈ **45,5%** (≈40,9% bila penggantian nama `is_active` tidak dihitung).
  - Di atas batas 20%. Sudah disetujui pembimbing menurut Jaymin (ERD V8, Revisi - 14); tidak ditandai sebagai pelanggaran. Dokumen ERD V8 menulis `pengguna` sebagai "tetap" karena hanya penulisan nama; angka di sini memakai aturan penghitungan project.
  - Perubahan `teknik_penilaian` (MA-03) kelak berarti perubahan struktur `asesmen` dan dihitung ulang.

### 11.8 Antrean pembaruan AD/CD (tertunda)
- AD Kelola CPMK: baris asesmen, validasi total MK, hapus menjadi soft delete.
- AD Kelola Sub-CPMK: buang bobot, bentuk evaluasi, dan validasi 100%.
- AD Input Nilai: dropdown CPMK, grid, dua jalur, cek total bobot, filter `status_krs`, peringatan KN-16.
- AD Kelola MK: pemilihan CPL (`mk_cpl`) di form Tambah/Edit, penolakan mencabut CPL yang dipakai CPMK (KM-05).
- CD: tambah `Asesmen`; `Nilai_Sub_CPMK` menjadi `Nilai_Asesmen`; `CPMK` dan `Sub_CPMK` tanpa bobot; tambah `deleted_at`; `Dosen.nidn` menjadi `nip`; `Pengguna.is_active`; samakan `id_dosen_koordinator` dan `nama_kelas` dengan `id_dosen_kordinator` dan `nama_kls` di ERD V8.

### 11.9 PERLU DIISI Jaymin
Tidak ada. KM-04 menggantikan keputusan "semua CPL (sementara)", KM-03 dikonfirmasi (satu CPL boleh punya beberapa CPMK), dan teks KC-15 tetap tanpa tambahan peringatan.