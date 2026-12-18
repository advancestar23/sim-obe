<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\Mahasiswa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use Throwable;

class PesertaImportService
{
    public const TEMP_DIRECTORY = 'imports/peserta-kelas';

    public const MAX_FILE_SIZE_KB = 2048;

    public const TEMP_TTL_SECONDS = 3600;

    /**
     * Menghapus seluruh file import sementara yang sudah melewati batas waktu 1 jam.
     */
    public function cleanupExpiredFiles(): void
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::TEMP_DIRECTORY)) {
            return;
        }

        $now = now()->timestamp;

        foreach ($disk->files(self::TEMP_DIRECTORY) as $path) {
            if (str_ends_with($path, '.json')) {
                $token = basename($path, '.json');
                $expired = false;

                try {
                    $meta = json_decode((string) $disk->get($path), true);
                    if (! is_array($meta) || ! isset($meta['expires_at']) || $now > (int) $meta['expires_at']) {
                        $expired = true;
                    }
                } catch (Throwable) {
                    $expired = true;
                }

                if ($expired) {
                    $this->deleteTemporaryImport($token);
                }

                continue;
            }

            if (str_ends_with($path, '.xlsx')) {
                $token = basename($path, '.xlsx');
                $metaPath = self::TEMP_DIRECTORY.'/'.$token.'.json';
                if (! $disk->exists($metaPath) || ($now - $disk->lastModified($path)) > self::TEMP_TTL_SECONDS) {
                    $this->deleteTemporaryImport($token);
                }
            }
        }
    }

    /**
     * Menyimpan salinan file .xlsx di storage privat dengan nama acak serta metadata pengguna & kelas.
     */
    public function storeTemporaryImport(UploadedFile $uploadedFile, int $idPengguna, int $idKelas): string
    {
        $this->cleanupExpiredFiles();

        $token = (string) Str::uuid();
        $disk = Storage::disk('local');
        $xlsxPath = self::TEMP_DIRECTORY.'/'.$token.'.xlsx';
        $metaPath = self::TEMP_DIRECTORY.'/'.$token.'.json';

        $content = file_get_contents($uploadedFile->getRealPath());
        if ($content === false) {
            throw new \RuntimeException('File unggahan tidak dapat dibaca.');
        }

        $disk->put($xlsxPath, $content);
        $disk->put($metaPath, json_encode([
            'id_pengguna' => $idPengguna,
            'id_kelas' => $idKelas,
            'created_at' => now()->timestamp,
            'expires_at' => now()->addSeconds(self::TEMP_TTL_SECONDS)->timestamp,
        ], JSON_THROW_ON_ERROR));

        return $token;
    }

    /**
     * Memverifikasi kepemilikan pengguna, kelas, dan masa berlaku token import sementara.
     */
    public function resolveTemporaryImportPath(?string $token, int $idPengguna, int $idKelas): ?string
    {
        if (! $token || ! Str::isUuid($token)) {
            return null;
        }

        $disk = Storage::disk('local');
        $xlsxPath = self::TEMP_DIRECTORY.'/'.$token.'.xlsx';
        $metaPath = self::TEMP_DIRECTORY.'/'.$token.'.json';

        if (! $disk->exists($xlsxPath) || ! $disk->exists($metaPath)) {
            return null;
        }

        $meta = json_decode((string) $disk->get($metaPath), true);
        if (! is_array($meta)) {
            $this->deleteTemporaryImport($token);

            return null;
        }

        if ((int) ($meta['id_pengguna'] ?? 0) !== $idPengguna || (int) ($meta['id_kelas'] ?? 0) !== $idKelas) {
            return null;
        }

        if (now()->timestamp > (int) ($meta['expires_at'] ?? 0)) {
            $this->deleteTemporaryImport($token);

            return null;
        }

        return $disk->path($xlsxPath);
    }

    /**
     * Menghapus file sementara beserta metadata-nya dari storage privat.
     */
    public function deleteTemporaryImport(?string $token): void
    {
        if (! $token || ! Str::isUuid($token)) {
            return;
        }

        $disk = Storage::disk('local');
        $disk->delete([
            self::TEMP_DIRECTORY.'/'.$token.'.xlsx',
            self::TEMP_DIRECTORY.'/'.$token.'.json',
        ]);
    }

    /**
     * Membaca dan memvalidasi baris file Excel (.xlsx) sesuai aturan A3, KF-PESERTA-21, dan KF-PESERTA-22.
     *
     * @return array{
     *     ok: bool,
     *     errors: array<int, string>,
     *     rows: array<int, array{row_number: int, nim: string, nama_excel: string}>
     * }
     */
    public function parseAndValidateFile(string $absolutePath): array
    {
        if (! is_file($absolutePath)) {
            return [
                'ok' => false,
                'errors' => ['File import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang file.'],
                'rows' => [],
            ];
        }

        try {
            $reader = new Xlsx;
            $reader->setReadDataOnly(false);

            if (! $reader->canRead($absolutePath)) {
                return [
                    'ok' => false,
                    'errors' => ['File yang diunggah bukan file .xlsx yang valid.'],
                    'rows' => [],
                ];
            }

            $spreadsheet = $reader->load($absolutePath);
        } catch (Throwable) {
            return [
                'ok' => false,
                'errors' => ['File bukan .xlsx yang valid atau tidak dapat dibaca.'],
                'rows' => [],
            ];
        }

        if ($spreadsheet->getSheetCount() < 1) {
            return [
                'ok' => false,
                'errors' => ['Sheet pertama tidak ditemukan pada file Excel.'],
                'rows' => [],
            ];
        }

        $sheet = $spreadsheet->getSheet(0);
        $highestRow = $sheet->getHighestDataRow();
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow < 1) {
            return [
                'ok' => false,
                'errors' => ['Header NIM dan Nama tidak ditemukan pada baris pertama.'],
                'rows' => [],
            ];
        }

        $nimCol = null;
        $namaCol = null;

        for ($col = 1; $col <= $highestColIndex; $col++) {
            $header = mb_strtolower(trim($this->extractHeaderText($sheet->getCell([$col, 1]))));
            if ($header === 'nim' && $nimCol === null) {
                $nimCol = $col;
            } elseif ($header === 'nama' && $namaCol === null) {
                $namaCol = $col;
            }
        }

        if ($nimCol === null || $namaCol === null) {
            return [
                'ok' => false,
                'errors' => ['Header NIM dan Nama harus ada pada baris pertama sheet pertama.'],
                'rows' => [],
            ];
        }

        $rows = [];
        $errors = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            $isRowEmpty = true;
            for ($col = 1; $col <= $highestColIndex; $col++) {
                $val = $sheet->getCell([$col, $row])->getValue();
                if ($val instanceof RichText) {
                    $val = $val->getPlainText();
                }
                if ($val !== null && trim((string) $val) !== '') {
                    $isRowEmpty = false;
                    break;
                }
            }

            if ($isRowEmpty) {
                continue;
            }

            // Penting: ekstrak tiap sel langsung sebelum memanggil getCell() berikutnya agar referensi flyweight Cell PhpSpreadsheet tidak tertimpa
            $nimParsed = $this->parseNimCell($sheet->getCell([$nimCol, $row]), $row);
            $nama = trim($this->extractPlainText($sheet->getCell([$namaCol, $row])));

            if ($nimParsed['error'] === null && $nimParsed['value'] === '' && $nama === '') {
                continue;
            }

            if ($nimParsed['error'] !== null) {
                $errors[] = $nimParsed['error'];

                continue;
            }

            $nim = $nimParsed['value'];

            if ($nim === '') {
                $errors[] = "Baris {$row}: NIM wajib diisi.";

                continue;
            }

            if (! preg_match('/^[0-9]+$/', $nim) || strlen($nim) < 12 || strlen($nim) > 50) {
                $errors[] = "Baris {$row}: NIM '{$nim}' harus berisi angka saja dengan panjang 12 sampai 50 digit.";

                continue;
            }

            if ($nama === '') {
                $errors[] = "Baris {$row}: Nama wajib diisi untuk NIM {$nim}.";

                continue;
            }

            if (mb_strlen($nama) > 100) {
                $errors[] = "Baris {$row}: Nama untuk NIM {$nim} maksimal 100 karakter.";

                continue;
            }

            $rows[] = [
                'row_number' => $row,
                'nim' => $nim,
                'nama_excel' => $nama,
            ];
        }

        if (! empty($errors)) {
            return [
                'ok' => false,
                'errors' => $errors,
                'rows' => [],
            ];
        }

        if (empty($rows)) {
            return [
                'ok' => false,
                'errors' => ['File Excel tidak memiliki baris data peserta.'],
                'rows' => [],
            ];
        }

        return [
            'ok' => true,
            'errors' => [],
            'rows' => $rows,
        ];
    }

    /**
     * Membangun pratinjau terkelompok dan mendeteksi seluruh penyebab batal (KF-PESERTA-23..26).
     *
     * @param  array<int, array{row_number: int, nim: string, nama_excel: string}>  $rows
     * @return array{
     *     can_save: bool,
     *     blocking_errors: array<int, string>,
     *     groups: array{
     *         sudah_terdaftar: array<int, array<string, mixed>>,
     *         akan_dibuat_baru: array<int, array<string, mixed>>,
     *         akan_diaktifkan_kembali: array<int, array<string, mixed>>,
     *         sudah_menjadi_peserta: array<int, array<string, mixed>>
     *     },
     *     not_in_file: array<int, array{nim: string, nama_mhs: string, semester: string}>
     * }
     */
    public function buildPreview(Kelas $kelas, array $rows): array
    {
        $blockingErrors = [];
        $nimRowsMap = [];

        foreach ($rows as $row) {
            $nimRowsMap[$row['nim']][] = $row['row_number'];
        }

        foreach ($nimRowsMap as $nim => $rowNumbers) {
            if (count($rowNumbers) > 1) {
                $blockingErrors[] = "NIM {$nim} ganda di dalam file (baris ".implode(', ', $rowNumbers).').';
            }
        }

        $uniqueNims = array_keys($nimRowsMap);

        $mahasiswaRecords = Mahasiswa::with('pengguna')
            ->whereIn('nim', $uniqueNims)
            ->get()
            ->keyBy('nim');

        $existingMhsIds = $mahasiswaRecords->pluck('id_mhs')->all();

        $existingClassKuliah = empty($existingMhsIds)
            ? collect()
            : Kuliah::where('id_kelas', $kelas->id_kelas)
                ->whereIn('id_mhs', $existingMhsIds)
                ->get()
                ->keyBy('id_mhs');

        $otherClassKuliah = empty($existingMhsIds)
            ? collect()
            : Kuliah::where('status_krs', 'submitted')
                ->where('id_kelas', '!=', $kelas->id_kelas)
                ->whereHas('kelas', fn ($q) => $q->where('kode_mk', $kelas->kode_mk))
                ->whereIn('id_mhs', $existingMhsIds)
                ->get()
                ->keyBy('id_mhs');

        $hasNewStudents = false;
        foreach ($rows as $row) {
            if (! isset($mahasiswaRecords[$row['nim']])) {
                $hasNewStudents = true;
                break;
            }
        }

        // Indeks nama mahasiswa yang sudah ada di sistem untuk peringatan nama kembar (KF-PESERTA-24)
        $systemNameMap = [];
        if ($hasNewStudents) {
            Mahasiswa::query()
                ->select(['nim', 'nama_mhs'])
                ->orderBy('nim')
                ->get()
                ->each(function (Mahasiswa $mhs) use (&$systemNameMap): void {
                    $normalized = $this->normalizeName($mhs->nama_mhs);
                    if ($normalized !== '' && ! isset($systemNameMap[$normalized])) {
                        $systemNameMap[$normalized] = $mhs->nim;
                    }
                });
        }

        $groups = [
            'sudah_terdaftar' => [],
            'akan_dibuat_baru' => [],
            'akan_diaktifkan_kembali' => [],
            'sudah_menjadi_peserta' => [],
        ];

        $processedNims = [];

        foreach ($rows as $row) {
            $nim = $row['nim'];
            if (isset($processedNims[$nim])) {
                continue;
            }
            $processedNims[$nim] = true;

            $mhs = $mahasiswaRecords->get($nim);

            if (! $mhs) {
                $normalizedExcel = $this->normalizeName($row['nama_excel']);
                $sameNameWarning = null;
                if ($normalizedExcel !== '' && isset($systemNameMap[$normalizedExcel])) {
                    $sameNameWarning = "Nama sama dengan NIM {$systemNameMap[$normalizedExcel]}. Periksa kembali.";
                }

                $groups['akan_dibuat_baru'][] = [
                    'row_number' => $row['row_number'],
                    'nim' => $nim,
                    'nama_excel' => $row['nama_excel'],
                    'same_name_warning' => $sameNameWarning,
                ];

                continue;
            }

            // Mahasiswa dengan akun nonaktif ditolak; mahasiswa tanpa akun (id_pengguna NULL) diperbolehkan (KF-PESERTA-25)
            if ($mhs->pengguna !== null && ! $mhs->pengguna->is_active) {
                $blockingErrors[] = "NIM {$nim}: Akun mahasiswa berstatus nonaktif.";
            }

            if ($otherClassKuliah->has($mhs->id_mhs)) {
                $blockingErrors[] = "NIM {$nim}: Sudah menjadi peserta aktif di kelas lain pada mata kuliah yang sama.";
            }

            $nameDiffers = $this->normalizeName($row['nama_excel']) !== $this->normalizeName($mhs->nama_mhs);
            $kuliah = $existingClassKuliah->get($mhs->id_mhs);

            if ($kuliah && $kuliah->status_krs === 'submitted') {
                $groups['sudah_menjadi_peserta'][] = [
                    'row_number' => $row['row_number'],
                    'nim' => $nim,
                    'nama_excel' => $row['nama_excel'],
                    'nama_sistem' => $mhs->nama_mhs,
                    'name_differs' => $nameDiffers,
                ];
            } elseif ($kuliah && $kuliah->status_krs === 'dibatalkan') {
                $groups['akan_diaktifkan_kembali'][] = [
                    'row_number' => $row['row_number'],
                    'nim' => $nim,
                    'nama_excel' => $row['nama_excel'],
                    'nama_sistem' => $mhs->nama_mhs,
                    'name_differs' => $nameDiffers,
                ];
            } else {
                $groups['sudah_terdaftar'][] = [
                    'row_number' => $row['row_number'],
                    'nim' => $nim,
                    'nama_excel' => $row['nama_excel'],
                    'nama_sistem' => $mhs->nama_mhs,
                    'name_differs' => $nameDiffers,
                ];
            }
        }

        // Daftar peserta aktif kelas ini yang tidak ada di file (KF-PESERTA-26)
        $notInFile = Kuliah::query()
            ->with('mahasiswa')
            ->join('mahasiswa', 'kuliah.id_mhs', '=', 'mahasiswa.id_mhs')
            ->where('kuliah.id_kelas', $kelas->id_kelas)
            ->where('kuliah.status_krs', 'submitted')
            ->whereNotIn('mahasiswa.nim', $uniqueNims)
            ->orderBy('mahasiswa.nim')
            ->select('kuliah.*')
            ->get()
            ->map(fn (Kuliah $k): array => [
                'nim' => $k->mahasiswa?->nim ?? '-',
                'nama_mhs' => $k->mahasiswa?->nama_mhs ?? '-',
                'semester' => $k->semester,
            ])
            ->values()
            ->all();

        $previewRows = [];
        $groupOrder = [
            'sudah_terdaftar' => 'Sudah terdaftar',
            'akan_dibuat_baru' => 'Akan dibuat baru',
            'akan_diaktifkan_kembali' => 'Akan diaktifkan kembali',
            'sudah_menjadi_peserta' => 'Sudah menjadi peserta',
        ];

        foreach ($groupOrder as $key => $label) {
            foreach ($groups[$key] as $item) {
                $previewRows[] = [
                    'status_key' => $key,
                    'status_label' => $label,
                    'row_number' => $item['row_number'],
                    'nim' => $item['nim'],
                    'nama_excel' => $item['nama_excel'],
                    'nama_sistem' => $item['nama_sistem'] ?? null,
                    'name_differs' => (bool) ($item['name_differs'] ?? false),
                    'same_name_warning' => $item['same_name_warning'] ?? null,
                ];
            }
        }

        return [
            'can_save' => empty($blockingErrors),
            'blocking_errors' => $blockingErrors,
            'groups' => $groups,
            'preview_rows' => $previewRows,
            'not_in_file' => $notInFile,
        ];
    }

    /**
     * Membaca ulang file dan memvalidasi ulang penuh terhadap DB dalam satu transaksi atomik (KF-PESERTA-27).
     *
     * @return array{
     *     ok: bool,
     *     errors: array<int, string>,
     *     summary: array{added: int, created_students: int, reactivated: int, skipped: int}
     * }
     */
    public function commitImportFromFile(Kelas $kelas, string $absolutePath, string $canonicalSemester): array
    {
        $parsed = $this->parseAndValidateFile($absolutePath);
        if (! $parsed['ok']) {
            return [
                'ok' => false,
                'errors' => $parsed['errors'],
                'summary' => ['added' => 0, 'created_students' => 0, 'reactivated' => 0, 'skipped' => 0],
            ];
        }

        $rows = $parsed['rows'];

        try {
            return DB::transaction(function () use ($kelas, $rows, $canonicalSemester): array {
                $blockingErrors = [];
                $nimRowsMap = [];

                foreach ($rows as $row) {
                    $nimRowsMap[$row['nim']][] = $row['row_number'];
                }

                foreach ($nimRowsMap as $nim => $rowNumbers) {
                    if (count($rowNumbers) > 1) {
                        $blockingErrors[] = "NIM {$nim} ganda di dalam file (baris ".implode(', ', $rowNumbers).').';
                    }
                }

                if (! empty($blockingErrors)) {
                    return [
                        'ok' => false,
                        'errors' => $blockingErrors,
                        'summary' => ['added' => 0, 'created_students' => 0, 'reactivated' => 0, 'skipped' => 0],
                    ];
                }

                $added = 0;
                $createdStudents = 0;
                $reactivated = 0;
                $skipped = 0;

                foreach ($rows as $row) {
                    $nim = $row['nim'];

                    $mhs = Mahasiswa::with('pengguna')
                        ->where('nim', $nim)
                        ->lockForUpdate()
                        ->first();

                    if (! $mhs) {
                        // Tangani import bersamaan NIM baru yang sama secara aman dengan insertOrIgnore + lockForUpdate
                        $inserted = DB::table('mahasiswa')->insertOrIgnore([
                            'id_pengguna' => null,
                            'nama_mhs' => $row['nama_excel'],
                            'nim' => $nim,
                        ]);

                        if ($inserted > 0) {
                            $createdStudents++;
                        }

                        $mhs = Mahasiswa::with('pengguna')
                            ->where('nim', $nim)
                            ->lockForUpdate()
                            ->firstOrFail();
                    }

                    if ($mhs->pengguna !== null && ! $mhs->pengguna->is_active) {
                        $blockingErrors[] = "NIM {$nim}: Akun mahasiswa berstatus nonaktif.";

                        continue;
                    }

                    $hasOtherClassActive = Kuliah::where('status_krs', 'submitted')
                        ->where('id_kelas', '!=', $kelas->id_kelas)
                        ->whereHas('kelas', fn ($q) => $q->where('kode_mk', $kelas->kode_mk))
                        ->where('id_mhs', $mhs->id_mhs)
                        ->lockForUpdate()
                        ->exists();

                    if ($hasOtherClassActive) {
                        $blockingErrors[] = "NIM {$nim}: Sudah menjadi peserta aktif di kelas lain pada mata kuliah yang sama.";

                        continue;
                    }

                    $existingKuliah = Kuliah::where('id_kelas', $kelas->id_kelas)
                        ->where('id_mhs', $mhs->id_mhs)
                        ->lockForUpdate()
                        ->first();

                    if ($existingKuliah) {
                        if ($existingKuliah->status_krs === 'submitted') {
                            $skipped++;
                        } else {
                            $existingKuliah->update([
                                'status_krs' => 'submitted',
                                'semester' => $canonicalSemester,
                            ]);
                            $reactivated++;
                        }
                    } else {
                        Kuliah::create([
                            'id_kelas' => $kelas->id_kelas,
                            'id_mhs' => $mhs->id_mhs,
                            'semester' => $canonicalSemester,
                            'status_krs' => 'submitted',
                        ]);
                        $added++;
                    }
                }

                if (! empty($blockingErrors)) {
                    throw new \DomainException(implode("\n", $blockingErrors));
                }

                return [
                    'ok' => true,
                    'errors' => [],
                    'summary' => [
                        'added' => $added,
                        'created_students' => $createdStudents,
                        'reactivated' => $reactivated,
                        'skipped' => $skipped,
                    ],
                ];
            });
        } catch (\DomainException $e) {
            return [
                'ok' => false,
                'errors' => explode("\n", $e->getMessage()),
                'summary' => ['added' => 0, 'created_students' => 0, 'reactivated' => 0, 'skipped' => 0],
            ];
        }
    }

    public function normalizeName(string $name): string
    {
        return preg_replace('/\s+/u', ' ', mb_strtolower(trim($name))) ?? '';
    }

    protected function extractHeaderText(Cell $cell): string
    {
        $val = $cell->getValue();
        if ($val instanceof RichText) {
            return $val->getPlainText();
        }

        if ($val === null) {
            return '';
        }

        return (string) $val;
    }

    protected function extractPlainText(Cell $cell): string
    {
        $val = $cell->getValue();
        if ($val instanceof RichText) {
            return $val->getPlainText();
        }

        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
            $calculated = $cell->getCalculatedValue();

            return $calculated === null ? '' : (string) $calculated;
        }

        if ($val === null) {
            return '';
        }

        return (string) $val;
    }

    /**
     * Membaca sel NIM sesuai aturan A3: teks atau bilangan bulat; tolak notasi ilmiah atau desimal.
     *
     * @return array{value: string, error: ?string}
     */
    protected function parseNimCell(Cell $cell, int $rowNumber): array
    {
        $dataType = $cell->getDataType();
        $raw = $cell->getValue();

        if ($dataType === DataType::TYPE_FORMULA) {
            $raw = $cell->getCalculatedValue();
            if (is_int($raw) || is_float($raw)) {
                $dataType = DataType::TYPE_NUMERIC;
            } elseif (is_string($raw)) {
                $dataType = DataType::TYPE_STRING;
            } elseif ($raw === null) {
                $dataType = DataType::TYPE_NULL;
            }
        }

        if ($dataType === DataType::TYPE_NULL || $raw === null) {
            return ['value' => '', 'error' => null];
        }

        if ($dataType === DataType::TYPE_NUMERIC) {
            $formatCode = (string) $cell->getStyle()->getNumberFormat()->getFormatCode();
            if (stripos($formatCode, 'E+') !== false || stripos($formatCode, 'E-') !== false) {
                return [
                    'value' => '',
                    'error' => "Baris {$rowNumber}: NIM tidak boleh menggunakan notasi ilmiah atau desimal.",
                ];
            }

            if (is_int($raw)) {
                return ['value' => (string) $raw, 'error' => null];
            }

            if (is_float($raw)) {
                $rawStr = (string) $raw;
                if (
                    str_contains($rawStr, 'E')
                    || str_contains($rawStr, 'e')
                    || str_contains($rawStr, '.')
                    || fmod($raw, 1.0) !== 0.0
                ) {
                    return [
                        'value' => '',
                        'error' => "Baris {$rowNumber}: NIM tidak boleh menggunakan notasi ilmiah atau desimal.",
                    ];
                }

                return ['value' => $rawStr, 'error' => null];
            }
        }

        $text = $raw instanceof RichText ? $raw->getPlainText() : (string) $raw;
        $trimmed = trim($text);

        if ($trimmed === '') {
            return ['value' => '', 'error' => null];
        }

        if (
            preg_match('/^[+-]?\d+(\.\d+)?[eE][+-]?\d+$/', $trimmed)
            || preg_match('/^[+-]?\d+[.,]\d+$/', $trimmed)
        ) {
            return [
                'value' => '',
                'error' => "Baris {$rowNumber}: NIM '{$trimmed}' tidak boleh menggunakan notasi ilmiah atau desimal.",
            ];
        }

        return ['value' => $trimmed, 'error' => null];
    }
}
