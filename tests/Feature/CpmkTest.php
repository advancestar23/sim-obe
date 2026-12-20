<?php

use App\Livewire\Cpmk\Create;
use App\Livewire\Cpmk\Edit;
use App\Livewire\Cpmk\Index;
use App\Models\Asesmen;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use App\Models\Pengguna;
use App\Models\SubCpmk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Pengguna::factory()->admin()->create([
        'username' => 'admin@sim-obe.ac.id',
    ]);

    $this->dosenUser = Pengguna::factory()->dosen()->create([
        'username' => 'koordinator@sim-obe.ac.id',
    ]);
    $this->dosen = Dosen::factory()->create([
        'id_pengguna' => $this->dosenUser->id_pengguna,
        'nama_dosen' => 'Budi Santoso',
    ]);

    $this->dosenLainUser = Pengguna::factory()->dosen()->create([
        'username' => 'koordinator2@sim-obe.ac.id',
    ]);
    $this->dosenLain = Dosen::factory()->create([
        'id_pengguna' => $this->dosenLainUser->id_pengguna,
        'nama_dosen' => 'Siti Aminah',
    ]);
});

test('guest cannot access kelola cpmk pages', function () {
    $this->get(route('cpmk.index'))->assertRedirect(route('login'));
    $this->get(route('cpmk.create'))->assertRedirect(route('login'));
    $this->get(route('cpmk.edit', 'CPMK011'))->assertRedirect(route('login'));
});

test('admin, mahasiswa, and non-koordinator dosen are forbidden from kelola cpmk pages and admin sidebar hides kelola cpmk', function () {
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Algoritma & Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Rumusan',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']);

    $mhsUser = Pengguna::factory()->mahasiswa()->create();

    // Admin ditolak 403 di semua rute Kelola CPMK dan tidak melihat menu Kelola CPMK di sidebar
    $this->actingAs($this->admin);
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Kelola CPMK');
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('cpmk.create'))->assertForbidden();
    $this->get(route('cpmk.edit', $mkCpmk->id_mk_cpmk))->assertForbidden();

    // Mahasiswa ditolak 403
    $this->actingAs($mhsUser);
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('cpmk.create'))->assertForbidden();
    $this->get(route('cpmk.edit', $mkCpmk->id_mk_cpmk))->assertForbidden();

    // Dosen yang bukan koordinator MK mana pun (hanya pengampu) ditolak 403
    Kelas::factory()->create([
        'kode_mk' => 'MK01',
        'id_dosen' => $this->dosenLain->id_dosen,
    ]);
    $this->actingAs($this->dosenLainUser);
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('cpmk.create'))->assertForbidden();
    $this->get(route('cpmk.edit', $mkCpmk->id_mk_cpmk))->assertForbidden();
});

test('dosen koordinator can view kelola cpmk page and only sees coordinated MKs in dropdown and sidebar', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Algoritma & Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Basis Data',
        'sks' => 4,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK99',
        'nama_mk' => 'MK Milik Koordinator Lain',
        'sks' => 2,
        'id_dosen_kordinator' => $this->dosenLain->id_dosen,
    ]);

    $this->actingAs($this->dosenUser);

    $this->get(route('cpmk.index'))
        ->assertOk()
        ->assertSee('Kelola Capaian Pembelajaran Mata Kuliah (CPMK)')
        ->assertSee('Kelola CPMK')
        ->assertSee('Tambah CPMK')
        ->assertSee('MK01 - Algoritma & Pemrograman')
        ->assertSee('MK02 - Basis Data')
        ->assertDontSee('MK99 - MK Milik Koordinator Lain');
});

