<?php

namespace App\Livewire\Nilai;

use App\Models\Asesmen;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Kuliah;
use App\Models\MkCpmk;
use App\Models\NilaiAsesmen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Input extends Component
{
    #[Locked]
    public int $kelasId;

    #[Locked]
    public string $cpmkId;

    /**
     * @var array<int, array<int, string>>
     */
    public array $nilaiInputs = [];

    /**
     * @var array<int, array<int, bool>>
     */
    public array $isLocked = [];

    public ?string $errorMessage = null;

    public function mount(int $kelas, string $cpmk): void
    {
        $this->kelasId = $kelas;
        $this->cpmkId = $cpmk;

        $dosen = $this->ensureAuthorizedDosen();
        $kelasModel = Kelas::with('matakuliah')->findOrFail($kelas);
        $this->ensureKelasEligible($kelasModel, $dosen);

        // Cek CPMK aktif pada MK ini
        $mkCpmkModel = MkCpmk::with('cpmk')
            ->where('kode_mk', $kelasModel->kode_mk)
            ->where('kode_cpmk', $cpmk)
            ->firstOrFail();

        $asesmens = Asesmen::where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->orderBy('id_asesmen')
            ->get();

        if ($asesmens->isEmpty()) {
            abort(404, 'CPMK tidak memiliki asesmen aktif.');
        }

        // Ambil mahasiswa kelas
        $pesertaList = Kuliah::where('id_kelas', $kelasModel->id_kelas)
            ->submitted()
            ->with(['mahasiswa', 'nilaiAsesmens'])
            ->join('mahasiswa', 'kuliah.id_mhs', '=', 'mahasiswa.id_mhs')
            ->orderBy('mahasiswa.nim', 'asc')
            ->select('kuliah.*')
            ->get();

        // Inisialisasi input dan penguncian sel (KF-NILAI-07, KN-12)
        foreach ($pesertaList as $kuliah) {
            $this->nilaiInputs[$kuliah->id_kuliah] = [];
            $this->isLocked[$kuliah->id_kuliah] = [];

            foreach ($asesmens as $asesmen) {
                $existing = $kuliah->nilaiAsesmens->firstWhere('id_asesmen', $asesmen->id_asesmen);
                if ($existing) {
                    $this->nilaiInputs[$kuliah->id_kuliah][$asesmen->id_asesmen] = (string) (float) $existing->nilai_angka;
                    $this->isLocked[$kuliah->id_kuliah][$asesmen->id_asesmen] = true;
                } else {
                    $this->nilaiInputs[$kuliah->id_kuliah][$asesmen->id_asesmen] = '';
                    $this->isLocked[$kuliah->id_kuliah][$asesmen->id_asesmen] = false;
                }
            }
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

    protected function ensureKelasEligible(Kelas $kelasModel, Dosen $dosen): void
    {
        if ($kelasModel->id_dosen !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        // MA-01: Cek total bobot MK = 100
        $mkCpmkIds = MkCpmk::where('kode_mk', $kelasModel->kode_mk)->pluck('id_mk_cpmk');
        $totalBobot = (float) Asesmen::whereIn('id_mk_cpmk', $mkCpmkIds)->sum('bobot_persentase');
        if (round($totalBobot, 2) !== 100.0) {
            abort(403, 'Total bobot asesmen mata kuliah belum mencapai 100.');
        }
    }

    public function cancel(): mixed
    {
        return redirect()->route('nilai.index', [
            'kelas' => $this->kelasId,
            'cpmk' => $this->cpmkId,
        ]);
    }

    public function save(): mixed
    {
        $dosen = $this->ensureAuthorizedDosen();

        $kelasModel = Kelas::with('matakuliah')->findOrFail($this->kelasId);
        $this->ensureKelasEligible($kelasModel, $dosen);
        $mkCpmkModel = MkCpmk::where('kode_mk', $kelasModel->kode_mk)
            ->where('kode_cpmk', $this->cpmkId)
            ->firstOrFail();

        $asesmens = Asesmen::where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->orderBy('id_asesmen')
            ->get();

        $pesertaList = Kuliah::where('id_kelas', $kelasModel->id_kelas)
            ->submitted()
            ->get();

        $submittedIds = $pesertaList->pluck('id_kuliah')->all();
        foreach ($this->nilaiInputs as $inputKuliahId => $asesmenInputs) {
            if (in_array((int) $inputKuliahId, $submittedIds, true)) {
                continue;
            }

            if (is_array($asesmenInputs)) {
                foreach ($asesmenInputs as $val) {
                    if (trim((string) $val) !== '') {
                        abort(403, 'Peserta kelas tidak berstatus submitted.');
                    }
                }
            }
        }

        $hasError = false;
        $itemsToInsert = [];

        // Validasi atomik seluruh input (KF-NILAI-10, KF-NILAI-14, KN-06)
        foreach ($pesertaList as $kuliah) {
            foreach ($asesmens as $asesmen) {
                // Lewati sel yang sudah terkunci
                if ($this->isLocked[$kuliah->id_kuliah][$asesmen->id_asesmen] ?? false) {
                    continue;
                }

                $raw = trim((string) ($this->nilaiInputs[$kuliah->id_kuliah][$asesmen->id_asesmen] ?? ''));

                // Sel kosong diabaikan (KF-NILAI-09)
                if ($raw === '') {
                    continue;
                }

                if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) {
                    $this->addError("nilaiInputs.{$kuliah->id_kuliah}.{$asesmen->id_asesmen}", 'format nilai salah');
                    $hasError = true;
                } else {
                    $itemsToInsert[] = [
                        'id_asesmen' => $asesmen->id_asesmen,
                        'id_kuliah' => $kuliah->id_kuliah,
                        'nilai_angka' => round((float) $raw, 2),
                    ];
                }
            }
        }

        if ($hasError) {
            $this->errorMessage = 'format nilai salah';
            session()->flash('error', 'format nilai salah');

            return null;
        }

        $this->errorMessage = null;

        // Simpan atomik dalam transaksi database
        DB::transaction(function () use ($itemsToInsert) {
            foreach ($itemsToInsert as $item) {
                NilaiAsesmen::create($item);
            }
        });

        session()->flash('success', 'Data berhasil disimpan');

        return redirect()->route('nilai.index', [
            'kelas' => $this->kelasId,
            'cpmk' => $this->cpmkId,
        ]);
    }

    public function render(): View
    {
        $kelasModel = Kelas::with('matakuliah')->findOrFail($this->kelasId);
        $mkCpmkModel = MkCpmk::where('kode_mk', $kelasModel->kode_mk)
            ->where('kode_cpmk', $this->cpmkId)
            ->firstOrFail();

        $asesmens = Asesmen::where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->orderBy('id_asesmen')
            ->get();

        // Form Input tanpa paging (KF-NILAI-16)
        $pesertaList = Kuliah::where('id_kelas', $kelasModel->id_kelas)
            ->submitted()
            ->with(['mahasiswa', 'nilaiAsesmens'])
            ->join('mahasiswa', 'kuliah.id_mhs', '=', 'mahasiswa.id_mhs')
            ->orderBy('mahasiswa.nim', 'asc')
            ->select('kuliah.*')
            ->get();

        return view('livewire.nilai.input', [
            'kelas' => $kelasModel,
            'cpmk' => $mkCpmkModel->cpmk,
            'asesmens' => $asesmens,
            'pesertaList' => $pesertaList,
        ])->layout('layouts.app', ['title' => 'Form Input Nilai']);
    }
}
