<?php

use App\Livewire\RaporObe\Index;
use App\Models\Asesmen;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\Matakuliah;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Admin User
    $this->adminUser = Pengguna::factory()->admin()->create();

    // Dosen User
    $this->userDosen = Pengguna::factory()->dosen()->create();
    $this->dosen = Dosen::factory()->create([
        'id_pengguna' => $this->userDosen->id_pengguna,
        'nama_dosen' => 'Dr. Budi Santoso, M.Kom',
        'nip' => '198001012005011001',
    ]);

    // Mahasiswa 1 User
    $this->userMhs1 = Pengguna::factory()->mahasiswa()->create();
    $this->mhs1 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs1->id_pengguna,
        'nim' => '200411100001',
        'nama_mhs' => 'Ahmad Dahlan',
    ]);

    // Mahasiswa 2 User (Lain)
    $this->userMhs2 = Pengguna::factory()->mahasiswa()->create();
    $this->mhs2 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs2->id_pengguna,
        'nim' => '200411100002',
        'nama_mhs' => 'Bintang Pratama',
    ]);

    // CPL 1, CPL 2, CPL 3
    $this->cpl1 = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Mampu merancang perangkat lunak',
    ]);

    $this->cpl2 = Cpl::create([
        'kode_cpl' => 'CPL02',
        'deskripsi_cpl' => 'Mampu menerapkan basis data',
    ]);

    $this->cpl3 = Cpl::create([
        'kode_cpl' => 'CPL03',
        'deskripsi_cpl' => 'Mampu menganalisis algoritma',
    ]);

    // Mata Kuliah 1
    $this->mk1 = Matakuliah::create([
        'kode_mk' => 'SI101',
        'nama_mk' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

    // Kelas 1
    $this->kelas1 = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R101',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);
});

test('guest diarahkan ke halaman login saat mengakses rapor obe', function () {
    $this->get(route('rapor-obe.index'))
        ->assertRedirect(route('login'));
});

test('pengguna admin dan dosen ditolak mengakses rapor obe', function () {
    $this->actingAs($this->adminUser)
        ->get(route('rapor-obe.index'))
        ->assertForbidden();

    $this->actingAs($this->userDosen)
        ->get(route('rapor-obe.index'))
        ->assertForbidden();
});

test('mahasiswa dapat mengakses halaman rapor obe dan melihat identitas dirinya', function () {
    $this->actingAs($this->userMhs1)
        ->get(route('rapor-obe.index'))
        ->assertOk()
        ->assertSee('Rapor OBE')
        ->assertSee('Ahmad Dahlan')
        ->assertSee('200411100001');
});

test('mahasiswa tanpa nilai asesmen melihat pesan data nilai belum tersedia', function () {
    // Mahasiswa terdaftar di kuliah tapi belum ada nilai
    Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('Data nilai belum tersedia')
        ->assertDontSee('Capaian CPL per Mata Kuliah')
        ->assertDontSee('Grafik Capaian CPL');
});

test('mahasiswa hanya melihat data miliknya sendiri dan tidak melihat data mahasiswa lain', function () {
    // CPMK dan Asesmen MK1
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 100,
    ]);

    // Kuliah Mahasiswa 1: Nilai 90
    $kuliah1 = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah1->id_kuliah,
        'nilai_angka' => 90,
    ]);

    // Kuliah Mahasiswa 2: Nilai 50
    $kuliah2 = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs2->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah2->id_kuliah,
        'nilai_angka' => 50,
    ]);

    // Mahasiswa 1 hanya melihat 90 / 100 (90%), tidak melihat 50 / 100 (50%)
    $this->actingAs($this->userMhs1);
    Livewire::test(Index::class)
        ->assertSee('90 / 100 (90%)')
        ->assertDontSee('50 / 100 (50%)')
        ->assertSee('Ahmad Dahlan')
        ->assertDontSee('Bintang Pratama');

    // Mahasiswa 2 hanya melihat 50 / 100 (50%), tidak melihat 90 / 100 (90%)
    $this->actingAs($this->userMhs2);
    Livewire::test(Index::class)
        ->assertSee('50 / 100 (50%)')
        ->assertDontSee('90 / 100 (90%)')
        ->assertSee('Bintang Pratama')
        ->assertDontSee('Ahmad Dahlan');
});

