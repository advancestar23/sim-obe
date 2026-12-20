<?php

use App\Livewire\Cpmk\Create as CpmkCreate;
use App\Livewire\Cpmk\Index as CpmkIndex;
use App\Livewire\SubCpmk\Create as SubCpmkCreate;
use App\Livewire\SubCpmk\Edit as SubCpmkEdit;
use App\Livewire\SubCpmk\Index as SubCpmkIndex;
use App\Models\Asesmen;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use App\Models\Pengguna;
use App\Models\SubCpmk;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = Pengguna::factory()->admin()->create([
        'username' => 'admin@sim-obe.ac.id',
    ]);

    $this->dosenUser = Pengguna::factory()->dosen()->create([
        'username' => 'koordinator@sim-obe.ac.id',
    ]);

    $this->dosenKoordinator = Dosen::factory()->create([
        'id_pengguna' => $this->dosenUser->id_pengguna,
        'nama_dosen' => 'Dr. Koordinator MK, M.Kom',
    ]);

    $this->mk = Matakuliah::create([
        'kode_mk' => 'SI101',
        'nama_mk' => 'Sistem Informasi Manajemen',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenKoordinator->id_dosen,
    ]);

    $this->cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Mampu menganalisis sistem',
    ]);

    MkCpl::create([
        'kode_mk' => 'SI101',
        'kode_cpl' => 'CPL01',
    ]);
});

test('soft delete CPMK menggunakan satu nilai waktu identik untuk cpmk, asesmen aktif, dan sub_cpmk aktif (KF-TRH-01)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Pertama',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'SI101',
        'kode_cpmk' => 'CPMK011',
    ]);

    $asesmen1 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 50.0,
    ]);

    $subCpmk1 = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator 1',
    ]);

    // Berikan nilai agar menjadi soft delete
    $kelas = Kelas::factory()->create([
        'kode_mk' => 'SI101',
        'id_dosen' => $this->dosenKoordinator->id_dosen,
    ]);
    $mhsUser = Pengguna::factory()->mahasiswa()->create();
    $mhs = Mahasiswa::factory()->create(['id_pengguna' => $mhsUser->id_pengguna]);
    $kuliah = Kuliah::create([
        'id_kelas' => $kelas->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '5',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen1->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 85.0,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->call('confirmDelete', $mkCpmk->id_mk_cpmk)
        ->call('delete')
        ->assertSee('Data berhasil dihapus');

    $mkCpmkFresh = MkCpmk::withTrashed()->find($mkCpmk->id_mk_cpmk);
    $asesmenFresh = Asesmen::withTrashed()->find($asesmen1->id_asesmen);
    $subCpmkFresh = SubCpmk::withTrashed()->find($subCpmk1->id_sub_cpmk);

    expect($mkCpmkFresh->trashed())->toBeTrue()
        ->and($asesmenFresh->trashed())->toBeTrue()
        ->and($subCpmkFresh->trashed())->toBeTrue();

    // Waktu identik sampai tingkat detik
    $cpmkDeletedAt = $mkCpmkFresh->deleted_at->toDateTimeString();
    $asesmenDeletedAt = $asesmenFresh->deleted_at->toDateTimeString();
    $subCpmkDeletedAt = $subCpmkFresh->deleted_at->toDateTimeString();

    expect($cpmkDeletedAt)->toBe($asesmenDeletedAt)
        ->and($cpmkDeletedAt)->toBe($subCpmkDeletedAt);
});

