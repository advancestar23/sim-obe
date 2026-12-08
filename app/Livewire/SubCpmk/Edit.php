<?php

namespace App\Livewire\SubCpmk;

use App\Models\SubCpmk;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Edit extends Component
{
    public SubCpmk $subcpmk;

    public string $kode_sub_cpmk = '';

    public string $kode_cpmk = '';

    public string $indikator = '';

    public function mount(SubCpmk $subcpmk): void
    {
        $subcpmk->load('cpmk.matakuliah');

        $this->ensureAuthorizedKoordinator($subcpmk);

        $this->subcpmk = $subcpmk;
        $this->kode_sub_cpmk = $subcpmk->kode_sub_cpmk;
        $this->kode_cpmk = $subcpmk->kode_cpmk;
        $this->indikator = $subcpmk->indikator;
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
        $this->ensureAuthorizedKoordinator($this->subcpmk);

        $this->validate();

        // KF-TRH-09: Kunci kode_sub_cpmk saat Edit (penegakan di server)
        $this->kode_sub_cpmk = $this->subcpmk->kode_sub_cpmk;

        $this->subcpmk->update([
            'indikator' => $this->indikator,
        ]);

        session()->flash('status', 'Data berhasil diperbarui');

        return redirect()->route('subcpmk.index', [
            'kode_mk' => $this->subcpmk->cpmk?->kode_mk,
            'kode_cpmk' => $this->subcpmk->kode_cpmk,
        ]);
    }

    protected function ensureAuthorizedKoordinator(SubCpmk $subcpmk): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isDosen()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosen = $user->dosen;
        if (! $dosen || $subcpmk->cpmk?->matakuliah?->id_dosen_kordinator !== $dosen->id_dosen) {
            abort(403, 'Akses tidak diizinkan.');
        }
    }

    public function render(): View
    {
        return view('livewire.sub-cpmk.edit')->layout('layouts.app', [
            'title' => 'Edit Indikator Sub-CPMK',
        ]);
    }
}
