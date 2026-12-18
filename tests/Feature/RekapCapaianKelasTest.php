<?php

use App\Livewire\RekapCapaianKelas\Index;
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
use App\Services\RekapKelasExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminUser = Pengguna::factory()->admin()->create();
    $this->mhsUser = Pengguna::factory()->mahasiswa()->create();

    $this->userKoordinator = Pengguna::factory()->dosen()->create();
    $this->dosenKoordinator = Dosen::factory()->create(['id_pengguna' => $this->userKoordinator->id_pengguna]);

    $this->userPengampu = Pengguna::factory()->dosen()->create();
    $this->dosenPengampu = Dosen::factory()->create(['id_pengguna' => $this->userPengampu->id_pengguna]);

    $this->userDosenLain = Pengguna::factory()->dosen()->create();
    $this->dosenLain = Dosen::factory()->create(['id_pengguna' => $this->userDosenLain->id_pengguna]);

    $this->userDosenKosong = Pengguna::factory()->dosen()->create();
    $this->dosenKosong = Dosen::factory()->create(['id_pengguna' => $this->userDosenKosong->id_pengguna]);

    $this->cpl1 = Cpl::create(['kode_cpl' => 'CPL01', 'deskripsi_cpl' => 'CPL Satu']);

    // MK1 dikoordinir dosenKoordinator, memiliki Kelas A (diampu dosenKoordinator) dan Kelas B (diampu dosenPengampu)
    $this->mk1 = Matakuliah::create([
        'kode_mk' => 'SI101',
        'nama_mk' => 'Rekayasa Perangkat Lunak',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenKoordinator->id_dosen,
    ]);

    // MK2 dikoordinir dosenLain, Kelas A diampu dosenLain
    $this->mk2 = Matakuliah::create([
        'kode_mk' => 'SI102',
        'nama_mk' => 'Sistem Operasi',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosenLain->id_dosen,
    ]);

    $this->kelasMk1A = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosenKoordinator->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R1',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    $this->kelasMk1B = Kelas::create([
        'kode_mk' => $this->mk1->kode_mk,
        'id_dosen' => $this->dosenPengampu->id_dosen,
        'nama_kls' => 'B',
        'ruangan' => 'R2',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    $this->kelasMk2A = Kelas::create([
        'kode_mk' => $this->mk2->kode_mk,
        'id_dosen' => $this->dosenLain->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R3',
        'hari' => 'Rabu',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);
});

test('otorisasi rekap capaian kelas menolak guest, admin, mahasiswa, dan kelas di luar cakupan (KF-RKPK-01, KF-RKPK-08)', function () {
    $this->get(route('rekap-capaian-kelas.index'))->assertRedirect(route('login'));

    $this->actingAs($this->adminUser)
        ->get(route('rekap-capaian-kelas.index'))
        ->assertForbidden();

    $this->actingAs($this->adminUser)
        ->get(route('dashboard'))
        ->assertDontSee('Rekap Capaian Kelas');

    $this->actingAs($this->mhsUser)
        ->get(route('rekap-capaian-kelas.index'))
        ->assertForbidden();

    $this->actingAs($this->mhsUser)
        ->get(route('dashboard'))
        ->assertDontSee('Rekap Capaian Kelas');

    // Dosen tanpa penugasan tidak melihat menu, dan halaman menampilkan pesan kosong
    $this->actingAs($this->userDosenKosong)
        ->get(route('dashboard'))
        ->assertDontSee('Rekap Capaian Kelas');

    $this->actingAs($this->userDosenKosong)
        ->get(route('rekap-capaian-kelas.index'))
        ->assertOk()
        ->assertSee('Anda belum memiliki kelas.');

    // Dosen Pengampu tidak bisa membuka kelas dosen lain maupun ID kelas tidak ada (403)
    $this->actingAs($this->userPengampu)
        ->get(route('rekap-capaian-kelas.index', ['kelas' => $this->kelasMk2A->id_kelas]))
        ->assertForbidden();

    $this->actingAs($this->userPengampu)
        ->get(route('rekap-capaian-kelas.index', ['kelas' => 99999]))
        ->assertForbidden();

    $this->actingAs($this->userPengampu);
    Livewire::test(Index::class, ['kelas' => $this->kelasMk1B->id_kelas])
        ->set('selectedKelasId', $this->kelasMk2A->id_kelas)
        ->assertForbidden();
});

