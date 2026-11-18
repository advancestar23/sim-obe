# Class Diagram SIM OBE

Konversi dari `Class_Diagram_SIM_OBE.xml` (file draw.io / diagrams.net) ke Markdown. File asli berisi **6 halaman** (Versi 1 sampai Versi 6). Setiap halaman diubah menjadi satu bagian yang memuat seluruh class (atribut dan method, sesuai urutan di diagram), tabel relasi antar class, dan diagram Mermaid.

## Ringkasan Versi

| Versi | Jumlah class | Jumlah relasi | Daftar class |
|---|---|---|---|
| Versi 1 | 11 | 13 | Pengguna, Dosen, Mahasiswa, Matakuliah, Kelas, CPMK, CPL, CPL_CPMK, Sub_CPMK, Kuliah, Nilai_Sub_CPMK |
| Versi 2 | 11 | 13 | Pengguna, Dosen, Mahasiswa, Matakuliah, Kelas, CPMK, CPL, Sub_CPMK, Kuliah, Nilai_Sub_CPMK, CPL_CPMK |
| Versi 3 | 13 | 16 | Pengguna, Dosen, Mahasiswa, Matakuliah, Kelas, CPMK, CPL, Sub_CPMK, Kuliah, Nilai_Sub_CPMK, CPL_CPMK, Nilai_Instrumen, Instrumen_Penilaian |
| Versi 4 | 13 | 16 | Pengguna, Dosen, Mahasiswa, Matakuliah, Kelas, CPMK, CPL, Sub_CPMK, Kuliah, Nilai_CPMK, CPL_CPMK, Nilai_Instrumen, Instrumen_Penilaian |
| Versi 5 | 11 | 13 | Pengguna, Dosen, Mahasiswa, Matakuliah, Kelas, CPMK, CPL, Sub_CPMK, Kuliah, Nilai_Sub_CPMK, CPL_CPMK |
| Versi 6 | 10 | 12 | Pengguna, Dosen, Mahasiswa, Matakuliah, Kelas, CPMK, CPL, Sub_CPMK, Kuliah, Nilai_Sub_CPMK |

## Cara Membaca

- **Atribut dan method** mengikuti teks di diagram (visibilitas `-` privat dan `+` publik, tipe data, urutan baris), setelah perbaikan otomatis yang dirinci di bagian "Perbaikan Otomatis". Spasi tak terlihat (non-breaking space) dinormalkan menjadi spasi biasa.
- **Jenis relasi** ditentukan dari gaya garis di draw.io:
  - *Asosiasi berarah (open arrow)*: garis dengan kepala panah terbuka di sisi target.
  - *Asosiasi berarah (panah default draw.io)*: garis tanpa pengaturan panah eksplisit; draw.io menampilkannya dengan kepala panah standar di sisi target.
  - *Komposisi*: diamond terisi di sisi sumber (kolom "Dari").
  - *Agregasi*: diamond kosong di sisi sumber (kolom "Dari").
- **Mult.** adalah angka multiplicity (`1` atau `*`). Di diagram asli angka ini berupa label teks terpisah di dekat ujung garis, sehingga dipasangkan ke ujung garis berdasarkan posisinya. Tanda `—` berarti tidak ada label di ujung tersebut.
- **Terhubung via** menunjukkan baris (atribut/method) atau header class tempat ujung garis dipasang di draw.io. Tanda `—` berarti ujung garis tidak menempel ke elemen tertentu.
- **Diagram Mermaid** dibuat dari data yang sama dengan tabel, tetapi tata letaknya diatur otomatis oleh Mermaid sehingga tidak sama dengan posisi class di draw.io.

## Perbaikan Otomatis

| Jenis perbaikan | Jumlah baris |
|---|---|
| Ejaan "kordinator" menjadi "koordinator" | 8 |
| Method tanpa tanda kurung ditambah `()` | 2 |
| Atribut tanpa tipe data diberi tipe `string` | 1 |
| Spasi di sekitar tanda `:` dirapikan menjadi `: ` | 21 |
| Spasi setelah koma pada parameter dirapikan menjadi `, ` | 31 |

Perbaikan yang mengubah nama atau isi (bukan hanya spasi) dirinci di bawah ini:

| Versi | Class | Sebelum | Sesudah |
|---|---|---|---|
| 1 | Matakuliah | `- id_dosen_kordinator: int` | `- id_dosen_koordinator: int` |
| 1 | CPL_CPMK | `- kode_cpl` | `- kode_cpl: string` |
| 2 | Matakuliah | `- id_dosen_kordinator: int` | `- id_dosen_koordinator: int` |
| 3 | Matakuliah | `- id_dosen_kordinator: int` | `- id_dosen_koordinator: int` |
| 4 | Matakuliah | `- id_dosen_kordinator: int` | `- id_dosen_koordinator: int` |
| 5 | Matakuliah | `- id_dosen_kordinator: int` | `- id_dosen_koordinator: int` |
| 5 | Matakuliah | `+ findByKordinator(pjmkId): Collection` | `+ findByKoordinator(pjmkId): Collection` |
| 5 | Kelas | `+ getAllKelas: Collection` | `+ getAllKelas(): Collection` |
| 6 | Matakuliah | `- id_dosen_kordinator: int` | `- id_dosen_koordinator: int` |
| 6 | Matakuliah | `+ findByKordinator(pjmkId): Collection` | `+ findByKoordinator(pjmkId): Collection` |
| 6 | Kelas | `+ getAllKelas: Collection` | `+ getAllKelas(): Collection` |

---

## Class Diagram Versi 1

### Class

#### Pengguna

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_pengguna: int` |
| 2 | `- username: string` |
| 3 | `- password: string` |
| 4 | `- role: enum` |

**Method**

| No | Method |
|---|---|
| 1 | `+ login(): bool` |
| 2 | `+ logout(): void` |
| 3 | `+ cekrole(): String` |

#### Dosen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_dosen: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_dosen: string` |
| 4 | `- nidn: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliahKoordinator(): Collection` |
| 2 | `+ kelasDiajar(): Collection` |

#### Mahasiswa

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_mhs: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_mhs: string` |
| 4 | `- nim: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ ambilKrs(id_kelas: int): bool` |
| 2 | `+ lihatRaporOBE(): array` |

#### Matakuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_mk: string` |
| 2 | `- id_dosen_koordinator: int` |
| 3 | `- nama_mk: string` |
| 4 | `- sks: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ kelas(): Collection` |
| 3 | `+ dosenKoordinator(): Dosen` |

#### Kelas

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kelas: int` |
| 2 | `- kode_mk: string` |
| 3 | `- id_dosen: int` |
| 4 | `- nama_kelas: string` |
| 5 | `- kuota: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliah(): Matakuliah` |
| 2 | `+ dosenPengampu(): Dosen` |
| 3 | `+ cekKuota(): bool` |
| 4 | `+ tambahMahasiswa(id_mhs: int): void` |

#### CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpmk: string` |
| 2 | `- kode_mk: string` |
| 3 | `- deskripsi_cpmk: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpl(): Collection` |
| 2 | `+ subCpmk(): Collection` |
| 3 | `+ matakuliah(): Matakuliah` |

#### CPL

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpl: string` |
| 2 | `- deskripsi_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |

#### CPL_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_cpl_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- kode_cpl: string` |

**Method**

_Tidak ada method pada diagram._

#### Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_sub_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- indikator: string` |
| 4 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ nilaiSubCpmk(): Collection` |

#### Kuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kuliah: int` |
| 2 | `- id_kelas: int` |
| 3 | `- id_mhs: int` |
| 4 | `- semester: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ mahasiswa(): Mahasiswa` |
| 2 | `+ kelas(): Kelas` |
| 3 | `+ nilaiObe(): Collection` |

#### Nilai_Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- kode_sub_cpmk: string` |
| 4 | `- nilai_angka: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ hitungNilaiAkhir(): float` |
| 2 | `+ kuliah(): Kuliah` |
| 3 | `+ subCpmk(): Sub_CPMK` |

### Relasi

