# Addendum PRD Induk: Fitur Catatan Bimbingan (Desember 2026)

- **Versi:** draf 0.1
- **Tanggal:** 2026-12-16
- **Dasar:** UC V5 (versi dasar) + keputusan Revisi - 23, 24, 25 (nomor usulan; log di knowledge berhenti di Revisi - 22). ERD V9 (mk_cpmk, disetujui Revisi - 13) + satu perubahan kolom (bagian 3).
- **Status dokumen:** PRD induk yang saya ketahui terakhir v1.5 dan tidak tersedia saat addendum ini ditulis. Addendum hanya memuat perubahan. Untuk bagian yang disebut di sini, addendum yang berlaku bila bertentangan dengan induk.

## 1. Cakupan
Empat fitur dari catatan bimbingan 2026-12-15, ditambah dua dampaknya.

| No | Fitur | PRD |
|---|---|---|
| 1 | Capaian CPMK per kelas | PRD-rekap-capaian-kelas.md |
| 2 | Import peserta kelas dari Excel (+ pembuatan mahasiswa tanpa akun) | PRD-perubahan-peserta-kelas-import.md |
| 3 | Export capaian CPMK per kelas (.xlsx) | PRD-rekap-capaian-kelas.md |
| 4 | Rapor OBE per mahasiswa dalam PDF | PRD-perubahan-rapor-pdf.md |

Di luar cakupan: integrasi sistem akademik, verifikasi kebenaran NIM terhadap sumber resmi, batas lulus, import data selain peserta kelas, export selain capaian per kelas.

## 2. Hak akses (perubahan)
| Fungsi | Aktor | Sumber |
|---|---|---|
| Kelola CPMK (CRUD penuh, asesmen, bobot, pulihkan, hapus permanen) | Dosen Koordinator MK; Admin tidak punya akses | [Revisi - 23] |
| Import peserta kelas | Dosen Pengampu kelas itu (`kelas.id_dosen` = dosen login) | [UC: Kelola Peserta Kelas][Revisi - 24] |
| Rekap capaian kelas + export | Dosen Pengampu (kelasnya); Dosen Koordinator (semua kelas MK yang ia koordinir) | [Revisi - 24] |
| Rekap capaian angkatan | Admin (tidak berubah) | [Revisi - 15, 21, 22] |
| Unduh PDF rapor | Mahasiswa, hanya miliknya | [Revisi - 24] |
| Mengisi email mahasiswa tanpa akun (membuat akun) | Admin | [Revisi - 25] |

Otorisasi wajib ditegakkan di server pada setiap halaman, aksi, dan unduhan. Menyembunyikan menu tidak cukup.

## 3. Perubahan data (satu-satunya)
- `mahasiswa.id_pengguna`: boleh `NULL` [Revisi - 25] [ERD: Mahasiswa].
  - Indeks unik tetap (MySQL mengizinkan banyak `NULL` pada indeks unik). Foreign key ke `pengguna` tetap.
  - Nama ERD berikutnya: usulan **V10** (PERLU DIISI DELBY: konfirmasi penamaan).
- Tidak ada tabel baru. Capaian, rekap, export, dan PDF dihitung saat diminta dan tidak disimpan.
- Semua kode yang membaca `mahasiswa` lalu `pengguna` harus null-safe. Query rekap dan rapor tidak boleh memakai inner join ke `pengguna`, supaya mahasiswa tanpa akun tidak hilang dari hasil.

## 4. Rumus capaian (rujukan bersama semua PRD)
Sumber: [KONTEKS bagian 5, fitur 11][Revisi - 14, 16, 18, 19][APTIKOM: Tabel G hlm. 68, Tabel L hlm. 78-79].

1. Skor asesmen = `nilai_angka` × `bobot_persentase` ÷ 100.
2. Skor CPMK seorang mahasiswa pada satu MK = jumlah skor asesmen yang sudah dinilai.
3. Bobot CPMK yang dihitung = jumlah `bobot_persentase` asesmen yang sudah dinilai (bukan seluruh asesmen).
4. Capaian CPMK (%) = skor CPMK ÷ bobot yang dihitung × 100.
5. Asesmen yang di-soft delete: bila mahasiswa itu punya nilai, tetap dihitung; bila tidak punya nilai, diabaikan untuk mahasiswa itu [Revisi - 14, 19].
6. Capaian **sementara** (ditandai `*`): masih ada asesmen aktif yang belum dinilai untuk mahasiswa itu pada CPMK itu.
7. Tidak ada nilai sama sekali pada CPMK itu: tampil `-`.
8. Format angka: koma desimal, maksimal satu desimal, tanpa nol yang tidak perlu (contoh `42,5`, `30`, `75%`) [Revisi - 14 s.d. 16, keputusan 2026-12-14].
9. Hanya peserta berstatus `submitted` yang dihitung pada rekap kelas.

