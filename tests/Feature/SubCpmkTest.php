<?php

use App\Livewire\SubCpmk\Create;
use App\Livewire\SubCpmk\Edit;
use App\Livewire\SubCpmk\Index;
use App\Models\Asesmen;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kuliah;
use App\Models\Matakuliah;
use App\Models\MkCpl;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use App\Models\Pengguna;
use App\Models\SubCpmk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Setup Dosen Koordinator & MK Default
    $this->userKoordinator = Pengguna::factory()->dosen()->create([
        'username' => 'koordinator@sim-obe.ac.id',
    ]);
    $this->dosenKoordinator = Dosen::factory()->create([
        'id_pengguna' => $this->userKoordinator->id_pengguna,
        'nama_dosen' => 'Dr. Koordinator, M.Kom',
    ]);

    $this->cpl = Cpl::create([
        'kode_cpl' => 'CPL01',
        'deskripsi_cpl' => 'Mampu menerapkan pemikiran logis',
    ]);

    $this->mk = Matakuliah::create([
        'kode_mk' => 'MK01',
        'nama_mk' => 'Algoritma & Pemrograman',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenKoordinator->id_dosen,
    ]);

    MkCpl::create([
        'kode_mk' => 'MK01',
        'kode_cpl' => 'CPL01',
    ]);

    $this->cpmk = Cpmk::create([
        'kode_cpmk' => 'CPMK011',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'Mampu menyusun algoritma dasar',
    ]);

    $this->mkCpmk = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK011',
    ]);
});

test('guest cannot access sub-cpmk pages (KF-SUB-01)', function () {
    $this->get(route('subcpmk.index'))->assertRedirect(route('login'));
    $this->get(route('subcpmk.create', ['cpmk' => 'CPMK011']))->assertRedirect(route('login'));
    $this->get(route('subcpmk.edit', 'Sub-CPMK0111'))->assertRedirect(route('login'));
});

test('admin and mahasiswa cannot access sub-cpmk pages (KF-SUB-01)', function () {
    $admin = Pengguna::factory()->admin()->create();
    $mhs = Pengguna::factory()->mahasiswa()->create();

    $this->actingAs($admin);
    $this->get(route('subcpmk.index'))->assertForbidden();
    $this->get(route('subcpmk.create', ['cpmk' => 'CPMK011']))->assertForbidden();

    $this->actingAs($mhs);
    $this->get(route('subcpmk.index'))->assertForbidden();
    $this->get(route('subcpmk.create', ['cpmk' => 'CPMK011']))->assertForbidden();
});

test('dosen without coordinated MK cannot access sub-cpmk pages (KF-SUB-01)', function () {
    $dosenUser = Pengguna::factory()->dosen()->create();
    Dosen::factory()->create(['id_pengguna' => $dosenUser->id_pengguna]);

    $this->actingAs($dosenUser);
    $this->get(route('subcpmk.index'))->assertForbidden();
});

test('dosen koordinator can view index and only sees their coordinated MKs in dropdown (KF-SUB-01, KF-SUB-12)', function () {
    // Buat dosen lain dengan MK lain
    $dosenLain = Dosen::factory()->create();
    $mkLain = Matakuliah::create([
        'kode_mk' => 'MK99',
        'nama_mk' => 'Mata Kuliah Dosen Lain',
        'sks' => 2,
        'id_dosen_kordinator' => $dosenLain->id_dosen,
    ]);

    $this->actingAs($this->userKoordinator);

    $this->get(route('subcpmk.index'))
        ->assertOk()
        ->assertSee('Kelola Indikator Sub-CPMK')
        ->assertSee('MK01 - Algoritma & Pemrograman (3 SKS)')
        ->assertDontSee('MK99 - Mata Kuliah Dosen Lain');
});

test('dropdown cpmk only shows active CPMKs on the selected MK (KF-SUB-02)', function () {
    $cpmkSoftDeleted = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK yang sudah dihapus soft delete',
    ]);
    $mkCpmkSoftDeleted = MkCpmk::create([
        'kode_mk' => 'MK01',
        'kode_cpmk' => 'CPMK012',
    ]);
    $mkCpmkSoftDeleted->delete();

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01'])
        ->assertSee('CPMK011: Mampu menyusun algoritma dasar')
        ->assertDontSee('CPMK012: CPMK yang sudah dihapus soft delete');
});

test('sub-cpmk list only displays active sub-cpmk (KF-SUB-03)', function () {
    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator Aktif 1',
    ]);

    $subSoftDeleted = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Indikator Soft Deleted',
    ]);
    $subSoftDeleted->delete();

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011'])
        ->assertSee('Sub-CPMK0111')
        ->assertSee('Indikator Aktif 1')
        ->assertDontSee('Indikator Soft Deleted')
        ->assertSee('1 Indikator');
});

