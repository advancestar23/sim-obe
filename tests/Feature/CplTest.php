<?php

use App\Livewire\Cpl\Create;
use App\Livewire\Cpl\Edit;
use App\Livewire\Cpl\Index;
use App\Models\Cpl;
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

test('guest cannot access kelola cpl pages (KF-CPL-11)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Contoh deskripsi CPL',
    ]);

    $this->get(route('cpl.index'))->assertRedirect(route('login'));
    $this->get(route('cpl.create'))->assertRedirect(route('login'));
    $this->get(route('cpl.edit', $cpl->kode_cpl))->assertRedirect(route('login'));
});

test('non-admin user cannot access kelola cpl pages (KF-CPL-11)', function () {
    $dosen = Pengguna::factory()->dosen()->create();
    $mahasiswa = Pengguna::factory()->mahasiswa()->create();
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Contoh deskripsi CPL',
    ]);

    // Dosen
    $this->actingAs($dosen);
    $this->get(route('cpl.index'))->assertForbidden();
    $this->get(route('cpl.create'))->assertForbidden();
    $this->get(route('cpl.edit', $cpl->kode_cpl))->assertForbidden();

    // Mahasiswa
    $this->actingAs($mahasiswa);
    $this->get(route('cpl.index'))->assertForbidden();
    $this->get(route('cpl.create'))->assertForbidden();
    $this->get(route('cpl.edit', $cpl->kode_cpl))->assertForbidden();
});

test('admin can view list of CPL (KF-CPL-01, KF-CPL-12)', function () {
    Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Mampu menerapkan pemikiran logis dan kritis',
    ]);
    Cpl::create([
        'kode_cpl' => 'CPL02',
        'deskripsi_cpl' => 'Mampu merancang arsitektur perangkat lunak',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('cpl.index'))
        ->assertOk()
        ->assertSee('Kelola Data CPL')
        ->assertSee('Tambah CPL')
        ->assertSee('CPL01')
        ->assertSee('Mampu menerapkan pemikiran logis dan kritis')
        ->assertSee('CPL02')
        ->assertSee('Mampu merancang arsitektur perangkat lunak');
});

test('search filters CPL by code and description (KF-CPL-12)', function () {
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'Kemampuan logika algoritma']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'Desain arsitektur modern']);

    $this->actingAs($this->admin);

    // Search by code
    Livewire::test(Index::class)
        ->set('search', 'CPL01')
        ->assertSee('Kemampuan logika algoritma')
        ->assertDontSee('Desain arsitektur modern');

    // Search by description
    Livewire::test(Index::class)
        ->set('search', 'modern')
        ->assertSee('CPL02')
        ->assertDontSee('Kemampuan logika algoritma');
});

test('table sorting works for code and description (KF-CPL-12)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSet('sortField', 'kode_cpl')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'deskripsi_cpl')
        ->assertSet('sortField', 'deskripsi_cpl')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'deskripsi_cpl')
        ->assertSet('sortDirection', 'desc');
});

test('admin can view create form without code input field (KF-CPL-02, KF-CPL-13)', function () {
    $this->actingAs($this->admin);

    $this->get(route('cpl.create'))
        ->assertOk()
        ->assertSee('Tambah Capaian Pembelajaran Lulusan (CPL)')
        ->assertSee('Formulir Tambah CPL')
        ->assertSee('Rumusan CPL')
        ->assertSee('Kembali ke Daftar CPL');
});

test('validation on create rejects empty description (KF-CPL-03)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('deskripsi_cpl', '')
        ->call('save')
        ->assertHasErrors(['deskripsi_cpl' => 'required'])
        ->assertSee('Data tidak boleh kosong');

    expect(Cpl::count())->toBe(0);
});

test('admin can create CPL and it auto-generates CPL01 for empty table (KF-CPL-04, KF-CPL-15)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('deskripsi_cpl', 'Rumusan CPL pertama')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpl.index'));

    expect(Cpl::where('kode_cpl', 'CPL01')->exists())->toBeTrue();
    expect(Cpl::first()->deskripsi_cpl)->toBe('Rumusan CPL pertama');
});

test('sequential CPL code generation generates consecutive numbers (KF-CPL-15)', function () {
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('deskripsi_cpl', 'CPL 3')
        ->call('save')
        ->assertHasNoErrors();

    expect(Cpl::where('kode_cpl', 'CPL03')->exists())->toBeTrue();
});

test('reusing highest code when highest CPL is deleted (KF-CPL-15)', function () {
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);
    $cpl3 = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'CPL 3']);

    // Hapus CPL03
    $cpl3->delete();

    $this->actingAs($this->admin);

    // Tambah baru -> harus menjadi CPL03 lagi
    Livewire::test(Create::class)
        ->set('deskripsi_cpl', 'CPL Baru Pengganti 3')
        ->call('save')
        ->assertHasNoErrors();

    expect(Cpl::where('kode_cpl', 'CPL03')->exists())->toBeTrue();
});

