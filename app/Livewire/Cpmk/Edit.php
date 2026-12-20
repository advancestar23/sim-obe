<?php

namespace App\Livewire\Cpmk;

use App\Models\Asesmen;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Matakuliah;
use App\Models\MkCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Edit extends Component
{
    #[Locked]
    public int $id_mk_cpmk;

    #[Locked]
    public string $kode_cpmk;

    #[Locked]
    public string $kode_mk;

    #[Locked]
    public string $kode_cpl;

    #[Locked]
    public string $deskripsi_cpl = '';

    #[Locked]
    public string $nama_mk = '';

    public string $deskripsi_cpmk = '';

    /**
     * @var array<int, string>
     */
    #[Locked]
    public array $sharedMkList = [];

    /**
     * @var array<int, array{
     *     id_asesmen: ?int,
     *     teknik_penilaian: string,
     *     bobot_persentase: string|float,
     *     has_nilai: bool,
     *     original_bobot: float,
     *     original_teknik: string
     * }>
     */
    public array $asesmens = [];

    public bool $confirmingBobotChange = false;

    public bool $confirmingRumusanChange = false;

    #[Locked]
    public bool $bobotChangeConfirmed = false;

    #[Locked]
    public bool $rumusanChangeConfirmed = false;

    protected function ensureAuthorizedKoordinator(?MkCpmk $mkCpmk = null): Dosen
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen() || ! $user->dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;

        $isKoordinator = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)->exists();
        if (! $isKoordinator) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if ($mkCpmk !== null) {
            $mkCpmk->loadMissing('matakuliah');
            if (! $mkCpmk->matakuliah || $mkCpmk->matakuliah->id_dosen_kordinator !== $dosen->id_dosen) {
                abort(403, 'Akses tidak diizinkan.');
            }
        }

        return $dosen;
    }

    /**
     * @return array<int, string>
     */
    protected function fetchOtherActiveSharedMks(): array
    {
        return MkCpmk::with('matakuliah')
            ->where('kode_cpmk', $this->kode_cpmk)
            ->where('id_mk_cpmk', '!=', $this->id_mk_cpmk)
            ->whereNull('deleted_at')
            ->get()
            ->map(fn ($item) => trim(($item->matakuliah?->kode_mk ?? '').' - '.($item->matakuliah?->nama_mk ?? '')))
            ->all();
    }

    public function mount(string $cpmk): void
    {
        $dosen = $this->ensureAuthorizedKoordinator();

        $query = MkCpmk::with(['matakuliah', 'cpmk.cpl', 'asesmens' => function ($q) {
            $q->whereNull('deleted_at');
        }]);

        if (ctype_digit($cpmk)) {
            $mkCpmk = $query->findOrFail((int) $cpmk);
        } else {
            $requestedMk = request()->query('mk');
            $mkCpmk = $query->where('kode_cpmk', $cpmk)
                ->when($requestedMk, fn ($q) => $q->where('kode_mk', (string) $requestedMk))
                ->when(! $requestedMk, fn ($q) => $q->whereHas('matakuliah', fn ($mq) => $mq->where('id_dosen_kordinator', $dosen->id_dosen)))
                ->firstOrFail();
        }

        $this->ensureAuthorizedKoordinator($mkCpmk);

        $this->id_mk_cpmk = $mkCpmk->id_mk_cpmk;
        $this->kode_cpmk = $mkCpmk->kode_cpmk;
        $this->kode_mk = $mkCpmk->kode_mk;
        $this->kode_cpl = $mkCpmk->cpmk?->kode_cpl ?? '';
        $this->deskripsi_cpl = $mkCpmk->cpmk?->cpl?->deskripsi_cpl ?? '';
        $this->nama_mk = $mkCpmk->matakuliah?->nama_mk ?? '';
        $this->deskripsi_cpmk = $mkCpmk->cpmk?->deskripsi_cpmk ?? '';

        $this->sharedMkList = $this->fetchOtherActiveSharedMks();

        $this->asesmens = [];
        foreach ($mkCpmk->asesmens as $asesmen) {
            $hasNilai = $asesmen->hasNilai();
            $this->asesmens[] = [
                'id_asesmen' => $asesmen->id_asesmen,
                'teknik_penilaian' => $asesmen->teknik_penilaian,
                'bobot_persentase' => (float) $asesmen->bobot_persentase,
                'has_nilai' => $hasNilai,
                'original_bobot' => (float) $asesmen->bobot_persentase,
                'original_teknik' => $asesmen->teknik_penilaian,
            ];
        }

        if (empty($this->asesmens)) {
            $this->asesmens[] = [
                'id_asesmen' => null,
                'teknik_penilaian' => '',
                'bobot_persentase' => '',
                'has_nilai' => false,
                'original_bobot' => 0.0,
                'original_teknik' => '',
            ];
        }
    }

    public function updatedDeskripsiCpmk(): void
    {
        $this->rumusanChangeConfirmed = false;
    }

    public function addAsesmenRow(): void
    {
        $mkCpmk = MkCpmk::with('matakuliah')->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        if (count($this->asesmens) < 4) {
            $this->asesmens[] = [
                'id_asesmen' => null,
                'teknik_penilaian' => '',
                'bobot_persentase' => '',
                'has_nilai' => false,
                'original_bobot' => 0.0,
                'original_teknik' => '',
            ];
        }
    }

    public function removeAsesmenRow(int $index): void
    {
        $mkCpmk = MkCpmk::with('matakuliah')->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        if (isset($this->asesmens[$index])) {
            $asesmenId = $this->asesmens[$index]['id_asesmen'] ?? null;
            if ($asesmenId) {
                $dbAsesmen = Asesmen::where('id_mk_cpmk', $this->id_mk_cpmk)->findOrFail($asesmenId);
                if ($dbAsesmen->hasNilai()) {
                    $this->addError('general', 'Asesmen yang sudah memiliki nilai tidak dapat dihapus');

                    return;
                }
            }

            if (count($this->asesmens) > 1) {
                unset($this->asesmens[$index]);
                $this->asesmens = array_values($this->asesmens);
            }
        }
    }

    public function updatedAsesmens(mixed $value, ?string $key = null): void
    {
        $this->bobotChangeConfirmed = false;

        if ($key && str_ends_with($key, '.bobot_persentase')) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            if (isset($this->asesmens[$index]['bobot_persentase'])) {
                $raw = (string) $this->asesmens[$index]['bobot_persentase'];
                if (str_contains($raw, '-') || (is_numeric($raw) && (float) $raw < 0)) {
                    $this->asesmens[$index]['bobot_persentase'] = '';
                }
            }
        } elseif (! $key && is_array($this->asesmens)) {
            foreach ($this->asesmens as $index => $row) {
                if (isset($row['bobot_persentase'])) {
                    $raw = (string) $row['bobot_persentase'];
                    if (str_contains($raw, '-') || (is_numeric($raw) && (float) $raw < 0)) {
                        $this->asesmens[$index]['bobot_persentase'] = '';
                    }
                }
            }
        }
    }

    public function save(): void
    {
        $mkCpmk = MkCpmk::with(['matakuliah', 'cpmk'])->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        $this->resetErrorBag();

        // Validasi data kosong
        if (trim($this->deskripsi_cpmk) === '' || empty($this->asesmens)) {
            $this->addError('general', 'Data tidak boleh kosong');

            return;
        }

        $dbAsesmens = Asesmen::where('id_mk_cpmk', $this->id_mk_cpmk)
            ->get()
            ->keyBy('id_asesmen');

        $teknikList = [];
        $formTotalBobot = 0.0;
        $hasBobotChangeOnNilai = false;
        $submittedIds = [];

        foreach ($this->asesmens as $row) {
            $teknik = trim((string) ($row['teknik_penilaian'] ?? ''));
            $bobotRaw = trim((string) ($row['bobot_persentase'] ?? ''));

            if ($teknik === '' || $bobotRaw === '') {
                $this->addError('general', 'Data tidak boleh kosong');

                return;
            }

            if (! in_array($teknik, ['tugas', 'quiz', 'uts', 'uas'], true)) {
                $this->addError('general', 'Teknik penilaian tidak valid');

                return;
            }

            $dbAsesmen = null;
            if (! empty($row['id_asesmen'])) {
                $asesmenId = (int) $row['id_asesmen'];
                $dbAsesmen = $dbAsesmens->get($asesmenId);
                if (! $dbAsesmen) {
                    abort(403, 'Akses tidak diizinkan.');
                }
                $submittedIds[] = $asesmenId;
            }

            // KF-CPMK-09: Teknik penilaian bernilai tidak boleh diubah (cek langsung ke DB)
            if ($dbAsesmen && $dbAsesmen->hasNilai() && $teknik !== $dbAsesmen->teknik_penilaian) {
                $this->addError('general', 'Teknik penilaian asesmen yang sudah bernilai tidak dapat diubah');

                return;
            }

            if (! is_numeric($bobotRaw) || ! preg_match('/^-?\d+$/', $bobotRaw)) {
                $this->addError('general', 'Bobot harus bilangan bulat antara 1 sampai 100');

                return;
            }

            $bobot = (int) $bobotRaw;
            if ($bobot <= 0 || $bobot > 100) {
                $this->addError('general', 'Bobot harus lebih dari 0 dan maksimal 100');

                return;
            }

            // KF-CPMK-10: Cek apakah bobot asesmen bernilai berubah (cek langsung ke DB)
            if ($dbAsesmen && $dbAsesmen->hasNilai() && (float) $bobot !== (float) $dbAsesmen->bobot_persentase) {
                $hasBobotChangeOnNilai = true;
            }

            $teknikList[] = $teknik;
            $formTotalBobot += $bobot;
        }

        // Pastikan baris bernilai tidak dibuang dari payload client
        foreach ($dbAsesmens as $dbAsesmen) {
            if (! in_array($dbAsesmen->id_asesmen, $submittedIds, true) && $dbAsesmen->hasNilai()) {
                $this->addError('general', 'Asesmen yang sudah memiliki nilai tidak dapat dihapus');

                return;
            }
        }

        // KF-CPMK-06: Teknik tidak boleh ganda dalam satu CPMK
        if (count($teknikList) !== count(array_unique($teknikList))) {
            $this->addError('general', 'Teknik penilaian tidak boleh ganda dalam satu CPMK');

            return;
        }

        // Hitung total bobot asesmen MK lain (tidak termasuk CPMK saat ini)
        $otherTotalBobot = (float) DB::table('asesmen')
            ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
            ->where('mk_cpmk.kode_mk', $this->kode_mk)
            ->where('mk_cpmk.id_mk_cpmk', '!=', $this->id_mk_cpmk)
            ->whereNull('mk_cpmk.deleted_at')
            ->whereNull('asesmen.deleted_at')
            ->sum('asesmen.bobot_persentase');

        if (($otherTotalBobot + $formTotalBobot) > 100.0) {
            $this->addError('general', 'Total bobot asesmen pada MK ini melebihi 100');

            return;
        }

        // Jika bobot asesmen bernilai berubah dan belum konfirmasi, munculkan modal konfirmasi (KF-CPMK-10)
        if ($hasBobotChangeOnNilai && ! $this->bobotChangeConfirmed) {
            $this->confirmingBobotChange = true;

            return;
        }

        // Jika rumusan CPMK berubah dan CPMK dipakai oleh lebih dari satu MK aktif, munculkan dialog konfirmasi MK terdampak
        $otherSharedMks = $this->fetchOtherActiveSharedMks();
        $rumusanChanged = trim($this->deskripsi_cpmk) !== trim((string) ($mkCpmk->cpmk?->deskripsi_cpmk ?? ''));

        if ($rumusanChanged && ! empty($otherSharedMks) && ! $this->rumusanChangeConfirmed) {
            $this->sharedMkList = $otherSharedMks;
            $this->confirmingRumusanChange = true;

            return;
        }

        $this->executeSave();
    }

    public function confirmSaveAfterPrompt(): void
    {
        $mkCpmk = MkCpmk::with('matakuliah')->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        $this->confirmingBobotChange = false;
        $this->bobotChangeConfirmed = true;
        $this->save();
    }

    public function cancelPrompt(): void
    {
        $this->confirmingBobotChange = false;
        $this->bobotChangeConfirmed = false;
    }

    public function confirmRumusanChange(): void
    {
        $mkCpmk = MkCpmk::with('matakuliah')->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        $this->confirmingRumusanChange = false;
        $this->rumusanChangeConfirmed = true;
        $this->save();
    }

    public function cancelRumusanPrompt(): void
    {
        $this->confirmingRumusanChange = false;
        $this->rumusanChangeConfirmed = false;
    }

    protected function executeSave(): void
    {
        $mkCpmk = MkCpmk::with('matakuliah')->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        DB::transaction(function () {
            $cpmk = Cpmk::findOrFail($this->kode_cpmk);
            $cpmk->update([
                'deskripsi_cpmk' => trim($this->deskripsi_cpmk),
            ]);

            $submittedIds = array_filter(array_column($this->asesmens, 'id_asesmen'));

            // Hapus asesmen yang dibuang dari form (KF-CPMK-11: yang belum bernilai di forceDelete)
            $deletedAsesmens = Asesmen::where('id_mk_cpmk', $this->id_mk_cpmk)
                ->whereNotIn('id_asesmen', $submittedIds)
                ->get();

            foreach ($deletedAsesmens as $del) {
                if ($del->hasNilai()) {
                    throw new \Exception('Asesmen yang sudah memiliki nilai tidak dapat dihapus');
                }
                $del->forceDelete();
            }

            // Update atau insert
            foreach ($this->asesmens as $row) {
                if (! empty($row['id_asesmen'])) {
                    $asesmen = Asesmen::where('id_mk_cpmk', $this->id_mk_cpmk)
                        ->findOrFail($row['id_asesmen']);
                    $asesmen->update([
                        'teknik_penilaian' => $row['teknik_penilaian'],
                        'bobot_persentase' => (float) $row['bobot_persentase'],
                    ]);
                } else {
                    Asesmen::create([
                        'id_mk_cpmk' => $this->id_mk_cpmk,
                        'teknik_penilaian' => $row['teknik_penilaian'],
                        'bobot_persentase' => (float) $row['bobot_persentase'],
                    ]);
                }
            }
        });

        session()->flash('status', 'Data berhasil diperbarui');

        $this->redirect(route('cpmk.index', ['mk' => $this->kode_mk]), navigate: false);
    }

    public function render(): View
    {
        $mkCpmk = MkCpmk::with('matakuliah')->findOrFail($this->id_mk_cpmk);
        $this->ensureAuthorizedKoordinator($mkCpmk);

        $otherTotalBobot = (float) DB::table('asesmen')
            ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
            ->where('mk_cpmk.kode_mk', $this->kode_mk)
            ->where('mk_cpmk.id_mk_cpmk', '!=', $this->id_mk_cpmk)
            ->whereNull('mk_cpmk.deleted_at')
            ->whereNull('asesmen.deleted_at')
            ->sum('asesmen.bobot_persentase');

        $currentFormBobot = 0.0;
        foreach ($this->asesmens as $row) {
            if (isset($row['bobot_persentase']) && is_numeric($row['bobot_persentase'])) {
                $currentFormBobot += (float) $row['bobot_persentase'];
            }
        }
        $projectedTotalBobot = $otherTotalBobot + $currentFormBobot;

        return view('livewire.cpmk.edit', [
            'otherTotalBobot' => $otherTotalBobot,
            'currentFormBobot' => $currentFormBobot,
            'projectedTotalBobot' => $projectedTotalBobot,
        ])->layout('layouts.app', [
            'title' => 'Edit Capaian Pembelajaran Mata Kuliah (CPMK)',
        ]);
    }
}
