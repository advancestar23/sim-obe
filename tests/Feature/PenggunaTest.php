<?php

use App\Livewire\Pengguna\Create;
use App\Livewire\Pengguna\Edit;
use App\Livewire\Pengguna\Index;
use App\Models\Dosen;
use App\Models\Mahasiswa;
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

test('guest cannot access kelola pengguna pages (KF-PGN-09)', function () {
    $user = Pengguna::factory()->create();

    $this->get(route('pengguna.index'))->assertRedirect(route('login'));
    $this->get(route('pengguna.create'))->assertRedirect(route('login'));
    $this->get(route('pengguna.edit', $user->id_pengguna))->assertRedirect(route('login'));
});

test('non-admin user cannot access kelola pengguna pages (KF-PGN-09)', function () {
    $dosen = Pengguna::factory()->dosen()->create();
    $mahasiswa = Pengguna::factory()->mahasiswa()->create();
    $user = Pengguna::factory()->create();

    // Dosen
    $this->actingAs($dosen);
    $this->get(route('pengguna.index'))->assertForbidden();
    $this->get(route('pengguna.create'))->assertForbidden();
    $this->get(route('pengguna.edit', $user->id_pengguna))->assertForbidden();

    // Mahasiswa
    $this->actingAs($mahasiswa);
    $this->get(route('pengguna.index'))->assertForbidden();
    $this->get(route('pengguna.create'))->assertForbidden();
    $this->get(route('pengguna.edit', $user->id_pengguna))->assertForbidden();
});

test('admin can view list of all users across roles (KF-PGN-01, KF-PGN-10)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create(['username' => 'dosen@sim-obe.ac.id']);
    Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna, 'nip' => '19800101', 'nama_dosen' => 'Budi Santoso']);

    $mhsUser = Pengguna::factory()->mahasiswa()->create(['username' => 'mhs@sim-obe.ac.id']);
    Mahasiswa::factory()->create(['id_pengguna' => $mhsUser->id_pengguna, 'nim' => '20240101', 'nama_mhs' => 'Ali']);

    $this->actingAs($this->admin);

    $this->get(route('pengguna.index'))
        ->assertOk()
        ->assertSee('Kelola Data Pengguna')
        ->assertSee('Tambah Akun Admin')
        ->assertSee('admin@sim-obe.ac.id')
        ->assertSee('dosen@sim-obe.ac.id')
        ->assertSee('mhs@sim-obe.ac.id');
});

test('sub-rows display NIP for dosen and NIM for mahasiswa while admin has no sub-row (KF-PGN-10, F-2)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create(['username' => 'dosen.test@sim-obe.ac.id']);
    Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna, 'nip' => '198501012010', 'nama_dosen' => 'Dr. Arif']);

    $mhsUser = Pengguna::factory()->mahasiswa()->create(['username' => 'mhs.test@sim-obe.ac.id']);
    Mahasiswa::factory()->create(['id_pengguna' => $mhsUser->id_pengguna, 'nim' => '202409999', 'nama_mhs' => 'Bunga']);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSee('NIP: 198501012010')
        ->assertSee('NIM: 202409999')
        ->assertSee('Dr. Arif')
        ->assertSee('Bunga');
});

test('tabs filter users by role and show correct counts (KF-PGN-10)', function () {
    Pengguna::factory()->dosen()->create();
    Pengguna::factory()->mahasiswa()->create();

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->assertSet('roleFilter', 'all')
        ->call('setRoleFilter', 'admin')
        ->assertSet('roleFilter', 'admin')
        ->call('setRoleFilter', 'dosen')
        ->assertSet('roleFilter', 'dosen')
        ->call('setRoleFilter', 'mahasiswa')
        ->assertSet('roleFilter', 'mahasiswa');
});

test('search filters users by username (KF-PGN-10)', function () {
    Pengguna::factory()->create(['username' => 'unique.special@sim-obe.ac.id']);
    Pengguna::factory()->create(['username' => 'other.person@sim-obe.ac.id']);

    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->set('search', 'unique.special')
        ->assertSee('unique.special@sim-obe.ac.id')
        ->assertDontSee('other.person@sim-obe.ac.id');
});

test('sorting reorders users by column (KF-PGN-10)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Index::class)
        ->call('sortBy', 'username')
        ->assertSet('sortField', 'username')
        ->assertSet('sortDirection', 'desc')
        ->call('sortBy', 'role')
        ->assertSet('sortField', 'role')
        ->assertSet('sortDirection', 'asc');
});

test('admin can view create admin form (KF-PGN-02, KF-PGN-11)', function () {
    $this->actingAs($this->admin);

    $this->get(route('pengguna.create'))
        ->assertOk()
        ->assertSee('Tambah Akun Admin')
        ->assertSee('Email Pengguna (Username)')
        ->assertSee('Kata Sandi (Password)')
        ->assertSee('Batal')
        ->assertSee('Simpan');
});