## 5. Konvensi
- Nama tabel dan kolom `snake_case`. Ejaan `kordinator` dan `nama_kls` di database tetap seperti ERD.
- Teks antarmuka bahasa Indonesia. Pola tampilan mengikuti halaman yang sudah ada (Show 10/25/50/100, pencarian, pagination Bootstrap kustom, tanpa tooltip pada kode).
- Nama file unduhan hanya berisi huruf, angka, spasi, `.`, `_`, `-`. Karakter lain (misal `/` pada semester) diganti `-`.

## 6. Teks pesan yang terdampak pemindahan Kelola CPMK (usulan, belum disetujui)
- Pesan di Input Nilai yang mengakhiri dengan "Hubungi Admin." (KN-16): bobot kini dipegang Koordinator. Usulan: "Hubungi Dosen Koordinator MK."
- Pesan di Kelola CPMK yang menyuruh "Tambahkan CPL pada Kelola Mata Kuliah" (KM-06, pemulihan CPMK): Koordinator tidak punya akses Kelola Mata Kuliah. Usulan: "Hubungi Admin."
- PERLU DIISI DELBY: setujui atau ganti kedua teks di atas.

## 7. Keputusan terbuka (arsitektur, jangan diputuskan sendiri oleh agent)
1. **Library Excel** (baca dan tulis .xlsx) dan **library PDF**. Agent mengusulkan kandidat beserta hasil cek kompatibilitas dengan Laravel 13 dan PHP 8.5, lalu menunggu persetujuan Delby sebelum menginstal.
2. **Grafik radar di PDF**: bergantung kemampuan library PDF. Bila tidak bisa dirender, hentikan dan laporkan opsi. Jangan menghilangkan grafik secara diam-diam.
3. **Penyimpanan sementara pratinjau import**: yang penting data pratinjau tidak boleh bisa dimanipulasi dari sisi klien dan semuanya divalidasi ulang saat simpan (lihat PRD import).
4. Pemetaan BCE sudah diputuskan: view Blade = boundary, komponen Livewire = control, model = entity [Revisi - 12].

## 8. Urutan pengerjaan
1. Migration `id_pengguna` nullable + pemeriksaan null-safe di seluruh kode (KF-MHS-20 s.d. 24). Alasan: semua fitur lain bergantung padanya.
2. Import peserta kelas (KF-PESERTA-20 s.d. 28).
3. Rekap capaian kelas (KF-RKPK-01 s.d. 06, 08).
4. Export rekap kelas (KF-RKPK-07).
5. Rapor PDF (KF-RPR-20 s.d. 26).

## 9. Modifikasi terhadap APTIKOM (tambahan, usulan catatan)
| Kode | Modifikasi | Alasan | Persetujuan pembimbing |
|---|---|---|---|
| (nomor PERLU DIISI) | Rekap capaian kelas memakai rata-rata capaian, bukan persentase lulus | Pedoman mendefinisikan capaian agregat sebagai persentase mahasiswa lulus (hlm. 66); batas lulus belum ditetapkan | belum dinyatakan |
| (nomor PERLU DIISI) | Mahasiswa dapat dibuat tanpa akun lewat import peserta | NIM di daftar dosen bisa belum terdaftar | belum dinyatakan |

Sumber lain tetap: Tabel G (hlm. 68), Tabel L (hlm. 78-79), portofolio mata kuliah (hlm. 82). Format file import/export tidak ditemukan di potongan pedoman.

## 10. Status persetujuan dan PRD yang kedaluwarsa
- Proporsi perubahan kumulatif (perkiraan): **UC ≈ 36,4%** (4/11), **ERD ≈ 63,6%** (7/11). Keduanya di atas 20% [Kritis]. Persetujuan pembimbing yang tercatat baru untuk UC 31,8% dan ERD 59,1%. Perubahan terbaru belum dinyatakan disetujui.
- PRD yang perlu diperbarui karena addendum ini: PRD induk (bagian aktor, ringkasan ERD, hak akses), PRD 01 Mahasiswa, PRD 06 Kelola CPMK (aktor), PRD 09 Peserta Kelas, PRD 10 Input Nilai (teks KN-16), PRD 11 Rapor OBE, dan PRD capaian angkatan (menyatu dengan use case Lihat Rekap Capaian).

## 11. PERLU DIISI DELBY (ringkas)
1. Penamaan ERD V10 dan kode modifikasi APTIKOM.
2. Teks pesan pada bagian 6.
3. Versi PRD induk yang berlaku dan konfirmasi nomor Revisi - 23, 24, 25.