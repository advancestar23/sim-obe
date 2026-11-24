<?php

use App\Livewire\Dosen\Create;
use App\Livewire\Dosen\Edit;
use App\Livewire\Dosen\Index;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Matakuliah;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Pengguna::factory()->admin()->create([
        'username' => 'admin@sim-obe.ac.id',
    ]);
});

test('guest cannot access kelola dosen pages (KF-DSN-13)', function () {
    $dosen = Dosen::factory()->create();

    $this->get(route('dosen.index'))->assertRedirect(route('login'));
    $this->get(route('dosen.create'))->assertRedirect(route('login'));
    $this->get(route('dosen.edit', $dosen->id_dosen))->assertRedirect(route('login'));
});

test('non-admin user cannot access kelola dosen pages (KF-DSN-13)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    $mahasiswaUser = Pengguna::factory()->mahasiswa()->create();
    $dosen = Dosen::factory()->create();

    // Dosen
    $this->actingAs($dosenUser);
    $this->get(route('dosen.index'))->assertForbidden();
    $this->get(route('dosen.create'))->assertForbidden();
    $this->get(route('dosen.edit', $dosen->id_dosen))->assertForbidden();

    // Mahasiswa
    $this->actingAs($mahasiswaUser);
    $this->get(route('dosen.index'))->assertForbidden();
    $this->get(route('dosen.create'))->assertForbidden();
    $this->get(route('dosen.edit', $dosen->id_dosen))->assertForbidden();
});

test('admin can access index page and see list of dosen (KF-DSN-01, KF-DSN-14)', function () {
    $dsn1 = Dosen::factory()->create([
        'nip' => '198001012005011001',
        'nama_dosen' => 'Dr. Budi Santoso',
    ]);
    $dsn2 = Dosen::factory()->create([
        'nip' => '198502022010012002',
        'nama_dosen' => 'Prof. Siti Rahayu',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('dosen.index'))
        ->assertOk()
        ->assertSee('Kelola Data Dosen')
        ->assertSee('Tambah Dosen')
        ->assertSee('198001012005011001')
        ->assertSee('Dr. Budi Santoso')
        ->assertSee('198502022010012002')
        ->assertSee('Prof. Siti Rahayu')
        ->assertSee('Aktif');
});

test('empty list shows "Tidak ada data" (A9)', function () {
    $this->actingAs($this->admin);

    $this->get(route('dosen.index'))
        ->assertOk()
        ->assertSee('Tidak ada data');
});

test('inactive lecturer remains visible with Nonaktif badge (KF-DSN-14)', function () {
    $pengguna = Pengguna::factory()->dosen()->inactive()->create([
        'username' => 'dosen.nonaktif@sim-obe.ac.id',
    ]);
    Dosen::factory()->create([
        'id_pengguna' => $pengguna->id_pengguna,
        'nama_dosen' => 'Dosen Nonaktif',
        'nip' => '197001012000011001',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSee('Dosen Nonaktif')
        ->assertSee('Nonaktif');
});

test('search filters lecturers by NIP or name (KF-DSN-14)', function () {
    Dosen::factory()->create([
        'nip' => '1111222233',
        'nama_dosen' => 'Citra Lestari M.Kom',
    ]);
    Dosen::factory()->create([
        'nip' => '4444555566',
        'nama_dosen' => 'Dewi Sartika M.T',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->set('search', 'Citra')
        ->assertSee('Citra Lestari M.Kom')
        ->assertDontSee('Dewi Sartika M.T')
        ->set('search', '4444555566')
        ->assertSee('Dewi Sartika M.T')
        ->assertDontSee('Citra Lestari M.Kom');
});

test('sorting reorders lecturers by column (KF-DSN-14)', function () {
    Dosen::factory()->create(['nip' => '100', 'nama_dosen' => 'Zaky']);
    Dosen::factory()->create(['nip' => '200', 'nama_dosen' => 'Ali']);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('sortBy', 'nama_dosen')
        ->assertSet('sortField', 'nama_dosen')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'nama_dosen')
        ->assertSet('sortDirection', 'desc');
});

test('admin can view create form with expected fields (KF-DSN-02, KF-DSN-15)', function () {
    $this->actingAs($this->admin);

    $this->get(route('dosen.create'))
        ->assertOk()
        ->assertSee('Tambah Data Dosen')
        ->assertSee('Nama Lengkap Dosen')
        ->assertSee('Nomor Induk Pegawai (NIP)')
        ->assertSee('Alamat Email Dosen')
        ->assertSee('Batal')
        ->assertSee('Simpan');
});

test('create validation fails when fields are empty (KF-DSN-03, K-5)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_dosen', '')
        ->set('nip', '')
        ->set('email', '')
        ->call('save')
        ->assertHasErrors(['nama_dosen', 'nip', 'email'])
        ->assertSee('Data tidak boleh kosong / email atau NIP sudah digunakan');

    expect(Dosen::count())->toBe(0);
});

test('create validation fails when NIP or email already exists (KF-DSN-03, K-5)', function () {
    $existing = Dosen::factory()->create([
        'nip' => '198001012005011055',
    ]);
    $existingEmail = $existing->pengguna->username;

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_dosen', 'Dosen Baru')
        ->set('nip', '198001012005011055')
        ->set('email', $existingEmail)
        ->call('save')
        ->assertHasErrors(['nip', 'email'])
        ->assertSee('Data tidak boleh kosong / email atau NIP sudah digunakan');

    expect(Dosen::count())->toBe(1);
});

test('lecturer is created atomically with user account (KF-DSN-04, KF-DSN-05, KF-DSN-06)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_dosen', 'Dr. Hendra Wijaya')
        ->set('nip', '198203032008011003')
        ->set('email', 'hendra@sim-obe.ac.id')
        ->call('save')
        ->assertRedirect(route('dosen.index'));

    $pengguna = Pengguna::where('username', 'hendra@sim-obe.ac.id')->first();
    expect($pengguna)->not->toBeNull()
        ->and($pengguna->role)->toBe('dosen')
        ->and($pengguna->is_active)->toBeTrue()
        ->and(Hash::check('198203032008011003', $pengguna->password))->toBeTrue();

    $dosen = Dosen::where('nip', '198203032008011003')->first();
    expect($dosen)->not->toBeNull()
        ->and($dosen->nama_dosen)->toBe('Dr. Hendra Wijaya')
        ->and($dosen->id_pengguna)->toBe($pengguna->id_pengguna);
});