test('perhitungan capaian cpl gabungan sesuai contoh 1 aptikom tabel l hlm 78-79', function () {
    // Contoh 1 APTIKOM:
    // CPL01 dari MK01 (CPMK011 maks 40, CPMK012 maks 60) dan MK02 (CPMK013 maks 45, CPMK014 maks 55)
    // Skor Mahasiswa: 30 + 50 + 30 + 40 = 150 dari 200. Capaian = 75.0%

    // MK 1: CPMK011 (bobot 40, nilai 75 -> skor 30), CPMK012 (bobot 60, nilai 83.333... -> skor 50)
    $cpmk011 = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 011',
    ]);
    $mkCpmk011 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk011->kode_cpmk]);
    $as011 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk011->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40,
    ]);

    $cpmk012 = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 012',
    ]);
    $mkCpmk012 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk012->kode_cpmk]);
    $as012 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk012->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 60,
    ]);

    // MK 2: CPMK013 (bobot 45, nilai 66.666... -> skor 30), CPMK014 (bobot 55, nilai 72.727... -> skor 40)
    $mk2 = Matakuliah::create([
        'kode_mk' => 'SI102',
        'nama_mk' => 'Basis Data',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelas2 = Kelas::create([
        'kode_mk' => $mk2->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R102',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);

    $cpmk013 = Cpmk::create([
        'kode_cpmk' => 'CPMK013',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 013',
    ]);
    $mkCpmk013 = MkCpmk::create(['kode_mk' => $mk2->kode_mk, 'kode_cpmk' => $cpmk013->kode_cpmk]);
    $as013 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk013->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 45,
    ]);

    $cpmk014 = Cpmk::create([
        'kode_cpmk' => 'CPMK014',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 014',
    ]);
    $mkCpmk014 = MkCpmk::create(['kode_mk' => $mk2->kode_mk, 'kode_cpmk' => $cpmk014->kode_cpmk]);
    $as014 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk014->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 55,
    ]);

    // Kuliah MK 1
    $k1 = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    // nilai 75 * 40 / 100 = 30 skor
    NilaiAsesmen::create(['id_asesmen' => $as011->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 75]);
    // nilai 50/60 * 100 = 83.333333 -> skor 50
    NilaiAsesmen::create(['id_asesmen' => $as012->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => (50 / 60) * 100]);

    // Kuliah MK 2
    $k2 = Kuliah::create([
        'id_kelas' => $kelas2->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    // nilai 30/45 * 100 = 66.666667 -> skor 30
    NilaiAsesmen::create(['id_asesmen' => $as013->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => (30 / 45) * 100]);
    // nilai 40/55 * 100 = 72.727273 -> skor 40
    NilaiAsesmen::create(['id_asesmen' => $as014->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => (40 / 55) * 100]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('Capaian CPL per Mata Kuliah')
        ->assertSee('Rekayasa Perangkat Lunak')
        ->assertSee('Basis Data')
        ->assertSee('80 / 100 (80%)') // Capaian MK1: (30+50)/100 = 80%
        ->assertSee('70 / 100 (70%)') // Capaian MK2: (30+40)/100 = 70%
        ->assertSee('Capaian CPL Gabungan')
        ->assertSee('150 / 200 (75%)'); // Capaian Gabungan = 150/200 = 75%
});

test('perhitungan capaian gabungan bukan rata-rata persentase per mk sesuai contoh 2 aptikom', function () {
    // Contoh 2:
    // MK-A skor 80 dari maksimal 100 (80%)
    // MK-B skor 10 dari maksimal 20 (50%)
    // Capaian Gabungan = (80 + 10) / (100 + 20) = 90 / 120 = 75,0%
    // (Bukan rata-rata (80 + 50) / 2 = 65,0%)

    // MK-A
    $cpmkA = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK A',
    ]);
    $mkCpmkA = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmkA->kode_cpmk]);
    $asA = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkA->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 100,
    ]);

    // MK-B
    $mkB = Matakuliah::create([
        'kode_mk' => 'SI102',
        'nama_mk' => 'Algoritma',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelasB = Kelas::create([
        'kode_mk' => $mkB->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R102',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);
    $cpmkB = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK B',
    ]);
    $mkCpmkB = MkCpmk::create(['kode_mk' => $mkB->kode_mk, 'kode_cpmk' => $cpmkB->kode_cpmk]);
    $asB = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkB->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20, // maksimal 20
    ]);

    // Kuliah MK-A
    $kA = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create(['id_asesmen' => $asA->id_asesmen, 'id_kuliah' => $kA->id_kuliah, 'nilai_angka' => 80]); // 80 skor

    // Kuliah MK-B
    $kB = Kuliah::create([
        'id_kelas' => $kelasB->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create(['id_asesmen' => $asB->id_asesmen, 'id_kuliah' => $kB->id_kuliah, 'nilai_angka' => 50]); // 50 * 20 / 100 = 10 skor

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('90 / 120 (75%)') // 90 / 120 = 75%
        ->assertDontSee('65%'); // Tidak menghasilkan 65%
});

