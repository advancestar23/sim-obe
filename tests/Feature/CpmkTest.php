<?php

use App\Livewire\Cpmk\Create;
use App\Livewire\Cpmk\DosenIndex;
use App\Livewire\Cpmk\Edit;
use App\Livewire\Cpmk\Index;
use App\Models\Asesmen;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Pengguna::factory()->admin()->create([
        'username' => 'admin@sim-obe.ac.id',
    ]);
});

test('guest cannot access kelola cpmk and dosen cpmk pages (KF-CPMK-01)', function () {
    $this->get(route('cpmk.index'))->assertRedirect(route('login'));
    $this->get(route('cpmk.create'))->assertRedirect(route('login'));
    $this->get(route('cpmk.edit', 'CPMK011'))->assertRedirect(route('login'));
    $this->get(route('cpmk.dosen'))->assertRedirect(route('login'));
});

test('non-admin cannot access admin kelola cpmk pages (KF-CPMK-01)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    $mhsUser = Pengguna::factory()->mahasiswa()->create();

    $this->actingAs($dosenUser);
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('cpmk.create'))->assertForbidden();

    $this->actingAs($mhsUser);
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('cpmk.create'))->assertForbidden();
});

test('dosen without coordinated MK cannot access dosen cpmk page (KF-CPMK-21)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna]);

    $this->actingAs($dosenUser);
    $this->get(route('cpmk.dosen'))->assertForbidden();
});

test('admin can view kelola cpmk page and see all MKs in dropdown (KF-CPMK-01, KF-CPMK-17)', function () {
    $dosen = Dosen::factory()->create(['nama_dosen' => 'Budi Santoso']);
    $mk1 = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Algoritma & Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $mk2 = Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Basis Data',
        'sks' => 4,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->actingAs($this->admin);

    $this->get(route('cpmk.index'))
        ->assertOk()
        ->assertSee('Kelola Capaian Pembelajaran Mata Kuliah (CPMK)')
        ->assertSee('Tambah CPMK')
        ->assertSee('MK01 - Algoritma & Pemrograman')
        ->assertSee('MK02 - Basis Data');
});

test('admin sees belum lengkap alert when total bobot < 100 and no alert when 100 (KF-CPMK-03)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Jaringan Komputer',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mahasiswa mampu memahami konsep jaringan',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 60.0,
    ]);

    $this->actingAs($this->admin);

    // Total 60% -> Tampil alert belum lengkap
    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->assertSee('belum lengkap')
        ->assertSee('60%');

    // Tambah asesmen agar total 100%
    Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 40.0,
    ]);

    // Total 100% -> Alert belum lengkap tidak tampil
    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->assertDontSee('belum lengkap');
});

test('admin can search cpmk by code and rumusan (KF-CPMK-17)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Visual',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mampu merancang antarmuka grafis desktop',
    ]);
    Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mampu menghubungkan aplikasi ke basis data lokal',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->set('search', 'CPMK011')
        ->assertSee('merancang antarmuka')
        ->assertDontSee('basis data lokal');

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->set('search', 'basis data')
        ->assertSee('CPMK012')
        ->assertDontSee('merancang antarmuka');
});

test('admin can view create cpmk form with only CPLs mapped to that MK (KF-CPMK-04, KF-CPMK-18)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $cpl1 = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL Terkait 1']);
    $cpl2 = Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL Terkait 2']);
    $cpl3 = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'CPL Bukan Milik MK']);

    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);

    $this->actingAs($this->admin);

    $this->get(route('cpmk.create', ['mk' => 'MK01']))
        ->assertOk()
        ->assertSee('Tambah Capaian Pembelajaran Mata Kuliah (CPMK)')
        ->assertSee('CPL01 - CPL Terkait 1')
        ->assertSee('CPL02 - CPL Terkait 2')
        ->assertDontSee('CPL03 - CPL Bukan Milik MK');
});

test('create cpmk is blocked when MK has no CPL (KF-CPMK-05)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Tanpa CPL',
        'sks' => 2,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->assertSee('MK ini belum memiliki CPL. Tambahkan CPL pada Kelola Mata Kuliah.')
        ->set('deskripsi_cpmk', 'Rumusan tes')
        ->call('save')
        ->assertSee('MK ini belum memiliki CPL. Tambahkan CPL pada Kelola Mata Kuliah.');

    expect(Cpmk::count())->toBe(0);
});

