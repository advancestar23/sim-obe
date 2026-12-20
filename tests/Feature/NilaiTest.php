<?php

use App\Livewire\Nilai\Edit;
use App\Livewire\Nilai\Index;
use App\Livewire\Nilai\Input;
use App\Models\Asesmen;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\Matakuliah;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Admin user
    $this->adminUser = Pengguna::factory()->admin()->create();

    // Dosen Pengampu 1
    $this->userDosen1 = Pengguna::factory()->dosen()->create();
    $this->dosen1 = Dosen::factory()->create([
        'id_pengguna' => $this->userDosen1->id_pengguna,
        'nama_dosen' => 'Dr. Budi Santoso, M.Kom',
        'nip' => '198001012005011001',
    ]);

    // Dosen Pengampu 2 (Lain)
    $this->userDosen2 = Pengguna::factory()->dosen()->create();
    $this->dosen2 = Dosen::factory()->create([
        'id_pengguna' => $this->userDosen2->id_pengguna,
        'nama_dosen' => 'Siti Aminah, M.T',
        'nip' => '198502022010012002',
    ]);

    // Mahasiswa User
    $this->userMhs = Pengguna::factory()->mahasiswa()->create();
    $this->mhs1 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs->id_pengguna,
        'nim' => '200411100001',
        'nama_mhs' => 'Ahmad Dahlan',
    ]);

    $this->userMhs2 = Pengguna::factory()->mahasiswa()->create();
    $this->mhs2 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs2->id_pengguna,
        'nim' => '200411100002',
        'nama_mhs' => 'Bintang Pratama',
    ]);

    // CPL
    $this->cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Mampu merancang perangkat lunak',
    ]);

    // Mata Kuliah 1: Total bobot asesmen = 100 (Eligible)
    $this->mk100 = Matakuliah::create([
        'kode_mk' => 'SI100',
        'nama_mk' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen1->id_dosen,
    ]);

    $this->cpmk100 = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => $this->cpl->kode_cpl,
        'deskripsi_cpmk' => 'Mampu menganalisis kebutuhan sistem',
    ]);

    $this->mkCpmk100 = MkCpmk::create([
        'kode_mk' => $this->mk100->kode_mk,
        'kode_cpmk' => $this->cpmk100->kode_cpmk,
    ]);

    $this->asesmenTugas = Asesmen::create([
        'id_mk_cpmk' => $this->mkCpmk100->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 30.0,
    ]);

    $this->asesmenUts = Asesmen::create([
        'id_mk_cpmk' => $this->mkCpmk100->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 30.0,
    ]);

    $this->asesmenUas = Asesmen::create([
        'id_mk_cpmk' => $this->mkCpmk100->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 40.0,
    ]); // Total = 30 + 30 + 40 = 100%

    // Kelas Dosen 1 pada MK100
    $this->kelasEligible = Kelas::create([
        'kode_mk' => $this->mk100->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas A',
        'ruangan' => 'Lab 1',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:30:00',
    ]);

    // Mata Kuliah 2: Total bobot asesmen < 100 (Hidden MA-01)
    $this->mk90 = Matakuliah::create([
        'kode_mk' => 'SI090',
        'nama_mk' => 'Basis Data Lanjut',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen1->id_dosen,
    ]);

    $this->cpmk90 = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => $this->cpl->kode_cpl,
        'deskripsi_cpmk' => 'Mampu merancang basis data relasional',
    ]);

    $this->mkCpmk90 = MkCpmk::create([
        'kode_mk' => $this->mk90->kode_mk,
        'kode_cpmk' => $this->cpmk90->kode_cpmk,
    ]);

    $this->asesmen90 = Asesmen::create([
        'id_mk_cpmk' => $this->mkCpmk90->id_mk_cpmk,
        'teknik_penilaian' => 'uts',
        'bobot_persentase' => 90.0,
    ]); // Total = 90% (belum 100)

    // Kelas Dosen 1 pada MK90
    $this->kelasHidden = Kelas::create([
        'kode_mk' => $this->mk90->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'Kelas B',
        'ruangan' => 'Lab 2',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 13:00:00',
        'jam_selesai' => '2026-01-01 15:30:00',
    ]);

    // Peserta Kelas pada kelasEligible
    $this->kuliah1 = Kuliah::create([
        'id_kelas' => $this->kelasEligible->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $this->kuliah2 = Kuliah::create([
        'id_kelas' => $this->kelasEligible->id_kelas,
        'id_mhs' => $this->mhs2->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'submitted',
    ]);
});

test('guest diarahkan ke login saat mengakses halaman input nilai', function () {
    $this->get(route('nilai.index'))
        ->assertRedirect(route('login'));

    $this->get(route('nilai.input', ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]))
        ->assertRedirect(route('login'));

    $this->get(route('nilai.edit', ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk]))
        ->assertRedirect(route('login'));
});