test('cakupan gabungan dosen koordinator dan pengampu tanpa duplikat serta format dropdown dan filter semester (KF-RKPK-01, KF-RKPK-02, KF-RKPK-08)', function () {
    $mhs1 = Mahasiswa::factory()->create(['nim' => '240411100001', 'nama_mhs' => 'Peserta Ganjil']);
    $mhs2 = Mahasiswa::factory()->create(['nim' => '240411100002', 'nama_mhs' => 'Peserta Genap']);
    $mhsBatal = Mahasiswa::factory()->create(['nim' => '240411100003', 'nama_mhs' => 'Peserta Dibatalkan']);

    Kuliah::create([
        'id_kelas' => $this->kelasMk1B->id_kelas,
        'id_mhs' => $mhs1->id_mhs,
        'semester' => '2025/2026 Ganjil',
        'status_krs' => 'submitted',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelasMk1B->id_kelas,
        'id_mhs' => $mhs2->id_mhs,
        'semester' => '2025/2026 Genap',
        'status_krs' => 'submitted',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelasMk1B->id_kelas,
        'id_mhs' => $mhsBatal->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'dibatalkan',
    ]);

    // Koordinator melihat Kelas A (miliknya & MK koordinasinya, tanpa duplikat) dan Kelas B (MK koordinasinya, meski diampu dosenPengampu)
    $this->actingAs($this->userKoordinator);
    $koorComp = Livewire::test(Index::class)
        ->assertSee('SI101 - A (Rekayasa Perangkat Lunak)')
        ->assertSee('SI101 - B (Rekayasa Perangkat Lunak)')
        ->assertDontSee('Sistem Operasi');

    expect($koorComp->viewData('kelasList')->pluck('id_kelas')->all())
        ->toBe([$this->kelasMk1A->id_kelas, $this->kelasMk1B->id_kelas]);

    // Mengosongkan pilihan kelas tampil pesan Pilih kelas terlebih dahulu.
    $koorComp->set('selectedKelasId', '')
        ->assertSee('Pilih kelas terlebih dahulu.');

    // Kelas A tanpa peserta tampil Tidak ada data
    $koorComp->set('selectedKelasId', $this->kelasMk1A->id_kelas)
        ->assertSee('Tidak ada data');

    // Kelas B terisi semester terbaru (2025/2026 Genap, bukan 2026/2027 Ganjil karena dibatalkan)
    $this->actingAs($this->userPengampu);
    $pengampuComp = Livewire::test(Index::class)
        ->assertSet('selectedKelasId', $this->kelasMk1B->id_kelas)
        ->assertSet('selectedSemester', '2025/2026 Genap')
        ->assertSee('Peserta Genap')
        ->assertDontSee('Peserta Ganjil')
        ->assertDontSee('Peserta Dibatalkan');

    expect($pengampuComp->viewData('semesters')->all())
        ->toBe(['2025/2026 Genap', '2025/2026 Ganjil']);

    // Mengganti semester mengubah seluruh tabel
    $pengampuComp->set('selectedSemester', '2025/2026 Ganjil')
        ->assertSee('Peserta Ganjil')
        ->assertDontSee('Peserta Genap');
});