test('validation rejects empty fields and duplicate techniques and invalid weights (KF-CPMK-06)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->admin);

    // Empty fields
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', '')
        ->set('deskripsi_cpmk', '')
        ->call('save')
        ->assertSee('Data tidak boleh kosong');

    // Duplicate techniques
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'Rumusan valid')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 20],
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 30],
        ])
        ->call('save')
        ->assertSee('Teknik penilaian tidak boleh ganda dalam satu CPMK');

    // Bobot <= 0 or > 100
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'Rumusan valid')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 0],
        ])
        ->call('save')
        ->assertSee('Bobot harus lebih dari 0 dan maksimal 100');

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'Rumusan valid')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 101],
        ])
        ->call('save')
        ->assertSee('Bobot harus lebih dari 0 dan maksimal 100');

    // Bobot desimal (harus bilangan bulat)
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'Rumusan valid')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => '25.5'],
        ])
        ->call('save')
        ->assertSee('Bobot harus bilangan bulat antara 1 sampai 100');

    expect(Cpmk::count())->toBe(0);
});

test('validation rejects total bobot MK > 100 but allows <= 100 (KF-CPMK-06)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test Bobot',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->admin);

    // Save with 101% total -> rejected
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'Rumusan tes')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 60],
            ['teknik_penilaian' => 'uts', 'bobot_persentase' => 41],
        ])
        ->call('save')
        ->assertSee('Total bobot asesmen pada MK ini melebihi 100');

    expect(Cpmk::count())->toBe(0);

    // Save with 90% total -> allowed
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'Rumusan tes')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 50],
            ['teknik_penilaian' => 'uts', 'bobot_persentase' => 40],
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect(Cpmk::count())->toBe(1);
    expect(Asesmen::count())->toBe(2);
});

test('admin can save valid CPMK with auto-code generation and assessments in atomic transaction (KF-CPMK-07, KF-CPMK-15)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Sistem Informasi Manajemen',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);

    $this->actingAs($this->admin);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL02')
        ->set('deskripsi_cpmk', 'Mampu merencanakan arsitektur sistem informasi enterprise')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 20],
            ['teknik_penilaian' => 'uts', 'bobot_persentase' => 30],
            ['teknik_penilaian' => 'uas', 'bobot_persentase' => 50],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK01']));

    $cpmk = Cpmk::first();
    expect($cpmk->kode_cpmk)->toBe('CPMK021');
    expect($cpmk->deskripsi_cpmk)->toBe('Mampu merencanakan arsitektur sistem informasi enterprise');
    expect($cpmk->asesmens()->count())->toBe(3);
    expect($cpmk->totalBobot())->toBe(100.0);
});

test('auto-code generation sequentially increments and stops at 9 (KF-CPMK-15)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Uji Batas',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    // Buat CPMK011 sampai CPMK019
    for ($i = 1; $i <= 9; $i++) {
        Cpmk::create([
            'kode_cpmk' => 'CPMK01'.$i,
            'kode_mk' => 'MK01',
            'kode_cpl' => 'CPL01',
            'deskripsi_cpmk' => 'Deskripsi '.$i,
        ]);
    }

    $this->actingAs($this->admin);

    // Mencoba membuat CPMK ke-10 untuk CPL01
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'CPMK ke 10')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 10],
        ])
        ->call('save')
        ->assertSee('Jumlah CPMK untuk CPL ini sudah mencapai batas kode (9)');

    expect(Cpmk::count())->toBe(9);
});

test('admin can view edit form with locked read-only code and cpl (KF-CPMK-08, KF-CPMK-16)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Edit Test',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'Deskripsi CPL 3']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL03']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK031',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL03',
        'deskripsi_cpmk' => 'Deskripsi Awal',
    ]);
    Asesmen::create([
        'kode_cpmk' => 'CPMK031',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $this->actingAs($this->admin);

    $this->get(route('cpmk.edit', $cpmk->kode_cpmk))
        ->assertOk()
        ->assertSee('Edit Capaian Pembelajaran Mata Kuliah (CPMK)')
        ->assertSee('CPMK031')
        ->assertSee('CPL03')
        ->assertSee('Deskripsi CPL 3')
        ->assertSee('Terkunci');
});

test('admin can update CPMK rumusan and change assessment weight for unassessed items (KF-CPMK-08)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Edit Test',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'Deskripsi CPL 3']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL03']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK031',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL03',
        'deskripsi_cpmk' => 'Deskripsi Awal',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK031',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['cpmk' => $cpmk->kode_cpmk])
        ->set('deskripsi_cpmk', 'Deskripsi Diperbarui')
        ->set('asesmens.0.bobot_persentase', 45)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK01']));

    expect($cpmk->fresh()->deskripsi_cpmk)->toBe('Deskripsi Diperbarui');
    expect($asesmen->fresh()->bobot_persentase)->toBe(45.0);
});

