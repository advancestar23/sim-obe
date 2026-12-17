# PRD Parsial: Tanda Capaian Sementara dan Teks Dialog CPMK

- **Versi:** 1.0
- **Tanggal:** 2026-12-10
- **Dasar:** kode `master` commit 9c61913, ERD V8, Use Case tidak berubah
- **Fitur terdampak:** 06 Kelola CPMK, 11 Rapor OBE, Pemulihan Data Terhapus
- **Mengubah:** KF-RPR-15, KF-CPMK-12, KF-CPMK-20, KF-TRH-03

## 1. Tujuan
1. Mahasiswa tidak mendapat tanda capaian sementara (*) akibat asesmen terhapus yang tidak pernah ia ikuti.
2. Teks dialog hapus dan pulihkan CPMK sesuai dengan perilaku rapor.

## 2. Aktor dan hak akses
Tidak berubah. Admin mengelola CPMK; Mahasiswa melihat rapor miliknya.

## 3. Kebutuhan fungsional

### KF-PRB-01 Asesmen terhapus tanpa nilai diabaikan
Asesmen yang sudah soft delete **dan** tidak punya `nilai_asesmen` pada kuliah yang dihitung tidak dianggap "belum dinilai". [Revisi - 19] [mengubah KF-RPR-15]

Kriteria penerimaan:
- Mahasiswa yang semua asesmen aktifnya sudah dinilai tidak mendapat tanda *, walaupun MK itu punya asesmen terhapus tanpa nilai.
- Tanda * tidak muncul di sel matriks maupun di baris Capaian CPL Gabungan.

### KF-PRB-02 Perilaku yang tidak berubah
- Asesmen soft delete yang punya nilai tetap dihitung dalam skor dan skor maksimal. [KF-RPR-13]
- Asesmen aktif yang belum dinilai tetap dilewati dari perhitungan dan memicu tanda *. [KF-RPR-06, KF-RPR-15]

### KF-PRB-03 Dialog hapus CPMK yang sudah bernilai
Teks persis: [Revisi - 16] [mengubah KF-CPMK-20]

> CPMK ini memiliki asesmen yang sudah bernilai. CPMK akan dipindahkan ke tab Terhapus dan bobotnya tidak dihitung dalam total bobot MK, tetapi nilainya tetap dihitung di rapor mahasiswa. Lanjutkan?

Dialog hapus untuk CPMK tanpa nilai tidak berubah.

### KF-PRB-04 Dialog pulihkan CPMK
Teks persis: [Revisi - 16] [mengubah KF-TRH-03]

> Pulihkan CPMK [kode]? CPMK dan asesmennya akan kembali aktif dan dihitung dalam total bobot MK.

## 4. Data
Tidak ada tabel, kolom, atau migration baru. Dibaca: `asesmen.deleted_at`, `nilai_asesmen.id_asesmen`, `nilai_asesmen.id_kuliah`.

## 5. Di luar cakupan
- Rumus capaian.
- Aturan hapus, pulihkan, dan hapus permanen.
- Capaian CPMK di rapor, capaian per angkatan, dan pemindahan Kelola CPMK.

## 6. Dokumen repo yang perlu disesuaikan
| File | Bagian |
|---|---|
| `docs/fitur/11-rapor-obe.md` | KF-RPR-15: tambah pengecualian KF-PRB-01 |
| `docs/fitur/06-kelola-cpmk.md` | KF-CPMK-12: hapus pernyataan bahwa CPMK keluar dari rapor; ganti teks dialog di bagian 6 |
| `docs/fitur/PRD-parsial-pemulihan-data-terhapus.md` | KF-TRH-03: ganti teks dialog |

## 7. Pertanyaan terbuka
Tidak ada.