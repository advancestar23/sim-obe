<?php

use App\Livewire\MataKuliah\Create;
use App\Livewire\MataKuliah\Edit;
use App\Livewire\MataKuliah\Index;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use App\Models\MkCpmk;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Pengguna::factory()->admin()->create([
        'username' => 'admin@sim-obe.ac.id',
    ]);
});

test('guest cannot access kelola mata kuliah pages (KF-MK-12)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Web',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->get(route('matakuliah.index'))->assertRedirect(route('login'));
    $this->get(route('matakuliah.create'))->assertRedirect(route('login'));
    $this->get(route('matakuliah.edit', $mk->kode_mk))->assertRedirect(route('login'));
});

test('non-admin user cannot access kelola mata kuliah pages (KF-MK-12)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    $mhsUser = Pengguna::factory()->mahasiswa()->create();
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Web',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    // Dosen
    $this->actingAs($dosenUser);
    $this->get(route('matakuliah.index'))->assertForbidden();
    $this->get(route('matakuliah.create'))->assertForbidden();
    $this->get(route('matakuliah.edit', $mk->kode_mk))->assertForbidden();

    // Mahasiswa
    $this->actingAs($mhsUser);
    $this->get(route('matakuliah.index'))->assertForbidden();
    $this->get(route('matakuliah.create'))->assertForbidden();
    $this->get(route('matakuliah.edit', $mk->kode_mk))->assertForbidden();
});

test('admin can view list of mata kuliah (KF-MK-01, KF-MK-13)', function () {
    $dosen = Dosen::factory()->create(['nama_dosen' => 'Dr. Rian Hidayat, M.T.']);
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Dasar-Dasar Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->actingAs($this->admin);

    $this->get(route('matakuliah.index'))
        ->assertOk()
        ->assertSee('Kelola Data Mata Kuliah')
        ->assertSee('Tambah MK')
        ->assertSee('MK01')
        ->assertSee('Dasar-Dasar Pemrograman')
        ->assertSee('3 SKS')
        ->assertSee('CPL TERKAIT')
        ->assertSee('Dr. Rian Hidayat, M.T.');
});

test('admin can see related CPL badges on the list of mata kuliah', function () {
    $dosen = Dosen::factory()->create();
    $cpl1 = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $cpl2 = Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);

    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Lanjut',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);

    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Mata Kuliah Bebas',
        'sks' => 2,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->actingAs($this->admin);

    $this->get(route('matakuliah.index'))
        ->assertOk()
        ->assertSee('CPL01')
        ->assertSee('CPL02')
        ->assertSee('Belum ada');
});

test('search filters mata kuliah by code and name only (KF-MK-13, P-MK-4)', function () {
    $dosen1 = Dosen::factory()->create(['nama_dosen' => 'Dr. Hendra Wijaya']);
    $dosen2 = Dosen::factory()->create(['nama_dosen' => 'Siti Aminah, M.Cs.']);

    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Sistem Basis Data',
        'sks' => 4,
        'id_dosen_kordinator' => $dosen1->id_dosen,
    ]);
    Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Kecerdasan Buatan',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen2->id_dosen,
    ]);

    $this->actingAs($this->admin);

    // Search by code
    Livewire::test(Index::class)
        ->set('search', 'MK01')
        ->assertSee('Sistem Basis Data')
        ->assertDontSee('Kecerdasan Buatan');

    // Search by name
    Livewire::test(Index::class)
        ->set('search', 'Kecerdasan')
        ->assertSee('MK02')
        ->assertDontSee('Sistem Basis Data');

    // Search by dosen name should not filter (P-MK-4: Kode MK dan Nama MK saja)
    Livewire::test(Index::class)
        ->set('search', 'Hendra')
        ->assertDontSee('Sistem Basis Data');
});