test('asesmen belum dinilai dilewati dan memicu penanda capaian sementara sesuai contoh 3 aptikom', function () {
    // Contoh 3:
    // CPMK berbobot 40 punya dua asesmen:
    // Asesmen 1: bobot 15 (nilai 80 -> skor 12)
    // Asesmen 2: bobot 25 (belum dinilai)
    // Capaian sementara = 12 / 15 * 100% = 80,0% (bukan 12 / 40 = 30,0%)

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);

    $as1 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 15,
    ]);

    $as2 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'quiz',
        'bobot_persentase' => 25,
    ]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    // Hanya Asesmen 1 yang dinilai (nilai 80)
    NilaiAsesmen::create([
        'id_asesmen' => $as1->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 80,
    ]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('12 / 15 (80%)')
        ->assertDontSee('12 / 40 (30%)')
        ->assertSee('*')
        ->assertSee('Capaian sementara: masih ada asesmen yang belum dinilai');

    // Ketika Asesmen 2 kemudian dinilai (misal nilai 100 -> skor 25)
    NilaiAsesmen::create([
        'id_asesmen' => $as2->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 100,
    ]);

    // Total skor = 12 + 25 = 37 dari 40 = 92,5%, tanpa penanda sementara
    Livewire::test(Index::class)
        ->assertSee('37 / 40 (92,5%)')
        ->assertDontSee('Capaian sementara: masih ada asesmen yang belum dinilai');
});

test('aturan mk mengulang hanya memperhitungkan kuliah terbaru dengan id_kuliah terbesar', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 100,
    ]);

    // Kuliah Lama (id_kuliah lebih kecil, nilai 40)
    $kuliahLama = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliahLama->id_kuliah,
        'nilai_angka' => 40,
    ]);

    // Kuliah Baru (id_kuliah lebih besar, mengulang MK yang sama, nilai 85)
    $kuliahBaru = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliahBaru->id_kuliah,
        'nilai_angka' => 85,
    ]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('85 / 100 (85%)')
        ->assertDontSee('40 / 100 (40%)');
});

test('cpmk dan asesmen soft delete tetap ikut diperhitungkan dalam rapor', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Riwayat',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 100,
    ]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 88,
    ]);

    // Soft delete pemetaan MK-CPMK dan Asesmen
    $asesmen->delete();
    $mkCpmk->delete();

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('88 / 100 (88%)');
});

test('hanya cpl yang memiliki minimal satu capaian yang muncul sebagai kolom matriks', function () {
    // CPMK hanya untuk CPL01
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 100,
    ]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 90,
    ]);

    $this->actingAs($this->userMhs1);

    // CPL01 muncul, sedangkan CPL02 dan CPL03 tidak memiliki capaian sehingga tidak muncul sebagai kolom
    Livewire::test(Index::class)
        ->assertSee('CPL01')
        ->assertDontSee('CPL02')
        ->assertDontSee('CPL03');
});

test('jika cpl yang memiliki capaian kurang dari 3 maka grafik radar menampilkan pesan informasi', function () {
    // Hanya 1 CPL yang memiliki capaian
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 100,
    ]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 90,
    ]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('Capaian CPL per Mata Kuliah')
        ->assertSee('Grafik tampil jika minimal 3 CPL memiliki capaian')
        ->assertDontSee('Capaian CPL (%)'); // Legenda tidak muncul
});

