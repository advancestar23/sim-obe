<?php

use App\Livewire\PesertaKelas\Create;
use App\Livewire\PesertaKelas\Import;
use App\Livewire\PesertaKelas\Index as PesertaKelasIndex;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use App\Models\Matakuliah;
use App\Models\Pengguna;
use App\Services\PesertaImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

/**
 * Membuat file .xlsx asli dalam memori untuk keperluan pengujian import.
 *
 * @param  array<int, array<int, mixed>>  $rows
 * @param  array<string, callable>  $cellCustomizers
 */
function makeXlsxUploadedFile(array $rows, string $filename = 'peserta.xlsx', array $cellCustomizers = [], ?array $secondSheetRows = null): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($rows as $rIdx => $row) {
        $excelRow = $rIdx + 1;
        foreach ($row as $cIdx => $value) {
            $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
            $coord = $colLetter.$excelRow;

            if (isset($cellCustomizers[$coord])) {
                $cellCustomizers[$coord]($sheet, $coord, $value);
            } elseif (is_string($value)) {
                $sheet->setCellValueExplicit($coord, $value, DataType::TYPE_STRING);
            } else {
                $sheet->setCellValue($coord, $value);
            }
        }
    }

    if ($secondSheetRows !== null) {
        $sheet2 = $spreadsheet->createSheet();
        foreach ($secondSheetRows as $rIdx => $row) {
            $excelRow = $rIdx + 1;
            foreach ($row as $cIdx => $value) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet2->setCellValue($colLetter.$excelRow, $value);
            }
        }
    }

    $tmpPath = tempnam(sys_get_temp_dir(), 'simobe_xlsx_');
    $writer = new Xlsx($spreadsheet);
    $writer->save($tmpPath);
    $binary = file_get_contents($tmpPath);
    @unlink($tmpPath);

    return UploadedFile::fake()->createWithContent($filename, $binary);
}