test('soft delete CPMK tidak mengubah deleted_at sub_cpmk yang sudah terhapus lebih dulu (KF-TRH-01)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Pertama',
    ]);
    $mkCpmk = MkCpmk::create([
        'kode_mk' => 'SI101',
        'kode_cpmk' => 'CPMK011',
    ]);

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 50.0,
    ]);

    $waktuLama = Carbon::now()->subHours(5);
    $subCpmkTerhapusLebihDulu = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Lama',
    ]);
    DB::table('sub_cpmk')->where('id_sub_cpmk', $subCpmkTerhapusLebihDulu->id_sub_cpmk)->update(['deleted_at' => $waktuLama]);

    $subCpmkAktif = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Indikator Baru',
    ]);

    // Berikan nilai
    $kelas = Kelas::factory()->create([
        'kode_mk' => 'SI101',
        'id_dosen' => $this->dosenKoordinator->id_dosen,
    ]);
    $mhsUser = Pengguna::factory()->mahasiswa()->create();
    $mhs = Mahasiswa::factory()->create(['id_pengguna' => $mhsUser->id_pengguna]);
    $kuliah = Kuliah::create([
        'id_kelas' => $kelas->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '5',
        'status_krs' => 'submitted',
    ]);
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 90.0,
    ]);

    $this->actingAs($this->dosenUser);

    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->call('confirmDelete', $mkCpmk->id_mk_cpmk)
        ->call('delete');

    $subLamaFresh = SubCpmk::withTrashed()->find($subCpmkTerhapusLebihDulu->id_sub_cpmk);
    $subBaruFresh = SubCpmk::withTrashed()->find($subCpmkAktif->id_sub_cpmk);
    $mkCpmkFresh = MkCpmk::withTrashed()->find($mkCpmk->id_mk_cpmk);

    expect($subLamaFresh->deleted_at->toDateTimeString())->toBe($waktuLama->toDateTimeString())
        ->and($subBaruFresh->deleted_at->toDateTimeString())->toBe($mkCpmkFresh->deleted_at->toDateTimeString());
});

test('tab Aktif dan Terhapus memisahkan data CPMK dan menampilkan pesan kosong yang benar (KF-TRH-02)', function () {
    $cpmkAktif = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Aktif',
    ]);
    MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);

    $cpmkTerhapus = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Terhapus',
    ]);
    $mkCpmkTerhapus = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK012']);
    $mkCpmkTerhapus->delete();

    $this->actingAs($this->dosenUser);

    // Di tab Aktif: hanya melihat CPMK011
    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'aktif')
        ->assertSee('CPMK011')
        ->assertDontSee('CPMK012');

    // Di tab Terhapus: hanya melihat CPMK012
    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->assertSee('CPMK012')
        ->assertDontSee('CPMK011')
        ->assertSee('Pulihkan')
        ->assertSee('Hapus Permanen');

    // Jika tab terhapus kosong
    $mkCpmkTerhapus->forceDelete();
    $cpmkTerhapus->delete();
    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->assertSee('Tidak ada data terhapus.');
});

test('pemulihan CPMK ditolak jika kode_cpl tidak terdaftar pada mk_cpl (KF-TRH-03)', function () {
    $cplLain = Cpl::create([
        'kode_cpl' => 'CPL99',
        'deskripsi_cpl' => 'CPL Tidak Terdaftar di MK',
    ]);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK991',
        'kode_cpl' => 'CPL99',
        'deskripsi_cpmk' => 'CPMK dengan CPL Hilang',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK991']);
    $mkCpmk->delete();

    $this->actingAs($this->dosenUser);

    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->call('confirmRestore', $mkCpmk->id_mk_cpmk)
        ->call('restore')
        ->assertSee('MK ini belum memiliki CPL. Hubungi Admin.');

    $mkCpmkFresh = MkCpmk::withTrashed()->find($mkCpmk->id_mk_cpmk);
    expect($mkCpmkFresh->trashed())->toBeTrue();
});