test('jika cpl yang memiliki capaian minimal 3 maka grafik radar svg ditampilkan dengan legenda', function () {
    // Siapkan 3 CPL pada 1 atau lebih MK
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => $this->cpl1->kode_cpl, 'deskripsi_cpmk' => 'CPMK 1']);
    $mkCpmk1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mkCpmk1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 30]);

    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK021', 'kode_cpl' => $this->cpl2->kode_cpl, 'deskripsi_cpmk' => 'CPMK 2']);
    $mkCpmk2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mkCpmk2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 30]);

    $cpmk3 = Cpmk::create(['kode_cpmk' => 'CPMK031', 'kode_cpl' => $this->cpl3->kode_cpl, 'deskripsi_cpmk' => 'CPMK 3']);
    $mkCpmk3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk3->kode_cpmk]);
    $as3 = Asesmen::create(['id_mk_cpmk' => $mkCpmk3->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 40]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 85]);
    NilaiAsesmen::create(['id_asesmen' => $as3->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 90]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('CPL01')
        ->assertSee('CPL02')
        ->assertSee('CPL03')
        ->assertDontSee('Grafik tampil jika minimal 3 CPL memiliki capaian')
        ->assertSee('Capaian CPL (%)')
        ->assertSee('<svg', false);
});

test('kasus 1: sel mk tanpa nilai asesmen tampil strip dan capaian cpl gabungan diberi penanda sementara bila ada asesmen belum dinilai', function () {
    $mkA = Matakuliah::create([
        'kode_mk' => 'SI201',
        'nama_mk' => 'MK-A Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelasA = Kelas::create([
        'kode_mk' => $mkA->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);
    $cpmkA = Cpmk::create([
        'kode_cpmk' => 'CPMK201',
        'kode_cpl' => $this->cpl3->kode_cpl,
        'deskripsi_cpmk' => 'CPMK MK-A',
    ]);
    $mkCpmkA = MkCpmk::create(['kode_mk' => $mkA->kode_mk, 'kode_cpmk' => $cpmkA->kode_cpmk]);
    $asA = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkA->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40,
    ]);

    $mkB = Matakuliah::create([
        'kode_mk' => 'SI202',
        'nama_mk' => 'MK-B Algoritma',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelasB = Kelas::create([
        'kode_mk' => $mkB->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'B',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);
    $cpmkB = Cpmk::create([
        'kode_cpmk' => 'CPMK202',
        'kode_cpl' => $this->cpl3->kode_cpl,
        'deskripsi_cpmk' => 'CPMK MK-B',
    ]);
    $mkCpmkB = MkCpmk::create(['kode_mk' => $mkB->kode_mk, 'kode_cpmk' => $cpmkB->kode_cpmk]);
    $asB = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkB->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 60,
    ]);

    // Kuliah mahasiswa di MK-A dan MK-B
    // Berikan nilai pada asesmen CPL lain di MK-A agar kuliah MK-A terhitung sebagai kuliah bernilai
    $cpmkA_lain = Cpmk::create([
        'kode_cpmk' => 'CPMK201_lain',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK MK-A Lain',
    ]);
    $mkCpmkA_lain = MkCpmk::create(['kode_mk' => $mkA->kode_mk, 'kode_cpmk' => $cpmkA_lain->kode_cpmk]);
    $asA_lain = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkA_lain->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 60,
    ]);

    $kuliahA = Kuliah::create([
        'id_kelas' => $kelasA->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create([
        'id_asesmen' => $asA_lain->id_asesmen,
        'id_kuliah' => $kuliahA->id_kuliah,
        'nilai_angka' => 90,
    ]);

    $kuliahB = Kuliah::create([
        'id_kelas' => $kelasB->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create([
        'id_asesmen' => $asB->id_asesmen,
        'id_kuliah' => $kuliahB->id_kuliah,
        'nilai_angka' => 80,
    ]);

    $this->actingAs($this->userMhs1);

    // Kasus 1:
    // sel MK-A x CPL03 = "-"
    // sel MK-B x CPL03 = 80,0%
    // Capaian CPL Gabungan CPL03 = 80,0% DENGAN penanda sementara (*)
    // Keterangan sementara muncul
    $test = Livewire::test(Index::class);
    $rapor = $test->viewData('matrixRows');
    $gabungan = $test->viewData('gabunganRows');

    $rowMka = collect($rapor)->firstWhere('kode_mk', $mkA->kode_mk);
    $rowMkb = collect($rapor)->firstWhere('kode_mk', $mkB->kode_mk);

    expect($rowMka['cpls'][$this->cpl3->kode_cpl]['value'])->toBe('-');
    expect($rowMka['cpls'][$this->cpl3->kode_cpl]['is_provisional'])->toBeFalse();

    expect($rowMkb['cpls'][$this->cpl3->kode_cpl]['value'])->toBe('48 / 60 (80%)');
    expect($rowMkb['cpls'][$this->cpl3->kode_cpl]['is_provisional'])->toBeFalse();

    expect($gabungan[$this->cpl3->kode_cpl]['value'])->toBe('48 / 60 (80%)');
    expect($gabungan[$this->cpl3->kode_cpl]['is_provisional'])->toBeTrue();

    $test->assertSee('Capaian sementara: masih ada asesmen yang belum dinilai');
});

test('kasus 2: lanjutan kasus 1 saat asesmen mk-a dinilai 50 maka capaian gabungan 68,0% dan penanda sementara hilang', function () {
    $mkA = Matakuliah::create([
        'kode_mk' => 'SI203',
        'nama_mk' => 'MK-A Pemrograman 2',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelasA = Kelas::create([
        'kode_mk' => $mkA->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);
    $cpmkA = Cpmk::create([
        'kode_cpmk' => 'CPMK203',
        'kode_cpl' => $this->cpl3->kode_cpl,
        'deskripsi_cpmk' => 'CPMK MK-A',
    ]);
    $mkCpmkA = MkCpmk::create(['kode_mk' => $mkA->kode_mk, 'kode_cpmk' => $cpmkA->kode_cpmk]);
    $asA = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkA->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40,
    ]);

    $mkB = Matakuliah::create([
        'kode_mk' => 'SI204',
        'nama_mk' => 'MK-B Algoritma 2',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelasB = Kelas::create([
        'kode_mk' => $mkB->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'B',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);
    $cpmkB = Cpmk::create([
        'kode_cpmk' => 'CPMK204',
        'kode_cpl' => $this->cpl3->kode_cpl,
        'deskripsi_cpmk' => 'CPMK MK-B',
    ]);
    $mkCpmkB = MkCpmk::create(['kode_mk' => $mkB->kode_mk, 'kode_cpmk' => $cpmkB->kode_cpmk]);
    $asB = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkB->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 60,
    ]);

    $kuliahA = Kuliah::create([
        'id_kelas' => $kelasA->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    $kuliahB = Kuliah::create([
        'id_kelas' => $kelasB->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    // Asesmen MK-A dinilai 50 (skor 20 dari 40)
    NilaiAsesmen::create([
        'id_asesmen' => $asA->id_asesmen,
        'id_kuliah' => $kuliahA->id_kuliah,
        'nilai_angka' => 50,
    ]);

    // Asesmen MK-B dinilai 80 (skor 48 dari 60)
    NilaiAsesmen::create([
        'id_asesmen' => $asB->id_asesmen,
        'id_kuliah' => $kuliahB->id_kuliah,
        'nilai_angka' => 80,
    ]);

    $this->actingAs($this->userMhs1);

    // Hasil: sel MK-A x CPL03 = 50,0%; gabungan = 68,0%; penanda hilang
    $test = Livewire::test(Index::class);
    $rapor = $test->viewData('matrixRows');
    $gabungan = $test->viewData('gabunganRows');

    $rowMka = collect($rapor)->firstWhere('kode_mk', $mkA->kode_mk);
    $rowMkb = collect($rapor)->firstWhere('kode_mk', $mkB->kode_mk);

    expect($rowMka['cpls'][$this->cpl3->kode_cpl]['value'])->toBe('20 / 40 (50%)');
    expect($rowMka['cpls'][$this->cpl3->kode_cpl]['is_provisional'])->toBeFalse();

    expect($rowMkb['cpls'][$this->cpl3->kode_cpl]['value'])->toBe('48 / 60 (80%)');
    expect($rowMkb['cpls'][$this->cpl3->kode_cpl]['is_provisional'])->toBeFalse();

    expect($gabungan[$this->cpl3->kode_cpl]['value'])->toBe('68 / 100 (68%)');
    expect($gabungan[$this->cpl3->kode_cpl]['is_provisional'])->toBeFalse();

    $test->assertDontSee('Capaian sementara: masih ada asesmen yang belum dinilai');
});

test('kasus 3: cpl yang semua asesmennya belum dinilai pada semua mk tidak muncul sebagai kolom', function () {
    $cpmk1 = Cpmk::create([
        'kode_cpmk' => 'CPMK301',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 1 Dinilai',
    ]);
    $mkCpmk1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $as1 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk1->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 50,
    ]);

    $cpmk2 = Cpmk::create([
        'kode_cpmk' => 'CPMK302',
        'kode_cpl' => $this->cpl2->kode_cpl,
        'deskripsi_cpmk' => 'CPMK 2 Belum Dinilai',
    ]);
    $mkCpmk2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $as2 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk2->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 50,
    ]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    // Hanya asesmen 1 yang dinilai
    NilaiAsesmen::create([
        'id_asesmen' => $as1->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 80,
    ]);

    $this->actingAs($this->userMhs1);

    // CPL01 harus muncul, CPL02 yang belum dinilai sama sekali tidak boleh muncul sebagai kolom
    $test = Livewire::test(Index::class);
    $activeCpls = $test->viewData('activeCpls');

    expect($activeCpls->pluck('kode_cpl')->all())->toContain('CPL01');
    expect($activeCpls->pluck('kode_cpl')->all())->not->toContain('CPL02');
});

test('satu cpmk yang dipakai dua mk menghitung bobot dan nilai masing-masing mk secara terpisah', function () {
    $mk2 = Matakuliah::create([
        'kode_mk' => 'SI205',
        'nama_mk' => 'MK Lanjutan',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelas2 = Kelas::create([
        'kode_mk' => $mk2->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'hari' => 'Rabu',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);

    $sharedCpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK015',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Lintas MK',
    ]);

    $mkCpmk1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK015']);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mkCpmk1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 40]);

    $mkCpmk2 = MkCpmk::create(['kode_mk' => $mk2->kode_mk, 'kode_cpmk' => 'CPMK015']);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mkCpmk2->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 60]);

    $k1 = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 50]); // skor 20 / 40 = 50%

    $k2 = Kuliah::create([
        'id_kelas' => $kelas2->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => 100]); // skor 60 / 60 = 100%

    $this->actingAs($this->userMhs1);

    $test = Livewire::test(Index::class);
    $rapor = $test->viewData('matrixRows');
    $gabungan = $test->viewData('gabunganRows');

    $row1 = collect($rapor)->firstWhere('kode_mk', $this->mk1->kode_mk);
    $row2 = collect($rapor)->firstWhere('kode_mk', $mk2->kode_mk);

    expect($row1['cpls'][$this->cpl1->kode_cpl]['value'])->toBe('20 / 40 (50%)')
        ->and($row2['cpls'][$this->cpl1->kode_cpl]['value'])->toBe('60 / 60 (100%)')
        ->and($gabungan[$this->cpl1->kode_cpl]['value'])->toBe('80 / 100 (80%)'); // (20 + 60) / (40 + 60) = 80%
});

test('asesmen soft delete tanpa nilai tidak membuat capaian sementara', function () {
    $cpmkLama = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Lama Terhapus',
    ]);
    $mkCpmkLama = MkCpmk::create([
        'kode_mk' => $this->mk1->kode_mk,
        'kode_cpmk' => $cpmkLama->kode_cpmk,
    ]);
    $asesmenLama = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkLama->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40,
    ]);
    $asesmenLama->delete();
    $mkCpmkLama->delete();

    $cpmkBaru = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Baru Aktif',
    ]);
    $mkCpmkBaru = MkCpmk::create([
        'kode_mk' => $this->mk1->kode_mk,
        'kode_cpmk' => $cpmkBaru->kode_cpmk,
    ]);
    $asesmenBaru = Asesmen::create([
        'id_mk_cpmk' => $mkCpmkBaru->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 100,
    ]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create([
        'id_asesmen' => $asesmenBaru->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 80,
    ]);

    $this->actingAs($this->userMhs1);

    Livewire::test(Index::class)
        ->assertSee('80 / 100 (80%)')
        ->assertDontSee('Capaian sementara');
});

