<?php

namespace App\Livewire\Dosen;

use App\Models\Dosen;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Edit extends Component
{
    public int $dosenId;

    public int $penggunaId;

    public string $nama_dosen = '';

    public string $nip = '';

    public string $email = '';

    public function mount(int $id): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $dosen = Dosen::with('pengguna')->findOrFail($id);

        $this->dosenId = $dosen->id_dosen;
        $this->penggunaId = $dosen->id_pengguna;
        $this->nama_dosen = $dosen->nama_dosen;
        $this->nip = $dosen->nip;
        $this->email = $dosen->pengguna?->username ?? '';
    }

    protected function rules(): array
    {
        return [
            'nama_dosen' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:15', 'max:20', 'unique:dosen,nip,'.$this->dosenId.',id_dosen'],
            'email' => ['required', 'string', 'email', 'max:50', 'unique:pengguna,username,'.$this->penggunaId.',id_pengguna'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama_dosen.required' => 'Nama dosen wajib diisi.',
            'nama_dosen.max' => 'Nama dosen maksimal 100 karakter.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.regex' => 'NIP hanya boleh berisi angka.',
            'nip.min' => 'NIP minimal 15 digit angka.',
            'nip.max' => 'NIP maksimal 20 karakter.',
            'nip.unique' => 'NIP sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 50 karakter.',
            'email.unique' => 'Email sudah digunakan.',
        ];
    }

    public function update(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        $dosen = Dosen::with('pengguna')->findOrFail($this->dosenId);

        DB::transaction(function () use ($dosen) {
            $dosen->update([
                'nama_dosen' => trim($this->nama_dosen),
                'nip' => trim($this->nip),
            ]);

            $newEmail = trim($this->email);
            if ($dosen->pengguna && $dosen->pengguna->username !== $newEmail) {
                $dosen->pengguna->update([
                    'username' => $newEmail,
                ]);
            }
        });

        session()->flash('status', 'Data berhasil diperbarui');

        return redirect()->route('dosen.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.dosen.edit')->layout('layouts.app', [
            'title' => 'Edit Data Dosen',
        ]);
    }
}
