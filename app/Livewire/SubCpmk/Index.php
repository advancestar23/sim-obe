<?php

namespace App\Livewire\SubCpmk;

use App\Models\Matakuliah;
use App\Models\MkCpmk;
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

    public ?int $deleteSubCpmkId = null;

    public ?string $deleteKodeSubCpmk = null;

    public ?string $deleteKodeMk = null;

    public ?string $deleteNamaMk = null;

    public ?string $deleteKodeCpl = null;

    public bool $deleteHasNilai = false;

    public bool $confirmingForceDeletion = false;

    public ?int $forceDeleteSubCpmkId = null;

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

    public function confirmDelete(int|string $identifier): void
    {
        $this->ensureAuthorizedKoordinator();

        $subCpmk = $this->findSubCpmk($identifier);
        $mkCpmk = $subCpmk->mkCpmk;

        // Pastikan dosen login adalah koordinator MK dari Sub-CPMK ini
        $dosen = auth()->user()?->dosen;
        if (! $dosen || $mkCpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->deleteSubCpmkId = $subCpmk->id_sub_cpmk;
        $this->deleteKodeSubCpmk = $subCpmk->kode_sub_cpmk;
        $this->deleteKodeMk = $mkCpmk?->kode_mk ?? '-';
        $this->deleteNamaMk = $mkCpmk?->matakuliah?->nama_mk ?? '-';
        $this->deleteKodeCpl = $mkCpmk?->cpmk?->kode_cpl ?? '-';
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

        if (! $this->deleteSubCpmkId) {
            return;
        }

        $subCpmk = SubCpmk::with('mkCpmk.matakuliah')->find($this->deleteSubCpmkId);
        if (! $subCpmk) {
            $this->resetDeleteState();

            return;
        }

        $mkCpmk = $subCpmk->mkCpmk;
        $dosen = auth()->user()?->dosen;
        if (! $dosen || $mkCpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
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
        $this->deleteSubCpmkId = null;
        $this->deleteKodeSubCpmk = null;
        $this->deleteKodeMk = null;
        $this->deleteNamaMk = null;
        $this->deleteKodeCpl = null;
        $this->deleteHasNilai = false;
    }

    public function restore(int|string $identifier): void
    {
        $this->ensureAuthorizedKoordinator();

        $subCpmk = $this->findSubCpmk($identifier, onlyTrashed: true);
        $mkCpmk = MkCpmk::withTrashed()->with(['matakuliah', 'cpmk'])->find($subCpmk->id_mk_cpmk);

        $dosen = auth()->user()?->dosen;
        if (! $dosen || $mkCpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        // KF-TRH-06: Jika pemetaan MK-CPMK induk masih terhapus, tolak
        if (! $mkCpmk || $mkCpmk->trashed()) {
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

    public function confirmForceDelete(int|string $identifier): void
    {
        $this->ensureAuthorizedKoordinator();

        $subCpmk = $this->findSubCpmk($identifier, onlyTrashed: true);
        $mkCpmk = $subCpmk->mkCpmk;

        $dosen = auth()->user()?->dosen;
        if (! $dosen || $mkCpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->forceDeleteSubCpmkId = $subCpmk->id_sub_cpmk;
        $this->forceDeleteKodeSubCpmk = $subCpmk->kode_sub_cpmk;
        $this->confirmingForceDeletion = true;
    }

    public function cancelForceDelete(): void
    {
        $this->confirmingForceDeletion = false;
        $this->forceDeleteSubCpmkId = null;
        $this->forceDeleteKodeSubCpmk = null;
    }

    public function forceDelete(): void
    {
        $this->ensureAuthorizedKoordinator();

        if (! $this->forceDeleteSubCpmkId) {
            return;
        }

        $subCpmk = SubCpmk::onlyTrashed()->with(['mkCpmk' => fn ($q) => $q->withTrashed()->with('matakuliah')])->find($this->forceDeleteSubCpmkId);
        if (! $subCpmk) {
            $this->cancelForceDelete();

            return;
        }

        $mkCpmk = $subCpmk->mkCpmk;
        $dosen = auth()->user()?->dosen;
        if (! $dosen || $mkCpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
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

    protected function findSubCpmk(int|string $identifier, bool $onlyTrashed = false): SubCpmk
    {
        $query = $onlyTrashed ? SubCpmk::onlyTrashed() : SubCpmk::query();
        $query->with(['mkCpmk' => fn ($q) => $q->withTrashed()->with(['matakuliah', 'cpmk'])]);

        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $query->findOrFail((int) $identifier);
        }

        return $query->where('kode_sub_cpmk', (string) $identifier)
            ->when($this->selectedMk && $this->selectedCpmk, function ($q) {
                $q->whereHas('mkCpmk', fn ($mq) => $mq->withTrashed()
                    ->where('kode_mk', $this->selectedMk)
                    ->where('kode_cpmk', $this->selectedCpmk));
            })
            ->firstOrFail();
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

        $activeCpmks = MkCpmk::join('cpmk', 'mk_cpmk.kode_cpmk', '=', 'cpmk.kode_cpmk')
            ->select('mk_cpmk.*')
            ->with('cpmk')
            ->where('mk_cpmk.kode_mk', $this->selectedMk)
            ->whereNull('mk_cpmk.deleted_at')
            ->orderBy('cpmk.kode_cpmk')
            ->get();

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
            $activeCpmks = MkCpmk::join('cpmk', 'mk_cpmk.kode_cpmk', '=', 'cpmk.kode_cpmk')
                ->select('mk_cpmk.*')
                ->with('cpmk')
                ->where('mk_cpmk.kode_mk', $this->selectedMk)
                ->whereNull('mk_cpmk.deleted_at')
                ->orderBy('cpmk.kode_cpmk')
                ->get();
        }

        $selectedMkCpmk = $this->selectedCpmk
            ? $activeCpmks->firstWhere('kode_cpmk', $this->selectedCpmk)
            : null;

        $subCpmks = null;
        if ($selectedMkCpmk) {
            if ($this->tab === 'terhapus') {
                $query = SubCpmk::onlyTrashed()
                    ->where('id_mk_cpmk', $selectedMkCpmk->id_mk_cpmk);
            } else {
                $query = SubCpmk::query()
                    ->where('id_mk_cpmk', $selectedMkCpmk->id_mk_cpmk)
                    ->whereNull('deleted_at');
            }

            if (trim($this->search) !== '') {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('kode_sub_cpmk', 'like', $term)
                        ->orWhere('indikator', 'like', $term);
                });
            }

            $allowedSortField = in_array($this->sortField, ['kode_sub_cpmk', 'indikator'], true)
                ? $this->sortField
                : 'kode_sub_cpmk';
            $allowedSortDirection = strtolower($this->sortDirection) === 'desc' ? 'desc' : 'asc';

            $query->orderBy($allowedSortField, $allowedSortDirection);

            $subCpmks = $query->paginate($this->perPage);
        }

        return view('livewire.sub-cpmk.index', [
            'coordinatedMks' => $coordinatedMks,
            'activeCpmks' => $activeCpmks,
            'selectedMkCpmk' => $selectedMkCpmk,
            'subCpmks' => $subCpmks,
            'tab' => $this->tab,
        ])->layout('layouts.app', [
            'title' => 'Kelola Indikator Sub-CPMK',
        ]);
    }
}