test('create admin validation fails when fields are empty or password less than 8 characters (KF-PGN-03, PRD A9)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('email', '')
        ->set('password', '123')
        ->call('save')
        ->assertHasErrors(['email', 'password']);
});

test('create admin validation fails when email already exists (KF-PGN-03, PRD A9)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('email', 'admin@sim-obe.ac.id')
        ->set('password', 'password123')
        ->call('save')
        ->assertHasErrors(['email']);
});

test('admin account is created successfully with role admin and hashed password (KF-PGN-04)', function () {
    $this->actingAs($this->admin);

    Livewire::test(Create::class)
        ->set('email', 'new.admin@sim-obe.ac.id')
        ->set('password', 'adminPass123')
        ->call('save')
        ->assertRedirect(route('pengguna.index'));

    $newAdmin = Pengguna::where('username', 'new.admin@sim-obe.ac.id')->first();
    expect($newAdmin)->not->toBeNull()
        ->and($newAdmin->role)->toBe('admin')
        ->and($newAdmin->is_active)->toBeTrue()
        ->and(Hash::check('adminPass123', $newAdmin->password))->toBeTrue();
});

test('admin can view edit & reset password form with prefilled data and identity info bar (KF-PGN-05, KF-PGN-11)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create(['username' => 'dosen.info@sim-obe.ac.id']);
    Dosen::factory()->create([
        'id_pengguna' => $dosenUser->id_pengguna,
        'nip' => '198101012006',
        'nama_dosen' => 'Dr. Hendra',
    ]);

    $this->actingAs($this->admin);

    $this->get(route('pengguna.edit', $dosenUser->id_pengguna))
        ->assertOk()
        ->assertSee('Edit & Reset Password')
        ->assertSee('dosen.info@sim-obe.ac.id')
        ->assertSee('Dr. Hendra')
        ->assertSee('198101012006')
        ->assertSee('Dosen');
});

test('edit user can change email without changing password when password is empty (KF-PGN-05, KF-PGN-06)', function () {
    $user = Pengguna::factory()->create([
        'username' => 'old.email@sim-obe.ac.id',
        'password' => Hash::make('originalPassword123'),
    ]);
    $originalPasswordHash = $user->password;

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $user->id_pengguna])
        ->set('email', 'new.email@sim-obe.ac.id')
        ->set('password', '')
        ->call('update')
        ->assertRedirect(route('pengguna.index'));

    $user->refresh();
    expect($user->username)->toBe('new.email@sim-obe.ac.id')
        ->and($user->password)->toBe($originalPasswordHash);
});

test('edit user can reset password with minimum 8 characters (KF-PGN-05, KF-PGN-06)', function () {
    $user = Pengguna::factory()->create([
        'username' => 'user.reset@sim-obe.ac.id',
    ]);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $user->id_pengguna])
        ->set('email', 'user.reset@sim-obe.ac.id')
        ->set('password', 'newSecret888')
        ->call('update')
        ->assertRedirect(route('pengguna.index'));

    $user->refresh();
    expect(Hash::check('newSecret888', $user->password))->toBeTrue();
});

test('edit user validation fails when email is invalid or already taken (KF-PGN-06)', function () {
    $other = Pengguna::factory()->create(['username' => 'already.taken@sim-obe.ac.id']);
    $user = Pengguna::factory()->create(['username' => 'current@sim-obe.ac.id']);

    $this->actingAs($this->admin);

    Livewire::test(Edit::class, ['id' => $user->id_pengguna])
        ->set('email', 'already.taken@sim-obe.ac.id')
        ->call('update')
        ->assertHasErrors(['email']);
});

test('admin can toggle user status between active and inactive through confirmation modal (KF-PGN-07, KF-PGN-12)', function () {
    $user = Pengguna::factory()->create(['is_active' => true]);

    $this->actingAs($this->admin);

    // Buka modal konfirmasi nonaktifkan
    Livewire::test(Index::class)
        ->call('confirmStatusChange', $user->id_pengguna)
        ->assertSet('confirmingStatusChange', true)
        ->assertSet('selectedCurrentStatus', true)
        ->call('toggleStatus')
        ->assertSet('confirmingStatusChange', false);

    $user->refresh();
    expect($user->is_active)->toBeFalse();

    // Buka modal konfirmasi aktifkan kembali
    Livewire::test(Index::class)
        ->call('confirmStatusChange', $user->id_pengguna)
        ->assertSet('confirmingStatusChange', true)
        ->assertSet('selectedCurrentStatus', false)
        ->call('toggleStatus');

    $user->refresh();
    expect($user->is_active)->toBeTrue();
});

test('kelola pengguna page does not contain any delete action or button (KF-PGN-08)', function () {
    $this->actingAs($this->admin);

    $this->get(route('pengguna.index'))
        ->assertOk()
        ->assertDontSee('bi-trash')
        ->assertDontSee('Hapus Akun');
});
