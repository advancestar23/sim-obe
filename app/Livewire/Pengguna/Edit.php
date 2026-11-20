<?php

namespace App\Livewire\Pengguna;

use App\Models\Pengguna;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Edit extends Component
{
    public int $userId;

    public string $email = '';

    public string $password = '';

    public bool $showPassword = false;

    public string $role = '';

    public bool $is_active = true;

    public ?string $nama = null;

    public ?string $nomorInduk = null;

    public ?string $labelNomorInduk = null;

    public function mount(int $id): void
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $user = Pengguna::with(['dosen', 'mahasiswa'])->findOrFail($id);

        $this->userId = $user->id_pengguna;
        $this->email = $user->username;
        $this->role = $user->role;
        $this->is_active = (bool) $user->is_active;

        if ($user->role === 'dosen') {
            $this->nama = $user->dosen?->nama_dosen;
            $this->nomorInduk = $user->dosen?->nip;
            $this->labelNomorInduk = 'NIP';
        } elseif ($user->role === 'mahasiswa') {
            $this->nama = $user->mahasiswa?->nama_mhs;
            $this->nomorInduk = $user->mahasiswa?->nim;
            $this->labelNomorInduk = 'NIM';
        } else {
            $this->nama = null;
            $this->nomorInduk = null;
            $this->labelNomorInduk = null;
        }
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:50', 'unique:pengguna,username,'.$this->userId.',id_pengguna'],
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }

    protected function messages(): array
    {
        return [
            'email.required' => 'Data tidak boleh kosong',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 50 karakter',
            'email.unique' => 'Email sudah digunakan',
            'password.min' => 'Password minimal 8 karakter',
        ];
    }

    public function toggleShowPassword(): void
    {
        $this->showPassword = ! $this->showPassword;
    }

    public function update(): mixed
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        $this->validate();

        $user = Pengguna::findOrFail($this->userId);

        $data = [
            'username' => trim($this->email),
        ];

        if (! empty($this->password)) {
            $data['password'] = $this->password;
        }

        $user->update($data);

        session()->flash('status', 'Akun berhasil diperbarui');

        return redirect()->route('pengguna.index');
    }

    public function render(): View
    {
        if (! auth()->user()?->isAdmin()) {
            abort(403, 'Akses ditolak.');
        }

        return view('livewire.pengguna.edit')->layout('layouts.app', [
            'title' => 'Edit & Reset Password',
        ]);
    }
}
