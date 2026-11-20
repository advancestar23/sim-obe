<?php

namespace App\Livewire\Cpl;

use App\Models\Cpl;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Edit extends Component
{
    public string $kode_cpl = '';

    public string $deskripsi_cpl = '';

    public function mount(string $kode): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $cpl = Cpl::findOrFail($kode);

        $this->kode_cpl = $cpl->kode_cpl;
        $this->deskripsi_cpl = $cpl->deskripsi_cpl;
    }

    protected function rules(): array
    {
        return [
            'deskripsi_cpl' => ['required', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'deskripsi_cpl.required' => 'Data tidak boleh kosong',
        ];
    }

    public function save(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        $cpl = Cpl::findOrFail($this->kode_cpl);
        $cpl->update([
            'deskripsi_cpl' => trim($this->deskripsi_cpl),
        ]);

        session()->flash('status', 'Data berhasil diperbarui');

        return redirect()->route('cpl.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.cpl.edit')->layout('layouts.app', [
            'title' => 'Edit Capaian Pembelajaran Lulusan (CPL)',
        ]);
    }
}