beforeEach(function () {
    Storage::disk('local')->deleteDirectory(PesertaImportService::TEMP_DIRECTORY);

    $this->adminUser = Pengguna::factory()->admin()->create();
    $this->mhsUser = Pengguna::factory()->mahasiswa()->create();

    $this->userDosen1 = Pengguna::factory()->dosen()->create();
    $this->dosen1 = Dosen::factory()->create(['id_pengguna' => $this->userDosen1->id_pengguna]);

    $this->userDosen2 = Pengguna::factory()->dosen()->create();
    $this->dosen2 = Dosen::factory()->create(['id_pengguna' => $this->userDosen2->id_pengguna]);

    $this->mk = Matakuliah::create([
        'kode_mk' => 'MK90',
        'nama_mk' => 'Pemrograman Web',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen1->id_dosen,
    ]);

    $this->mkLain = Matakuliah::create([
        'kode_mk' => 'MK91',
        'nama_mk' => 'Basis Data',
        'sks' => 3,
        'id_dosen_kordinator' => $this->dosen2->id_dosen,
    ]);

    $this->kelas1 = Kelas::create([
        'kode_mk' => $this->mk->kode_mk,
        'id_dosen' => $this->dosen1->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R1',
        'hari' => 'Senin',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    $this->kelas2SameMk = Kelas::create([
        'kode_mk' => $this->mk->kode_mk,
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'B',
        'ruangan' => 'R2',
        'hari' => 'Selasa',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    $this->kelasDosen2OtherMk = Kelas::create([
        'kode_mk' => $this->mkLain->kode_mk,
        'id_dosen' => $this->dosen2->id_dosen,
        'nama_kls' => 'A',
        'ruangan' => 'R3',
        'hari' => 'Rabu',
        'jam_mulai' => '2026-01-01 08:00:00',
        'jam_selesai' => '2026-01-01 10:00:00',
    ]);

    $this->semesterValid = date('Y').'/'.((int) date('Y') + 1).' Ganjil';
});

afterEach(function () {
    Storage::disk('local')->deleteDirectory(PesertaImportService::TEMP_DIRECTORY);
});

test('otorisasi import peserta hanya untuk dosen pengampu kelas terkait (A1, KF-PESERTA-20)', function () {
    $this->actingAs($this->adminUser)
        ->get(route('peserta-kelas.import', ['kelas' => $this->kelas1->id_kelas]))
        ->assertForbidden();

    $this->actingAs($this->mhsUser)
        ->get(route('peserta-kelas.import', ['kelas' => $this->kelas1->id_kelas]))
        ->assertForbidden();

    $this->actingAs($this->userDosen2)
        ->get(route('peserta-kelas.import', ['kelas' => $this->kelas1->id_kelas]))
        ->assertForbidden();

    // Dosen lain mencoba memanggil komponen/aksi Livewire secara langsung pada kelas1
    $this->actingAs($this->userDosen2);
    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->assertForbidden();

    Livewire::test(Import::class, ['kelas' => $this->kelasDosen2OtherMk->id_kelas])
        ->set('selectedKelasId', $this->kelas1->id_kelas)
        ->assertForbidden();
});

test('tombol Import Excel tampil di sebelah Tambah Peserta pada Kelola Peserta Kelas dan halaman import tanpa tombol template (KF-PESERTA-20, A3, A5)', function () {
    $this->actingAs($this->userDosen1);

    Livewire::test(PesertaKelasIndex::class, ['kelas' => $this->kelas1->id_kelas])
        ->assertSee('Import Excel')
        ->assertSee(route('peserta-kelas.import', ['kelas' => $this->kelas1->id_kelas]))
        ->assertSee('Tambah Peserta');

    Livewire::test(Create::class, ['kelas' => $this->kelas1->id_kelas])
        ->assertDontSee('Unggah Excel');

    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->assertSee('Import Peserta Kelas (Excel)')
        ->assertSee('Gunakan file dari bagian akademik, jangan mengetik ulang NIM.')
        ->assertDontSee('Unduh template');
});

test('pratinjau ditolak jika file kosong, bukan xlsx valid, ukuran > 2 MB, atau header tidak ditemukan (KF-PESERTA-20, KF-PESERTA-21)', function () {
    $this->actingAs($this->userDosen1);

    // Tanpa file & tanpa semester
    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', '')
        ->call('previewImport')
        ->assertHasErrors(['semester', 'excelFile'])
        ->assertSet('importPreview', null);

    // Bukan xlsx valid
    $fakeTxt = UploadedFile::fake()->createWithContent('bukan.xlsx', 'ini hanya teks biasa');
    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $fakeTxt)
        ->call('previewImport')
        ->assertHasErrors(['excelFile'])
        ->assertSet('importPreview', null);

    // Ekstensi bukan .xlsx
    $csvFile = UploadedFile::fake()->createWithContent('data.csv', "NIM,Nama\n240411100001,Budi");
    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $csvFile)
        ->call('previewImport')
        ->assertHasErrors(['excelFile'])
        ->assertSet('importPreview', null);

    // Ukuran melebihi 2 MB (2048 KB)
    $tooBig = UploadedFile::fake()->create('besar.xlsx', 2049, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $tooBig)
        ->call('previewImport')
        ->assertHasErrors(['excelFile'])
        ->assertSet('importPreview', null);

    // Header NIM dan Nama tidak ditemukan
    $noHeaderFile = makeXlsxUploadedFile([
        ['Kode', 'Mahasiswa'],
        ['240411100001', 'Budi'],
    ]);
    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $noHeaderFile)
        ->call('previewImport')
        ->assertHasErrors(['excelFile'])
        ->assertSee('Header NIM dan Nama')
        ->assertSet('importPreview', null);

    expect(Storage::disk('local')->files(PesertaImportService::TEMP_DIRECTORY))->toBeEmpty();
});

test('pembacaan file mendukung posisi kolom bebas, case-insensitive, melewati baris kosong & sheet kedua, dan menolak notasi ilmiah/desimal (A3, KF-PESERTA-21, KF-PESERTA-22)', function () {
    $this->actingAs($this->userDosen1);

    // Posisi kolom bebas, header dengan spasi & huruf acak, baris kosong dilewati, sheet kedua diabaikan, integer NIM diterima
    $validFile = makeXlsxUploadedFile([
        ['Prodi', '  nAmA  ', 'Angkatan', '  nim  '],
        ['SI', 'Andi Wijaya', '2024', '240411100001'],
        [null, null, null, null],
        ['SI', 'Siti Aminah', '2024', 240411100002],
    ], 'peserta.xlsx', [], [
        ['NIM', 'Nama'],
        ['999999999999', 'Dari Sheet Kedua'],
    ]);

    $component = Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $validFile)
        ->call('previewImport')
        ->assertHasNoErrors()
        ->assertSee('Andi Wijaya')
        ->assertSee('Siti Aminah')
        ->assertDontSee('Dari Sheet Kedua');

    expect($component->get('importPreview')['groups']['akan_dibuat_baru'])->toHaveCount(2);

    // Notasi ilmiah pada sel angka ditolak dengan nomor baris Excel
    $scientificFile = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        [2.40411E+11, 'Ilmiah'],
    ], 'ilmiah.xlsx', [
        'A2' => function ($sheet, $coord, $val) {
            $sheet->setCellValue($coord, $val);
            $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('0.00E+00');
        },
    ]);

    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $scientificFile)
        ->call('previewImport')
        ->assertHasErrors(['import'])
        ->assertSee('Baris 2')
        ->assertSet('importPreview', null);

    // Desimal & NIM < 12 digit & nama kosong ditolak dengan nomor baris Excel
    $invalidRowsFile = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100001', 'Valid'],
        [240411100001.5, 'Desimal'],
        ['12345', 'Pendek'],
        ['240411100009', ''],
    ]);

    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $invalidRowsFile)
        ->call('previewImport')
        ->assertHasErrors(['import'])
        ->assertSee('Baris 3')
        ->assertSee('Baris 4')
        ->assertSee('Baris 5')
        ->assertSet('importPreview', null);
});