test('pemulihan CPMK sukses memulihkan asesmen dan sub_cpmk dengan deleted_at sama persis dan menyisakan yang beda (KF-TRH-03)', function () {
    $waktuBersama = Carbon::now()->subDays(2);
    $waktuLain = Carbon::now()->subDays(5);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK yang akan dipulihkan',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    DB::table('mk_cpmk')->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->update(['deleted_at' => $waktuBersama]);

    $asesmen1 = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 40.0,
    ]);
    DB::table('asesmen')->where('id_asesmen', $asesmen1->id_asesmen)->update(['deleted_at' => $waktuBersama]);

    $subCpmk1 = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Sub-CPMK terhapus bersamaan',
    ]);
    DB::table('sub_cpmk')->where('id_sub_cpmk', $subCpmk1->id_sub_cpmk)->update(['deleted_at' => $waktuBersama]);

    $subCpmk2 = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Sub-CPMK terhapus lebih dulu',
    ]);
    DB::table('sub_cpmk')->where('id_sub_cpmk', $subCpmk2->id_sub_cpmk)->update(['deleted_at' => $waktuLain]);

    $this->actingAs($this->dosenUser);

    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->call('confirmRestore', $mkCpmk->id_mk_cpmk)
        ->assertSee('Pulihkan CPMK CPMK011? CPMK dan asesmennya akan kembali aktif dan dihitung dalam total bobot MK.')
        ->call('restore')
        ->assertSee('CPMK011 berhasil dipulihkan beserta 1 asesmen dan 1 Sub-CPMK.');

    expect(MkCpmk::find($mkCpmk->id_mk_cpmk))->not->toBeNull()
        ->and(Asesmen::find($asesmen1->id_asesmen))->not->toBeNull()
        ->and(SubCpmk::find($subCpmk1->id_sub_cpmk))->not->toBeNull()
        ->and(SubCpmk::onlyTrashed()->find($subCpmk2->id_sub_cpmk))->not->toBeNull();
});

test('hapus permanen CPMK memvalidasi kode CPMK persis dan menghapus nilai_asesmen, asesmen, dan sub_cpmk (KF-TRH-04)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Terhapus',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    $mkCpmk->delete();

    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'uas',
        'bobot_persentase' => 50.0,
    ]);
    $asesmen->delete();

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator',
    ]);
    $subCpmk->delete();

    $kelas = Kelas::factory()->create([
        'kode_mk' => 'SI101',
        'id_dosen' => $this->dosenKoordinator->id_dosen,
    ]);
    $mhsUser = Pengguna::factory()->mahasiswa()->create();
    $mhs = Mahasiswa::factory()->create(['id_pengguna' => $mhsUser->id_pengguna]);
    $kuliah = Kuliah::create([
        'id_kelas' => $kelas->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '5',
        'status_krs' => 'submitted',
    ]);
    $nilai = NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 77.0,
    ]);

    $this->actingAs($this->dosenUser);

    $component = Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->call('confirmForceDelete', $mkCpmk->id_mk_cpmk)
        ->assertSee('Hapus permanen CPMK CPMK011? Seluruh asesmen, Sub-CPMK, dan 1 nilai mahasiswa pada CPMK ini akan dihapus permanen dan tidak dapat dipulihkan. Ketik kode CPMK untuk melanjutkan.');

    // Jika ketikan kode salah
    $component->set('forceDeleteConfirmationCode', 'SALAH')
        ->call('forceDelete')
        ->assertHasErrors(['forceDeleteCode']);

    expect(MkCpmk::withTrashed()->find($mkCpmk->id_mk_cpmk))->not->toBeNull();

    // Jika ketikan kode cocok
    $component->set('forceDeleteConfirmationCode', 'CPMK011')
        ->call('forceDelete')
        ->assertSee('Data berhasil dihapus permanen.');

    expect(MkCpmk::withTrashed()->find($mkCpmk->id_mk_cpmk))->toBeNull()
        ->and(Cpmk::find('CPMK011'))->toBeNull()
        ->and(Asesmen::withTrashed()->find($asesmen->id_asesmen))->toBeNull()
        ->and(SubCpmk::withTrashed()->find($subCpmk->id_sub_cpmk))->toBeNull()
        ->and(NilaiAsesmen::find($nilai->id_nilai))->toBeNull();
});

