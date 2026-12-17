## PRD Modul — Rapor OBE
### 1. Tujuan
Mahasiswa melihat capaian CPL miliknya sendiri, dihitung dari nilai asesmen pada MK yang diambil, dan ditampilkan sebagai matriks MK × CPL beserta grafik [UC: Rdocs/usecase/11-rapor-obe.md] [AD: Rapor OBE Mahasiswa 8-9].

### 2. Aktor dan hak akses
Mahasiswa saja, dan hanya untuk data miliknya sendiri [UC: Rapor OBE]. Admin, Dosen Koordinator MK, dan Dosen Pengampu MK tidak memiliki akses ke fitur ini di UC Versi 5.

### 3. Kebutuhan fungsional

| ID | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-RPR-01 | Mahasiswa dapat membuka menu "Rapor OBE" | [UC: Rapor OBE] [AD: Rapor OBE Mahasiswa 2] | Jika Mahasiswa memilih menu, halaman Rapor OBE tampil. Menu hanya muncul untuk role mahasiswa |
| KF-RPR-02 | Hanya Mahasiswa yang dapat mengakses fitur ini, dan hanya data miliknya. Mahasiswa dikenali dari akun login: `pengguna.id_pengguna` → `mahasiswa.id_pengguna` → `mahasiswa.id_mhs` | [UC] [ERD: pengguna, mahasiswa] | Pengguna non-mahasiswa ditolak. Mahasiswa tidak dapat melihat rapor mahasiswa lain, termasuk lewat manipulasi parameter permintaan |
| KF-RPR-03 | Sistem mengambil semua nilai asesmen milik mahasiswa: `nilai_asesmen` yang `id_kuliah`-nya milik `id_mhs` tersebut, beserta `asesmen` (`bobot_persentase`, `kode_cpmk`), `cpmk` (`kode_cpl`, `kode_mk`), dan `kuliah` (`id_kelas` → `kelas.kode_mk`). Sub-CPMK **tidak** dipakai dalam perhitungan | [AD: Rapor OBE Mahasiswa 3] [ERD: nilai_asesmen, asesmen, cpmk, kuliah, kelas] [Revisi - 23] | Tidak ada query ke `sub_cpmk` untuk nilai. Selisih dengan AD (yang masih menyebut "nilai Sub-CPMK"): lihat bagian 5 |
| KF-RPR-04 | Jika mahasiswa belum punya satu pun `nilai_asesmen`, tampil pesan 'Data nilai belum tersedia' dan proses selesai tanpa matriks dan grafik | [AD: Rapor OBE Mahasiswa 4, 11] | Mahasiswa baru atau tanpa nilai melihat pesan tersebut, tanpa error |
| KF-RPR-05 | Skor asesmen = `nilai_angka` × `asesmen.bobot_persentase` ÷ 100. Skor maksimal asesmen = `bobot_persentase` | [APTIKOM: Tabel G, hlm. 68] [Revisi - 23] | Nilai 75 pada asesmen berbobot 40 menghasilkan skor 30 dari maksimal 40 |
| KF-RPR-06 | Capaian CPMK per MK = Σ skor asesmen pada CPMK itu ÷ Σ bobot asesmen yang sudah dinilai pada CPMK itu × 100%. Asesmen yang belum punya `nilai_asesmen` dilewati dari pembilang **dan** penyebut | [AD: Rapor OBE Mahasiswa 5] [APTIKOM: Tabel 19 hlm. 64; Tabel G hlm. 68] [Revisi - 23] | Asesmen tanpa nilai tidak menurunkan capaian (tidak dihitung 0) |
| KF-RPR-07 | Capaian CPL per MK = Σ skor semua asesmen pada CPMK milik MK itu yang berkode CPL tersebut ÷ Σ bobot asesmen yang sudah dinilai pada CPMK-CPMK itu × 100%. Pemetaan CPMK ke CPL memakai `cpmk.kode_cpl` | [AD: Rapor OBE Mahasiswa 6] [ERD: cpmk.kode_cpl] [APTIKOM: Tabel 20 hlm. 65-66] [Revisi - 23] | Sel matriks MK × CPL hanya terisi bila MK itu punya CPMK untuk CPL tersebut; selain itu tampil tanda "-" |
| KF-RPR-08 | **Capaian CPL gabungan lintas MK** = Σ skor diperoleh semua MK ÷ Σ bobot maksimal semua MK × 100%. **Bukan** rata-rata persentase per MK | [AD: Rapor OBE Mahasiswa 7] [APTIKOM: Tabel L hlm. 78-79] [Revisi - 23] | Lihat contoh verifikasi di bagian 4 |
| KF-RPR-09 | **Matriks (Figma).** Kartu berjudul "Capaian CPL per Mata Kuliah". Kolom = CPL yang punya minimal satu capaian pada mahasiswa itu, berlabel `kode_cpl` apa adanya (mis. CPL01; contoh "CPL-1" di desain hanya contoh). Baris = setiap mata kuliah yang punya nilai (`matakuliah.nama_mk`; MK tidak disaring berdasarkan CPL). Sel = capaian MK itu untuk CPL tersebut (KF-RPR-07) dengan 1 desimal dan koma (contoh "84,0%"); sel tanpa CPMK untuk CPL itu tampil "-". Baris terakhir berlabel "Capaian CPL Gabungan" berisi capaian gabungan per CPL (KF-RPR-08) | [AD: Rapor OBE Mahasiswa 8] [Figma: Rapor OBE - Capaian CPL Mahasiswa] [Jaymin: P-RPR-5, FR-1 (a), FR-2 (a), FR-3 (a)] | CPL tanpa satu pun capaian tidak muncul sebagai kolom; setiap MK bernilai muncul sebagai baris; label baris total tidak memuat kata "Rata-rata" |
| KF-RPR-10 | **Grafik (Figma).** Kartu berjudul "Grafik Capaian CPL" berisi grafik **radar**: satu sumbu per CPL yang tampil di matriks, skala 0-100 (garis bantu 20, 40, 60, 80, 100), tiap sumbu berlabel `kode_cpl` dan capaian gabungan (KF-RPR-08, 1 desimal berkoma), legenda di bawah grafik berteks "Capaian CPL (%)". Jika CPL yang punya capaian kurang dari 3, grafik tidak digambar dan kartu menampilkan keterangan "Grafik tampil jika minimal 3 CPL memiliki capaian"; matriks tetap tampil | [AD: Rapor OBE Mahasiswa 8-9] [Figma: Rapor OBE - Capaian CPL Mahasiswa] [Jaymin: P-RPR-5, FR-1 (a), FR-4 (a)] | Nilai tiap titik radar sama dengan baris Capaian CPL Gabungan; dengan 2 CPL bercapaian, keterangan tampil dan tidak ada galat |
| KF-RPR-11 | Rapor bersifat baca-saja dan dihitung setiap halaman dibuka dari data terkini. Sistem tidak menyimpan hasil capaian di tabel mana pun dan tidak menambah tabel | [ERD V8: tidak ada tabel capaian] [AD: Rapor OBE Mahasiswa 9-10] | Setelah dosen mengubah nilai, rapor yang dibuka ulang menampilkan angka baru. Tidak ada migration baru untuk fitur ini |
| KF-RPR-12 | **Cakupan data.** Rapor menghitung semua baris `kuliah` milik mahasiswa yang punya `nilai_asesmen`, apa pun `status_krs` dan apa pun `semester` (kumulatif semua semester, tanpa filter). Jika satu `kode_mk` punya lebih dari satu `kuliah` (mengulang MK), hanya `kuliah` terbaru yang punya `nilai_asesmen` yang dihitung; definisi "terbaru" = `id_kuliah` terbesar di antara kuliah bernilai untuk `kode_mk` itu [Jaymin: P-RPR-6 (a)] | [Jaymin: P-RPR-1 (a), P-RPR-2 (a), P-RPR-3 (b)] [Revisi - 24] [APTIKOM: hlm. 66] | Kuliah berstatus draft yang sudah punya nilai tetap dihitung. Dua kuliah untuk MK yang sama: nilai kuliah lama tidak masuk skor maupun penyebut |
| KF-RPR-13 | **CPMK dan asesmen soft delete ikut dihitung.** Query membaca baris `cpmk` dan `asesmen` yang `deleted_at`-nya terisi (SoftDeletes Laravel: `withTrashed`), karena nilainya adalah riwayat mahasiswa | [Jaymin: P-RPR-4 (a)] [ERD: cpmk.deleted_at, asesmen.deleted_at] [Revisi - 24] | CPMK yang di-soft delete setelah bernilai tetap muncul di capaian CPL mahasiswa dengan skor dan bobot aslinya |
| KF-RPR-14 | **Layout halaman (Figma).** Judul halaman "Rapor OBE"; menu samping berisi Dashboard, KRS, Rapor OBE, Log Out (menu menyesuaikan role, mengikuti fitur 00). Header akun menampilkan email dan role dengan avatar inisial (keputusan F-3 dan FM-6 s.d. FM-12 sebelumnya); **tanpa** nama program studi (F-1) dan tanpa foto (tidak ada kolom foto di ERD V8). Contoh nama, NIM, prodi, dan foto di desain diabaikan | [Figma: Rapor OBE - Capaian CPL Mahasiswa] [Revisi - 9 (F-1, F-3)] [Revisi - 19 (FM-6 s.d. FM-12)] | Header tidak menampilkan prodi atau foto; label menu sama dengan fitur lain |
| KF-RPR-15 | **Penanda capaian sementara.** Sebuah sel matriks diberi penanda "sementara" bila ada asesmen pada CPMK-CPMK yang membentuk sel itu (MK dan CPL yang sama, pada kuliah yang dihitung) yang belum punya `nilai_asesmen`, kecuali asesmen yang sudah di-soft delete dan tidak punya nilai (KF-PRB-01). Sel Capaian CPL Gabungan diberi penanda bila ada sel penyusunnya yang bersifat sementara. Di bawah matriks tampil keterangan penanda: "Capaian sementara: masih ada asesmen yang belum dinilai" (teks usulan Claude, boleh diubah). Bentuk penanda (ikon atau teks) memakai pola default karena tidak ada di Figma | [Revisi - 23 (asesmen belum dinilai dilewati)] [Jaymin: FR-5 (a)] [KF-PRB-01] | Contoh: CPMK berbobot 40 dengan asesmen 15 (nilai 80) dan 25 (belum dinilai) menampilkan "80,0%" dengan penanda; setelah asesmen kedua dinilai penanda hilang |