test('rumus capaian, rata-rata kelas, sementara, soft delete, dan mahasiswa tanpa akun akurat (KF-RKPK-03, 04, 05, KF-MHS-24)', function () {
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C1']);
    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK012', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C2']);
    $cpmkSoftValued = Cpmk::create(['kode_cpmk' => 'CPMK013', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C3 Soft Valued']);
    $cpmkSoftEmpty = Cpmk::create(['kode_cpmk' => 'CPMK014', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C4 Soft Empty']);

    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);
    $mc3 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmkSoftValued->kode_cpmk]);
    $mc4 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmkSoftEmpty->kode_cpmk]);

    // CPMK011: Tugas 20 + UAS 20 (contoh penerimaan KF-RKPK-03 & KF-RKPK-04) + asesmen soft delete tanpa nilai diabaikan
    $as1Tugas = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 20]);
    $as1Uas = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 20]);
    $as1SoftNoNilai = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'quiz', 'bobot_persentase' => 10]);
    $as1SoftNoNilai->delete();

    // CPMK012: UTS 50 (untuk uji desimal 42,5 (85%) dan nilai kosong '-')
    $as2Uts = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 50]);

    // CPMK013 & CPMK014 soft delete
    $as3 = Asesmen::create(['id_mk_cpmk' => $mc3->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 10]);
    $as3->delete();
    $mc3->delete();

    $as4 = Asesmen::create(['id_mk_cpmk' => $mc4->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 10]);
    $as4->delete();
    $mc4->delete();

    // Mhs1 (tanpa akun!): Tugas 80, UAS 70 -> 30 (75%); CPMK012: UTS 85 -> 42,5 (85%)
    $mhs1 = Mahasiswa::factory()->tanpaAkun()->create(['nim' => '240411100001', 'nama_mhs' => 'Mhs Tanpa Akun']);
    // Mhs2: Tugas 60, UAS 70 -> 12 + 14 = 26 (65%); CPMK012: tidak dinilai -> '-'
    $mhs2 = Mahasiswa::factory()->create(['nim' => '240411100002', 'nama_mhs' => 'Mhs Dua']);
    // Mhs3 (sementara pada CPMK011: hanya Tugas 100 -> 20 (100%)*, tidak masuk rata-rata)
    $mhs3 = Mahasiswa::factory()->create(['nim' => '240411100003', 'nama_mhs' => 'Mhs Sementara']);

    $k1 = Kuliah::create(['id_kelas' => $this->kelasMk1B->id_kelas, 'id_mhs' => $mhs1->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);
    $k2 = Kuliah::create(['id_kelas' => $this->kelasMk1B->id_kelas, 'id_mhs' => $mhs2->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);
    $k3 = Kuliah::create(['id_kelas' => $this->kelasMk1B->id_kelas, 'id_mhs' => $mhs3->id_mhs, 'semester' => '2026/2027 Ganjil', 'status_krs' => 'submitted']);

    NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 80]);
    NilaiAsesmen::create(['id_asesmen' => $as1Uas->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 70]);
    NilaiAsesmen::create(['id_asesmen' => $as2Uts->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 85]);
    NilaiAsesmen::create(['id_asesmen' => $as3->id_asesmen, 'id_kuliah' => $k1->id_kuliah, 'nilai_angka' => 90]);

    NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => 60]);
    NilaiAsesmen::create(['id_asesmen' => $as1Uas->id_asesmen, 'id_kuliah' => $k2->id_kuliah, 'nilai_angka' => 70]);

    NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $k3->id_kuliah, 'nilai_angka' => 100]);

    $this->actingAs($this->userPengampu);

    $component = Livewire::test(Index::class, ['kelas' => $this->kelasMk1B->id_kelas])
        ->assertSee('Mhs Tanpa Akun')
        ->assertSee('30 (75%)')
        ->assertSee('26 (65%)')
        ->assertSee('20 (100%)')
        ->assertSee('42,5 (85%)')
        ->assertSee('28 (70%)') // Rata-rata CPMK011 dari Mhs1 & Mhs2 (Mhs3 sementara dikecualikan)
        ->assertSee('CPMK013')
        ->assertSee('(tidak aktif)')
        ->assertDontSee('CPMK014') // Soft delete tanpa nilai tidak tampil
        ->assertSee('Skor (persentase capaian)')
        ->assertSee('Capaian sementara: masih ada asesmen yang belum dinilai, tidak dihitung dalam rata-rata.');

    $averages = $component->viewData('averages');
    expect($averages[$mc1->id_mk_cpmk]['display'])->toBe('28 (70%)')
        ->and($averages[$mc2->id_mk_cpmk]['display'])->toBe('42,5 (85%)')
        ->and($averages[$mc3->id_mk_cpmk]['display'])->toBe('9 (90%)');
});