test('tab Terhapus pada Sub-CPMK menyembunyikan Sub-CPMK yang CPMK induknya terhapus (KF-TRH-05)', function () {
    $cpmkIndukTerhapus = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Terhapus',
    ]);
    $mkCpmkIndukTerhapus = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    $mkCpmkIndukTerhapus->delete();

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmkIndukTerhapus->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Sub',
    ]);
    $subCpmk->delete();

    $this->actingAs($this->dosenUser);

    // Dosen membuka kelola Sub-CPMK, dropdown CPMK hanya memuat CPMK aktif
    Livewire::test(SubCpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->assertDontSee('Sub-CPMK0111');
});

test('pemulihan Sub-CPMK ditolak jika CPMK induk masih terhapus dan sukses jika CPMK induk aktif (KF-TRH-06)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Induk',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    $mkCpmk->delete();

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Sub',
    ]);
    $subCpmk->delete();

    $this->actingAs($this->dosenUser);

    // Coba pulihkan saat CPMK induk masih terhapus -> ditolak
    Livewire::test(SubCpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->call('restore', $subCpmk->id_sub_cpmk)
        ->assertSee('Sub-CPMK tidak dapat dipulihkan karena CPMK induknya masih terhapus. Pulihkan CPMK terlebih dahulu.');

    expect(SubCpmk::withTrashed()->find($subCpmk->id_sub_cpmk)->trashed())->toBeTrue();

    // Pulihkan CPMK induknya terlebih dahulu
    $mkCpmk->restore();

    // Pulihkan Sub-CPMK saat CPMK induk sudah aktif -> sukses tanpa dialog
    Livewire::test(SubCpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->call('restore', $subCpmk->id_sub_cpmk)
        ->assertSee('Data berhasil dipulihkan.');

    expect(SubCpmk::find($subCpmk->id_sub_cpmk))->not->toBeNull();
});

test('hapus permanen Sub-CPMK dengan konfirmasi Ya/Tidak menghapus data secara permanen (KF-TRH-07)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Induk Aktif',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Terhapus',
    ]);
    $subCpmk->delete();

    $this->actingAs($this->dosenUser);

    Livewire::test(SubCpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('selectedCpmk', 'CPMK011')
        ->set('tab', 'terhapus')
        ->call('confirmForceDelete', $subCpmk->id_sub_cpmk)
        ->assertSee('Hapus permanen Sub-CPMK Sub-CPMK0111? Data tidak dapat dipulihkan.')
        ->call('forceDelete')
        ->assertSee('Data berhasil dihapus permanen.');

    expect(SubCpmk::withTrashed()->find($subCpmk->id_sub_cpmk))->toBeNull();
});

test('tambah CPMK ditolak jika kodenya bentrok dengan baris soft delete (KF-TRH-08)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Sudah Dihapus',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    $mkCpmk->delete();

    $this->actingAs($this->dosenUser);

    Livewire::test(CpmkCreate::class, ['mk' => 'SI101'])
        ->set('kode_cpl', 'CPL01')
        ->set('kode_cpmk', 'CPMK011')
        ->set('deskripsi_cpmk', 'Mencoba membuat CPMK dengan kode yang sama')
        ->set('asesmens', [
            ['teknik_penilaian' => 'tugas', 'bobot_persentase' => 20],
        ])
        ->call('save')
        ->assertHasErrors(['general' => 'Kode CPMK011 sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu.']);
});

test('tambah Sub-CPMK ditolak jika kodenya bentrok dengan baris soft delete (KF-TRH-08)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Induk',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Lama',
    ]);
    $subCpmk->delete();

    $this->actingAs($this->dosenUser);

    Livewire::test(SubCpmkCreate::class, ['mk_cpmk' => $mkCpmk->id_mk_cpmk])
        ->set('kode_sub_cpmk', 'Sub-CPMK0111')
        ->set('indikator', 'Indikator Baru Bentrok')
        ->call('save')
        ->assertHasErrors(['indikator' => 'Kode Sub-CPMK0111 sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu.']);
});