test('dosen koordinator of another MK is forbidden from viewing, creating, editing, or deleting CPMK of unowned MK and locked properties cannot be tampered', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Koordinator 1',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'MK Koordinator 2',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenLain->id_dosen,
    ]);

    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK MK01',
    ]);
    $mkCpmk1 = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    Asesmen::create([
        'id_mk_cpmk' => $mkCpmk1->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 50,
    ]);

    // Koordinator MK02 mencoba akses MK01 lewat URL & rute edit
    $this->actingAs($this->dosenLainUser);

    $this->get(route('cpmk.index', ['mk' => 'MK01']))->assertForbidden();
    $this->get(route('cpmk.create', ['mk' => 'MK01']))->assertForbidden();
    $this->get(route('cpmk.edit', $mkCpmk1->id_mk_cpmk))->assertForbidden();

    // Aksi Livewire confirmDelete pada id_mk_cpmk milik MK01 ditolak 403
    Livewire::test(Index::class, ['selectedMk' => 'MK02'])
        ->call('confirmDelete', $mkCpmk1->id_mk_cpmk)
        ->assertForbidden();

    // Manipulasi properti #[Locked] ditolak oleh Livewire
    expect(fn () => Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('kode_mk', 'MK01')
    )->toThrow(CannotUpdateLockedPropertyException::class);

    // Data MK01 tetap utuh
    expect(MkCpmk::find($mkCpmk1->id_mk_cpmk))->not->toBeNull();
});

test('dosen koordinator sees belum lengkap alert and total bobot per MK when total bobot < 100 and no alert when 100 (KF-CPMK-03)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Jaringan Komputer',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mahasiswa mampu memahami konsep jaringan',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 60.0,
    ]);

    $this->actingAs($this->dosenUser);

    // Total 60% -> Tampil alert belum lengkap dan total bobot MK
    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->assertSee('belum lengkap')
        ->assertSee('Total Bobot MK: 60% / 100%')
        ->assertSee('60%');

    // Tambah asesmen agar total 100%
    Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 40.0,
    ]);

    // Total 100% -> Alert belum lengkap tidak tampil, total bobot MK tetap tampil
    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->assertDontSee('belum lengkap')
        ->assertSee('Total Bobot MK: 100% / 100%');
});

test('dosen koordinator can search cpmk by code and rumusan (KF-CPMK-17)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Visual',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mampu merancang antarmuka grafis desktop',
    ]);
    MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']);
    Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mampu menghubungkan aplikasi ke basis data lokal',
    ]);
    MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK012']);

    $this->actingAs($this->dosenUser);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->set('search', 'CPMK011')
        ->assertSee('merancang antarmuka')
        ->assertDontSee('basis data lokal');

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->set('search', 'basis data')
        ->assertSee('CPMK012')
        ->assertDontSee('merancang antarmuka');
});

test('dosen koordinator can view create cpmk form with only CPLs mapped to that MK (KF-CPMK-04, KF-CPMK-18)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL Terkait 1']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL Terkait 2']);
    Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'CPL Bukan Milik MK']);

    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);

    $this->actingAs($this->dosenUser);

    $this->get(route('cpmk.create', ['mk' => 'MK01']))
        ->assertOk()
        ->assertSee('Tambah Capaian Pembelajaran Mata Kuliah (CPMK)')
        ->assertSee('CPL01 - CPL Terkait 1')
        ->assertSee('CPL02 - CPL Terkait 2')
        ->assertDontSee('CPL03 - CPL Bukan Milik MK');
});

test('create cpmk is blocked when MK has no CPL and displays KM-06 message', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Tanpa CPL',
        'sks' => 2,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->assertSee('MK ini belum memiliki CPL. Hubungi Admin.')
        ->set('deskripsi_cpmk', 'Rumusan tes')
        ->call('save')
        ->assertSee('MK ini belum memiliki CPL. Hubungi Admin.');

    expect(Cpmk::count())->toBe(0);
});

test('validation rejects empty fields, duplicate techniques, invalid weights, and unmapped CPL (KF-CPMK-06)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL Luar MK']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->dosenUser);

    // Empty fields
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', '')
        ->set('deskripsi_cpmk', '')
        ->call('save')
        ->assertSee('Data tidak boleh kosong');

    // CPL bukan milik mk_cpl
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL02')
        ->set('deskripsi_cpmk', 'Rumusan valid')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 20],
        ])
        ->call('save')
        ->assertSee('CPL tidak terdaftar pada mata kuliah ini');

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
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test Bobot',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->dosenUser);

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

