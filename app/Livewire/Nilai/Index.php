<?php

namespace App\Livewire\Nilai;

use App\Models\Asesmen;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public ?int $selectedKelasId = null;

    public ?string $selectedCpmkId = null;

    public int $perPage = 10;

    protected $paginationTheme = 'bootstrap';

    protected $queryString = [
        'selectedKelasId' => ['as' => 'kelas', 'except' => null],
        'selectedCpmkId' => ['as' => 'cpmk', 'except' => null],
    ];

    public function mount(?int $kelas = null, ?string $cpmk = null): void
    {
        $dosen = $this->ensureAuthorizedDosen();

        if ($kelas) {
            $this->selectedKelasId = $kelas;
        } elseif (request()->query('kelas')) {
            $this->selectedKelasId = (int) request()->query('kelas');
        }

        if ($cpmk) {
            $this->selectedCpmkId = $cpmk;
        } elseif (request()->query('cpmk')) {
            $this->selectedCpmkId = (string) request()->query('cpmk');
        }
    }

    protected function ensureAuthorizedDosen(): Dosen
    {
        $user = auth()->user();
        if (! $user?->isDosen() || ! $user->dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        return $user->dosen;
    }

    public function updatedSelectedKelasId(): void
    {
        $this->selectedCpmkId = null;
        $this->resetPage();
    }

    public function updatedSelectedCpmkId(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * Memisahkan kelas dosen yang eligible (total bobot = 100) dan tersembunyi (MA-01).
     *
     * @return array{0: Collection<int, Kelas>, 1: Collection<int, array{kelas: Kelas, total: float}>}
     */
    protected function getClassesData(Dosen $dosen): array
    {
        $allClasses = Kelas::where('id_dosen', $dosen->id_dosen)
            ->with('matakuliah')
            ->orderBy('kode_mk')
            ->orderBy('nama_kls')
            ->get();

        $eligibleClasses = collect();
        $hiddenClasses = collect();

        foreach ($allClasses as $kelas) {
            $mkCpmkIds = MkCpmk::where('kode_mk', $kelas->kode_mk)->pluck('id_mk_cpmk');
            $totalBobot = (float) Asesmen::whereIn('id_mk_cpmk', $mkCpmkIds)->sum('bobot_persentase');

            if (round($totalBobot, 2) === 100.0) {
                $eligibleClasses->push($kelas);
            } else {
                $hiddenClasses->push([
                    'kelas' => $kelas,
                    'total' => $totalBobot,
                ]);
            }
        }

        return [$eligibleClasses, $hiddenClasses];
    }

    public function render(): View
    {
        $dosen = $this->ensureAuthorizedDosen();
        [$eligibleClasses, $hiddenClasses] = $this->getClassesData($dosen);

        // Jika selectedKelasId tidak valid atau tidak termasuk eligible, pilih kelas eligible pertama
        if (! $eligibleClasses->contains('id_kelas', $this->selectedKelasId)) {
            $this->selectedKelasId = $eligibleClasses->first()?->id_kelas;
            $this->selectedCpmkId = null;
        }

        $selectedKelas = $eligibleClasses->firstWhere('id_kelas', $this->selectedKelasId);

        // Dropdown CPMK hanya memuat CPMK yang punya asesmen aktif pada MK ini (KF-NILAI-04, KN-15)
        $cpmkList = collect();
        $mkCpmkByKode = collect();
        if ($selectedKelas) {
            $mkCpmks = MkCpmk::with('cpmk')
                ->where('kode_mk', $selectedKelas->kode_mk)
                ->whereHas('asesmens')
                ->get()
                ->sortBy('kode_cpmk')
                ->values();

            $mkCpmkByKode = $mkCpmks->keyBy('kode_cpmk');
            $cpmkList = $mkCpmks->pluck('cpmk')->filter()->values();
        }

        if (! $cpmkList->contains('kode_cpmk', $this->selectedCpmkId)) {
            $this->selectedCpmkId = $cpmkList->first()?->kode_cpmk;
        }

        $selectedCpmk = $cpmkList->firstWhere('kode_cpmk', $this->selectedCpmkId);
        $selectedMkCpmk = $selectedCpmk ? $mkCpmkByKode->get($selectedCpmk->kode_cpmk) : null;

        // Asesmen aktif pada pemetaan MK-CPMK terpilih (maks 4)
        $asesmens = collect();
        if ($selectedMkCpmk) {
            $asesmens = Asesmen::where('id_mk_cpmk', $selectedMkCpmk->id_mk_cpmk)
                ->orderBy('id_asesmen')
                ->get();
        }

        // Query mahasiswa berstatus submitted (KN-03), urut NIM ASC (KF-NILAI-05)
        $pesertaQuery = null;
        $totalPeserta = 0;
        $allFilled = false;
        $hasAnyNilai = false;

        if ($selectedKelas) {
            $pesertaQuery = Kuliah::where('id_kelas', $selectedKelas->id_kelas)
                ->submitted()
                ->with(['mahasiswa', 'nilaiAsesmens'])
                ->join('mahasiswa', 'kuliah.id_mhs', '=', 'mahasiswa.id_mhs')
                ->orderBy('mahasiswa.nim', 'asc')
                ->select('kuliah.*');

            $totalPeserta = (clone $pesertaQuery)->count();

            // Cek apakah ada nilai atau seluruh sel sudah terisi penuh
            if ($totalPeserta > 0 && $asesmens->isNotEmpty()) {
                $kuliahIds = (clone $pesertaQuery)->pluck('id_kuliah');
                $filledCount = NilaiAsesmen::whereIn('id_asesmen', $asesmens->pluck('id_asesmen'))
                    ->whereIn('id_kuliah', $kuliahIds)
                    ->count();

                $hasAnyNilai = $filledCount > 0;
                $allFilled = ($filledCount >= ($totalPeserta * $asesmens->count()));
            }
        }

        $pesertaList = $pesertaQuery ? $pesertaQuery->paginate($this->perPage) : null;

        return view('livewire.nilai.index', [
            'eligibleClasses' => $eligibleClasses,
            'hiddenClasses' => $hiddenClasses,
            'selectedKelas' => $selectedKelas,
            'cpmkList' => $cpmkList,
            'selectedCpmk' => $selectedCpmk,
            'asesmens' => $asesmens,
            'pesertaList' => $pesertaList,
            'totalPeserta' => $totalPeserta,
            'allFilled' => $allFilled,
            'hasAnyNilai' => $hasAnyNilai,
        ])->layout('layouts.app', ['title' => 'Input Nilai']);
    }
}
