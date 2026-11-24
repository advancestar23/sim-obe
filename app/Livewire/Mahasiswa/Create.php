<?php

namespace App\Livewire\Mahasiswa;

use App\Models\Mahasiswa;
use App\Models\Pengguna;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Create extends Component
{
    public string $nama_mhs = '';

    public string $nim = '';

    public string $email = '';

    public function mount(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function rules(): array
    {
        return [
            'nama_mhs' => ['required', 'string', 'max:100'],
            'nim' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:12', 'max:50', 'unique:mahasiswa,nim'],
            'email' => ['required', 'string', 'email', 'max:50', 'unique:pengguna,username'],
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

    public function save(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        DB::transaction(function () {
            $pengguna = Pengguna::create([
                'username' => trim($this->email),
                'password' => trim($this->nim), // model casts password => hashed
                'role' => 'mahasiswa',
                'is_active' => true,
            ]);

            Mahasiswa::create([
                'id_pengguna' => $pengguna->id_pengguna,
                'nama_mhs' => trim($this->nama_mhs),
                'nim' => trim($this->nim),
            ]);
        });

        session()->flash('status', 'Data berhasil disimpan');

        return redirect()->route('mahasiswa.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.mahasiswa.create')->layout('layouts.app', [
            'title' => 'Tambah Data Mahasiswa',
        ]);
    }
}
