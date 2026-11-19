<?php

namespace App\Livewire\Cpmk;

use App\Models\Asesmen;
use App\Models\Cpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Edit extends Component
{
    public string $kode_cpmk;

    public string $kode_mk;

    public string $kode_cpl;

    public string $deskripsi_cpl = '';

    public string $nama_mk = '';

    public string $deskripsi_cpmk = '';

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

    public function mount(string $cpmk): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $model = Cpmk::with(['matakuliah', 'cpl', 'asesmens' => function ($q) {
            $q->whereNull('deleted_at');
        }])->findOrFail($cpmk);

        $this->kode_cpmk = $model->kode_cpmk;
        $this->kode_mk = $model->kode_mk;
        $this->kode_cpl = $model->kode_cpl;
        $this->deskripsi_cpl = $model->cpl?->deskripsi_cpl ?? '';
        $this->nama_mk = $model->matakuliah?->nama_mk ?? '';
        $this->deskripsi_cpmk = $model->deskripsi_cpmk;

        $this->asesmens = [];
        foreach ($model->asesmens as $asesmen) {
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

    public function addAsesmenRow(): void
    {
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
        if (isset($this->asesmens[$index])) {
            if ($this->asesmens[$index]['has_nilai']) {
                $this->addError('general', 'Asesmen yang sudah memiliki nilai tidak dapat dihapus');

                return;
            }

            if (count($this->asesmens) > 1) {
                unset($this->asesmens[$index]);
                $this->asesmens = array_values($this->asesmens);
            }
        }
    }

    public function updatedAsesmens(mixed $value, ?string $key = null): void
    {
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
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->resetErrorBag();

        // Validasi data kosong
        if (trim($this->deskripsi_cpmk) === '' || empty($this->asesmens)) {
            $this->addError('general', 'Data tidak boleh kosong');

            return;
        }

        $teknikList = [];
        $formTotalBobot = 0.0;
        $hasBobotChangeOnNilai = false;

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

            // KF-CPMK-09: Teknik penilaian bernilai tidak boleh diubah
            if (! empty($row['has_nilai']) && $teknik !== $row['original_teknik']) {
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

            // KF-CPMK-10: Cek apakah bobot asesmen bernilai berubah
            if (! empty($row['has_nilai']) && $bobot !== (float) $row['original_bobot']) {
                $hasBobotChangeOnNilai = true;
            }

            $teknikList[] = $teknik;
            $formTotalBobot += $bobot;
        }

        // KF-CPMK-06: Teknik tidak boleh ganda dalam satu CPMK
        if (count($teknikList) !== count(array_unique($teknikList))) {
            $this->addError('general', 'Teknik penilaian tidak boleh ganda dalam satu CPMK');

            return;
        }

        // Hitung total bobot asesmen MK lain (tidak termasuk CPMK saat ini)
        $otherTotalBobot = (float) DB::table('asesmen')
            ->join('cpmk', 'asesmen.kode_cpmk', '=', 'cpmk.kode_cpmk')
            ->where('cpmk.kode_mk', $this->kode_mk)
            ->where('cpmk.kode_cpmk', '!=', $this->kode_cpmk)
            ->whereNull('cpmk.deleted_at')
            ->whereNull('asesmen.deleted_at')
            ->sum('asesmen.bobot_persentase');

        if (($otherTotalBobot + $formTotalBobot) > 100.0) {
            $this->addError('general', 'Total bobot asesmen pada MK ini melebihi 100');

            return;
        }

        // Jika bobot asesmen bernilai berubah dan belum konfirmasi, munculkan modal konfirmasi (KF-CPMK-10)
        if ($hasBobotChangeOnNilai && ! $this->confirmingBobotChange) {
            $this->confirmingBobotChange = true;

            return;
        }

        $this->executeSave();
    }

    public function confirmSaveAfterPrompt(): void
    {
        $this->confirmingBobotChange = false;
        $this->executeSave();
    }

    public function cancelPrompt(): void
    {
        $this->confirmingBobotChange = false;
    }

    protected function executeSave(): void
    {
        DB::transaction(function () {
            $cpmk = Cpmk::findOrFail($this->kode_cpmk);
            $cpmk->update([
                'deskripsi_cpmk' => trim($this->deskripsi_cpmk),
            ]);

            $submittedIds = array_filter(array_column($this->asesmens, 'id_asesmen'));

            // Hapus asesmen yang dibuang dari form (KF-CPMK-11: yang belum bernilai di forceDelete)
            $deletedAsesmens = Asesmen::where('kode_cpmk', $this->kode_cpmk)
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
                    $asesmen = Asesmen::findOrFail($row['id_asesmen']);
                    $asesmen->update([
                        'teknik_penilaian' => $row['teknik_penilaian'],
                        'bobot_persentase' => (float) $row['bobot_persentase'],
                    ]);
                } else {
                    Asesmen::create([
                        'kode_cpmk' => $this->kode_cpmk,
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
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $otherTotalBobot = (float) DB::table('asesmen')
            ->join('cpmk', 'asesmen.kode_cpmk', '=', 'cpmk.kode_cpmk')
            ->where('cpmk.kode_mk', $this->kode_mk)
            ->where('cpmk.kode_cpmk', '!=', $this->kode_cpmk)
            ->whereNull('cpmk.deleted_at')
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
