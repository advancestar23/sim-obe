<?php

namespace App\Livewire\PesertaKelas;

use App\Models\Kelas;
use App\Models\Kuliah;
use App\Services\PesertaImportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class Import extends Component
{
    use WithFileUploads;

    #[Url(as: 'kelas')]
    public ?int $selectedKelasId = null;

    public string $semester = '';

    public mixed $excelFile = null;

    #[Locked]
    public ?string $importToken = null;

    public ?array $importPreview = null;

    public function mount(?int $kelas = null): void
    {
        $this->ensureAuthorizedDosen();

        if ($kelas) {
            $this->selectedKelasId = $kelas;
        } elseif (request()->query('kelas')) {
            $this->selectedKelasId = (int) request()->query('kelas');
        }

        $this->resolveAuthorizedKelas();

        $dosen = auth()->user()->dosen;
        $latestKuliah = Kuliah::whereHas('kelas', function ($q) use ($dosen) {
            $q->where('id_dosen', $dosen->id_dosen);
        })->orderByDesc('id_kuliah')->first();

        if ($latestKuliah && ! empty($latestKuliah->semester)) {
            $this->semester = $latestKuliah->semester;
        }
    }

    protected function ensureAuthorizedDosen(): void
    {
        $user = auth()->user();
        if (! $user?->isDosen() || ! $user->dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    protected function resolveAuthorizedKelas(): Kelas
    {
        $dosen = auth()->user()->dosen;
        $kelas = Kelas::where('id_kelas', $this->selectedKelasId)
            ->where('id_dosen', $dosen->id_dosen)
            ->with('matakuliah')
            ->first();

        if (! $kelas) {
            abort(403, 'Akses kelas tidak diizinkan atau kelas tidak ditemukan.');
        }

        return $kelas;
    }

    protected function validateAndNormalizeSemester(): ?string
    {
        $semesterRaw = trim($this->semester);

        if ($semesterRaw === '') {
            $this->addError('semester', 'Data tidak boleh kosong');

            return null;
        }

        if (! preg_match('/^(\d{4})\/(\d{4})\s+(ganjil|genap)$/i', $semesterRaw, $matches)) {
            $this->addError('semester', 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap');

            return null;
        }

        $tahunAwal = (int) $matches[1];
        $tahunAkhir = (int) $matches[2];
        $tipe = ucfirst(strtolower($matches[3]));

        if ($tahunAkhir !== $tahunAwal + 1) {
            $this->addError('semester', 'Format semester harus seperti 2026/2027 Ganjil atau 2026/2027 Genap');

            return null;
        }

        $currentYear = (int) date('Y');
        if ($tahunAwal < ($currentYear - 1) || $tahunAwal > ($currentYear + 1)) {
            $this->addError('semester', 'Tahun semester harus dalam rentang tahun berjalan ± 1');

            return null;
        }

        return "{$tahunAwal}/{$tahunAkhir} {$tipe}";
    }

    public function updatedExcelFile(PesertaImportService $importService): void
    {
        $this->clearImportPreview($importService);
        $this->resetErrorBag(['excelFile', 'import']);
    }

    protected function clearImportPreview(PesertaImportService $importService): void
    {
        if ($this->importToken !== null) {
            $importService->deleteTemporaryImport($this->importToken);
            $this->importToken = null;
        }

        $this->importPreview = null;
    }

    public function previewImport(PesertaImportService $importService): void
    {
        $this->ensureAuthorizedDosen();
        $kelas = $this->resolveAuthorizedKelas();

        $this->resetErrorBag();
        $this->clearImportPreview($importService);

        $canonicalSemester = $this->validateAndNormalizeSemester();

        if (! $this->excelFile) {
            $this->addError('excelFile', 'File Excel (.xlsx) wajib dipilih.');
        } else {
            $extension = strtolower((string) $this->excelFile->getClientOriginalExtension());
            $sizeKb = (int) ceil(($this->excelFile->getSize() ?? 0) / 1024);

            if ($extension !== 'xlsx') {
                $this->addError('excelFile', 'File harus berformat .xlsx yang valid.');
            } elseif ($sizeKb > PesertaImportService::MAX_FILE_SIZE_KB) {
                $this->addError('excelFile', 'Ukuran file maksimal 2 MB.');
            }
        }

        if ($canonicalSemester === null || $this->getErrorBag()->isNotEmpty()) {
            if ($this->getErrorBag()->has('semester') && $this->getErrorBag()->has('excelFile')) {
                $this->addError('general', 'Data tidak boleh kosong');
            }

            return;
        }

        $this->semester = $canonicalSemester;

        try {
            $token = $importService->storeTemporaryImport(
                $this->excelFile,
                (int) auth()->user()->id_pengguna,
                $kelas->id_kelas
            );

            $absolutePath = $importService->resolveTemporaryImportPath(
                $token,
                (int) auth()->user()->id_pengguna,
                $kelas->id_kelas
            );

            if ($absolutePath === null) {
                $this->addError('excelFile', 'File unggahan tidak dapat diproses, coba lagi.');

                return;
            }

            $parsed = $importService->parseAndValidateFile($absolutePath);

            if (! $parsed['ok']) {
                $importService->deleteTemporaryImport($token);
                foreach ($parsed['errors'] as $errorMessage) {
                    $this->addError('import', $errorMessage);
                }
                $this->addError('excelFile', $parsed['errors'][0] ?? 'File Excel tidak valid.');

                return;
            }

            $this->importToken = $token;
            $this->importPreview = $importService->buildPreview($kelas, $parsed['rows']);
            $this->excelFile = null;
        } catch (Throwable) {
            if (isset($token)) {
                $importService->deleteTemporaryImport($token);
            }
            $this->addError('excelFile', 'File Excel tidak dapat diproses, pastikan format .xlsx valid.');
        }
    }

    public function cancelImportPreview(PesertaImportService $importService): void
    {
        $this->ensureAuthorizedDosen();
        $this->resolveAuthorizedKelas();

        $this->clearImportPreview($importService);
        $this->excelFile = null;
        $this->resetErrorBag();
    }

    public function confirmImport(PesertaImportService $importService): mixed
    {
        $this->ensureAuthorizedDosen();
        $kelas = $this->resolveAuthorizedKelas();

        $this->resetErrorBag();
        $canonicalSemester = $this->validateAndNormalizeSemester();
        if ($canonicalSemester === null) {
            return null;
        }

        $absolutePath = $importService->resolveTemporaryImportPath(
            $this->importToken,
            (int) auth()->user()->id_pengguna,
            $kelas->id_kelas
        );

        if ($absolutePath === null) {
            $this->clearImportPreview($importService);
            $this->addError('excelFile', 'Sesi pratinjau tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang file.');

            return null;
        }

        try {
            $result = $importService->commitImportFromFile($kelas, $absolutePath, $canonicalSemester);
        } catch (Throwable) {
            $this->addError('import', 'Import gagal diproses, silakan coba lagi.');

            return null;
        }

        if (! $result['ok']) {
            foreach ($result['errors'] as $errorMessage) {
                $this->addError('import', $errorMessage);
            }

            $parsed = $importService->parseAndValidateFile($absolutePath);
            if ($parsed['ok']) {
                $this->importPreview = $importService->buildPreview($kelas, $parsed['rows']);
            } else {
                $this->clearImportPreview($importService);
            }

            return null;
        }

        $importService->deleteTemporaryImport($this->importToken);
        $this->importToken = null;
        $this->importPreview = null;

        $summary = $result['summary'];
        session()->flash(
            'status',
            "Import selesai: {$summary['added']} peserta ditambahkan ({$summary['created_students']} mahasiswa baru dibuat), {$summary['reactivated']} diaktifkan kembali, {$summary['skipped']} dilewati."
        );

        return redirect()->route('peserta-kelas.index', ['kelas' => $this->selectedKelasId]);
    }

    public function render(): View
    {
        $this->ensureAuthorizedDosen();
        $kelas = $this->resolveAuthorizedKelas();
        $kelas->loadMissing(['matakuliah', 'dosenPengampu']);

        return view('livewire.peserta-kelas.import', [
            'kelas' => $kelas,
        ])->layout('layouts.app', ['title' => 'Import Peserta Kelas']);
    }
}
