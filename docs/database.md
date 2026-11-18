# Database SIM OBE

## Cara Membaca

### Membaca tabel

Setiap tabel punya tiga kolom:

| Kolom | Arti |
|---|---|
| Kunci | `PK` = Primary Key (pengenal unik baris). `FK` = Foreign Key (menunjuk ke PK tabel lain). Kosong = kolom biasa. |
| Kolom | Nama kolom di database. |
| Tipe Data | Jenis dan batas isi kolom. Cara bacanya ada di bawah. |

### Membaca tipe data

| Penulisan | Cara baca | Contoh pada database ini |
|---|---|---|
| `INT` | Bilangan bulat. | `id_pengguna`, `sks` |
| `VARCHAR(n)` | Teks pendek dengan panjang paling banyak `n` karakter. | `VARCHAR(50)` pada `username` = maksimal 50 karakter |
| `TEXT` | Teks panjang tanpa batas praktis, dipakai untuk deskripsi. | `deskripsi_cpl`, `indikator` |
| `BOOLEAN` | Hanya dua nilai: benar/salah (1/0). | `is_active` |
| `ENUM(a,b,c)` | Hanya boleh berisi salah satu nilai di dalam kurung. | `ENUM(admin,dosen,mahasiswa)` pada `role` = isinya harus `admin`, `dosen`, atau `mahasiswa` |
| `DATETIME` | Tanggal dan jam. | `jam_mulai`, `jam_selesai` |
| `TIMESTAMP NULL` | Tanggal dan jam yang boleh kosong. Kosong = data aktif, terisi = data sudah dihapus (soft delete). | `deleted_at` |
| `FLOAT(10,2)` | Bilangan desimal. Angka pertama = total digit (10), angka kedua = digit di belakang koma (2). | `bobot_persentase`, `nilai_angka` |

### Membaca relasi

- Kolom **Kardinalitas** dibaca dari tabel asal ke tabel tujuan. `1 : 0..N` artinya satu baris di tabel asal punya nol sampai banyak baris di tabel tujuan. `1 : 1` artinya satu lawan satu.
- Contoh: `Dosen 1 : 0..N Kelas` = satu dosen bisa mengampu nol atau banyak kelas, sedangkan satu kelas memiliki satu dosen.
- Kolom FK selalu ada di tabel tujuan (sisi "banyak"), dan menunjuk ke PK di tabel asal.

### Membaca diagram Mermaid

Entitas di diagram ditulis `TIPE nama_kolom KUNCI "keterangan"`. Contoh: `VARCHAR15 kode_mk FK`.

Karena Mermaid tidak menerima tanda kurung pada tipe data, penulisannya berbeda dari tabel:

| Di diagram | Sama dengan | Keterangan |
|---|---|---|
| `VARCHAR50` | `VARCHAR(50)` | Angka di belakang nama tipe = panjang maksimal. |
| `ENUM role "admin,dosen,mahasiswa"` | `ENUM(admin,dosen,mahasiswa)` | Daftar nilai yang diizinkan ada di dalam tanda kutip. |
| `FLOAT nilai_angka "FLOAT(10,2)"` | `FLOAT(10,2)` | Total 10 digit, 2 di belakang koma. |
| `TIMESTAMP deleted_at "NULL"` | `TIMESTAMP NULL` | Kolom boleh kosong. |