test('tabel pratinjau terpadu bergaya daftar kelola peserta menampilkan 4 status, peringatan nama berbeda, nama kembar, dan peserta tidak ada di file (KF-PESERTA-23, 24, 26)', function () {
    // 1. Mahasiswa sudah terdaftar di sistem (belum di kelas1)
    Mahasiswa::factory()->create([
        'nim' => '240411100011',
        'nama_mhs' => 'Budi Santoso',
    ]);
    // 2. Mahasiswa dengan status dibatalkan di kelas1
    $mhsDibatalkan = Mahasiswa::factory()->create([
        'nim' => '240411100012',
        'nama_mhs' => 'Citra Dewi',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhsDibatalkan->id_mhs,
        'semester' => $this->semesterValid,
        'status_krs' => 'dibatalkan',
    ]);
    // 3. Mahasiswa sudah submitted di kelas1
    $mhsSubmitted = Mahasiswa::factory()->create([
        'nim' => '240411100013',
        'nama_mhs' => 'Dina Marlina',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhsSubmitted->id_mhs,
        'semester' => $this->semesterValid,
        'status_krs' => 'submitted',
    ]);
    // 4. Mahasiswa aktif kelas1 yang TIDAK ada di file (KF-PESERTA-26)
    $mhsTidakDiFile = Mahasiswa::factory()->create([
        'nim' => '240411100099',
        'nama_mhs' => 'Peserta Tidak Di File',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhsTidakDiFile->id_mhs,
        'semester' => $this->semesterValid,
        'status_krs' => 'submitted',
    ]);

    $file = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100011', 'Budi Santoso Berbeda'],
        ['240411100012', 'Citra Dewi'],
        ['240411100013', 'Dina Marlina'],
        ['240411100014', '  budi   santoso  '],
    ]);

    $this->actingAs($this->userDosen1);

    $component = Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $file)
        ->call('previewImport')
        ->assertHasNoErrors()
        ->assertSeeHtml('table table-hover table-striped align-middle mb-0')
        ->assertSee('Status')
        ->assertSee('Keterangan')
        ->assertSee('Sudah terdaftar')
        ->assertSee('Akan dibuat baru')
        ->assertSee('Akan diaktifkan kembali')
        ->assertSee('Sudah menjadi peserta')
        ->assertSee('⚠️ Nama berbeda')
        ->assertSee('Nama sama dengan NIM 240411100011. Periksa kembali.')
        ->assertSee('Peserta Tidak Di File')
        ->assertSee('Simpan');

    $preview = $component->get('importPreview');
    expect($preview['can_save'])->toBeTrue()
        ->and($preview['preview_rows'])->toHaveCount(4)
        ->and($preview['groups']['sudah_terdaftar'])->toHaveCount(1)
        ->and($preview['groups']['akan_dibuat_baru'])->toHaveCount(1)
        ->and($preview['groups']['akan_diaktifkan_kembali'])->toHaveCount(1)
        ->and($preview['groups']['sudah_menjadi_peserta'])->toHaveCount(1)
        ->and($preview['not_in_file'])->toHaveCount(1);
});

