<?php

namespace App\Livewire\Nilai;

use App\Models\Asesmen;
use App\Models\Dosen;
use App\Models\Kuliah;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Edit extends Component
{
    #[Locked]
    public int $kuliahId;

    #[Locked]
    public string $cpmkId;

    /**
     * @var array<int, string>
     */
    public array $nilaiInputs = [];

    /**
     * @var array<int, string|null>
     */
    public array $initialValues = [];

    public function mount(int $kuliah, string $cpmk): void
    {
        $this->kuliahId = $kuliah;
        $this->cpmkId = $cpmk;

        $dosen = $this->ensureAuthorizedDosen();
        $kuliahModel = Kuliah::with(['kelas.matakuliah', 'mahasiswa', 'nilaiAsesmens'])->findOrFail($kuliah);
        $this->ensureKuliahEligible($kuliahModel, $dosen);

        $mkCpmkModel = MkCpmk::where('kode_mk', $kuliahModel->kelas->kode_mk)
            ->where('kode_cpmk', $cpmk)
            ->firstOrFail();

        $asesmens = Asesmen::where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->orderBy('id_asesmen')
            ->get();

        if ($asesmens->isEmpty()) {
            abort(404, 'CPMK tidak memiliki asesmen aktif.');
        }

        foreach ($asesmens as $asesmen) {
            $existing = $kuliahModel->nilaiAsesmens->firstWhere('id_asesmen', $asesmen->id_asesmen);
            $val = $existing ? (string) (float) $existing->nilai_angka : null;

            $this->initialValues[$asesmen->id_asesmen] = $val;
            $this->nilaiInputs[$asesmen->id_asesmen] = $val ?? '';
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

    protected function ensureKuliahEligible(Kuliah $kuliahModel, Dosen $dosen): void
    {
        if ($kuliahModel->kelas->id_dosen !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($kuliahModel->status_krs !== 'submitted') {
            abort(403, 'Peserta kelas tidak berstatus submitted.');
        }

        // MA-01: Cek total bobot MK = 100
        $mkCpmkIds = MkCpmk::where('kode_mk', $kuliahModel->kelas->kode_mk)->pluck('id_mk_cpmk');
        $totalBobot = (float) Asesmen::whereIn('id_mk_cpmk', $mkCpmkIds)->sum('bobot_persentase');
        if (round($totalBobot, 2) !== 100.0) {
            abort(403, 'Total bobot asesmen mata kuliah belum mencapai 100.');
        }
    }

    public function cancel(): mixed
    {
        $kuliahModel = Kuliah::findOrFail($this->kuliahId);

        return redirect()->route('nilai.index', [
            'kelas' => $kuliahModel->id_kelas,
            'cpmk' => $this->cpmkId,
        ]);
    }

    public function save(): mixed
    {
        $dosen = $this->ensureAuthorizedDosen();

        $kuliahModel = Kuliah::with('kelas.matakuliah')->findOrFail($this->kuliahId);
        $this->ensureKuliahEligible($kuliahModel, $dosen);
        $mkCpmkModel = MkCpmk::where('kode_mk', $kuliahModel->kelas->kode_mk)
            ->where('kode_cpmk', $this->cpmkId)
            ->firstOrFail();

        $asesmens = Asesmen::where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->orderBy('id_asesmen')
            ->get();

        $hasError = false;
        $itemsToSave = [];

        foreach ($asesmens as $asesmen) {
            $init = $this->initialValues[$asesmen->id_asesmen] ?? null;
            $curr = trim((string) ($this->nilaiInputs[$asesmen->id_asesmen] ?? ''));

            // KF-NILAI-08 & KN-13: Sel yang sudah terisi tidak boleh dikosongkan
            if ($init !== null && $curr === '') {
                $this->addError("nilaiInputs.{$asesmen->id_asesmen}", 'Nilai tidak boleh dikosongkan');
                $hasError = true;

                continue;
            }

            // Jika diisi (baik sel baru atau ubah sel lama), validasi format 0-100
            if ($curr !== '') {
                if (! is_numeric($curr) || (float) $curr < 0 || (float) $curr > 100) {
                    $this->addError("nilaiInputs.{$asesmen->id_asesmen}", 'format nilai salah');
                    $hasError = true;
                } else {
                    $itemsToSave[] = [
                        'id_asesmen' => $asesmen->id_asesmen,
                        'nilai_angka' => round((float) $curr, 2),
                    ];
                }
            }
        }

        if ($hasError) {
            return null;
        }

        DB::transaction(function () use ($itemsToSave, $kuliahModel) {
            foreach ($itemsToSave as $item) {
                NilaiAsesmen::updateOrCreate(
                    [
                        'id_asesmen' => $item['id_asesmen'],
                        'id_kuliah' => $kuliahModel->id_kuliah,
                    ],
                    [
                        'nilai_angka' => $item['nilai_angka'],
                    ]
                );
            }
        });

        session()->flash('success', 'Data berhasil disimpan');

        return redirect()->route('nilai.index', [
            'kelas' => $kuliahModel->id_kelas,
            'cpmk' => $this->cpmkId,
        ]);
    }

    public function render(): View
    {
        $kuliahModel = Kuliah::with(['kelas.matakuliah', 'mahasiswa'])->findOrFail($this->kuliahId);
        $mkCpmkModel = MkCpmk::with('cpmk')
            ->where('kode_mk', $kuliahModel->kelas->kode_mk)
            ->where('kode_cpmk', $this->cpmkId)
            ->firstOrFail();

        $asesmens = Asesmen::where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->orderBy('id_asesmen')
            ->get();

        return view('livewire.nilai.edit', [
            'kuliah' => $kuliahModel,
            'cpmk' => $mkCpmkModel->cpmk,
            'asesmens' => $asesmens,
        ])->layout('layouts.app', ['title' => 'Edit Nilai Mahasiswa']);
    }
}
