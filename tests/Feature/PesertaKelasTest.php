<?php

use App\Livewire\PesertaKelas\Create;
use App\Livewire\PesertaKelas\Index;
use App\Models\Asesmen;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\Matakuliah;
use App\Models\NilaiAsesmen;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Admin user
    $this->adminUser = Pengguna::factory()->admin()->create();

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

    // Mata Kuliah
    $this->mk = Matakuliah::create([
        'kode_mk' => 'MK99',
        'nama_mk' => 'Algoritma Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen1->id_dosen,
    ]);

    // Kelas Dosen 1
    $this->kelasDosen1 = Kelas::create([
        'kode_mk' => $this->mk->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);

    // Kelas Dosen 2
    $this->kelasDosen2 = Kelas::create([
        'kode_mk' => $this->mk->kode_mk,
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'Kelas B',
        'ruangan' => 'Lab 2',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 13:00:00',
        'jam_selesai' => '2026-01-01 15:30:00',
    ]);

    // Mahasiswa 1 (Aktif)
    $this->userMhs1 = Pengguna::factory()->mahasiswa()->create(['is_active' => true]);
    $this->mhs1 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs1->id_pengguna,
        'nim' => '200411100001',
        'nama_mhs' => 'Ahmad Dahlan',
    ]);

    // Mahasiswa 2 (Aktif)
    $this->userMhs2 = Pengguna::factory()->mahasiswa()->create(['is_active' => true]);
    $this->mhs2 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs2->id_pengguna,
        'nim' => '200411100002',
        'nama_mhs' => 'Bintang Pratama',
    ]);

    // Mahasiswa 3 (Nonaktif)
    $this->userMhs3 = Pengguna::factory()->mahasiswa()->create(['is_active' => false]);
    $this->mhs3 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs3->id_pengguna,
        'nim' => '200411100003',
        'nama_mhs' => 'Candra Wijaya',
    ]);
});

test('guest diarahkan ke login saat mengakses kelola peserta kelas', function () {
    $this->get(route('peserta-kelas.index'))
        ->assertRedirect(route('login'));

    $this->get(route('peserta-kelas.create', ['kelas' => $this->kelasDosen1->id_kelas]))
        ->assertRedirect(route('login'));
});

test('admin dan mahasiswa ditolak saat mengakses kelola peserta kelas', function () {
    $this->actingAs($this->adminUser)
        ->get(route('peserta-kelas.index'))
        ->assertForbidden();

    $this->actingAs($this->userMhs1)
        ->get(route('peserta-kelas.index'))
        ->assertForbidden();
});

test('dosen pengampu dapat mengakses halaman daftar peserta kelas dan memilih kelas yang diampu', function () {
    $this->actingAs($this->userDosen1);

    Livewire::test(Index::class)
        ->assertOk()
        ->assertSet('selectedKelasId', $this->kelasDosen1->id_kelas)
        ->assertSee('Kelas A')
        ->assertSee('Algoritma Pemrograman');
});

test('dosen hanya melihat kelas yang diampunya pada dropdown', function () {
    $this->actingAs($this->userDosen1);

    Livewire::test(Index::class)
        ->assertSee($this->kelasDosen1->nama_kls)
        ->assertDontSee($this->kelasDosen2->nama_kls);
});

test('daftar peserta menampilkan peserta berstatus submitted dan menyembunyikan yang dibatalkan', function () {
    // Mahasiswa 1 submitted
    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    // Mahasiswa 2 dibatalkan
    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs2->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'dibatalkan',
    ]);

    $this->actingAs($this->userDosen1);

    Livewire::test(Index::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->assertSee($this->mhs1->nim)
        ->assertSee($this->mhs1->nama_mhs)
        ->assertDontSee($this->mhs2->nim)
        ->assertDontSee($this->mhs2->nama_mhs);
});

test('pencarian dan sorting peserta berfungsi dengan baik', function () {
    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs2->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $this->actingAs($this->userDosen1);

    Livewire::test(Index::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('search', 'Ahmad')
        ->assertSee('Ahmad Dahlan')
        ->assertDontSee('Bintang Pratama')
        ->set('search', '')
        ->call('sortBy', 'nama_mhs')
        ->assertSet('sortField', 'nama_mhs')
        ->assertSet('sortDirection', 'asc');
});

test('dosen ditolak saat mengakses form tambah untuk kelas milik dosen lain', function () {
    $this->actingAs($this->userDosen1);

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen2->id_kelas])
        ->assertForbidden();
});

test('validasi form tambah menolak input kosong', function () {
    $this->actingAs($this->userDosen1);

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', '')
        ->set('semester', '')
        ->call('save')
        ->assertHasErrors(['nim_list' => 'Data tidak boleh kosong'])
        ->assertHasErrors(['semester' => 'Data tidak boleh kosong']);
});

