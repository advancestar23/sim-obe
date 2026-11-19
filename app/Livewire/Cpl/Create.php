<?php

namespace App\Livewire\Cpl;

use App\Models\Cpl;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Livewire\Component;

class Create extends Component
{
    public string $deskripsi_cpl = '';

    public function mount(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }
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

        $kode = Cpl::generateNextKode();

        if (! $kode) {
            $this->addError('deskripsi_cpl', 'Jumlah CPL sudah mencapai batas kode (CPL99)');

            return null;
        }

        try {
            Cpl::create([
                'kode_cpl' => $kode,
                'deskripsi_cpl' => trim($this->deskripsi_cpl),
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->addError('deskripsi_cpl', 'Kode CPL sudah digunakan, silakan coba lagi');

            return null;
        }

        session()->flash('status', 'Data berhasil disimpan');

        return redirect()->route('cpl.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.cpl.create')->layout('layouts.app', [
            'title' => 'Tambah Capaian Pembelajaran Lulusan (CPL)',
        ]);
    }
}
