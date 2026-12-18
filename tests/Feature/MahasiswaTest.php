<?php

use App\Livewire\Mahasiswa\Create;
use App\Livewire\Mahasiswa\Edit;
use App\Livewire\Mahasiswa\Index;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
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

test('guest cannot access kelola mahasiswa pages (KF-MHS-13)', function () {
    $mahasiswa = Mahasiswa::factory()->create();

    $this->get(route('mahasiswa.index'))->assertRedirect(route('login'));
    $this->get(route('mahasiswa.create'))->assertRedirect(route('login'));
    $this->get(route('mahasiswa.edit', $mahasiswa->id_mhs))->assertRedirect(route('login'));
});

test('non-admin user cannot access kelola mahasiswa pages (KF-MHS-13)', function () {
    $dosen = Pengguna::factory()->dosen()->create();
    $mahasiswaUser = Pengguna::factory()->mahasiswa()->create();
    $mahasiswa = Mahasiswa::factory()->create();

    // Dosen
    $this->actingAs($dosen);
    $this->get(route('mahasiswa.index'))->assertForbidden();
    $this->get(route('mahasiswa.create'))->assertForbidden();
    $this->get(route('mahasiswa.edit', $mahasiswa->id_mhs))->assertForbidden();

    // Mahasiswa
    $this->actingAs($mahasiswaUser);
    $this->get(route('mahasiswa.index'))->assertForbidden();
    $this->get(route('mahasiswa.create'))->assertForbidden();
    $this->get(route('mahasiswa.edit', $mahasiswa->id_mhs))->assertForbidden();
});