### 4. Aturan bisnis
- **Rumus** (Revisi - 23, selaras APTIKOM Tabel L hlm. 78-79): capaian = Σ skor diperoleh ÷ Σ skor maksimal × 100%, dijumlahkan lintas MK sebelum dibagi. Skor maksimal sebuah asesmen = `bobot_persentase`-nya.
- Total bobot asesmen dalam satu MK = 100, sehingga bobot CPMK = jumlah bobot asesmen di dalamnya (dikonfirmasi Jaymin) [APTIKOM: Tabel 18 hlm. 59-61]. Kelas dengan total bobot < 100 tersembunyi dari Input Nilai, sehingga tidak ada `nilai_asesmen` untuk MK itu dan MK itu otomatis tidak ikut dihitung [Revisi - 15].
- Asesmen yang belum dinilai dilewati dari pembilang dan penyebut, sehingga capaian bersifat **sementara** sampai semua asesmen terisi. Aturan ini **tidak diatur** pedoman (Tabel L mengasumsikan semua nilai lengkap): dicatat sebagai modifikasi terhadap APTIKOM, persetujuan pembimbing belum dinyatakan [Revisi - 23].
- **Cakupan data** (Revisi - 24): semua kuliah yang punya nilai, semua status KRS, semua semester; MK yang diulang hanya dihitung dari kuliah terbaru; CPMK dan asesmen soft delete ikut dihitung (KF-RPR-12, KF-RPR-13).
- **Penanda sementara** (Revisi - 26): angka yang dihitung dengan melewati asesmen belum dinilai ditandai "sementara" di sel matriks dan di baris gabungan (KF-RPR-15).
- Rapor hanya level individu. Rekap agregat angkatan dan batas kelulusan CPL minimum di luar cakupan sistem [APTIKOM: hlm. 66, 78] [Revisi - 23].
- **Contoh verifikasi 1 (Tabel L, hlm. 78-79):** CPL01 dari MK01 (CPMK011 maks 40, CPMK012 maks 60) dan MK02 (CPMK013 maks 45, CPMK014 maks 55). Skor Mahasiswa 1: 30 + 50 + 30 + 40 = 150 dari 200. Capaian CPL01 = 75%.
- **Contoh verifikasi 2 (membedakan jumlah skor dari rata-rata):** MK-A skor 80 dari maksimal 100 (80%), MK-B skor 10 dari maksimal 20 (50%). Capaian gabungan = (80 + 10) ÷ (100 + 20) = **75%**, bukan 65%.
- **Contoh verifikasi 3 (asesmen belum dinilai):** satu CPMK berbobot 40 punya dua asesmen, 15 (nilai 80 → skor 12) dan 25 (belum dinilai). Capaian CPMK sementara = 12 ÷ 15 = 80%, bukan 12 ÷ 40 = 30%.

