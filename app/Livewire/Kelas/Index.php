<?php

namespace App\Livewire\Kelas;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Matakuliah;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'mk')]
    public string $selectedMk = '';

    #[Url]
    public string $search = '';

    #[Url]
    public int $perPage = 10;

    #[Url]
    public string $sortField = 'nama_kls';

    #[Url]
    public string $sortDirection = 'asc';

    public bool $confirmingDelete = false;

    public ?int $kelasToDeleteId = null;

    public function mount(?string $selectedMk = null, ?string $mk = null): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($selectedMk) {
            $this->selectedMk = $selectedMk;
        } elseif ($mk) {
            $this->selectedMk = $mk;
        } elseif (request()->query('mk')) {
            $this->selectedMk = (string) request()->query('mk');
        }

        if ($this->selectedMk === '') {
            $firstMk = Matakuliah::orderBy('kode_mk')->first();
            if ($firstMk) {
                $this->selectedMk = $firstMk->kode_mk;
            }
        }
    }

    public function updatedSelectedMk(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $this->kelasToDeleteId = $id;
        $this->confirmingDelete = true;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->kelasToDeleteId = null;
    }

    public function delete(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! $this->kelasToDeleteId) {
            return;
        }

        $kelas = Kelas::find($this->kelasToDeleteId);
        if (! $kelas) {
            $this->cancelDelete();

            return;
        }

        // Cek apakah kelas dipakai di KRS (tabel kuliah)
        if ($kelas->isDipakai()) {
            session()->flash('error', 'Kelas tidak dapat dihapus karena sudah memiliki data KRS.');
            $this->cancelDelete();

            return;
        }

        $kelas->delete();

        session()->flash('success', 'Data berhasil dihapus');
        $this->cancelDelete();
    }

    public function render()
    {
        $allMatakuliah = Matakuliah::orderBy('kode_mk')->get();

        $matakuliahAktif = null;
        $kelasList = null;

        if ($this->selectedMk !== '') {
            $matakuliahAktif = Matakuliah::with('dosenKoordinator')->find($this->selectedMk);

            if ($matakuliahAktif) {
                $query = Kelas::with('dosenPengampu')
                    ->where('kode_mk', $this->selectedMk);

                if (trim($this->search) !== '') {
                    $searchTerm = trim($this->search);
                    $query->where(function ($q) use ($searchTerm) {
                        $q->where('nama_kls', 'like', "%{$searchTerm}%")
                            ->orWhere('ruangan', 'like', "%{$searchTerm}%")
                            ->orWhereHas('dosenPengampu', function ($dq) use ($searchTerm) {
                                $dq->where('nama_dosen', 'like', "%{$searchTerm}%");
                            });
                    });
                }

                // Pengurutan
                if ($this->sortField === 'nama_kls') {
                    $query->orderBy('nama_kls', $this->sortDirection);
                } elseif ($this->sortField === 'dosen') {
                    $query->orderBy(
                        Dosen::select('nama_dosen')->whereColumn('dosen.id_dosen', 'kelas.id_dosen'),
                        $this->sortDirection
                    );
                } elseif ($this->sortField === 'ruangan') {
                    $query->orderBy('ruangan', $this->sortDirection);
                } elseif ($this->sortField === 'hari') {
                    $query->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') {$this->sortDirection}");
                } elseif ($this->sortField === 'jam_kuliah') {
                    $query->orderByRaw("TIME(jam_mulai) {$this->sortDirection}");
                } else {
                    $query->orderBy('nama_kls', 'asc');
                }

                $kelasList = $query->paginate($this->perPage);
            }
        }

        $kelasToDelete = ($this->confirmingDelete && $this->kelasToDeleteId)
            ? Kelas::with(['matakuliah', 'dosenPengampu'])->find($this->kelasToDeleteId)
            : null;

        return view('livewire.kelas.index', [
            'allMatakuliah' => $allMatakuliah,
            'matakuliahAktif' => $matakuliahAktif,
            'kelasList' => $kelasList,
            'kelasToDelete' => $kelasToDelete,
        ])->layout('layouts.app', ['title' => 'Kelola Data Kelas Mata Kuliah']);
    }
}