test('admin can access index page and see list of mahasiswa (KF-MHS-01, KF-MHS-14)', function () {
    $mhs1 = Mahasiswa::factory()->create([
        'nim' => '2024010001',
        'nama_mhs' => 'Ahmad Dahlan',
    ]);
    $mhs2 = Mahasiswa::factory()->create([
        'nim' => '2024010002',
        'nama_mhs' => 'Budi Santoso',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('mahasiswa.index'))
        ->assertOk()
        ->assertSee('Kelola Data Mahasiswa')
        ->assertSee('Tambah Mahasiswa')
        ->assertSee('2024010001')
        ->assertSee('Ahmad Dahlan')
        ->assertSee('2024010002')
        ->assertSee('Budi Santoso')
        ->assertSee('Aktif');
});

test('empty list shows "Tidak ada data" (A9)', function () {
    $this->actingAs($this->admin);

    $this->get(route('mahasiswa.index'))
        ->assertOk()
        ->assertSee('Tidak ada data');
});

test('inactive student remains visible with Nonaktif badge (KF-MHS-14)', function () {
    $pengguna = Pengguna::factory()->mahasiswa()->inactive()->create([
        'username' => 'mhs.nonaktif@sim-obe.ac.id',
    ]);
    $mhs = Mahasiswa::factory()->create([
        'id_pengguna' => $pengguna->id_pengguna,
        'nama_mhs' => 'Mahasiswa Nonaktif',
        'nim' => '2024010999',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSee('Mahasiswa Nonaktif')
        ->assertSee('Nonaktif');
});

test('search filters students by NIM or name (KF-MHS-14)', function () {
    Mahasiswa::factory()->create([
        'nim' => '11112222',
        'nama_mhs' => 'Citra Lestari',
    ]);
    Mahasiswa::factory()->create([
        'nim' => '33334444',
        'nama_mhs' => 'Dewi Sartika',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->set('search', 'Citra')
        ->assertSee('Citra Lestari')
        ->assertDontSee('Dewi Sartika')
        ->set('search', '33334444')
        ->assertSee('Dewi Sartika')
        ->assertDontSee('Citra Lestari');
});

test('sorting reorders students by column (KF-MHS-14)', function () {
    Mahasiswa::factory()->create(['nim' => '100', 'nama_mhs' => 'Zaky']);
    Mahasiswa::factory()->create(['nim' => '200', 'nama_mhs' => 'Ali']);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('sortBy', 'nama_mhs')
        ->assertSet('sortField', 'nama_mhs')
        ->assertSet('sortDirection', 'asc')
        ->call('sortBy', 'nama_mhs')
        ->assertSet('sortDirection', 'desc');
});

test('admin can view create form with expected fields (KF-MHS-02, KF-MHS-15)', function () {
    $this->actingAs($this->admin);

    $this->get(route('mahasiswa.create'))
        ->assertOk()
        ->assertSee('Tambah Data Mahasiswa')
        ->assertSee('Nama Lengkap Mahasiswa')
        ->assertSee('Nomor Induk Mahasiswa (NIM)')
        ->assertSee('Alamat Email Mahasiswa')
        ->assertSee('Batal')
        ->assertSee('Simpan');
});

test('create validation fails when fields are empty (KF-MHS-03, K-5)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mhs', '')
        ->set('nim', '')
        ->set('email', '')
        ->call('save')
        ->assertHasErrors(['nama_mhs', 'nim', 'email'])
        ->assertSee('Data tidak boleh kosong / email atau NIM sudah digunakan');

    expect(Mahasiswa::count())->toBe(0);
});

test('create validation fails when NIM or email already exists (KF-MHS-03, K-5)', function () {
    $existing = Mahasiswa::factory()->create([
        'nim' => '202401000055',
    ]);
    $existingEmail = $existing->pengguna->username;

    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mhs', 'Siswa Baru')
        ->set('nim', '202401000055')
        ->set('email', $existingEmail)
        ->call('save')
        ->assertHasErrors(['nim', 'email'])
        ->assertSee('Data tidak boleh kosong / email atau NIM sudah digunakan');

    expect(Mahasiswa::count())->toBe(1);
});

test('create validation fails when NIM is less than 12 digits or contains non-numeric characters', function () {
    $this->actingAs($this->admin);

    // Kurang dari 12 digit
    Livewire::test(Create::class)
        ->set('nama_mhs', 'Mahasiswa Pendek')
        ->set('nim', '12345678901')
        ->set('email', 'pendek@sim-obe.ac.id')
        ->call('save')
        ->assertHasErrors(['nim' => 'min'])
        ->assertSee('NIM minimal 12 digit angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIM sudah digunakan');

    // Bukan angka
    Livewire::test(Create::class)
        ->set('nama_mhs', 'Mahasiswa Huruf')
        ->set('nim', '20240100000A')
        ->set('email', 'huruf@sim-obe.ac.id')
        ->call('save')
        ->assertHasErrors(['nim' => 'regex'])
        ->assertSee('NIM hanya boleh berisi angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIM sudah digunakan');
});

test('student is created atomically with user account (KF-MHS-04, KF-MHS-05, KF-MHS-06)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('nama_mhs', 'Doni Pratama')
        ->set('nim', '202401000088')
        ->set('email', 'doni@sim-obe.ac.id')
        ->call('save')
        ->assertRedirect(route('mahasiswa.index'));

    $pengguna = Pengguna::where('username', 'doni@sim-obe.ac.id')->first();
    expect($pengguna)->not->toBeNull()
        ->and($pengguna->role)->toBe('mahasiswa')
        ->and($pengguna->is_active)->toBeTrue()
        ->and(Hash::check('202401000088', $pengguna->password))->toBeTrue();

    $mahasiswa = Mahasiswa::where('nim', '202401000088')->first();
    expect($mahasiswa)->not->toBeNull()
        ->and($mahasiswa->nama_mhs)->toBe('Doni Pratama')
        ->and($mahasiswa->id_pengguna)->toBe($pengguna->id_pengguna);
});

test('admin can view edit form with current data (KF-MHS-07, KF-MHS-15)', function () {
    $mhs = Mahasiswa::factory()->create([
        'nama_mhs' => 'Eka Saputra',
        'nim' => '2024010099',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('mahasiswa.edit', $mhs->id_mhs))
        ->assertOk()
        ->assertSee('Edit Data Mahasiswa')
        ->assertSee('Eka Saputra')
        ->assertSee('2024010099')
        ->assertSee($mhs->pengguna->username);
});

test('edit student updates data and changes username if email is changed without modifying password (KF-MHS-08, KF-MHS-09)', function () {
    $mhs = Mahasiswa::factory()->create([
        'nama_mhs' => 'Fajar Sidik',
        'nim' => '202401000077',
    ]);
    $originalPassword = $mhs->pengguna->password;

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('nama_mhs', 'Fajar Sidik S.Kom')
        ->set('email', 'fajar.baru@sim-obe.ac.id')
        ->call('update')
        ->assertRedirect(route('mahasiswa.index'));

    $mhs->refresh();
    expect($mhs->nama_mhs)->toBe('Fajar Sidik S.Kom')
        ->and($mhs->pengguna->username)->toBe('fajar.baru@sim-obe.ac.id')
        ->and($mhs->pengguna->password)->toBe($originalPassword);
});

test('edit validation fails when NIM is less than 12 digits or contains non-numeric characters', function () {
    $mhs = Mahasiswa::factory()->create([
        'nim' => '202401000001',
    ]);

    $this->actingAs($this->admin);

    // Kurang dari 12 digit
    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('nim', '12345678901')
        ->call('update')
        ->assertHasErrors(['nim' => 'min'])
        ->assertSee('NIM minimal 12 digit angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIM sudah digunakan');

    // Bukan angka
    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('nim', '20240100000B')
        ->call('update')
        ->assertHasErrors(['nim' => 'regex'])
        ->assertSee('NIM hanya boleh berisi angka.')
        ->assertDontSee('Data tidak boleh kosong / email atau NIM sudah digunakan');
});

test('delete student without related history permanently deletes student and user account (KF-MHS-10, KF-MHS-12, KF-MHS-16)', function () {
    $mhs = Mahasiswa::factory()->create();
    $userId = $mhs->id_pengguna;
    $mhsId = $mhs->id_mhs;

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $mhsId)
        ->assertSet('confirmingDeletion', true)
        ->assertSet('deleteNim', $mhs->nim)
        ->call('delete')
        ->assertSet('confirmingDeletion', false);

    expect(Mahasiswa::find($mhsId))->toBeNull()
        ->and(Pengguna::find($userId))->toBeNull();
});

test('delete student with related history soft deletes by setting is_active to false (KF-MHS-11)', function () {
    $mhs = Mahasiswa::factory()->create();
    $dosenUser = Pengguna::factory()->dosen()->create();
    $dosen = Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna]);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK88',
        'nama_mk' => 'Test MK Mhs',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $kelas = Kelas::create([
        'kode_mk' => $mk->kode_mk,
        'id_dosen' => $dosen->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R1',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    Kuliah::create([
        'id_kelas' => $kelas->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $mhs->id_mhs)
        ->assertSet('deleteHasRiwayat', true)
        ->call('delete');

    $mhs->refresh();
    // Data tetap ada, akun pengguna dinonaktifkan
    expect(Mahasiswa::find($mhs->id_mhs))->not->toBeNull()
        ->and($mhs->pengguna->is_active)->toBeFalse();
});

test('multiple mahasiswa without account (id_pengguna null) can exist and appear on index with badge Belum ada akun (KF-MHS-20, KF-MHS-21)', function () {
    $mhs1 = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100101',
        'nama_mhs' => 'Tanpa Akun Satu',
    ]);
    $mhs2 = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100102',
        'nama_mhs' => 'Tanpa Akun Dua',
    ]);

    expect($mhs1->id_pengguna)->toBeNull()
        ->and($mhs2->id_pengguna)->toBeNull();

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSee('240411100101')
        ->assertSee('Tanpa Akun Satu')
        ->assertSee('240411100102')
        ->assertSee('Tanpa Akun Dua')
        ->assertSee('Belum ada akun')
        ->assertDontSee('Nonaktif')
        ->call('sortBy', 'username')
        ->assertSee('Tanpa Akun Satu')
        ->set('search', '240411100102')
        ->assertSee('Tanpa Akun Dua')
        ->assertDontSee('Tanpa Akun Satu');
});