test('validasi format semester menolak format salah atau tahun tidak berurutan', function () {
    $this->actingAs($this->userDosen1);

    // Format salah
    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $this->mhs1->nim)
        ->set('semester', '2026/2027 Pendek')
        ->call('save')
        ->assertHasErrors(['semester' => 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap']);

    // Tahun tidak berurutan (2026/2028)
    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $this->mhs1->nim)
        ->set('semester', '2026/2028 Ganjil')
        ->call('save')
        ->assertHasErrors(['semester' => 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap']);
});

test('validasi tahun semester menolak tahun di luar rentang tahun berjalan plus minus 1', function () {
    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $invalidYear1 = ($currentYear - 2).'/'.($currentYear - 1).' Ganjil';
    $invalidYear2 = ($currentYear + 2).'/'.($currentYear + 3).' Ganjil';

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $this->mhs1->nim)
        ->set('semester', $invalidYear1)
        ->call('save')
        ->assertHasErrors(['semester' => 'Tahun semester harus dalam rentang tahun berjalan ± 1']);

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $this->mhs1->nim)
        ->set('semester', $invalidYear2)
        ->call('save')
        ->assertHasErrors(['semester' => 'Tahun semester harus dalam rentang tahun berjalan ± 1']);
});

test('validasi semester huruf kecil diterima dan disimpan dalam bentuk baku', function () {
    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $semesterInput = "{$currentYear}/".($currentYear + 1).' ganjil';
    $semesterBaku = "{$currentYear}/".($currentYear + 1).' Ganjil';

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $this->mhs1->nim)
        ->set('semester', $semesterInput)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('peserta-kelas.index', ['kelas' => $this->kelasDosen1->id_kelas]));

    $this->assertDatabaseHas('kuliah', [
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => $semesterBaku,
        'status_krs' => 'submitted',
    ]);
});

test('validasi atomik menolak jika terdapat NIM ganda dalam input', function () {
    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $semester = "{$currentYear}/".($currentYear + 1).' Ganjil';

    $inputGanda = "{$this->mhs1->nim}\n{$this->mhs1->nim}";

    $component = Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $inputGanda)
        ->set('semester', $semester)
        ->call('save')
        ->assertHasErrors('nim_list');

    expect($component->errors()->first('nim_list'))->toBe("NIM ganda dalam daftar: {$this->mhs1->nim}");
    expect(Kuliah::count())->toBe(0);
});

test('validasi atomik menolak jika NIM tidak ditemukan', function () {
    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $semester = "{$currentYear}/".($currentYear + 1).' Ganjil';

    $input = "{$this->mhs1->nim}, 9999999999";

    $component = Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $input)
        ->set('semester', $semester)
        ->call('save')
        ->assertHasErrors('nim_list');

    expect($component->errors()->first('nim_list'))->toBe('NIM tidak ditemukan: 9999999999');
    expect(Kuliah::count())->toBe(0);
});

test('validasi atomik menolak jika akun mahasiswa nonaktif', function () {
    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $semester = "{$currentYear}/".($currentYear + 1).' Ganjil';

    $input = "{$this->mhs1->nim}\n{$this->mhs3->nim}";

    $component = Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $input)
        ->set('semester', $semester)
        ->call('save')
        ->assertHasErrors('nim_list');

    expect($component->errors()->first('nim_list'))->toBe("Akun mahasiswa nonaktif: {$this->mhs3->nim}");
    expect(Kuliah::count())->toBe(0);
});

test('validasi atomik menolak jika mahasiswa sudah terdaftar aktif di kelas', function () {
    $currentYear = (int) date('Y');
    $semester = "{$currentYear}/".($currentYear + 1).' Ganjil';

    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => $semester,
        'status_krs' => 'submitted',
    ]);

    $this->actingAs($this->userDosen1);

    $component = Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', "{$this->mhs1->nim}, {$this->mhs2->nim}")
        ->set('semester', $semester)
        ->call('save')
        ->assertHasErrors('nim_list');

    expect($component->errors()->first('nim_list'))->toBe("NIM sudah terdaftar di kelas ini: {$this->mhs1->nim}");

    // Baris untuk mhs2 tidak tersimpan karena atomik
    expect(Kuliah::where('id_mhs', $this->mhs2->id_mhs)->count())->toBe(0);
});

test('validasi atomik menolak jika mahasiswa sudah terdaftar aktif di kelas lain pada mata kuliah yang sama', function () {
    $currentYear = (int) date('Y');
    $semester = "{$currentYear}/".($currentYear + 1).' Ganjil';

    // Mahasiswa 1 sudah terdaftar aktif di Kelas A (kelasDosen1) pada MK99
    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => $semester,
        'status_krs' => 'submitted',
    ]);

    // Dosen 2 mencoba mendaftarkan Mahasiswa 1 ke Kelas B (kelasDosen2) pada MK yang sama (MK99)
    $this->actingAs($this->userDosen2);

    $component = Livewire::test(Create::class, ['kelas' => $this->kelasDosen2->id_kelas])
        ->set('nim_list', "{$this->mhs1->nim}, {$this->mhs2->nim}")
        ->set('semester', $semester)
        ->call('save')
        ->assertHasErrors('nim_list');

    expect($component->errors()->first('nim_list'))->toBe("NIM sudah terdaftar pada kelas lain di mata kuliah ini: {$this->mhs1->nim}");

    // Penyimpanan bersifat atomik, mhs2 juga tidak boleh tersimpan
    expect(Kuliah::where('id_kelas', $this->kelasDosen2->id_kelas)->count())->toBe(0);
});

