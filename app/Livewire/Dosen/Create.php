<?php

namespace App\Livewire\Dosen;

use App\Models\Dosen;
use App\Models\Pengguna;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Create extends Component
{
    public string $nama_dosen = '';

    public string $nip = '';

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
            'nama_dosen' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:15', 'max:20', 'unique:dosen,nip'],
            'email' => ['required', 'string', 'email', 'max:50', 'unique:pengguna,username'],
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

    public function save(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        DB::transaction(function () {
            $pengguna = Pengguna::create([
                'username' => trim($this->email),
                'password' => trim($this->nip),
                'role' => 'dosen',
                'is_active' => true,
            ]);

            Dosen::create([
                'id_pengguna' => $pengguna->id_pengguna,
                'nama_dosen' => trim($this->nama_dosen),
                'nip' => trim($this->nip),
            ]);
        });

        session()->flash('status', 'Data berhasil disimpan');

        return redirect()->route('dosen.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.dosen.create')->layout('layouts.app', [
            'title' => 'Tambah Data Dosen',
        ]);
    }
}
