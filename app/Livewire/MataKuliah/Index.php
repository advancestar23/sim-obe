<?php

namespace App\Livewire\MataKuliah;

use App\Models\Matakuliah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'kode_mk';

    public string $sortDirection = 'asc';

    public bool $confirmingDeletion = false;

    public ?string $deleteKodeMk = null;

    public ?string $deleteNamaMk = null;

    public ?int $deleteSks = null;

    public ?string $deleteDosenNama = null;

    public function mount(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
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
        if (! in_array($field, ['kode_mk', 'nama_mk', 'sks', 'dosen_koordinator'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function confirmDelete(string $kode): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $mk = Matakuliah::with('dosenKoordinator')->findOrFail($kode);

        $this->deleteKodeMk = $mk->kode_mk;
        $this->deleteNamaMk = $mk->nama_mk;
        $this->deleteSks = $mk->sks;
        $this->deleteDosenNama = $mk->dosenKoordinator?->nama_dosen ?? '-';
        $this->confirmingDeletion = true;
    }

    public function cancelDelete(): void
    {
        $this->resetDeleteState();
    }

    public function delete(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        if (! $this->deleteKodeMk) {
            return;
        }

        $mk = Matakuliah::find($this->deleteKodeMk);

        if (! $mk) {
            $this->resetDeleteState();

            return;
        }

        if ($mk->isDipakai()) {
            session()->flash('error', 'MK tidak dapat dihapus karena masih memiliki kelas atau CPMK.');
            $this->resetDeleteState();

            return;
        }

        DB::transaction(function () use ($mk) {
            $mk->mkCpls()->delete();
            $mk->delete();
        });

        session()->flash('status', 'Data berhasil dihapus');
        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->deleteKodeMk = null;
        $this->deleteNamaMk = null;
        $this->deleteSks = null;
        $this->deleteDosenNama = null;
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $query = Matakuliah::query()
            ->select('matakuliah.*')
            ->leftJoin('dosen', 'matakuliah.id_dosen_kordinator', '=', 'dosen.id_dosen')
            ->with(['dosenKoordinator', 'cpls']);

        if (trim($this->search) !== '') {
            $searchTerm = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('matakuliah.kode_mk', 'like', $searchTerm)
                    ->orWhere('matakuliah.nama_mk', 'like', $searchTerm);
            });
        }

        if ($this->sortField === 'kode_mk') {
            $query->orderByRaw('LENGTH(matakuliah.kode_mk) '.$this->sortDirection.', matakuliah.kode_mk '.$this->sortDirection);
        } elseif ($this->sortField === 'dosen_koordinator') {
            $query->orderBy('dosen.nama_dosen', $this->sortDirection);
        } else {
            $query->orderBy('matakuliah.'.$this->sortField, $this->sortDirection);
        }

        $matakuliahs = $query->paginate($this->perPage);

        return view('livewire.mata-kuliah.index', [
            'matakuliahs' => $matakuliahs,
        ])->layout('layouts.app', [
            'title' => 'Kelola Data Mata Kuliah',
        ]);
    }
}