test('admin dan mahasiswa ditolak saat mengakses halaman input nilai', function () {
    $this->actingAs($this->adminUser)
        ->get(route('nilai.index'))
        ->assertForbidden();

    $this->actingAs($this->userMhs)
        ->get(route('nilai.index'))
        ->assertForbidden();
});

test('dosen yang bukan pengampu kelas terkait ditolak mengakses form input dan edit', function () {
    $this->actingAs($this->userDosen2)
        ->get(route('nilai.input', ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]))
        ->assertForbidden();

    $this->actingAs($this->userDosen2)
        ->get(route('nilai.edit', ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk]))
        ->assertForbidden();
});

test('kelas dengan total bobot asesmen mk kurang dari 100 tersembunyi dan memicu peringatan kn-16', function () {
    Livewire::actingAs($this->userDosen1)
        ->test(Index::class)
        ->assertSee('Kelas A') // Kelas eligible muncul
        ->assertDontSeeHtml('<option value="'.$this->kelasHidden->id_kelas.'">') // Kelas hidden tidak ada di dropdown
        ->assertSee('Nilai belum dapat diinput untuk kelas berikut karena total bobot asesmen MK belum 100')
        ->assertSee('Kelas B')
        ->assertSee('Basis Data Lanjut')
        ->assertSee('Hubungi Dosen Koordinator MK.');
});

test('kelas tersembunyi sepenuhnya tidak dapat diakses langsung via route input atau edit', function () {
    $kuliahHidden = Kuliah::create([
        'id_kelas' => $this->kelasHidden->id_kelas,
        'id_mhs' => $this->mhs1->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $this->actingAs($this->userDosen1)
        ->get(route('nilai.input', ['kelas' => $this->kelasHidden->id_kelas, 'cpmk' => $this->cpmk90->kode_cpmk]))
        ->assertForbidden();

    $this->actingAs($this->userDosen1)
        ->get(route('nilai.edit', ['kuliah' => $kuliahHidden->id_kuliah, 'cpmk' => $this->cpmk90->kode_cpmk]))
        ->assertForbidden();
});

test('cpmk tanpa asesmen tidak muncul di dropdown cpmk', function () {
    // Buat CPMK baru tanpa asesmen pada MK100
    $cpmkKosong = Cpmk::create([
        'kode_cpmk' => 'CPMK019',
        'kode_cpl' => $this->cpl->kode_cpl,
        'deskripsi_cpmk' => 'CPMK tanpa asesmen',
    ]);
    MkCpmk::create([
        'kode_mk' => $this->mk100->kode_mk,
        'kode_cpmk' => $cpmkKosong->kode_cpmk,
    ]);

    Livewire::actingAs($this->userDosen1)
        ->test(Index::class, ['kelas' => $this->kelasEligible->id_kelas])
        ->assertSee($this->cpmk100->kode_cpmk)
        ->assertDontSeeHtml('<option value="'.$cpmkKosong->kode_cpmk.'">');
});

test('grid nilai hanya memuat mahasiswa berstatus submitted dan urut nim asc', function () {
    // Mahasiswa 3 dibatalkan
    $userMhs3 = Pengguna::factory()->mahasiswa()->create();
    $mhs3 = Mahasiswa::factory()->create([
        'id_pengguna' => $userMhs3->id_pengguna,
        'nim' => '200411100000', // NIM lebih kecil
        'nama_mhs' => 'Zulfa',
    ]);

    $kuliahBatal = Kuliah::create([
        'id_kelas' => $this->kelasEligible->id_kelas,
        'id_mhs' => $mhs3->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'dibatalkan',
    ]);

    Livewire::actingAs($this->userDosen1)
        ->test(Index::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->assertSee('200411100001')
        ->assertSee('200411100002')
        ->assertDontSee('200411100000') // Status dibatalkan tidak tampil
        ->assertSee('TUGAS (30%)')
        ->assertSee('UTS (30%)')
        ->assertSee('UAS (40%)')
        ->assertDontSee('Edit Nilai'); // Saat belum ada nilai, kolom aksi dan tombol edit disembunyikan
});

test('kolom aksi dan tombol edit muncul serta angka tampil bersih tanpa kotak saat sudah ada nilai', function () {
    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 85.0,
    ]);

    Livewire::actingAs($this->userDosen1)
        ->test(Index::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->assertSee('Aksi')
        ->assertSee('Edit Nilai')
        ->assertSee('85')
        ->assertDontSeeHtml('badge bg-light text-dark border');
});

test('dosen dapat menyimpan nilai secara massal pada form input', function () {
    Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '85.5')
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenUts->id_asesmen}", '90')
        ->set("nilaiInputs.{$this->kuliah2->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '78')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSessionHas('success', 'Data berhasil disimpan')
        ->assertRedirect(route('nilai.index', ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]));

    expect(NilaiAsesmen::count())->toBe(3);

    $nilai1 = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenTugas->id_asesmen)
        ->first();
    expect($nilai1)->not->toBeNull()
        ->and((float) $nilai1->nilai_angka)->toBe(85.5);

    // Sel yang tidak diisi tetap kosong (tidak disimpan di DB, bukan bernilai 0)
    $nilaiUas = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenUas->id_asesmen)
        ->first();
    expect($nilaiUas)->toBeNull();
});

