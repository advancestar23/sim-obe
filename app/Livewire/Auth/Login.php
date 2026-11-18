<?php

namespace App\Livewire\Auth;

use App\Models\Pengguna;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('Login - Sistem Evaluasi OBE')]
#[Layout('layouts.guest')]
class Login extends Component
{
    #[Validate('required|string|max:50', message: [
        'required' => 'Username / Email wajib diisi.',
        'max' => 'Username / Email maksimal 50 karakter.',
    ])]
    public string $username = '';

    #[Validate('required|string', message: [
        'required' => 'Password wajib diisi.',
    ])]
    public string $password = '';

    public string $errorMessage = '';

    public function login(): void
    {
        $this->validate();
        $this->errorMessage = '';

        $pengguna = Pengguna::where('username', $this->username)->first();

        if (! $pengguna || ! Hash::check($this->password, $pengguna->password)) {
            $this->errorMessage = 'username atau password salah';
            $this->reset('password');

            return;
        }

        if (! $pengguna->is_active) {
            $this->errorMessage = 'Akun Anda dinonaktifkan. Hubungi admin.';
            $this->reset('password');

            return;
        }

        Auth::login($pengguna);
        session()->regenerate();

        $this->redirectIntended(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
