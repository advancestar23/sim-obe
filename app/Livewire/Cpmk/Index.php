<?php

namespace App\Livewire\Cpmk;

use App\Models\Asesmen;
use App\Models\Cpmk;
use App\Models\Matakuliah;
use App\Models\MkCpmk;
use App\Models\SubCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(as: 'mk')]
    public string $selectedMk = '';

    public string $search = '';

    public int $perPage = 10;

    public string $sortField = 'kode_cpmk';

    public string $sortDirection = 'asc';

    public string $tab = 'aktif';

    public bool $confirmingDeletion = false;

    public ?int $deleteMkCpmkId = null;

    public ?string $deleteKodeCpmk = null;

    public ?string $deleteKodeMk = null;

    public ?string $deleteNamaMk = null;

    public ?string $deleteKodeCpl = null;

    public bool $deleteHasNilai = false;

    public bool $confirmingRestore = false;

    public ?int $restoreMkCpmkId = null;

    public ?string $restoreKodeCpmk = null;

    public bool $confirmingForceDeletion = false;

    public ?int $forceDeleteMkCpmkId = null;

    public ?string $forceDeleteKodeCpmk = null;

    public int $forceDeleteNilaiCount = 0;

    public string $forceDeleteConfirmationCode = '';

    public function mount(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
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

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['aktif', 'terhapus'], true) ? $tab : 'aktif';
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['kode_cpmk', 'deskripsi_cpmk'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function confirmDelete(int|string $identifier): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $mkCpmk = $this->findMkCpmk($identifier);

        $this->deleteMkCpmkId = $mkCpmk->id_mk_cpmk;
        $this->deleteKodeCpmk = $mkCpmk->kode_cpmk;
        $this->deleteKodeMk = $mkCpmk->kode_mk;
        $this->deleteNamaMk = $mkCpmk->matakuliah?->nama_mk ?? '-';
        $this->deleteKodeCpl = $mkCpmk->cpmk?->kode_cpl ?? '-';
        $this->deleteHasNilai = $mkCpmk->hasNilai();
        $this->confirmingDeletion = true;
    }

    public function cancelDelete(): void
    {
        $this->resetDeleteState();
    }

    public function delete(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! $this->deleteMkCpmkId) {
            return;
        }

        $mkCpmk = MkCpmk::with(['asesmens', 'cpmk'])->find($this->deleteMkCpmkId);

        if (! $mkCpmk) {
            $this->resetDeleteState();

            return;
        }

        $hasNilai = $mkCpmk->hasNilai();

        try {
            DB::transaction(function () use ($mkCpmk, $hasNilai) {
                if ($hasNilai) {
                    // Soft delete kaskade satu nilai waktu (KF-TRH-01)
                    $waktu = now();

                    if (Schema::hasTable('sub_cpmk')) {
                        DB::table('sub_cpmk')
                            ->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)
                            ->whereNull('deleted_at')
                            ->update(['deleted_at' => $waktu]);
                    }

                    if (Schema::hasTable('asesmen')) {
                        DB::table('asesmen')
                            ->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)
                            ->whereNull('deleted_at')
                            ->update(['deleted_at' => $waktu]);
                    }

                    $mkCpmk->deleted_at = $waktu;
                    $mkCpmk->save();
                } else {
                    // Force delete permanen (KF-CPMK-12)
                    if (Schema::hasTable('sub_cpmk')) {
                        DB::table('sub_cpmk')
                            ->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)
                            ->delete();
                    }

                    $cpmk = $mkCpmk->cpmk;
                    $mkCpmk->asesmens()->forceDelete();
                    $mkCpmk->forceDelete();

                    if ($cpmk && ! $cpmk->isDipakai()) {
                        $cpmk->delete();
                    }
                }
            });

            session()->flash('status', 'Data berhasil dihapus');
        } catch (\Throwable $e) {
            session()->flash('error', 'Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi.');
        }

        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->deleteMkCpmkId = null;
        $this->deleteKodeCpmk = null;
        $this->deleteKodeMk = null;
        $this->deleteNamaMk = null;
        $this->deleteKodeCpl = null;
        $this->deleteHasNilai = false;
    }

    public function confirmRestore(int|string $identifier): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $mkCpmk = $this->findMkCpmk($identifier, onlyTrashed: true);
        $this->restoreMkCpmkId = $mkCpmk->id_mk_cpmk;
        $this->restoreKodeCpmk = $mkCpmk->kode_cpmk;
        $this->confirmingRestore = true;
    }

    public function cancelRestore(): void
    {
        $this->confirmingRestore = false;
        $this->restoreMkCpmkId = null;
        $this->restoreKodeCpmk = null;
    }

    public function restore(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! $this->restoreMkCpmkId) {
            return;
        }

        $mkCpmk = MkCpmk::onlyTrashed()->with('cpmk')->find($this->restoreMkCpmkId);
        if (! $mkCpmk || ! $mkCpmk->cpmk) {
            $this->cancelRestore();

            return;
        }

        // 1. Cek kode_cpl CPMK ada di mk_cpl untuk kode_mk yang sama (KF-TRH-03)
        $cplRegistered = DB::table('mk_cpl')
            ->where('kode_mk', $mkCpmk->kode_mk)
            ->where('kode_cpl', $mkCpmk->cpmk->kode_cpl)
            ->exists();

        if (! $cplRegistered) {
            session()->flash('error', 'CPL belum terdaftar pada MK ini. Tambahkan CPL pada Kelola Mata Kuliah.');
            $this->cancelRestore();

            return;
        }

        // 2. Transaksi pemulihan kaskade dengan deleted_at yang sama persis
        try {
            $successMessage = '';
            DB::transaction(function () use ($mkCpmk, &$successMessage) {
                $deletedAt = $mkCpmk->deleted_at;

                $restoredAsesmen = 0;
                if (Schema::hasTable('asesmen')) {
                    $restoredAsesmen = DB::table('asesmen')
                        ->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)
                        ->where('deleted_at', $deletedAt)
                        ->update(['deleted_at' => null]);
                }

                $restoredSubCpmk = 0;
                if (Schema::hasTable('sub_cpmk')) {
                    $restoredSubCpmk = DB::table('sub_cpmk')
                        ->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)
                        ->where('deleted_at', $deletedAt)
                        ->update(['deleted_at' => null]);
                }

                $mkCpmk->restore();

                $prefix = str_starts_with($mkCpmk->kode_cpmk, 'CPMK') ? '' : 'CPMK ';
                $successMessage = "{$prefix}{$mkCpmk->kode_cpmk} berhasil dipulihkan beserta {$restoredAsesmen} asesmen dan {$restoredSubCpmk} Sub-CPMK.";
            });

            session()->flash('status', $successMessage);
        } catch (\Throwable $e) {
            session()->flash('error', 'Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi.');
        }

        $this->cancelRestore();
    }

    public function confirmForceDelete(int|string $identifier): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $mkCpmk = $this->findMkCpmk($identifier, onlyTrashed: true);
        $this->forceDeleteMkCpmkId = $mkCpmk->id_mk_cpmk;
        $this->forceDeleteKodeCpmk = $mkCpmk->kode_cpmk;
        $this->forceDeleteConfirmationCode = '';

        $asesmenIds = Asesmen::withTrashed()->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->pluck('id_asesmen');
        $this->forceDeleteNilaiCount = 0;
        if (Schema::hasTable('nilai_asesmen') && $asesmenIds->isNotEmpty()) {
            $this->forceDeleteNilaiCount = DB::table('nilai_asesmen')
                ->whereIn('id_asesmen', $asesmenIds)
                ->count();
        }

        $this->confirmingForceDeletion = true;
    }

    public function cancelForceDelete(): void
    {
        $this->confirmingForceDeletion = false;
        $this->forceDeleteMkCpmkId = null;
        $this->forceDeleteKodeCpmk = null;
        $this->forceDeleteNilaiCount = 0;
        $this->forceDeleteConfirmationCode = '';
    }

    public function forceDelete(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (! $this->forceDeleteMkCpmkId) {
            return;
        }

        if ($this->forceDeleteConfirmationCode !== $this->forceDeleteKodeCpmk) {
            $this->addError('forceDeleteCode', 'Kode CPMK tidak cocok');

            return;
        }

        $mkCpmk = MkCpmk::onlyTrashed()->with('cpmk')->find($this->forceDeleteMkCpmkId);
        if (! $mkCpmk) {
            $this->cancelForceDelete();

            return;
        }

        try {
            DB::transaction(function () use ($mkCpmk) {
                $asesmenIds = Asesmen::withTrashed()->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->pluck('id_asesmen');

                if (Schema::hasTable('nilai_asesmen') && $asesmenIds->isNotEmpty()) {
                    DB::table('nilai_asesmen')->whereIn('id_asesmen', $asesmenIds)->delete();
                }

                if (Schema::hasTable('asesmen')) {
                    Asesmen::withTrashed()->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->forceDelete();
                }

                if (Schema::hasTable('sub_cpmk')) {
                    SubCpmk::withTrashed()->where('id_mk_cpmk', $mkCpmk->id_mk_cpmk)->forceDelete();
                }

                $cpmk = $mkCpmk->cpmk;
                $mkCpmk->forceDelete();

                if ($cpmk && ! $cpmk->isDipakai()) {
                    $cpmk->delete();
                }
            });

            session()->flash('status', 'Data berhasil dihapus permanen.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Terjadi kesalahan. Tidak ada data yang diubah. Silakan coba lagi.');
        }

        $this->cancelForceDelete();
    }

    protected function findMkCpmk(int|string $identifier, bool $onlyTrashed = false): MkCpmk
    {
        $query = $onlyTrashed ? MkCpmk::onlyTrashed() : MkCpmk::query();
        $query->with(['matakuliah', 'cpmk.cpl', 'asesmens']);

        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $query->findOrFail((int) $identifier);
        }

        return $query->where('kode_mk', $this->selectedMk)
            ->where('kode_cpmk', (string) $identifier)
            ->firstOrFail();
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $matakuliahList = Matakuliah::with('dosenKoordinator')->orderBy('kode_mk')->get();

        $selectedMkModel = null;
        $totalBobotMk = 0.0;
        $isBelumLengkap = false;
        $cpmks = collect();

        if ($this->selectedMk !== '') {
            $selectedMkModel = Matakuliah::with('dosenKoordinator')->find($this->selectedMk);

            if ($selectedMkModel) {
                // Hitung total bobot asesmen seluruh CPMK aktif pada MK ini
                $totalBobotMk = (float) DB::table('asesmen')
                    ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
                    ->where('mk_cpmk.kode_mk', $this->selectedMk)
                    ->whereNull('mk_cpmk.deleted_at')
                    ->whereNull('asesmen.deleted_at')
                    ->sum('asesmen.bobot_persentase');

                $isBelumLengkap = ($totalBobotMk < 100);

                if ($this->tab === 'terhapus') {
                    $query = MkCpmk::onlyTrashed()
                        ->join('cpmk', 'mk_cpmk.kode_cpmk', '=', 'cpmk.kode_cpmk')
                        ->select('mk_cpmk.*')
                        ->with(['cpmk.cpl'])
                        ->where('mk_cpmk.kode_mk', $this->selectedMk);
                } else {
                    $query = MkCpmk::query()
                        ->join('cpmk', 'mk_cpmk.kode_cpmk', '=', 'cpmk.kode_cpmk')
                        ->select('mk_cpmk.*')
                        ->with(['cpmk.cpl', 'asesmens' => function ($q) {
                            $q->whereNull('deleted_at');
                        }])
                        ->where('mk_cpmk.kode_mk', $this->selectedMk)
                        ->whereNull('mk_cpmk.deleted_at');
                }

                if (trim($this->search) !== '') {
                    $term = '%'.trim($this->search).'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('cpmk.kode_cpmk', 'like', $term)
                            ->orWhere('cpmk.deskripsi_cpmk', 'like', $term);
                    });
                }

                $allowedSortField = in_array($this->sortField, ['kode_cpmk', 'deskripsi_cpmk'], true)
                    ? $this->sortField
                    : 'kode_cpmk';
                $allowedSortDirection = strtolower($this->sortDirection) === 'desc' ? 'desc' : 'asc';

                $query->orderBy('cpmk.'.$allowedSortField, $allowedSortDirection);

                $cpmks = $query->paginate($this->perPage);
            }
        }

        return view('livewire.cpmk.index', [
            'matakuliahList' => $matakuliahList,
            'selectedMkModel' => $selectedMkModel,
            'totalBobotMk' => $totalBobotMk,
            'isBelumLengkap' => $isBelumLengkap,
            'cpmks' => $cpmks,
            'tab' => $this->tab,
        ])->layout('layouts.app', [
            'title' => 'Kelola Capaian Pembelajaran Mata Kuliah (CPMK)',
        ]);
    }
}