test('simpan massal pada form input bersifat atomik jika ada nilai yang tidak valid', function () {
    $component = Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '85')
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenUts->id_asesmen}", '105') // Tidak valid > 100
        ->call('save')
        ->assertHasErrors(["nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenUts->id_asesmen}" => 'format nilai salah'])
        ->assertSee('format nilai salah');

    expect($component->get('errorMessage'))->toBe('format nilai salah');

    // Tidak ada nilai yang tersimpan (atomik)
    expect(NilaiAsesmen::count())->toBe(0);
});

test('simpan massal menolak nilai bukan angka', function () {
    Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}", 'abc')
        ->call('save')
        ->assertHasErrors(["nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}" => 'format nilai salah']);

    expect(NilaiAsesmen::count())->toBe(0);
});

test('sel yang sudah terisi di database terkunci dan tidak dapat diubah di form input', function () {
    // Nilai awal mahasiswa 1
    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 80.0,
    ]);

    $component = Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]);

    expect($component->get("isLocked.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}"))->toBeTrue()
        ->and($component->get("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}"))->toBe('80');

    // Coba modifikasi input yang terkunci dan simpan
    $component->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '99')
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenUts->id_asesmen}", '88')
        ->call('save')
        ->assertHasNoErrors();

    // Nilai tugas mahasiswa 1 tetap 80 (tidak berubah)
    $nilaiTugas = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenTugas->id_asesmen)
        ->first();
    expect((float) $nilaiTugas->nilai_angka)->toBe(80.0);

    // Nilai UTS tersimpan
    $nilaiUts = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenUts->id_asesmen)
        ->first();
    expect((float) $nilaiUts->nilai_angka)->toBe(88.0);
});

test('dosen dapat mengedit nilai satu mahasiswa dan mengisi sel kosong pada form edit', function () {
    // Nilai awal mahasiswa 1
    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 75.0,
    ]);

    Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->assertSee('Ahmad Dahlan')
        ->assertSee('200411100001')
        ->assertSet("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '75')
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '85') // Ubah nilai lama
        ->set("nilaiInputs.{$this->asesmenUts->id_asesmen}", '92.5') // Isi sel yang sebelumnya kosong
        ->call('save')
        ->assertHasNoErrors()
        ->assertSessionHas('success', 'Data berhasil disimpan')
        ->assertRedirect(route('nilai.index', ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]));

    $nilaiTugas = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenTugas->id_asesmen)
        ->first();
    expect((float) $nilaiTugas->nilai_angka)->toBe(85.0);

    $nilaiUts = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenUts->id_asesmen)
        ->first();
    expect((float) $nilaiUts->nilai_angka)->toBe(92.5);
});

test('mengosongkan nilai yang sudah terisi pada form edit ditolak dengan pesan nilai tidak boleh dikosongkan', function () {
    // Nilai awal mahasiswa 1
    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 80.0,
    ]);

    Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '') // Kosongkan sel terisi
        ->call('save')
        ->assertHasErrors(["nilaiInputs.{$this->asesmenTugas->id_asesmen}" => 'Nilai tidak boleh dikosongkan']);

    // Nilai di database tidak berubah atau terhapus
    $nilaiTugas = NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)
        ->where('id_asesmen', $this->asesmenTugas->id_asesmen)
        ->first();
    expect($nilaiTugas)->not->toBeNull()
        ->and((float) $nilaiTugas->nilai_angka)->toBe(80.0);
});

test('edit nilai menolak format nilai di luar rentang 0 sampai 100', function () {
    Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '-5')
        ->call('save')
        ->assertHasErrors(["nilaiInputs.{$this->asesmenTugas->id_asesmen}" => 'format nilai salah']);

    Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '150')
        ->call('save')
        ->assertHasErrors(["nilaiInputs.{$this->asesmenTugas->id_asesmen}" => 'format nilai salah']);
});