test('edit mahasiswa without account allows empty email without creating user account (KF-MHS-22)', function () {
    $mhs = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100201',
        'nama_mhs' => 'Nama Awal',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->assertSet('penggunaId', null)
        ->assertSet('email', '')
        ->set('nama_mhs', 'Nama Diperbarui')
        ->set('nim', '240411100202')
        ->set('email', '')
        ->call('update')
        ->assertRedirect(route('mahasiswa.index'));

    $mhs->refresh();
    expect($mhs->nama_mhs)->toBe('Nama Diperbarui')
        ->and($mhs->nim)->toBe('240411100202')
        ->and($mhs->id_pengguna)->toBeNull()
        ->and(Pengguna::where('role', 'mahasiswa')->count())->toBe(0);
});

test('edit mahasiswa without account and filling valid email creates active pengguna atomically with password hashed NIM (KF-MHS-22)', function () {
    $mhs = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100301',
        'nama_mhs' => 'Bima Sakti',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('nama_mhs', 'Bima Sakti S.Kom')
        ->set('email', 'bima.sakti@sim-obe.ac.id')
        ->call('update')
        ->assertRedirect(route('mahasiswa.index'));

    $mhs->refresh();
    $pengguna = Pengguna::where('username', 'bima.sakti@sim-obe.ac.id')->first();

    expect($pengguna)->not->toBeNull()
        ->and($pengguna->role)->toBe('mahasiswa')
        ->and($pengguna->is_active)->toBeTrue()
        ->and(Hash::check('240411100301', $pengguna->password))->toBeTrue()
        ->and($mhs->id_pengguna)->toBe($pengguna->id_pengguna)
        ->and($mhs->nama_mhs)->toBe('Bima Sakti S.Kom');
});

