<?php

namespace App\Livewire\SubCpmk;

use App\Models\MkCpmk;
use App\Models\SubCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Create extends Component
{
    public ?int $id_mk_cpmk = null;

    public ?string $kode_mk = null;

    public ?string $kode_cpmk = null;

    public ?string $kode_sub_cpmk = null;

    public string $indikator = '';

    /**
     * @var array<string, mixed>
     */
    protected $queryString = [
        'id_mk_cpmk' => ['as' => 'mk_cpmk'],
        'kode_mk' => ['as' => 'kode_mk'],
        'kode_cpmk' => ['as' => 'cpmk'],
    ];

    public function mount(?int $mk_cpmk = null, ?string $kode_mk = null, ?string $cpmk = null): void
    {
        $targetMkCpmkId = $mk_cpmk ?? $this->id_mk_cpmk ?? (request()->query('mk_cpmk') ? (int) request()->query('mk_cpmk') : null);
        $targetKodeMk = $kode_mk ?? $this->kode_mk ?? (request()->query('kode_mk') ?: request()->query('mk'));
        $targetKodeCpmk = $cpmk ?? $this->kode_cpmk ?? request()->query('cpmk');

        $mkCpmkModel = null;

        if ($targetMkCpmkId) {
            $mkCpmkModel = MkCpmk::with(['matakuliah', 'cpmk'])
                ->whereNull('deleted_at')
                ->find($targetMkCpmkId);
        } elseif ($targetKodeCpmk) {
            $query = MkCpmk::with(['matakuliah', 'cpmk'])
                ->whereNull('deleted_at')
                ->where('kode_cpmk', $targetKodeCpmk);

            if ($targetKodeMk) {
                $query->where('kode_mk', $targetKodeMk);
            } else {
                $dosen = auth()->user()?->dosen;
                if ($dosen) {
                    $coordinatedQuery = (clone $query)->whereHas('matakuliah', fn ($mq) => $mq->where('id_dosen_kordinator', $dosen->id_dosen));
                    $mkCpmkModel = $coordinatedQuery->first();
                }
            }

            if (! $mkCpmkModel) {
                $mkCpmkModel = $query->first();
            }
        }

        if (! $mkCpmkModel) {
            redirect()->route('subcpmk.index');

            return;
        }

        $this->ensureAuthorizedKoordinator($mkCpmkModel);

        $this->id_mk_cpmk = $mkCpmkModel->id_mk_cpmk;
        $this->kode_mk = $mkCpmkModel->kode_mk;
        $this->kode_cpmk = $mkCpmkModel->kode_cpmk;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'indikator' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'indikator.required' => 'Data tidak boleh kosong',
        ];
    }

    public function save(): mixed
    {
        $mkCpmkModel = MkCpmk::with(['matakuliah', 'cpmk'])
            ->whereNull('deleted_at')
            ->findOrFail($this->id_mk_cpmk);

        $this->ensureAuthorizedKoordinator($mkCpmkModel);

        $this->validate();

        $nextKode = $this->kode_sub_cpmk ?? SubCpmk::generateNextKode($mkCpmkModel->id_mk_cpmk, $mkCpmkModel->kode_cpmk);
        if (! $nextKode) {
            $this->addError('indikator', 'Jumlah Sub-CPMK untuk CPMK ini sudah mencapai batas kode (9)');

            return null;
        }

        // KF-TRH-08: Validasi kode bentrok dengan baris soft delete pada MK-CPMK ini
        if (SubCpmk::onlyTrashed()
            ->where('id_mk_cpmk', $mkCpmkModel->id_mk_cpmk)
            ->where('kode_sub_cpmk', $nextKode)
            ->exists()) {
            $this->addError('indikator', "Kode {$nextKode} sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu.");

            return null;
        }

        try {
            DB::transaction(function () use ($nextKode, $mkCpmkModel) {
                SubCpmk::create([
                    'id_mk_cpmk' => $mkCpmkModel->id_mk_cpmk,
                    'kode_sub_cpmk' => $nextKode,
                    'indikator' => $this->indikator,
                ]);
            });
        } catch (QueryException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062) {
                $this->addError('indikator', 'Kode Sub-CPMK sudah digunakan, silakan coba lagi');

                return null;
            }

            throw $e;
        }

        session()->flash('status', 'Data berhasil disimpan');

        return redirect()->route('subcpmk.index', [
            'kode_mk' => $mkCpmkModel->kode_mk,
            'kode_cpmk' => $mkCpmkModel->kode_cpmk,
        ]);
    }

    protected function ensureAuthorizedKoordinator(MkCpmk $mkCpmk): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen || $mkCpmk->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    public function render(): View
    {
        $mkCpmk = MkCpmk::with(['matakuliah', 'cpmk'])
            ->whereNull('deleted_at')
            ->findOrFail($this->id_mk_cpmk);

        return view('livewire.sub-cpmk.create', [
            'mkCpmk' => $mkCpmk,
        ])->layout('layouts.app', [
            'title' => 'Tambah Indikator Sub-CPMK Baru',
        ]);
    }
}