test('penyebab batal semua menonaktifkan tombol simpan dan menolak simpan di server (KF-PESERTA-25)', function () {
    $inactiveUser = Pengguna::factory()->mahasiswa()->inactive()->create();
    Mahasiswa::factory()->create([
        'id_pengguna' => $inactiveUser->id_pengguna,
        'nim' => '240411100021',
        'nama_mhs' => 'Akun Nonaktif',
    ]);

    $mhsKelasLain = Mahasiswa::factory()->create([
        'nim' => '240411100022',
        'nama_mhs' => 'Di Kelas Lain',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelas2SameMk->id_kelas,
        'id_mhs' => $mhsKelasLain->id_mhs,
        'semester' => $this->semesterValid,
        'status_krs' => 'submitted',
    ]);

    $file = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100021', 'Akun Nonaktif'],
        ['240411100022', 'Di Kelas Lain'],
        ['240411100023', 'Baru Ganda'],
        ['240411100023', 'Baru Ganda Lagi'],
    ]);

    $this->actingAs($this->userDosen1);

    $component = Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $file)
        ->call('previewImport')
        ->assertSee('240411100021')
        ->assertSee('240411100022')
        ->assertSee('240411100023')
        ->assertDontSeeHtml('wire:click="confirmImport"');

    expect($component->get('importPreview')['can_save'])->toBeFalse();

    // Mencoba memanggil confirmImport langsung di server tetap ditolak dan tidak menyimpan apapun
    $component->call('confirmImport')
        ->assertHasErrors(['import']);

    expect(Mahasiswa::where('nim', '240411100023')->exists())->toBeFalse()
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->count())->toBe(0);
});