test('table sorting works for code, name, sks, and dosen koordinator (KF-MK-13)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSet('sortField', 'kode_mk')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'nama_mk')
        ->assertSet('sortField', 'nama_mk')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'sks')
        ->assertSet('sortField', 'sks')
        ->call('sortBy', 'dosen_koordinator')
        ->assertSet('sortField', 'dosen_koordinator');
});

test('admin can view create form with all required inputs (KF-MK-02, KF-MK-14)', function () {
    $this->actingAs($this->admin);

    $this->get(route('matakuliah.create'))
        ->assertOk()
        ->assertSee('Tambah Mata Kuliah Baru')
        ->assertSee('Formulir Tambah Mata Kuliah')
        ->assertSee('Nama Mata Kuliah')
        ->assertSee('SKS')
        ->assertSee('CPL Terkait')
        ->assertSee('Pilih Dosen Koordinator')
        ->assertSee('Kembali ke Daftar Mata Kuliah');
});

test('validation on create rejects empty required fields (KF-MK-03)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', '')
        ->set('sks', null)
        ->set('id_dosen_kordinator', '')
        ->call('save')
        ->assertHasErrors(['nama_mk' => 'required', 'sks' => 'required', 'id_dosen_kordinator' => 'required'])
        ->assertSee('Data tidak boleh kosong');

    expect(Matakuliah::count())->toBe(0);
});

test('validation on create rejects invalid SKS outside 1-6 (KF-MK-03, KF-MK-19)', function () {
    $dosen = Dosen::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'Algoritma')
        ->set('sks', 0)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->call('save')
        ->assertHasErrors(['sks'])
        ->assertSee('SKS harus bilangan bulat 1 sampai 6.');

    Livewire::test(Create::class)
        ->set('nama_mk', 'Algoritma')
        ->set('sks', 7)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->call('save')
        ->assertHasErrors(['sks'])
        ->assertSee('SKS harus bilangan bulat 1 sampai 6.');
});

test('validation on create rejects duplicate course name case-insensitively (KF-MK-03, KF-MK-19)', function () {
    $dosen = Dosen::factory()->create();
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Lanjut',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'pemrograman lanjut')
        ->set('sks', 3)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->call('save')
        ->assertHasErrors(['nama_mk'])
        ->assertSee('Nama mata kuliah sudah digunakan.');
});

test('admin can create mata kuliah without CPL and auto-generates MK01 for empty table (KF-MK-04, KF-MK-16)', function () {
    $dosen = Dosen::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'Arsitektur Komputasi Awan')
        ->set('sks', 3)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->set('selected_cpl', [])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('matakuliah.index'));

    expect(Matakuliah::where('kode_mk', 'MK01')->exists())->toBeTrue();
    expect(MkCpl::where('kode_mk', 'MK01')->count())->toBe(0);
});

test('admin can create mata kuliah with CPL mapping (KF-MK-04, KF-MK-17)', function () {
    $dosen = Dosen::factory()->create();
    $cpl1 = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $cpl2 = Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'Sistem Terdistribusi')
        ->set('sks', 4)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->set('selected_cpl', ['CPL01', 'CPL02'])
        ->call('save')
        ->assertHasNoErrors();

    $mk = Matakuliah::first();
    expect($mk->kode_mk)->toBe('MK01');
    expect(MkCpl::where('kode_mk', 'MK01')->pluck('kode_cpl')->toArray())
        ->toEqualCanonicalizing(['CPL01', 'CPL02']);
});