test('pencarian, pengurutan, dan paginasi tidak memengaruhi baris rata-rata kelas (KF-RKPK-06)', function () {
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C1']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $as1 = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 100]);

    // Buat 12 mahasiswa agar memicu paginasi default 10 per halaman
    // Mhs 01..11 nilai 80, Mhs 12 ("Zainal Abidin") nilai 20 -> rata-rata keseluruhan (11*80 + 20)/12 = 75 (75%)
    for ($i = 1; $i <= 12; $i++) {
        $nim = sprintf('2404111000%02d', $i);
        $nama = $i === 12 ? 'Zainal Abidin' : sprintf('Mahasiswa %02d', $i);
        $mhs = Mahasiswa::factory()->create(['nim' => $nim, 'nama_mhs' => $nama]);
        $k = Kuliah::create([
            'id_kelas' => $this->kelasMk1B->id_kelas,
            'id_mhs' => $mhs->id_mhs,
            'semester' => '2026/2027 Ganjil',
            'status_krs' => 'submitted',
        ]);
        NilaiAsesmen::create([
            'id_asesmen' => $as1->id_asesmen,
            'id_kuliah' => $k->id_kuliah,
            'nilai_angka' => $i === 12 ? 20 : 80,
        ]);
    }

    $this->actingAs($this->userPengampu);

    // Halaman 1 default: 10 entri, urut NIM asc, rata-rata tetap 75 (75%)
    $component = Livewire::test(Index::class, ['kelas' => $this->kelasMk1B->id_kelas])
        ->assertSee('Showing 1 to 10 of 12 entries')
        ->assertSee('Mahasiswa 01')
        ->assertDontSee('Zainal Abidin')
        ->assertSee('75 (75%)');

    // Pencarian Zainal Abidin: hanya 1 baris tampil, tetapi rata-rata kelas tetap 75 (75%)
    $component->set('search', 'Zainal')
        ->assertSee('Showing 1 to 1 of 1 entries')
        ->assertSee('Zainal Abidin')
        ->assertDontSee('Mahasiswa 01')
        ->assertSee('20 (20%)')
        ->assertSee('75 (75%)');

    // Hapus pencarian, ubah sort ke nama_mhs desc -> Zainal Abidin muncul di halaman 1
    $component->set('search', '')
        ->call('sortBy', 'nama_mhs')
        ->call('sortBy', 'nama_mhs')
        ->assertSet('sortField', 'nama_mhs')
        ->assertSet('sortDirection', 'desc')
        ->assertSee('Zainal Abidin')
        ->assertSee('75 (75%)');
});

test('tombol export nonaktif saat kosong dan otorisasi export menolak kelas luar cakupan (KF-RKPK-01, KF-RKPK-07)', function () {
    // Kelas A kosong -> tombol Export Excel disabled & tidak mengunduh file
    $this->actingAs($this->userKoordinator);
    Livewire::test(Index::class, ['kelas' => $this->kelasMk1A->id_kelas])
        ->assertSeeHtml('disabled')
        ->call('exportExcel')
        ->assertNoFileDownloaded();

    // Dosen pengampu tidak bisa mengekspor kelas dosen lain
    $this->actingAs($this->userPengampu);
    Livewire::test(Index::class, ['kelas' => $this->kelasMk1B->id_kelas])
        ->set('selectedKelasId', $this->kelasMk2A->id_kelas)
        ->assertForbidden();
});