test('dosen koordinator can save valid CPMK with auto-code generation and assessments in atomic transaction (KF-CPMK-07, KF-CPMK-15)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Sistem Informasi Manajemen',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);

    $this->actingAs($this->dosenUser);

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
    $mkCpmk = MkCpmk::where('kode_mk', 'MK01')->where('kode_cpmk', $cpmk->kode_cpmk)->first();
    expect($cpmk->kode_cpmk)->toBe('CPMK021');
    expect($cpmk->deskripsi_cpmk)->toBe('Mampu merencanakan arsitektur sistem informasi enterprise');
    expect($mkCpmk->asesmens()->count())->toBe(3);
    expect($mkCpmk->totalBobot())->toBe(100.0);
});

test('auto-code generation sequentially increments across MKs for the same CPL and stops at 9 (KF-CPMK-15)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Uji Batas 1',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'MK Uji Batas 2',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenLain->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL01']);

    // Koordinator 1 membuat CPMK011
    $this->actingAs($this->dosenUser);
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'CPMK pertama')
        ->set('asesmens', [['teknik_penilaian' => 'tugas', 'bobot_persentase' => 10]])
        ->call('save')
        ->assertHasNoErrors();

    // Koordinator 2 menambah untuk CPL01 di MK02 -> mendapat CPMK012 (lintas MK)
    $this->actingAs($this->dosenLainUser);
    Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('kode_cpl', 'CPL01')
        ->set('deskripsi_cpmk', 'CPMK kedua')
        ->set('asesmens', [['teknik_penilaian' => 'tugas', 'bobot_persentase' => 10]])
        ->call('save')
        ->assertHasNoErrors();

    expect(Cpmk::pluck('kode_cpmk')->all())->toEqualCanonicalizing(['CPMK011', 'CPMK012']);

    // Buat sisa CPMK013 sampai CPMK019
    for ($i = 3; $i <= 9; $i++) {
        Cpmk::create([
            'kode_cpmk' => 'CPMK01'.$i,
            'kode_cpl' => 'CPL01',
            'deskripsi_cpmk' => 'Deskripsi '.$i,
        ]);
        MkCpmk::create([
            'kode_mk' => 'MK01',
            'kode_cpmk' => 'CPMK01'.$i,
        ]);
    }

    // Mencoba membuat CPMK ke-10 untuk CPL01
    $this->actingAs($this->dosenUser);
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

test('dosen koordinator can view edit form with locked read-only code and cpl (KF-CPMK-08, KF-CPMK-16)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Edit Test',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'Deskripsi CPL 3']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL03']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK031',
        'kode_cpl' => 'CPL03',
        'deskripsi_cpmk' => 'Deskripsi Awal',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK031',
    ]);
    Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $this->actingAs($this->dosenUser);

    $this->get(route('cpmk.edit', $mkCpmk->id_mk_cpmk))
        ->assertOk()
        ->assertSee('Edit Capaian Pembelajaran Mata Kuliah (CPMK)')
        ->assertSee('CPMK031')
        ->assertSee('CPL03')
        ->assertSee('Deskripsi CPL 3')
        ->assertSee('Terkunci');
});

test('dosen koordinator can update CPMK rumusan without dialog when used by single MK and change unassessed weight (KF-CPMK-08)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Edit Test',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'Deskripsi CPL 3']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL03']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK031',
        'kode_cpl' => 'CPL03',
        'deskripsi_cpmk' => 'Deskripsi Awal',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK031',
    ]);
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Edit::class, ['cpmk' => $mkCpmk->id_mk_cpmk])
        ->set('deskripsi_cpmk', 'Deskripsi Diperbarui')
        ->set('asesmens.0.bobot_persentase', 45)
        ->call('save')
        ->assertSet('confirmingRumusanChange', false)
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK01']));

    expect($cpmk->fresh()->deskripsi_cpmk)->toBe('Deskripsi Diperbarui');
    expect($asesmen->fresh()->bobot_persentase)->toBe(45.0);
});

test('for assessed item: changing teknik is rejected (KF-CPMK-09)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Nilai Test',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $kuliah = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 85.0,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Edit::class, ['cpmk' => $mkCpmk->id_mk_cpmk])
        ->set('asesmens.0.teknik_penilaian', 'uts')
        ->call('save')
        ->assertSee('Teknik penilaian asesmen yang sudah bernilai tidak dapat diubah');

    expect($asesmen->fresh()->teknik_penilaian)->toBe('tugas');
});

