<?php

namespace App\Livewire\Cpl;

use App\Models\Cpl;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'kode_cpl';

    public string $sortDirection = 'asc';

    public bool $confirmingDeletion = false;

    public ?string $cplToDelete = null;

    public ?string $deleteKodeCpl = null;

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
        if (! in_array($field, ['kode_cpl', 'deskripsi_cpl'], true)) {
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

        $cpl = Cpl::findOrFail($kode);

        $this->cplToDelete = $cpl->kode_cpl;
        $this->deleteKodeCpl = $cpl->kode_cpl;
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

        if (! $this->cplToDelete) {
            return;
        }

        $cpl = Cpl::find($this->cplToDelete);

        if (! $cpl) {
            $this->resetDeleteState();

            return;
        }

        if ($cpl->isDipakai()) {
            session()->flash('error', 'CPL tidak dapat dihapus karena masih dipakai pada Mata Kuliah atau CPMK.');
            $this->resetDeleteState();

            return;
        }

        $cpl->delete();
        session()->flash('status', 'Data berhasil dihapus');

        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->cplToDelete = null;
        $this->deleteKodeCpl = null;
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $query = Cpl::query();

        if (trim($this->search) !== '') {
            $searchTerm = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('kode_cpl', 'like', $searchTerm)
                    ->orWhere('deskripsi_cpl', 'like', $searchTerm);
            });
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $cpls = $query->paginate($this->perPage);

        return view('livewire.cpl.index', [
            'cpls' => $cpls,
        ])->layout('layouts.app', [
            'title' => 'Kelola Data CPL',
        ]);
    }
}