test('bagian capaian cpmk tampil dengan format skor per bobot, keterangan cara membaca, radar, dan filter cpl', function () {
    $cpmk1 = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'Analisis Kebutuhan',
    ]);
    $cpmk2 = Cpmk::create([
        'kode_cpmk' => 'CPMK021',
        'kode_cpl' => $this->cpl2->kode_cpl,
        'deskripsi_cpmk' => 'Perancangan Basis Data',
    ]);
    $cpmk3 = Cpmk::create([
        'kode_cpmk' => 'CPMK031',
        'kode_cpl' => $this->cpl3->kode_cpl,
        'deskripsi_cpmk' => 'Analisis Algoritma',
    ]);

    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK011']);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK021']);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK031']);

    // CPMK011: bobot 40, nilai 75 -> skor 30 -> "30 / 40 (75%)"
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 40]);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 30]);
    $as3 = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 30]);

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 75]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as3->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 90]);

    $this->actingAs($this->userMhs1);

    $component = Livewire::test(Index::class)
        ->assertSee('Capaian CPMK')
        ->assertSee('Cara membaca capaian: skor diperoleh / bobot asesmen yang sudah dinilai.')
        ->assertSee('30 / 40 (75%)')
        ->assertSee('Capaian CPMK (%)')
        ->assertDontSee('Grafik tampil jika minimal 3 CPMK memiliki capaian');

    expect($component->viewData('cpmkRadarData'))->not->toBeNull()
        ->and(collect($component->viewData('cpmkRows'))->pluck('kode_cpmk')->all())->toBe(['CPMK011', 'CPMK021', 'CPMK031']);

    // Filter ke CPL01 -> hanya CPMK011 di tabel dan radar CPMK tidak digambar (< 3 CPMK)
    $component->set('selectedCpl', 'CPL01')
        ->assertSee('CPMK011')
        ->assertSee('30 / 40 (75%)')
        ->assertDontSee('CPMK021')
        ->assertDontSee('CPMK031')
        ->assertSee('Grafik tampil jika minimal 3 CPMK memiliki capaian')
        ->assertDontSee('Capaian CPMK (%)');

    expect($component->viewData('cpmkRadarData'))->toBeNull()
        ->and(collect($component->viewData('cpmkRows'))->pluck('kode_cpmk')->all())->toBe(['CPMK011']);
});