Simbol garis relasi (notasi *crow's foot*), dibaca dari sisi kiri ke kanan:

| Simbol | Arti |
|---|---|
| `\|\|--o{` | Satu (tepat satu) ke nol atau banyak. Contoh: `Dosen \|\|--o{ Kelas`. |
| `\|\|--\|\|` | Satu ke satu. Contoh: `Pengguna \|\|--\|\| Dosen`. |

Teks di sebelah garis (misalnya `"kode_mk"`) adalah nama kolom FK yang menghubungkan kedua tabel.

## Tabel

### 1. Pengguna

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_pengguna` | INT |
|  | `username` | VARCHAR(50) |
|  | `password` | VARCHAR(255) |
|  | `role` | ENUM(admin,dosen,mahasiswa) |
|  | `is_active` | BOOLEAN |

### 2. Mahasiswa

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_mhs` | INT |
| FK | `id_pengguna` | INT |
|  | `nama_mhs` | VARCHAR(100) |
|  | `nim` | VARCHAR(50) |

### 3. Dosen

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_dosen` | INT |
| FK | `id_pengguna` | INT |
|  | `nip` | VARCHAR(20) |
|  | `nama_dosen` | VARCHAR(100) |

### 4. Kelas

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_kelas` | INT |
| FK | `kode_mk` | VARCHAR(15) |
| FK | `id_dosen` | INT |
|  | `nama_kls` | VARCHAR(15) |
|  | `ruangan` | VARCHAR(15) |
|  | `hari` | VARCHAR(50) |
|  | `jam_mulai` | DATETIME |
|  | `jam_selesai` | DATETIME |

### 5. Kuliah

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_kuliah` | INT |
| FK | `id_kelas` | INT |
| FK | `id_mhs` | INT |
|  | `semester` | VARCHAR(15) |
|  | `status_krs` | VARCHAR(15) |

### 6. Matakuliah

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `kode_mk` | VARCHAR(15) |
| FK | `id_dosen_kordinator` | INT |
|  | `nama_mk` | VARCHAR(100) |
|  | `sks` | INT |

### 7. CPL

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `kode_cpl` | VARCHAR(15) |
|  | `deskripsi_cpl` | TEXT |

### 8. MK_CPL

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_mk_cpl` | INT |
| FK | `kode_mk` | VARCHAR(15) |
| FK | `kode_cpl` | VARCHAR(15) |

### 9. CPMK

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `kode_cpmk` | VARCHAR(15) |
| FK | `kode_mk` | VARCHAR(15) |
| FK | `kode_cpl` | VARCHAR(15) |
|  | `deskripsi_cpmk` | TEXT |
|  | `deleted_at` | TIMESTAMP NULL |

### 10. Sub_cpmk

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `kode_sub_cpmk` | VARCHAR(15) |
| FK | `kode_cpmk` | VARCHAR(15) |
|  | `indikator` | TEXT |
|  | `deleted_at` | TIMESTAMP NULL |

### 11. Asesmen

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_asesmen` | INT |
| FK | `kode_cpmk` | VARCHAR(15) |
|  | `teknik_penilaian` | ENUM(tugas,quiz,uts,uas) |
|  | `bobot_persentase` | FLOAT(10,2) |
|  | `deleted_at` | TIMESTAMP NULL |

### 12. Nilai_asesmen

| Kunci | Kolom | Tipe Data |
|---|---|---|
| PK | `id_nilai` | INT |
| FK | `id_asesmen` | INT |
| FK | `id_kuliah` | INT |
|  | `nilai_angka` | FLOAT(10,2) |

## Relasi

| No | Dari (Tabel) | Kolom | Ke (Tabel) | Kolom | Kardinalitas |
|---|---|---|---|---|---|
| 1 | CPL | `kode_cpl` (PK) | MK_CPL | `kode_cpl` (FK) | 1 : 0..N |
| 2 | Matakuliah | `kode_mk` (PK) | MK_CPL | `kode_mk` (FK) | 1 : 0..N |
| 3 | CPL | `kode_cpl` (PK) | CPMK | `kode_cpl` (FK) | 1 : 0..N |
| 4 | Matakuliah | `kode_mk` (PK) | CPMK | `kode_mk` (FK) | 1 : 0..N |
| 5 | CPMK | `kode_cpmk` (PK) | Sub_cpmk | `kode_cpmk` (FK) | 1 : 0..N |
| 6 | CPMK | `kode_cpmk` (PK) | Asesmen | `kode_cpmk` (FK) | 1 : 0..N |
| 7 | Asesmen | `id_asesmen` (PK) | Nilai_asesmen | `id_asesmen` (FK) | 1 : 0..N |
| 8 | Kuliah | `id_kuliah` (PK) | Nilai_asesmen | `id_kuliah` (FK) | 1 : 0..N |
| 9 | Matakuliah | `kode_mk` (PK) | Kelas | `kode_mk` (FK) | 1 : 0..N |
| 10 | Dosen | `id_dosen` (PK) | Kelas | `id_dosen` (FK) | 1 : 0..N |
| 11 | Dosen | `id_dosen` (PK) | Matakuliah | `id_dosen_kordinator` (FK) | 1 : 0..N |
| 12 | Kelas | `id_kelas` (PK) | Kuliah | `id_kelas` (FK) | 1 : 0..N |
| 13 | Mahasiswa | `id_mhs` (PK) | Kuliah | `id_mhs` (FK) | 1 : 0..N |
| 14 | Pengguna | `id_pengguna` (PK) | Mahasiswa | `id_pengguna` (FK) | 1 : 1 |
| 15 | Pengguna | `id_pengguna` (PK) | Dosen | `id_pengguna` (FK) | 1 : 1 |

## Relasi (Mermaid)

```mermaid
erDiagram
    Pengguna {
        INT id_pengguna PK
        VARCHAR50 username
        VARCHAR255 password
        ENUM role "admin,dosen,mahasiswa"
        BOOLEAN is_active
    }
    Mahasiswa {
        INT id_mhs PK
        INT id_pengguna FK
        VARCHAR100 nama_mhs
        VARCHAR50 nim
    }
    Dosen {
        INT id_dosen PK
        INT id_pengguna FK
        VARCHAR20 nip
        VARCHAR100 nama_dosen
    }
    Kelas {
        INT id_kelas PK
        VARCHAR15 kode_mk FK
        INT id_dosen FK
        VARCHAR15 nama_kls
        VARCHAR15 ruangan
        VARCHAR50 hari
        DATETIME jam_mulai
        DATETIME jam_selesai
    }
    Kuliah {
        INT id_kuliah PK
        INT id_kelas FK
        INT id_mhs FK
        VARCHAR15 semester
        VARCHAR15 status_krs
    }
    Matakuliah {
        VARCHAR15 kode_mk PK
        INT id_dosen_kordinator FK
        VARCHAR100 nama_mk
        INT sks
    }
    CPL {
        VARCHAR15 kode_cpl PK
        TEXT deskripsi_cpl
    }
    MK_CPL {
        INT id_mk_cpl PK
        VARCHAR15 kode_mk FK
        VARCHAR15 kode_cpl FK
    }
    CPMK {
        VARCHAR15 kode_cpmk PK
        VARCHAR15 kode_mk FK
        VARCHAR15 kode_cpl FK
        TEXT deskripsi_cpmk
        TIMESTAMP deleted_at "NULL"
    }
    Sub_cpmk {
        VARCHAR15 kode_sub_cpmk PK
        VARCHAR15 kode_cpmk FK
        TEXT indikator
        TIMESTAMP deleted_at "NULL"
    }
    Asesmen {
        INT id_asesmen PK
        VARCHAR15 kode_cpmk FK
        ENUM teknik_penilaian "tugas,quiz,uts,uas"
        FLOAT bobot_persentase "FLOAT(10,2)"
        TIMESTAMP deleted_at "NULL"
    }
    Nilai_asesmen {
        INT id_nilai PK
        INT id_asesmen FK
        INT id_kuliah FK
        FLOAT nilai_angka "FLOAT(10,2)"
    }

    CPL ||--o{ MK_CPL : "kode_cpl"
    Matakuliah ||--o{ MK_CPL : "kode_mk"
    CPL ||--o{ CPMK : "kode_cpl"
    Matakuliah ||--o{ CPMK : "kode_mk"
    CPMK ||--o{ Sub_cpmk : "kode_cpmk"
    CPMK ||--o{ Asesmen : "kode_cpmk"
    Asesmen ||--o{ Nilai_asesmen : "id_asesmen"
    Kuliah ||--o{ Nilai_asesmen : "id_kuliah"
    Matakuliah ||--o{ Kelas : "kode_mk"
    Dosen ||--o{ Kelas : "id_dosen"
    Dosen ||--o{ Matakuliah : "id_dosen_kordinator"
    Kelas ||--o{ Kuliah : "id_kelas"
    Mahasiswa ||--o{ Kuliah : "id_mhs"
    Pengguna ||--|| Mahasiswa : "id_pengguna"
    Pengguna ||--|| Dosen : "id_pengguna"
```