| No | Dari | Mult. | Jenis relasi | Ke | Mult. | Terhubung via |
|---|---|---|---|---|---|---|
| 1 | Dosen | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 2 | Mahasiswa | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 3 | Matakuliah | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | header Matakuliah → `+ kelasDiajar(): Collection` |
| 4 | Kelas | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen: int` → `- id_dosen: int` |
| 5 | Matakuliah | 1 | Komposisi (diamond terisi di sisi sumber) | CPMK | * | — |
| 6 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPMK | 1 | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 7 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPL | 1 | `- id_cpl_cpmk: string` → `- kode_cpl: string` |
| 8 | CPMK | 1 | Komposisi (diamond terisi di sisi sumber) | Sub_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 9 | Nilai_Sub_CPMK | * | Asosiasi berarah (open arrow ke target) | Sub_CPMK | 1 | `- kode_sub_cpmk: string` → `- kode_sub_cpmk: string` |
| 10 | Matakuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Kelas | * | `- kode_mk: string` → `- kode_mk: string` |
| 11 | Mahasiswa | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_mhs: int` → `- id_mhs: int` |
| 12 | Kelas | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_kelas: int` → `- id_kelas: int` |
| 13 | Kuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Nilai_Sub_CPMK | * | `- id_kuliah: int` → `- id_kuliah: int` |

### Diagram Mermaid

```mermaid
classDiagram
    class Pengguna {
        -id_pengguna: int
        -username: string
        -password: string
        -role: enum
        +login(): bool
        +logout(): void
        +cekrole(): String
    }
    class Dosen {
        -id_dosen: int
        -id_pengguna: int
        -nama_dosen: string
        -nidn: string
        +matakuliahKoordinator(): Collection
        +kelasDiajar(): Collection
    }
    class Mahasiswa {
        -id_mhs: int
        -id_pengguna: int
        -nama_mhs: string
        -nim: string
        +ambilKrs(id_kelas: int): bool
        +lihatRaporOBE(): array
    }
    class Matakuliah {
        -kode_mk: string
        -id_dosen_koordinator: int
        -nama_mk: string
        -sks: int
        +cpmk(): Collection
        +kelas(): Collection
        +dosenKoordinator(): Dosen
    }
    class Kelas {
        -id_kelas: int
        -kode_mk: string
        -id_dosen: int
        -nama_kelas: string
        -kuota: int
        +matakuliah(): Matakuliah
        +dosenPengampu(): Dosen
        +cekKuota(): bool
        +tambahMahasiswa(id_mhs: int): void
    }
    class CPMK {
        -kode_cpmk: string
        -kode_mk: string
        -deskripsi_cpmk: string
        +cpl(): Collection
        +subCpmk(): Collection
        +matakuliah(): Matakuliah
    }
    class CPL {
        -kode_cpl: string
        -deskripsi_cpl: string
        +cpmk(): Collection
    }
    class CPL_CPMK {
        -id_cpl_cpmk: string
        -kode_cpmk: string
        -kode_cpl: string
    }
    class Sub_CPMK {
        -kode_sub_cpmk: string
        -kode_cpmk: string
        -indikator: string
        -bobot_persentase: float
        +cpmk(): CPMK
        +nilaiSubCpmk(): Collection
    }
    class Kuliah {
        -id_kuliah: int
        -id_kelas: int
        -id_mhs: int
        -semester: string
        +mahasiswa(): Mahasiswa
        +kelas(): Kelas
        +nilaiObe(): Collection
    }
    class Nilai_Sub_CPMK {
        -id_nilai: int
        -id_kuliah: int
        -kode_sub_cpmk: string
        -nilai_angka: float
        +hitungNilaiAkhir(): float
        +kuliah(): Kuliah
        +subCpmk(): Sub_CPMK
    }
    Dosen "1" --> "1" Pengguna
    Mahasiswa "1" --> "1" Pengguna
    Matakuliah "*" --> "1" Dosen
    Kelas "*" --> "1" Dosen
    Matakuliah "1" *-- "*" CPMK
    CPL_CPMK "*" --> "1" CPMK
    CPL_CPMK "*" --> "1" CPL
    CPMK "1" *-- "*" Sub_CPMK
    Nilai_Sub_CPMK "*" --> "1" Sub_CPMK
    Matakuliah "1" o-- "*" Kelas
    Mahasiswa "1" o-- "*" Kuliah
    Kelas "1" o-- "*" Kuliah
    Kuliah "1" o-- "*" Nilai_Sub_CPMK
```

---

## Class Diagram Versi 2

### Class

#### Pengguna

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_pengguna: int` |
| 2 | `- username: string` |
| 3 | `- password: string` |
| 4 | `- role: enum` |

**Method**

| No | Method |
|---|---|
| 1 | `+ login(): bool` |
| 2 | `+ logout(): void` |
| 3 | `+ cekrole(): String` |
| 4 | `+ registrasi(data): void` |
| 5 | `+ updateProfil(data): bool` |
| 6 | `+ gantiPassword(data): void` |
| 7 | `+ aktifkanAkun(id_pengguna): bool` |

#### Dosen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_dosen: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_dosen: string` |
| 4 | `- nidn: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliahKoordinator(): Collection` |
| 2 | `+ kelasDiajar(): Collection` |
| 3 | `+ tambahDosen(data): void` |
| 4 | `+ updateDosen(id_dosen, data): bool` |
| 5 | `+ hapusDosen(id_dosen): void` |

#### Mahasiswa

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_mhs: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_mhs: string` |
| 4 | `- nim: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ ambilKrs(id_kelas: int): bool` |
| 2 | `+ lihatRaporOBE(): array` |
| 3 | `+ tambahMahasiswa(data): void` |
| 4 | `+ updateMahasiswa(id_mhs, data): void` |
| 5 | `+ hapusMahasiswa(id_mhs): void` |

#### Matakuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_mk: string` |
| 2 | `- id_dosen_koordinator: int` |
| 3 | `- nama_mk: string` |
| 4 | `- sks: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ kelas(): Collection` |
| 3 | `+ dosenKoordinator(): Dosen` |
| 4 | `+ tambahMatakuliah(data): void` |
| 5 | `+ updateMatakuliah(kode_mk, data): bool` |
| 6 | `+ hapusMatakuliah(kode_mk): void` |

#### Kelas

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kelas: int` |
| 2 | `- kode_mk: string` |
| 3 | `- id_dosen: int` |
| 4 | `- nama_kelas: string` |
| 5 | `- kuota: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliah(): Matakuliah` |
| 2 | `+ dosenPengampu(): Dosen` |
| 3 | `+ cekKuota(): bool` |
| 4 | `+ tambahMahasiswa(id_mhs): void` |
| 5 | `+ tambahKelas(data): bool` |
| 6 | `+ updateKelas(id_kelas, data): bool` |
| 7 | `+ hapusKelas(id_kelas): void` |
| 8 | `+ hapusMahasiswaDariKelas(id_mhs): bool` |

#### CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpmk: string` |
| 2 | `- kode_mk: string` |
| 3 | `- deskripsi_cpmk: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpl(): Collection` |
| 2 | `+ subCpmk(): Collection` |
| 3 | `+ matakuliah(): Matakuliah` |
| 4 | `+ tambahCPMK(data): void` |
| 5 | `+ updateCPMK(kode_cpmk, data): bool` |
| 6 | `+ hapusCPMK(kode_cpmk): void` |

#### CPL

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpl: string` |
| 2 | `- deskripsi_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ tambahCPL(data): void` |
| 3 | `+ updateCPL(kode_cpl, data): bool` |
| 4 | `+ hapusCPL(kode_cpl): void` |

#### Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_sub_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- indikator: string` |
| 4 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ nilaiSubCpmk(): Collection` |
| 3 | `+ tambahSubCpmk(data): void` |
| 4 | `+ updateSubCpmk(kode_sub_cpmk, data): void` |
| 5 | `+ hapusSubCpmk(kode_sub_cpmk): void` |

#### Kuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kuliah: int` |
| 2 | `- id_kelas: int` |
| 3 | `- id_mhs: int` |
| 4 | `- semester: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ mahasiswa(): Mahasiswa` |
| 2 | `+ kelas(): Kelas` |
| 3 | `+ nilaiObe(): Collection` |
| 4 | `+ tambahKuliah(data): void` |
| 5 | `+ updateKuliah(id_kuliah, data): bool` |
| 6 | `+ hapusKuliah(id_kuliah): void` |

#### Nilai_Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- kode_sub_cpmk: string` |
| 4 | `- nilai_angka: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ hitungNilaiAkhir(): float` |
| 2 | `+ kuliah(): Kuliah` |
| 3 | `+ subCpmk(): Sub_CPMK` |
| 4 | `+ inputNilai(data): void` |
| 5 | `+ updateNilai(id_nilai, data): void` |
| 6 | `+ hapusNilai(id_nilai): bool` |

#### CPL_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_cpl_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- kode_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ tambahRelasi(kode_cpl, kode_cpmk): void` |
| 2 | `+ hapusRelasi(id_cpl_cpmk): bool` |

### Relasi

| No | Dari | Mult. | Jenis relasi | Ke | Mult. | Terhubung via |
|---|---|---|---|---|---|---|
| 1 | Dosen | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 2 | Mahasiswa | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 3 | Matakuliah | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen_koordinator: int` → `- id_dosen: int` |
| 4 | Kelas | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen: int` → `- id_dosen: int` |
| 5 | Matakuliah | 1 | Komposisi (diamond terisi di sisi sumber) | CPMK | * | `- kode_mk: string` → — |
| 6 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPMK | 1 | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 7 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPL | 1 | `- kode_cpl: string` → `- kode_cpl: string` |
| 8 | CPMK | 1 | Komposisi (diamond terisi di sisi sumber) | Sub_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 9 | Nilai_Sub_CPMK | * | Asosiasi berarah (open arrow ke target) | Sub_CPMK | 1 | `- kode_sub_cpmk: string` → `- kode_sub_cpmk: string` |
| 10 | Matakuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Kelas | * | `- kode_mk: string` → `- kode_mk: string` |
| 11 | Mahasiswa | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_mhs: int` → `- id_mhs: int` |
| 12 | Kelas | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_kelas: int` → `- id_kelas: int` |
| 13 | Kuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Nilai_Sub_CPMK | * | `- id_kuliah: int` → `- id_kuliah: int` |

### Diagram Mermaid