test('for assessed item: deletion of row is rejected (KF-CPMK-09)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Nilai Test 2',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $kuliah = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 90.0,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Edit::class, ['cpmk' => $mkCpmk->id_mk_cpmk])
        ->call('removeAsesmenRow', 0)
        ->assertSee('Asesmen yang sudah memiliki nilai tidak dapat dihapus');

    expect($asesmen->fresh()->exists)->toBeTrue();
});

test('for assessed item: changing weight prompts confirmation and saves only upon confirmation (KF-CPMK-10)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Nilai Test 3',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30,
    ]);

    $kuliah = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 75.0,
    ]);

    $this->actingAs($this->dosenUser);

    // Coba ubah bobot tanpa konfirmasi: memicu modal
    $component = Livewire::test(Edit::class, ['cpmk' => $mkCpmk->id_mk_cpmk])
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
});

test('unassessed assessment row removed in edit form is permanently deleted (KF-CPMK-11)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Edit Multi',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    $asesmen1 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);
    $asesmen2 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 30,
    ]);

    $this->actingAs($this->dosenUser);

    // Hapus baris asesmen kedua di form
    Livewire::test(Edit::class, ['cpmk' => $mkCpmk->id_mk_cpmk])
        ->call('removeAsesmenRow', 1)
        ->call('save')
        ->assertHasNoErrors();

    expect(Asesmen::where('id_asesmen', $asesmen2->id_asesmen)->exists())->toBeFalse();
    expect(Asesmen::withTrashed()->where('id_asesmen', $asesmen2->id_asesmen)->exists())->toBeFalse();
    expect(Asesmen::where('id_asesmen', $asesmen1->id_asesmen)->exists())->toBeTrue();
});

test('deleting unassessed CPMK permanently deletes CPMK and assessments (KF-CPMK-12)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Hapus Permanen',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi CPMK',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $mkCpmk->id_mk_cpmk)
        ->assertSee('Tindakan ini menghapus CPMK beserta Sub-CPMK dan asesmennya secara permanen dan tidak dapat dibatalkan.')
        ->call('delete');

    expect(MkCpmk::where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->exists())->toBeFalse();
    expect(MkCpmk::withTrashed()->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->exists())->toBeFalse();
    expect(Cpmk::where('kode_cpmk', 'CPMK011')->exists())->toBeFalse();
    expect(Asesmen::where('id_asesmen', $asesmen->id_asesmen)->exists())->toBeFalse();
});

test('deleting assessed CPMK soft deletes CPMK and assessments (KF-CPMK-12)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Hapus Soft',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi CPMK',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    $kuliah = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 88.0,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $mkCpmk->id_mk_cpmk)
        ->assertSee('CPMK ini memiliki asesmen yang sudah bernilai. CPMK akan dipindahkan ke tab Terhapus dan bobotnya tidak dihitung dalam total bobot MK, tetapi nilainya tetap dihitung di rapor mahasiswa. Lanjutkan?')
        ->call('delete');

    // Aktif tidak ada, tapi trashed ada (soft delete)
    expect(MkCpmk::where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->exists())->toBeFalse();
    expect(MkCpmk::withTrashed()->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->exists())->toBeTrue();
    expect(Asesmen::where('id_asesmen', $asesmen->id_asesmen)->exists())->toBeFalse();
    expect(Asesmen::withTrashed()->where('id_asesmen', $asesmen->id_asesmen)->exists())->toBeTrue();
});

test('soft-deleted CPMK preserves code sequence while permanently deleted code can be reused (KF-CPMK-13, KF-CPMK-15)', function () {
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Desc 1',
    ]);
    MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']);
    $cpmk2 = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Desc 2',
    ]);
    $mkCpmk2 = MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK012']);

    // Soft delete CPMK012 pada MK01 -> master cpmk tetap ada sehingga kode tetap terhitung di generateNextKode()
    $mkCpmk2->delete();
    expect(Cpmk::generateNextKode('CPL01'))->toBe('CPMK013');

    // Force delete CPMK012 (dan tidak dipakai MK lain) -> kodenya hilang, sehingga CPMK012 dapat dipakai lagi
    $mkCpmk2->forceDelete();
    $cpmk2->delete();
    expect(Cpmk::generateNextKode('CPL01'))->toBe('CPMK012');
});

