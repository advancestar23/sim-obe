<?php

use App\Livewire\Kelas\Create;
use App\Livewire\Kelas\Edit;
use App\Livewire\Kelas\Index;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Matakuliah;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Admin user
    $this->adminUser = Pengguna::factory()->admin()->create([
        'username' => 'admin@sim-obe.ac.id',
    ]);

    // Dosen Koordinator
    $this->userKoordinator = Pengguna::factory()->dosen()->create();
    $this->dosenKoordinator = Dosen::factory()->create([
        'id_pengguna' => $this->userKoordinator->id_pengguna,
        'nama_dosen' => 'Dr. Koordinator, M.Kom',
    ]);

    // Dosen Pengampu 1
    $this->userDosen1 = Pengguna::factory()->dosen()->create();
    $this->dosen1 = Dosen::factory()->create([
        'id_pengguna' => $this->userDosen1->id_pengguna,
        'nama_dosen' => 'Budi Santoso, M.Kom',
        'nip' => '198001012005011001',
    ]);

    // Dosen Pengampu 2
    $this->userDosen2 = Pengguna::factory()->dosen()->create();
    $this->dosen2 = Dosen::factory()->create([
        'id_pengguna' => $this->userDosen2->id_pengguna,
        'nama_dosen' => 'Siti Aminah, M.T',
        'nip' => '198502022010012002',
    ]);

    // Mata Kuliah 1
    $this->mk1 = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Algoritma & Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenKoordinator->id_dosen,
    ]);

    // Mata Kuliah 2
    $this->mk2 = Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Basis Data',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenKoordinator->id_dosen,
    ]);
});

test('guest cannot access kelas pages and is redirected to login (KF-KLS-11)', function () {
    $this->get(route('kelas.index'))->assertRedirect(route('login'));
    $this->get(route('kelas.create', ['mk' => 'MK01']))->assertRedirect(route('login'));

    $kelas = Kelas::factory()->create(['kode_mk' => $this->mk1->kode_mk, 'id_dosen' => $this->dosen1->id_dosen]);
    $this->get(route('kelas.edit', $kelas->id_kelas))->assertRedirect(route('login'));
});

test('dosen and mahasiswa cannot access kelas pages (KF-KLS-11)', function () {
    $this->actingAs($this->userKoordinator);
    $this->get(route('kelas.index'))->assertForbidden();
    $this->get(route('kelas.create', ['mk' => 'MK01']))->assertForbidden();

    $mhsUser = Pengguna::factory()->mahasiswa()->create();
    $this->actingAs($mhsUser);
    $this->get(route('kelas.index'))->assertForbidden();
    $this->get(route('kelas.create', ['mk' => 'MK01']))->assertForbidden();
});

test('admin can access index page and first MK is auto-selected like in CPMK (KF-KLS-01, KF-KLS-12)', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Index::class)
        ->assertSet('selectedMk', 'MK01')
        ->assertSee('Koordinator: Dr. Koordinator, M.Kom')
        ->assertDontSee('Algoritma & Pemrograman (3 SKS)'); // Dropdown tidak menampilkan SKS
});

test('admin sees empty state when selecting empty option on MK dropdown (KF-KLS-01)', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Index::class)
        ->set('selectedMk', '')
        ->assertSee('Pilih mata kuliah terlebih dahulu')
        ->assertSeeHtml('disabled');
});

test('dropdown options display kode_mk and nama_mk without SKS', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Index::class)
        ->assertSeeHtml('<option value="MK01">')
        ->assertSee('MK01 - Algoritma & Pemrograman')
        ->assertDontSee('MK01 - Algoritma & Pemrograman (3 SKS)');
});

test('selecting MK displays its classes and shows koordinator badge (KF-KLS-01, KF-KLS-12)', function () {
    $this->actingAs($this->adminUser);

    $kelasA = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab Kom A',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:30:00',
    ]);

    $kelasB = Kelas::create([
        'kode_mk' => $this->mk2->kode_mk,
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'Kelas B',
        'ruangan' => 'Lab Kom B',
        'hari' => 'Selasa',
        'jam_mulai' => '2000-01-01 13:00:00',
        'jam_selesai' => '2000-01-01 15:30:00',
    ]);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->assertSet('selectedMk', 'MK01')
        ->assertSee('Koordinator: Dr. Koordinator, M.Kom')
        ->assertSee('Kelas A')
        ->assertSee('Lab Kom A')
        ->assertSee('08:00 - 10:30 WIB')
        ->assertDontSee('Kelas B');
});

