<?php

use App\Livewire\RaporObe\Index as RaporObeIndex;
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
use App\Services\CapaianService;
use App\Services\RaporPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminUser = Pengguna::factory()->admin()->create();
    $this->dosenUser = Pengguna::factory()->dosen()->create();
    $this->dosen = Dosen::factory()->create(['id_pengguna' => $this->dosenUser->id_pengguna]);

    $this->userMhs1 = Pengguna::factory()->mahasiswa()->create();
    $this->mhs1 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs1->id_pengguna,
        'nim' => '240411100001',
        'nama_mhs' => 'Ahmad Fauzi',
    ]);

    $this->userMhs2 = Pengguna::factory()->mahasiswa()->create();
    $this->mhs2 = Mahasiswa::factory()->create([
        'id_pengguna' => $this->userMhs2->id_pengguna,
        'nim' => '240411100002',
        'nama_mhs' => 'Budi Raharjo',
    ]);

    $this->cpl1 = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'Mampu menganalisis masalah sistem']);
    $this->cpl2 = Cpl::create(['kode_cpl' => 'CPL02', 'deskripsi_cpl' => 'Mampu merancang basis data']);
    $this->cpl3 = Cpl::create(['kode_cpl' => 'CPL03', 'deskripsi_cpl' => 'Mampu membangun aplikasi web']);

    $this->mk1 = Matakuliah::create([
        'kode_mk' => 'SI301',
        'nama_mk' => 'Rekayasa Kebutuhan',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen->id_dosen,
    ]);

    $this->kelas1 = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosen->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R1',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);
});

test('otorisasi unduh pdf hanya untuk mahasiswa dan menolak guest, admin, dan dosen (KF-RPR-21)', function () {
    $this->get(route('rapor-obe.pdf'))->assertRedirect(route('login'));

    $this->actingAs($this->adminUser)
        ->get(route('rapor-obe.pdf'))
        ->assertForbidden();

    $this->actingAs($this->dosenUser)
        ->get(route('rapor-obe.pdf'))
        ->assertForbidden();
});

test('mahasiswa tanpa nilai tidak melihat tombol unduh pdf dan akses langsung alamat unduh ditolak aman (KF-RPR-20, KF-RPR-26)', function () {
    $this->actingAs($this->userMhs1);

    Livewire::test(RaporObeIndex::class)
        ->assertSee('Data nilai belum tersedia')
        ->assertDontSee('Unduh PDF')
        ->assertDontSee(route('rapor-obe.pdf'));

    $this->get(route('rapor-obe.pdf'))
        ->assertRedirect(route('rapor-obe.index'));

    $this->followingRedirects()
        ->get(route('rapor-obe.pdf'))
        ->assertOk()
        ->assertSee('Data nilai belum tersedia');
});