### 5. Data
Fitur ini hanya membaca; tidak ada tabel atau kolom baru. Nama persis dari ERD V8:

| Tabel | Kolom yang dibaca | Dipakai untuk |
|---|---|---|
| `pengguna` | `id_pengguna` | Mengenali akun login |
| `mahasiswa` | `id_mhs`, `id_pengguna`, `nim`, `nama_mhs` | Memetakan akun ke mahasiswa; identitas di header rapor |
| `kuliah` | `id_kuliah`, `id_kelas`, `id_mhs`, `semester`, `status_krs` | Menentukan MK yang diambil (tanpa filter status/semester; MK diulang: KF-RPR-12) |
| `kelas` | `id_kelas`, `kode_mk` | Menghubungkan kuliah ke MK |
| `matakuliah` | `kode_mk`, `nama_mk` | Label baris matriks |
| `cpmk` | `kode_cpmk`, `kode_mk`, `kode_cpl`, `deleted_at` | Pemetaan CPMK ke MK dan CPL (baris soft delete ikut dibaca: KF-RPR-13) |
| `asesmen` | `id_asesmen`, `kode_cpmk`, `bobot_persentase`, `deleted_at` | Bobot asesmen (skor maksimal) |
| `nilai_asesmen` | `id_asesmen`, `id_kuliah`, `nilai_angka` | Nilai 0-100 per asesmen per kuliah |
| `cpl` | `kode_cpl`, `deskripsi_cpl` | Label kolom matriks |