test('table displays only lecturer name without NIP in dosen pengampu column', function () {
    $this->actingAs($this->adminUser);

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab Kom A',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:30:00',
    ]);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->assertSee('Budi Santoso, M.Kom')
        ->assertDontSee('198001012005011001');
});

test('search filters classes by nama kelas, dosen, or ruangan (KF-KLS-12)', function () {
    $this->actingAs($this->adminUser);

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas Alpha',
        'ruangan' => 'Lab Kom A',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'Kelas Beta',
        'ruangan' => 'Ruang Teori 1',
        'hari' => 'Rabu',
        'jam_mulai' => '2000-01-01 10:00:00',
        'jam_selesai' => '2000-01-01 12:00:00',
    ]);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->set('search', 'Alpha')
        ->assertSee('Kelas Alpha')
        ->assertDontSee('Kelas Beta')
        ->set('search', 'Siti Aminah')
        ->assertSee('Kelas Beta')
        ->assertDontSee('Kelas Alpha')
        ->set('search', 'Teori')
        ->assertSee('Kelas Beta')
        ->assertDontSee('Kelas Alpha');
});

test('sorting orders classes properly (KF-KLS-12)', function () {
    $this->actingAs($this->adminUser);

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas B',
        'ruangan' => 'Ruang 2',
        'hari' => 'Kamis',
        'jam_mulai' => '2000-01-01 13:00:00',
        'jam_selesai' => '2000-01-01 15:00:00',
    ]);

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Ruang 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('sortBy', 'nama_kls')
        ->assertSet('sortDirection', 'desc')
        ->call('sortBy', 'hari')
        ->assertSet('sortField', 'hari')
        ->call('sortBy', 'jam_kuliah')
        ->assertSet('sortField', 'jam_kuliah');
});

test('admin can access create page with MK locked (KF-KLS-02, KF-KLS-13)', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->assertSee('Mata Kuliah: MK01 - Algoritma & Pemrograman')
        ->assertSee('Formulir Buka Kelas Baru');
});

test('create validation: required fields reject empty input with "Data tidak boleh kosong" (KF-KLS-03)', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('nama_kls', '')
        ->set('id_dosen', null)
        ->set('hari', '')
        ->set('jam_mulai', '')
        ->set('jam_selesai', '')
        ->call('save')
        ->assertHasErrors([
            'nama_kls' => 'required',
            'id_dosen' => 'required',
            'hari' => 'required',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
        ])
        ->assertSee('Data tidak boleh kosong');
});

test('create validation: nama_kls and ruangan max 15 characters (KF-KLS-15)', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('nama_kls', 'Kelas Sangat Panjang Melebihi 15')
        ->set('ruangan', 'Ruangan Sangat Panjang Sekali')
        ->set('id_dosen', $this->dosen1->id_dosen)
        ->set('hari', 'Senin')
        ->set('jam_mulai', '08:00')
        ->set('jam_selesai', '10:00')
        ->call('save')
        ->assertHasErrors(['nama_kls', 'ruangan'])
        ->assertSee('Maksimal 15 karakter.');
});

test('create validation: jam selesai must be greater than jam mulai (KF-KLS-15)', function () {
    $this->actingAs($this->adminUser);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('nama_kls', 'Kelas A')
        ->set('id_dosen', $this->dosen1->id_dosen)
        ->set('hari', 'Senin')
        ->set('jam_mulai', '10:00')
        ->set('jam_selesai', '08:00')
        ->call('save')
        ->assertHasErrors(['jam_selesai'])
        ->assertSee('Jam selesai harus lebih besar dari jam mulai.');

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('nama_kls', 'Kelas A')
        ->set('id_dosen', $this->dosen1->id_dosen)
        ->set('hari', 'Senin')
        ->set('jam_mulai', '08:00')
        ->set('jam_selesai', '08:00')
        ->call('save')
        ->assertHasErrors(['jam_selesai'])
        ->assertSee('Jam selesai harus lebih besar dari jam mulai.');
});