test('dosen koordinator can search sub-cpmk by code and indikator', function () {
    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Mampu membuat pseudocode percabangan',
    ]);
    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Mampu mengimplementasikan perulangan loop',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011'])
        ->set('search', 'percabangan')
        ->assertSee('Sub-CPMK0111')
        ->assertDontSee('Sub-CPMK0112')
        ->set('search', 'Sub-CPMK0112')
        ->assertSee('Sub-CPMK0112')
        ->assertDontSee('Sub-CPMK0111');
});

test('create form renders correctly without bobot, bentuk evaluasi, or kode input (KF-SUB-04, KF-SUB-13)', function () {
    $this->actingAs($this->userKoordinator);

    $this->get(route('subcpmk.create', ['cpmk' => 'CPMK011']))
        ->assertOk()
        ->assertSee('Tambah Indikator Sub-CPMK Baru')
        ->assertSee('Formulir Spesifikasi Indikator')
        ->assertSee('Rumusan Indikator')
        ->assertSee('Kembali ke Daftar Sub-CPMK')
        ->assertDontSee('Bobot (%)')
        ->assertDontSee('Bentuk Evaluasi');
});

test('create validation fails when indikator is empty (KF-SUB-05)', function () {
    $this->actingAs($this->userKoordinator);

    Livewire::test(Create::class, ['cpmk' => 'CPMK011'])
        ->set('indikator', '')
        ->call('save')
        ->assertHasErrors(['indikator' => 'required'])
        ->assertSee('Data tidak boleh kosong');

    expect(SubCpmk::count())->toBe(0);
});

test('create generates auto code Sub-CPMK sequentially (KF-SUB-06, KF-SUB-11)', function () {
    $this->actingAs($this->userKoordinator);

    // Pembuatan pertama -> Sub-CPMK0111
    Livewire::test(Create::class, ['cpmk' => 'CPMK011'])
        ->set('indikator', 'Mahasiswa mampu memahami tipe data primitif')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('subcpmk.index', ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']));

    expect(SubCpmk::where('kode_sub_cpmk', 'Sub-CPMK0111')->exists())->toBeTrue();

    // Pembuatan kedua -> Sub-CPMK0112
    Livewire::test(Create::class, ['cpmk' => 'CPMK011'])
        ->set('indikator', 'Mahasiswa mampu mendeklarasikan variabel')
        ->call('save')
        ->assertHasNoErrors();

    expect(SubCpmk::where('kode_sub_cpmk', 'Sub-CPMK0112')->exists())->toBeTrue();
    expect(SubCpmk::count())->toBe(2);
});

test('create reuses permanently deleted highest code (KF-SUB-09, KF-SUB-11)', function () {
    $this->actingAs($this->userKoordinator);

    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator 1',
    ]);
    $sub2 = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Indikator 2',
    ]);

    // Hapus permanen nomor tertinggi (Sub-CPMK0112)
    $sub2->forceDelete();

    // Tambah baru -> harus memakai kembali Sub-CPMK0112
    Livewire::test(Create::class, ['cpmk' => 'CPMK011'])
        ->set('indikator', 'Indikator Baru Pengganti 2')
        ->call('save')
        ->assertHasNoErrors();

    expect(SubCpmk::where('kode_sub_cpmk', 'Sub-CPMK0112')->first()?->indikator)
        ->toBe('Indikator Baru Pengganti 2');
});

test('create does not reuse soft deleted code (KF-SUB-09, KF-SUB-11)', function () {
    $this->actingAs($this->userKoordinator);

    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator 1',
    ]);
    $sub2 = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Indikator 2',
    ]);

    // Soft delete nomor 2
    $sub2->delete();

    // Tambah baru -> harus menghasilkan Sub-CPMK0113 (tidak memakai ulang kode soft-delete)
    Livewire::test(Create::class, ['cpmk' => 'CPMK011'])
        ->set('indikator', 'Indikator 3')
        ->call('save')
        ->assertHasNoErrors();

    expect(SubCpmk::where('kode_sub_cpmk', 'Sub-CPMK0113')->exists())->toBeTrue();
});

test('create rejects when sequence limit reaches 9 (KF-SUB-11)', function () {
    $this->actingAs($this->userKoordinator);

    // Buat Sub-CPMK0111 s.d. Sub-CPMK0119
    for ($i = 1; $i <= 9; $i++) {
        SubCpmk::create([
            'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
            'kode_sub_cpmk' => 'Sub-CPMK011'.$i,
            'indikator' => 'Indikator '.$i,
        ]);
    }

    Livewire::test(Create::class, ['cpmk' => 'CPMK011'])
        ->set('indikator', 'Indikator ke-10 yang melebihi batas')
        ->call('save')
        ->assertHasErrors(['indikator'])
        ->assertSee('Jumlah Sub-CPMK untuk CPMK ini sudah mencapai batas kode (9)');

    expect(SubCpmk::count())->toBe(9);
});