test('admin can view edit form with current data (KF-DSN-07, KF-DSN-15)', function () {
    $dsn = Dosen::factory()->create([
        'nama_dosen' => 'Dr. Indra Gunawan',
        'nip' => '198304042009011004',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('dosen.edit', $dsn->id_dosen))
        ->assertOk()
        ->assertSee('Edit Data Dosen')
        ->assertSee('Dr. Indra Gunawan')
        ->assertSee('198304042009011004')
        ->assertSee($dsn->pengguna->username);
});

test('edit lecturer updates data and changes username if email is changed without modifying password (KF-DSN-08, KF-DSN-09)', function () {
    $dsn = Dosen::factory()->create([
        'nama_dosen' => 'Joko Susilo',
        'nip' => '198405052010011005',
    ]);
    $originalPassword = $dsn->pengguna->password;

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $dsn->id_dosen])
        ->set('nama_dosen', 'Prof. Dr. Joko Susilo M.Kom')
        ->set('email', 'joko.baru@sim-obe.ac.id')
        ->call('update')
        ->assertRedirect(route('dosen.index'));

    $dsn->refresh();
    expect($dsn->nama_dosen)->toBe('Prof. Dr. Joko Susilo M.Kom')
        ->and($dsn->pengguna->username)->toBe('joko.baru@sim-obe.ac.id')
        ->and($dsn->pengguna->password)->toBe($originalPassword);
});

test('create validation fails when NIP is less than 15 digits or contains non-numeric characters', function () {
    $this->actingAs($this->admin);

    // Kurang dari 15 digit
    Livewire::test(Create::class)
        ->set('nama_dosen', 'Dosen Pendek')
        ->set('nip', '12345678901234') // 14 digits
        ->set('email', 'dosen.pendek@sim-obe.ac.id')
        ->call('save')
        ->assertHasErrors(['nip' => 'min'])
        ->assertSee('NIP minimal 15 digit angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIP sudah digunakan');

    // Bukan angka
    Livewire::test(Create::class)
        ->set('nama_dosen', 'Dosen Huruf')
        ->set('nip', '19800101200501100A')
        ->set('email', 'dosen.huruf@sim-obe.ac.id')
        ->call('save')
        ->assertHasErrors(['nip' => 'regex'])
        ->assertSee('NIP hanya boleh berisi angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIP sudah digunakan');
});

test('edit validation fails when NIP is less than 15 digits or contains non-numeric characters', function () {
    $dsn = Dosen::factory()->create([
        'nip' => '198001012005011001',
    ]);

    $this->actingAs($this->admin);

    // Kurang dari 15 digit
    Livewire::test(Edit::class, ['id' => $dsn->id_dosen])
        ->set('nip', '12345678901234')
        ->call('update')
        ->assertHasErrors(['nip' => 'min'])
        ->assertSee('NIP minimal 15 digit angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIP sudah digunakan');

    // Bukan angka
    Livewire::test(Edit::class, ['id' => $dsn->id_dosen])
        ->set('nip', '19800101200501100A')
        ->call('update')
        ->assertHasErrors(['nip' => 'regex'])
        ->assertSee('NIP hanya boleh berisi angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIP sudah digunakan');
});

test('delete lecturer without related assignment permanently deletes lecturer and user account (KF-DSN-10, KF-DSN-12, KF-DSN-16)', function () {
    $dsn = Dosen::factory()->create();
    $userId = $dsn->id_pengguna;
    $dsnId = $dsn->id_dosen;

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $dsnId)
        ->assertSet('confirmingDeletion', true)
        ->assertSet('deleteNip', $dsn->nip)
        ->call('delete')
        ->assertSet('confirmingDeletion', false);

    expect(Dosen::find($dsnId))->toBeNull()
        ->and(Pengguna::find($userId))->toBeNull();
});

test('delete lecturer with related assignment soft deletes by setting is_active to false (KF-DSN-11)', function () {
    $dsn = Dosen::factory()->create();

    $mk = Matakuliah::create([
        'kode_mk' => 'MK99',
        'nama_mk' => 'Mata Kuliah Uji',
        'sks' => 2,
        'id_dosen_kordinator' => $dsn->id_dosen,
    ]);

    Kelas::create([
        'kode_mk' => $mk->kode_mk,
        'id_dosen' => $dsn->id_dosen,
        'nama_kls' => 'Kelas X',
        'ruangan' => 'R101',
        'hari' => 'Senin',
        'jam_mulai' => '2000-01-01 08:00:00',
        'jam_selesai' => '2000-01-01 10:00:00',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $dsn->id_dosen)
        ->assertSet('deleteHasRiwayat', true)
        ->call('delete');

    $dsn->refresh();
    // Data tetap ada, akun pengguna dinonaktifkan
    expect(Dosen::find($dsn->id_dosen))->not->toBeNull()
        ->and($dsn->pengguna->is_active)->toBeFalse();
});