test('edit mahasiswa without account rejects duplicate or invalid email without creating pengguna (KF-MHS-22)', function () {
    Pengguna::factory()->mahasiswa()->create([
        'username' => 'sudah.dipakai@sim-obe.ac.id',
    ]);
    $mhs = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100401',
        'nama_mhs' => 'Calon Mahasiswa',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('email', 'sudah.dipakai@sim-obe.ac.id')
        ->call('update')
        ->assertHasErrors(['email' => 'unique']);

    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('email', 'bukan-email')
        ->call('update')
        ->assertHasErrors(['email' => 'email']);

    $mhs->refresh();
    expect($mhs->id_pengguna)->toBeNull();
});

test('edit mahasiswa with account still requires email (KF-MHS-22)', function () {
    $mhs = Mahasiswa::factory()->create([
        'nim' => '240411100501',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $mhs->id_mhs])
        ->set('email', '')
        ->call('update')
        ->assertHasErrors(['email' => 'required']);
});

test('delete mahasiswa without account and without kuliah deletes permanently and dialog does not mention account (KF-MHS-23)', function () {
    $mhs = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100601',
        'nama_mhs' => 'Hapus Permanen',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $mhs->id_mhs)
        ->assertSet('deleteHasAkun', false)
        ->assertSet('deleteHasRiwayat', false)
        ->assertDontSee('akun login')
        ->assertDontSee('Akun pengguna')
        ->call('delete')
        ->assertSet('confirmingDeletion', false);

    expect(Mahasiswa::find($mhs->id_mhs))->toBeNull();
});

test('delete mahasiswa without account who has kuliah history is rejected on server and dialog (KF-MHS-23)', function () {
    $mhs = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100701',
        'nama_mhs' => 'Punya Riwayat',
    ]);
    $dosenUser = Pengguna::factory()->dosen()->create();
    $dosen = Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna]);
    $mk = Matakuliah::create([
        'kode_mk' => 'MK89',
        'nama_mk' => 'Test MK Tanpa Akun',
        'sks' => 3,
        'id_dosen_kordinator' => $dosen->id_dosen,
    ]);
    $kelas = Kelas::create([
        'kode_mk' => $mk->kode_mk,
        'id_dosen' => $dosen->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R1',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    Kuliah::create([
        'id_kelas' => $kelas->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'dibatalkan',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('confirmDelete', $mhs->id_mhs)
        ->assertSet('deleteHasAkun', false)
        ->assertSet('deleteHasRiwayat', true)
        ->assertSee('Mahasiswa tidak dapat dihapus karena memiliki riwayat kelas.')
        ->assertDontSee('Akun pengguna')
        ->call('delete')
        ->assertSee('Mahasiswa tidak dapat dihapus karena memiliki riwayat kelas.');

    expect(Mahasiswa::find($mhs->id_mhs))->not->toBeNull()
        ->and(Kuliah::where('id_mhs', $mhs->id_mhs)->count())->toBe(1);
});
