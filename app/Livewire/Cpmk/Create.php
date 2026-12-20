<?php

namespace App\Livewire\Cpmk;

use App\Models\Asesmen;
use App\Models\Cpmk;
use App\Models\Dosen;
use App\Models\Matakuliah;
use App\Models\MkCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Create extends Component
{
    #[Url(as: 'mk')]
    #[Locked]
    public ?string $kode_mk = null;

    public string $mode = 'new';

    public string $selectedExistingCpmk = '';

    public ?string $kode_cpmk = null;

    public string $kode_cpl = '';

    public string $deskripsi_cpmk = '';

    /**
     * @var array<int, array{teknik_penilaian: string, bobot_persentase: string|float}>
     */
    public array $asesmens = [];

    protected function ensureAuthorizedKoordinator(?string $kodeMk = null): Dosen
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

        if ($kodeMk !== null && $kodeMk !== '') {
            $ownsMk = Matakuliah::where('kode_mk', $kodeMk)
                ->where('id_dosen_kordinator', $dosen->id_dosen)
                ->exists();

            if (! $ownsMk) {
                abort(403, 'Akses tidak diizinkan.');
            }
        }

        return $dosen;
    }

    public function mount(?string $mk = null, ?string $kode_mk = null): void
    {
        $dosen = $this->ensureAuthorizedKoordinator();

        $requestedMk = $mk ?? $kode_mk ?? (string) request()->query('mk', request()->query('kode_mk', ''));

        if ($requestedMk !== '') {
            $this->ensureAuthorizedKoordinator($requestedMk);
            $this->kode_mk = $requestedMk;
        } else {
            $firstMk = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)
                ->orderBy('kode_mk')
                ->first();
            $this->kode_mk = $firstMk?->kode_mk;
        }

        $this->asesmens = [
            [
                'teknik_penilaian' => '',
                'bobot_persentase' => '',
            ],
        ];
    }

    public function updatedMode(): void
    {
        $this->ensureAuthorizedKoordinator($this->kode_mk);
        $this->resetErrorBag();
        $this->selectedExistingCpmk = '';
        $this->kode_cpl = '';
        $this->deskripsi_cpmk = '';
    }

    public function updatedSelectedExistingCpmk(): void
    {
        $this->ensureAuthorizedKoordinator($this->kode_mk);
        $this->resetErrorBag();
        if ($this->selectedExistingCpmk === '') {
            $this->kode_cpl = '';
            $this->deskripsi_cpmk = '';

            return;
        }

        $mk = $this->kode_mk ? Matakuliah::with('cpls')->find($this->kode_mk) : null;
        $existing = Cpmk::find($this->selectedExistingCpmk);

        if ($existing && $mk && $mk->cpls->contains('kode_cpl', $existing->kode_cpl)) {
            $alreadyMapped = MkCpmk::withTrashed()
                ->where('kode_mk', $this->kode_mk)
                ->where('kode_cpmk', $existing->kode_cpmk)
                ->exists();

            if (! $alreadyMapped) {
                $this->kode_cpl = $existing->kode_cpl;
                $this->deskripsi_cpmk = $existing->deskripsi_cpmk;

                return;
            }
        }

        $this->kode_cpl = '';
        $this->deskripsi_cpmk = '';
    }

    public function addAsesmenRow(): void
    {
        $this->ensureAuthorizedKoordinator($this->kode_mk);

        if (count($this->asesmens) < 4) {
            $this->asesmens[] = [
                'teknik_penilaian' => '',
                'bobot_persentase' => '',
            ];
        }
    }

    public function removeAsesmenRow(int $index): void
    {
        $this->ensureAuthorizedKoordinator($this->kode_mk);

        if (count($this->asesmens) > 1) {
            unset($this->asesmens[$index]);
            $this->asesmens = array_values($this->asesmens);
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
        $this->ensureAuthorizedKoordinator($this->kode_mk);

        $this->resetErrorBag();

        if (! $this->kode_mk) {
            $this->addError('general', 'Mata kuliah belum dipilih');

            return;
        }

        $mk = Matakuliah::with('cpls')->find($this->kode_mk);
        if (! $mk) {
            $this->addError('general', 'Mata kuliah tidak ditemukan');

            return;
        }

        // KM-06: MK belum memiliki CPL
        if ($mk->cpls->isEmpty()) {
            $this->addError('general', 'MK ini belum memiliki CPL. Hubungi Admin.');

            return;
        }

        if ($this->mode === 'existing') {
            if (trim($this->selectedExistingCpmk) === '' || empty($this->asesmens)) {
                $this->addError('general', 'Data tidak boleh kosong');

                return;
            }
        } else {
            // KF-CPMK-06: Data tidak boleh kosong
            if (trim($this->kode_cpl) === '' || trim($this->deskripsi_cpmk) === '' || empty($this->asesmens)) {
                $this->addError('general', 'Data tidak boleh kosong');

                return;
            }

            if (! $mk->cpls->contains('kode_cpl', $this->kode_cpl)) {
                $this->addError('general', 'CPL tidak terdaftar pada mata kuliah ini');

                return;
            }
        }

        // Validasi isian baris asesmen
        $teknikList = [];
        $formTotalBobot = 0.0;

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

            if (! is_numeric($bobotRaw) || ! preg_match('/^-?\d+$/', $bobotRaw)) {
                $this->addError('general', 'Bobot harus bilangan bulat antara 1 sampai 100');

                return;
            }

            $bobot = (int) $bobotRaw;
            if ($bobot <= 0 || $bobot > 100) {
                $this->addError('general', 'Bobot harus lebih dari 0 dan maksimal 100');

                return;
            }

            $teknikList[] = $teknik;
            $formTotalBobot += $bobot;
        }

        // KF-CPMK-06: Teknik tidak boleh ganda dalam satu CPMK
        if (count($teknikList) !== count(array_unique($teknikList))) {
            $this->addError('general', 'Teknik penilaian tidak boleh ganda dalam satu CPMK');

            return;
        }

        // Hitung total bobot asesmen yang sudah ada pada MK ini (CPMK aktif)
        $existingTotalBobot = (float) DB::table('asesmen')
            ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
            ->where('mk_cpmk.kode_mk', $this->kode_mk)
            ->whereNull('mk_cpmk.deleted_at')
            ->whereNull('asesmen.deleted_at')
            ->sum('asesmen.bobot_persentase');

        // Total bobot asesmen MK <= 100 (>100 ditolak)
        if (($existingTotalBobot + $formTotalBobot) > 100.0) {
            $this->addError('general', 'Total bobot asesmen pada MK ini melebihi 100');

            return;
        }

        if ($this->mode === 'existing') {
            $existingCpmk = Cpmk::find($this->selectedExistingCpmk);
            if (! $existingCpmk) {
                $this->addError('general', 'CPMK tidak ditemukan');

                return;
            }

            if (! $mk->cpls->contains('kode_cpl', $existingCpmk->kode_cpl)) {
                $this->addError('general', 'CPL milik CPMK ini belum terdaftar pada mata kuliah ini');

                return;
            }

            $validationError = null;

            try {
                DB::transaction(function () use ($existingCpmk, $formTotalBobot, &$validationError) {
                    DB::table('matakuliah')
                        ->where('kode_mk', $this->kode_mk)
                        ->lockForUpdate()
                        ->first();

                    $lockedTotalBobot = (float) DB::table('asesmen')
                        ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
                        ->where('mk_cpmk.kode_mk', $this->kode_mk)
                        ->whereNull('mk_cpmk.deleted_at')
                        ->whereNull('asesmen.deleted_at')
                        ->sum('asesmen.bobot_persentase');

                    if (($lockedTotalBobot + $formTotalBobot) > 100.0) {
                        $validationError = 'Total bobot asesmen pada MK ini melebihi 100';

                        return;
                    }

                    $cplRegistered = DB::table('mk_cpl')
                        ->where('kode_mk', $this->kode_mk)
                        ->where('kode_cpl', $existingCpmk->kode_cpl)
                        ->exists();

                    if (! $cplRegistered) {
                        $validationError = 'CPL milik CPMK ini belum terdaftar pada mata kuliah ini';

                        return;
                    }

                    $existingTrashedMapping = MkCpmk::onlyTrashed()
                        ->where('kode_mk', $this->kode_mk)
                        ->where('kode_cpmk', $existingCpmk->kode_cpmk)
                        ->exists();

                    if ($existingTrashedMapping) {
                        $validationError = "Kode {$existingCpmk->kode_cpmk} sudah dipakai oleh data yang terhapus pada MK ini. Pulihkan data tersebut atau hapus permanen terlebih dahulu.";

                        return;
                    }

                    $alreadyMapped = MkCpmk::where('kode_mk', $this->kode_mk)
                        ->where('kode_cpmk', $existingCpmk->kode_cpmk)
                        ->exists();

                    if ($alreadyMapped) {
                        $validationError = 'CPMK ini sudah terdaftar pada mata kuliah ini';

                        return;
                    }

                    $mkCpmk = MkCpmk::create([
                        'kode_mk' => $this->kode_mk,
                        'kode_cpmk' => $existingCpmk->kode_cpmk,
                    ]);

                    foreach ($this->asesmens as $row) {
                        Asesmen::create([
                            'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
                            'teknik_penilaian' => $row['teknik_penilaian'],
                            'bobot_persentase' => (float) $row['bobot_persentase'],
                        ]);
                    }
                });
            } catch (QueryException $e) {
                if ($e->errorInfo[1] === 1062) {
                    $this->addError('general', 'CPMK ini sudah terdaftar pada mata kuliah ini');

                    return;
                }
                throw $e;
            }

            if ($validationError !== null) {
                $this->addError('general', $validationError);

                return;
            }
        } else {
            $validationError = null;

            try {
                DB::transaction(function () use ($formTotalBobot, &$validationError) {
                    DB::table('matakuliah')
                        ->where('kode_mk', $this->kode_mk)
                        ->lockForUpdate()
                        ->first();

                    $lockedTotalBobot = (float) DB::table('asesmen')
                        ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
                        ->where('mk_cpmk.kode_mk', $this->kode_mk)
                        ->whereNull('mk_cpmk.deleted_at')
                        ->whereNull('asesmen.deleted_at')
                        ->sum('asesmen.bobot_persentase');

                    if (($lockedTotalBobot + $formTotalBobot) > 100.0) {
                        $validationError = 'Total bobot asesmen pada MK ini melebihi 100';

                        return;
                    }

                    // Hitung nomor urut per CPL lintas MK di dalam transaksi dengan penguncian
                    $newKode = $this->kode_cpmk ?: Cpmk::generateNextKode($this->kode_cpl);
                    if ($newKode === null) {
                        $validationError = 'Jumlah CPMK untuk CPL ini sudah mencapai batas kode (9)';

                        return;
                    }

                    // KF-TRH-08: Validasi kode bentrok dengan baris soft delete
                    if (MkCpmk::onlyTrashed()->where('kode_cpmk', $newKode)->exists()) {
                        $validationError = "Kode {$newKode} sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu.";

                        return;
                    }

                    Cpmk::create([
                        'kode_cpmk' => $newKode,
                        'kode_cpl' => $this->kode_cpl,
                        'deskripsi_cpmk' => trim($this->deskripsi_cpmk),
                    ]);

                    $mkCpmk = MkCpmk::create([
                        'kode_mk' => $this->kode_mk,
                        'kode_cpmk' => $newKode,
                    ]);

                    foreach ($this->asesmens as $row) {
                        Asesmen::create([
                            'id_mk_cpmk' => $mkCpmk->id_mk_cpmk,
                            'teknik_penilaian' => $row['teknik_penilaian'],
                            'bobot_persentase' => (float) $row['bobot_persentase'],
                        ]);
                    }
                });
            } catch (QueryException $e) {
                if ($e->errorInfo[1] === 1062) {
                    $this->addError('general', 'Kode CPMK sudah digunakan, silakan coba lagi');

                    return;
                }
                throw $e;
            }

            if ($validationError !== null) {
                $this->addError('general', $validationError);

                return;
            }
        }

        session()->flash('status', 'Data berhasil disimpan');

        $this->redirect(route('cpmk.index', ['mk' => $this->kode_mk]), navigate: false);
    }

    public function render(): View
    {
        $dosen = $this->ensureAuthorizedKoordinator($this->kode_mk);

        $allMk = Matakuliah::where('id_dosen_kordinator', $dosen->id_dosen)
            ->orderBy('kode_mk')
            ->get();
        $selectedMkModel = null;
        $cplOptions = collect();
        $existingCpmkOptions = collect();
        $totalCpmkAktif = 0;
        $existingTotalBobot = 0.0;
        $hasCpl = true;

        if ($this->kode_mk) {
            $selectedMkModel = Matakuliah::with(['dosenKoordinator', 'cpls'])
                ->where('id_dosen_kordinator', $dosen->id_dosen)
                ->find($this->kode_mk);

            if ($selectedMkModel) {
                $cplOptions = $selectedMkModel->cpls;
                $hasCpl = $cplOptions->isNotEmpty();

                $totalCpmkAktif = MkCpmk::where('kode_mk', $this->kode_mk)
                    ->whereNull('deleted_at')
                    ->count();

                $existingTotalBobot = (float) DB::table('asesmen')
                    ->join('mk_cpmk', 'asesmen.id_mk_cpmk', '=', 'mk_cpmk.id_mk_cpmk')
                    ->where('mk_cpmk.kode_mk', $this->kode_mk)
                    ->whereNull('mk_cpmk.deleted_at')
                    ->whereNull('asesmen.deleted_at')
                    ->sum('asesmen.bobot_persentase');

                if ($hasCpl) {
                    $mkCplCodes = $cplOptions->pluck('kode_cpl');
                    $alreadyMappedCodes = DB::table('mk_cpmk')
                        ->where('kode_mk', $this->kode_mk)
                        ->pluck('kode_cpmk');

                    $existingCpmkOptions = Cpmk::with('cpl')
                        ->whereIn('kode_cpl', $mkCplCodes)
                        ->whereNotIn('kode_cpmk', $alreadyMappedCodes)
                        ->orderBy('kode_cpmk')
                        ->get();
                }
            }
        }

        $currentFormBobot = 0.0;
        foreach ($this->asesmens as $row) {
            if (isset($row['bobot_persentase']) && is_numeric($row['bobot_persentase'])) {
                $currentFormBobot += (float) $row['bobot_persentase'];
            }
        }
        $projectedTotalBobot = $existingTotalBobot + $currentFormBobot;

        return view('livewire.cpmk.create', [
            'allMk' => $allMk,
            'selectedMkModel' => $selectedMkModel,
            'cplOptions' => $cplOptions,
            'existingCpmkOptions' => $existingCpmkOptions,
            'hasCpl' => $hasCpl,
            'totalCpmkAktif' => $totalCpmkAktif,
            'existingTotalBobot' => $existingTotalBobot,
            'currentFormBobot' => $currentFormBobot,
            'projectedTotalBobot' => $projectedTotalBobot,
        ])->layout('layouts.app', [
            'title' => 'Tambah Capaian Pembelajaran Mata Kuliah (CPMK)',
        ]);
    }
}
