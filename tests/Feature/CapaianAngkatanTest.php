<?php

use App\Livewire\CapaianAngkatan\Index;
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
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminUser = Pengguna::factory()->admin()->create();
    $this->dosenUser = Pengguna::factory()->dosen()->create();
    $this->dosen = Dosen::factory()->create([
        'id_pengguna' => $this->dosenUser->id_pengguna,
    ]);

    $this->cpl1 = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Capaian Lulusan 1',
    ]);
    $this->cpl2 = Cpl::create([
        'kode_cpl' => 'CPL02',
        'deskripsi_cpl' => 'Capaian Lulusan 2',
    ]);
    $this->cpl3 = Cpl::create([
        'kode_cpl' => 'CPL03',
        'deskripsi_cpl' => 'Capaian Lulusan 3',
    ]);

    $this->mk1 = Matakuliah::create([
        'kode_mk' => 'SI101',
        'nama_mk' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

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

function createMahasiswaWithAngkatan(string $nim, string $nama, bool $isActive = true): Mahasiswa
{
    $user = Pengguna::factory()->mahasiswa()->create([
        'is_active' => $isActive,
    ]);

    return Mahasiswa::factory()->create([
        'id_pengguna' => $user->id_pengguna,
        'nim' => $nim,
        'nama_mhs' => $nama,
    ]);
}

test('hanya admin yang dapat mengakses halaman lihat capaian angkatan dan melihat menunya', function () {
    $mhs = createMahasiswaWithAngkatan('220411100001', 'Mahasiswa Satu');
    $mhsUser = $mhs->pengguna;

    $this->get(route('capaian-angkatan.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($this->dosenUser)
        ->get(route('capaian-angkatan.index'))
        ->assertForbidden();

    $this->actingAs($mhsUser)
        ->get(route('capaian-angkatan.index'))
        ->assertForbidden();

    $this->actingAs($mhsUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Lihat Capaian Angkatan');

    $this->actingAs($this->adminUser)
        ->get(route('capaian-angkatan.index'))
        ->assertOk()
        ->assertSee('Lihat Capaian Angkatan');
});

test('pilihan angkatan hanya dari data nim, default angkatan terbaru, dan dipertahankan saat pindah tab', function () {
    createMahasiswaWithAngkatan('210411100001', 'Angkatan 2021');
    createMahasiswaWithAngkatan('230411100001', 'Angkatan 2023');

    $this->actingAs($this->adminUser);

    $component = Livewire::test(Index::class);

    expect($component->get('selectedAngkatan'))->toBe('23')
        ->and($component->viewData('availableAngkatans')->pluck('kode')->all())->toBe(['23', '21']);

    $component->set('selectedAngkatan', '21')
        ->call('setTab', 'cpmk')
        ->assertSet('activeTab', 'cpmk')
        ->assertSet('selectedAngkatan', '21')
        ->call('setTab', 'cpl')
        ->assertSet('activeTab', 'cpl')
        ->assertSet('selectedAngkatan', '21');
});

test('batas lulus kosong menampilkan strip pada kolom lulus dan persentase serta tidak menggambar radar', function () {
    expect(config('obe.batas_lulus_cpl'))->toBeNull()
        ->and(config('obe.batas_lulus_cpmk'))->toBeNull();

    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'D1']);
    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK021', 'kode_cpl' => 'CPL02', 'deskripsi_cpmk' => 'D2']);
    $cpmk3 = Cpmk::create(['kode_cpmk' => 'CPMK031', 'kode_cpl' => 'CPL03', 'deskripsi_cpmk' => 'D3']);

    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk3->kode_cpmk]);

    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 30]);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 30]);
    $as3 = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 40]);

    $mhs = createMahasiswaWithAngkatan('220411100001', 'Budi Santoso');
    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'submitted',
    ]);

    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 85]);
    NilaiAsesmen::create(['id_asesmen' => $as3->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 90]);

    $this->actingAs($this->adminUser);

    $component = Livewire::test(Index::class)
        ->assertSee('Grafik tampil jika minimal 3 data memiliki persentase')
        ->assertDontSee('<polygon', false);

    $rows = $component->viewData('rows');
    expect($rows)->toHaveCount(3)
        ->and($rows[0]['lulus'])->toBe('-')
        ->and($rows[0]['persentase'])->toBe('-')
        ->and($component->viewData('radarData'))->toBeNull();

    // Tab CPMK juga memperlakukan batas lulus kosong dengan cara yang sama
    $component->call('setTab', 'cpmk')
        ->assertSee('Grafik tampil jika minimal 3 data memiliki persentase')
        ->assertDontSee('<polygon', false);

    $cpmkRows = $component->viewData('rows');
    expect($cpmkRows)->toHaveCount(3)
        ->and($cpmkRows[0]['lulus'])->toBe('-')
        ->and($cpmkRows[0]['persentase'])->toBe('-')
        ->and($component->viewData('radarData'))->toBeNull();
});

