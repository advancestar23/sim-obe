<?php

namespace App\Livewire\Pengguna;

use App\Models\Pengguna;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $roleFilter = 'all';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'username';

    public string $sortDirection = 'asc';

    public bool $confirmingStatusChange = false;

    public ?int $selectedUserId = null;

    public ?string $selectedUsername = null;

    public ?string $selectedName = null;

    public ?string $selectedRole = null;

    public bool $selectedCurrentStatus = true;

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

    public function setRoleFilter(string $role): void
    {
        if (in_array($role, ['all', 'admin', 'dosen', 'mahasiswa'], true)) {
            $this->roleFilter = $role;
            $this->resetPage();
        }
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['username', 'role', 'is_active'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function confirmStatusChange(int $id): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $user = Pengguna::with(['dosen', 'mahasiswa'])->findOrFail($id);

        $this->selectedUserId = $user->id_pengguna;
        $this->selectedUsername = $user->username;
        $this->selectedRole = $user->role;
        $this->selectedCurrentStatus = (bool) $user->is_active;

        $this->selectedName = match ($user->role) {
            'dosen' => $user->dosen?->nama_dosen,
            'mahasiswa' => $user->mahasiswa?->nama_mhs,
            default => null,
        };

        $this->confirmingStatusChange = true;
    }

    public function cancelStatusChange(): void
    {
        $this->resetStatusState();
    }

    public function toggleStatus(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        if (! $this->selectedUserId) {
            return;
        }

        $user = Pengguna::find($this->selectedUserId);

        if ($user) {
            $user->update([
                'is_active' => ! $user->is_active,
            ]);

            session()->flash('status', 'Status akun berhasil diubah');
        }

        $this->resetStatusState();
    }

    protected function resetStatusState(): void
    {
        $this->confirmingStatusChange = false;
        $this->selectedUserId = null;
        $this->selectedUsername = null;
        $this->selectedName = null;
        $this->selectedRole = null;
        $this->selectedCurrentStatus = true;
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $totalCount = Pengguna::count();
        $adminCount = Pengguna::where('role', 'admin')->count();
        $dosenCount = Pengguna::where('role', 'dosen')->count();
        $mahasiswaCount = Pengguna::where('role', 'mahasiswa')->count();

        $query = Pengguna::query()->with(['dosen', 'mahasiswa']);

        if ($this->roleFilter !== 'all') {
            $query->where('role', $this->roleFilter);
        }

        if (trim($this->search) !== '') {
            $searchTerm = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('username', 'like', $searchTerm)
                    ->orWhereHas('dosen', function ($d) use ($searchTerm) {
                        $d->where('nama_dosen', 'like', $searchTerm)
                            ->orWhere('nip', 'like', $searchTerm);
                    })
                    ->orWhereHas('mahasiswa', function ($m) use ($searchTerm) {
                        $m->where('nama_mhs', 'like', $searchTerm)
                            ->orWhere('nim', 'like', $searchTerm);
                    });
            });
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $penggunas = $query->paginate($this->perPage);

        return view('livewire.pengguna.index', [
            'penggunas' => $penggunas,
            'totalCount' => $totalCount,
            'adminCount' => $adminCount,
            'dosenCount' => $dosenCount,
            'mahasiswaCount' => $mahasiswaCount,
        ])->layout('layouts.app', [
            'title' => 'Kelola Data Pengguna',
        ]);
    }
}