test('negative weight input like -1 is cleared automatically on input (live validation)', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test Minus',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->dosenUser);

    // Pada form create
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('asesmens.0.bobot_persentase', '-1')
        ->assertSet('asesmens.0.bobot_persentase', '');

    // Pada form edit
    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
    Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    Livewire::test(Edit::class, ['cpmk' => $mkCpmk->id_mk_cpmk])
        ->set('asesmens.0.bobot_persentase', '-5')
        ->assertSet('asesmens.0.bobot_persentase', '');
});

test('dosen koordinator can access create cpmk form with selected mk query parameter and see that mk', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Mata Kuliah Pertama',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Mata Kuliah Kedua',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL untuk MK 2']);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL02']);

    $this->actingAs($this->dosenUser);

    // Buka URL dengan query ?mk=MK02
    $this->get(route('cpmk.create', ['mk' => 'MK02']))
        ->assertOk()
        ->assertSee('MK02 - Mata Kuliah Kedua')
        ->assertDontSee('MK01 - Mata Kuliah Pertama')
        ->assertSee('CPL02 - CPL untuk MK 2');
});

test('dosen koordinator can reuse existing CPMK filtered by mk_cpl and gets confirmation dialog when editing rumusan across active MKs', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Web',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Pemrograman Mobile',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenLain->id_dosen,
    ]);

    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL01']);

    $cpmkShared = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mampu membangun aplikasi terstruktur',
    ]);
    $mkCpmk1 = MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']);
    Asesmen::create([
        'id_mk_cpmk' => $mkCpmk1->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40,
    ]);

    // CPMK lain yang CPL-nya (CPL02) tidak ada di mk_cpl MK02
    Cpmk::create([
        'kode_cpmk' => 'CPMK021',
        'kode_cpl' => 'CPL02',
        'deskripsi_cpmk' => 'CPMK khusus CPL02',
    ]);
    MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK021']);

    // Koordinator MK02 hanya melihat CPMK011 (CPL01) di daftar existing, tidak melihat CPMK021 (CPL02)
    $this->actingAs($this->dosenLainUser);

    Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('mode', 'existing')
        ->assertSee('CPMK011 (CPL01)')
        ->assertDontSee('CPMK021');

    // Jika dicoba simpan paksa CPMK021 lewat mode existing, ditolak server saat simpan
    Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('mode', 'existing')
        ->set('selectedExistingCpmk', 'CPMK021')
        ->set('asesmens', [['teknik_penilaian' => 'uts', 'bobot_persentase' => 60]])
        ->call('save')
        ->assertSee('CPL milik CPMK ini belum terdaftar pada mata kuliah ini');

    // Pakai CPMK011 yang sudah ada ke MK02 dengan bobot berbeda (60%)
    Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('mode', 'existing')
        ->set('selectedExistingCpmk', 'CPMK011')
        ->set('asesmens', [
            ['teknik_penilaian' => 'uts', 'bobot_persentase' => 60],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK02']));

    $mkCpmk2 = MkCpmk::where('kode_mk', 'MK02')->where('kode_cpmk', 'CPMK011')->first();
    expect($mkCpmk2)->not->toBeNull();
    expect($mkCpmk1->fresh()->totalBobot())->toBe(40.0);
    expect($mkCpmk2->totalBobot())->toBe(60.0);

    // Edit CPMK pada MK02 TIDAK lagi menampilkan kotak info R10
    $this->get(route('cpmk.edit', $mkCpmk2->id_mk_cpmk))
        ->assertOk()
        ->assertDontSee('CPMK Lintas Mata Kuliah');

    // Mengubah rumusan memunculkan dialog konfirmasi berisi daftar MK lain yang terpengaruh (Ya/Batal)
    $editComponent = Livewire::test(Edit::class, ['cpmk' => $mkCpmk2->id_mk_cpmk])
        ->set('deskripsi_cpmk', 'Rumusan baru lintas MK')
        ->call('save')
        ->assertSet('confirmingRumusanChange', true)
        ->assertSee('Konfirmasi Perubahan Rumusan CPMK')
        ->assertSee('MK01 - Pemrograman Web');

    // Batal tidak menyimpan perubahan
    $editComponent->call('cancelRumusanPrompt')
        ->assertSet('confirmingRumusanChange', false);
    expect($cpmkShared->fresh()->deskripsi_cpmk)->toBe('Mampu membangun aplikasi terstruktur');

    // Konfirmasi Ya menyimpan perubahan rumusan
    $editComponent->call('save')
        ->assertSet('confirmingRumusanChange', true)
        ->call('confirmRumusanChange')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK02']));
    expect($cpmkShared->fresh()->deskripsi_cpmk)->toBe('Rumusan baru lintas MK');

    // Jika hanya bobot yang diubah tanpa mengubah rumusan, tidak ada dialog rumusan
    Livewire::test(Edit::class, ['cpmk' => $mkCpmk2->id_mk_cpmk])
        ->set('asesmens.0.bobot_persentase', 50)
        ->call('save')
        ->assertSet('confirmingRumusanChange', false)
        ->assertHasNoErrors()
        ->assertRedirect(route('cpmk.index', ['mk' => 'MK02']));

    // Hapus CPMK011 dari MK02 (tanpa nilai) tidak menghapus CPMK011 di MK01 maupun master CPMK
    Livewire::test(Index::class, ['selectedMk' => 'MK02'])
        ->call('confirmDelete', $mkCpmk2->id_mk_cpmk)
        ->call('delete');

    expect(MkCpmk::where('kode_mk', 'MK02')->where('kode_cpmk', 'CPMK011')->exists())->toBeFalse();
    expect(MkCpmk::where('kode_mk', 'MK01')->where('kode_cpmk', 'CPMK011')->exists())->toBeTrue();
    expect(Cpmk::where('kode_cpmk', 'CPMK011')->exists())->toBeTrue();
});