```mermaid
classDiagram
    class Pengguna {
        -id_pengguna: int
        -username: string
        -password: string
        -role: enum
        +login(): bool
        +logout(): void
        +cekrole(): String
        +registrasi(data): void
        +updateProfil(data): bool
        +gantiPassword(data): void
        +aktifkanAkun(id_pengguna): bool
    }
    class Dosen {
        -id_dosen: int
        -id_pengguna: int
        -nama_dosen: string
        -nidn: string
        +matakuliahKoordinator(): Collection
        +kelasDiajar(): Collection
        +tambahDosen(data): void
        +updateDosen(id_dosen, data): bool
        +hapusDosen(id_dosen): void
    }
    class Mahasiswa {
        -id_mhs: int
        -id_pengguna: int
        -nama_mhs: string
        -nim: string
        +ambilKrs(id_kelas: int): bool
        +lihatRaporOBE(): array
        +tambahMahasiswa(data): void
        +updateMahasiswa(id_mhs, data): void
        +hapusMahasiswa(id_mhs): void
    }
    class Matakuliah {
        -kode_mk: string
        -id_dosen_koordinator: int
        -nama_mk: string
        -sks: int
        +cpmk(): Collection
        +kelas(): Collection
        +dosenKoordinator(): Dosen
        +tambahMatakuliah(data): void
        +updateMatakuliah(kode_mk, data): bool
        +hapusMatakuliah(kode_mk): void
    }
    class Kelas {
        -id_kelas: int
        -kode_mk: string
        -id_dosen: int
        -nama_kelas: string
        -kuota: int
        +matakuliah(): Matakuliah
        +dosenPengampu(): Dosen
        +cekKuota(): bool
        +tambahMahasiswa(id_mhs): void
        +tambahKelas(data): bool
        +updateKelas(id_kelas, data): bool
        +hapusKelas(id_kelas): void
        +hapusMahasiswaDariKelas(id_mhs): bool
    }
    class CPMK {
        -kode_cpmk: string
        -kode_mk: string
        -deskripsi_cpmk: string
        +cpl(): Collection
        +subCpmk(): Collection
        +matakuliah(): Matakuliah
        +tambahCPMK(data): void
        +updateCPMK(kode_cpmk, data): bool
        +hapusCPMK(kode_cpmk): void
    }
    class CPL {
        -kode_cpl: string
        -deskripsi_cpl: string
        +cpmk(): Collection
        +tambahCPL(data): void
        +updateCPL(kode_cpl, data): bool
        +hapusCPL(kode_cpl): void
    }
    class Sub_CPMK {
        -kode_sub_cpmk: string
        -kode_cpmk: string
        -indikator: string
        -bobot_persentase: float
        +cpmk(): CPMK
        +nilaiSubCpmk(): Collection
        +tambahSubCpmk(data): void
        +updateSubCpmk(kode_sub_cpmk, data): void
        +hapusSubCpmk(kode_sub_cpmk): void
    }
    class Kuliah {
        -id_kuliah: int
        -id_kelas: int
        -id_mhs: int
        -semester: string
        +mahasiswa(): Mahasiswa
        +kelas(): Kelas
        +nilaiObe(): Collection
        +tambahKuliah(data): void
        +updateKuliah(id_kuliah, data): bool
        +hapusKuliah(id_kuliah): void
    }
    class Nilai_Sub_CPMK {
        -id_nilai: int
        -id_kuliah: int
        -kode_sub_cpmk: string
        -nilai_angka: float
        +hitungNilaiAkhir(): float
        +kuliah(): Kuliah
        +subCpmk(): Sub_CPMK
        +inputNilai(data): void
        +updateNilai(id_nilai, data): void
        +hapusNilai(id_nilai): bool
    }
    class CPL_CPMK {
        -id_cpl_cpmk: string
        -kode_cpmk: string
        -kode_cpl: string
        +tambahRelasi(kode_cpl, kode_cpmk): void
        +hapusRelasi(id_cpl_cpmk): bool
    }
    Dosen "1" --> "1" Pengguna
    Mahasiswa "1" --> "1" Pengguna
    Matakuliah "*" --> "1" Dosen
    Kelas "*" --> "1" Dosen
    Matakuliah "1" *-- "*" CPMK
    CPL_CPMK "*" --> "1" CPMK
    CPL_CPMK "*" --> "1" CPL
    CPMK "1" *-- "*" Sub_CPMK
    Nilai_Sub_CPMK "*" --> "1" Sub_CPMK
    Matakuliah "1" o-- "*" Kelas
    Mahasiswa "1" o-- "*" Kuliah
    Kelas "1" o-- "*" Kuliah
    Kuliah "1" o-- "*" Nilai_Sub_CPMK
```

---

## Class Diagram Versi 3

### Class

#### Pengguna

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_pengguna: int` |
| 2 | `- username: string` |
| 3 | `- password: string` |
| 4 | `- role: enum` |
| 5 | `- is_active: bool` |

**Method**

| No | Method |
|---|---|
| 1 | `+ login(): bool` |
| 2 | `+ logout(): void` |
| 3 | `+ cekrole(): String` |
| 4 | `+ registrasi(data): void` |
| 5 | `+ updateProfil(data): bool` |
| 6 | `+ gantiPassword(data): void` |
| 7 | `+ hapusAkun(id_pengguna): void` |
| 8 | `+ nonaktifkanAkun(id_pengguna): bool` |

#### Dosen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_dosen: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_dosen: string` |
| 4 | `- nidn: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliahKoordinator(): Collection` |
| 2 | `+ kelasDiajar(): Collection` |
| 3 | `+ tambahDosen(data): void` |
| 4 | `+ updateDosen(id_dosen, data): bool` |
| 5 | `+ hapusDosen(id_dosen): void` |

#### Mahasiswa

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_mhs: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_mhs: string` |
| 4 | `- nim: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ ambilKrs(id_kelas: int): bool` |
| 2 | `+ lihatRaporOBE(): array` |
| 3 | `+ tambahMahasiswa(data): void` |
| 4 | `+ updateMahasiswa(id_mhs, data): void` |
| 5 | `+ hapusMahasiswa(id_mhs): void` |

#### Matakuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_mk: string` |
| 2 | `- id_dosen_koordinator: int` |
| 3 | `- nama_mk: string` |
| 4 | `- sks: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ kelas(): Collection` |
| 3 | `+ dosenKoordinator(): Dosen` |
| 4 | `+ tambahMatakuliah(data): void` |
| 5 | `+ updateMatakuliah(kode_mk, data): bool` |
| 6 | `+ hapusMatakuliah(kode_mk): void` |

#### Kelas

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kelas: int` |
| 2 | `- kode_mk: string` |
| 3 | `- id_dosen: int` |
| 4 | `- nama_kelas: string` |
| 5 | `- kuota: int` |
| 6 | `- hari: string` |
| 7 | `- jam_mulai: time` |
| 8 | `- jam_selesai: time` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliah(): Matakuliah` |
| 2 | `+ dosenPengampu(): Dosen` |
| 3 | `+ cekKuota(): bool` |
| 4 | `+ cekBentrokJadwal(id_dosen): bool` |
| 5 | `+ tambahMahasiswa(id_mhs): void` |
| 6 | `+ tambahKelas(data): bool` |
| 7 | `+ updateKelas(id_kelas, data): bool` |
| 8 | `+ hapusKelas(id_kelas): void` |
| 9 | `+ hapusMahasiswaDariKelas(id_mhs): bool` |

#### CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpmk: string` |
| 2 | `- kode_mk: string` |
| 3 | `- deskripsi_cpmk: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpl(): Collection` |
| 2 | `+ subCpmk(): Collection` |
| 3 | `+ matakuliah(): Matakuliah` |
| 4 | `+ tambahCPMK(data): void` |
| 5 | `+ updateCPMK(kode_cpmk, data): bool` |
| 6 | `+ hapusCPMK(kode_cpmk): void` |

#### CPL

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpl: string` |
| 2 | `- deskripsi_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ tambahCPL(data): void` |
| 3 | `+ updateCPL(kode_cpl, data): bool` |
| 4 | `+ hapusCPL(kode_cpl): void` |

#### Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_sub_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- indikator: string` |
| 4 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ nilaiSubCpmk(): Collection` |
| 3 | `+ instrumenPenilaian(): Collection` |
| 4 | `+ tambahSubCpmk(data): void` |
| 5 | `+ updateSubCpmk(kode_sub_cpmk, data): void` |
| 6 | `+ hapusSubCpmk(kode_sub_cpmk): void` |

#### Kuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kuliah: int` |
| 2 | `- id_kelas: int` |
| 3 | `- id_mhs: int` |
| 4 | `- semester: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ mahasiswa(): Mahasiswa` |
| 2 | `+ kelas(): Kelas` |
| 3 | `+ nilaiObe(): Collection` |
| 4 | `+ tambahKuliah(data): void` |
| 5 | `+ updateKuliah(id_kuliah, data): bool` |
| 6 | `+ hapusKuliah(id_kuliah): void` |

#### Nilai_Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- kode_sub_cpmk: string` |
| 4 | `- nilai_angka: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ hitungNilaiAkhir(): float` |
| 2 | `+ kuliah(): Kuliah` |
| 3 | `+ subCpmk(): Sub_CPMK` |
| 4 | `+ inputNilai(data): void` |
| 5 | `+ updateNilai(id_nilai, data): void` |
| 6 | `+ hapusNilai(id_nilai): bool` |

#### CPL_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_cpl_cpmk: int` |
| 2 | `- kode_cpmk: string` |
| 3 | `- kode_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ tambahRelasi(kode_cpl, kode_cpmk): void` |
| 2 | `+ hapusRelasi(id_cpl_cpmk): bool` |

#### Nilai_Instrumen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai_instrumen: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- id_instrumen: int` |
| 4 | `- nilai: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ kuliah(): Kuliah` |
| 2 | `+ instrumen(): Instrumen_Penilaian` |
| 3 | `+ inputNilai(data): void` |
| 4 | `+ updateNilai(id_nilai_instrumen, data): void` |

#### Instrumen_Penilaian

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_instrumen: int` |
| 2 | `- kode_sub_cpmk: string` |
| 3 | `- jenis_instrumen: enum` |
| 4 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ subCpmk(): Sub_CPMK` |
| 2 | `+ tambahInstrumen(data): void` |
| 3 | `+ updateInstrumen(id_instrumen, data): bool` |
| 4 | `+ hapusInstrumen(id_instrumen): void` |
| 5 | `+ validasiTotalBobot(kode_sub_cpmk): bool` |

### Relasi

