<?php

namespace App\Livewire\RekapCapaianKelas;

use App\Models\Dosen;
use App\Services\CapaianService;
use App\Services\RekapKelasExportService;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class Index extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(as: 'kelas')]
    public int|string|null $selectedKelasId = null;

    #[Url(as: 'semester')]
    public string $selectedSemester = '';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'nim';

    public string $sortDirection = 'asc';

    public function mount(CapaianService $capaianService, ?int $kelas = null): void
    {
        $dosen = $this->ensureAuthorizedDosen();
        $kelasList = $capaianService->getDosenScopedClasses($dosen);

        $requestedKelas = $kelas ?? request()->query('kelas');
        if ($requestedKelas !== null && $requestedKelas !== '') {
            $this->selectedKelasId = (int) $requestedKelas;
        } elseif ($this->selectedKelasId === '') {
            $this->selectedKelasId = null;
        }

        if ($this->selectedKelasId !== null) {
            if (! $kelasList->contains('id_kelas', (int) $this->selectedKelasId)) {
                abort(403, 'Akses kelas tidak diizinkan.');
            }
            $this->selectedKelasId = (int) $this->selectedKelasId;
        } elseif ($kelasList->isNotEmpty()) {
            $this->selectedKelasId = $kelasList->first()->id_kelas;
        }

        if ($this->selectedKelasId !== null) {
            $semesters = $capaianService->getClassSemesters($this->selectedKelasId);
            if ($this->selectedSemester === '' || ! $semesters->contains($this->selectedSemester)) {
                $this->selectedSemester = $semesters->first() ?? '';
            }
        }
    }

    protected function ensureAuthorizedDosen(): Dosen
    {
        $user = auth()->user();
        if (! $user?->isDosen() || ! $user->dosen) {
            abort(403, 'Akses ditolak. Halaman ini hanya untuk Dosen.');
        }

        return $user->dosen;
    }

    public function updatedSelectedKelasId(CapaianService $capaianService): void
    {
        $dosen = $this->ensureAuthorizedDosen();

        if ($this->selectedKelasId === '' || $this->selectedKelasId === null) {
            $this->selectedKelasId = null;
            $this->selectedSemester = '';
            $this->resetPage();

            return;
        }

        $this->selectedKelasId = (int) $this->selectedKelasId;
        $kelasList = $capaianService->getDosenScopedClasses($dosen);

        if (! $kelasList->contains('id_kelas', $this->selectedKelasId)) {
            abort(403, 'Akses kelas tidak diizinkan.');
        }

        $semesters = $capaianService->getClassSemesters($this->selectedKelasId);
        $this->selectedSemester = $semesters->first() ?? '';
        $this->resetPage();
    }

    public function updatedSelectedSemester(): void
    {
        $this->ensureAuthorizedDosen();
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array((int) $this->perPage, [10, 25, 50, 100], true)) {
            $this->perPage = 10;
        }

        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['nim', 'nama_mhs'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function exportExcel(CapaianService $capaianService, RekapKelasExportService $exportService): ?StreamedResponse
    {
        $dosen = $this->ensureAuthorizedDosen();

        if ($this->selectedKelasId === '' || $this->selectedKelasId === null) {
            session()->flash('error', 'Pilih kelas terlebih dahulu.');

            return null;
        }

        $kelasId = (int) $this->selectedKelasId;
        $kelasList = $capaianService->getDosenScopedClasses($dosen);
        $selectedKelas = $kelasList->firstWhere('id_kelas', $kelasId);

        if (! $selectedKelas) {
            abort(403, 'Akses kelas tidak diizinkan.');
        }

        $semesters = $capaianService->getClassSemesters($selectedKelas->id_kelas);
        if ($semesters->isEmpty() || $this->selectedSemester === '' || ! $semesters->contains($this->selectedSemester)) {
            session()->flash('error', 'Tidak ada data');

            return null;
        }

        $rekap = $capaianService->hitungRekapCapaianKelas(
            $selectedKelas,
            $this->selectedSemester,
            $this->sortField,
            $this->sortDirection
        );

        if ($rekap['total_peserta'] === 0) {
            session()->flash('error', 'Tidak ada data');

            return null;
        }

        try {
            $binary = $exportService->generateXlsxBinary($selectedKelas, $this->selectedSemester, $rekap);
            $filename = $exportService->buildFilename($selectedKelas, $this->selectedSemester);
        } catch (Throwable) {
            session()->flash('error', 'File tidak dapat dibuat, coba lagi.');

            return null;
        }

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function render(CapaianService $capaianService): View
    {
        $dosen = $this->ensureAuthorizedDosen();
        $kelasList = $capaianService->getDosenScopedClasses($dosen);

        if ($this->selectedKelasId === '') {
            $this->selectedKelasId = null;
        }

        if ($this->selectedKelasId !== null) {
            $this->selectedKelasId = (int) $this->selectedKelasId;
            if (! $kelasList->contains('id_kelas', $this->selectedKelasId)) {
                abort(403, 'Akses kelas tidak diizinkan.');
            }
        }

        $selectedKelas = $this->selectedKelasId !== null
            ? $kelasList->firstWhere('id_kelas', $this->selectedKelasId)
            : null;

        $semesters = $selectedKelas
            ? $capaianService->getClassSemesters($selectedKelas->id_kelas)
            : collect();

        if ($selectedKelas) {
            if ($semesters->isEmpty()) {
                $this->selectedSemester = '';
            } elseif ($this->selectedSemester === '' || ! $semesters->contains($this->selectedSemester)) {
                $this->selectedSemester = (string) $semesters->first();
            }
        } else {
            $this->selectedSemester = '';
        }

        $cpmkColumns = [];
        $averages = [];
        $hasProvisional = false;
        $totalPeserta = 0;
        $paginator = null;

        if ($selectedKelas && $this->selectedSemester !== '') {
            $rekap = $capaianService->hitungRekapCapaianKelas(
                $selectedKelas,
                $this->selectedSemester,
                $this->sortField,
                $this->sortDirection
            );

            $cpmkColumns = $rekap['cpmk_columns'];
            $averages = $rekap['averages'];
            $hasProvisional = $rekap['has_provisional'];
            $totalPeserta = $rekap['total_peserta'];

            $searchTerm = mb_strtolower(trim($this->search));
            $filteredRows = collect($rekap['rows']);

            if ($searchTerm !== '') {
                $filteredRows = $filteredRows->filter(function (array $row) use ($searchTerm): bool {
                    return str_contains(mb_strtolower($row['nim']), $searchTerm)
                        || str_contains(mb_strtolower($row['nama_mhs']), $searchTerm);
                })->values();
            }

            $perPage = in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 10;
            $currentPage = max(1, (int) $this->getPage());
            $total = $filteredRows->count();
            $lastPage = max(1, (int) ceil($total / $perPage));
            if ($currentPage > $lastPage) {
                $currentPage = $lastPage;
            }

            $paginator = new LengthAwarePaginator(
                $filteredRows->forPage($currentPage, $perPage)->values(),
                $total,
                $perPage,
                $currentPage,
                [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'page',
                ]
            );
        }

        return view('livewire.rekap-capaian-kelas.index', [
            'kelasList' => $kelasList,
            'selectedKelas' => $selectedKelas,
            'semesters' => $semesters,
            'cpmkColumns' => $cpmkColumns,
            'averages' => $averages,
            'hasProvisional' => $hasProvisional,
            'totalPeserta' => $totalPeserta,
            'pesertaRows' => $paginator,
        ])->layout('layouts.app', ['title' => 'Rekap Capaian Kelas']);
    }
}