test('model asesmen dan kuliah hasNilai mendeteksi keberadaan data di nilai_asesmen', function () {
    expect($this->asesmenTugas->hasNilai())->toBeFalse()
        ->and($this->kuliah1->hasNilai())->toBeFalse();

    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 88.0,
    ]);

    expect($this->asesmenTugas->fresh()->hasNilai())->toBeTrue()
        ->and($this->kuliah1->fresh()->hasNilai())->toBeTrue();
});

test('simpan nilai ke kelas dosen lain ditolak', function () {
    // Properti identitas komponen dikunci agar tidak bisa dimanipulasi dari client
    $inputComponent = Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]);

    expect(fn () => $inputComponent->set('kelasId', $this->kelasHidden->id_kelas))
        ->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $inputComponent->set('cpmkId', $this->cpmk90->kode_cpmk))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    // Pengecekan ulang di save(): kelas dialihkan ke dosen lain setelah form dibuka -> ditolak 403
    $this->kelasEligible->update(['id_dosen' => $this->dosen2->id_dosen]);

    $inputComponent
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '85')
        ->call('save')
        ->assertForbidden();

    expect(NilaiAsesmen::count())->toBe(0);

    // Kembalikan kepemilikan kelas untuk menguji Edit
    $this->kelasEligible->update(['id_dosen' => $this->dosen1->id_dosen]);

    $editComponent = Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk]);

    expect(fn () => $editComponent->set('kuliahId', $this->kuliah2->id_kuliah))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    $this->kelasEligible->update(['id_dosen' => $this->dosen2->id_dosen]);

    $editComponent
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '90')
        ->call('save')
        ->assertForbidden();

    expect(NilaiAsesmen::count())->toBe(0);
});

test('bobot bukan 100 ditolak saat simpan dan edit nilai', function () {
    $inputComponent = Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk]);

    // Ubah total bobot MK menjadi != 100 setelah form dibuka
    $this->asesmenUas->update(['bobot_persentase' => 10.0]);

    $inputComponent
        ->set("nilaiInputs.{$this->kuliah1->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '85')
        ->call('save')
        ->assertForbidden();

    expect(NilaiAsesmen::count())->toBe(0);

    // Kembalikan bobot menjadi 100 untuk menguji Edit
    $this->asesmenUas->update(['bobot_persentase' => 40.0]);

    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 75.0,
    ]);

    $editComponent = Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk]);

    $this->asesmenUas->update(['bobot_persentase' => 10.0]);

    $editComponent
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '95')
        ->call('save')
        ->assertForbidden();

    expect((float) NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)->first()->nilai_angka)->toBe(75.0);
});

test('peserta dibatalkan ditolak saat simpan dan edit nilai', function () {
    $userMhsBatal = Pengguna::factory()->mahasiswa()->create();
    $mhsBatal = Mahasiswa::factory()->create([
        'id_pengguna' => $userMhsBatal->id_pengguna,
        'nim' => '200411100099',
        'nama_mhs' => 'Peserta Dibatalkan',
    ]);
    $kuliahBatal = Kuliah::create([
        'id_kelas' => $this->kelasEligible->id_kelas,
        'id_mhs' => $mhsBatal->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'dibatalkan',
    ]);

    // Input: menyisipkan nilai untuk peserta berstatus dibatalkan ditolak 403
    Livewire::actingAs($this->userDosen1)
        ->test(Input::class, ['kelas' => $this->kelasEligible->id_kelas, 'cpmk' => $this->cpmk100->kode_cpmk])
        ->set("nilaiInputs.{$kuliahBatal->id_kuliah}.{$this->asesmenTugas->id_asesmen}", '88')
        ->call('save')
        ->assertForbidden();

    expect(NilaiAsesmen::count())->toBe(0);

    // Edit: akses langsung peserta dibatalkan ditolak 403
    $this->actingAs($this->userDosen1)
        ->get(route('nilai.edit', ['kuliah' => $kuliahBatal->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk]))
        ->assertForbidden();

    // Edit: peserta berubah menjadi dibatalkan sebelum save() ditolak 403
    NilaiAsesmen::create([
        'id_asesmen' => $this->asesmenTugas->id_asesmen,
        'id_kuliah' => $this->kuliah1->id_kuliah,
        'nilai_angka' => 70.0,
    ]);

    $editComponent = Livewire::actingAs($this->userDosen1)
        ->test(Edit::class, ['kuliah' => $this->kuliah1->id_kuliah, 'cpmk' => $this->cpmk100->kode_cpmk]);

    $this->kuliah1->update(['status_krs' => 'dibatalkan']);

    $editComponent
        ->set("nilaiInputs.{$this->asesmenTugas->id_asesmen}", '91')
        ->call('save')
        ->assertForbidden();

    expect((float) NilaiAsesmen::where('id_kuliah', $this->kuliah1->id_kuliah)->first()->nilai_angka)->toBe(70.0);
});