| No | Dari | Mult. | Jenis relasi | Ke | Mult. | Terhubung via |
|---|---|---|---|---|---|---|
| 1 | Dosen | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 2 | Mahasiswa | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 3 | Matakuliah | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen_koordinator: int` → `- id_dosen: int` |
| 4 | Kelas | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen: int` → `- id_dosen: int` |
| 5 | Matakuliah | 1 | Komposisi (diamond terisi di sisi sumber) | CPMK | * | `- kode_mk: string` → — |
| 6 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPMK | 1 | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 7 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPL | 1 | `- kode_cpl: string` → `- kode_cpl: string` |
| 8 | CPMK | 1 | Komposisi (diamond terisi di sisi sumber) | Sub_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 9 | Nilai_Sub_CPMK | * | Asosiasi berarah (open arrow ke target) | Sub_CPMK | 1 | `- kode_sub_cpmk: string` → `- kode_sub_cpmk: string` |
| 10 | Matakuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Kelas | * | `- kode_mk: string` → `- kode_mk: string` |
| 11 | Mahasiswa | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | — |
| 12 | Kelas | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_kelas: int` → `- id_kelas: int` |
| 13 | Kuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Nilai_Sub_CPMK | * | `- id_kuliah: int` → `- id_kuliah: int` |
| 14 | Sub_CPMK | 1 | Asosiasi berarah (panah default draw.io ke target) | Instrumen_Penilaian | * | `- kode_sub_cpmk: string` → `- kode_sub_cpmk: string` |
| 15 | Instrumen_Penilaian | 1 | Asosiasi berarah (panah default draw.io ke target) | Nilai_Instrumen | * | `- id_instrumen: int` → `- id_instrumen: int` |
| 16 | Kuliah | 1 | Asosiasi berarah (panah default draw.io ke target) | Nilai_Instrumen | * | `- id_kuliah: int` → `- id_kuliah: int` |

### Diagram Mermaid

```mermaid
classDiagram
    class Pengguna {
        -id_pengguna: int
        -username: string
        -password: string
        -role: enum
        -is_active: bool
        +login(): bool
        +logout(): void
        +cekrole(): String
        +registrasi(data): void
        +updateProfil(data): bool
        +gantiPassword(data): void
        +hapusAkun(id_pengguna): void
        +nonaktifkanAkun(id_pengguna): bool
    }
    class Dosen {
        -id_dosen: int
        -id_pengguna: int
        -nama_dosen: string
        -nidn: string
        +matakuliahKoordinator(): Collection
        +kelasDiajar(): Collection
        +tambahDosen(data): void
        +updateDosen(id_dosen, data): bool
        +hapusDosen(id_dosen): void
    }
    class Mahasiswa {
        -id_mhs: int
        -id_pengguna: int
        -nama_mhs: string
        -nim: string
        +ambilKrs(id_kelas: int): bool
        +lihatRaporOBE(): array
        +tambahMahasiswa(data): void
        +updateMahasiswa(id_mhs, data): void
        +hapusMahasiswa(id_mhs): void
    }
    class Matakuliah {
        -kode_mk: string
        -id_dosen_koordinator: int
        -nama_mk: string
        -sks: int
        +cpmk(): Collection
        +kelas(): Collection
        +dosenKoordinator(): Dosen
        +tambahMatakuliah(data): void
        +updateMatakuliah(kode_mk, data): bool
        +hapusMatakuliah(kode_mk): void
    }
    class Kelas {
        -id_kelas: int
        -kode_mk: string
        -id_dosen: int
        -nama_kelas: string
        -kuota: int
        -hari: string
        -jam_mulai: time
        -jam_selesai: time
        +matakuliah(): Matakuliah
        +dosenPengampu(): Dosen
        +cekKuota(): bool
        +cekBentrokJadwal(id_dosen): bool
        +tambahMahasiswa(id_mhs): void
        +tambahKelas(data): bool
        +updateKelas(id_kelas, data): bool
        +hapusKelas(id_kelas): void
        +hapusMahasiswaDariKelas(id_mhs): bool
    }
    class CPMK {
        -kode_cpmk: string
        -kode_mk: string
        -deskripsi_cpmk: string
        +cpl(): Collection
        +subCpmk(): Collection
        +matakuliah(): Matakuliah
        +tambahCPMK(data): void
        +updateCPMK(kode_cpmk, data): bool
        +hapusCPMK(kode_cpmk): void
    }
    class CPL {
        -kode_cpl: string
        -deskripsi_cpl: string
        +cpmk(): Collection
        +tambahCPL(data): void
        +updateCPL(kode_cpl, data): bool
        +hapusCPL(kode_cpl): void
    }
    class Sub_CPMK {
        -kode_sub_cpmk: string
        -kode_cpmk: string
        -indikator: string
        -bobot_persentase: float
        +cpmk(): CPMK
        +nilaiSubCpmk(): Collection
        +instrumenPenilaian(): Collection
        +tambahSubCpmk(data): void
        +updateSubCpmk(kode_sub_cpmk, data): void
        +hapusSubCpmk(kode_sub_cpmk): void
    }
    class Kuliah {
        -id_kuliah: int
        -id_kelas: int
        -id_mhs: int
        -semester: string
        +mahasiswa(): Mahasiswa
        +kelas(): Kelas
        +nilaiObe(): Collection
        +tambahKuliah(data): void
        +updateKuliah(id_kuliah, data): bool
        +hapusKuliah(id_kuliah): void
    }
    class Nilai_Sub_CPMK {
        -id_nilai: int
        -id_kuliah: int
        -kode_sub_cpmk: string
        -nilai_angka: float
        +hitungNilaiAkhir(): float
        +kuliah(): Kuliah
        +subCpmk(): Sub_CPMK
        +inputNilai(data): void
        +updateNilai(id_nilai, data): void
        +hapusNilai(id_nilai): bool
    }
    class CPL_CPMK {
        -id_cpl_cpmk: int
        -kode_cpmk: string
        -kode_cpl: string
        +tambahRelasi(kode_cpl, kode_cpmk): void
        +hapusRelasi(id_cpl_cpmk): bool
    }
    class Nilai_Instrumen {
        -id_nilai_instrumen: int
        -id_kuliah: int
        -id_instrumen: int
        -nilai: float
        +kuliah(): Kuliah
        +instrumen(): Instrumen_Penilaian
        +inputNilai(data): void
        +updateNilai(id_nilai_instrumen, data): void
    }
    class Instrumen_Penilaian {
        -id_instrumen: int
        -kode_sub_cpmk: string
        -jenis_instrumen: enum
        -bobot_persentase: float
        +subCpmk(): Sub_CPMK
        +tambahInstrumen(data): void
        +updateInstrumen(id_instrumen, data): bool
        +hapusInstrumen(id_instrumen): void
        +validasiTotalBobot(kode_sub_cpmk): bool
    }
    Dosen "1" --> "1" Pengguna
    Mahasiswa "1" --> "1" Pengguna
    Matakuliah "*" --> "1" Dosen
    Kelas "*" --> "1" Dosen
    Matakuliah "1" *-- "*" CPMK
    CPL_CPMK "*" --> "1" CPMK
    CPL_CPMK "*" --> "1" CPL
    CPMK "1" *-- "*" Sub_CPMK
    Nilai_Sub_CPMK "*" --> "1" Sub_CPMK
    Matakuliah "1" o-- "*" Kelas
    Mahasiswa "1" o-- "*" Kuliah
    Kelas "1" o-- "*" Kuliah
    Kuliah "1" o-- "*" Nilai_Sub_CPMK
    Sub_CPMK "1" --> "*" Instrumen_Penilaian
    Instrumen_Penilaian "1" --> "*" Nilai_Instrumen
    Kuliah "1" --> "*" Nilai_Instrumen
```

---

## Class Diagram Versi 4

### Class

#### Pengguna

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_pengguna: int` |
| 2 | `- username: string` |
| 3 | `- password: string` |
| 4 | `- role: enum` |
| 5 | `- is_active: bool` |

**Method**

| No | Method |
|---|---|
| 1 | `+ login(): bool` |
| 2 | `+ logout(): void` |
| 3 | `+ cekrole(): String` |
| 4 | `+ registrasi(data): void` |
| 5 | `+ updateProfil(data): bool` |
| 6 | `+ gantiPassword(data): void` |
| 7 | `+ hapusAkun(id_pengguna): void` |
| 8 | `+ nonaktifkanAkun(id_pengguna): bool` |

#### Dosen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_dosen: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_dosen: string` |
| 4 | `- nidn: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliahKoordinator(): Collection` |
| 2 | `+ kelasDiajar(): Collection` |
| 3 | `+ tambahDosen(data): void` |
| 4 | `+ updateDosen(id_dosen, data): bool` |
| 5 | `+ hapusDosen(id_dosen): void` |

#### Mahasiswa

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_mhs: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_mhs: string` |
| 4 | `- nim: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ ambilKrs(id_kelas: int): bool` |
| 2 | `+ lihatRaporOBE(): array` |
| 3 | `+ tambahMahasiswa(data): void` |
| 4 | `+ updateMahasiswa(id_mhs, data): void` |
| 5 | `+ hapusMahasiswa(id_mhs): void` |

#### Matakuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_mk: string` |
| 2 | `- id_dosen_koordinator: int` |
| 3 | `- nama_mk: string` |
| 4 | `- sks: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ kelas(): Collection` |
| 3 | `+ dosenKoordinator(): Dosen` |
| 4 | `+ tambahMatakuliah(data): void` |
| 5 | `+ updateMatakuliah(kode_mk, data): bool` |
| 6 | `+ hapusMatakuliah(kode_mk): void` |

#### Kelas

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kelas: int` |
| 2 | `- kode_mk: string` |
| 3 | `- id_dosen: int` |
| 4 | `- nama_kelas: string` |
| 5 | `- kuota: int` |
| 6 | `- hari: string` |
| 7 | `- jam_mulai: time` |
| 8 | `- jam_selesai: time` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliah(): Matakuliah` |
| 2 | `+ dosenPengampu(): Dosen` |
| 3 | `+ cekKuota(): bool` |
| 4 | `+ cekBentrokJadwal(id_dosen): bool` |
| 5 | `+ tambahMahasiswa(id_mhs): void` |
| 6 | `+ tambahKelas(data): bool` |
| 7 | `+ updateKelas(id_kelas, data): bool` |
| 8 | `+ hapusKelas(id_kelas): void` |
| 9 | `+ hapusMahasiswaDariKelas(id_mhs): bool` |

#### CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpmk: string` |
| 2 | `- kode_mk: string` |
| 3 | `- deskripsi_cpmk: string` |
| 4 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpl(): Collection` |
| 2 | `+ subCpmk(): Collection` |
| 3 | `+ matakuliah(): Matakuliah` |
| 4 | `+ tambahCPMK(data): void` |
| 5 | `+ updateCPMK(kode_cpmk, data): bool` |
| 6 | `+ hapusCPMK(kode_cpmk): void` |
| 7 | `+ validasiTotalBobotCpmk(kode_mk): bool` |

#### CPL

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpl: string` |
| 2 | `- deskripsi_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ tambahCPL(data): void` |
| 3 | `+ updateCPL(kode_cpl, data): bool` |
| 4 | `+ hapusCPL(kode_cpl): void` |

#### Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_sub_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- indikator: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ tambahSubCpmk(data): void` |
| 3 | `+ updateSubCpmk(kode_sub_cpmk, data): void` |
| 4 | `+ hapusSubCpmk(kode_sub_cpmk): void` |

#### Kuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kuliah: int` |
| 2 | `- id_kelas: int` |
| 3 | `- id_mhs: int` |
| 4 | `- semester: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ mahasiswa(): Mahasiswa` |
| 2 | `+ kelas(): Kelas` |
| 3 | `+ nilaiObe(): Collection` |
| 4 | `+ tambahKuliah(data): void` |
| 5 | `+ updateKuliah(id_kuliah, data): bool` |
| 6 | `+ hapusKuliah(id_kuliah): void` |

#### Nilai_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- kode_cpmk: string` |
| 4 | `- nilai_angka: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ hitungNilaiAkhir(): float` |
| 2 | `+ kuliah(): Kuliah` |
| 3 | `+ cpmk(): CPMK` |
| 4 | `+ inputNilai(data): void` |
| 5 | `+ updateNilai(id_nilai, data): void` |
| 6 | `+ hapusNilai(id_nilai): bool` |

#### CPL_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_cpl_cpmk: int` |
| 2 | `- kode_cpmk: string` |
| 3 | `- kode_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ tambahRelasi(kode_cpl, kode_cpmk): void` |
| 2 | `+ hapusRelasi(id_cpl_cpmk): bool` |

#### Nilai_Instrumen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai_instrumen: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- id_instrumen: int` |
| 4 | `- nilai: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ kuliah(): Kuliah` |
| 2 | `+ instrumen(): Instrumen_Penilaian` |
| 3 | `+ inputNilai(data): void` |
| 4 | `+ updateNilai(id_nilai_instrumen, data): void` |

#### Instrumen_Penilaian

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_instrumen: int` |
| 2 | `- kode_cpmk: string` |
| 3 | `- jenis_instrumen: enum` |
| 4 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ tambahInstrumen(data): void` |
| 3 | `+ updateInstrumen(id_instrumen, data): bool` |
| 4 | `+ hapusInstrumen(id_instrumen): void` |
| 5 | `+ validasiTotalBobot(kode_cpmk): bool` |

### Relasi

| No | Dari | Mult. | Jenis relasi | Ke | Mult. | Terhubung via |
|---|---|---|---|---|---|---|
| 1 | Dosen | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 2 | Mahasiswa | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 3 | Matakuliah | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen_koordinator: int` → `- id_dosen: int` |
| 4 | Kelas | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen: int` → `- id_dosen: int` |
| 5 | Matakuliah | 1 | Komposisi (diamond terisi di sisi sumber) | CPMK | * | `- kode_mk: string` → `- kode_mk: string` |
| 6 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPMK | 1 | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 7 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPL | 1 | `- kode_cpl: string` → `- kode_cpl: string` |
| 8 | CPMK | — | Komposisi (diamond terisi di sisi sumber) | Sub_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 9 | Matakuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Kelas | * | `- kode_mk: string` → `- kode_mk: string` |
| 10 | Mahasiswa | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | — |
| 11 | Kelas | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_kelas: int` → `- id_kelas: int` |
| 12 | Kuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Nilai_CPMK | * | `- id_kuliah: int` → `- id_kuliah: int` |
| 13 | Instrumen_Penilaian | 1 | Asosiasi berarah (panah default draw.io ke target) | Nilai_Instrumen | * | `- id_instrumen: int` → `- id_instrumen: int` |
| 14 | Kuliah | 1 | Asosiasi berarah (panah default draw.io ke target) | Nilai_Instrumen | * | `- id_kuliah: int` → `- id_kuliah: int` |
| 15 | CPMK | — | Asosiasi berarah (panah default draw.io ke target) | Nilai_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 16 | CPMK | — | Asosiasi berarah (panah default draw.io ke target) | Instrumen_Penilaian | * | `- kode_cpmk: string` → `- kode_cpmk: string` |

### Diagram Mermaid

```mermaid
classDiagram
    class Pengguna {
        -id_pengguna: int
        -username: string
        -password: string
        -role: enum
        -is_active: bool
        +login(): bool
        +logout(): void
        +cekrole(): String
        +registrasi(data): void
        +updateProfil(data): bool
        +gantiPassword(data): void
        +hapusAkun(id_pengguna): void
        +nonaktifkanAkun(id_pengguna): bool
    }
    class Dosen {
        -id_dosen: int
        -id_pengguna: int
        -nama_dosen: string
        -nidn: string
        +matakuliahKoordinator(): Collection
        +kelasDiajar(): Collection
        +tambahDosen(data): void
        +updateDosen(id_dosen, data): bool
        +hapusDosen(id_dosen): void
    }
    class Mahasiswa {
        -id_mhs: int
        -id_pengguna: int
        -nama_mhs: string
        -nim: string
        +ambilKrs(id_kelas: int): bool
        +lihatRaporOBE(): array
        +tambahMahasiswa(data): void
        +updateMahasiswa(id_mhs, data): void
        +hapusMahasiswa(id_mhs): void
    }
    class Matakuliah {
        -kode_mk: string
        -id_dosen_koordinator: int
        -nama_mk: string
        -sks: int
        +cpmk(): Collection
        +kelas(): Collection
        +dosenKoordinator(): Dosen
        +tambahMatakuliah(data): void
        +updateMatakuliah(kode_mk, data): bool
        +hapusMatakuliah(kode_mk): void
    }
    class Kelas {
        -id_kelas: int
        -kode_mk: string
        -id_dosen: int
        -nama_kelas: string
        -kuota: int
        -hari: string
        -jam_mulai: time
        -jam_selesai: time
        +matakuliah(): Matakuliah
        +dosenPengampu(): Dosen
        +cekKuota(): bool
        +cekBentrokJadwal(id_dosen): bool
        +tambahMahasiswa(id_mhs): void
        +tambahKelas(data): bool
        +updateKelas(id_kelas, data): bool
        +hapusKelas(id_kelas): void
        +hapusMahasiswaDariKelas(id_mhs): bool
    }
    class CPMK {
        -kode_cpmk: string
        -kode_mk: string
        -deskripsi_cpmk: string
        -bobot_persentase: float
        +cpl(): Collection
        +subCpmk(): Collection
        +matakuliah(): Matakuliah
        +tambahCPMK(data): void
        +updateCPMK(kode_cpmk, data): bool
        +hapusCPMK(kode_cpmk): void
        +validasiTotalBobotCpmk(kode_mk): bool
    }
    class CPL {
        -kode_cpl: string
        -deskripsi_cpl: string
        +cpmk(): Collection
        +tambahCPL(data): void
        +updateCPL(kode_cpl, data): bool
        +hapusCPL(kode_cpl): void
    }
    class Sub_CPMK {
        -kode_sub_cpmk: string
        -kode_cpmk: string
        -indikator: string
        +cpmk(): CPMK
        +tambahSubCpmk(data): void
        +updateSubCpmk(kode_sub_cpmk, data): void
        +hapusSubCpmk(kode_sub_cpmk): void
    }
    class Kuliah {
        -id_kuliah: int
        -id_kelas: int
        -id_mhs: int
        -semester: string
        +mahasiswa(): Mahasiswa
        +kelas(): Kelas
        +nilaiObe(): Collection
        +tambahKuliah(data): void
        +updateKuliah(id_kuliah, data): bool
        +hapusKuliah(id_kuliah): void
    }
    class Nilai_CPMK {
        -id_nilai: int
        -id_kuliah: int
        -kode_cpmk: string
        -nilai_angka: float
        +hitungNilaiAkhir(): float
        +kuliah(): Kuliah
        +cpmk(): CPMK
        +inputNilai(data): void
        +updateNilai(id_nilai, data): void
        +hapusNilai(id_nilai): bool
    }
    class CPL_CPMK {
        -id_cpl_cpmk: int
        -kode_cpmk: string
        -kode_cpl: string
        +tambahRelasi(kode_cpl, kode_cpmk): void
        +hapusRelasi(id_cpl_cpmk): bool
    }
    class Nilai_Instrumen {
        -id_nilai_instrumen: int
        -id_kuliah: int
        -id_instrumen: int
        -nilai: float
        +kuliah(): Kuliah
        +instrumen(): Instrumen_Penilaian
        +inputNilai(data): void
        +updateNilai(id_nilai_instrumen, data): void
    }
    class Instrumen_Penilaian {
        -id_instrumen: int
        -kode_cpmk: string
        -jenis_instrumen: enum
        -bobot_persentase: float
        +cpmk(): CPMK
        +tambahInstrumen(data): void
        +updateInstrumen(id_instrumen, data): bool
        +hapusInstrumen(id_instrumen): void
        +validasiTotalBobot(kode_cpmk): bool
    }
    Dosen "1" --> "1" Pengguna
    Mahasiswa "1" --> "1" Pengguna
    Matakuliah "*" --> "1" Dosen
    Kelas "*" --> "1" Dosen
    Matakuliah "1" *-- "*" CPMK
    CPL_CPMK "*" --> "1" CPMK
    CPL_CPMK "*" --> "1" CPL
    CPMK *-- "*" Sub_CPMK
    Matakuliah "1" o-- "*" Kelas
    Mahasiswa "1" o-- "*" Kuliah
    Kelas "1" o-- "*" Kuliah
    Kuliah "1" o-- "*" Nilai_CPMK
    Instrumen_Penilaian "1" --> "*" Nilai_Instrumen
    Kuliah "1" --> "*" Nilai_Instrumen
    CPMK --> "*" Nilai_CPMK
    CPMK --> "*" Instrumen_Penilaian
```

---

## Class Diagram Versi 5

### Class

#### Pengguna

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_pengguna: int` |
| 2 | `- username: string` |
| 3 | `- password: string` |
| 4 | `- role: enum` |
| 5 | `- is_active: bool` |

**Method**