test('bagian capaian cpmk menghitung soft delete bernilai, mengabaikan soft delete tanpa nilai, dan menandai sementara untuk asesmen aktif belum dinilai', function () {
    // 1. CPMK soft delete yang bernilai tetap dihitung
    $cpmkTerhapusBernilai = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Terhapus Bernilai',
    ]);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK011']);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 40]);

    // 2. CPMK aktif dengan satu asesmen dinilai, satu asesmen aktif belum dinilai (memicu *), dan satu asesmen soft delete tanpa nilai (diabaikan)
    $cpmkSementara = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Dengan Asesmen Belum Dinilai',
    ]);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK012']);
    $as2Nilai = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 20]);
    Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 20]); // aktif belum dinilai -> *
    $as2TerhapusTanpaNilai = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 20]);
    $as2TerhapusTanpaNilai->delete();

    // 3. CPMK aktif dengan seluruh asesmen aktif dinilai dan satu asesmen soft delete tanpa nilai -> TIDAK sementara
    $cpmkLengkap = Cpmk::create([
        'kode_cpmk' => 'CPMK013',
        'kode_cpl' => $this->cpl1->kode_cpl,
        'deskripsi_cpmk' => 'CPMK Lengkap Walau Ada Asesmen Terhapus',
    ]);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK013']);
    $as3Nilai = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 40]);
    $as3Terhapus = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 20]);
    $as3Terhapus->delete();

    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 75]); // 30 / 40 (75%)
    NilaiAsesmen::create(['id_asesmen' => $as2Nilai->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 50]); // 10 / 20 (50%) *
    NilaiAsesmen::create(['id_asesmen' => $as3Nilai->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 75]); // 30 / 40 (75%)

    // Soft delete CPMK011 setelah bernilai
    $as1->delete();
    $mc1->delete();

    $this->actingAs($this->userMhs1);

    $component = Livewire::test(Index::class)
        ->assertSee('CPMK011')
        ->assertSee('30 / 40 (75%)')
        ->assertSee('10 / 20 (50%)')
        ->assertSee('Capaian sementara: masih ada asesmen yang belum dinilai');

    $rows = collect($component->viewData('cpmkRows'))->keyBy('kode_cpmk');

    expect($rows['CPMK011']['capaian_text'])->toBe('30 / 40 (75%)')
        ->and($rows['CPMK011']['is_provisional'])->toBeFalse()
        ->and($rows['CPMK012']['capaian_text'])->toBe('10 / 20 (50%)')
        ->and($rows['CPMK012']['is_provisional'])->toBeTrue()
        ->and($rows['CPMK013']['capaian_text'])->toBe('30 / 40 (75%)')
        ->and($rows['CPMK013']['is_provisional'])->toBeFalse();
});

