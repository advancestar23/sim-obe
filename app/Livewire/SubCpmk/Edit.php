<?php

namespace App\Livewire\SubCpmk;

use App\Models\SubCpmk;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Edit extends Component
{
    public int $subCpmkId;

    public string $kode_sub_cpmk = '';

    public string $kode_cpmk = '';

    public string $indikator = '';

    public function mount(SubCpmk|int|string $subcpmk): void
    {
        if ($subcpmk instanceof SubCpmk) {
            $model = $subcpmk->loadMissing(['mkCpmk.matakuliah', 'mkCpmk.cpmk']);
        } else {
            $query = SubCpmk::with(['mkCpmk.matakuliah', 'mkCpmk.cpmk']);
            if (is_int($subcpmk) || ctype_digit((string) $subcpmk)) {
                $model = $query->findOrFail((int) $subcpmk);
            } else {
                $model = $query->where('kode_sub_cpmk', (string) $subcpmk)->firstOrFail();
            }
        }

        $this->ensureAuthorizedKoordinator($model);

        $this->subCpmkId = $model->id_sub_cpmk;
        $this->kode_sub_cpmk = $model->kode_sub_cpmk;
        $this->kode_cpmk = $model->mkCpmk?->kode_cpmk ?? '';
        $this->indikator = $model->indikator;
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
        $model = SubCpmk::with('mkCpmk.matakuliah')->findOrFail($this->subCpmkId);
        $this->ensureAuthorizedKoordinator($model);

        $this->validate();

        // KF-TRH-09: Kunci kode_sub_cpmk saat Edit (penegakan di server)
        $this->kode_sub_cpmk = $model->kode_sub_cpmk;

        $model->update([
            'indikator' => $this->indikator,
        ]);

        session()->flash('status', 'Data berhasil diperbarui');

        return redirect()->route('subcpmk.index', [
            'kode_mk' => $model->mkCpmk?->kode_mk,
            'kode_cpmk' => $model->mkCpmk?->kode_cpmk,
        ]);
    }

    protected function ensureAuthorizedKoordinator(SubCpmk $subcpmk): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen || $subcpmk->mkCpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    public function render(): View
    {
        $model = SubCpmk::with(['mkCpmk.matakuliah', 'mkCpmk.cpmk'])->findOrFail($this->subCpmkId);

        return view('livewire.sub-cpmk.edit', [
            'subcpmk' => $model,
        ])->layout('layouts.app', [
            'title' => 'Edit Indikator Sub-CPMK',
        ]);
    }
}