| No | Method |
|---|---|
| 1 | `+ login(): bool` |
| 2 | `+ logout(): void` |
| 3 | `+ cekrole(): String` |
| 4 | `+ registrasi(data): void` |
| 5 | `+ updateAkun(id_pengguna): bool` |
| 6 | `+ hapusAkun(id_pengguna): void` |
| 7 | `+ nonaktifkanAkun(id_pengguna): bool` |
| 8 | `+ getAllPengguna(): Collection` |
| 9 | `+ find(id_pengguna): Pengguna` |

#### Dosen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_dosen: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_dosen: string` |
| 4 | `- nidn: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliahKoordinator(): Collection` |
| 2 | `+ kelasDiajar(): Collection` |
| 3 | `+ tambahDosen(data): void` |
| 4 | `+ updateDosen(id_dosen, data): bool` |
| 5 | `+ hapusDosen(id_dosen): void` |
| 6 | `+ getAllDosen(): Collection` |
| 7 | `+ find(id_dosen): Dosen` |

#### Mahasiswa

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_mhs: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_mhs: string` |
| 4 | `- nim: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ ambilKrs(id_kelas: int): bool` |
| 2 | `+ lihatRaporOBE(): array` |
| 3 | `+ tambahMahasiswa(data): void` |
| 4 | `+ updateMahasiswa(id_mhs, data): void` |
| 5 | `+ hapusMahasiswa(id_mhs): void` |
| 6 | `+ getAllMahasiswa(): Collection` |
| 7 | `+ findMahasiswa(id_mhs): Mahasiswa` |

#### Matakuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_mk: string` |
| 2 | `- id_dosen_koordinator: int` |
| 3 | `- nama_mk: string` |
| 4 | `- sks: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ kelas(): Collection` |
| 3 | `+ dosenKoordinator(): Dosen` |
| 4 | `+ tambahMatakuliah(data): void` |
| 5 | `+ updateMatakuliah(kode_mk, data): bool` |
| 6 | `+ hapusMatakuliah(kode_mk): void` |
| 7 | `+ findByKoordinator(pjmkId): Collection` |
| 8 | `+ find(kode_mk): Matakuliah` |
| 9 | `+ getAllMK(): Collection` |

#### Kelas

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kelas: int` |
| 2 | `- kode_mk: string` |
| 3 | `- id_dosen: int` |
| 4 | `- nama_kelas: string` |
| 5 | `- hari: string` |
| 6 | `- jam_mulai: time` |
| 7 | `- jam_selesai: time` |
| 8 | `- ruangan: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliah(): Matakuliah` |
| 2 | `+ dosenPengampu(): Dosen` |
| 3 | `+ tambahMahasiswa(id_mhs): void` |
| 4 | `+ tambahKelas(data): bool` |
| 5 | `+ updateKelas(id_kelas, data): bool` |
| 6 | `+ hapusKelas(id_kelas): void` |
| 7 | `+ hapusMahasiswaDariKelas(id_mhs): bool` |
| 8 | `+ getAllKelas(): Collection` |
| 9 | `+ findByMatakuliah(kode_mk): Collection` |
| 10 | `+ find(id_kelas): Kelas` |

#### CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpmk: string` |
| 2 | `- kode_mk: string` |
| 3 | `- deskripsi_cpmk: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpl(): Collection` |
| 2 | `+ subCpmk(): Collection` |
| 3 | `+ matakuliah(): Matakuliah` |
| 4 | `+ tambahCPMK(data): void` |
| 5 | `+ updateCPMK(kode_cpmk, data): bool` |
| 6 | `+ hapusCPMK(kode_cpmk): void` |
| 7 | `+ findByMatakuliah(kode_mk): Collection` |
| 8 | `+ find(kode_cpmk): CPMK` |
| 9 | `+ findByDosen(id_dosen): Collection` |

#### CPL

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpl: string` |
| 2 | `- deskripsi_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ tambahCPL(data): void` |
| 3 | `+ updateCPL(kode_cpl, data): bool` |
| 4 | `+ hapusCPL(kode_cpl): void` |
| 5 | `+ getAllCPL(): Collection` |
| 6 | `+ find(kode_cpl): CPL` |

#### Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_sub_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- indikator: string` |
| 4 | `- bobot_persentase: float` |
| 5 | `- bentuk_evaluasi: enum` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ nilaiSubCpmk(): Collection` |
| 3 | `+ tambahSubCpmk(data): void` |
| 4 | `+ updateSubCpmk(kode_sub_cpmk, data): void` |
| 5 | `+ hapusSubCpmk(kode_sub_cpmk): void` |
| 6 | `+ findByCpmk(kode_cpmk): Collection` |
| 7 | `+ findByMatakuliah(kode_mk): Collection` |
| 8 | `+ find(kode_sub_cpmk): Sub_CPMK` |
| 9 | `+ sumBobotByCpmk(kode_cpmk): float` |

#### Kuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kuliah: int` |
| 2 | `- id_kelas: int` |
| 3 | `- id_mhs: int` |
| 4 | `- semester: string` |
| 5 | `- status_krs: enum` |

**Method**

| No | Method |
|---|---|
| 1 | `+ mahasiswa(): Mahasiswa` |
| 2 | `+ kelas(): Kelas` |
| 3 | `+ nilaiObe(): Collection` |
| 4 | `+ tambahKuliah(data): void` |
| 5 | `+ updateKuliah(id_kuliah, data): bool` |
| 6 | `+ hapusKuliah(id_kuliah): void` |
| 7 | `+ findByMahasiswa(id_mhs): Collection` |
| 8 | `+ findByKelas(id_kelas): Collection` |
| 9 | `+ findByMahasiswaAndKelas(id_mhs, id_kelas): Kuliah` |

#### Nilai_Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- kode_sub_cpmk: string` |
| 4 | `- nilai_angka: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ hitungNilaiAkhir(): float` |
| 2 | `+ kuliah(): Kuliah` |
| 3 | `+ subCpmk(): Sub_CPMK` |
| 4 | `+ inputNilai(data): void` |
| 5 | `+ updateNilai(id_nilai, data): void` |
| 6 | `+ hapusNilai(id_nilai): bool` |
| 7 | `+ findBySubCpmk(kode_sub_cpmk): Nilai_Sub_CPMK` |
| 8 | `+ find(id_kuliah, kode_sub_cpmk): Nilai_Sub_CPMK` |
| 9 | `+ findByDosen(id_dosen): Collection` |

#### CPL_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_cpl_cpmk: int` |
| 2 | `- kode_cpmk: string` |
| 3 | `- kode_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ tambahRelasi(kode_cpl, kode_cpmk): void` |
| 2 | `+ hapusRelasi(id_cpl_cpmk): bool` |
| 3 | `+ findByCpmk(kode_cpmk): Collection` |

### Relasi

