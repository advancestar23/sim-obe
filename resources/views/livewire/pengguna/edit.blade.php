<div>
    <div class="mb-3">
        <a href="{{ route('pengguna.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Pengguna</span>
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3 bg-light rounded-top">
            <div class="row align-items-center g-2">
                <div class="col-12 col-md-auto d-flex gap-2">
                    @if ($is_active)
                        <span class="badge text-bg-success">Aktif</span>
                    @else
                        <span class="badge text-bg-secondary">Nonaktif</span>
                    @endif

                    @if ($role === 'admin')
                        <span class="badge text-bg-primary text-uppercase">Admin</span>
                    @elseif ($role === 'dosen')
                        <span class="badge text-bg-info text-uppercase">Dosen</span>
                    @elseif ($role === 'mahasiswa')
                        <span class="badge text-bg-secondary text-uppercase">Mahasiswa</span>
                    @endif
                </div>
                @if ($nama)
                    <div class="col-12 col-md text-md-end small text-muted">
                        <strong class="text-dark">{{ $nama }}</strong>
                        @if ($nomorInduk)
                            ({{ $labelNomorInduk }}: {{ $nomorInduk }})
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="card-body p-4">
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>
                        @if ($errors->has('email'))
                            {{ $errors->first('email') }}
                        @elseif ($errors->has('password'))
                            {{ $errors->first('password') }}
                        @else
                            Terjadi kesalahan pada data yang dimasukkan.
                        @endif
                    </div>
                </div>
            @endif

            <form wire:submit="update" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">
                        Username (Email) <span class="text-danger">*</span>
                    </label>
                    <input type="email"
                           id="email"
                           wire:model="email"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="Contoh: user@sim-obe.ac.id"
                           maxlength="50"
                           required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">
                        Kata Sandi Baru (Opsional)
                    </label>
                    <div class="input-group">
                        <input type="{{ $showPassword ? 'text' : 'password' }}"
                               id="password"
                               wire:model="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Kosongkan jika tidak ingin mengubah kata sandi">
                        <button class="btn btn-outline-secondary" type="button" wire:click="toggleShowPassword">
                            <i class="bi bi-eye{{ $showPassword ? '-slash' : '' }}"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text small text-muted">
                        Kosongkan bidang ini jika kata sandi tidak ingin diubah. Jika diisi, minimal 8 karakter.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('pengguna.index') }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
