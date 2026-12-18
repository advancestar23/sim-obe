<?php

namespace App\Livewire\Mahasiswa;

use App\Models\Mahasiswa;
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

    public string $sortField = 'nim';

    public string $sortDirection = 'asc';

    public bool $confirmingDeletion = false;

    public ?int $mahasiswaIdToDelete = null;

    public ?string $deleteNim = null;

    public ?string $deleteNama = null;

    public int $deleteJumlahKrs = 0;

    public bool $deleteHasRiwayat = false;

    public bool $deleteHasAkun = false;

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
        if (! in_array($field, ['nim', 'nama_mhs', 'username'], true)) {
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

        $mahasiswa = Mahasiswa::with('pengguna')->findOrFail($id);

        $this->mahasiswaIdToDelete = $mahasiswa->id_mhs;
        $this->deleteNim = $mahasiswa->nim;
        $this->deleteNama = $mahasiswa->nama_mhs;
        $this->deleteHasRiwayat = $mahasiswa->hasRiwayatKuliah();
        $this->deleteJumlahKrs = $mahasiswa->getJumlahKrs();
        $this->deleteHasAkun = $mahasiswa->hasAkun() && $mahasiswa->pengguna !== null;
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

        if (! $this->mahasiswaIdToDelete) {
            return;
        }

        $mahasiswa = Mahasiswa::with('pengguna')->find($this->mahasiswaIdToDelete);

        if (! $mahasiswa) {
            $this->resetDeleteState();

            return;
        }

        $hasAkun = $mahasiswa->hasAkun() && $mahasiswa->pengguna !== null;

        if ($mahasiswa->hasRiwayatKuliah()) {
            if (! $hasAkun) {
                session()->flash('error', 'Mahasiswa tidak dapat dihapus karena memiliki riwayat kelas.');
                $this->resetDeleteState();

                return;
            }

            // Soft delete / penonaktifan akun karena ada data terkait
            $mahasiswa->pengguna->update(['is_active' => false]);
            session()->flash('status', 'Data tidak bisa dihapus karena memiliki riwayat data, akun telah dinonaktifkan');
        } else {
            // Hapus permanen baris mahasiswa lalu baris pengguna-nya (jika ada)
            DB::transaction(function () use ($mahasiswa) {
                $pengguna = $mahasiswa->pengguna;
                $mahasiswa->delete();
                $pengguna?->delete();
            });
            session()->flash('status', 'Data berhasil dihapus permanen');
        }

        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->mahasiswaIdToDelete = null;
        $this->deleteNim = null;
        $this->deleteNama = null;
        $this->deleteJumlahKrs = 0;
        $this->deleteHasRiwayat = false;
        $this->deleteHasAkun = false;
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $query = Mahasiswa::query()
            ->select('mahasiswa.*')
            ->leftJoin('pengguna', 'mahasiswa.id_pengguna', '=', 'pengguna.id_pengguna')
            ->with('pengguna');

        if (trim($this->search) !== '') {
            $searchTerm = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('mahasiswa.nim', 'like', $searchTerm)
                    ->orWhere('mahasiswa.nama_mhs', 'like', $searchTerm);
            });
        }

        if ($this->sortField === 'username') {
            $query->orderBy('pengguna.username', $this->sortDirection);
        } else {
            $query->orderBy('mahasiswa.'.$this->sortField, $this->sortDirection);
        }

        $mahasiswas = $query->paginate($this->perPage);

        return view('livewire.mahasiswa.index', [
            'mahasiswas' => $mahasiswas,
        ])->layout('layouts.app', [
            'title' => 'Kelola Data Mahasiswa',
        ]);
    }
}