test('contoh verifikasi bagian 4.4 menghasilkan bernilai 3, sementara 1, dihitung 2, lulus 1, persentase 50,0%', function () {
    config(['obe.batas_lulus_cpl' => 60]);

    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'CPMK 1']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);

    // Dua asesmen: satu bernilai untuk A/B/C, satu belum dinilai hanya untuk C (atau kedua asesmen pada MK ini)
    // Untuk A & B lengkap (kedua asesmen dinilai), C hanya asesmen pertama yang dinilai (status sementara)
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 50]);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 50]);

    // Mahasiswa A: 75% lengkap (termasuk akun nonaktif tetap dihitung sesuai default bagian 10)
    $mhsA = createMahasiswaWithAngkatan('220411100001', 'Mahasiswa A Rahasia', isActive: false);
    $kuliahA = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhsA->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliahA->id_kuliah, 'nilai_angka' => 75]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $kuliahA->id_kuliah, 'nilai_angka' => 75]);

    // Mahasiswa B: 55% lengkap
    $mhsB = createMahasiswaWithAngkatan('220411100002', 'Mahasiswa B Rahasia');
    $kuliahB = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhsB->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliahB->id_kuliah, 'nilai_angka' => 55]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $kuliahB->id_kuliah, 'nilai_angka' => 55]);

    // Mahasiswa C: 80% sementara (as2 belum dinilai)
    $mhsC = createMahasiswaWithAngkatan('220411100003', 'Mahasiswa C Rahasia');
    $kuliahC = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhsC->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliahC->id_kuliah, 'nilai_angka' => 80]);

    // Mahasiswa D: tanpa nilai sama sekali
    $mhsD = createMahasiswaWithAngkatan('220411100004', 'Mahasiswa D Rahasia');
    Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhsD->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);

    $this->actingAs($this->adminUser);

    $component = Livewire::test(Index::class)
        ->assertSee('CPL01')
        ->assertSee('50,0%')
        ->assertSee('Berdasarkan mata kuliah yang sudah dinilai. Capaian sementara tidak dihitung.')
        ->assertDontSee('Mahasiswa A Rahasia')
        ->assertDontSee('Mahasiswa B Rahasia')
        ->assertDontSee('Mahasiswa C Rahasia')
        ->assertDontSee('Mahasiswa D Rahasia');

    $rows = $component->viewData('rows');
    expect($rows)->toHaveCount(1)
        ->and($rows[0]['kode'])->toBe('CPL01')
        ->and($rows[0]['bernilai'])->toBe(3)
        ->and($rows[0]['sementara'])->toBe(1)
        ->and($rows[0]['dihitung'])->toBe(2)
        ->and($rows[0]['lulus'])->toBe(1)
        ->and($rows[0]['persentase'])->toBe('50,0%');
});

test('capaian tepat sama dengan batas lulus dihitung lulus dan dihitung nol menampilkan strip', function () {
    config(['obe.batas_lulus_cpl' => 60]);

    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C1']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 100]);

    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK021', 'kode_cpl' => 'CPL02', 'deskripsi_cpmk' => 'C2']);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $as2a = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 50]);
    Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 50]); // belum dinilai -> Sementara

    $mhs = createMahasiswaWithAngkatan('220411100001', 'Mahasiswa Pas Batas');
    $kuliah = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhs->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 60]);
    NilaiAsesmen::create(['id_asesmen' => $as2a->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 90]);

    $this->actingAs($this->adminUser);

    $rows = Livewire::test(Index::class)->viewData('rows');

    expect($rows[0]['kode'])->toBe('CPL01')
        ->and($rows[0]['lulus'])->toBe(1)
        ->and($rows[0]['persentase'])->toBe('100,0%')
        ->and($rows[1]['kode'])->toBe('CPL02')
        ->and($rows[1]['bernilai'])->toBe(1)
        ->and($rows[1]['sementara'])->toBe(1)
        ->and($rows[1]['dihitung'])->toBe(0)
        ->and($rows[1]['persentase'])->toBe('-');
});

