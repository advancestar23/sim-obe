<?php

namespace App\Livewire\Cpmk;

use App\Models\Matakuliah;
use App\Models\MkCpmk;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class DosenIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $selectedMk = '';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'kode_mk';

    public string $sortDirection = 'asc';

    /**
     * @var array<string, mixed>
     */
    protected $queryString = [
        'selectedMk' => ['except' => '', 'as' => 'mk'],
        'search' => ['except' => ''],
        'perPage' => ['except' => 10],
    ];

    public function mount(): void
    {
        $user = auth()->user();

        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $isKoordinator = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)->exists();
        if (! $isKoordinator) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedMk(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['kode_mk', 'kode_cpmk'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function render(): View
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $coordinatedMks = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)
            ->orderBy('kode_mk')
            ->get();

        if ($coordinatedMks->isEmpty()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $coordinatedMkKodes = $coordinatedMks->pluck('kode_mk');

        $query = MkCpmk::query()
            ->join('cpmk', 'mk_cpmk.kode_cpmk', '=', 'cpmk.kode_cpmk')
            ->select('mk_cpmk.*')
            ->with(['matakuliah', 'cpmk', 'asesmens' => function ($q) {
                $q->whereNull('deleted_at')
                    ->orderByRaw("FIELD(teknik_penilaian, 'tugas', 'quiz', 'uts', 'uas')");
            }])
            ->whereIn('mk_cpmk.kode_mk', $coordinatedMkKodes)
            ->whereNull('mk_cpmk.deleted_at');

        if ($this->selectedMk !== '' && $coordinatedMkKodes->contains($this->selectedMk)) {
            $query->where('mk_cpmk.kode_mk', $this->selectedMk);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('cpmk.kode_cpmk', 'like', $term)
                    ->orWhere('cpmk.deskripsi_cpmk', 'like', $term)
                    ->orWhereHas('matakuliah', function ($mq) use ($term) {
                        $mq->where('kode_mk', 'like', $term)
                            ->orWhere('nama_mk', 'like', $term);
                    });
            });
        }

        $direction = strtolower($this->sortDirection) === 'desc' ? 'desc' : 'asc';
        if ($this->sortField === 'kode_mk') {
            $query->orderBy('mk_cpmk.kode_mk', $direction);
        } else {
            $query->orderBy('cpmk.kode_cpmk', $direction);
        }

        $cpmks = $query->paginate($this->perPage);

        $selectedMkModel = null;
        if ($this->selectedMk !== '' && $coordinatedMkKodes->contains($this->selectedMk)) {
            $selectedMkModel = $coordinatedMks->firstWhere('kode_mk', $this->selectedMk);
        }

        return view('livewire.cpmk.dosen-index', [
            'cpmks' => $cpmks,
            'coordinatedMks' => $coordinatedMks,
            'selectedMkModel' => $selectedMkModel,
        ])->layout('layouts.app', [
            'title' => 'Capaian Pembelajaran Mata Kuliah (CPMK)',
        ]);
    }
}