test('create validation: nama_kls must be unique per MK (KF-KLS-15)', function () {
    $this->actingAs($this->adminUser);

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab Kom A',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    // Nama sama pada MK yang sama (case-insensitive & trim) ditolak
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('nama_kls', '  kelas a  ')
        ->set('id_dosen', $this->dosen2->id_dosen)
        ->set('hari', 'Selasa')
        ->set('jam_mulai', '08:00')
        ->set('jam_selesai', '10:00')
        ->call('save')
        ->assertHasErrors(['nama_kls'])
        ->assertSee('Nama kelas sudah digunakan pada mata kuliah ini.');

    // Nama sama pada MK berbeda diizinkan
    Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('nama_kls', 'Kelas A')
        ->set('id_dosen', $this->dosen2->id_dosen)
        ->set('hari', 'Selasa')
        ->set('jam_mulai', '08:00')
        ->set('jam_selesai', '10:00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('kelas.index', ['mk' => 'MK02']));

    $this->assertDatabaseHas('kelas', [
        'kode_mk' => 'MK02',
        'nama_kls' => 'Kelas A',
    ]);
});

test('create validation: bentrok jadwal dosen rejects overlapping schedule on same day (KF-KLS-16)', function () {
    $this->actingAs($this->adminUser);

    // Dosen 1 mengampu Senin 08:00 - 10:00 di MK01
    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    // Dosen 1 ditambah pada Senin 09:00 - 11:00 (beririsan) ditolak
    Livewire::test(Create::class, ['kode_mk' => 'MK02'])
        ->set('nama_kls', 'Kelas B')
        ->set('id_dosen', $this->dosen1->id_dosen)
        ->set('hari', 'Senin')
        ->set('jam_mulai', '09:00')
        ->set('jam_selesai', '11:00')
        ->call('save')
        ->assertHasErrors(['id_dosen'])
        ->assertSee('Dosen sudah mengampu kelas lain pada hari dan jam yang beririsan.');
});

test('create validation: contiguous schedule does not conflict (KF-KLS-16)', function () {
    $this->actingAs($this->adminUser);

    // Dosen 1 mengampu Senin 08:00 - 10:00
    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    // Dosen 1 ditambah pada Senin 10:00 - 12:00 (berurutan langsung) diterima
    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->set('nama_kls', 'Kelas B')
        ->set('id_dosen', $this->dosen1->id_dosen)
        ->set('hari', 'Senin')
        ->set('jam_mulai', '10:00')
        ->set('jam_selesai', '12:00')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('kelas.index', ['mk' => 'MK01']));

    $this->assertDatabaseHas('kelas', [
        'kode_mk' => 'MK01',
        'nama_kls' => 'Kelas B',
    ]);
});

test('inactive lecturer can still be selected as class lecturer (KF-KLS-17)', function () {
    $this->actingAs($this->adminUser);

    $userNonaktif = Pengguna::factory()->dosen()->create(['is_active' => false]);
    $dosenNonaktif = Dosen::factory()->create([
        'id_pengguna' => $userNonaktif->id_pengguna,
        'nama_dosen' => 'Dosen Nonaktif, M.Kom',
    ]);

    Livewire::test(Create::class, ['kode_mk' => 'MK01'])
        ->assertSee('Dosen Nonaktif, M.Kom - NIP.')
        ->assertSee('(Nonaktif)')
        ->set('nama_kls', 'Kelas C')
        ->set('id_dosen', $dosenNonaktif->id_dosen)
        ->set('hari', 'Rabu')
        ->set('jam_mulai', '08:00')
        ->set('jam_selesai', '10:00')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('kelas', [
        'kode_mk' => 'MK01',
        'nama_kls' => 'Kelas C',
        'id_dosen' => $dosenNonaktif->id_dosen,
    ]);
});

test('admin can access edit page with prefilled data and locked MK (KF-KLS-05, KF-KLS-13)', function () {
    $this->actingAs($this->adminUser);

    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:30:00',
    ]);

    Livewire::test(Edit::class, ['id' => $kelas->id_kelas])
        ->assertSet('nama_kls', 'Kelas A')
        ->assertSet('id_dosen', $this->dosen1->id_dosen)
        ->assertSet('ruangan', 'Lab 1')
        ->assertSet('hari', 'Senin')
        ->assertSet('jam_mulai', '08:00')
        ->assertSet('jam_selesai', '10:30')
        ->assertSee('Mata Kuliah Induk: MK01 - Algoritma & Pemrograman');
});

