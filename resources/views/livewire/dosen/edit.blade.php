<div>
    <div class="mb-3">
        <a href="{{ route('dosen.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Dosen</span>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi (K-5, A9, KF-DSN-08) --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>
                        @if ($errors->has('nip') && in_array($errors->first('nip'), ['NIP minimal 15 digit angka.', 'NIP hanya boleh berisi angka.']))
                            {{ $errors->first('nip') }}
                        @elseif ($errors->has('email') && in_array($errors->first('email'), ['Format email tidak valid.', 'Email maksimal 50 karakter.']))
                            {{ $errors->first('email') }}
                        @else
                            Data tidak boleh kosong / email atau NIP sudah digunakan
                        @endif
                    </div>
                </div>
            @endif

            <form wire:submit="update" novalidate>
                <div class="mb-3">
                    <label for="nama_dosen" class="form-label fw-semibold">
                        Nama Lengkap Dosen <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="nama_dosen"
                           wire:model="nama_dosen"
                           class="form-control @error('nama_dosen') is-invalid @enderror"
                           placeholder="Masukkan nama lengkap dosen"
                           maxlength="100"
                           required>
                    @error('nama_dosen')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="nip" class="form-label fw-semibold">
                        Nomor Induk Pegawai (NIP) <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="nip"
                           wire:model="nip"
                           class="form-control @error('nip') is-invalid @enderror"
                           placeholder="Contoh: 198001012005011001"
                           maxlength="20"
                           required>
                    @error('nip')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="email" class="form-label fw-semibold">
                        Alamat Email Dosen <span class="text-danger">*</span>
                    </label>
                    <input type="email"
                           id="email"
                           wire:model="email"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="Contoh: dosen@sim-obe.ac.id"
                           maxlength="50"
                           required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('dosen.index') }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