| No | Dari | Mult. | Jenis relasi | Ke | Mult. | Terhubung via |
|---|---|---|---|---|---|---|
| 1 | Dosen | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- nama_dosen: string` → `- id_pengguna: int` |
| 2 | Mahasiswa | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 3 | Matakuliah | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen_koordinator: int` → `- id_dosen: int` |
| 4 | Kelas | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen: int` → `- id_dosen: int` |
| 5 | Matakuliah | 1 | Komposisi (diamond terisi di sisi sumber) | CPMK | * | `- kode_mk: string` → header CPMK |
| 6 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPMK | 1 | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 7 | CPL_CPMK | * | Asosiasi berarah (open arrow ke target) | CPL | 1 | `- kode_cpl: string` → `- kode_cpl: string` |
| 8 | CPMK | 1 | Komposisi (diamond terisi di sisi sumber) | Sub_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 9 | Nilai_Sub_CPMK | * | Asosiasi berarah (open arrow ke target) | Sub_CPMK | 1 | `- kode_sub_cpmk: string` → `- kode_sub_cpmk: string` |
| 10 | Matakuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Kelas | * | `- kode_mk: string` → `- kode_mk: string` |
| 11 | Mahasiswa | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_mhs: int` → header Kuliah |
| 12 | Kelas | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_kelas: int` → `- id_kelas: int` |
| 13 | Kuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Nilai_Sub_CPMK | * | `- id_kuliah: int` → `- id_kuliah: int` |

### Diagram Mermaid

```mermaid
classDiagram
    class Pengguna {
        -id_pengguna: int
        -username: string
        -password: string
        -role: enum
        -is_active: bool
        +login(): bool
        +logout(): void
        +cekrole(): String
        +registrasi(data): void
        +updateAkun(id_pengguna): bool
        +hapusAkun(id_pengguna): void
        +nonaktifkanAkun(id_pengguna): bool
        +getAllPengguna(): Collection
        +find(id_pengguna): Pengguna
    }
    class Dosen {
        -id_dosen: int
        -id_pengguna: int
        -nama_dosen: string
        -nidn: string
        +matakuliahKoordinator(): Collection
        +kelasDiajar(): Collection
        +tambahDosen(data): void
        +updateDosen(id_dosen, data): bool
        +hapusDosen(id_dosen): void
        +getAllDosen(): Collection
        +find(id_dosen): Dosen
    }
    class Mahasiswa {
        -id_mhs: int
        -id_pengguna: int
        -nama_mhs: string
        -nim: string
        +ambilKrs(id_kelas: int): bool
        +lihatRaporOBE(): array
        +tambahMahasiswa(data): void
        +updateMahasiswa(id_mhs, data): void
        +hapusMahasiswa(id_mhs): void
        +getAllMahasiswa(): Collection
        +findMahasiswa(id_mhs): Mahasiswa
    }
    class Matakuliah {
        -kode_mk: string
        -id_dosen_koordinator: int
        -nama_mk: string
        -sks: int
        +cpmk(): Collection
        +kelas(): Collection
        +dosenKoordinator(): Dosen
        +tambahMatakuliah(data): void
        +updateMatakuliah(kode_mk, data): bool
        +hapusMatakuliah(kode_mk): void
        +findByKoordinator(pjmkId): Collection
        +find(kode_mk): Matakuliah
        +getAllMK(): Collection
    }
    class Kelas {
        -id_kelas: int
        -kode_mk: string
        -id_dosen: int
        -nama_kelas: string
        -hari: string
        -jam_mulai: time
        -jam_selesai: time
        -ruangan: string
        +matakuliah(): Matakuliah
        +dosenPengampu(): Dosen
        +tambahMahasiswa(id_mhs): void
        +tambahKelas(data): bool
        +updateKelas(id_kelas, data): bool
        +hapusKelas(id_kelas): void
        +hapusMahasiswaDariKelas(id_mhs): bool
        +getAllKelas(): Collection
        +findByMatakuliah(kode_mk): Collection
        +find(id_kelas): Kelas
    }
    class CPMK {
        -kode_cpmk: string
        -kode_mk: string
        -deskripsi_cpmk: string
        +cpl(): Collection
        +subCpmk(): Collection
        +matakuliah(): Matakuliah
        +tambahCPMK(data): void
        +updateCPMK(kode_cpmk, data): bool
        +hapusCPMK(kode_cpmk): void
        +findByMatakuliah(kode_mk): Collection
        +find(kode_cpmk): CPMK
        +findByDosen(id_dosen): Collection
    }
    class CPL {
        -kode_cpl: string
        -deskripsi_cpl: string
        +cpmk(): Collection
        +tambahCPL(data): void
        +updateCPL(kode_cpl, data): bool
        +hapusCPL(kode_cpl): void
        +getAllCPL(): Collection
        +find(kode_cpl): CPL
    }
    class Sub_CPMK {
        -kode_sub_cpmk: string
        -kode_cpmk: string
        -indikator: string
        -bobot_persentase: float
        -bentuk_evaluasi: enum
        +cpmk(): CPMK
        +nilaiSubCpmk(): Collection
        +tambahSubCpmk(data): void
        +updateSubCpmk(kode_sub_cpmk, data): void
        +hapusSubCpmk(kode_sub_cpmk): void
        +findByCpmk(kode_cpmk): Collection
        +findByMatakuliah(kode_mk): Collection
        +find(kode_sub_cpmk): Sub_CPMK
        +sumBobotByCpmk(kode_cpmk): float
    }
    class Kuliah {
        -id_kuliah: int
        -id_kelas: int
        -id_mhs: int
        -semester: string
        -status_krs: enum
        +mahasiswa(): Mahasiswa
        +kelas(): Kelas
        +nilaiObe(): Collection
        +tambahKuliah(data): void
        +updateKuliah(id_kuliah, data): bool
        +hapusKuliah(id_kuliah): void
        +findByMahasiswa(id_mhs): Collection
        +findByKelas(id_kelas): Collection
        +findByMahasiswaAndKelas(id_mhs, id_kelas): Kuliah
    }
    class Nilai_Sub_CPMK {
        -id_nilai: int
        -id_kuliah: int
        -kode_sub_cpmk: string
        -nilai_angka: float
        +hitungNilaiAkhir(): float
        +kuliah(): Kuliah
        +subCpmk(): Sub_CPMK
        +inputNilai(data): void
        +updateNilai(id_nilai, data): void
        +hapusNilai(id_nilai): bool
        +findBySubCpmk(kode_sub_cpmk): Nilai_Sub_CPMK
        +find(id_kuliah, kode_sub_cpmk): Nilai_Sub_CPMK
        +findByDosen(id_dosen): Collection
    }
    class CPL_CPMK {
        -id_cpl_cpmk: int
        -kode_cpmk: string
        -kode_cpl: string
        +tambahRelasi(kode_cpl, kode_cpmk): void
        +hapusRelasi(id_cpl_cpmk): bool
        +findByCpmk(kode_cpmk): Collection
    }
    Dosen "1" --> "1" Pengguna
    Mahasiswa "1" --> "1" Pengguna
    Matakuliah "*" --> "1" Dosen
    Kelas "*" --> "1" Dosen
    Matakuliah "1" *-- "*" CPMK
    CPL_CPMK "*" --> "1" CPMK
    CPL_CPMK "*" --> "1" CPL
    CPMK "1" *-- "*" Sub_CPMK
    Nilai_Sub_CPMK "*" --> "1" Sub_CPMK
    Matakuliah "1" o-- "*" Kelas
    Mahasiswa "1" o-- "*" Kuliah
    Kelas "1" o-- "*" Kuliah
    Kuliah "1" o-- "*" Nilai_Sub_CPMK
```

---

## Class Diagram Versi 6

### Class

#### Pengguna

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_pengguna: int` |
| 2 | `- username: string` |
| 3 | `- password: string` |
| 4 | `- role: enum` |
| 5 | `- is_active: bool` |

**Method**

| No | Method |
|---|---|
| 1 | `+ login(): bool` |
| 2 | `+ logout(): void` |
| 3 | `+ cekrole(): String` |
| 4 | `+ registrasi(data): void` |
| 5 | `+ updateAkun(id_pengguna): bool` |
| 6 | `+ hapusAkun(id_pengguna): void` |
| 7 | `+ nonaktifkanAkun(id_pengguna): bool` |
| 8 | `+ getAllPengguna(): Collection` |
| 9 | `+ find(id_pengguna): Pengguna` |

#### Dosen

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_dosen: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_dosen: string` |
| 4 | `- nidn: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliahKoordinator(): Collection` |
| 2 | `+ kelasDiajar(): Collection` |
| 3 | `+ tambahDosen(data): void` |
| 4 | `+ updateDosen(id_dosen, data): bool` |
| 5 | `+ hapusDosen(id_dosen): void` |
| 6 | `+ getAllDosen(): Collection` |
| 7 | `+ find(id_dosen): Dosen` |

#### Mahasiswa

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_mhs: int` |
| 2 | `- id_pengguna: int` |
| 3 | `- nama_mhs: string` |
| 4 | `- nim: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ ambilKrs(id_kelas: int): bool` |
| 2 | `+ lihatRaporOBE(): array` |
| 3 | `+ tambahMahasiswa(data): void` |
| 4 | `+ updateMahasiswa(id_mhs, data): void` |
| 5 | `+ hapusMahasiswa(id_mhs): void` |
| 6 | `+ getAllMahasiswa(): Collection` |
| 7 | `+ findMahasiswa(id_mhs): Mahasiswa` |

#### Matakuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_mk: string` |
| 2 | `- id_dosen_koordinator: int` |
| 3 | `- nama_mk: string` |
| 4 | `- sks: int` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ kelas(): Collection` |
| 3 | `+ dosenKoordinator(): Dosen` |
| 4 | `+ tambahMatakuliah(data): void` |
| 5 | `+ updateMatakuliah(kode_mk, data): bool` |
| 6 | `+ hapusMatakuliah(kode_mk): void` |
| 7 | `+ findByKoordinator(pjmkId): Collection` |
| 8 | `+ find(kode_mk): Matakuliah` |
| 9 | `+ getAllMK(): Collection` |

#### Kelas

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kelas: int` |
| 2 | `- kode_mk: string` |
| 3 | `- id_dosen: int` |
| 4 | `- nama_kelas: string` |
| 5 | `- hari: string` |
| 6 | `- jam_mulai: time` |
| 7 | `- jam_selesai: time` |
| 8 | `- ruangan: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ matakuliah(): Matakuliah` |
| 2 | `+ dosenPengampu(): Dosen` |
| 3 | `+ tambahMahasiswa(id_mhs): void` |
| 4 | `+ tambahKelas(data): bool` |
| 5 | `+ updateKelas(id_kelas, data): bool` |
| 6 | `+ hapusKelas(id_kelas): void` |
| 7 | `+ hapusMahasiswaDariKelas(id_mhs): bool` |
| 8 | `+ getAllKelas(): Collection` |
| 9 | `+ findByMatakuliah(kode_mk): Collection` |
| 10 | `+ find(id_kelas): Kelas` |

#### CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpmk: string` |
| 2 | `- kode_mk: string` |
| 3 | `- deskripsi_cpmk: string` |
| 4 | `- kode_cpl: string` |
| 5 | `- bobot_persentase: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpl(): CPL` |
| 2 | `+ subCpmk(): Collection` |
| 3 | `+ matakuliah(): Matakuliah` |
| 4 | `+ tambahCPMK(data): void` |
| 5 | `+ updateCPMK(kode_cpmk, data): bool` |
| 6 | `+ hapusCPMK(kode_cpmk): void` |
| 7 | `+ findByMatakuliah(kode_mk): Collection` |
| 8 | `+ find(kode_cpmk): CPMK` |
| 9 | `+ findByDosen(id_dosen): Collection` |
| 10 | `+ sumBobotByMatakuliah(kode_mk): float` |
| 11 | `+ hitungNilaiCPMK(id_mhs): float` |

> Catatan: dua baris atribut `- kode_cpl: string` dan `- bobot_persentase: float` pada diagram asli berada di bawah garis pemisah (area method). Di sini keduanya dipindahkan ke tabel Atribut.

#### CPL

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_cpl: string` |
| 2 | `- deskripsi_cpl: string` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): Collection` |
| 2 | `+ tambahCPL(data): void` |
| 3 | `+ updateCPL(kode_cpl, data): bool` |
| 4 | `+ hapusCPL(kode_cpl): void` |
| 5 | `+ getAllCPL(): Collection` |
| 6 | `+ find(kode_cpl): CPL` |
| 7 | `+ hitungCapaianCPL(id_mhs): float` |

#### Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- kode_sub_cpmk: string` |
| 2 | `- kode_cpmk: string` |
| 3 | `- indikator: string` |
| 4 | `- bobot_persentase: float` |
| 5 | `- bentuk_evaluasi: enum` |

**Method**

| No | Method |
|---|---|
| 1 | `+ cpmk(): CPMK` |
| 2 | `+ nilaiSubCpmk(): Collection` |
| 3 | `+ tambahSubCpmk(data): void` |
| 4 | `+ updateSubCpmk(kode_sub_cpmk, data): void` |
| 5 | `+ hapusSubCpmk(kode_sub_cpmk): void` |
| 6 | `+ findByCpmk(kode_cpmk): Collection` |
| 7 | `+ findByMatakuliah(kode_mk): Collection` |
| 8 | `+ find(kode_sub_cpmk): Sub_CPMK` |
| 9 | `+ sumBobotByCpmk(kode_cpmk): float` |