test('for assessed item: changing teknik is rejected (KF-CPMK-09)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Nilai Test',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    // Simulasi tabel nilai_asesmen
    Schema::create('nilai_asesmen', function ($table) {
        $table->increments('id_nilai');
        $table->unsignedInteger('id_asesmen');
        $table->unsignedInteger('id_kuliah');
        $table->float('nilai');
    });

    DB::table('nilai_asesmen')->insert([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => 1,
        'nilai' => 85.0,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['cpmk' => $cpmk->kode_cpmk])
        ->set('asesmens.0.teknik_penilaian', 'uts')
        ->call('save')
        ->assertSee('Teknik penilaian asesmen yang sudah bernilai tidak dapat diubah');

    expect($asesmen->fresh()->teknik_penilaian)->toBe('tugas');

    Schema::dropIfExists('nilai_asesmen');
});

test('for assessed item: deletion of row is rejected (KF-CPMK-09)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Nilai Test 2',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    Schema::create('nilai_asesmen', function ($table) {
        $table->increments('id_nilai');
        $table->unsignedInteger('id_asesmen');
        $table->unsignedInteger('id_kuliah');
        $table->float('nilai');
    });

    DB::table('nilai_asesmen')->insert([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => 1,
        'nilai' => 90.0,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['cpmk' => $cpmk->kode_cpmk])
        ->call('removeAsesmenRow', 0)
        ->assertSee('Asesmen yang sudah memiliki nilai tidak dapat dihapus');

    expect($asesmen->fresh()->exists)->toBeTrue();

    Schema::dropIfExists('nilai_asesmen');
});

test('for assessed item: changing weight prompts confirmation and saves only upon confirmation (KF-CPMK-10)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Nilai Test 3',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    Schema::create('nilai_asesmen', function ($table) {
        $table->increments('id_nilai');
        $table->unsignedInteger('id_asesmen');
        $table->unsignedInteger('id_kuliah');
        $table->float('nilai');
    });

    DB::table('nilai_asesmen')->insert([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => 1,
        'nilai' => 75.0,
    ]);

    $this->actingAs($this->admin);

    // Coba ubah bobot tanpa konfirmasi: memicu modal
    $component = Livewire::test(Edit::class, ['cpmk' => $cpmk->kode_cpmk])
        ->set('asesmens.0.bobot_persentase', 40)
        ->call('save')
        ->assertSet('confirmingBobotChange', true)
        ->assertSee('Asesmen ini sudah memiliki nilai. Mengubah bobot akan mengubah capaian CPMK mahasiswa. Lanjutkan?');

    // Bobot di database belum berubah
    expect($asesmen->fresh()->bobot_persentase)->toBe(30.0);

    // Klik Ya, Lanjutkan
    $component->call('confirmSaveAfterPrompt')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK01']));

    expect($asesmen->fresh()->bobot_persentase)->toBe(40.0);

    Schema::dropIfExists('nilai_asesmen');
});

test('unassessed assessment row removed in edit form is permanently deleted (KF-CPMK-11)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Edit Multi',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $asesmen1 = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);
    $asesmen2 = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 30,
    ]);

    $this->actingAs($this->admin);

    // Hapus baris asesmen kedua di form
    Livewire::test(Edit::class, ['cpmk' => $cpmk->kode_cpmk])
        ->call('removeAsesmenRow', 1)
        ->call('save')
        ->assertHasNoErrors();

    expect(Asesmen::where('id_asesmen', $asesmen2->id_asesmen)->exists())->toBeFalse();
    expect(Asesmen::withTrashed()->where('id_asesmen', $asesmen2->id_asesmen)->exists())->toBeFalse();
    expect(Asesmen::where('id_asesmen', $asesmen1->id_asesmen)->exists())->toBeTrue();
});

test('deleting unassessed CPMK permanently deletes CPMK and assessments (KF-CPMK-12)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Hapus Permanen',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi CPMK',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $cpmk->kode_cpmk)
        ->assertSee('Tindakan ini menghapus CPMK beserta Sub-CPMK dan asesmennya secara permanen dan tidak dapat dibatalkan.')
        ->call('delete');

    expect(Cpmk::where('kode_cpmk', 'CPMK011')->exists())->toBeFalse();
    expect(Cpmk::withTrashed()->where('kode_cpmk', 'CPMK011')->exists())->toBeFalse();
    expect(Asesmen::where('id_asesmen', $asesmen->id_asesmen)->exists())->toBeFalse();
});

