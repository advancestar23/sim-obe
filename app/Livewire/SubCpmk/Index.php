<?php

namespace App\Livewire\SubCpmk;

use App\Models\Cpmk;
use App\Models\Matakuliah;
use App\Models\SubCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(as: 'kode_mk')]
    public ?string $selectedMk = null;

    #[Url(as: 'kode_cpmk')]
    public ?string $selectedCpmk = null;

    #[Url]
    public string $search = '';

    #[Url]
    public int $perPage = 10;

    public string $sortField = 'kode_sub_cpmk';

    public string $sortDirection = 'asc';

    public string $tab = 'aktif';

    public bool $confirmingDeletion = false;

    public ?string $deleteKodeSubCpmk = null;

    public ?string $deleteKodeMk = null;

    public ?string $deleteNamaMk = null;

    public ?string $deleteKodeCpl = null;

    public bool $deleteHasNilai = false;

    public bool $confirmingForceDeletion = false;

    public ?string $forceDeleteKodeSubCpmk = null;

    public function mount(?string $kode_mk = null, ?string $kode_cpmk = null): void
    {
        $this->ensureAuthorizedKoordinator();

        $coordinatedMks = $this->getCoordinatedMataKuliah();

        $targetMk = $kode_mk ?: $this->selectedMk;

        if ($targetMk && $coordinatedMks->contains('kode_mk', $targetMk)) {
            $this->selectedMk = $targetMk;
        } else {
            $this->selectedMk = $coordinatedMks->first()?->kode_mk;
        }

        $this->syncSelectedCpmk($kode_cpmk ?: $this->selectedCpmk);
    }

    public function updatedSelectedMk(): void
    {
        $this->selectedCpmk = null;
        $this->syncSelectedCpmk();
        $this->resetPage();
    }

    public function updatedSelectedCpmk(): void
    {
        $this->resetPage();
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
        if (! in_array($field, ['kode_sub_cpmk', 'indikator'], true)) {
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

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['aktif', 'terhapus'], true) ? $tab : 'aktif';
        $this->resetPage();
    }

    public function confirmDelete(string $kodeSubCpmk): void
    {
        $this->ensureAuthorizedKoordinator();

        $subCpmk = SubCpmk::findOrFail($kodeSubCpmk);
        $cpmk = Cpmk::withTrashed()->with('matakuliah')->find($subCpmk->kode_cpmk);

        // Pastikan dosen login adalah koordinator MK dari Sub-CPMK ini
        $dosen = auth()->user()?->dosen;
        if (! $dosen || $cpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->deleteKodeSubCpmk = $subCpmk->kode_sub_cpmk;
        $this->deleteKodeMk = $cpmk?->kode_mk ?? '-';
        $this->deleteNamaMk = $cpmk?->matakuliah?->nama_mk ?? '-';
        $this->deleteKodeCpl = $cpmk?->kode_cpl ?? '-';
        $this->deleteHasNilai = $subCpmk->hasNilai();
        $this->confirmingDeletion = true;
    }

    public function cancelDelete(): void
    {
        $this->resetDeleteState();
    }

    public function delete(): void
    {
        $this->ensureAuthorizedKoordinator();

        if (! $this->deleteKodeSubCpmk) {
            return;
        }

        $subCpmk = SubCpmk::find($this->deleteKodeSubCpmk);
        if (! $subCpmk) {
            $this->resetDeleteState();

            return;
        }

        $cpmk = Cpmk::withTrashed()->with('matakuliah')->find($subCpmk->kode_cpmk);
        $dosen = auth()->user()?->dosen;
        if (! $dosen || $cpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $hasNilai = $subCpmk->hasNilai();

        DB::transaction(function () use ($subCpmk, $hasNilai) {
            if ($hasNilai) {
                // Soft delete (KF-SUB-08)
                $subCpmk->delete();
            } else {
                // Force delete permanen (KF-SUB-08)
                $subCpmk->forceDelete();
            }
        });

        session()->flash('status', 'Data berhasil dihapus');
        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->deleteKodeSubCpmk = null;
        $this->deleteKodeMk = null;
        $this->deleteNamaMk = null;
        $this->deleteKodeCpl = null;
        $this->deleteHasNilai = false;
    }

    public function restore(string $kodeSubCpmk): void
    {
        $this->ensureAuthorizedKoordinator();

        $subCpmk = SubCpmk::onlyTrashed()->findOrFail($kodeSubCpmk);
        $cpmk = Cpmk::withTrashed()->with('matakuliah')->find($subCpmk->kode_cpmk);

        $dosen = auth()->user()?->dosen;
        if (! $dosen || $cpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        // KF-TRH-06: Jika CPMK induk masih terhapus, tolak
        if (! $cpmk || $cpmk->trashed()) {
            session()->flash('error', 'Sub-CPMK tidak dapat dipulihkan karena CPMK induknya masih terhapus. Pulihkan CPMK terlebih dahulu.');

            return;
        }

        try {
            $subCpmk->restore();
            session()->flash('status', 'Data berhasil dipulihkan.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi.');
        }
    }

    public function confirmForceDelete(string $kodeSubCpmk): void
    {
        $this->ensureAuthorizedKoordinator();

        $subCpmk = SubCpmk::onlyTrashed()->findOrFail($kodeSubCpmk);
        $cpmk = Cpmk::withTrashed()->with('matakuliah')->find($subCpmk->kode_cpmk);

        $dosen = auth()->user()?->dosen;
        if (! $dosen || $cpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->forceDeleteKodeSubCpmk = $subCpmk->kode_sub_cpmk;
        $this->confirmingForceDeletion = true;
    }

    public function cancelForceDelete(): void
    {
        $this->confirmingForceDeletion = false;
        $this->forceDeleteKodeSubCpmk = null;
    }

    public function forceDelete(): void
    {
        $this->ensureAuthorizedKoordinator();

        if (! $this->forceDeleteKodeSubCpmk) {
            return;
        }

        $subCpmk = SubCpmk::onlyTrashed()->find($this->forceDeleteKodeSubCpmk);
        if (! $subCpmk) {
            $this->cancelForceDelete();

            return;
        }

        $cpmk = Cpmk::withTrashed()->with('matakuliah')->find($subCpmk->kode_cpmk);
        $dosen = auth()->user()?->dosen;
        if (! $dosen || $cpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        try {
            $subCpmk->forceDelete();
            session()->flash('status', 'Data berhasil dihapus permanen.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi.');
        }

        $this->cancelForceDelete();
    }

    protected function ensureAuthorizedKoordinator(): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $hasCoordinatedMk = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)->exists();
        if (! $hasCoordinatedMk) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    /**
     * @return EloquentCollection<int, Matakuliah>
     */
    protected function getCoordinatedMataKuliah(): EloquentCollection
    {
        $dosen = auth()->user()?->dosen;
        if (! $dosen) {
            return new EloquentCollection;
        }

        return Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)
            ->orderBy('kode_mk')
            ->get();
    }

    protected function syncSelectedCpmk(?string $preferredKodeCpmk = null): void
    {
        if (! $this->selectedMk) {
            $this->selectedCpmk = null;

            return;
        }

        $cpmkQuery = Cpmk::where('kode_mk', $this->selectedMk)
            ->whereNull('deleted_at')
            ->orderBy('kode_cpmk');

        $activeCpmks = $cpmkQuery->get();

        $targetCpmk = $preferredKodeCpmk ?: $this->selectedCpmk;

        if ($targetCpmk && $activeCpmks->contains('kode_cpmk', $targetCpmk)) {
            $this->selectedCpmk = $targetCpmk;
        } else {
            $this->selectedCpmk = $activeCpmks->first()?->kode_cpmk;
        }
    }

    public function render(): View
    {
        $this->ensureAuthorizedKoordinator();

        $coordinatedMks = $this->getCoordinatedMataKuliah();

        $activeCpmks = collect();
        if ($this->selectedMk) {
            $activeCpmks = Cpmk::where('kode_mk', $this->selectedMk)
                ->whereNull('deleted_at')
                ->orderBy('kode_cpmk')
                ->get();
        }

        $subCpmks = null;
        if ($this->selectedCpmk) {
            if ($this->tab === 'terhapus') {
                $query = SubCpmk::onlyTrashed()
                    ->where('kode_cpmk', $this->selectedCpmk);
            } else {
                $query = SubCpmk::query()
                    ->where('kode_cpmk', $this->selectedCpmk)
                    ->whereNull('deleted_at');
            }

            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('kode_sub_cpmk', 'like', $term)
                        ->orWhere('indikator', 'like', $term);
                });
            }

            $query->orderBy($this->sortField, $this->sortDirection);

            $subCpmks = $query->paginate($this->perPage);
        }

        return view('livewire.sub-cpmk.index', [
            'coordinatedMks' => $coordinatedMks,
            'activeCpmks' => $activeCpmks,
            'subCpmks' => $subCpmks,
            'tab' => $this->tab,
        ])->layout('layouts.app', [
            'title' => 'Kelola Indikator Sub-CPMK',
        ]);
    }
}