test('mengulang mk, soft delete bernilai, dan soft delete tanpa nilai mengikuti aturan rapor obe', function () {
    config(['obe.batas_lulus_cpl' => 70]);

    // CPMK lama dengan asesmen di-soft delete tanpa nilai (harus diabaikan agar tidak memicu Sementara)
    $cpmkTerhapusTanpaNilai = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'Lama']);
    $mcLama = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmkTerhapusTanpaNilai->kode_cpmk]);
    $asLama = Asesmen::create(['id_mk_cpmk' => $mcLama->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 30]);
    $asLama->delete();
    $mcLama->delete();

    // CPMK aktif + CPMK soft delete bernilai
    $cpmkAktif = Cpmk::create(['kode_cpmk' => 'CPMK012', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'Aktif']);
    $mcAktif = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmkAktif->kode_cpmk]);
    $asAktif = Asesmen::create(['id_mk_cpmk' => $mcAktif->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 100]);

    $mhs = createMahasiswaWithAngkatan('220411100001', 'Mahasiswa Mengulang');

    // Kuliah lama (nilai 40, tidak boleh dipakai karena ada kuliah terbaru)
    $kuliahLama = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhs->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $asAktif->id_asesmen, 'id_kuliah' => $kuliahLama->id_kuliah, 'nilai_angka' => 40]);

    // Kuliah baru (nilai 80 >= 70 -> Lulus, tidak Sementara)
    $kuliahBaru = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhs->id_mhs, 'semester' => '2', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $asAktif->id_asesmen, 'id_kuliah' => $kuliahBaru->id_kuliah, 'nilai_angka' => 80]);

    $this->actingAs($this->adminUser);

    $rows = Livewire::test(Index::class)->viewData('rows');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['bernilai'])->toBe(1)
        ->and($rows[0]['sementara'])->toBe(0)
        ->and($rows[0]['dihitung'])->toBe(1)
        ->and($rows[0]['lulus'])->toBe(1)
        ->and($rows[0]['persentase'])->toBe('100,0%');
});

