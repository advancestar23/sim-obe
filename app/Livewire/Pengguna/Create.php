<?php

namespace App\Livewire\Pengguna;

use App\Models\Pengguna;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Create extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $showPassword = false;

    public function mount(): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:50', 'unique:pengguna,username'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'Data tidak boleh kosong',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 50 karakter',
            'email.unique' => 'Email sudah digunakan',
            'password.required' => 'Data tidak boleh kosong',
            'password.min' => 'Password minimal 8 karakter',
        ];
    }

    public function toggleShowPassword(): void
    {
        $this->showPassword = ! $this->showPassword;
    }

    public function save(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        Pengguna::create([
            'username' => trim($this->email),
            'password' => $this->password,
            'role' => 'admin',
            'is_active' => true,
        ]);

        session()->flash('status', 'Akun admin berhasil dibuat');

        return redirect()->route('pengguna.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.pengguna.create')->layout('layouts.app', [
            'title' => 'Tambah Akun Admin',
        ]);
    }
}
