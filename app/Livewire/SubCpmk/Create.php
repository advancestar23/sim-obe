<?php

namespace App\Livewire\SubCpmk;

use App\Models\Cpmk;
use App\Models\SubCpmk;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Create extends Component
{
    public ?string $kode_cpmk = null;

    public ?string $kode_sub_cpmk = null;

    public string $indikator = '';

    /**
     * @var array<string, mixed>
     */
    protected $queryString = [
        'kode_cpmk' => ['as' => 'cpmk'],
    ];

    public function mount(?string $cpmk = null): void
    {
        $targetKodeCpmk = $cpmk ?? $this->kode_cpmk;

        if (! $targetKodeCpmk) {
            redirect()->route('subcpmk.index');

            return;
        }

        $cpmkModel = Cpmk::with('matakuliah')
            ->whereNull('deleted_at')
            ->find($targetKodeCpmk);

        if (! $cpmkModel) {
            redirect()->route('subcpmk.index');

            return;
        }

        $this->ensureAuthorizedKoordinator($cpmkModel);

        $this->kode_cpmk = $cpmkModel->kode_cpmk;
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
        $cpmkModel = Cpmk::with('matakuliah')
            ->whereNull('deleted_at')
            ->findOrFail($this->kode_cpmk);

        $this->ensureAuthorizedKoordinator($cpmkModel);

        $this->validate();

        $nextKode = $this->kode_sub_cpmk ?? SubCpmk::generateNextKode($this->kode_cpmk);
        if (! $nextKode) {
            $this->addError('indikator', 'Jumlah Sub-CPMK untuk CPMK ini sudah mencapai batas kode (9)');

            return null;
        }

        // KF-TRH-08: Validasi kode bentrok dengan baris soft delete
        if (SubCpmk::onlyTrashed()->where('kode_sub_cpmk', $nextKode)->exists()) {
            $this->addError('indikator', "Kode {$nextKode} sudah dipakai oleh data yang terhapus. Pulihkan data tersebut atau hapus permanen terlebih dahulu.");

            return null;
        }

        try {
            DB::transaction(function () use ($nextKode) {
                SubCpmk::create([
                    'kode_sub_cpmk' => $nextKode,
                    'kode_cpmk' => $this->kode_cpmk,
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
            'kode_mk' => $cpmkModel->kode_mk,
            'kode_cpmk' => $this->kode_cpmk,
        ]);
    }

    protected function ensureAuthorizedKoordinator(Cpmk $cpmk): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen || $cpmk->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    public function render(): View
    {
        $cpmk = Cpmk::with('matakuliah')
            ->whereNull('deleted_at')
            ->findOrFail($this->kode_cpmk);

        return view('livewire.sub-cpmk.create', [
            'cpmk' => $cpmk,
        ])->layout('layouts.app', [
            'title' => 'Tambah Indikator Sub-CPMK Baru',
        ]);
    }
}