test('edit validation: unique name and bentrok schedule excludes current class (KF-KLS-06)', function () {
    $this->actingAs($this->adminUser);

    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    // Simpan tanpa mengubah nama/jadwal tidak memicu bentrok atau duplikasi nama
    Livewire::test(Edit::class, ['id' => $kelas->id_kelas])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('kelas.index', ['mk' => 'MK01']));
});

test('successful edit updates class data and allows changing lecturer (KF-KLS-07)', function () {
    $this->actingAs($this->adminUser);

    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    Livewire::test(Edit::class, ['id' => $kelas->id_kelas])
        ->set('id_dosen', $this->dosen2->id_dosen)
        ->set('nama_kls', 'Kelas A1')
        ->set('ruangan', 'Lab 2')
        ->set('hari', 'Selasa')
        ->set('jam_mulai', '13:00')
        ->set('jam_selesai', '15:30')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('kelas.index', ['mk' => 'MK01']));

    $this->assertDatabaseHas('kelas', [
        'id_kelas' => $kelas->id_kelas,
        'kode_mk' => 'MK01',
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'Kelas A1',
        'ruangan' => 'Lab 2',
        'hari' => 'Selasa',
    ]);
});

test('delete confirmation modal shows class details (KF-KLS-08, KF-KLS-14)', function () {
    $this->actingAs($this->adminUser);

    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $kelas->id_kelas)
        ->assertSet('confirmingDelete', true)
        ->assertSee('Konfirmasi Hapus Kelas')
        ->assertSee('Apakah Anda yakin ingin menghapus data kelas')
        ->assertSeeHtml('<strong>Kelas A</strong>')
        ->assertSee('Senin, 08:00 - 10:00 WIB (Lab 1)')
        ->call('cancelDelete')
        ->assertSet('confirmingDelete', false);
});

test('delete class without KRS deletes record permanently (KF-KLS-10)', function () {
    $this->actingAs($this->adminUser);

    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    Livewire::test(Index::class, ['selectedMk' => 'MK01'])
        ->call('confirmDelete', $kelas->id_kelas)
        ->call('delete')
        ->assertSet('confirmingDelete', false);

    $this->assertDatabaseMissing('kelas', [
        'id_kelas' => $kelas->id_kelas,
    ]);
});

test('delete class with KRS data is rejected with alert (KF-KLS-09)', function () {
    $this->actingAs($this->adminUser);

    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    // Buat tabel simulasi kuliah
    Schema::create('kuliah', function ($table) {
        $table->increments('id_kuliah');
        $table->unsignedInteger('id_kelas');
        $table->unsignedInteger('id_mhs')->default(1);
        $table->string('semester', 15)->default('Ganjil');
        $table->string('status_krs', 15)->default('approved');
    });

    try {
        DB::table('kuliah')->insert([
            'id_kelas' => $kelas->id_kelas,
            'id_mhs' => 1,
            'semester' => 'Ganjil',
            'status_krs' => 'approved',
        ]);

        Livewire::test(Index::class, ['selectedMk' => 'MK01'])
            ->call('confirmDelete', $kelas->id_kelas)
            ->call('delete')
            ->assertSee('Kelas tidak dapat dihapus karena sudah memiliki data KRS.');

        // Baris kelas tetap ada
        $this->assertDatabaseHas('kelas', [
            'id_kelas' => $kelas->id_kelas,
        ]);
    } finally {
        Schema::dropIfExists('kuliah');
    }
});

test('integration: dosen with class cannot be permanently deleted (Fitur 02)', function () {
    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    expect($this->dosen1->hasRiwayatTugas())->toBeTrue()
        ->and($this->dosen1->getRiwayatTugasText())->toContain('Pengampu 1 Kelas');
});

test('integration: matakuliah with class cannot be deleted (Fitur 05)', function () {
    $kelas = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    expect($this->mk1->isDipakai())->toBeTrue();
});

test('integration: Pengguna isDosenPengampu recognizes class assignment (Fitur 00)', function () {
    expect($this->userDosen1->isDosenPengampu())->toBeFalse();

    Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    expect($this->userDosen1->fresh()->isDosenPengampu())->toBeTrue();
});
