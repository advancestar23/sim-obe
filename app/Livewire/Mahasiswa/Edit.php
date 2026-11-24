<?php

namespace App\Livewire\Mahasiswa;

use App\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Edit extends Component
{
    public int $mahasiswaId;

    public int $penggunaId;

    public string $nama_mhs = '';

    public string $nim = '';

    public string $email = '';

    public function mount(int $id): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $mahasiswa = Mahasiswa::with('pengguna')->findOrFail($id);

        $this->mahasiswaId = $mahasiswa->id_mhs;
        $this->penggunaId = $mahasiswa->id_pengguna;
        $this->nama_mhs = $mahasiswa->nama_mhs;
        $this->nim = $mahasiswa->nim;
        $this->email = $mahasiswa->pengguna?->username ?? '';
    }

    protected function rules(): array
    {
        return [
            'nama_mhs' => ['required', 'string', 'max:100'],
            'nim' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:12', 'max:50', 'unique:mahasiswa,nim,'.$this->mahasiswaId.',id_mhs'],
            'email' => ['required', 'string', 'email', 'max:50', 'unique:pengguna,username,'.$this->penggunaId.',id_pengguna'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama_mhs.required' => 'Nama lengkap wajib diisi.',
            'nama_mhs.max' => 'Nama lengkap maksimal 100 karakter.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.regex' => 'NIM hanya boleh berisi angka.',
            'nim.min' => 'NIM minimal 12 digit angka.',
            'nim.max' => 'NIM maksimal 50 karakter.',
            'nim.unique' => 'NIM sudah digunakan.',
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

        $mahasiswa = Mahasiswa::with('pengguna')->findOrFail($this->mahasiswaId);

        DB::transaction(function () use ($mahasiswa) {
            $mahasiswa->update([
                'nama_mhs' => trim($this->nama_mhs),
                'nim' => trim($this->nim),
            ]);

            $newEmail = trim($this->email);
            if ($mahasiswa->pengguna && $mahasiswa->pengguna->username !== $newEmail) {
                $mahasiswa->pengguna->update([
                    'username' => $newEmail,
                ]);
            }
        });

        session()->flash('status', 'Data berhasil diperbarui');

        return redirect()->route('mahasiswa.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.mahasiswa.edit')->layout('layouts.app', [
            'title' => 'Edit Data Mahasiswa',
        ]);
    }
}