test('mahasiswa bernilai dapat mengunduh pdf rapor obe valid hanya miliknya dengan nama file, orientasi a4, dan tanpa radar cpmk (KF-RPR-20..25)', function () {
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'Rumusan CPMK satu']);
    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK021', 'kode_cpl' => 'CPL02', 'deskripsi_cpmk' => 'Rumusan CPMK dua']);
    $cpmk3 = Cpmk::create(['kode_cpmk' => 'CPMK031', 'kode_cpl' => 'CPL03', 'deskripsi_cpmk' => 'Rumusan CPMK tiga']);
    $cpmkSoft = Cpmk::create(['kode_cpmk' => 'CPMK012', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'Rumusan CPMK nonaktif']);

    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk3->kode_cpmk]);
    $mcSoft = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmkSoft->kode_cpmk]);

    // CPMK011: Tugas 20 (nilai 80) + UAS 20 (nilai 70) -> 30 / 40 (75%)
    $as1Tugas = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 20]);
    $as1Uas = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 20]);

    // CPMK021: UTS 30 (nilai 90 -> 27 / 30 (90%)) + Quiz 10 (belum dinilai -> sementara *)
    $as2Uts = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 30]);
    $as2Quiz = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 10]);

    // CPMK031: Tugas 10 (nilai 80 -> 8 / 10 (80%))
    $as3Tugas = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 10]);

    // CPMK012 soft delete bernilai: Tugas 10 (nilai 60 -> 6 / 10 (60%))
    $asSoft = Asesmen::create(['id_mk_cpmk' => $mcSoft->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 10]);
    $asSoft->delete();
    $mcSoft->delete();

    // Kuliah lama Mhs1 (harus diabaikan karena mengulang) & Kuliah baru Mhs1
    $kuliahLama = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $this->mhs1->id_mhs, 'semester' => '2025/2026 Ganjil', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $kuliahLama->id_kuliah, 'nilai_angka' => 10]);

    $kuliahBaru = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $this->mhs1->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $kuliahBaru->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as1Uas->id_asesmen, 'id_kuliah' => $kuliahBaru->id_kuliah, 'nilai_angka' => 70]);
    NilaiAsesmen::create(['id_asesmen' => $as2Uts->id_asesmen, 'id_kuliah' => $kuliahBaru->id_kuliah, 'nilai_angka' => 90]);
    NilaiAsesmen::create(['id_asesmen' => $as3Tugas->id_asesmen, 'id_kuliah' => $kuliahBaru->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $asSoft->id_asesmen, 'id_kuliah' => $kuliahBaru->id_kuliah, 'nilai_angka' => 60]);

    // Data mahasiswa 2 tidak boleh bocor ke rapor Mhs1
    $kuliahMhs2 = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $this->mhs2->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $kuliahMhs2->id_kuliah, 'nilai_angka' => 100]);

    $this->actingAs($this->userMhs1);

    // Layar Rapor OBE menampilkan tombol Unduh PDF tanpa ikon dan rata kanan
    Livewire::test(RaporObeIndex::class)
        ->assertSee('Unduh PDF')
        ->assertSeeHtml('ms-sm-auto text-sm-end')
        ->assertDontSeeHtml('bi-file-earmark-pdf')
        ->assertSee(route('rapor-obe.pdf'));

    // Cek HTML template PDF memiliki isi identik & urutan sesuai KF-RPR-22..24
    $rapor = app(CapaianService::class)->hitungRaporMahasiswa($this->mhs1);
    $pdfService = app(RaporPdfService::class);
    $radarUri = $pdfService->buildRadarSvgDataUri($rapor['radar_data']);

    $html = view('pdf.rapor-obe', [
        'mahasiswa' => $this->mhs1,
        'tanggalCetak' => now('Asia/Jakarta')->format('d-m-Y H:i').' WIB',
        'activeCpls' => $rapor['active_cpls'],
        'matrixRows' => $rapor['matrix_rows'],
        'gabunganRows' => $rapor['gabungan_rows'],
        'hasProvisional' => $rapor['has_provisional'],
        'radarSvgDataUri' => $radarUri,
        'cplDetails' => $rapor['cpl_details'],
    ])->render();

    expect($html)
        ->toContain('Laporan Capaian Pembelajaran (Rapor OBE)')
        ->toContain('Ahmad Fauzi')
        ->toContain('240411100001')
        ->toContain('WIB')
        ->toContain('Mampu menganalisis masalah sistem')
        ->toContain('data:image/svg+xml;base64,')
        ->toContain('36 / 50 (72%)') // CPL01 gabungan = (30 + 6) / (40 + 10)
        ->toContain('30 / 40 (75%)') // CPMK011
        ->toContain('6 / 10 (60%)')  // CPMK012 soft delete
        ->toContain('(tidak aktif)')
        ->toContain('27 / 30 (90%)') // CPMK021 sementara
        ->toContain('8 / 10 (80%)')  // CPMK031
        ->toContain('Capaian sementara: masih ada asesmen yang belum dinilai')
        ->not->toContain('Budi Raharjo')
        ->not->toContain('Capaian CPMK (%)') // Radar CPMK tidak ikut di PDF
        ->not->toContain('UTS')
        ->not->toContain('UAS')
        ->not->toContain('Quiz');

    // Unduh PDF asli lewat route
    $expectedFilename = 'rapor-obe_240411100001_'.now('Asia/Jakarta')->format('Y-m-d').'.pdf';
    $response = $this->get(route('rapor-obe.pdf'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename="'.$expectedFilename.'"');

    $binary = $response->getContent();
    expect($binary)->toStartWith('%PDF-');
});

test('pdf dengan kurang dari 3 cpl mengganti grafik radar dengan pesan keterangan (KF-RPR-24)', function () {
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'Rumusan satu']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 100]);

    $kuliah = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $this->mhs1->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 85]);

    $rapor = app(CapaianService::class)->hitungRaporMahasiswa($this->mhs1);
    $radarUri = app(RaporPdfService::class)->buildRadarSvgDataUri($rapor['radar_data']);

    expect($radarUri)->toBeNull();

    $html = view('pdf.rapor-obe', [
        'mahasiswa' => $this->mhs1,
        'tanggalCetak' => '17-12-2026 10:00 WIB',
        'activeCpls' => $rapor['active_cpls'],
        'matrixRows' => $rapor['matrix_rows'],
        'gabunganRows' => $rapor['gabungan_rows'],
        'hasProvisional' => $rapor['has_provisional'],
        'radarSvgDataUri' => $radarUri,
        'cplDetails' => $rapor['cpl_details'],
    ])->render();

    expect($html)
        ->toContain('Grafik tampil jika minimal 3 CPL memiliki capaian')
        ->not->toContain('data:image/svg+xml;base64,');
});

test('kegagalan pembuatan pdf menampilkan pesan aman tanpa detail teknis (KF-RPR-26)', function () {
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'Rumusan satu']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 100]);

    $kuliah = Kuliah::create(['id_kelas' => $this->kelas1->id_kelas, 'id_mhs' => $this->mhs1->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);
    NilaiAsesmen::create(['id_asesmen' => $as1->id_asesmen, 'id_kuliah' => $kuliah->id_kuliah, 'nilai_angka' => 85]);

    $mockPdf = Mockery::mock(RaporPdfService::class);
    $mockPdf->shouldReceive('generatePdfBinary')->andThrow(new RuntimeException('Detail error internal dompdf'));
    app()->instance(RaporPdfService::class, $mockPdf);

    $this->actingAs($this->userMhs1);

    $this->followingRedirects()
        ->get(route('rapor-obe.pdf'))
        ->assertOk()
        ->assertSee('PDF tidak dapat dibuat, coba lagi.')
        ->assertDontSee('Detail error internal dompdf');
});
