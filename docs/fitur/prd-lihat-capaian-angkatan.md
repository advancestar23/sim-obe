# PRD Modul: Lihat Capaian Angkatan

- **Versi:** 1.0
- **Tanggal:** 2026-12-11
- **Dasar:** Use Case dengan use case baru (Revisi - 15, diagram belum diperbarui), ERD V9 (`mk_cpmk`, Revisi - 10 dan 13)
- **Prasyarat:** branch `feat/cpmk-multi-mk` sudah digabung, dan PRD Parsial "Tanda Capaian Sementara dan Teks Dialog CPMK" sudah dikerjakan

## 1. Tujuan
Admin melihat persentase mahasiswa satu angkatan yang lulus di tiap CPL dan CPMK. [APTIKOM: J.5, hlm. 66]

## 2. Aktor dan hak akses
Hanya Admin. Dosen dan Mahasiswa ditolak di sisi server (403). [Revisi - 15]

## 3. Kebutuhan fungsional

| Kode | Kebutuhan | Sumber | Kriteria penerimaan |
|---|---|---|---|
| KF-CPA-01 | Menu Admin membuka halaman "Lihat Capaian Angkatan" | [Revisi - 15] | Menu hanya tampil untuk Admin; akses URL oleh role lain ditolak |
| KF-CPA-02 | Admin memilih angkatan. Angkatan = 2 digit awal `mahasiswa.nim` (22 = 2022). Pilihan hanya angkatan yang ada di data | [Revisi - 15] | NIM berawalan 22 masuk angkatan 2022. Tidak ada kolom baru |
| KF-CPA-03 | Dua tab: CPL dan CPMK, memakai pilihan angkatan yang sama | [Revisi - 21] | Pindah tab tidak mengubah angkatan |
| KF-CPA-04 | Tabel ringkasan: Kode, Bernilai, Sementara, Dihitung, Lulus, Persentase | [Revisi - 18, 20] | Tidak ada daftar atau nama mahasiswa |
| KF-CPA-05 | Tab CPMK: satu baris per `kode_cpmk`, digabung lintas MK | [Revisi - 21] | CPMK yang dipakai 2 MK tampil satu baris |
| KF-CPA-06 | Tab CPMK dapat disaring per CPL; pilihan awal "Semua CPL" | [Revisi - 17, 21] | Filter berlaku untuk grafik dan tabel |
| KF-CPA-07 | Grafik radar persentase lulus di atas tabel, skala 0-100 | [Revisi - 22] | Nilai tiap titik sama dengan kolom Persentase |
| KF-CPA-08 | Radar tampil jika minimal 3 baris punya persentase | [Revisi - 22] | Jika kurang, tampil pesan dan tabel tetap ada |
| KF-CPA-09 | Keterangan cara membaca di bawah radar | [Revisi - 16, 22] | Teks sesuai bagian 5 |
| KF-CPA-10 | Batas lulus dibaca dari konfigurasi, awalnya kosong | [Revisi - 17] | Jika kosong: Lulus dan Persentase "-", radar tidak digambar |

## 4. Aturan bisnis

### 4.1 Capaian per mahasiswa
Harus sama dengan Rapor OBE [KF-RPR-05 s.d. 08, 12, 13; KF-PRB-01]:
- Capaian = jumlah skor / jumlah bobot asesmen yang sudah dinilai x 100%, dijumlahkan lintas MK sebelum dibagi.
- MK yang diulang: hanya kuliah terbaru yang punya nilai.
- CPMK dan asesmen soft delete yang punya nilai ikut dihitung.
- Asesmen soft delete tanpa nilai diabaikan.

### 4.2 Ringkasan, per CPL atau per CPMK
| Kolom | Definisi |
|---|---|
| Bernilai | Mahasiswa angkatan itu yang punya capaian pada kode tersebut |
| Sementara | Bagian dari Bernilai yang masih punya asesmen aktif belum dinilai |
| Dihitung | Bernilai - Sementara |
| Lulus | Dihitung yang capaiannya mencapai batas lulus |
| Persentase | Lulus / Dihitung x 100%. Jika Dihitung = 0, tampil "-" |

Baris hanya muncul jika Bernilai lebih dari 0.

### 4.3 Batas lulus
```php
// config/obe.php
return [
    'batas_lulus_cpl' => null,   // menunggu bimbingan
    'batas_lulus_cpmk' => null,  // menunggu bimbingan
];
```

### 4.4 Contoh verifikasi (batas uji 60, bukan angka resmi)
| Mahasiswa | Capaian CPL01 | Status |
|---|---|---|
| A | 75% | lengkap |
| B | 55% | lengkap |
| C | 80% | sementara |
| D | tanpa nilai | - |

Hasil: Bernilai 3, Sementara 1, Dihitung 2, Lulus 1, Persentase 50%.

## 5. Teks tampilan
- Cara membaca (CPL): "Setiap sudut mewakili satu CPL. Makin jauh titik dari pusat, makin besar persentase mahasiswa angkatan ini yang lulus."
- Cara membaca (CPMK): sama, kata "CPL" diganti "CPMK".
- Keterangan tabel: "Berdasarkan mata kuliah yang sudah dinilai. Capaian sementara tidak dihitung."

## 6. Data (hanya baca, tanpa migration)
| Tabel | Kolom |
|---|---|
| `mahasiswa` | `id_mhs`, `nim` |
| `kuliah` | `id_kuliah`, `id_mhs`, `id_kelas` |
| `kelas` | `id_kelas`, `kode_mk` |
| `mk_cpmk` | `id_mk_cpmk`, `kode_mk`, `kode_cpmk`, `deleted_at` |
| `cpmk` | `kode_cpmk`, `kode_cpl` |
| `cpl` | `kode_cpl` |
| `asesmen` | `id_asesmen`, `id_mk_cpmk`, `bobot_persentase`, `deleted_at` |
| `nilai_asesmen` | `id_asesmen`, `id_kuliah`, `nilai_angka` |

Nama kolom `mk_cpmk` diambil dari catatan rancangan, bukan dari kode. Agent mencocokkannya dengan migration.

## 7. Ketentuan teknis
- Satu angkatan bisa berisi banyak mahasiswa: ambil data sekaligus, tanpa query berulang per mahasiswa.
- Hasil dihitung saat halaman dibuka, tidak disimpan.

## 8. Di luar cakupan
Daftar capaian per mahasiswa, target minimal Prodi, pengubahan batas lulus lewat aplikasi, ekspor.

## 9. Modifikasi terhadap APTIKOM
- Asesmen belum dinilai dilewati dari perhitungan (persetujuan pembimbing belum dinyatakan).
- Capaian sementara tidak dihitung di rekap (diputuskan Delby).

## 10. PERLU DIKONFIRMASI DELBY
Agent memakai nilai default sampai ada jawaban.

| No | Pertanyaan | Default |
|---|---|---|
| 1 | Nama menu "Lihat Capaian Angkatan"? | Ya |
| 2 | Lulus jika capaian sama dengan batas? | Ya (lebih besar atau sama) |
| 3 | Mahasiswa dengan akun nonaktif ikut dihitung? | Ya |
| 4 | Angkatan terpilih saat halaman dibuka? | Angkatan terbaru |
| 5 | Pesan radar jika kurang dari 3 | "Grafik tampil jika minimal 3 data memiliki persentase" |
| 6 | Angka batas lulus CPL dan CPMK (bimbingan) | Kosong |