test('kunci kode_sub_cpmk saat Edit Sub-CPMK ditegakkan di sisi server (KF-TRH-09)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Induk',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Awal',
    ]);

    $this->actingAs($this->dosenUser);

    // Coba ganti kode_sub_cpmk lewat form edit
    Livewire::test(SubCpmkEdit::class, ['subcpmk' => $subCpmk->id_sub_cpmk])
        ->set('kode_sub_cpmk', 'Sub-CPMK9999')
        ->set('indikator', 'Indikator Diperbarui')
        ->call('save');

    $subCpmkFresh = SubCpmk::find($subCpmk->id_sub_cpmk);
    expect($subCpmkFresh)->not->toBeNull()
        ->and($subCpmkFresh->kode_sub_cpmk)->toBe('Sub-CPMK0111')
        ->and($subCpmkFresh->indikator)->toBe('Indikator Diperbarui')
        ->and(SubCpmk::where('kode_sub_cpmk', 'Sub-CPMK9999')->first())->toBeNull();
});

test('otorisasi server side menolak aktor yang tidak berhak pada aksi pulihkan dan hapus permanen (Aktor & Hak Akses)', function () {
    $dosenLainUser = Pengguna::factory()->dosen()->create();
    $dosenLain = Dosen::factory()->create([
        'id_pengguna' => $dosenLainUser->id_pengguna,
    ]);

    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    $mkCpmk->delete();

    $subCpmk = SubCpmk::create([
        'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator',
    ]);
    $subCpmk->delete();

    // Admin mencoba akses halaman Kelola CPMK dan Sub-CPMK -> Forbidden (403)
    $this->actingAs($this->admin);
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('cpmk.create'))->assertForbidden();
    $this->get(route('cpmk.edit', $mkCpmk->id_mk_cpmk))->assertForbidden();
    $this->get(route('subcpmk.index'))->assertForbidden();

    // Dosen tanpa MK koordinasi mencoba akses CPMK & Sub-CPMK -> Forbidden
    $this->actingAs($dosenLainUser);
    $this->get(route('cpmk.index'))->assertForbidden();
    $this->get(route('subcpmk.index'))->assertForbidden();

    // Dosen koordinator MK lain (SI102) ditolak saat memanggil aksi pulihkan/hapus permanen pada CPMK SI101
    Matakuliah::create([
        'kode_mk' => 'SI102',
        'nama_mk' => 'MK Lain',
        'sks' => 3,
        'id_dosen_kordinator' => $dosenLain->id_dosen,
    ]);

    Livewire::actingAs($dosenLainUser)
        ->test(CpmkIndex::class)
        ->call('confirmRestore', $mkCpmk->id_mk_cpmk)
        ->assertForbidden();

    Livewire::actingAs($dosenLainUser)
        ->test(CpmkIndex::class)
        ->call('confirmForceDelete', $mkCpmk->id_mk_cpmk)
        ->assertForbidden();
});

test('kegagalan sistem di tengah transaksi memicu rollback penuh dan menampilkan pesan error (KF-TRH-10)', function () {
    $cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK Terhapus',
    ]);
    $mkCpmk = MkCpmk::create(['kode_mk' => 'SI101', 'kode_cpmk' => 'CPMK011']);
    $mkCpmk->delete();

    $this->actingAs($this->dosenUser);

    // Simulasikan kegagalan sistem saat restore berlangsung
    MkCpmk::restoring(function () {
        throw new Exception('Database crash simulation');
    });

    Livewire::test(CpmkIndex::class)
        ->set('selectedMk', 'SI101')
        ->set('tab', 'terhapus')
        ->call('confirmRestore', $mkCpmk->id_mk_cpmk)
        ->call('restore')
        ->assertSee('Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi.');

    // Verifikasi bahwa pemetaan MK-CPMK tetap terhapus (rollback penuh)
    expect(MkCpmk::withTrashed()->find($mkCpmk->id_mk_cpmk)->trashed())->toBeTrue();
});