test('sequential MK code generation generates consecutive numbers (KF-MK-16)', function () {
    $dosen = Dosen::factory()->create();
    Matakuliah::create(['kode_mk' => 'MK01', 'nama_mk' => 'MK 1', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);
    Matakuliah::create(['kode_mk' => 'MK02', 'nama_mk' => 'MK 2', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'MK 3')
        ->set('sks', 2)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->call('save')
        ->assertHasNoErrors();

    expect(Matakuliah::where('kode_mk', 'MK03')->exists())->toBeTrue();
});

test('reusing highest code when highest MK is deleted (KF-MK-16)', function () {
    $dosen = Dosen::factory()->create();
    Matakuliah::create(['kode_mk' => 'MK01', 'nama_mk' => 'MK 1', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);
    Matakuliah::create(['kode_mk' => 'MK02', 'nama_mk' => 'MK 2', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);
    $mk3 = Matakuliah::create(['kode_mk' => 'MK03', 'nama_mk' => 'MK 3', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);

    $mk3->delete();

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'MK 3 Baru')
        ->set('sks', 2)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->call('save')
        ->assertHasNoErrors();

    expect(Matakuliah::where('kode_mk', 'MK03')->exists())->toBeTrue();
});

test('gap is preserved when non-highest MK is deleted (KF-MK-16)', function () {
    $dosen = Dosen::factory()->create();
    Matakuliah::create(['kode_mk' => 'MK01', 'nama_mk' => 'MK 1', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);
    $mk2 = Matakuliah::create(['kode_mk' => 'MK02', 'nama_mk' => 'MK 2', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);
    Matakuliah::create(['kode_mk' => 'MK03', 'nama_mk' => 'MK 3', 'sks' => 2, 'id_dosen_kordinator' => $dosen->id_dosen]);

    $mk2->delete();

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'MK 4')
        ->set('sks', 2)
        ->set('id_dosen_kordinator', $dosen->id_dosen)
        ->call('save')
        ->assertHasNoErrors();

    expect(Matakuliah::where('kode_mk', 'MK04')->exists())->toBeTrue();
});

test('inactive dosen can be selected as dosen koordinator (KF-MK-18)', function () {
    $inactivePengguna = Pengguna::factory()->dosen()->create(['is_active' => false]);
    $inactiveDosen = Dosen::factory()->create([
        'id_pengguna' => $inactivePengguna->id_pengguna,
        'nama_dosen' => 'Dr. Nonaktif',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mk', 'MK Dosen Nonaktif')
        ->set('sks', 3)
        ->set('id_dosen_kordinator', $inactiveDosen->id_dosen)
        ->call('save')
        ->assertHasNoErrors();

    expect(Matakuliah::where('nama_mk', 'MK Dosen Nonaktif')->first()->id_dosen_kordinator)
        ->toBe($inactiveDosen->id_dosen);
});

test('admin can view edit form with locked read-only code (KF-MK-05, KF-MK-14)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Pemrograman Lanjut',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    $this->actingAs($this->admin);

    $this->get(route('matakuliah.edit', $mk->kode_mk))
        ->assertOk()
        ->assertSee('Edit Data Mata Kuliah')
        ->assertSee('Formulir Perubahan Mata Kuliah')
        ->assertSee('MK01')
        ->assertSee('Terkunci (Kode MK permanen sistem)')
        ->assertSee('Pemrograman Lanjut');
});

test('admin can successfully update mata kuliah and sync CPLs (KF-MK-07)', function () {
    $dosen1 = Dosen::factory()->create();
    $dosen2 = Dosen::factory()->create();
    $cpl1 = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $cpl2 = Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);
    $cpl3 = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'CPL 3']);

    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Nama Lama',
        'sks' => 2,
        'id_dosen_kordinator' => $dosen1->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL02']);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['kode' => $mk->kode_mk])
        ->set('nama_mk', 'Nama Baru')
        ->set('sks', 4)
        ->set('id_dosen_kordinator', $dosen2->id_dosen)
        ->set('selected_cpl', ['CPL02', 'CPL03']) // cabut CPL01, tambah CPL03
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('matakuliah.index'));

    $freshMk = $mk->fresh();
    expect($freshMk->nama_mk)->toBe('Nama Baru');
    expect($freshMk->sks)->toBe(4);
    expect($freshMk->id_dosen_kordinator)->toBe($dosen2->id_dosen);
    expect(MkCpl::where('kode_mk', 'MK01')->pluck('kode_cpl')->toArray())
        ->toEqualCanonicalizing(['CPL02', 'CPL03']);
});

test('revocation of CPL is rejected if still used by CPMK on this MK (KF-MK-08)', function () {
    $dosen = Dosen::factory()->create();
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Test CPMK',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);

    $this->actingAs($this->admin);

    // Mencoba mencabut CPL01
    Livewire::test(Edit::class, ['kode' => $mk->kode_mk])
        ->set('selected_cpl', [])
        ->call('save')
        ->assertHasErrors(['selected_cpl'])
        ->assertSee('CPL tidak dapat dicabut karena masih digunakan oleh CPMK aktif pada MK ini.');

    expect(MkCpl::where('kode_mk', 'MK01')->count())->toBe(1);
});

test('admin can delete mata kuliah permanently along with its mk_cpl rows when not in use (KF-MK-09, KF-MK-11)', function () {
    $dosen = Dosen::factory()->create();
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Dihapus',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $mk->kode_mk)
        ->assertSet('confirmingDeletion', true)
        ->call('delete')
        ->assertSet('confirmingDeletion', false);

    expect(Matakuliah::where('kode_mk', 'MK01')->exists())->toBeFalse();
    expect(MkCpl::where('kode_mk', 'MK01')->exists())->toBeFalse();
});

test('deletion of mata kuliah is rejected when referenced by kelas or cpmk (KF-MK-10)', function () {
    $dosen = Dosen::factory()->create();
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Terhubung Kelas',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    // Relasi kelas resmi
    Kelas::create([
        'kode_mk' => 'MK01',
        'id_dosen' => $dosen->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'R1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $mk->kode_mk)
        ->call('delete')
        ->assertSee('MK tidak dapat dihapus karena masih memiliki kelas atau CPMK.');

    expect(Matakuliah::where('kode_mk', 'MK01')->exists())->toBeTrue();
});

test('hapus MK dengan mk_cpmk aktif dan soft delete ditolak', function () {
    $dosen = Dosen::factory()->create();
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Terhubung CPMK',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);

    $this->actingAs($this->admin);

    // Ditolak saat mk_cpmk aktif
    Livewire::test(Index::class)
        ->call('confirmDelete', $mk->kode_mk)
        ->call('delete')
        ->assertSee('MK tidak dapat dihapus karena masih memiliki kelas atau CPMK.');

    expect(Matakuliah::where('kode_mk', 'MK01')->exists())->toBeTrue();

    // Soft delete mk_cpmk -> hapus MK tetap ditolak
    $mkCpmk->delete();

    Livewire::test(Index::class)
        ->call('confirmDelete', $mk->kode_mk)
        ->call('delete')
        ->assertSee('MK tidak dapat dihapus karena masih memiliki kelas atau CPMK.');

    expect(Matakuliah::where('kode_mk', 'MK01')->exists())->toBeTrue();
});

test('cabut CPL saat CPMK terhapus berhasil', function () {
    $dosen = Dosen::factory()->create();
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Cabut CPL',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);
    Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK 1',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);

    // Soft delete CPMK pada MK01
    $mkCpmk->delete();

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['kode' => $mk->kode_mk])
        ->set('selected_cpl', [])
        ->call('save')
        ->assertHasNoErrors();

    expect(MkCpl::where('kode_mk', 'MK01')->where('kode_cpl', 'CPL01')->exists())->toBeFalse();
});

test('dosen with assigned mata kuliah has riwayat tugas and cannot be deleted permanently (integration check)', function () {
    $dosen = Dosen::factory()->create();
    Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Uji Riwayat Dosen',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);

    expect($dosen->hasRiwayatTugas())->toBeTrue();
});

test('cpl referenced by mk_cpl cannot be deleted (integration check)', function () {
    $dosen = Dosen::factory()->create();
    $cpl = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'MK Uji CPL',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK01', 'kode_cpl' => 'CPL01']);

    expect($cpl->isDipakai())->toBeTrue();
});