test('hapus CPMK bernilai di satu MK tidak mengubah MK lain', function () {
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Web',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Pemrograman Mobile',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenLain->id_dosen,
    ]);
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Lintas MK',
    ]);

    $mkCpmk1 = MkCpmk::create(['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']);
    $asesmen1 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk1->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40,
    ]);
    $sub1 = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk1->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator MK01',
    ]);
    $kuliah1 = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen1->id_asesmen,
        'id_kuliah' => $kuliah1->id_kuliah,
        'nilai_angka' => 85.0,
    ]);

    $mkCpmk2 = MkCpmk::create(['kode_mk' => 'MK02', 'kode_cpmk' => 'CPMK011']);
    $asesmen2 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk2->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 60,
    ]);
    $sub2 = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk2->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Indikator MK02',
    ]);
    $kuliah2 = Kuliah::factory()->create();
    $nilai2 = NilaiAsesmen::create([
        'id_asesmen' => $asesmen2->id_asesmen,
        'id_kuliah' => $kuliah2->id_kuliah,
        'nilai_angka' => 92.0,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $mkCpmk1->id_mk_cpmk)
        ->call('delete');

    // MK01 ter-soft delete beserta asesmen dan sub-CPMK-nya
    expect(MkCpmk::find($mkCpmk1->id_mk_cpmk))->toBeNull();
    expect(MkCpmk::withTrashed()->find($mkCpmk1->id_mk_cpmk)?->trashed())->toBeTrue();
    expect(Asesmen::withTrashed()->find($asesmen1->id_asesmen)?->trashed())->toBeTrue();
    expect(SubCpmk::withTrashed()->find($sub1->id_sub_cpmk)?->trashed())->toBeTrue();

    // Master CPMK dan seluruh data pada MK02 tetap aktif tidak berubah
    expect(Cpmk::find('CPMK011'))->not->toBeNull();
    expect(MkCpmk::find($mkCpmk2->id_mk_cpmk))->not->toBeNull();
    expect(Asesmen::find($asesmen2->id_asesmen))->not->toBeNull();
    expect(SubCpmk::find($sub2->id_sub_cpmk))->not->toBeNull();
    expect((float) NilaiAsesmen::find($nilai2->id_nilai)?->nilai_angka)->toBe(92.0);
});
