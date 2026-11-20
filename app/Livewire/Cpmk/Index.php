<?php

namespace App\Livewire\Cpmk;

use App\Models\Cpmk;
use App\Models\Matakuliah;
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

    public bool $confirmingDeletion = false;

    public ?string $deleteKodeCpmk = null;

    public ?string $deleteKodeMk = null;

    public ?string $deleteNamaMk = null;

    public ?string $deleteKodeCpl = null;

    public bool $deleteHasNilai = false;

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

    public function confirmDelete(string $kodeCpmk): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $cpmk = Cpmk::with(['matakuliah', 'cpl', 'asesmens'])->findOrFail($kodeCpmk);

        $this->deleteKodeCpmk = $cpmk->kode_cpmk;
        $this->deleteKodeMk = $cpmk->kode_mk;
        $this->deleteNamaMk = $cpmk->matakuliah?->nama_mk ?? '-';
        $this->deleteKodeCpl = $cpmk->kode_cpl;
        $this->deleteHasNilai = $cpmk->hasNilai();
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

        if (! $this->deleteKodeCpmk) {
            return;
        }

        $cpmk = Cpmk::with('asesmens')->find($this->deleteKodeCpmk);

        if (! $cpmk) {
            $this->resetDeleteState();

            return;
        }

        $hasNilai = $cpmk->hasNilai();

        DB::transaction(function () use ($cpmk, $hasNilai) {
            if ($hasNilai) {
                // Soft delete kaskade (KF-CPMK-12)
                if (Schema::hasTable('sub_cpmk')) {
                    DB::table('sub_cpmk')
                        ->where('kode_cpmk', $cpmk->kode_cpmk)
                        ->whereNull('deleted_at')
                        ->update(['deleted_at' => now()]);
                }

                $cpmk->asesmens()->delete();
                $cpmk->delete();
            } else {
                // Force delete permanen (KF-CPMK-12)
                if (Schema::hasTable('sub_cpmk')) {
                    DB::table('sub_cpmk')
                        ->where('kode_cpmk', $cpmk->kode_cpmk)
                        ->delete();
                }

                $cpmk->asesmens()->forceDelete();
                $cpmk->forceDelete();
            }
        });

        session()->flash('status', 'Data berhasil dihapus');
        $this->resetDeleteState();
    }

    protected function resetDeleteState(): void
    {
        $this->confirmingDeletion = false;
        $this->deleteKodeCpmk = null;
        $this->deleteKodeMk = null;
        $this->deleteNamaMk = null;
        $this->deleteKodeCpl = null;
        $this->deleteHasNilai = false;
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
                    ->join('cpmk', 'asesmen.kode_cpmk', '=', 'cpmk.kode_cpmk')
                    ->where('cpmk.kode_mk', $this->selectedMk)
                    ->whereNull('cpmk.deleted_at')
                    ->whereNull('asesmen.deleted_at')
                    ->sum('asesmen.bobot_persentase');

                $isBelumLengkap = ($totalBobotMk < 100);

                $query = Cpmk::query()
                    ->with(['cpl', 'asesmens' => function ($q) {
                        $q->whereNull('deleted_at');
                    }])
                    ->where('kode_mk', $this->selectedMk)
                    ->whereNull('deleted_at');

                if (trim($this->search) !== '') {
                    $term = '%'.trim($this->search).'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('kode_cpmk', 'like', $term)
                            ->orWhere('deskripsi_cpmk', 'like', $term);
                    });
                }

                $query->orderBy($this->sortField, $this->sortDirection);

                $cpmks = $query->paginate($this->perPage);
            }
        }

        return view('livewire.cpmk.index', [
            'matakuliahList' => $matakuliahList,
            'selectedMkModel' => $selectedMkModel,
            'totalBobotMk' => $totalBobotMk,
            'isBelumLengkap' => $isBelumLengkap,
            'cpmks' => $cpmks,
        ])->layout('layouts.app', [
            'title' => 'Kelola Capaian Pembelajaran Mata Kuliah (CPMK)',
        ]);
    }
}