test('deleting assessed CPMK soft deletes CPMK and assessments (KF-CPMK-12)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Hapus Soft',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi CPMK',
    ]);
    $asesmen = Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    Schema::create('nilai_asesmen', function ($table) {
        $table->increments('id_nilai');
        $table->unsignedInteger('id_asesmen');
        $table->unsignedInteger('id_kuliah');
        $table->float('nilai');
    });

    DB::table('nilai_asesmen')->insert([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => 1,
        'nilai' => 88.0,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $cpmk->kode_cpmk)
        ->assertSee('CPMK ini memiliki asesmen yang sudah bernilai. Menghapusnya akan menghilangkan CPMK dari capaian mahasiswa, sedangkan nilainya tetap tersimpan. Lanjutkan?')
        ->call('delete');

    // Aktif tidak ada, tapi trashed ada (soft delete)
    expect(Cpmk::where('kode_cpmk', 'CPMK011')->exists())->toBeFalse();
    expect(Cpmk::withTrashed()->where('kode_cpmk', 'CPMK011')->exists())->toBeTrue();
    expect(Asesmen::where('id_asesmen', $asesmen->id_asesmen)->exists())->toBeFalse();
    expect(Asesmen::withTrashed()->where('id_asesmen', $asesmen->id_asesmen)->exists())->toBeTrue();

    Schema::dropIfExists('nilai_asesmen');
});

test('soft-deleted CPMK preserves code sequence while permanently deleted code can be reused (KF-CPMK-13, KF-CPMK-15)', function () {
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $cpmk1 = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Desc 1',
    ]);
    $cpmk2 = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Desc 2',
    ]);

    // Soft delete CPMK012 -> kodenya tetap terhitung di generateNextKode()
    $cpmk2->delete();
    expect(Cpmk::generateNextKode('CPL01'))->toBe('CPMK013');

    // Force delete CPMK012 -> kodenya hilang, sehingga CPMK012 dapat dipakai lagi
    $cpmk2->forceDelete();
    expect(Cpmk::generateNextKode('CPL01'))->toBe('CPMK012');
});

test('dosen koordinator can view read-only cpmk table for all coordinated MKs with formatted assessment weights (KF-CPMK-21)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    $dosen = Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna]);

    $mk1 = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Struktur Data',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $mk2 = Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Algoritma Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);

    $cpmk1 = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Rumusan CPMK 1',
    ]);
    Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);
    Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 30,
    ]);
    Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 50,
    ]);

    $cpmk2 = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_mk' => 'MK02',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Rumusan CPMK 2',
    ]);

    $this->actingAs($dosenUser);

    Livewire::test(DosenIndex::class)
        ->assertSee('Struktur Data')
        ->assertSee('Algoritma Pemrograman')
        ->assertSee('CPMK011')
        ->assertSee('CPMK012')
        ->assertSee('Tugas 20%, UTS 30%, UAS 50%')
        ->assertSee('Belum ada asesmen')
        // Memastikan tidak ada CPL, total bobot, belum lengkap, atau aksi
        ->assertDontSee('CPL01')
        ->assertDontSee('belum lengkap')
        ->assertDontSee('Tambah CPMK')
        ->assertDontSee('Hapus');
});

test('dosen koordinator can filter cpmk by mata kuliah dropdown in dosen cpmk page', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    $dosen = Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna]);

    $mk1 = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Struktur Data',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $mk2 = Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Algoritma Pemrograman',
        'sks' => 4,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Rumusan CPMK Struktur Data',
    ]);
    Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_mk' => 'MK02',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Rumusan CPMK Algoritma',
    ]);

    $this->actingAs($dosenUser);

    Livewire::test(DosenIndex::class)
        ->assertSee('Semua Mata Kuliah')
        ->assertSee('MK01 - Struktur Data (3 SKS)')
        ->assertSee('MK02 - Algoritma Pemrograman (4 SKS)')
        // Default menampilkan semua
        ->assertSee('CPMK011')
        ->assertSee('CPMK012')
        // Filter ke MK01
        ->set('selectedMk', 'MK01')
        ->assertSee('CPMK011')
        ->assertDontSee('CPMK012')
        ->assertSee('Bobot: 3 SKS')
        // Filter ke MK02
        ->set('selectedMk', 'MK02')
        ->assertSee('CPMK012')
        ->assertDontSee('CPMK011')
        ->assertSee('Bobot: 4 SKS')
        // Reset ke Semua
        ->set('selectedMk', '')
        ->assertSee('CPMK011')
        ->assertSee('CPMK012');
});

test('negative weight input like -1 is cleared automatically on input (live validation)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test Minus',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->admin);

    // Pada form create
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('asesmens.0.bobot_persentase', '-1')
        ->assertSet('asesmens.0.bobot_persentase', '');

    // Pada form edit
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    Asesmen::create([
        'kode_cpmk' => 'CPMK011',
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    Livewire::test(Edit::class, ['cpmk' => $cpmk->kode_cpmk])
        ->set('asesmens.0.bobot_persentase', '-5')
        ->assertSet('asesmens.0.bobot_persentase', '');
});