test('gap is preserved when non-highest CPL is deleted (KF-CPL-15)', function () {
    Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL 1']);
    Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'CPL 2']);
    $cpl3 = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'CPL 3']);
    Cpl::create(['kode_cpl' => 'CPL04', 'deskripsi_cpl' => 'CPL 4']);

    // Hapus CPL03 (bukan tertinggi, karena CPL04 ada)
    $cpl3->delete();

    $this->actingAs($this->admin);

    // Tambah baru -> nomor tertinggi 4 + 1 = CPL05
    Livewire::test(Create::class)
        ->set('deskripsi_cpl', 'CPL 5')
        ->call('save')
        ->assertHasNoErrors();

    expect(Cpl::where('kode_cpl', 'CPL05')->exists())->toBeTrue();
});

test('creation rejected when max limit CPL99 is reached (KF-CPL-15)', function () {
    Cpl::create(['kode_cpl' => 'CPL99', 'deskripsi_cpl' => 'CPL ke-99']);

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('deskripsi_cpl', 'CPL ke-100 ditolak')
        ->call('save')
        ->assertHasErrors(['deskripsi_cpl'])
        ->assertSee('Jumlah CPL sudah mencapai batas kode (CPL99)');

    expect(Cpl::count())->toBe(1);
});

test('admin can view edit form with locked read-only code (KF-CPL-05, KF-CPL-13)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Rumusan awal',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('cpl.edit', $cpl->kode_cpl))
        ->assertOk()
        ->assertSee('Edit Capaian Pembelajaran Lulusan (CPL)')
        ->assertSee('Formulir Perubahan CPL')
        ->assertSee('CPL01')
        ->assertSee('Kode CPL bersifat permanen dan tidak dapat diubah (Read-only)')
        ->assertSee('Terkunci')
        ->assertSee('Rumusan awal');
});

test('validation on edit rejects empty description (KF-CPL-06)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Rumusan awal',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['kode' => $cpl->kode_cpl])
        ->set('deskripsi_cpl', '')
        ->call('save')
        ->assertHasErrors(['deskripsi_cpl' => 'required'])
        ->assertSee('Data tidak boleh kosong');

    expect($cpl->fresh()->deskripsi_cpl)->toBe('Rumusan awal');
});

test('admin can successfully update CPL description (KF-CPL-07)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Rumusan awal',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['kode' => $cpl->kode_cpl])
        ->set('deskripsi_cpl', 'Rumusan setelah diperbarui')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('cpl.index'));

    expect($cpl->fresh()->deskripsi_cpl)->toBe('Rumusan setelah diperbarui');
    expect($cpl->fresh()->kode_cpl)->toBe('CPL01');
});

test('admin can delete CPL permanently when not in use (KF-CPL-08, KF-CPL-10)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Rumusan CPL yang akan dihapus',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $cpl->kode_cpl)
        ->assertSet('confirmingDeletion', true)
        ->assertSet('deleteKodeCpl', 'CPL01')
        ->call('delete')
        ->assertSet('confirmingDeletion', false);

    expect(Cpl::where('kode_cpl', 'CPL01')->exists())->toBeFalse();
});

test('cpl deletion rejected with alert when referenced by mk_cpl or cpmk (KF-CPL-09)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'CPL yang dipakai',
    ]);

    // Simulasikan tabel mk_cpl sementara untuk pengujian
    Schema::create('mk_cpl', function ($table) {
        $table->increments('id_mk_cpl');
        $table->string('kode_mk', 15);
        $table->string('kode_cpl', 15);
    });

    DB::table('mk_cpl')->insert([
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $cpl->kode_cpl)
        ->call('delete')
        ->assertSee('CPL tidak dapat dihapus karena masih dipakai pada Mata Kuliah atau CPMK.');

    expect(Cpl::where('kode_cpl', 'CPL01')->exists())->toBeTrue();

    // Bersihkan tabel mock
    Schema::dropIfExists('mk_cpl');
});

test('cpl deletion rejected when referenced by soft-deleted cpmk (KF-CPL-09)', function () {
    $cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'CPL yang dirujuk CPMK terhapus',
    ]);

    // Simulasikan tabel cpmk sementara untuk pengujian
    Schema::create('cpmk', function ($table) {
        $table->string('kode_cpmk', 15)->primary();
        $table->string('kode_mk', 15);
        $table->string('kode_cpl', 15);
        $table->text('deskripsi_cpmk');
        $table->timestamp('deleted_at')->nullable();
    });

    // Masukkan baris CPMK yang berstatus soft-delete (deleted_at terisi)
    DB::table('cpmk')->insert([
        'kode_cpmk' => 'CPMK01',
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Deskripsi CPMK yang sudah dihapus',
        'deleted_at' => now(),
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $cpl->kode_cpl)
        ->call('delete')
        ->assertSee('CPL tidak dapat dihapus karena masih dipakai pada Mata Kuliah atau CPMK.');

    expect(Cpl::where('kode_cpl', 'CPL01')->exists())->toBeTrue();

    // Bersihkan tabel mock
    Schema::dropIfExists('cpmk');
});
