<div>
    <div class="mb-3">
        <a href="{{ route('mahasiswa.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Mahasiswa</span>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi (K-5, A9, KF-MHS-08) --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>
                        @if ($errors->has('nim') && in_array($errors->first('nim'), ['NIM minimal 12 digit angka.', 'NIM hanya boleh berisi angka.']))
                            {{ $errors->first('nim') }}
                        @elseif ($errors->has('email') && in_array($errors->first('email'), ['Format email tidak valid.', 'Email maksimal 50 karakter.']))
                            {{ $errors->first('email') }}
                        @else
                            Data tidak boleh kosong / email atau NIM sudah digunakan
                        @endif
                    </div>
                </div>
            @endif

            <form wire:submit="update" novalidate>
                <div class="mb-3">
                    <label for="nama_mhs" class="form-label fw-semibold">
                        Nama Lengkap Mahasiswa <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="nama_mhs"
                           wire:model="nama_mhs"
                           class="form-control @error('nama_mhs') is-invalid @enderror"
                           placeholder="Masukkan nama lengkap mahasiswa"
                           maxlength="100"
                           required>
                    @error('nama_mhs')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="nim" class="form-label fw-semibold">
                        Nomor Induk Mahasiswa (NIM) <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="nim"
                           wire:model="nim"
                           class="form-control @error('nim') is-invalid @enderror"
                           placeholder="Contoh: 210411100001"
                           maxlength="50"
                           required>
                    @error('nim')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="email" class="form-label fw-semibold">
                        Alamat Email Mahasiswa
                        @if ($penggunaId !== null)
                            <span class="text-danger">*</span>
                        @else
                            <span class="text-muted fw-normal small">(Opsional — isi untuk membuat akun login)</span>
                        @endif
                    </label>
                    <input type="email"
                           id="email"
                           wire:model="email"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="Contoh: mahasiswa@sim-obe.ac.id"
                           maxlength="50"
                           @if ($penggunaId !== null) required @endif>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('mahasiswa.index') }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
