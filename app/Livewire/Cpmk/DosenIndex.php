<?php

namespace App\Livewire\Cpmk;

use App\Models\Cpmk;
use App\Models\Matakuliah;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class DosenIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'kode_mk';

    public string $sortDirection = 'asc';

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

        $coordinatedMkKodes = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)
            ->pluck('kode_mk');

        if ($coordinatedMkKodes->isEmpty()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $query = Cpmk::query()
            ->with(['matakuliah', 'asesmens' => function ($q) {
                $q->whereNull('deleted_at')
                    ->orderByRaw("FIELD(teknik_penilaian, 'tugas', 'quiz', 'uts', 'uas')");
            }])
            ->whereIn('kode_mk', $coordinatedMkKodes)
            ->whereNull('deleted_at');

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('kode_cpmk', 'like', $term)
                    ->orWhere('deskripsi_cpmk', 'like', $term)
                    ->orWhereHas('matakuliah', function ($mq) use ($term) {
                        $mq->where('kode_mk', 'like', $term)
                            ->orWhere('nama_mk', 'like', $term);
                    });
            });
        }

        if ($this->sortField === 'kode_mk') {
            $query->orderBy('kode_mk', $this->sortDirection);
        } else {
            $query->orderBy('kode_cpmk', $this->sortDirection);
        }

        $cpmks = $query->paginate($this->perPage);

        return view('livewire.cpmk.dosen-index', [
            'cpmks' => $cpmks,
        ])->layout('layouts.app', [
            'title' => 'Capaian Pembelajaran Mata Kuliah (CPMK)',
        ]);
    }
}