test('dosen koordinator cannot create sub-cpmk for an MK they do not coordinate (KF-SUB-01)', function () {
    $dosenLain = Dosen::factory()->create();
    $mkLain = Matakuliah::create([
        'kode_mk' => 'MK88',
        'nama_mk' => 'MK Dosen Lain',
        'sks' => 3,
        'id_dosen_kordinator' => $dosenLain->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK88', 'kode_cpl' => 'CPL01']);
    $cpmkLain = Cpmk::create([
        'kode_cpmk' => 'CPMK012',
        'kode_cpl' => 'CPL01',
        'deskripsi_cpmk' => 'CPMK MK Lain',
    ]);
    MkCpmk::create(['kode_mk' => 'MK88', 'kode_cpmk' => 'CPMK012']);

    $this->actingAs($this->userKoordinator);

    $this->get(route('subcpmk.create', ['cpmk' => 'CPMK012']))->assertForbidden();
});

test('edit form renders with locked read-only code (KF-SUB-07, KF-SUB-14)', function () {
    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Rumusan lama yang spesifik',
    ]);

    $this->actingAs($this->userKoordinator);

    $this->get(route('subcpmk.edit', $sub->id_sub_cpmk))
        ->assertOk()
        ->assertSee('Edit Indikator Sub-CPMK')
        ->assertSee('Sub-CPMK0111')
        ->assertSee('Terkunci (Kode Sub-CPMK tidak dapat diubah)')
        ->assertSee('Rumusan lama yang spesifik');
});

test('edit validation fails when indikator is empty (KF-SUB-07)', function () {
    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Rumusan awal',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Edit::class, ['subcpmk' => $sub->id_sub_cpmk])
        ->set('indikator', '')
        ->call('save')
        ->assertHasErrors(['indikator' => 'required'])
        ->assertSee('Data tidak boleh kosong');

    expect($sub->fresh()->indikator)->toBe('Rumusan awal');
});

test('edit updates indikator successfully (KF-SUB-07)', function () {
    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Rumusan sebelum diperbarui',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Edit::class, ['subcpmk' => $sub->id_sub_cpmk])
        ->set('indikator', 'Rumusan setelah diperbarui secara valid')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('subcpmk.index', ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011']));

    expect($sub->fresh()->indikator)->toBe('Rumusan setelah diperbarui secara valid');
    expect($sub->fresh()->kode_sub_cpmk)->toBe('Sub-CPMK0111');
});

test('delete confirmation dialog shows permanent text variant when parent CPMK has no nilai (KF-SUB-08, KF-SUB-15)', function () {
    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator untuk dihapus',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011'])
        ->call('confirmDelete', $sub->id_sub_cpmk)
        ->assertSet('confirmingDeletion', true)
        ->assertSet('deleteHasNilai', false)
        ->assertSee('Tindakan ini menghapus Sub-CPMK secara permanen dan tidak dapat dibatalkan.');
});

test('delete permanently removes sub-cpmk when parent CPMK has no nilai (KF-SUB-08)', function () {
    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator untuk dihapus permanen',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011'])
        ->call('confirmDelete', $sub->id_sub_cpmk)
        ->call('delete')
        ->assertSet('confirmingDeletion', false);

    expect(SubCpmk::withTrashed()->find($sub->id_sub_cpmk))->toBeNull();
});

test('delete confirmation dialog shows soft-delete text variant when parent CPMK has nilai (KF-SUB-08, KF-SUB-15)', function () {
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    $kuliah = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 90.0,
    ]);

    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator dengan CPMK bernilai',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011'])
        ->call('confirmDelete', $sub->id_sub_cpmk)
        ->assertSet('confirmingDeletion', true)
        ->assertSet('deleteHasNilai', true)
        ->assertSee('Sub-CPMK tidak akan ditampilkan lagi, dan disimpan sebagai riwayat karena CPMK induknya sudah memiliki nilai.');
});

