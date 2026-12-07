<div class="card card-outline card-primary shadow-sm">
    <div class="card-header text-center py-3">
        <h3 class="mb-0 fw-bold text-primary">Sistem Informasi Manajemen OBE</h3>
    </div>
    <div class="card-body p-4">
        @if (session()->has('error'))
            <div class="alert alert-danger py-2 px-3 mb-3" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errorMessage)
            <div class="alert alert-danger py-2 px-3 mb-3" role="alert">
                {{ $errorMessage }}
            </div>
        @endif

        <form wire:submit="login">
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold">Username / Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                    <input
                        type="text"
                        id="username"
                        class="form-control @error('username') is-invalid @enderror"
                        placeholder="Masukkan username atau email"
                        wire:model="username"
                        autocomplete="username"
                        autofocus
                    >
                    @error('username')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-4" x-data="{ show: false }">
                <label for="password" class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input
                        :type="show ? 'text' : 'password'"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan password"
                        wire:model="password"
                        autocomplete="current-password"
                    >
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        @click="show = !show"
                        tabindex="-1"
                        :title="show ? 'Sembunyikan password' : 'Lihat password'"
                    >
                        <i class="bi" :class="show ? 'bi-eye-slash-fill' : 'bi-eye-fill'"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary py-2 fw-semibold">
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading wire:target="login">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Memproses...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>