test('tab cpmk menggabungkan cpmk lintas mk, mendukung filter cpl, dan menggambar radar saat minimal 3 data memiliki persentase', function () {
    config(['obe.batas_lulus_cpl' => 60, 'obe.batas_lulus_cpmk' => 60]);

    $mk2 = Matakuliah::create([
        'kode_mk' => 'SI202',
        'nama_mk' => 'Pemrograman Web',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $kelas2 = Kelas::create([
        'kode_mk' => $mk2->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);

    // CPMK011 dipakai di SI101 (bobot 40) dan SI202 (bobot 60) -> digabung menjadi 1 baris CPMK011
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'CPMK Lintas MK']);
    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK021', 'kode_cpl' => 'CPL02', 'deskripsi_cpmk' => 'CPMK CPL02']);
    $cpmk3 = Cpmk::create(['kode_cpmk' => 'CPMK031', 'kode_cpl' => 'CPL03', 'deskripsi_cpmk' => 'CPMK CPL03']);

    $mc1a = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $mc1b = MkCpmk::create(['kode_mk' => $mk2->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk3->kode_cpmk]);

    $as1a = Asesmen::create(['id_mk_cpmk' => $mc1a->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 40]);
    $as1b = Asesmen::create(['id_mk_cpmk' => $mc1b->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 60]);
    $as2 = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 30]);
    $as3 = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 30]);

    // Mahasiswa 1: CPMK011 = (50*40 + 80*60)/100 = 68 >= 60 (Lulus), CPL02 = 80 (Lulus), CPL03 = 40 (Tidak lulus)
    $mhs1 = createMahasiswaWithAngkatan('220411100001', 'Mhs 1');
    $k1a = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhs1->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    $k1b = Kuliah::create(['id_kelas' => $kelas2->id_kelas, 'id_mhs' => $mhs1->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1a->id_asesmen, 'id_kuliah' => $k1a->id_kuliah, 'nilai_angka' => 50]);
    NilaiAsesmen::create(['id_asesmen' => $as1b->id_asesmen, 'id_kuliah' => $k1b->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as2->id_asesmen, 'id_kuliah' => $k1a->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as3->id_asesmen, 'id_kuliah' => $k1a->id_kuliah, 'nilai_angka' => 40]);

    $this->actingAs($this->adminUser);

    // Tab CPL: 3 CPL punya persentase -> radar tampil + keterangan cara membaca CPL
    $component = Livewire::test(Index::class)
        ->assertSee('Setiap sudut mewakili satu CPL. Makin jauh titik dari pusat, makin besar persentase mahasiswa angkatan ini yang lulus.')
        ->assertSee('<polygon', false);

    expect($component->viewData('radarData'))->not->toBeNull();

    // Pindah ke Tab CPMK: 3 CPMK (CPMK011 satu baris gabungan lintas MK) -> radar tampil + keterangan CPMK
    $component->call('setTab', 'cpmk')
        ->assertSee('Semua CPL')
        ->assertSee('Setiap sudut mewakili satu CPMK. Makin jauh titik dari pusat, makin besar persentase mahasiswa angkatan ini yang lulus.')
        ->assertSee('<polygon', false);

    $cpmkRows = $component->viewData('rows');
    expect(collect($cpmkRows)->pluck('kode')->all())->toBe(['CPMK011', 'CPMK021', 'CPMK031'])
        ->and($cpmkRows[0]['bernilai'])->toBe(1)
        ->and($cpmkRows[0]['lulus'])->toBe(1)
        ->and($cpmkRows[0]['persentase'])->toBe('100,0%');

    // Filter per CPL (CPL01): hanya 1 baris (< 3), sehingga radar hilang dan pesan tampil
    $component->set('selectedCpl', 'CPL01')
        ->assertSee('Grafik tampil jika minimal 3 data memiliki persentase')
        ->assertDontSee('<polygon', false);

    expect(collect($component->viewData('rows'))->pluck('kode')->all())->toBe(['CPMK011'])
        ->and($component->viewData('radarData'))->toBeNull();
});

test('pengambilan data angkatan tidak melakukan query berulang per mahasiswa', function () {
    config(['obe.batas_lulus_cpl' => 60]);

    $cpmk = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C1']);
    $mc = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);
    $as = Asesmen::create(['id_mk_cpmk' => $mc->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 100]);

    $mhs1 = createMahasiswaWithAngkatan('220411100001', 'Mhs 1');
    $k1 = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhs1->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 80]);

    $this->actingAs($this->adminUser);

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::test(Index::class);
    $queryCountOneStudent = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Tambah 4 mahasiswa lagi pada angkatan yang sama
    for ($i = 2; $i <= 5; $i++) {
        $mhs = createMahasiswaWithAngkatan('22041110000'.$i, 'Mhs '.$i);
        $k = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $mhs->id_mhs, 'semester' => '1', 'status_krs' => 'submitted']);
        NilaiAsesmen::create(['id_asesmen' => $as->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 75]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::test(Index::class);
    $queryCountFiveStudents = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queryCountFiveStudents)->toBe($queryCountOneStudent);
});

test('mahasiswa tanpa akun (id_pengguna null) tetap dihitung di rekap capaian angkatan (KF-MHS-24)', function () {
    config(['obe.batas_lulus_cpl' => 60]);

    $cpmk = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C1']);
    $mc = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk->kode_cpmk]);
    $as = Asesmen::create(['id_mk_cpmk' => $mc->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 100]);

    $mhsTanpaAkun = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100999',
        'nama_mhs' => 'Mhs Tanpa Akun',
    ]);
    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhsTanpaAkun->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create([
        'id_asesmen' => $as->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 80,
    ]);

    $this->actingAs($this->adminUser);

    $component = Livewire::test(Index::class);
    $rows = $component->viewData('rows');

    expect($component->get('selectedAngkatan'))->toBe('24')
        ->and($rows)->toHaveCount(1)
        ->and($rows[0]['kode'])->toBe('CPL01')
        ->and($rows[0]['bernilai'])->toBe(1)
        ->and($rows[0]['lulus'])->toBe(1)
        ->and($rows[0]['persentase'])->toBe('100,0%');
});