test('export excel menghasilkan file xlsx valid dengan semua peserta, format angka numerik, NIM teks, sel kosong, keterangan sementara, dan rata-rata identik (KF-RKPK-07)', function () {
    $cpmk1 = Cpmk::create(['kode_cpmk' => 'CPMK011', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C1']);
    $cpmk2 = Cpmk::create(['kode_cpmk' => 'CPMK012', 'kode_cpl' => 'CPL01', 'deskripsi_cpmk' => 'C2']);
    $mc1 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk1->kode_cpmk]);
    $mc2 = MkCpmk::create(['kode_mk' => $this->mk1->kode_mk, 'kode_cpmk' => $cpmk2->kode_cpmk]);

    $as1Tugas = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'tugas', 'bobot_persentase' => 20]);
    $as1Uas = Asesmen::create(['id_mk_cpmk' => $mc1->id_mk_cpmk, 'teknik_penilaian' => 'uas', 'bobot_persentase' => 20]);
    $as2Uts = Asesmen::create(['id_mk_cpmk' => $mc2->id_mk_cpmk, 'teknik_penilaian' => 'uts', 'bobot_persentase' => 60]);

    // Buat 12 peserta (lebih dari 1 halaman) termasuk mahasiswa tanpa akun & peserta sementara & sel kosong
    for ($i = 1; $i <= 12; $i++) {
        $nim = sprintf('2404111001%02d', $i);
        $mhs = $i === 1
            ? Mahasiswa::factory()->tanpaAkun()->create(['nim' => $nim, 'nama_mhs' => 'Peserta Tanpa Akun'])
            : Mahasiswa::factory()->create(['nim' => $nim, 'nama_mhs' => sprintf('Peserta %02d', $i)]);

        $k = Kuliah::create([
            'id_kelas' => $this->kelasMk1B->id_kelas,
            'id_mhs' => $mhs->id_mhs,
            'semester' => '2026/2027 Ganjil',
            'status_krs' => 'submitted',
        ]);

        if ($i === 1) {
            // Tugas 80, UAS 70 -> 30 (75%); CPMK012 kosong ('-')
            NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 80]);
            NilaiAsesmen::create(['id_asesmen' => $as1Uas->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 70]);
        } elseif ($i === 12) {
            // Hanya Tugas 100 -> 20 (100%) sementara pada CPMK011, CPMK012 lengkap UTS 50 -> 30 (50%)
            NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 100]);
            NilaiAsesmen::create(['id_asesmen' => $as2Uts->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 50]);
        } else {
            // Tugas 60, UAS 70 -> 26 (65%); CPMK012 UTS 80 -> 48 (80%)
            NilaiAsesmen::create(['id_asesmen' => $as1Tugas->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 60]);
            NilaiAsesmen::create(['id_asesmen' => $as1Uas->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 70]);
            NilaiAsesmen::create(['id_asesmen' => $as2Uts->id_asesmen, 'id_kuliah' => $k->id_kuliah, 'nilai_angka' => 80]);
        }
    }

    // Dosen Koordinator mengexport kelas dosen pengampu meskipun pencarian sedang menyaring hanya 1 nama
    $this->actingAs($this->userKoordinator);
    $expectedFilename = 'rekap-capaian_SI101_B_2026-2027 Ganjil_'.now('Asia/Jakarta')->format('Y-m-d').'.xlsx';

    $response = Livewire::test(Index::class, ['kelas' => $this->kelasMk1B->id_kelas])
        ->assertDontSeeHtml('bi-file-earmark-excel')
        ->set('search', 'Tanpa Akun')
        ->call('exportExcel')
        ->assertFileDownloaded($expectedFilename);

    // Ambil isi biner yang diunduh dari response Livewire dan baca dengan PhpSpreadsheet
    $downloadEffect = data_get($response->effects, 'download');
    $binary = base64_decode((string) $downloadEffect['content']);

    $tmpPath = tempnam(sys_get_temp_dir(), 'simobe_read_export_');
    file_put_contents($tmpPath, $binary);

    try {
        $reader = new Xlsx;
        $spreadsheet = $reader->load($tmpPath);
        $sheet = $spreadsheet->getSheet(0);

        // Blok judul
        expect($sheet->getCell('B2')->getValue())->toBe('Rekayasa Perangkat Lunak')
            ->and($sheet->getCell('B3')->getValue())->toBe('SI101')
            ->and($sheet->getCell('B4')->getValue())->toBe('B')
            ->and($sheet->getCell('B5')->getValue())->toBe('2026/2027 Ganjil')
            ->and($sheet->getCell('B6')->getValue())->toBe($this->dosenPengampu->nama_dosen);

        // Header baris 9
        expect($sheet->getCell('A9')->getValue())->toBe('No')
            ->and($sheet->getCell('B9')->getValue())->toBe('NIM')
            ->and($sheet->getCell('C9')->getValue())->toBe('Nama')
            ->and($sheet->getCell('D9')->getValue())->toBe('CPMK011 Skor')
            ->and($sheet->getCell('E9')->getValue())->toBe('CPMK011 Capaian (%)')
            ->and($sheet->getCell('F9')->getValue())->toBe('CPMK012 Skor')
            ->and($sheet->getCell('G9')->getValue())->toBe('CPMK012 Capaian (%)')
            ->and($sheet->getCell('H9')->getValue())->toBe('Keterangan');

        // Baris 10 (Peserta 1 tanpa akun): NIM string text, skor & capaian numerik, CPMK012 dikosongkan
        $nimCell = $sheet->getCell('B10');
        expect($nimCell->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($nimCell->getValue())->toBe('240411100101')
            ->and($sheet->getStyle('B10')->getNumberFormat()->getFormatCode())->toBe(NumberFormat::FORMAT_TEXT)
            ->and($sheet->getCell('D10')->getDataType())->toBe(DataType::TYPE_NUMERIC)
            ->and((float) $sheet->getCell('D10')->getValue())->toBe(30.0)
            ->and((float) $sheet->getCell('E10')->getValue())->toBe(75.0)
            ->and($sheet->getCell('F10')->getValue())->toBeNull()
            ->and($sheet->getCell('G10')->getValue())->toBeNull()
            ->and($sheet->getCell('H10')->getValue())->toBeNull();

        // Baris 21 (Peserta 12 di luar pencarian & halaman 1 tetap ikut!): Keterangan CPMK011 sementara
        expect($sheet->getCell('B21')->getValue())->toBe('240411100112')
            ->and($sheet->getCell('H21')->getValue())->toBe('CPMK011 sementara');

        // Baris 22: Rata-rata Kelas
        // CPMK011 non-sementara: 1x30 + 10x26 = 290 / 11 = 26.36 -> 26.4; persen: (75 + 10*65)/11 = 725/11 = 65.9%
        expect($sheet->getCell('A22')->getValue())->toBe('Rata-rata Kelas')
            ->and($sheet->getCell('D22')->getDataType())->toBe(DataType::TYPE_NUMERIC)
            ->and((float) $sheet->getCell('D22')->getValue())->toBe(26.4)
            ->and((float) $sheet->getCell('E22')->getValue())->toBe(65.9)
            ->and((float) $sheet->getCell('F22')->getValue())->toBe(46.4)
            ->and((float) $sheet->getCell('G22')->getValue())->toBe(77.3);
    } finally {
        @unlink($tmpPath);
    }
});

test('kegagalan pembuatan file export menampilkan pesan aman tanpa detail teknis (bagian 5)', function () {
    $mhs = Mahasiswa::factory()->create(['nim' => '240411100001']);
    Kuliah::create([
        'id_kelas' => $this->kelasMk1B->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => '2026/2027 Ganjil',
        'status_krs' => 'submitted',
    ]);

    $mockExport = Mockery::mock(RekapKelasExportService::class);
    $mockExport->shouldReceive('generateXlsxBinary')->andThrow(new RuntimeException('Disk penuh detail internal'));
    app()->instance(RekapKelasExportService::class, $mockExport);

    $this->actingAs($this->userPengampu);

    Livewire::test(Index::class, ['kelas' => $this->kelasMk1B->id_kelas])
        ->call('exportExcel')
        ->assertNoFileDownloaded()
        ->assertSee('File tidak dapat dibuat, coba lagi.')
        ->assertDontSee('Disk penuh detail internal');
});