test('delete soft-deletes sub-cpmk when parent CPMK has nilai (KF-SUB-08)', function () {
    $asesmen = Asesmen::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'teknik_penilaian' => 'tugas',
        'bobot_persentase' => 20,
    ]);

    $kuliah = Kuliah::factory()->create();
    NilaiAsesmen::create([
        'id_asesmen' => $asesmen->id_asesmen,
        'id_kuliah' => $kuliah->id_kuliah,
        'nilai_angka' => 90.0,
    ]);

    $sub = SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Indikator dengan CPMK bernilai',
    ]);

    $this->actingAs($this->userKoordinator);

    Livewire::test(Index::class, ['kode_mk' => 'MK01', 'kode_cpmk' => 'CPMK011'])
        ->call('confirmDelete', $sub->id_sub_cpmk)
        ->call('delete');

    // Data masih ada di database tetapi deleted_at terisi
    expect(SubCpmk::find($sub->id_sub_cpmk))->toBeNull();
    expect(SubCpmk::withTrashed()->find($sub->id_sub_cpmk))->not->toBeNull();
    expect(SubCpmk::withTrashed()->find($sub->id_sub_cpmk)->deleted_at)->not->toBeNull();
});

test('parent CPMK deletion cascades to sub-cpmk (KF-SUB-10)', function () {
    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0111',
        'indikator' => 'Sub-CPMK 1',
    ]);
    SubCpmk::create([
        'id_mk_cpmk' => $this->mkCpmk->id_mk_cpmk,
        'kode_sub_cpmk' => 'Sub-CPMK0112',
        'indikator' => 'Sub-CPMK 2',
    ]);

    $admin = Pengguna::factory()->admin()->create();
    $this->actingAs($admin);

    // Hapus CPMK tanpa nilai via Livewire Cpmk\Index -> forceDelete
    Livewire::test(App\Livewire\Cpmk\Index::class)
        ->call('confirmDelete', $this->mkCpmk->id_mk_cpmk)
        ->call('delete');

    expect(MkCpmk::withTrashed()->find($this->mkCpmk->id_mk_cpmk))->toBeNull();
    expect(SubCpmk::withTrashed()->where('id_mk_cpmk', $this->mkCpmk->id_mk_cpmk)->count())->toBe(0);
});

test('selected MK and CPMK are preserved from query string on mount and refresh', function () {
    $mk2 = Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Struktur Data',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenKoordinator->id_dosen,
    ]);

    $cpmk2 = Cpmk::create([
        'kode_cpmk' => 'CPMK021',
        'deskripsi_cpmk' => 'Deskripsi CPMK 2',
        'kode_cpl' => 'CPL01',
    ]);
    MkCpmk::create(['kode_mk' => 'MK02', 'kode_cpmk' => 'CPMK021']);

    $this->actingAs($this->userKoordinator);

    // Tanpa query parameter: default ke MK pertama (MK01)
    Livewire::test(Index::class)
        ->assertSet('selectedMk', 'MK01')
        ->assertSet('selectedCpmk', 'CPMK011');

    // Dengan query parameter: mempertahankan MK dan CPMK yang dipilih (saat refresh)
    Livewire::withQueryParams(['kode_mk' => 'MK02', 'kode_cpmk' => 'CPMK021'])
        ->test(Index::class)
        ->assertSet('selectedMk', 'MK02')
        ->assertSet('selectedCpmk', 'CPMK021');
});

test('two MKs sharing one CPMK maintain independent Sub-CPMK indicators and authorization', function () {
    $dosenLainUser = Pengguna::factory()->dosen()->create();
    $dosenLain = Dosen::factory()->create(['id_pengguna' => $dosenLainUser->id_pengguna]);

    $mk2 = Matakuliah::create([
        'kode_mk' => 'MK02',
        'nama_mk' => 'Basis Data',
        'sks' => 3,
        'id_dosen_kordinator' => $dosenLain->id_dosen,
    ]);
    MkCpl::create(['kode_mk' => 'MK02', 'kode_cpl' => 'CPL01']);
    $mkCpmk2 = MkCpmk::create(['kode_mk' => 'MK02', 'kode_cpmk' => 'CPMK011']);

    // Koordinator MK01 menambah Sub-CPMK0111 untuk MK01
    $this->actingAs($this->userKoordinator);
    Livewire::test(Create::class, ['mk_cpmk' => $this->mkCpmk->id_mk_cpmk])
        ->set('indikator', 'Indikator khusus MK01')
        ->call('save')
        ->assertHasNoErrors();

    // Koordinator MK02 menambah Sub-CPMK0111 untuk MK02 (independen, tidak bentrok)
    $this->actingAs($dosenLainUser);
    Livewire::test(Create::class, ['mk_cpmk' => $mkCpmk2->id_mk_cpmk])
        ->set('indikator', 'Indikator khusus MK02')
        ->call('save')
        ->assertHasNoErrors();

    expect(SubCpmk::where('id_mk_cpmk', $this->mkCpmk->id_mk_cpmk)->value('indikator'))
        ->toBe('Indikator khusus MK01');
    expect(SubCpmk::where('id_mk_cpmk', $mkCpmk2->id_mk_cpmk)->value('indikator'))
        ->toBe('Indikator khusus MK02');
});