test('mahasiswa tanpa akun diperbolehkan diimport dan simpan membuat akun null, tidak menimpa nama, serta menampilkan ringkasan (KF-PESERTA-25, 27, 28)', function () {
    $mhsTanpaAkun = Mahasiswa::factory()->tanpaAkun()->create([
        'nim' => '240411100031',
        'nama_mhs' => 'Nama Asli Sistem',
    ]);
    $mhsDibatalkan = Mahasiswa::factory()->create([
        'nim' => '240411100032',
        'nama_mhs' => 'Aktif Kembali',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhsDibatalkan->id_mhs,
        'semester' => '2025/2026 Genap',
        'status_krs' => 'dibatalkan',
    ]);
    $mhsSudah = Mahasiswa::factory()->create([
        'nim' => '240411100033',
        'nama_mhs' => 'Sudah Ada',
    ]);
    Kuliah::create([
        'id_kelas' => $this->kelas1->id_kelas,
        'id_mhs' => $mhsSudah->id_mhs,
        'semester' => '2025/2026 Genap',
        'status_krs' => 'submitted',
    ]);

    $file = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100031', 'Nama Excel Beda'],
        ['240411100032', 'Aktif Kembali'],
        ['240411100033', 'Sudah Ada'],
        ['240411100034', 'Mahasiswa Baru Import'],
    ]);

    $this->actingAs($this->userDosen1);

    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $file)
        ->call('previewImport')
        ->assertHasNoErrors()
        ->call('confirmImport')
        ->assertRedirect(route('peserta-kelas.index', ['kelas' => $this->kelas1->id_kelas]));

    // Nama lama tidak tertimpa
    $mhsTanpaAkun->refresh();
    expect($mhsTanpaAkun->nama_mhs)->toBe('Nama Asli Sistem');

    // Mahasiswa baru dibuat dengan id_pengguna NULL
    $mhsBaru = Mahasiswa::where('nim', '240411100034')->first();
    expect($mhsBaru)->not->toBeNull()
        ->and($mhsBaru->nama_mhs)->toBe('Mahasiswa Baru Import')
        ->and($mhsBaru->id_pengguna)->toBeNull();

    // Kuliah baru & reaktivasi
    expect(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->where('id_mhs', $mhsTanpaAkun->id_mhs)->where('status_krs', 'submitted')->exists())->toBeTrue()
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->where('id_mhs', $mhsBaru->id_mhs)->where('status_krs', 'submitted')->exists())->toBeTrue()
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->where('id_mhs', $mhsDibatalkan->id_mhs)->value('status_krs'))->toBe('submitted')
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->where('id_mhs', $mhsDibatalkan->id_mhs)->value('semester'))->toBe($this->semesterValid);

    // File sementara dibersihkan
    expect(Storage::disk('local')->files(PesertaImportService::TEMP_DIRECTORY))->toBeEmpty();

    // Upload ulang file yang sama dengan 1 baris tambahan berhasil menambahkan yang baru dan melewati yang lama (KF-PESERTA-28)
    $fileUploadUlang = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100031', 'Nama Excel Beda'],
        ['240411100034', 'Mahasiswa Baru Import'],
        ['240411100035', 'Mahasiswa Tambahan Ulang'],
    ]);

    Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $fileUploadUlang)
        ->call('previewImport')
        ->call('confirmImport')
        ->assertRedirect(route('peserta-kelas.index', ['kelas' => $this->kelas1->id_kelas]));

    expect(Mahasiswa::where('nim', '240411100035')->exists())->toBeTrue()
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->where('status_krs', 'submitted')->count())->toBe(5);
});

test('keamanan pratinjau: manipulasi data pratinjau dari browser diabaikan, token terkunci, dan validasi ulang atomik menggagalkan seluruh simpan bila kondisi DB berubah (KF-PESERTA-27)', function () {
    $mhs = Mahasiswa::factory()->create([
        'nim' => '240411100041',
        'nama_mhs' => 'Calon Bermasalah',
    ]);

    $file = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100042', 'Mahasiswa Baru Aman'],
        ['240411100041', 'Calon Bermasalah'],
    ]);

    $this->actingAs($this->userDosen1);

    $component = Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $file)
        ->call('previewImport');

    // Simulasi manipulasi importPreview dari browser agar hanya memuat 1 baris palsu
    $component->set('importPreview', [
        'can_save' => true,
        'blocking_errors' => [],
        'groups' => [
            'sudah_terdaftar' => [],
            'akan_dibuat_baru' => [['row_number' => 2, 'nim' => '240411100099', 'nama_excel' => 'Palsu', 'same_name_warning' => null]],
            'akan_diaktifkan_kembali' => [],
            'sudah_menjadi_peserta' => [],
        ],
        'preview_rows' => [],
        'not_in_file' => [],
    ]);

    // Ubah kondisi DB setelah pratinjau: mhs 240411100041 didaftarkan aktif ke kelas lain MK sama
    Kuliah::create([
        'id_kelas' => $this->kelas2SameMk->id_kelas,
        'id_mhs' => $mhs->id_mhs,
        'semester' => $this->semesterValid,
        'status_krs' => 'submitted',
    ]);

    // Saat confirmImport, server membaca ulang file asli dan memvalidasi ulang -> seluruh transaksi batal atomik
    $component->call('confirmImport')
        ->assertHasErrors(['import']);

    expect(Mahasiswa::where('nim', '240411100099')->exists())->toBeFalse()
        ->and(Mahasiswa::where('nim', '240411100042')->exists())->toBeFalse()
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->count())->toBe(0);

    // Manipulasi importToken dari browser ditolak oleh #[Locked]
    expect(fn () => $component->set('importToken', '00000000-0000-4000-8000-000000000000'))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

