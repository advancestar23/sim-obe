<?php

namespace App\Livewire\Dosen;

use App\Models\Dosen;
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

    public string $sortField = 'nip';

    public string $sortDirection = 'asc';

    public bool $confirmingDeletion = false;

    public ?int $dosenIdToDelete = null;

    public ?string $deleteNip = null;

    public ?string $deleteNama = null;

    public bool $deleteHasRiwayat = false;

    public string $deleteRiwayatText = '';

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
        if (! in_array($field, ['nip', 'nama_dosen', 'username'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function confirmDelete(int $id): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $dosen = Dosen::with('pengguna')->findOrFail($id);

        $this->dosenIdToDelete = $dosen->id_dosen;
        $this->deleteNip = $dosen->nip;
        $this->deleteNama = $dosen->nama_dosen;
        $this->deleteHasRiwayat = $dosen->hasRiwayatTugas();
        $this->deleteRiwayatText = $dosen->getRiwayatTugasText();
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

        if (! $this->dosenIdToDelete) {
            return;
        }

        $dosen = Dosen::with('pengguna')->find($this->dosenIdToDelete);

        if (! $dosen) {
            $this->resetDeleteState();

            return;
        }

        if ($dosen->hasRiwayatTugas()) {
            // Soft delete / penonaktifan akun karena ada data tugas terkait
            $dosen->pengguna?->update(['is_active' => false]);
            session()->flash('status', 'data tidak bisa dihapus karena memiliki riwayat tugas, akun telah dinonaktifkan');
        } else {
            // Hapus permanen baris dosen lalu baris pengguna-nya
            DB::transaction(function () use ($dosen) {
                $pengguna = $dosen->pengguna;
                $dosen->delete();
                $pengguna?->delete();
            });
            session()->flash('status', 'Data berhasil dihapus permanen');
        }

        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->dosenIdToDelete = null;
        $this->deleteNip = null;
        $this->deleteNama = null;
        $this->deleteHasRiwayat = false;
        $this->deleteRiwayatText = '';
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $query = Dosen::query()
            ->select('dosen.*')
            ->join('pengguna', 'dosen.id_pengguna', '=', 'pengguna.id_pengguna')
            ->with('pengguna');

        if (trim($this->search) !== '') {
            $searchTerm = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('dosen.nip', 'like', $searchTerm)
                    ->orWhere('dosen.nama_dosen', 'like', $searchTerm);
            });
        }

        if ($this->sortField === 'username') {
            $query->orderBy('pengguna.username', $this->sortDirection);
        } else {
            $query->orderBy('dosen.'.$this->sortField, $this->sortDirection);
        }

        $dosens = $query->paginate($this->perPage);

        return view('livewire.dosen.index', [
            'dosens' => $dosens,
        ])->layout('layouts.app', [
            'title' => 'Kelola Data Dosen',
        ]);
    }
}