**Selisih dengan artefak lama (terkait antrean AD/CD, bukan temuan baru):** AD Rapor OBE langkah 3 dan 5 masih menyebut "nilai Sub-CPMK" (ERD V8 tidak lagi punya nilai di `sub_cpmk`); langkah 7 masih "rata-rata". Class Diagram V6 masih memakai `Nilai_Sub_CPMK` dan metode `hitungNilaiCPMK(id_mhs)` / `hitungCapaianCPL(id_mhs)` / `lihatRaporOBE()` dengan rumus lama.

### 6. Perilaku saat gagal
- Tidak ada nilai sama sekali: pesan 'Data nilai belum tersedia' (KF-RPR-04) [AD: Rapor OBE Mahasiswa 11].
- Sel MK × CPL tanpa CPMK: tampil "-" (KF-RPR-07).
- Kurang dari 3 CPL bercapaian: grafik diganti keterangan, matriks tetap tampil (KF-RPR-10).
- Akses oleh non-mahasiswa: ditolak (KF-RPR-02). Teks penolakan mengikuti pola fitur 00 Autentikasi & RBAC (PRD induk).
- Teks pesan untuk kegagalan sistem (mis. galat saat menghitung): PERLU DIISI, lihat P-RPR-5.

### 7. Di luar cakupan
Rekap agregat angkatan (% mahasiswa lulus per CPL), batas kelulusan CPL minimum, akses Admin/Dosen ke rapor mahasiswa, penyimpanan hasil capaian ke database, ekspor atau cetak rapor (tidak ada di UC Versi 5), perubahan nilai dari halaman ini, dan Login/Logout.

### 8. PERLU DIISI khusus modul
Tidak ada pertanyaan terbuka. Semua butir sudah diputuskan: P-RPR-1 sampai P-RPR-4 (Revisi - 24); P-RPR-5 dan P-RPR-6 (Revisi - 25); FR-1 sampai FR-5 (Revisi - 26).

Catatan: (1) teks keterangan penanda sementara pada KF-RPR-15 adalah usulan Claude; (2) bentuk penanda, keadaan kosong 'Data nilai belum tersedia', dan teks pesan galat memakai pola default karena tidak ada di Figma; (3) aturan yang tidak diatur APTIKOM dan perlu dicatat di "Modifikasi terhadap APTIKOM" PRD induk: asesmen belum dinilai dilewati, kuliah terbaru untuk MK diulang, CPMK/asesmen soft delete ikut dihitung. Persetujuan pembimbing belum dinyatakan.