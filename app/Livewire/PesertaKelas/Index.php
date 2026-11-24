<?php

namespace App\Livewire\PesertaKelas;

use App\Models\Kelas;
use App\Models\Kuliah;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'kelas')]
    public ?int $selectedKelasId = null;

    #[Url]
    public string $search = '';

    #[Url]
    public int $perPage = 10;

    #[Url]
    public string $sortField = 'nim';

    #[Url]
    public string $sortDirection = 'asc';

    public bool $confirmingDelete = false;

    public ?int $kuliahToDeleteId = null;

    public ?string $deleteNim = null;

    public ?string $deleteNama = null;

    public function mount(?int $kelas = null): void
    {
        $this->ensureAuthorizedDosen();

        if ($kelas) {
            $this->selectedKelasId = $kelas;
        } elseif (request()->query('kelas')) {
            $this->selectedKelasId = (int) request()->query('kelas');
        }

        $kelasList = $this->getDosenKelasList();

        if ($this->selectedKelasId && ! $kelasList->contains('id_kelas', $this->selectedKelasId)) {
            $this->selectedKelasId = $kelasList->first()?->id_kelas;
        } elseif (! $this->selectedKelasId) {
            $this->selectedKelasId = $kelasList->first()?->id_kelas;
        }
    }

    protected function ensureAuthorizedDosen(): void
    {
        $user = auth()->user();
        if (! $user?->isDosen() || ! $user->dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    protected function getDosenKelasList(): Collection
    {
        $dosen = auth()->user()->dosen;

        return Kelas::where('id_dosen', $dosen->id_dosen)
            ->with('matakuliah')
            ->orderBy('kode_mk')
            ->orderBy('nama_kls')
            ->get();
    }

    public function updatedSelectedKelasId(): void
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
        if (! in_array($field, ['nim', 'nama_mhs', 'semester'], true)) {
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

    public function confirmDelete(int $id): void
    {
        $this->ensureAuthorizedDosen();

        $dosen = auth()->user()->dosen;
        $kuliah = Kuliah::with('mahasiswa', 'kelas')->findOrFail($id);

        if ($kuliah->kelas->id_dosen !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->kuliahToDeleteId = $kuliah->id_kuliah;
        $this->deleteNim = $kuliah->mahasiswa?->nim;
        $this->deleteNama = $kuliah->mahasiswa?->nama_mhs;
        $this->confirmingDelete = true;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->kuliahToDeleteId = null;
        $this->deleteNim = null;
        $this->deleteNama = null;
    }

    public function delete(): void
    {
        $this->ensureAuthorizedDosen();

        if (! $this->kuliahToDeleteId) {
            return;
        }

        $dosen = auth()->user()->dosen;
        $kuliah = Kuliah::with('kelas')->findOrFail($this->kuliahToDeleteId);

        if ($kuliah->kelas->id_dosen !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($kuliah->hasNilai()) {
            $kuliah->update(['status_krs' => 'dibatalkan']);
            session()->flash('status', 'Peserta memiliki nilai, status diubah menjadi dibatalkan');
        } else {
            $kuliah->delete();
            session()->flash('status', 'Data berhasil dihapus permanen');
        }

        $this->cancelDelete();
    }

    public function render(): View
    {
        $kelasList = $this->getDosenKelasList();
        $selectedKelas = $this->selectedKelasId
            ? $kelasList->firstWhere('id_kelas', $this->selectedKelasId)
            : null;

        $pesertaList = null;

        if ($selectedKelas) {
            $query = Kuliah::query()
                ->where('id_kelas', $selectedKelas->id_kelas)
                ->where('status_krs', 'submitted')
                ->with('mahasiswa');

            if ($this->search !== '') {
                $search = $this->search;
                $query->whereHas('mahasiswa', function ($q) use ($search) {
                    $q->where('nim', 'like', "%{$search}%")
                        ->orWhere('nama_mhs', 'like', "%{$search}%");
                });
            }

            if ($this->sortField === 'nim' || $this->sortField === 'nama_mhs') {
                $query->join('mahasiswa', 'kuliah.id_mhs', '=', 'mahasiswa.id_mhs')
                    ->select('kuliah.*')
                    ->orderBy("mahasiswa.{$this->sortField}", $this->sortDirection);
            } else {
                $query->orderBy('kuliah.semester', $this->sortDirection);
            }

            $pesertaList = $query->paginate($this->perPage);
        }

        return view('livewire.peserta-kelas.index', [
            'kelasList' => $kelasList,
            'selectedKelas' => $selectedKelas,
            'pesertaList' => $pesertaList,
        ])->layout('layouts.app', ['title' => 'Kelola Peserta Kelas']);
    }
}