test('dua import bersamaan untuk NIM baru yang sama menghasilkan satu baris mahasiswa saja tanpa galat (KF-PESERTA-27)', function () {
    $service = app(PesertaImportService::class);

    $file1 = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100051', 'Mahasiswa Kembar Import'],
    ]);
    $file2 = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100051', 'Mahasiswa Kembar Import'],
    ]);

    $res1 = $service->commitImportFromFile($this->kelas1, $file1->getRealPath(), $this->semesterValid);
    $res2 = $service->commitImportFromFile($this->kelasDosen2OtherMk, $file2->getRealPath(), $this->semesterValid);

    expect($res1['ok'])->toBeTrue()
        ->and($res1['summary']['created_students'])->toBe(1)
        ->and($res2['ok'])->toBeTrue()
        ->and($res2['summary']['created_students'])->toBe(0)
        ->and(Mahasiswa::where('nim', '240411100051')->count())->toBe(1)
        ->and(Kuliah::where('id_kelas', $this->kelas1->id_kelas)->count())->toBe(1)
        ->and(Kuliah::where('id_kelas', $this->kelasDosen2OtherMk->id_kelas)->count())->toBe(1);
});

test('batal pratinjau dan cleanup kedaluwarsa menghapus file sementara dari storage privat', function () {
    $file = makeXlsxUploadedFile([
        ['NIM', 'Nama'],
        ['240411100061', 'Batal Upload'],
    ]);

    $this->actingAs($this->userDosen1);

    $component = Livewire::test(Import::class, ['kelas' => $this->kelas1->id_kelas])
        ->set('semester', $this->semesterValid)
        ->set('excelFile', $file)
        ->call('previewImport');

    $token = $component->get('importToken');
    expect($token)->not->toBeNull()
        ->and(Storage::disk('local')->exists(PesertaImportService::TEMP_DIRECTORY.'/'.$token.'.xlsx'))->toBeTrue();

    // Batal pratinjau menghapus file sementara
    $component->call('cancelImportPreview')
        ->assertSet('importToken', null)
        ->assertSet('importPreview', null);

    expect(Storage::disk('local')->exists(PesertaImportService::TEMP_DIRECTORY.'/'.$token.'.xlsx'))->toBeFalse()
        ->and(Storage::disk('local')->exists(PesertaImportService::TEMP_DIRECTORY.'/'.$token.'.json'))->toBeFalse();

    // Simulasi file kedaluwarsa > 1 jam ditolak saat resolve dan dibersihkan
    $service = app(PesertaImportService::class);
    $expiredToken = $service->storeTemporaryImport($file, $this->userDosen1->id_pengguna, $this->kelas1->id_kelas);
    $metaPath = PesertaImportService::TEMP_DIRECTORY.'/'.$expiredToken.'.json';
    $meta = json_decode((string) Storage::disk('local')->get($metaPath), true);
    $meta['expires_at'] = now()->subMinute()->timestamp;
    Storage::disk('local')->put($metaPath, json_encode($meta));

    expect($service->resolveTemporaryImportPath($expiredToken, $this->userDosen1->id_pengguna, $this->kelas1->id_kelas))->toBeNull()
        ->and(Storage::disk('local')->exists(PesertaImportService::TEMP_DIRECTORY.'/'.$expiredToken.'.xlsx'))->toBeFalse();
});
