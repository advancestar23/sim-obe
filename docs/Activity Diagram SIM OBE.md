# Activity Diagram SIM OBE

Konversi dari `Activity_Diagram_SIM_OBE.xml` (draw.io) menjadi markdown. Setiap diagram berisi **alur aktivitas bernomor per swimlane** dan **diagram Mermaid**. Nomor langkah (**1**, **2**, …) sama pada daftar dan diagram; tanda ◇ menandakan percabangan (decision).

## Daftar Isi

1. [Kelola CPL](#1-kelola-cpl)
2. [Kelola CPMK](#2-kelola-cpmk)
3. [Kelola Mata Kuliah](#3-kelola-mata-kuliah)
4. [Kelola Mahasiswa](#4-kelola-mahasiswa)
5. [Kelola Dosen](#5-kelola-dosen)
6. [Kelola Pengguna](#6-kelola-pengguna)
7. [KRS](#7-krs)
8. [Kelola Kelas](#8-kelola-kelas)
9. [Kelola Sub-CPMK](#9-kelola-sub-cpmk)
10. [Input Nilai Sub-CPMK](#10-input-nilai-sub-cpmk)
11. [Rapor OBE Mahasiswa](#11-rapor-obe-mahasiswa)

## 1. Kelola CPL

*Halaman draw.io: `AD Kelola CPL` · Swimlane: Admin, Sistem*

### Alur Aktivitas

**Admin**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola Data CPL → **3**
- **4.** Pilih Aksi? ◇ — Tambah → **5**; tanpa label → **14**
- **5.** Klik Tambah → **6**
- **7.** Mengisi form rumusan CPL → **8**
- **14.** Pilih Data? ◇ — Edit → **15**; Hapus → **22**
- **15.** Klik Edit → **16**
- **17.** Mengisi form edit rumusan CPL → **18**
- **22.** Klik Hapus → **23**
- **24.** Klik Ya → **25**
- **27.** Klik Tidak → **3**

**Sistem**

- **3.** Tampil halaman daftar data CPL → **4**
- **6.** Tampil Form Input CPL → **7**
- **8.** Valid? ◇ — Ya → **9**; Tidak → **13**
- **9.** Simpan data CPL di tabel CPL → **10**
- **10.** Tampil pesan 'Data berhasil disimpan' → **11**
- **11.** Tampil daftar data terbaru → **12**
- **12.** *Selesai*
- **13.** Tampil pesan error → **6**
- **16.** Tampil form edit data → **17**
- **18.** Valid? ◇ — Ya → **19**; Tidak → **21**
- **19.** Update data CPL di tabel CPL → **20**
- **20.** Tampil pesan 'Data berhasil diperbarui' → **11**
- **21.** Tampil pesan 'Data tidak boleh kosong' → **16**
- **23.** Tampil pesan konfirmasi hapus ◇ — Ya → **24**; Tidak → **27**
- **25.** Hapus data CPL dari tabel CPL → **26**
- **26.** Tampil pesan 'Data berhasil dihapus' → **11**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Admin"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola Data CPL"]
    N4{"Pilih Aksi?"}
    N5["Klik Tambah"]
    N7["Mengisi form rumusan CPL"]
    N14{"Pilih Data?"}
    N15["Klik Edit"]
    N17["Mengisi form edit rumusan CPL"]
    N22["Klik Hapus"]
    N24["Klik Ya"]
    N27["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil halaman daftar data CPL"]
    N6["Tampil Form Input CPL"]
    N8{"Valid?"}
    N9["Simpan data CPL di tabel CPL"]
    N10["Tampil pesan 'Data berhasil disimpan'"]
    N11["Tampil daftar data terbaru"]
    N12(("Selesai")):::se
    N13["Tampil pesan error"]
    N16["Tampil form edit data"]
    N18{"Valid?"}
    N19["Update data CPL di tabel CPL"]
    N20["Tampil pesan 'Data berhasil diperbarui'"]
    N21["Tampil pesan 'Data tidak boleh kosong'"]
    N23{"Tampil pesan konfirmasi hapus"}
    N25["Hapus data CPL dari tabel CPL"]
    N26["Tampil pesan 'Data berhasil dihapus'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 -->|Tambah| N5
  N4 --> N14
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Ya| N9
  N8 -->|Tidak| N13
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N13 --> N6
  N14 -->|Edit| N15
  N14 -->|Hapus| N22
  N15 --> N16
  N16 --> N17
  N17 --> N18
  N18 -->|Ya| N19
  N18 -->|Tidak| N21
  N19 --> N20
  N20 --> N11
  N21 --> N16
  N22 --> N23
  N23 -->|Ya| N24
  N23 -->|Tidak| N27
  N24 --> N25
  N25 --> N26
  N26 --> N11
  N27 --> N3
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 2. Kelola CPMK

*Halaman draw.io: `AD Kelola CPMK` · Swimlane: Dosen Koordinator MK, Sistem*

### Alur Aktivitas

**Dosen Koordinator MK**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola Data CPMK → **3**
- **4.** Pilih MK → **5**
- **6.** Pilih Aksi? ◇ — Tambah → **7**; tanpa label → **16**
- **7.** Klik Tambah → **8**
- **9.** Mengisi form rumusan CPMK, Pilih CPL terkait dan bobot CPMK → **10**
- **16.** Pilih Data? ◇ — Edit → **17**; Hapus → **24**
- **17.** Klik Edit → **18**
- **19.** Mengisi form edit rumusan CPMK atau bobot CPMK → **20**
- **24.** Klik Hapus → **25**
- **26.** Klik Ya → **27**
- **29.** Klik Tidak → **5**

**Sistem**

- **3.** Tampil daftar MK yang dikoordinir → **4**
- **5.** Tampil daftar CPMK untuk MK dipilih → **6**
- **8.** Tampil Form Input CPMK → **9**
- **10.** Valid? ◇ — Ya → **11**; Tidak → **15**
- **11.** Simpan data CPMK di tabel CPMK dan pemetaan CPL_CPMK → **12**
- **12.** Tampil pesan 'Data berhasil disimpan' → **13**
- **13.** Tampil daftar data terbaru → **14**
- **14.** *Selesai*
- **15.** Tampil pesan error → **8**
- **18.** Tampil form edit data → **19**
- **20.** Valid? ◇ — Ya → **21**; Tidak → **23**
- **21.** Update data CPMK di tabel CPMK dan pemetaan CPL_CPMK → **22**
- **22.** Tampil pesan 'Data berhasil diperbarui' → **13**
- **23.** Tampil pesan 'Data tidak boleh kosong' → **18**
- **25.** Tampil pesan konfirmasi hapus ◇ — Ya → **26**; Tidak → **29**
- **27.** Hapus data CPMK dari tabel CPMK → **28**
- **28.** Tampil pesan 'Data berhasil dihapus' → **13**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Dosen Koordinator MK"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola Data CPMK"]
    N4["Pilih MK"]
    N6{"Pilih Aksi?"}
    N7["Klik Tambah"]
    N9["Mengisi form rumusan CPMK, Pilih CPL terkait dan bobot CPMK"]
    N16{"Pilih Data?"}
    N17["Klik Edit"]
    N19["Mengisi form edit rumusan CPMK atau bobot CPMK"]
    N24["Klik Hapus"]
    N26["Klik Ya"]
    N29["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil daftar MK yang dikoordinir"]
    N5["Tampil daftar CPMK untuk MK dipilih"]
    N8["Tampil Form Input CPMK"]
    N10{"Valid?"}
    N11["Simpan data CPMK di tabel CPMK dan pemetaan CPL_CPMK"]
    N12["Tampil pesan 'Data berhasil disimpan'"]
    N13["Tampil daftar data terbaru"]
    N14(("Selesai")):::se
    N15["Tampil pesan error"]
    N18["Tampil form edit data"]
    N20{"Valid?"}
    N21["Update data CPMK di tabel CPMK dan pemetaan CPL_CPMK"]
    N22["Tampil pesan 'Data berhasil diperbarui'"]
    N23["Tampil pesan 'Data tidak boleh kosong'"]
    N25{"Tampil pesan konfirmasi hapus"}
    N27["Hapus data CPMK dari tabel CPMK"]
    N28["Tampil pesan 'Data berhasil dihapus'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 --> N5
  N5 --> N6
  N6 -->|Tambah| N7
  N6 --> N16
  N7 --> N8
  N8 --> N9
  N9 --> N10
  N10 -->|Ya| N11
  N10 -->|Tidak| N15
  N11 --> N12
  N12 --> N13
  N13 --> N14
  N15 --> N8
  N16 -->|Edit| N17
  N16 -->|Hapus| N24
  N17 --> N18
  N18 --> N19
  N19 --> N20
  N20 -->|Ya| N21
  N20 -->|Tidak| N23
  N21 --> N22
  N22 --> N13
  N23 --> N18
  N24 --> N25
  N25 -->|Ya| N26
  N25 -->|Tidak| N29
  N26 --> N27
  N27 --> N28
  N28 --> N13
  N29 --> N5
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 3. Kelola Mata Kuliah

*Halaman draw.io: `AD Kelola MK` · Swimlane: Admin, Sistem*

### Alur Aktivitas

**Admin**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola Data Mata Kuliah → **3**
- **4.** Pilih Aksi? ◇ — Tambah → **5**; tanpa label → **14**
- **5.** Klik Tambah → **6**
- **7.** Mengisi form MK & Tentukan Dosen Koordinator MK → **8**
- **14.** Pilih Data? ◇ — Edit → **15**; Hapus → **22**
- **15.** Klik Edit → **16**
- **17.** Mengisi form edit MK & Dosen Koordinator → **18**
- **22.** Klik Hapus → **23**
- **24.** Klik Ya → **25**
- **27.** Klik Tidak → **3**

**Sistem**

- **3.** Tampil halaman daftar Mata Kuliah → **4**
- **6.** Tampil Form Input MK & Koordinator MK → **7**
- **8.** Valid? ◇ — Ya → **9**; Tidak → **13**
- **9.** Simpan data MK di tabel MK → **10**
- **10.** Tampil pesan 'Data berhasil disimpan' → **11**
- **11.** Tampil daftar data terbaru → **12**
- **12.** *Selesai*
- **13.** Tampil pesan error → **6**
- **16.** Tampil form edit data → **17**
- **18.** Valid? ◇ — Ya → **19**; Tidak → **21**
- **19.** Update data MK di tabel MK → **20**
- **20.** Tampil pesan 'Data berhasil diperbarui' → **11**
- **21.** Tampil pesan 'Data tidak boleh kosong' → **16**
- **23.** Tampil pesan konfirmasi hapus ◇ — Ya → **24**; Tidak → **27**
- **25.** Hapus MK dari tabel MK → **26**
- **26.** Tampil pesan 'Data berhasil dihapus' → **11**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Admin"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola Data Mata Kuliah"]
    N4{"Pilih Aksi?"}
    N5["Klik Tambah"]
    N7["Mengisi form MK & Tentukan Dosen Koordinator MK"]
    N14{"Pilih Data?"}
    N15["Klik Edit"]
    N17["Mengisi form edit MK & Dosen Koordinator"]
    N22["Klik Hapus"]
    N24["Klik Ya"]
    N27["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil halaman daftar Mata Kuliah"]
    N6["Tampil Form Input MK & Koordinator MK"]
    N8{"Valid?"}
    N9["Simpan data MK di tabel MK"]
    N10["Tampil pesan 'Data berhasil disimpan'"]
    N11["Tampil daftar data terbaru"]
    N12(("Selesai")):::se
    N13["Tampil pesan error"]
    N16["Tampil form edit data"]
    N18{"Valid?"}
    N19["Update data MK di tabel MK"]
    N20["Tampil pesan 'Data berhasil diperbarui'"]
    N21["Tampil pesan 'Data tidak boleh kosong'"]
    N23{"Tampil pesan konfirmasi hapus"}
    N25["Hapus MK dari tabel MK"]
    N26["Tampil pesan 'Data berhasil dihapus'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 -->|Tambah| N5
  N4 --> N14
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Ya| N9
  N8 -->|Tidak| N13
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N13 --> N6
  N14 -->|Edit| N15
  N14 -->|Hapus| N22
  N15 --> N16
  N16 --> N17
  N17 --> N18
  N18 -->|Ya| N19
  N18 -->|Tidak| N21
  N19 --> N20
  N20 --> N11
  N21 --> N16
  N22 --> N23
  N23 -->|Ya| N24
  N23 -->|Tidak| N27
  N24 --> N25
  N25 --> N26
  N26 --> N11
  N27 --> N3
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 4. Kelola Mahasiswa

*Halaman draw.io: `AD Kelola MHS` · Swimlane: Admin, Sistem*

### Alur Aktivitas

**Admin**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola Data Mahasiswa → **3**
- **4.** Pilih Aksi? ◇ — Tambah → **5**; tanpa label → **15**
- **5.** Klik Tambah → **6**
- **7.** Mengisi form tambah mahasiswa (Nama, NIM & email) → **8**
- **15.** Pilih Data? ◇ — Edit → **16**; Hapus → **24**
- **16.** Klik Edit → **17**
- **18.** Mengisi form edit mahasiswa (Nama, NIM, dan email) → **19**
- **24.** Klik Hapus → **25**
- **26.** Klik Ya → **27**
- **34.** Klik Tidak → **3**

**Sistem**

- **3.** Tampil halaman daftar data mahasiswa → **4**
- **6.** Tampil Form Input Mahasiswa → **7**
- **8.** Valid, NIM dan email unik ◇ — Ya → **9**; Tidak → **14**
- **9.** Generate akun pengguna otomatis (username=Email, password=NIM, role=mahasiswa) → **10**
- **10.** Simpan data mahasiswa di tabel MHS dan pengguna → **11**
- **11.** Tampilkan pesan data berhasil disimpan → **12**
- **12.** Tampil daftar data terbaru → **13**
- **13.** *Selesai*
- **14.** Tampil pesan error → **6**
- **17.** Tampil form edit data → **18**
- **19.** Valid & email unik jika email dirubah? ◇ — Ya → **20**; Tidak → **23**
- **20.** Email berubah? ◇ — Ya → **21**; Tidak → **22**
- **21.** Update username & data MHS ikut email baru di tabel MHS dan pengguna → **12**
- **22.** Update data Mahasiswa di tabel MHS → **12**
- **23.** Tampilkan pesan data tidak boleh kosong / email sudah digunakan → **17**
- **25.** Tampil pesan konfirmasi hapus data ◇ — Ya → **26**; Tidak → **34**
- **27.** Mahasiswa memiliki Nilai / KRS? ◇ — Ya → **28**; Tidak → **31**
- **28.** Nonaktifkan data mahasiswa → **29**
- **29.** Soft delete akun → **30**
- **30.** Tampilkan pesan data tidak bisa dihapus karena memiliki riwayat data, akun telah dinonaktifkan → **12**
- **31.** Hapus data MHS dari tabel MHS → **32**
- **32.** Hapus data pengguna MHS dari tabel pengguna → **33**
- **33.** Tampil pesan 'Data berhasil dihapus permanen' → **12**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Admin"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola Data Mahasiswa"]
    N4{"Pilih Aksi?"}
    N5["Klik Tambah"]
    N7["Mengisi form tambah mahasiswa (Nama, NIM & email)"]
    N15{"Pilih Data?"}
    N16["Klik Edit"]
    N18["Mengisi form edit mahasiswa (Nama, NIM, dan email)"]
    N24["Klik Hapus"]
    N26["Klik Ya"]
    N34["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil halaman daftar data mahasiswa"]
    N6["Tampil Form Input Mahasiswa"]
    N8{"Valid, NIM dan email unik"}
    N9["Generate akun pengguna otomatis (username=Email, password=NIM, role=mahasiswa)"]
    N10["Simpan data mahasiswa di tabel MHS dan pengguna"]
    N11["Tampilkan pesan data berhasil disimpan"]
    N12["Tampil daftar data terbaru"]
    N13(("Selesai")):::se
    N14["Tampil pesan error"]
    N17["Tampil form edit data"]
    N19{"Valid & email unik jika email dirubah?"}
    N20{"Email berubah?"}
    N21["Update username & data MHS ikut email baru di tabel MHS dan pengguna"]
    N22["Update data Mahasiswa di tabel MHS"]
    N23["Tampilkan pesan data tidak boleh kosong / email sudah digunakan"]
    N25{"Tampil pesan konfirmasi hapus data"}
    N27{"Mahasiswa memiliki Nilai / KRS?"}
    N28["Nonaktifkan data mahasiswa"]
    N29["Soft delete akun"]
    N30["Tampilkan pesan data tidak bisa dihapus karena memiliki riwayat data, akun telah dinonaktifkan"]
    N31["Hapus data MHS dari tabel MHS"]
    N32["Hapus data pengguna MHS dari tabel pengguna"]
    N33["Tampil pesan 'Data berhasil dihapus permanen'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 -->|Tambah| N5
  N4 --> N15
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Ya| N9
  N8 -->|Tidak| N14
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N12 --> N13
  N14 --> N6
  N15 -->|Edit| N16
  N15 -->|Hapus| N24
  N16 --> N17
  N17 --> N18
  N18 --> N19
  N19 -->|Ya| N20
  N19 -->|Tidak| N23
  N20 -->|Ya| N21
  N20 -->|Tidak| N22
  N21 --> N12
  N22 --> N12
  N23 --> N17
  N24 --> N25
  N25 -->|Ya| N26
  N25 -->|Tidak| N34
  N26 --> N27
  N27 -->|Ya| N28
  N27 -->|Tidak| N31
  N28 --> N29
  N29 --> N30
  N30 --> N12
  N31 --> N32
  N32 --> N33
  N33 --> N12
  N34 --> N3
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 5. Kelola Dosen

*Halaman draw.io: `AD Kelola Dosen` · Swimlane: Admin, Sistem*

### Alur Aktivitas

**Admin**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola Data Dosen → **3**
- **4.** Pilih Aksi? ◇ — Tambah → **5**; tanpa label → **15**
- **5.** Klik Tambah → **6**
- **7.** Mengisi form tambah dosen (Nama, NIP & email) → **8**
- **15.** Pilih Data? ◇ — Edit → **16**; Hapus → **24**
- **16.** Klik Edit → **17**
- **18.** Mengisi form edit dosen (Nama, NIP, dan email) → **19**
- **24.** Klik Hapus → **25**
- **26.** Klik Ya → **27**
- **34.** Klik Tidak → **3**

**Sistem**

- **3.** Tampil halaman daftar data Dosen → **4**
- **6.** Tampil Form Input Dosen → **7**
- **8.** Valid, NIP dan email unik ◇ — Ya → **9**; Tidak → **14**
- **9.** Generate akun pengguna otomatis (username=Email, password=NIP, role=dosen) → **10**
- **10.** Simpan data dosen di tabel dosen dan pengguna → **11**
- **11.** Tampilkan pesan data berhasil disimpan → **12**
- **12.** Tampil daftar data terbaru → **13**
- **13.** *Selesai*
- **14.** Tampil pesan error → **6**
- **17.** Tampil form edit data → **18**
- **19.** Valid & email unik jika email dirubah? ◇ — Ya → **20**; Tidak → **23**
- **20.** Email berubah? ◇ — Ya → **21**; Tidak → **22**
- **21.** Update username & data dosen ikut email baru di tabel dosen dan pengguna → **12**
- **22.** Update data dosen saja di tabel dosen → **12**
- **23.** Tampilkan pesan data tidak boleh kosong / email sudah digunakan → **17**
- **25.** Tampil pesan konfirmasi hapus data ◇ — Ya → **26**; Tidak → **34**
- **27.** Dosen memiliki data terkait (pengampu/koordinator/nilai/CPMK)? ◇ — Ya → **28**; Tidak → **31**
- **28.** Nonaktifkan data dosen → **29**
- **29.** Soft delete akun → **30**
- **30.** Tampilkan pesan data tidak bisa dihapus karena memiliki riwayat tugas, akun telah dinonaktifkan → **12**
- **31.** Hapus data dosen dari tabel Dosen → **32**
- **32.** Hapus data pengguna dosen dari tabel pengguna → **33**
- **33.** Tampil pesan 'Data berhasil dihapus permanen' → **12**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Admin"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola Data Dosen"]
    N4{"Pilih Aksi?"}
    N5["Klik Tambah"]
    N7["Mengisi form tambah dosen (Nama, NIP & email)"]
    N15{"Pilih Data?"}
    N16["Klik Edit"]
    N18["Mengisi form edit dosen (Nama, NIP, dan email)"]
    N24["Klik Hapus"]
    N26["Klik Ya"]
    N34["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil halaman daftar data Dosen"]
    N6["Tampil Form Input Dosen"]
    N8{"Valid, NIP dan email unik"}
    N9["Generate akun pengguna otomatis (username=Email, password=NIP, role=dosen)"]
    N10["Simpan data dosen di tabel dosen dan pengguna"]
    N11["Tampilkan pesan data berhasil disimpan"]
    N12["Tampil daftar data terbaru"]
    N13(("Selesai")):::se
    N14["Tampil pesan error"]
    N17["Tampil form edit data"]
    N19{"Valid & email unik jika email dirubah?"}
    N20{"Email berubah?"}
    N21["Update username & data dosen ikut email baru di tabel dosen dan pengguna"]
    N22["Update data dosen saja di tabel dosen"]
    N23["Tampilkan pesan data tidak boleh kosong / email sudah digunakan"]
    N25{"Tampil pesan konfirmasi hapus data"}
    N27{"Dosen memiliki data terkait (pengampu/koordinator/nilai/CPMK)?"}
    N28["Nonaktifkan data dosen"]
    N29["Soft delete akun"]
    N30["Tampilkan pesan data tidak bisa dihapus karena memiliki riwayat tugas, akun telah dinonaktifkan"]
    N31["Hapus data dosen dari tabel Dosen"]
    N32["Hapus data pengguna dosen dari tabel pengguna"]
    N33["Tampil pesan 'Data berhasil dihapus permanen'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 -->|Tambah| N5
  N4 --> N15
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Ya| N9
  N8 -->|Tidak| N14
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N12 --> N13
  N14 --> N6
  N15 -->|Edit| N16
  N15 -->|Hapus| N24
  N16 --> N17
  N17 --> N18
  N18 --> N19
  N19 -->|Ya| N20
  N19 -->|Tidak| N23
  N20 -->|Ya| N21
  N20 -->|Tidak| N22
  N21 --> N12
  N22 --> N12
  N23 --> N17
  N24 --> N25
  N25 -->|Ya| N26
  N25 -->|Tidak| N34
  N26 --> N27
  N27 -->|Ya| N28
  N27 -->|Tidak| N31
  N28 --> N29
  N29 --> N30
  N30 --> N12
  N31 --> N32
  N32 --> N33
  N33 --> N12
  N34 --> N3
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 6. Kelola Pengguna

*Halaman draw.io: `AD Kelola Pengguna` · Swimlane: Admin, Sistem*

### Alur Aktivitas

**Admin**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola Data Pengguna → **3**
- **4.** Pilih Aksi? ◇ — Tambah → **5**; tanpa label → **14**
- **5.** Klik Tambah Akun Admin → **6**
- **7.** Mengisi form akun admin baru: nama, email, password → **8**
- **14.** Pilih Data? ◇ — Edit/Reset → **15**; Aktifkan / Nonaktifkan → **22**
- **15.** Klik Edit/Reset Password → **16**
- **17.** Mengisi form edit akun/password baru → **18**
- **22.** Klik Aktifkan / Nonaktifkan → **23**
- **24.** Klik Ya → **25**
- **27.** Klik Tidak → **3**

**Sistem**

- **3.** Tampil halaman daftar akun pengguna (mahasiswa, dosen, admin) → **4**
- **6.** Tampil form tambah akun admin → **7**
- **8.** Valid & Email unik? ◇ — Ya → **9**; Tidak → **13**
- **9.** Simpan data akun di tabel akun → **10**
- **10.** Tampil pesan 'Akun admin berhasil dibuat' → **11**
- **11.** Tampil daftar akun terbaru → **12**
- **12.** *Selesai*
- **13.** Tampil pesan error → **6**
- **16.** Tampil form edit akun → **17**
- **18.** Valid? ◇ — Ya → **19**; Tidak → **21**
- **19.** Update data akun di tabel pengguna → **20**
- **20.** Tampil pesan 'Akun berhasil diperbarui' → **11**
- **21.** Tampil pesan 'Data tidak boleh kosong' → **16**
- **23.** Tampil pesan konfirmasi ubah status ◇ — Ya → **24**; Tidak → **27**
- **25.** Nonaktifkan / aktifkan akun → **26**
- **26.** Tampil pesan 'Status akun berhasil diubah' → **11**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Admin"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola Data Pengguna"]
    N4{"Pilih Aksi?"}
    N5["Klik Tambah Akun Admin"]
    N7["Mengisi form akun admin baru: nama, email, password"]
    N14{"Pilih Data?"}
    N15["Klik Edit/Reset Password"]
    N17["Mengisi form edit akun/password baru"]
    N22["Klik Aktifkan / Nonaktifkan"]
    N24["Klik Ya"]
    N27["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil halaman daftar akun pengguna (mahasiswa, dosen, admin)"]
    N6["Tampil form tambah akun admin"]
    N8{"Valid & Email unik?"}
    N9["Simpan data akun di tabel akun"]
    N10["Tampil pesan 'Akun admin berhasil dibuat'"]
    N11["Tampil daftar akun terbaru"]
    N12(("Selesai")):::se
    N13["Tampil pesan error"]
    N16["Tampil form edit akun"]
    N18{"Valid?"}
    N19["Update data akun di tabel pengguna"]
    N20["Tampil pesan 'Akun berhasil diperbarui'"]
    N21["Tampil pesan 'Data tidak boleh kosong'"]
    N23{"Tampil pesan konfirmasi ubah status"}
    N25["Nonaktifkan / aktifkan akun"]
    N26["Tampil pesan 'Status akun berhasil diubah'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 -->|Tambah| N5
  N4 --> N14
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Ya| N9
  N8 -->|Tidak| N13
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N13 --> N6
  N14 -->|Edit/Reset| N15
  N14 -->|Aktifkan / Nonaktifkan| N22
  N15 --> N16
  N16 --> N17
  N17 --> N18
  N18 -->|Ya| N19
  N18 -->|Tidak| N21
  N19 --> N20
  N20 --> N11
  N21 --> N16
  N22 --> N23
  N23 -->|Ya| N24
  N23 -->|Tidak| N27
  N24 --> N25
  N25 --> N26
  N26 --> N11
  N27 --> N3
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 7. KRS

*Halaman draw.io: `AD KRS MHS` · Swimlane: Mahasiswa, Sistem*

### Alur Aktivitas

**Mahasiswa**

- **1.** *Mulai* → **2**
- **2.** Pilih Menu KRS → **3**
- **5.** Pilih Aksi? ◇ — Selesai KRS → **6**; Ambil kelas → **11**; Hapus → **15**
- **6.** Klik Selesai isi KRS → **7**
- **11.** Pilih Kelas yang ditawarkan → **12**
- **12.** Klik Ambil → **13**
- **15.** Pilih kelas yang sudah diambil → **16**
- **16.** Hapus kelas → **17**
- **18.** Klik Ya → **19**
- **21.** Klik Tidak → **4**

**Sistem**

- **3.** Tampilkan daftar Kelas yang ditawarkan → **4**
- **4.** Tampilkan daftar Kelas yang diambil → **5**
- **7.** Update KRS menjadi submitted → **8**
- **8.** Tampilkan pesan KRS berhasil disimpan → **9**
- **9.** Tampilkan pesan KRS berhasil disimpan → **10**
- **10.** *Selesai*
- **13.** Tambahkan kelas ke KRS mahasiswa di tabel kuliah → **14**
- **14.** Tampilkan pesan kelas berhasil ditambahkan → **9**
- **17.** Tampilkan konfirmasi hapus ◇ — Ya → **18**; Tidak → **21**
- **19.** Hapus kelas dari KRS mahasiswa di tabel kuliah → **20**
- **20.** Tampilkan pesan kelas berhasil dihapus → **9**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Mahasiswa"]
    N1(("Mulai")):::se
    N2["Pilih Menu KRS"]
    N5{"Pilih Aksi?"}
    N6["Klik Selesai isi KRS"]
    N11["Pilih Kelas yang ditawarkan"]
    N12["Klik Ambil"]
    N15["Pilih kelas yang sudah diambil"]
    N16["Hapus kelas"]
    N18["Klik Ya"]
    N21["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampilkan daftar Kelas yang ditawarkan"]
    N4["Tampilkan daftar Kelas yang diambil"]
    N7["Update KRS menjadi submitted"]
    N8["Tampilkan pesan KRS berhasil disimpan"]
    N9["Tampilkan pesan KRS berhasil disimpan"]
    N10(("Selesai")):::se
    N13["Tambahkan kelas ke KRS mahasiswa di tabel kuliah"]
    N14["Tampilkan pesan kelas berhasil ditambahkan"]
    N17{"Tampilkan konfirmasi hapus"}
    N19["Hapus kelas dari KRS mahasiswa di tabel kuliah"]
    N20["Tampilkan pesan kelas berhasil dihapus"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 --> N5
  N5 -->|Selesai KRS| N6
  N5 -->|Ambil kelas| N11
  N5 -->|Hapus| N15
  N6 --> N7
  N7 --> N8
  N8 --> N9
  N9 --> N10
  N11 --> N12
  N12 --> N13
  N13 --> N14
  N14 --> N9
  N15 --> N16
  N16 --> N17
  N17 -->|Ya| N18
  N17 -->|Tidak| N21
  N18 --> N19
  N19 --> N20
  N20 --> N9
  N21 --> N4
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 8. Kelola Kelas

*Halaman draw.io: `AD Kelola Kelas` · Swimlane: Admin, Sistem*

### Alur Aktivitas

**Admin**

- **1.** *Mulai* → **2**
- **2.** Pilih Menu Kelola Kelas → **3**
- **4.** Pilih Mata Kuliah → **5**
- **6.** Pilih Aksi? ◇ — Tambah → **7**; tanpa label → **16**
- **7.** Klik Tambah → **8**
- **9.** Mengisi Nama Kelas, informasi kelas dan Tugaskan Dosen Pengampu MK → **10**
- **16.** Pilih Data? ◇ — Edit → **17**; Hapus → **24**
- **17.** Klik Edit → **18**
- **19.** Ubah Nama Kelas, informasi atau Dosen Pengampu → **20**
- **24.** Klik Hapus → **25**
- **26.** Klik Ya → **27**
- **29.** Klik Tidak → **5**

**Sistem**

- **3.** Tampil dropdown daftar mata kuliah → **4**
- **5.** Tampil daftar kelas untuk MK terpilih → **6**
- **8.** Tampil Form Input kelas → **9**
- **10.** Valid? ◇ — Ya → **11**; Tidak → **15**
- **11.** Simpan Data kelas ke tabel kelas → **12**
- **12.** Tampil pesan 'Data berhasil disimpan' → **13**
- **13.** Tampil daftar data terbaru → **14**
- **14.** *Selesai*
- **15.** Tampil pesan error → **8**
- **18.** Tampil form edit data → **19**
- **20.** Valid? ◇ — Ya → **21**; Tidak → **23**
- **21.** Update data kelas di tabel kelas → **22**
- **22.** Tampil pesan 'Data berhasil diperbarui' → **13**
- **23.** Tampil pesan 'Data tidak boleh kosong' → **18**
- **25.** Tampil pesan konfirmasi hapus ◇ — Ya → **26**; Tidak → **29**
- **27.** Hapus Data Kelas dari tabel kelas → **28**
- **28.** Tampil pesan 'Data berhasil dihapus' → **13**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Admin"]
    N1(("Mulai")):::se
    N2["Pilih Menu Kelola Kelas"]
    N4["Pilih Mata Kuliah"]
    N6{"Pilih Aksi?"}
    N7["Klik Tambah"]
    N9["Mengisi Nama Kelas, informasi kelas dan Tugaskan Dosen Pengampu MK"]
    N16{"Pilih Data?"}
    N17["Klik Edit"]
    N19["Ubah Nama Kelas, informasi atau Dosen Pengampu"]
    N24["Klik Hapus"]
    N26["Klik Ya"]
    N29["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil dropdown daftar mata kuliah"]
    N5["Tampil daftar kelas untuk MK terpilih"]
    N8["Tampil Form Input kelas"]
    N10{"Valid?"}
    N11["Simpan Data kelas ke tabel kelas"]
    N12["Tampil pesan 'Data berhasil disimpan'"]
    N13["Tampil daftar data terbaru"]
    N14(("Selesai")):::se
    N15["Tampil pesan error"]
    N18["Tampil form edit data"]
    N20{"Valid?"}
    N21["Update data kelas di tabel kelas"]
    N22["Tampil pesan 'Data berhasil diperbarui'"]
    N23["Tampil pesan 'Data tidak boleh kosong'"]
    N25{"Tampil pesan konfirmasi hapus"}
    N27["Hapus Data Kelas dari tabel kelas"]
    N28["Tampil pesan 'Data berhasil dihapus'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 --> N5
  N5 --> N6
  N6 -->|Tambah| N7
  N6 --> N16
  N7 --> N8
  N8 --> N9
  N9 --> N10
  N10 -->|Ya| N11
  N10 -->|Tidak| N15
  N11 --> N12
  N12 --> N13
  N13 --> N14
  N15 --> N8
  N16 -->|Edit| N17
  N16 -->|Hapus| N24
  N17 --> N18
  N18 --> N19
  N19 --> N20
  N20 -->|Ya| N21
  N20 -->|Tidak| N23
  N21 --> N22
  N22 --> N13
  N23 --> N18
  N24 --> N25
  N25 -->|Ya| N26
  N25 -->|Tidak| N29
  N26 --> N27
  N27 --> N28
  N28 --> N13
  N29 --> N5
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 9. Kelola Sub-CPMK

*Halaman draw.io: `AD Kelola Sub - CPMK` · Swimlane: Dosen Koordinator MK (PJMK), Sistem*

### Alur Aktivitas

**Dosen Koordinator MK (PJMK)**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Kelola indikator Sub-CPMK → **3**
- **4.** Pilih Mata Kuliah → **5**
- **6.** Pilih CPMK → **7**
- **8.** Pilih Aksi? ◇ — Tambah → **9**; tanpa label → **20**
- **9.** Klik Tambah → **10**
- **11.** Mengisi form rumusan Sub-CPMK, bobot dan bentuk evaluasi → **12**
- **20.** Pilih Data? ◇ — Edit → **21**; Hapus → **30**
- **21.** Klik Edit → **22**
- **23.** Ubah Indikator, bobot atau bentuk evaluasi → **24**
- **30.** Klik Hapus → **31**
- **32.** Klik Ya → **33**
- **35.** Klik Tidak → **7**

**Sistem**

- **3.** Tampil daftar mata kuliah yang dikoordinir → **4**
- **5.** Tampil dropdown CPMK sesuai MK pilihan → **6**
- **7.** Tampil daftar indikator Sub-CPMK untuk CPMK terpilih → **8**
- **10.** Tampil Form Input Sub-CPMK → **11**
- **12.** Valid? ◇ — Ya → **13**; Tidak → **19**
- **13.** Bobot Sub-CPMK dalam CPMK = 100%? ◇ — Ya → **14**; Tidak → **18**
- **14.** Simpan Sub-CPMK, Bobot dan bentuk evaluasi di tabel sub-cpmk → **15**
- **15.** Tampil pesan 'Data berhasil disimpan' → **16**
- **16.** Tampil daftar data terbaru → **17**
- **17.** *Selesai*
- **18.** Tampilkan Peringatan bobot tidak sesuai → **11**
- **19.** Tampil pesan error → **10**
- **22.** Tampil form edit data → **23**
- **24.** Valid? ◇ — Ya → **25**; Tidak → **29**
- **25.** Bobot Sub-CPMK dalam CPMK = 100%? ◇ — Ya → **26**; Tidak → **28**
- **26.** Update Sub-CPMK dan bentuk evaluasi di tabel sub-cpmk → **27**
- **27.** Tampil pesan 'Data berhasil diperbarui' → **16**
- **28.** Tampilkan Peringatan bobot tidak sesuai → **23**
- **29.** Tampil pesan 'Data tidak boleh kosong' → **22**
- **31.** Tampil pesan konfirmasi hapus ◇ — Ya → **32**; Tidak → **35**
- **33.** Hapus Sub-CPMK & bentuk evaluasi dari tabel sub-cpmk → **34**
- **34.** Tampil pesan 'Data berhasil dihapus' → **16**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Dosen Koordinator MK (PJMK)"]
    N1(("Mulai")):::se
    N2["Pilih menu Kelola indikator Sub-CPMK"]
    N4["Pilih Mata Kuliah"]
    N6["Pilih CPMK"]
    N8{"Pilih Aksi?"}
    N9["Klik Tambah"]
    N11["Mengisi form rumusan Sub-CPMK, bobot dan bentuk evaluasi"]
    N20{"Pilih Data?"}
    N21["Klik Edit"]
    N23["Ubah Indikator, bobot atau bentuk evaluasi"]
    N30["Klik Hapus"]
    N32["Klik Ya"]
    N35["Klik Tidak"]
  end
  subgraph L2["Sistem"]
    N3["Tampil daftar mata kuliah yang dikoordinir"]
    N5["Tampil dropdown CPMK sesuai MK pilihan"]
    N7["Tampil daftar indikator Sub-CPMK untuk CPMK terpilih"]
    N10["Tampil Form Input Sub-CPMK"]
    N12{"Valid?"}
    N13{"Bobot Sub-CPMK dalam CPMK = 100%?"}
    N14["Simpan Sub-CPMK, Bobot dan bentuk evaluasi di tabel sub-cpmk"]
    N15["Tampil pesan 'Data berhasil disimpan'"]
    N16["Tampil daftar data terbaru"]
    N17(("Selesai")):::se
    N18["Tampilkan Peringatan bobot tidak sesuai"]
    N19["Tampil pesan error"]
    N22["Tampil form edit data"]
    N24{"Valid?"}
    N25{"Bobot Sub-CPMK dalam CPMK = 100%?"}
    N26["Update Sub-CPMK dan bentuk evaluasi di tabel sub-cpmk"]
    N27["Tampil pesan 'Data berhasil diperbarui'"]
    N28["Tampilkan Peringatan bobot tidak sesuai"]
    N29["Tampil pesan 'Data tidak boleh kosong'"]
    N31{"Tampil pesan konfirmasi hapus"}
    N33["Hapus Sub-CPMK & bentuk evaluasi dari tabel sub-cpmk"]
    N34["Tampil pesan 'Data berhasil dihapus'"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 --> N5
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Tambah| N9
  N8 --> N20
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N12 -->|Ya| N13
  N12 -->|Tidak| N19
  N13 -->|Ya| N14
  N13 -->|Tidak| N18
  N14 --> N15
  N15 --> N16
  N16 --> N17
  N18 --> N11
  N19 --> N10
  N20 -->|Edit| N21
  N20 -->|Hapus| N30
  N21 --> N22
  N22 --> N23
  N23 --> N24
  N24 -->|Ya| N25
  N24 -->|Tidak| N29
  N25 -->|Ya| N26
  N25 -->|Tidak| N28
  N26 --> N27
  N27 --> N16
  N28 --> N23
  N29 --> N22
  N30 --> N31
  N31 -->|Ya| N32
  N31 -->|Tidak| N35
  N32 --> N33
  N33 --> N34
  N34 --> N16
  N35 --> N7
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 10. Input Nilai Sub-CPMK

*Halaman draw.io: `AD Input Nilai` · Swimlane: Dosen Pengampu MK, Sistem*

### Alur Aktivitas

**Dosen Pengampu MK**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Input Nilai → **3**
- **4.** Pilih Kelas yang diampu → **5**
- **6.** Pilih Sub-CPMK dari dropdown → **7**
- **8.** Pilih Aksi? ◇ — Input nilai → **9**; tanpa label → **17**
- **9.** Input Nilai → **10**
- **11.** Input Nilai Sub-CPMK seluruh MHS → **12**
- **17.** Pilih Data → **18**
- **18.** Edit Nilai → **19**
- **20.** Ubah atau Lengkapi data Nilai MHS → **21**

**Sistem**

- **3.** Tampil daftar Kelas yang diampu → **4**
- **5.** Tampil daftar Sub-CPMK pada MK dari Kelas terpilih → **6**
- **7.** Tampil daftar Mahasiswa & nilai Sub-CPMK → **8**
- **10.** Tampil form input nilai Sub-CPMK → **11**
- **12.** Validasi format nilai rentang 0-100 ◇ — Ya → **13**; Tidak → **16**
- **13.** Simpan Nilai Sub-CPMK ke tabel nilai_sub-cpmk → **14**
- **14.** Tampilkan daftar data terbaru → **15**
- **15.** *Selesai*
- **16.** Tampilkan pesan format nilai salah → **11**
- **19.** Tampil Form Edit → **20**
- **21.** Validasi format nilai rentang 0-100 ◇ — Ya → **22**; Tidak → **23**
- **22.** Update Nilai Sub-CPMK ke tabel nilai_sub-cpmk → **14**
- **23.** Tampilkan pesan format nilai salah → **20**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Dosen Pengampu MK"]
    N1(("Mulai")):::se
    N2["Pilih menu Input Nilai"]
    N4["Pilih Kelas yang diampu"]
    N6["Pilih Sub-CPMK dari dropdown"]
    N8{"Pilih Aksi?"}
    N9["Input Nilai"]
    N11["Input Nilai Sub-CPMK seluruh MHS"]
    N17["Pilih Data"]
    N18["Edit Nilai"]
    N20["Ubah atau Lengkapi data Nilai MHS"]
  end
  subgraph L2["Sistem"]
    N3["Tampil daftar Kelas yang diampu"]
    N5["Tampil daftar Sub-CPMK pada MK dari Kelas terpilih"]
    N7["Tampil daftar Mahasiswa & nilai Sub-CPMK"]
    N10["Tampil form input nilai Sub-CPMK"]
    N12{"Validasi format nilai rentang 0-100"}
    N13["Simpan Nilai Sub-CPMK ke tabel nilai_sub-cpmk"]
    N14["Tampilkan daftar data terbaru"]
    N15(("Selesai")):::se
    N16["Tampilkan pesan format nilai salah"]
    N19["Tampil Form Edit"]
    N21{"Validasi format nilai rentang 0-100"}
    N22["Update Nilai Sub-CPMK ke tabel nilai_sub-cpmk"]
    N23["Tampilkan pesan format nilai salah"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 --> N5
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 -->|Input nilai| N9
  N8 --> N17
  N9 --> N10
  N10 --> N11
  N11 --> N12
  N12 -->|Ya| N13
  N12 -->|Tidak| N16
  N13 --> N14
  N14 --> N15
  N16 --> N11
  N17 --> N18
  N18 --> N19
  N19 --> N20
  N20 --> N21
  N21 -->|Ya| N22
  N21 -->|Tidak| N23
  N22 --> N14
  N23 --> N20
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## 11. Rapor OBE Mahasiswa

*Halaman draw.io: `AD Rapor OBE Mahasiswa` · Swimlane: Mahasiswa, Sistem*

### Alur Aktivitas

**Mahasiswa**

- **1.** *Mulai* → **2**
- **2.** Pilih menu Rapor OBE → **3**

**Sistem**

- **3.** Tarik data nilai Sub-CPMK Mahasiswa → **4**
- **4.** Data Nilai tersedia? ◇ — Ya → **5**; Tidak → **11**
- **5.** Hitung capaian CPMK per MK (Sub-CPMK belum dinilai dilewati) → **6**
- **6.** Hitung capaian CPL per MK (bobot CPMK) → **7**
- **7.** Gabungkan capaian CPL antar-MK (rata-rata) → **8**
- **8.** Render rapor capaian CPL (matriks MK × CPL, grafik radar / bar) → **9**
- **9.** Tampilkan hasil Rapor di layar → **10**
- **10.** *Selesai*
- **11.** Data nilai belum tersedia → **10**

### Diagram (Mermaid)

```mermaid
flowchart TB
  subgraph L1["Mahasiswa"]
    N1(("Mulai")):::se
    N2["Pilih menu Rapor OBE"]
  end
  subgraph L2["Sistem"]
    N3["Tarik data nilai Sub-CPMK Mahasiswa"]
    N4{"Data Nilai tersedia?"}
    N5["Hitung capaian CPMK per MK (Sub-CPMK belum dinilai dilewati)"]
    N6["Hitung capaian CPL per MK (bobot CPMK)"]
    N7["Gabungkan capaian CPL antar-MK (rata-rata)"]
    N8["Render rapor capaian CPL (matriks MK × CPL, grafik radar / bar)"]
    N9["Tampilkan hasil Rapor di layar"]
    N10(("Selesai")):::se
    N11["Data nilai belum tersedia"]
  end
  N1 --> N2
  N2 --> N3
  N3 --> N4
  N4 -->|Ya| N5
  N4 -->|Tidak| N11
  N5 --> N6
  N6 --> N7
  N7 --> N8
  N8 --> N9
  N9 --> N10
  N11 --> N10
  classDef se fill:#000,color:#fff,stroke:#000
```

---

## Catatan Konversi

- **Sumber:** 11 halaman diagram pada `Activity_Diagram_SIM_OBE.xml`; semua node dan panah dipindahkan sesuai diagram (tidak ada langkah yang ditambah atau dihapus), kecuali koneksi yang disebut di bawah.
- **Penomoran** mengikuti penelusuran alur dari *Mulai* (cabang *Ya* didahulukan, lalu cabang lain dari kiri ke kanan); langkah yang sudah pernah muncul hanya dirujuk ulang dengan nomornya.
- **Percabangan:** pada file sumber, pertanyaan (mis. "Pilih Aksi?") berupa kotak diikuti belah ketupat kosong; keduanya digabung menjadi satu percabangan ◇. Panah tanpa label di sumber ditulis *tanpa label*.
- **Koneksi panah yang dilengkapi/dibetulkan atas konfirmasi:** (1) Kelola Mata Kuliah: "Tampil halaman daftar Mata Kuliah" → "Pilih Aksi?"; (2) Kelola Mata Kuliah: arah "Tampil pesan error" → "Tampil Form Input MK & Koordinator MK" dibalik agar sama dengan halaman lain; (3) Rapor OBE Mahasiswa: "Render rapor capaian CPL…" → "Tampilkan hasil Rapor di layar". Alur KRS dibiarkan sesuai sumber (disengaja).
- **Swimlane:** posisi swimlane mengikuti letak visual pada diagram. Di halaman Kelola CPL, "Mengisi form rumusan CPL" dan "Mengisi form edit rumusan CPL" secara visual berada di lane Admin walau di XML berinduk lane Sistem; ditulis di lane Admin.
- **Perapian teks:** "Kordinator" → "Koordinator"; "Sub - CPMK" → "Sub-CPMK"; spasi/huruf besar kecil (mis. "Pilih Data ?" → "Pilih Data?", "Pilih aksi?" → "Pilih Aksi?"); "KlikAktifkan" → "Klik Aktifkan"; "piliahn" → "pilihan"; "NIm" → "NIM"; "Iya" → "Ya"; "Pesan Error" → "Tampil pesan error"; node "Ya" (Kelola Pengguna) → "Klik Ya"; teks bertumpuk dalam satu kotak dijadikan tanda kurung.
- **Label Ya/Tidak yang dilengkapi** (pada percabangan dua cabang yang salah satu labelnya kosong di sumber): Kelola CPL — Valid?; Kelola Mahasiswa — Valid, NIM dan email unik; Kelola Dosen — Valid, NIP dan email unik.