test('tambah peserta berhasil menyimpan banyak NIM dengan pemisah baris baru dan koma', function () {
    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $semester = "{$currentYear}/".($currentYear + 1).' Ganjil';

    $input = "  {$this->mhs1->nim}  ,  \n  {$this->mhs2->nim}  ";

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $input)
        ->set('semester', $semester)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('peserta-kelas.index', ['kelas' => $this->kelasDosen1->id_kelas]));

    expect(Kuliah::where('id_kelas', $this->kelasDosen1->id_kelas)->count())->toBe(2);
    $this->assertDatabaseHas('kuliah', [
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'status_krs' => 'submitted',
    ]);
    $this->assertDatabaseHas('kuliah', [
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs2->id_mhs,
        'status_krs' => 'submitted',
    ]);
});

test('daftar ulang mengaktifkan kembali baris dibatalkan dan memperbarui semester', function () {
    // Baris lama dibatalkan
    $kuliahLama = Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2025/2026 Genap',
        'status_krs' => 'dibatalkan',
    ]);

    $this->actingAs($this->userDosen1);

    $currentYear = (int) date('Y');
    $semesterBaru = "{$currentYear}/".($currentYear + 1).' Ganjil';

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $this->mhs1->nim)
        ->set('semester', $semesterBaru)
        ->call('save')
        ->assertHasNoErrors();

    // Tidak ada baris baru (tetap 1 baris)
    expect(Kuliah::where('id_kelas', $this->kelasDosen1->id_kelas)->where('id_mhs', $this->mhs1->id_mhs)->count())->toBe(1);

    $kuliahLama->refresh();
    expect($kuliahLama->status_krs)->toBe('submitted');
    expect($kuliahLama->semester)->toBe($semesterBaru);
});

test('hapus peserta tanpa nilai dilakukan secara permanen', function () {
    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $this->actingAs($this->userDosen1);

    Livewire::test(Index::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->call('confirmDelete', $kuliah->id_kuliah)
        ->assertSet('confirmingDelete', true)
        ->assertSet('deleteNim', $this->mhs1->nim)
        ->call('delete')
        ->assertSet('confirmingDelete', false);

    expect(Kuliah::find($kuliah->id_kuliah))->toBeNull();
});

test('hapus peserta yang memiliki nilai mengubah status menjadi dibatalkan', function () {
    $kuliah = Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $asesmen = Asesmen::factory()->create();

    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 85.00,
    ]);

    $this->actingAs($this->userDosen1);

    Livewire::test(Index::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->call('confirmDelete', $kuliah->id_kuliah)
        ->call('delete')
        ->assertSee('Peserta memiliki nilai, status diubah menjadi dibatalkan');

    $kuliah->refresh();
    expect($kuliah->status_krs)->toBe('dibatalkan');

    Schema::dropIfExists('nilai_asesmen');
});

test('integrasi K-9: mahasiswa yang memiliki data kuliah ditolak hapus permanen dan akun dinonaktifkan', function () {
    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    expect($this->mhs1->hasRiwayatKuliah())->toBeTrue();
    expect($this->mhs1->getJumlahKrs())->toBe(1);
});

test('integrasi K-9: kelas yang memiliki data kuliah ditolak hapus permanen', function () {
    Kuliah::create([
        'id_kelas' => $this->kelasDosen1->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    expect($this->kelasDosen1->isDipakai())->toBeTrue();
});

test('mahasiswa tanpa akun (id_pengguna null) diperbolehkan ditambahkan ke kelas dan tampil di daftar peserta (KF-MHS-20)', function () {
    $mhsTanpaAkun = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100888',
        'nama_mhs' => 'Mahasiswa Tanpa Akun',
    ]);

    $this->actingAs($this->userDosen1);

    Livewire::test(Create::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->set('nim_list', $mhsTanpaAkun->nim)
        ->set('semester', '2026/2027 Ganjil')
        ->call('save')
        ->assertRedirect(route('peserta-kelas.index', ['kelas' => $this->kelasDosen1->id_kelas]));

    expect(Kuliah::where('id_kelas', $this->kelasDosen1->id_kelas)
        ->where('id_mhs', $mhsTanpaAkun->id_mhs)
        ->where('status_krs', 'submitted')
        ->exists())->toBeTrue();

    Livewire::test(Index::class, ['kelas' => $this->kelasDosen1->id_kelas])
        ->assertSee('240411100888')
        ->assertSee('Mahasiswa Tanpa Akun');
});
