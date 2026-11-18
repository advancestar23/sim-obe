<?php

use App\Livewire\Auth\Login;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('guest is redirected to login page when accessing dashboard', function () {
    $this->get('/')
        ->assertRedirect(route('login'));
});

test('login page renders with expected elements (KF-AUTH-14)', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Sistem Evaluasi OBE')
        ->assertSee('Username / Email')
        ->assertSee('Password')
        ->assertSee('Masuk')
        ->assertDontSee('remember')
        ->assertDontSee('lupa password')
        ->assertDontSee('daftar');
});

test('user can authenticate with valid credentials (KF-AUTH-01, KF-AUTH-03)', function () {
    $pengguna = Pengguna::factory()->create([
        'username' => 'admin@sim-obe.ac.id',
        'password' => Hash::make('secret123'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    Livewire::test(Login::class)
        ->set('username', 'admin@sim-obe.ac.id')
        ->set('password', 'secret123')
        ->call('login')
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($pengguna);
    expect(auth()->user()->role)->toBe('admin');
});

test('login fails with invalid password showing general message (KF-AUTH-07)', function () {
    Pengguna::factory()->create([
        'username' => 'dosen@sim-obe.ac.id',
        'password' => Hash::make('secret123'),
        'is_active' => true,
    ]);

    Livewire::test(Login::class)
        ->set('username', 'dosen@sim-obe.ac.id')
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertSet('errorMessage', 'username atau password salah');

    $this->assertGuest();
});

test('login fails with non-existent username showing general message (KF-AUTH-07)', function () {
    Livewire::test(Login::class)
        ->set('username', 'unknown@sim-obe.ac.id')
        ->set('password', 'secret123')
        ->call('login')
        ->assertSet('errorMessage', 'username atau password salah');

    $this->assertGuest();
});

test('inactive user is rejected with specific message (KF-AUTH-02, KF-AUTH-12)', function () {
    Pengguna::factory()->inactive()->create([
        'username' => 'nonaktif@sim-obe.ac.id',
        'password' => Hash::make('secret123'),
    ]);

    Livewire::test(Login::class)
        ->set('username', 'nonaktif@sim-obe.ac.id')
        ->set('password', 'secret123')
        ->call('login')
        ->assertSet('errorMessage', 'Akun Anda dinonaktifkan. Hubungi admin.');

    $this->assertGuest();
});

test('session terminates on next request when user is deactivated mid-session (KF-AUTH-10)', function () {
    $pengguna = Pengguna::factory()->create([
        'username' => 'user@sim-obe.ac.id',
        'is_active' => true,
    ]);

    $this->actingAs($pengguna)
        ->get('/')
        ->assertOk();

    // Akun dinonaktifkan di tengah sesi
    $pengguna->update(['is_active' => false]);

    // Request berikutnya harus mengakhiri sesi dan mengarahkan ke login
    $this->get('/')
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Akun Anda dinonaktifkan. Hubungi admin.');

    $this->assertGuest();
});

test('authenticated user can logout (KF-AUTH-06)', function () {
    $pengguna = Pengguna::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($pengguna)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('dashboard displays admin menus for admin role (KF-AUTH-08, KF-AUTH-15)', function () {
    $admin = Pengguna::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/')
        ->assertOk()
        ->assertSee('Kelola Mahasiswa')
        ->assertSee('Kelola Dosen')
        ->assertSee('Kelola Pengguna')
        ->assertSee('Kelola CPL')
        ->assertSee('Kelola Mata Kuliah')
        ->assertSee('Kelola Kelas')
        ->assertSee('Log Out')
        ->assertDontSee('Ambil Kelas (KRS)');
});

test('dashboard displays mahasiswa menus for mahasiswa role (KF-AUTH-08)', function () {
    $mhs = Pengguna::factory()->mahasiswa()->create();

    $this->actingAs($mhs)
        ->get('/')
        ->assertOk()
        ->assertSee('Ambil Kelas (KRS)')
        ->assertSee('Rapor OBE')
        ->assertDontSee('Kelola Mahasiswa')
        ->assertDontSee('Kelola Dosen');
});

test('dosen without assignment sees dashboard without feature menus (KF-AUTH-13)', function () {
    $dosen = Pengguna::factory()->dosen()->create();

    $this->actingAs($dosen)
        ->get('/')
        ->assertOk()
        ->assertSee('Anda saat ini terdaftar sebagai Dosen tanpa penugasan')
        ->assertDontSee('Kelola CPMK')
        ->assertDontSee('Kelola Sub-CPMK')
        ->assertDontSee('Input Nilai Evaluasi Mahasiswa')
        ->assertDontSee('Kelola Mahasiswa')
        ->assertDontSee('Ambil Kelas (KRS)');
});

test('login requires username and password', function () {
    Livewire::test(Login::class)
        ->set('username', '')
        ->set('password', '')
        ->call('login')
        ->assertHasErrors(['username' => 'required', 'password' => 'required']);
});

test('dosen who is koordinator sees cpmk, sub-cpmk, and input nilai menus (KF-AUTH-09, KF-AUTH-11)', function () {
    Schema::create('dosen', function ($table) {
        $table->increments('id_dosen');
        $table->integer('id_pengguna');
        $table->string('nip', 20);
        $table->string('nama_dosen', 100);
    });

    Schema::create('matakuliah', function ($table) {
        $table->string('kode_mk', 15)->primary();
        $table->integer('id_dosen_kordinator');
        $table->string('nama_mk', 100);
        $table->integer('sks');
    });

    try {
        $user = Pengguna::factory()->dosen()->create();
        $idDosen = DB::table('dosen')->insertGetId([
            'id_pengguna' => $user->id_pengguna,
            'nip' => '198001012005011001',
            'nama_dosen' => 'Dosen Koordinator',
        ]);
        DB::table('matakuliah')->insert([
            'kode_mk' => 'MK001',
            'id_dosen_kordinator' => $idDosen,
            'nama_mk' => 'Mata Kuliah Test',
            'sks' => 3,
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Kelola CPMK')
            ->assertSee('Kelola Sub-CPMK')
            ->assertSee('Input Nilai Evaluasi Mahasiswa');
    } finally {
        Schema::dropIfExists('matakuliah');
        Schema::dropIfExists('dosen');
    }
});

test('dosen who is only pengampu sees only input nilai menu (KF-AUTH-11)', function () {
    Schema::create('dosen', function ($table) {
        $table->increments('id_dosen');
        $table->integer('id_pengguna');
        $table->string('nip', 20);
        $table->string('nama_dosen', 100);
    });

    Schema::create('kelas', function ($table) {
        $table->increments('id_kelas');
        $table->string('kode_mk', 15);
        $table->integer('id_dosen');
        $table->string('nama_kls', 15);
        $table->string('ruangan', 15);
        $table->string('hari', 50);
        $table->dateTime('jam_mulai');
        $table->dateTime('jam_selesai');
    });

    try {
        $user = Pengguna::factory()->dosen()->create();
        $idDosen = DB::table('dosen')->insertGetId([
            'id_pengguna' => $user->id_pengguna,
            'nip' => '198001012005011002',
            'nama_dosen' => 'Dosen Pengampu',
        ]);
        DB::table('kelas')->insert([
            'kode_mk' => 'MK001',
            'id_dosen' => $idDosen,
            'nama_kls' => 'A',
            'ruangan' => 'R101',
            'hari' => 'Senin',
            'jam_mulai' => now(),
            'jam_selesai' => now()->addHours(2),
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Input Nilai Evaluasi Mahasiswa')
            ->assertDontSee('Kelola CPMK')
            ->assertDontSee('Kelola Sub-CPMK');
    } finally {
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('dosen');
    }
});

test('student login always redirects to dashboard even if intended url was an admin route (KF-AUTH-08)', function () {
    $mhs = Pengguna::factory()->mahasiswa()->create([
        'username' => 'mhs@sim-obe.ac.id',
        'password' => Hash::make('202401001'),
    ]);

    session(['url.intended' => route('mahasiswa.index')]);

    Livewire::test(Login::class)
        ->set('username', 'mhs@sim-obe.ac.id')
        ->set('password', '202401001')
        ->call('login')
        ->assertRedirect(route('dashboard'));

    $this->actingAs($mhs)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Selamat Datang di Sistem Informasi Manajemen OBE')
        ->assertSee('Ambil Kelas (KRS)');
});