#### Kuliah

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_kuliah: int` |
| 2 | `- id_kelas: int` |
| 3 | `- id_mhs: int` |
| 4 | `- semester: string` |
| 5 | `- status_krs: enum` |

**Method**

| No | Method |
|---|---|
| 1 | `+ mahasiswa(): Mahasiswa` |
| 2 | `+ kelas(): Kelas` |
| 3 | `+ nilaiObe(): Collection` |
| 4 | `+ tambahKuliah(data): void` |
| 5 | `+ updateKuliah(id_kuliah, data): bool` |
| 6 | `+ hapusKuliah(id_kuliah): void` |
| 7 | `+ findByMahasiswa(id_mhs): Collection` |
| 8 | `+ findByKelas(id_kelas): Collection` |
| 9 | `+ findByMahasiswaAndKelas(id_mhs, id_kelas): Kuliah` |

#### Nilai_Sub_CPMK

**Atribut**

| No | Atribut |
|---|---|
| 1 | `- id_nilai: int` |
| 2 | `- id_kuliah: int` |
| 3 | `- kode_sub_cpmk: string` |
| 4 | `- nilai_angka: float` |

**Method**

| No | Method |
|---|---|
| 1 | `+ hitungNilaiAkhir(): float` |
| 2 | `+ kuliah(): Kuliah` |
| 3 | `+ subCpmk(): Sub_CPMK` |
| 4 | `+ inputNilai(data): void` |
| 5 | `+ updateNilai(id_nilai, data): void` |
| 6 | `+ hapusNilai(id_nilai): bool` |
| 7 | `+ findBySubCpmk(kode_sub_cpmk): Nilai_Sub_CPMK` |
| 8 | `+ find(id_kuliah, kode_sub_cpmk): Nilai_Sub_CPMK` |
| 9 | `+ findByDosen(id_dosen): Collection` |

### Relasi

| No | Dari | Mult. | Jenis relasi | Ke | Mult. | Terhubung via |
|---|---|---|---|---|---|---|
| 1 | Dosen | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- nama_dosen: string` → `- id_pengguna: int` |
| 2 | Mahasiswa | 1 | Asosiasi berarah (open arrow ke target) | Pengguna | 1 | `- id_pengguna: int` → `- id_pengguna: int` |
| 3 | Matakuliah | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen_koordinator: int` → `- id_dosen: int` |
| 4 | Kelas | * | Asosiasi berarah (open arrow ke target) | Dosen | 1 | `- id_dosen: int` → `- id_dosen: int` |
| 5 | Matakuliah | 1 | Komposisi (diamond terisi di sisi sumber) | CPMK | * | `- kode_mk: string` → header CPMK |
| 6 | CPMK | 1 | Komposisi (diamond terisi di sisi sumber) | Sub_CPMK | * | `- kode_cpmk: string` → `- kode_cpmk: string` |
| 7 | Nilai_Sub_CPMK | * | Asosiasi berarah (open arrow ke target) | Sub_CPMK | 1 | `- kode_sub_cpmk: string` → `- kode_sub_cpmk: string` |
| 8 | Matakuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Kelas | * | `- kode_mk: string` → `- kode_mk: string` |
| 9 | Mahasiswa | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_mhs: int` → header Kuliah |
| 10 | Kelas | 1 | Agregasi (diamond kosong di sisi sumber) | Kuliah | * | `- id_kelas: int` → `- id_kelas: int` |
| 11 | Kuliah | 1 | Agregasi (diamond kosong di sisi sumber) | Nilai_Sub_CPMK | * | `- id_kuliah: int` → `- id_kuliah: int` |
| 12 | CPL | 1 | Agregasi (diamond kosong di sisi sumber) | CPMK | * | header CPL → header CPMK |

> Catatan: pada halaman ini ada 2 label `1` yang berdiri sendiri tanpa garis relasi di dekatnya (sisa dari relasi yang sudah dihapus, di sekitar class CPMK dan CPL). Keduanya tidak dimasukkan ke tabel relasi maupun diagram Mermaid.

### Diagram Mermaid

```mermaid
classDiagram
    class Pengguna {
        -id_pengguna: int
        -username: string
        -password: string
        -role: enum
        -is_active: bool
        +login(): bool
        +logout(): void
        +cekrole(): String
        +registrasi(data): void
        +updateAkun(id_pengguna): bool
        +hapusAkun(id_pengguna): void
        +nonaktifkanAkun(id_pengguna): bool
        +getAllPengguna(): Collection
        +find(id_pengguna): Pengguna
    }
    class Dosen {
        -id_dosen: int
        -id_pengguna: int
        -nama_dosen: string
        -nidn: string
        +matakuliahKoordinator(): Collection
        +kelasDiajar(): Collection
        +tambahDosen(data): void
        +updateDosen(id_dosen, data): bool
        +hapusDosen(id_dosen): void
        +getAllDosen(): Collection
        +find(id_dosen): Dosen
    }
    class Mahasiswa {
        -id_mhs: int
        -id_pengguna: int
        -nama_mhs: string
        -nim: string
        +ambilKrs(id_kelas: int): bool
        +lihatRaporOBE(): array
        +tambahMahasiswa(data): void
        +updateMahasiswa(id_mhs, data): void
        +hapusMahasiswa(id_mhs): void
        +getAllMahasiswa(): Collection
        +findMahasiswa(id_mhs): Mahasiswa
    }
    class Matakuliah {
        -kode_mk: string
        -id_dosen_koordinator: int
        -nama_mk: string
        -sks: int
        +cpmk(): Collection
        +kelas(): Collection
        +dosenKoordinator(): Dosen
        +tambahMatakuliah(data): void
        +updateMatakuliah(kode_mk, data): bool
        +hapusMatakuliah(kode_mk): void
        +findByKoordinator(pjmkId): Collection
        +find(kode_mk): Matakuliah
        +getAllMK(): Collection
    }
    class Kelas {
        -id_kelas: int
        -kode_mk: string
        -id_dosen: int
        -nama_kelas: string
        -hari: string
        -jam_mulai: time
        -jam_selesai: time
        -ruangan: string
        +matakuliah(): Matakuliah
        +dosenPengampu(): Dosen
        +tambahMahasiswa(id_mhs): void
        +tambahKelas(data): bool
        +updateKelas(id_kelas, data): bool
        +hapusKelas(id_kelas): void
        +hapusMahasiswaDariKelas(id_mhs): bool
        +getAllKelas(): Collection
        +findByMatakuliah(kode_mk): Collection
        +find(id_kelas): Kelas
    }
    class CPMK {
        -kode_cpmk: string
        -kode_mk: string
        -deskripsi_cpmk: string
        -kode_cpl: string
        -bobot_persentase: float
        +cpl(): CPL
        +subCpmk(): Collection
        +matakuliah(): Matakuliah
        +tambahCPMK(data): void
        +updateCPMK(kode_cpmk, data): bool
        +hapusCPMK(kode_cpmk): void
        +findByMatakuliah(kode_mk): Collection
        +find(kode_cpmk): CPMK
        +findByDosen(id_dosen): Collection
        +sumBobotByMatakuliah(kode_mk): float
        +hitungNilaiCPMK(id_mhs): float
    }
    class CPL {
        -kode_cpl: string
        -deskripsi_cpl: string
        +cpmk(): Collection
        +tambahCPL(data): void
        +updateCPL(kode_cpl, data): bool
        +hapusCPL(kode_cpl): void
        +getAllCPL(): Collection
        +find(kode_cpl): CPL
        +hitungCapaianCPL(id_mhs): float
    }
    class Sub_CPMK {
        -kode_sub_cpmk: string
        -kode_cpmk: string
        -indikator: string
        -bobot_persentase: float
        -bentuk_evaluasi: enum
        +cpmk(): CPMK
        +nilaiSubCpmk(): Collection
        +tambahSubCpmk(data): void
        +updateSubCpmk(kode_sub_cpmk, data): void
        +hapusSubCpmk(kode_sub_cpmk): void
        +findByCpmk(kode_cpmk): Collection
        +findByMatakuliah(kode_mk): Collection
        +find(kode_sub_cpmk): Sub_CPMK
        +sumBobotByCpmk(kode_cpmk): float
    }
    class Kuliah {
        -id_kuliah: int
        -id_kelas: int
        -id_mhs: int
        -semester: string
        -status_krs: enum
        +mahasiswa(): Mahasiswa
        +kelas(): Kelas
        +nilaiObe(): Collection
        +tambahKuliah(data): void
        +updateKuliah(id_kuliah, data): bool
        +hapusKuliah(id_kuliah): void
        +findByMahasiswa(id_mhs): Collection
        +findByKelas(id_kelas): Collection
        +findByMahasiswaAndKelas(id_mhs, id_kelas): Kuliah
    }
    class Nilai_Sub_CPMK {
        -id_nilai: int
        -id_kuliah: int
        -kode_sub_cpmk: string
        -nilai_angka: float
        +hitungNilaiAkhir(): float
        +kuliah(): Kuliah
        +subCpmk(): Sub_CPMK
        +inputNilai(data): void
        +updateNilai(id_nilai, data): void
        +hapusNilai(id_nilai): bool
        +findBySubCpmk(kode_sub_cpmk): Nilai_Sub_CPMK
        +find(id_kuliah, kode_sub_cpmk): Nilai_Sub_CPMK
        +findByDosen(id_dosen): Collection
    }
    Dosen "1" --> "1" Pengguna
    Mahasiswa "1" --> "1" Pengguna
    Matakuliah "*" --> "1" Dosen
    Kelas "*" --> "1" Dosen
    Matakuliah "1" *-- "*" CPMK
    CPMK "1" *-- "*" Sub_CPMK
    Nilai_Sub_CPMK "*" --> "1" Sub_CPMK
    Matakuliah "1" o-- "*" Kelas
    Mahasiswa "1" o-- "*" Kuliah
    Kelas "1" o-- "*" Kuliah
    Kuliah "1" o-- "*" Nilai_Sub_CPMK
    CPL "1" o-- "*" CPMK
```