test('matriks dan gabungan cpl memformat skor desimal tanpa nol berlebih serta menjaga nilai radar cpl', function () {
    $mk2 = Matakuliah::create([
        'kode_mk' => 'SI206',
        'nama_mk' => 'Arsitektur Enterprise',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelas2 = Kelas::create([
        'kode_mk' => $mk2->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'hari' => 'Kamis',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);

    // MK1 -> CPL01: bobot 40, nilai 90 => 36 / 40 (90%)
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => $this->cpl1->kode_cpl, 'deskripsi_cpmk' => 'CPMK 1']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK011']);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 40]);

    // MK2 -> CPL01: bobot 90, nilai 83 => 74,7 / 90 (83%); gabungan CPL01 => 110,7 / 130 (85,2%)
    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK012', 'kode_cpl' => $this->cpl1->kode_cpl, 'deskripsi_cpmk' => 'CPMK 2']);
    $mc2 = MkCpmk::create(['kode_mk' => $mk2->kode_mk, 'kode_cpmk' => 'CPMK012']);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 90]);

    // Tambah CPL02 & CPL03 agar radar CPL tergambar dan terverifikasi tidak berubah
    $cpmk3 = Cpmk::create(['kode_cpmk' => 'CPMK021', 'kode_cpl' => $this->cpl2->kode_cpl, 'deskripsi_cpmk' => 'CPMK 3']);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => 'CPMK021']);
    $as3 = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 60]);

    $cpmk4 = Cpmk::create(['kode_cpmk' => 'CPMK031', 'kode_cpl' => $this->cpl3->kode_cpl, 'deskripsi_cpmk' => 'CPMK 4']);
    $mc4 = MkCpmk::create(['kode_mk' => $mk2->kode_mk, 'kode_cpmk' => 'CPMK031']);
    $as4 = Asesmen::create(['id_mk_cpmk' => $mc4->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 10]);

    $k1 = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $this->mhs1->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    $k2 = Kuliah::create(['id_kelas' => $kelas2->id_kelas, 'id_mhs' => $this->mhs1->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);

    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 90]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => 83]);
    NilaiAsesmen::create(['id_asesmen' => $as3->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as4->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => 70]);

    $this->actingAs($this->userMhs1);

    $component = Livewire::test(Index::class)
        ->assertSee('36 / 40 (90%)')
        ->assertSee('74,7 / 90 (83%)')
        ->assertSee('110,7 / 130 (85,2%)')
        ->assertSee('CPL01 (85,2%)')
        ->assertSee('CPL02 (80,0%)')
        ->assertSee('CPL03 (70,0%)');

    $gabungan = $component->viewData('gabunganRows');
    expect($gabungan['CPL01']['value'])->toBe('110,7 / 130 (85,2%)');
});
